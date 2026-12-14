<?php

/**
 * Daily Monitoring module.
 *
 * Dashboard = one card per client (daily_monitoring_clients).
 * Each client gets its own tab holding: deployment lists (biometrics /
 * purser scanner / teller scanner), registered summary, employee logs,
 * payroll runs, and two monthly day-grids (Biometrics + Scheduled Trip).
 *
 * Models: DailyMonitoringClient, DailyMonitoringDeployment,
 *         DailyMonitoringSummary, DailyMonitoringEmployeeLog,
 *         DailyMonitoringPayroll, DailyMonitoringGridEntry
 */
class DailyMonitoringsController extends AppController {

  public $layout = null;

  public $uses = array(
    'DailyMonitoringClient',
    'DailyMonitoringDeployment',
    'DailyMonitoringSummary',
    'DailyMonitoringEmployeeLog',
    'DailyMonitoringPayroll',
    'DailyMonitoringGridEntry',
    'DailyMonitoringDeploymentLog',
    'DailyMonitoringUpdate',
    'DailyMonitoringUpdateAttachment',
  );

  protected $categories = array('biometrics', 'purser_scanner', 'teller_scanner');
  protected $dailyUpdateAllowedExtensions = array(
    'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png', 'txt', 'csv', 'zip'
  );

  public function beforeFilter() {
    parent::beforeFilter();
    // Custom routes (see routes.php) -> respond with raw JSON.
    $this->autoRender = false;
  }

  /** Safe stub so a stray GET on the bare REST resource doesn't error. */
  public function index() {
    $this->_json(array('ok' => true, 'msg' => 'Use get_dashboard, get_client_data, etc.'));
  }

  // ------------------------------------------------------------
  // helpers
  // ------------------------------------------------------------

  protected function _json($data) {
    $this->response->type('json');
    $this->response->body(json_encode($data));
  }

  protected function _fail($msg) {
    $this->_json(array('ok' => false, 'msg' => $msg));
  }

  protected function _hasDailyMonitoringAccess() {
    $user = isset($this->viewVars['currentUser']) ? $this->viewVars['currentUser'] : array();
    return !empty($user) && hasAccess('daily_monitorings/index', $user);
  }

  protected function _dailyUpdateDirectory($updateId) {
    return APP . 'files' . DS . 'daily-monitoring-updates' . DS . (int)$updateId;
  }

  protected function _intOrNull($v) {
    return ($v === '' || $v === null) ? null : (int) $v;
  }

  protected function _validDate($d) {
    return is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
  }

  protected function _clientNameExists($name, $exceptId = null) {
    $conditions = array('DailyMonitoringClient.client_name' => $name);
    if ($exceptId !== null) {
      $conditions['DailyMonitoringClient.id !='] = (int) $exceptId;
    }
    return $this->DailyMonitoringClient->find('count', array(
      'conditions' => $conditions,
      'recursive' => -1,
    )) > 0;
  }

  protected function _month() {
    $m = isset($this->request->query['month']) ? $this->request->query['month'] : '';
    return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $m) ? $m : date('Y-m');
  }

  protected function _date() {
    $d = isset($this->request->query['date']) ? $this->request->query['date'] : '';
    return $this->_validDate($d) ? $d : date('Y-m-d');
  }

  /** deployment_id => log row (deployed/remarks) for one date. */
  protected function _logMap($depIds, $date) {

    $map = array();
    if (empty($depIds)) { return $map; }

    $rows = $this->DailyMonitoringDeploymentLog->find('all', array(
      'recursive'  => -1,
      'conditions' => array(
        'DailyMonitoringDeploymentLog.daily_monitoring_deployment_id' => $depIds,
        'DailyMonitoringDeploymentLog.log_date' => $date
      )
    ));
    foreach ($rows as $r) {
      $l = $r['DailyMonitoringDeploymentLog'];
      $map[(int) $l['daily_monitoring_deployment_id']] = $l;
    }
    return $map;
  }

  /**
   * Branch/vessel lists grouped by category, with deployed + remarks
   * resolved for one date. No log row for that date = default flag, empty remarks.
   */
  protected function _deployments($clientId, $date) {

    $rows = $this->DailyMonitoringDeployment->find('all', array(
      'recursive'  => -1,
      'conditions' => array('DailyMonitoringDeployment.daily_monitoring_client_id' => $clientId),
      'order'      => array('DailyMonitoringDeployment.sort_order' => 'ASC', 'DailyMonitoringDeployment.id' => 'ASC')
    ));

    $depIds = array();
    foreach ($rows as $r) { $depIds[] = $r['DailyMonitoringDeployment']['id']; }
    $logs = $this->_logMap($depIds, $date);

    $deployments = array();
    foreach ($this->categories as $cat) { $deployments[$cat] = array(); }

    foreach ($rows as $r) {
      $d       = $r['DailyMonitoringDeployment'];
      $d['id'] = (int) $d['id'];

      if (isset($logs[$d['id']])) {
        $d['deployed'] = (bool) $logs[$d['id']]['deployed'];
        $d['remarks']  = (string) $logs[$d['id']]['remarks'];
      } else {
        $d['deployed'] = (bool) $d['deployed'];
        $d['remarks']  = '';
      }

      if (isset($deployments[$d['category']])) {
        $deployments[$d['category']][] = $d;
      }
    }

    return $deployments;
  }

  protected function _saveDeploymentLog($depId, $date, $deployed, $remarks) {

    $existing = $this->DailyMonitoringDeploymentLog->find('first', array(
      'recursive'  => -1,
      'conditions' => array(
        'DailyMonitoringDeploymentLog.daily_monitoring_deployment_id' => $depId,
        'DailyMonitoringDeploymentLog.log_date' => $date
      )
    ));

    if ($existing) {
      $this->DailyMonitoringDeploymentLog->id = $existing['DailyMonitoringDeploymentLog']['id'];
    } else {
      $this->DailyMonitoringDeploymentLog->create();
    }

    return (bool) $this->DailyMonitoringDeploymentLog->save(array(
      'daily_monitoring_deployment_id' => (int) $depId,
      'log_date'                       => $date,
      'deployed'                       => $deployed ? 1 : 0,
      'remarks'                        => (string) $remarks
    ));
  }

  protected function _grid($clientId, $month) {

    $start = $month . '-01';
    $end   = date('Y-m-t', strtotime($start));

    $deps = $this->DailyMonitoringDeployment->find('all', array(
      'recursive'  => -1,
      'fields'     => array('DailyMonitoringDeployment.id'),
      'conditions' => array('DailyMonitoringDeployment.daily_monitoring_client_id' => $clientId)
    ));

    $depIds = array();
    foreach ($deps as $d) {
      $depIds[] = $d['DailyMonitoringDeployment']['id'];
    }

    $grid = array();

    if (!empty($depIds)) {
      $entries = $this->DailyMonitoringGridEntry->find('all', array(
        'recursive'  => -1,
        'conditions' => array(
          'DailyMonitoringGridEntry.daily_monitoring_deployment_id' => $depIds,
          'DailyMonitoringGridEntry.entry_date >=' => $start,
          'DailyMonitoringGridEntry.entry_date <=' => $end
        )
      ));
      foreach ($entries as $e) {
        $g = $e['DailyMonitoringGridEntry'];
        $grid[(int) $g['daily_monitoring_deployment_id']][$g['entry_date']] = (int) $g['status'];
      }
    }

    return empty($grid) ? new stdClass() : $grid;
  }

  // ------------------------------------------------------------
  // DASHBOARD
  // ------------------------------------------------------------

  public function get_clients() {
    if (!$this->_hasDailyMonitoringAccess()) {
      $this->response->statusCode(403);
      return $this->_fail('You do not have permission to manage daily monitoring clients.');
    }
    $rows = $this->DailyMonitoringClient->find('all', array(
      'conditions' => array('DailyMonitoringClient.visible' => 1),
      'fields' => array('DailyMonitoringClient.id', 'DailyMonitoringClient.client_name'),
      'order' => array('DailyMonitoringClient.sort_order' => 'ASC', 'DailyMonitoringClient.client_name' => 'ASC'),
      'recursive' => -1,
    ));
    $clients = array();
    foreach ($rows as $row) {
      $clients[] = array(
        'id' => (int) $row['DailyMonitoringClient']['id'],
        'client_name' => $row['DailyMonitoringClient']['client_name'],
      );
    }
    $this->_json(array('ok' => true, 'clients' => $clients));
  }

  public function get_report_clients() {
    $user = isset($this->viewVars['currentUser']) ? $this->viewVars['currentUser'] : array();
    if (empty($user) || !hasAccess('reports/module', $user)) {
      $this->response->statusCode(403);
      return $this->_fail('You do not have permission to use report filters.');
    }

    $rows = $this->DailyMonitoringClient->find('all', array(
      'conditions' => array('DailyMonitoringClient.visible' => 1),
      'fields' => array('DailyMonitoringClient.id', 'DailyMonitoringClient.client_name'),
      'order' => array('DailyMonitoringClient.sort_order' => 'ASC', 'DailyMonitoringClient.client_name' => 'ASC'),
      'recursive' => -1,
    ));
    $clients = array();
    foreach ($rows as $row) {
      $clients[] = array(
        'id' => (int) $row['DailyMonitoringClient']['id'],
        'client_name' => $row['DailyMonitoringClient']['client_name'],
      );
    }
    $this->_json(array('ok' => true, 'clients' => $clients));
  }

  public function save_client() {
    if (!$this->_hasDailyMonitoringAccess()) {
      $this->response->statusCode(403);
      return $this->_fail('You do not have permission to manage daily monitoring clients.');
    }
    $name = isset($this->request->data['client_name']) && is_scalar($this->request->data['client_name'])
      ? trim($this->request->data['client_name']) : '';
    if ($name === '' || strlen($name) > 150) {
      return $this->_fail('Enter a client name of 1 to 150 characters.');
    }
    if ($this->_clientNameExists($name)) {
      return $this->_fail('That client already exists.');
    }
    $this->DailyMonitoringClient->create();
    if (!$this->DailyMonitoringClient->save(array(
      'client_name' => $name,
      'active_status' => 1,
      'sort_order' => 0,
      'visible' => 1,
    ))) {
      return $this->_fail('Client could not be added.');
    }
    $this->_json(array('ok' => true, 'msg' => 'Client has been added.', 'id' => (int) $this->DailyMonitoringClient->id));
  }

  public function update_client() {
    if (!$this->_hasDailyMonitoringAccess()) {
      $this->response->statusCode(403);
      return $this->_fail('You do not have permission to manage daily monitoring clients.');
    }
    $id = isset($this->request->data['id']) ? (int) $this->request->data['id'] : 0;
    $name = isset($this->request->data['client_name']) && is_scalar($this->request->data['client_name'])
      ? trim($this->request->data['client_name']) : '';
    if (!$id || $name === '' || strlen($name) > 150) {
      return $this->_fail('Enter a valid client name.');
    }
    $client = $this->DailyMonitoringClient->find('first', array(
      'conditions' => array(
        'DailyMonitoringClient.id' => $id,
        'DailyMonitoringClient.visible' => 1,
      ),
      'recursive' => -1,
    ));
    if (empty($client)) {
      return $this->_fail('Client not found.');
    }
    if ($this->_clientNameExists($name, $id)) {
      return $this->_fail('That client already exists.');
    }
    if (!$this->DailyMonitoringClient->save(array('id' => $id, 'client_name' => $name))) {
      return $this->_fail('Client could not be updated.');
    }
    $this->_json(array('ok' => true, 'msg' => 'Client has been updated.'));
  }

  public function delete_client() {
    if (!$this->_hasDailyMonitoringAccess()) {
      $this->response->statusCode(403);
      return $this->_fail('You do not have permission to manage daily monitoring clients.');
    }
    $id = isset($this->request->data['id']) ? (int) $this->request->data['id'] : 0;
    $client = $id ? $this->DailyMonitoringClient->find('first', array(
      'conditions' => array(
        'DailyMonitoringClient.id' => $id,
        'DailyMonitoringClient.visible' => 1,
      ),
      'recursive' => -1,
    )) : null;
    if (empty($client)) {
      return $this->_fail('Client not found.');
    }
    if (!$this->DailyMonitoringClient->save(array('id' => $id, 'visible' => 0))) {
      return $this->_fail('Client could not be deleted.');
    }
    $this->_json(array('ok' => true, 'msg' => 'Client has been removed.'));
  }

  /**
   * GET /api/daily_monitorings/get_dashboard
   */
  public function get_dashboard() {
    $this->_json($this->_dashboardData($this->_date()));
  }

/** Validates $_FILES['files']; returns uploads array, sets $error on failure. */
protected function _collectUploads(&$error) {
  $error = null;
  $uploads = array();
  $files = isset($_FILES['files']) ? $_FILES['files'] : null;
  if (!$files || !isset($files['name'])) { return $uploads; }

  foreach ((array)$files['name'] as $index => $originalName) {
    if ($originalName === '') { continue; }
    if (!is_scalar($originalName)) { $error = 'A selected file has invalid upload data.'; return array(); }
    $originalName = basename(str_replace('\\', '/', $originalName));
    $err  = isset($files['error'][$index]) ? $files['error'][$index] : UPLOAD_ERR_NO_FILE;
    $size = isset($files['size'][$index]) ? (int)$files['size'][$index] : 0;
    $tmp  = isset($files['tmp_name'][$index]) ? $files['tmp_name'][$index] : '';
    if (!is_scalar($tmp)) { $error = 'A selected file has invalid upload data.'; return array(); }
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if ($err !== UPLOAD_ERR_OK) { $error = 'A selected file could not be uploaded (code ' . (int)$err . ').'; return array(); }
    if ($size > 20971520) { $error = $originalName . ' exceeds the 20 MB file limit.'; return array(); }
    if (!in_array($ext, $this->dailyUpdateAllowedExtensions, true)) { $error = $originalName . ' has a file type that is not allowed.'; return array(); }
    if (!is_uploaded_file($tmp)) { $error = 'A selected file is not a valid upload.'; return array(); }
    $uploads[] = array(
      'original_name' => mb_substr($originalName, 0, 255),
      'extension' => $ext,
      'size' => $size,
      'tmp_name' => $tmp
    );
  }
  return $uploads;
}

  /** Moves files + saves attachment rows. Returns null on success or an error string (and cleans up). */
  protected function _storeUploads($updateId, $uploads) {
    if (empty($uploads)) { return null; }
    $directory = $this->_dailyUpdateDirectory($updateId);
    if (!is_dir($directory) && !mkdir($directory, 0755, true)) {
      return 'The daily update upload folder could not be created.';
    }
    $storedPaths = array();
    $savedIds = array();
    $cleanup = function () use (&$storedPaths, &$savedIds) {
      foreach ($storedPaths as $p) { @unlink($p); }
      if (!empty($savedIds)) {
        $this->DailyMonitoringUpdateAttachment->deleteAll(
          array('DailyMonitoringUpdateAttachment.id' => $savedIds), false
        );
      }
    };
    foreach ($uploads as $upload) {
      try {
        $storedName = bin2hex(random_bytes(16)) . '.' . $upload['extension'];
      } catch (Exception $e) {
        CakeLog::error('Unable to generate attachment filename: ' . $e->getMessage());
        $cleanup();
        return 'A secure filename could not be generated for an attachment.';
      }
      $path = $directory . DS . $storedName;
      if (!move_uploaded_file($upload['tmp_name'], $path)) {
        $cleanup();
        return 'An attachment could not be stored.';
      }
      $storedPaths[] = $path;
      $mime = 'application/octet-stream';
      if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
          $detected = finfo_file($finfo, $path);
          if (is_string($detected) && $detected !== '') { $mime = $detected; }
          finfo_close($finfo);
        }
      }
      $this->DailyMonitoringUpdateAttachment->create();
      if (!$this->DailyMonitoringUpdateAttachment->save(array(
        'daily_monitoring_update_id' => (int)$updateId,
        'original_name' => $upload['original_name'],
        'stored_name' => $storedName,
        'mime_type' => $mime,
        'file_size' => $upload['size'],
        'visible' => 1
      ))) {
        $cleanup();
        return 'An attachment could not be recorded.';
      }
      $savedIds[] = (int)$this->DailyMonitoringUpdateAttachment->id;
    }
    return null;
  }

  protected function _dashboardData($date, $clientId = 0) {
    $conditions = array('DailyMonitoringClient.visible' => 1);
    if ($clientId) {
      $conditions['DailyMonitoringClient.id'] = (int) $clientId;
    }
    $clients = $this->DailyMonitoringClient->find('all', array(
      'conditions' => $conditions,
      'recursive' => -1,
      'order'     => array('DailyMonitoringClient.sort_order' => 'ASC', 'DailyMonitoringClient.client_name' => 'ASC')
    ));

    $ids = array();
    foreach ($clients as $r) {
      $ids[] = $r['DailyMonitoringClient']['id'];
    }

    $counts    = array();
    $summaries = array();
    $updateCounts = array();

    if (!empty($ids)) {
      $updates = $this->DailyMonitoringUpdate->find('all', array(
        'recursive' => -1,
        'fields' => array('DailyMonitoringUpdate.daily_monitoring_client_id'),
        'conditions' => array(
          'DailyMonitoringUpdate.daily_monitoring_client_id' => $ids,
          'DailyMonitoringUpdate.visible' => 1,
        ),
      ));
      foreach ($updates as $update) {
        $updatedClientId = (int) $update['DailyMonitoringUpdate']['daily_monitoring_client_id'];
        if (!isset($updateCounts[$updatedClientId])) {
          $updateCounts[$updatedClientId] = 0;
        }
        $updateCounts[$updatedClientId]++;
      }

      $deps = $this->DailyMonitoringDeployment->find('all', array(
        'recursive'  => -1,
        'fields'     => array('id', 'daily_monitoring_client_id', 'category', 'deployed'),
        'conditions' => array('DailyMonitoringDeployment.daily_monitoring_client_id' => $ids)
      ));

      $depIds = array();
      foreach ($deps as $d) { $depIds[] = $d['DailyMonitoringDeployment']['id']; }
      $dayLogs = $this->_logMap($depIds, $date);

      foreach ($deps as $d) {
        $d   = $d['DailyMonitoringDeployment'];
        $cid = $d['daily_monitoring_client_id'];
        if (isset($dayLogs[(int) $d['id']])) { $d['deployed'] = $dayLogs[(int) $d['id']]['deployed']; }
        if (!isset($counts[$cid][$d['category']])) {
          $counts[$cid][$d['category']] = array('deployed' => 0, 'total' => 0);
        }
        $counts[$cid][$d['category']]['total']++;
        if ($d['deployed']) {
          $counts[$cid][$d['category']]['deployed']++;
        }
      }

      $sums = $this->DailyMonitoringSummary->find('all', array(
        'recursive'  => -1,
        'conditions' => array('DailyMonitoringSummary.daily_monitoring_client_id' => $ids)
      ));
      foreach ($sums as $s) {
        $summaries[$s['DailyMonitoringSummary']['daily_monitoring_client_id']] = $s['DailyMonitoringSummary'];
      }

    }

    $cards  = array();
    $active = 0;

    foreach ($clients as $r) {

      $c   = $r['DailyMonitoringClient'];
      $cid = $c['id'];

      if ((int) $c['active_status'] === 1) { $active++; }

      $deployment = array();
      foreach ($this->categories as $cat) {
        $deployment[$cat] = isset($counts[$cid][$cat]) ? $counts[$cid][$cat] : array('deployed' => 0, 'total' => 0);
      }

      $latest = $this->DailyMonitoringEmployeeLog->find('first', array(
        'recursive'  => -1,
        'conditions' => array(
          'DailyMonitoringEmployeeLog.daily_monitoring_client_id' => $cid,
          'DailyMonitoringEmployeeLog.log_date <=' => $date,
        ),
        'order'      => array('DailyMonitoringEmployeeLog.log_date' => 'DESC', 'DailyMonitoringEmployeeLog.id' => 'DESC')
      ));

      $s = isset($summaries[$cid]) ? $summaries[$cid] : array();

      $cards[] = array(
        'id'               => (int) $cid,
        'client_name'      => $c['client_name'],
        'active_status'    => (int) $c['active_status'],
        'daily_updates_count' => isset($updateCounts[$cid]) ? $updateCounts[$cid] : 0,
        'deployment'       => $deployment,
        'registered'       => isset($s['registered_count']) ? $this->_intOrNull($s['registered_count']) : null,
        'not_registered'   => isset($s['not_registered_count']) ? $this->_intOrNull($s['not_registered_count']) : null,
        'latest_log_date'  => $latest ? $latest['DailyMonitoringEmployeeLog']['log_date'] : null,
        'latest_log_count' => $latest ? $this->_intOrNull($latest['DailyMonitoringEmployeeLog']['employee_count']) : null,
      );

    }

    return array(
      'ok'      => true,
      'summary' => array(
        'total'    => count($cards),
        'active'   => $active,
        'inactive' => count($cards) - $active
      ),
      'clients' => $cards
    );

  }

  public function print_report() {
    $query = $this->request->query;
    foreach (array('generated_report_reference', 'preview_reference') as $referenceField) {
      if (isset($query[$referenceField]) && !is_scalar($query[$referenceField])) {
        $this->response->statusCode(400);
        return $this->_fail('Invalid generated report reference.');
      }
    }
    $generatedReportReference = '';
    foreach (array('generated_report_reference', 'preview_reference') as $referenceField) {
      if (isset($query[$referenceField])
        && preg_match('/^[A-Z]{2}-[0-9]{5,}$/', (string)$query[$referenceField])) {
        $generatedReportReference = (string)$query[$referenceField];
        break;
      }
    }
    if (isset($query['date']) && !is_scalar($query['date'])) {
      $this->response->statusCode(400);
      return $this->_fail('Invalid report date.');
    }
    if (isset($query['daily_monitoring_client_id']) && !is_scalar($query['daily_monitoring_client_id'])) {
      $this->response->statusCode(400);
      return $this->_fail('Invalid client filter.');
    }
    // $date = isset($query['date']) ? (string) $query['date'] : date('Y-m-d');
    $date = isset($query['date']) ? trim((string) $query['date']) : '';
    $hasDate = $date !== '' && $this->_validDate($date);
    $clientId = isset($query['daily_monitoring_client_id']) ? (string) $query['daily_monitoring_client_id'] : '';

    // if (!$this->_validDate($date) || date('Y-m-d', strtotime($date)) !== $date) {
    //   $this->response->statusCode(400);
    //   return $this->_fail('A valid report date is required.');
    // }
    if ($clientId !== '' && (!ctype_digit($clientId) || (int) $clientId < 1)) {
      $this->response->statusCode(400);
      return $this->_fail('Invalid client filter.');
    }
    $clientId = $clientId === '' ? 0 : (int) $clientId;
    if ($clientId) {
      $client = $this->DailyMonitoringClient->find('first', array(
        'conditions' => array('DailyMonitoringClient.id' => $clientId, 'DailyMonitoringClient.visible' => 1),
        'fields' => array('DailyMonitoringClient.client_name'),
        'recursive' => -1,
      ));
      if (empty($client)) {
        $this->response->statusCode(404);
        return $this->_fail('Daily Monitoring client not found.');
      }
      $clientLabel = $client['DailyMonitoringClient']['client_name'];
    } else {
      $clientLabel = 'ALL CLIENTS';
    }

    // ---- daily updates for the selected date / client ----
    // $updateConditions = array('DailyMonitoringUpdate.update_date' => $date);
    // $updateConditions = array();
    $updateConditions = array('DailyMonitoringUpdate.visible' => 1); 
    if ($hasDate) {
      $updateConditions['DailyMonitoringUpdate.update_date'] = $date;
    }
    if ($clientId) {
      $updateConditions['DailyMonitoringUpdate.daily_monitoring_client_id'] = $clientId;
    }
    $updateRows = $this->DailyMonitoringUpdate->find('all', array(
      'recursive'  => -1,
      'contain'    => array(
        'DailyMonitoringUpdateAttachment' => array(
          'conditions' => array('DailyMonitoringUpdateAttachment.visible' => 1)
        )
      ),
      'conditions' => $updateConditions,
      'order'      => array('DailyMonitoringUpdate.update_date' => 'DESC', 'DailyMonitoringUpdate.id' => 'DESC')
    ));

    $clientNames = $this->DailyMonitoringClient->find('list', array(
      'fields'    => array('DailyMonitoringClient.id', 'DailyMonitoringClient.client_name'),
      'recursive' => -1,
    ));

    require("wordwrap.php");
    $pdf = new ConductPDF('L', 'mm', array(215.9, 330.2));
    $pdf->letterhead = true;
    $pdf->footerSystem = true;
    $pdf->SetMargins(13, 10, 13);
    $pdf->AliasNbPages();

    $heads  = array('DATE', 'CLIENT', 'SUBMITTED BY', 'REMARKS', 'FILES');
    $widths = $pdf->fitWidths(array(28, 55, 45, 95, 80));
    $pdf->bodyHeaderFn = function ($pdf) use ($date, $hasDate, $clientLabel, $heads, $widths, $generatedReportReference) {
      if ($generatedReportReference !== '') {
        $x = $pdf->GetX();
        $y = $pdf->GetY();
        $refW = 70;
        $pdf->SetFont('Times', 'B', 8);
        $pdf->SetXY($pdf->GetPageWidth() - 13 - $refW, 12);
        $pdf->Cell($refW, 5, 'REF NO: ' . $generatedReportReference, 0, 0, 'R');
        $pdf->SetXY($x, $y);   // restore position so the title stays where it was
      }
      $pdf->SetFont('Times', 'B', 14);
      $pdf->Cell(0, 7, 'DAILY MONITORING REPORT', 0, 1, 'C');
      $pdf->SetFont('Times', '', 10);
      // $pdf->Cell(0, 5, 'UPDATE DATE: ' . date('m/d/Y', strtotime($date)) . '    CLIENT: ' . strtoupper($clientLabel), 0, 1, 'C');
      $pdf->Cell(0, 5, 'UPDATE DATE: ' . ($hasDate ? date('m/d/Y', strtotime($date)) : 'ALL DATES') . '    CLIENT: ' . strtoupper($clientLabel), 0, 1, 'C');
      $pdf->Ln(2);
      $pdf->SetFont('Times', 'B', 12);
      $pdf->SetFillColor(217, 234, 211);
      foreach ($heads as $index => $head) {
        $pdf->Cell($widths[$index], 8, $head, 1, 0, 'C', true);
      }
      $pdf->Ln();
    };

    $pdf->AddPage('L');
    $pdf->SetFont('Times', '', 12);
    $pdf->rowLineHeight = 6;
    $pdf->SetWidths($widths);
    $pdf->SetAligns(array('C', 'L', 'L', 'L', 'L'));

    if (!empty($updateRows)) {
      foreach ($updateRows as $row) {
        $u = $row['DailyMonitoringUpdate'];
        $files = array();
        foreach ($row['DailyMonitoringUpdateAttachment'] as $attachment) {
          $files[] = $attachment['original_name'];
        }
        $cid = (int) $u['daily_monitoring_client_id'];
        $pdf->Row2(array(
          date('M j, Y', strtotime($u['update_date'])),
          strtoupper(isset($clientNames[$cid]) ? $clientNames[$cid] : '-'),
          $u['submitted_by'],
          $u['remarks'] !== '' ? $u['remarks'] : '-',
          !empty($files) ? implode("\n", $files) : 'None'
        ));
      }
    } else {
      $pdf->Cell(0, 6, 'No data available.', 1, 1, 'C');
    }

    $pdf->NameStamp($this->printedByName(), $this->printedByPosition());
    $pdf->output();
    exit();
  }

  //   $data = $this->_dashboardData($date, $clientId);
  //   require("wordwrap.php");
  //   $pdf = new ConductPDF('L', 'mm', array(215.9, 330.2));
  //   $pdf->letterhead = true;
  //   $pdf->footerSystem = true;
  //   $pdf->SetMargins(13, 10, 13);
  //   $pdf->AliasNbPages();

  //   $heads = array('CLIENT', 'STATUS', 'REGISTERED', 'NOT REGISTERED', 'LATEST LOG', 'EMPLOYEES', 'BIOMETRICS', 'PURSER SCANNER', 'TELLER SCANNER');
  //   $widths = $pdf->fitWidths(array(48, 20, 20, 24, 24, 20, 28, 32, 32));
  //   $pdf->bodyHeaderFn = function ($pdf) use ($date, $clientLabel, $heads, $widths, $generatedReportReference) {
  //     if ($generatedReportReference !== '') {
  //       $pdf->SetFont('Times', 'I', 9);
  //       $pdf->Cell(0, 5, 'REF NO: ' . $generatedReportReference, 0, 1, 'C');
  //     }
  //     $pdf->SetFont('Times', 'B', 14);
  //     $pdf->Cell(0, 7, 'DAILY MONITORING REPORT', 0, 1, 'C');
  //     $pdf->SetFont('Times', '', 10);
  //     $pdf->Cell(0, 5, 'REPORT DATE: ' . date('m/d/Y', strtotime($date)) . '    CLIENT: ' . strtoupper($clientLabel), 0, 1, 'C');
  //     $pdf->Ln(2);
  //     $pdf->SetFont('Arial', 'B', 7);
  //     $pdf->SetFillColor(217, 234, 211);
  //     foreach ($heads as $index => $head) {
  //       $pdf->Cell($widths[$index], 8, $head, 1, 0, 'C', true);
  //     }
  //     $pdf->Ln();
  //   };

  //   $pdf->AddPage('L');
  //   $pdf->SetFont('Arial', '', 7);
  //   $pdf->SetWidths($widths);
  //   $pdf->SetAligns(array('L', 'C', 'C', 'C', 'C', 'C', 'C', 'C', 'C'));
  //   if (!empty($data['clients'])) {
  //     foreach ($data['clients'] as $client) {
  //       $row = array(
  //         $client['client_name'],
  //         $client['active_status'] ? 'ACTIVE' : 'INACTIVE',
  //         $client['registered'] === null ? '' : $client['registered'],
  //         $client['not_registered'] === null ? '' : $client['not_registered'],
  //         $client['latest_log_date'] ? date('m/d/Y', strtotime($client['latest_log_date'])) : '',
  //         $client['latest_log_count'] === null ? '' : $client['latest_log_count'],
  //       );
  //       foreach ($this->categories as $category) {
  //         $deployment = $client['deployment'][$category];
  //         $row[] = $deployment['deployed'] . ' / ' . $deployment['total'];
  //       }
  //       $pdf->Row2($row);
  //     }
  //   } else {
  //     $pdf->Cell(0, 6, 'No data available.', 1, 1, 'C');
  //   }

  //   $pdf->NameStamp($this->printedByName(), $this->printedByPosition());
  //   $pdf->output();
  //   exit();

  // }

  // ------------------------------------------------------------
  // CLIENT TAB
  // ------------------------------------------------------------

  /**
   * Everything one client tab needs, in one call.
   * GET /api/daily_monitorings/get_client_data?daily_monitoring_client_id=1&month=2026-09
   */
  public function get_client_data() {

    $clientId = isset($this->request->query['daily_monitoring_client_id'])
      ? (int) $this->request->query['daily_monitoring_client_id'] : 0;

    if (!$clientId || !$this->DailyMonitoringClient->exists($clientId)) {
      return $this->_fail('Unknown client.');
    }

    $month = $this->_month();

    // Deployments for the chosen report date
    $date        = $this->_date();
    $deployments = $this->_deployments($clientId, $date);

    // Summary (defaults if none yet)
    $sum = $this->DailyMonitoringSummary->find('first', array(
      'recursive'  => -1,
      'conditions' => array('DailyMonitoringSummary.daily_monitoring_client_id' => $clientId)
    ));
    $s = $sum ? $sum['DailyMonitoringSummary'] : array();

    $summary = array(
      'registered_count'              => isset($s['registered_count']) ? $this->_intOrNull($s['registered_count']) : null,
      'not_registered_count'          => isset($s['not_registered_count']) ? $this->_intOrNull($s['not_registered_count']) : null,
      'not_registered_reason'         => isset($s['not_registered_reason']) ? $s['not_registered_reason'] : '',
      'not_registered_payroll_count'  => isset($s['not_registered_payroll_count']) ? $this->_intOrNull($s['not_registered_payroll_count']) : null,
      'not_registered_payroll_reason' => isset($s['not_registered_payroll_reason']) ? $s['not_registered_payroll_reason'] : '',
    );

    // Employee logs
    $logs = array();
    $logRows = $this->DailyMonitoringEmployeeLog->find('all', array(
      'recursive'  => -1,
      'conditions' => array('DailyMonitoringEmployeeLog.daily_monitoring_client_id' => $clientId),
      'order'      => array('DailyMonitoringEmployeeLog.log_date' => 'ASC', 'DailyMonitoringEmployeeLog.id' => 'ASC')
    ));
    foreach ($logRows as $r) {
      $l                   = $r['DailyMonitoringEmployeeLog'];
      $l['id']             = (int) $l['id'];
      $l['employee_count'] = $this->_intOrNull($l['employee_count']);
      $logs[]              = $l;
    }

    // Payroll runs
    $payrolls = array();
    $payRows = $this->DailyMonitoringPayroll->find('all', array(
      'recursive'  => -1,
      'conditions' => array('DailyMonitoringPayroll.daily_monitoring_client_id' => $clientId),
      'order'      => array('DailyMonitoringPayroll.id' => 'ASC')
    ));
    foreach ($payRows as $r) {
      $p                  = $r['DailyMonitoringPayroll'];
      $p['id']            = (int) $p['id'];
      $p['payroll_count'] = $this->_intOrNull($p['payroll_count']);
      $payrolls[]         = $p;
    }

    $this->_json(array(
      'ok'          => true,
      'deployments' => $deployments,
      'date'        => $date,
      'summary'     => $summary,
      'logs'        => $logs,
      'payrolls'    => $payrolls,
      'month'       => $month,
      'grid'        => $this->_grid($clientId, $month)
    ));

  }

  /**
   * Month-grid data only (used when the month/year selector changes).
   * GET /api/daily_monitorings/get_grid?daily_monitoring_client_id=1&month=2026-09
   */
  public function get_grid() {

    $clientId = isset($this->request->query['daily_monitoring_client_id'])
      ? (int) $this->request->query['daily_monitoring_client_id'] : 0;

    if (!$clientId) { return $this->_fail('daily_monitoring_client_id is required.'); }

    $month = $this->_month();

    $this->_json(array('ok' => true, 'month' => $month, 'grid' => $this->_grid($clientId, $month)));

  }

  /**
   * Deployment lists for one date (used when the report date changes).
   * GET /api/daily_monitorings/get_deployments?daily_monitoring_client_id=1&date=2026-09-28
   */
  public function get_deployments() {

    $clientId = isset($this->request->query['daily_monitoring_client_id'])
      ? (int) $this->request->query['daily_monitoring_client_id'] : 0;

    if (!$clientId) { return $this->_fail('daily_monitoring_client_id is required.'); }

    $date = $this->_date();

    $this->_json(array('ok' => true, 'date' => $date, 'deployments' => $this->_deployments($clientId, $date)));

  }

  // ------------------------------------------------------------
  // DEPLOYMENTS
  // ------------------------------------------------------------

  /**
   * Existing unit (id given): saves deployed + remarks for log_date.
   * New unit (no id): creates the branch/vessel, and saves its status for log_date.
   * POST /api/daily_monitorings/save_deployment
   *   { id?, log_date, deployed, remarks,
   *     daily_monitoring_client_id?, category?, unit_name?, sort_order? }
   */
  public function save_deployment() {

    $data     = $this->request->data;
    $date     = isset($data['log_date']) && $this->_validDate($data['log_date']) ? $data['log_date'] : date('Y-m-d');
    $deployed = !empty($data['deployed']);
    $remarks  = isset($data['remarks']) ? $data['remarks'] : '';

    // ---- existing unit: daily status only ----
    if (!empty($data['id'])) {

      $depId = (int) $data['id'];

      if (!$this->DailyMonitoringDeployment->exists($depId)) {
        return $this->_fail('Unknown branch/vessel.');
      }

      $ok = $this->_saveDeploymentLog($depId, $date, $deployed, $remarks);

      return $this->_json(array('ok' => $ok, 'id' => $depId));
    }

    // ---- new unit ----
    if (empty($data['daily_monitoring_client_id']) || empty($data['unit_name'])
        || empty($data['category']) || !in_array($data['category'], $this->categories)) {
      return $this->_fail('client, category and unit_name are required.');
    }

    $this->DailyMonitoringDeployment->create();
    $saved = $this->DailyMonitoringDeployment->save(array(
      'daily_monitoring_client_id' => (int) $data['daily_monitoring_client_id'],
      'category'                   => $data['category'],
      'unit_name'                  => $data['unit_name'],
      'deployed'                   => $deployed ? 1 : 0,
      'sort_order'                 => isset($data['sort_order']) ? (int) $data['sort_order'] : 0
    ));

    if (!$saved) { return $this->_json(array('ok' => false, 'id' => null)); }

    $newId = (int) $this->DailyMonitoringDeployment->id;
    $this->_saveDeploymentLog($newId, $date, $deployed, $remarks);

    $this->_json(array('ok' => true, 'id' => $newId));

  }

  // ------------------------------------------------------------
  // SUMMARY (registered / not registered)
  // ------------------------------------------------------------

  /**
   * POST /api/daily_monitorings/save_summary
   *   { daily_monitoring_client_id, registered_count, not_registered_count,
   *     not_registered_reason, not_registered_payroll_count, not_registered_payroll_reason }
   */
  public function save_summary() {

    $d        = $this->request->data;
    $clientId = !empty($d['daily_monitoring_client_id']) ? (int) $d['daily_monitoring_client_id'] : 0;

    if (!$clientId) { return $this->_fail('daily_monitoring_client_id is required.'); }

    $row = array(
      'daily_monitoring_client_id'    => $clientId,
      'registered_count'              => $this->_intOrNull(isset($d['registered_count']) ? $d['registered_count'] : null),
      'not_registered_count'          => $this->_intOrNull(isset($d['not_registered_count']) ? $d['not_registered_count'] : null),
      'not_registered_reason'         => isset($d['not_registered_reason']) ? $d['not_registered_reason'] : '',
      'not_registered_payroll_count'  => $this->_intOrNull(isset($d['not_registered_payroll_count']) ? $d['not_registered_payroll_count'] : null),
      'not_registered_payroll_reason' => isset($d['not_registered_payroll_reason']) ? $d['not_registered_payroll_reason'] : '',
    );

    $existing = $this->DailyMonitoringSummary->find('first', array(
      'recursive'  => -1,
      'conditions' => array('DailyMonitoringSummary.daily_monitoring_client_id' => $clientId)
    ));

    if ($existing) {
      $this->DailyMonitoringSummary->id = $existing['DailyMonitoringSummary']['id'];
    } else {
      $this->DailyMonitoringSummary->create();
    }

    $this->_json(array('ok' => (bool) $this->DailyMonitoringSummary->save($row)));

  }

  // ------------------------------------------------------------
  // EMPLOYEE LOGS
  // ------------------------------------------------------------

  /**
   * POST /api/daily_monitorings/save_log
   *   { id?, daily_monitoring_client_id, log_date, employee_count, remarks }
   */
  public function save_log() {

    $d = $this->request->data;

    if (empty($d['daily_monitoring_client_id']) || !$this->_validDate(isset($d['log_date']) ? $d['log_date'] : null)) {
      return $this->_fail('client and a valid log_date (YYYY-MM-DD) are required.');
    }

    $row = array(
      'daily_monitoring_client_id' => (int) $d['daily_monitoring_client_id'],
      'log_date'                   => $d['log_date'],
      'employee_count'             => $this->_intOrNull(isset($d['employee_count']) ? $d['employee_count'] : null),
      'remarks'                    => isset($d['remarks']) ? $d['remarks'] : '',
    );

    if (!empty($d['id'])) {
      $this->DailyMonitoringEmployeeLog->id = (int) $d['id'];
    } else {
      $this->DailyMonitoringEmployeeLog->create();
    }

    $saved = $this->DailyMonitoringEmployeeLog->save($row);

    $this->_json(array('ok' => (bool) $saved, 'id' => $saved ? (int) $this->DailyMonitoringEmployeeLog->id : null));

  }

  /** POST /api/daily_monitorings/delete_log { id } */
  public function delete_log() {

    $id = isset($this->request->data['id']) ? (int) $this->request->data['id'] : 0;

    $this->_json(array('ok' => (bool) ($id && $this->DailyMonitoringEmployeeLog->delete($id))));

  }

  // ------------------------------------------------------------
  // PAYROLL
  // ------------------------------------------------------------

  /**
   * POST /api/daily_monitorings/save_payroll
   *   { id?, daily_monitoring_client_id, payroll_count, cut_off, disbursed }
   */
  public function save_payroll() {

    $d = $this->request->data;

    if (empty($d['daily_monitoring_client_id'])) {
      return $this->_fail('daily_monitoring_client_id is required.');
    }

    $row = array(
      'daily_monitoring_client_id' => (int) $d['daily_monitoring_client_id'],
      'payroll_count'              => $this->_intOrNull(isset($d['payroll_count']) ? $d['payroll_count'] : null),
      'cut_off'                    => isset($d['cut_off']) ? $d['cut_off'] : '',
      'disbursed'                  => isset($d['disbursed']) ? $d['disbursed'] : '',
    );

    if (!empty($d['id'])) {
      $this->DailyMonitoringPayroll->id = (int) $d['id'];
    } else {
      $this->DailyMonitoringPayroll->create();
    }

    $saved = $this->DailyMonitoringPayroll->save($row);

    $this->_json(array('ok' => (bool) $saved, 'id' => $saved ? (int) $this->DailyMonitoringPayroll->id : null));

  }

  /** POST /api/daily_monitorings/delete_payroll { id } */
  public function delete_payroll() {

    $id = isset($this->request->data['id']) ? (int) $this->request->data['id'] : 0;

    $this->_json(array('ok' => (bool) ($id && $this->DailyMonitoringPayroll->delete($id))));

  }

  // ------------------------------------------------------------
  // MONTHLY GRID CELLS
  // ------------------------------------------------------------

  /**
   * Set one cell. status 0 clears it, 1 = done, 2 = flagged.
   * POST /api/daily_monitorings/save_grid_cell
   *   { daily_monitoring_deployment_id, entry_date, status }
   */
  public function save_grid_cell() {

    $d      = $this->request->data;
    $depId  = !empty($d['daily_monitoring_deployment_id']) ? (int) $d['daily_monitoring_deployment_id'] : 0;
    $date   = isset($d['entry_date']) ? $d['entry_date'] : null;
    $status = isset($d['status']) ? (int) $d['status'] : -1;

    if (!$depId || !$this->_validDate($date) || $status < 0 || $status > 2) {
      return $this->_fail('Invalid cell.');
    }

    $existing = $this->DailyMonitoringGridEntry->find('first', array(
      'recursive'  => -1,
      'conditions' => array(
        'DailyMonitoringGridEntry.daily_monitoring_deployment_id' => $depId,
        'DailyMonitoringGridEntry.entry_date'                     => $date
      )
    ));

    if ($status === 0) {
      if ($existing) {
        $this->DailyMonitoringGridEntry->delete($existing['DailyMonitoringGridEntry']['id']);
      }
      return $this->_json(array('ok' => true));
    }

    if ($existing) {
      $this->DailyMonitoringGridEntry->id = $existing['DailyMonitoringGridEntry']['id'];
    } else {
      $this->DailyMonitoringGridEntry->create();
    }

    $saved = $this->DailyMonitoringGridEntry->save(array(
      'daily_monitoring_deployment_id' => $depId,
      'entry_date'                     => $date,
      'status'                         => $status
    ));

    $this->_json(array('ok' => (bool) $saved));

  }

  public function get_updates() {
    // if (!$this->_hasDailyMonitoringAccess()) {
    //   $this->response->statusCode(403);
    //   return $this->_fail('You do not have permission to view daily updates.');
    // }
    $clientId = isset($this->request->query['daily_monitoring_client_id'])
      ? (int)$this->request->query['daily_monitoring_client_id'] : 0;
    if (!$clientId) {
      return $this->_fail('Choose a client.');
    }
    $rows = $this->DailyMonitoringUpdate->find('all', array(
      'recursive' => -1,
      'contain' => array(
        'DailyMonitoringUpdateAttachment' => array(
          'conditions' => array('DailyMonitoringUpdateAttachment.visible' => 1)
        )
      ),
      'conditions' => array(
        'DailyMonitoringUpdate.daily_monitoring_client_id' => $clientId,
        'DailyMonitoringUpdate.visible' => 1
      ),
      'order' => array('DailyMonitoringUpdate.update_date' => 'DESC', 'DailyMonitoringUpdate.id' => 'DESC'),
      'limit' => 100
    ));
    $updates = array();
    foreach ($rows as $row) {
      $update = $row['DailyMonitoringUpdate'];
      $update['update_date_label'] = date('M j, Y', strtotime($update['update_date']));
      unset($update['visible']);
      unset($update['user_id']);
      $update['attachments'] = array();
      foreach ($row['DailyMonitoringUpdateAttachment'] as $attachment) {
          $ext = strtolower(pathinfo($attachment['original_name'], PATHINFO_EXTENSION));
          $downloadUrl = Router::url(
            '/api/daily_monitorings/download_update_attachment/' . (int)$attachment['id'],
            true
          );
          $update['attachments'][] = array(
            'id' => (int)$attachment['id'],
            'original_name' => $attachment['original_name'],
            'file_size' => (int)$attachment['file_size'],
            'can_view' => in_array($ext, array('pdf', 'jpg', 'jpeg', 'png', 'txt'), true),
            'view_url' => $downloadUrl . '?inline=1',
            'download_url' => $downloadUrl
          );
      }
      $updates[] = $update;
    }
    $this->_json(array('ok' => true, 'data' => $updates));
  }

  public function save_update() {
    if (!$this->_hasDailyMonitoringAccess()) {
      $this->response->statusCode(403);
      return $this->_fail('You do not have permission to add daily updates.');
    }
    if (!$this->request->is('post')) {
      $this->response->statusCode(405);
      return $this->_fail('Use POST to add a daily update.');
    }
    if (empty($_POST) && empty($_FILES) && !empty($_SERVER['CONTENT_LENGTH'])) {
      return $this->_fail('The upload is larger than the server limit.');
    }

    $data = isset($this->request->data['DailyMonitoringUpdate'])
      ? $this->request->data['DailyMonitoringUpdate'] : array();
    $submittedBy = isset($data['submitted_by']) && is_scalar($data['submitted_by'])
      ? trim($data['submitted_by']) : '';
    $remarks = isset($data['remarks']) && is_scalar($data['remarks'])
      ? trim($data['remarks']) : '';
    $date = isset($data['update_date']) && is_scalar($data['update_date'])
      ? $data['update_date'] : '';

    $clientId = isset($data['daily_monitoring_client_id']) && is_scalar($data['daily_monitoring_client_id'])
      ? (int)$data['daily_monitoring_client_id'] : 0;
    if (!$clientId || !$this->DailyMonitoringClient->exists($clientId)) {
      return $this->_fail('Choose a client first.');
    }   

    $parsedDate = DateTime::createFromFormat('!Y-m-d', $date);
    if ($submittedBy === '' || mb_strlen($submittedBy) > 150) {
      return $this->_fail('Enter a submitter name (up to 150 characters).');
    }
    if (!$parsedDate || $parsedDate->format('Y-m-d') !== $date) {
      return $this->_fail('Choose a valid update date.');
    }
    if (mb_strlen($remarks) > 20000) {
      return $this->_fail('Remarks must be 20,000 characters or fewer.');
    }

    $files = isset($_FILES['files']) ? $_FILES['files'] : null;
    $uploads = array();
    if ($files && isset($files['name'])) {
      foreach ((array)$files['name'] as $index => $originalName) {
        if ($originalName === '') {
          continue;
        }
        if (!is_scalar($originalName)) {
          return $this->_fail('A selected file has invalid upload data.');
        }
        $originalName = basename(str_replace('\\', '/', $originalName));
        $error = isset($files['error'][$index]) ? $files['error'][$index] : UPLOAD_ERR_NO_FILE;
        $size = isset($files['size'][$index]) ? (int)$files['size'][$index] : 0;
        $tmpName = isset($files['tmp_name'][$index]) ? $files['tmp_name'][$index] : '';
        if (!is_scalar($tmpName)) {
          return $this->_fail('A selected file has invalid upload data.');
        }
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if ($error !== UPLOAD_ERR_OK) {
          return $this->_fail('A selected file could not be uploaded (code ' . (int)$error . ').');
        }
        if ($size > 20971520) {
          return $this->_fail($originalName . ' exceeds the 20 MB file limit.');
        }
        if (!in_array($extension, $this->dailyUpdateAllowedExtensions, true)) {
          return $this->_fail($originalName . ' has a file type that is not allowed.');
        }
        if (!is_uploaded_file($tmpName)) {
          return $this->_fail('A selected file is not a valid upload.');
        }
        $uploads[] = array(
          'original_name' => mb_substr($originalName, 0, 255),
          'extension' => $extension,
          'size' => $size,
          'tmp_name' => $tmpName
        );
        if (count($uploads) > 10) {
          return $this->_fail('Choose no more than 10 files per daily update.');
        }
      }
    }

    $userId = (int)$this->Session->read('Auth.User.id');
    $this->DailyMonitoringUpdate->create();
    $saved = $this->DailyMonitoringUpdate->save(array(
      'daily_monitoring_client_id' => $clientId,
      'submitted_by' => $submittedBy,
      'remarks' => $remarks,
      'update_date' => $date,
      'user_id' => $userId ? $userId : null
    ));
    if (!$saved) {
      return $this->_fail('Daily update could not be saved.');
    }
    $updateId = (int)$this->DailyMonitoringUpdate->id;
    $directory = $this->_dailyUpdateDirectory($updateId);
    if (!is_dir($directory) && !mkdir($directory, 0755, true)) {
      $this->DailyMonitoringUpdate->delete($updateId);
      return $this->_fail('The daily update upload folder could not be created.');
    }

    $storedPaths = array();
    foreach ($uploads as $upload) {
      try {
        $storedName = bin2hex(random_bytes(16)) . '.' . $upload['extension'];
      } catch (Exception $exception) {
        CakeLog::error('Unable to generate a daily monitoring attachment filename: ' . $exception->getMessage());
        $this->DailyMonitoringUpdate->delete($updateId);
        foreach ($storedPaths as $path) { @unlink($path); }
        return $this->_fail('A secure filename could not be generated for an attachment.');
      }
      $path = $directory . DS . $storedName;
      if (!move_uploaded_file($upload['tmp_name'], $path)) {
        $this->DailyMonitoringUpdate->delete($updateId);
        foreach ($storedPaths as $storedPath) { @unlink($storedPath); }
        return $this->_fail('An attachment could not be stored. The daily update was not saved.');
      }
      $storedPaths[] = $path;
      $mime = 'application/octet-stream';
      if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
          $detected = finfo_file($finfo, $path);
          if (is_string($detected) && $detected !== '') { $mime = $detected; }
          finfo_close($finfo);
        }
      }
      $this->DailyMonitoringUpdateAttachment->create();
      if (!$this->DailyMonitoringUpdateAttachment->save(array(
        'daily_monitoring_update_id' => $updateId,
        'original_name' => $upload['original_name'],
        'stored_name' => $storedName,
        'mime_type' => $mime,
        'file_size' => $upload['size']
      ))) {
        CakeLog::error('Unable to save metadata for daily monitoring update attachment on update ' . $updateId . '.');
        $this->DailyMonitoringUpdate->delete($updateId);
        foreach ($storedPaths as $storedPath) { @unlink($storedPath); }
        return $this->_fail('An attachment could not be recorded. The daily update was not saved.');
      }
    }
    $this->_json(array('ok' => true, 'msg' => 'Daily update saved.'));
  }

  /**
   * POST (multipart) /api/daily_monitorings/update_update
   *   DailyMonitoringUpdate[id|submitted_by|remarks|update_date],
   *   delete_attachment_ids[], files[]
   */
  public function update_update() {
    if (!$this->_hasDailyMonitoringAccess()) {
      $this->response->statusCode(403);
      return $this->_fail('You do not have permission to edit daily updates.');
    }
    if (!$this->request->is('post')) {
      $this->response->statusCode(405);
      return $this->_fail('Use POST to edit a daily update.');
    }
    if (empty($_POST) && empty($_FILES) && !empty($_SERVER['CONTENT_LENGTH'])) {
      return $this->_fail('The upload is larger than the server limit.');
    }

    $data = isset($this->request->data['DailyMonitoringUpdate'])
      ? $this->request->data['DailyMonitoringUpdate'] : array();
    $id = isset($data['id']) && is_scalar($data['id']) ? (int)$data['id'] : 0;
    $submittedBy = isset($data['submitted_by']) && is_scalar($data['submitted_by']) ? trim($data['submitted_by']) : '';
    $remarks = isset($data['remarks']) && is_scalar($data['remarks']) ? trim($data['remarks']) : '';
    $date = isset($data['update_date']) && is_scalar($data['update_date']) ? $data['update_date'] : '';

    $existing = $id ? $this->DailyMonitoringUpdate->find('first', array(
      'recursive' => -1,
      'conditions' => array('DailyMonitoringUpdate.id' => $id, 'DailyMonitoringUpdate.visible' => 1)
    )) : null;
    if (empty($existing)) {
      return $this->_fail('Daily update not found.');
    }

    $parsedDate = DateTime::createFromFormat('!Y-m-d', $date);
    if ($submittedBy === '' || mb_strlen($submittedBy) > 150) {
      return $this->_fail('Enter a submitter name (up to 150 characters).');
    }
    if (!$parsedDate || $parsedDate->format('Y-m-d') !== $date) {
      return $this->_fail('Choose a valid update date.');
    }
    if (mb_strlen($remarks) > 20000) {
      return $this->_fail('Remarks must be 20,000 characters or fewer.');
    }

    // attachments the user removed (only ones that belong to this update)
    $removeIds = array();
    if (isset($this->request->data['delete_attachment_ids'])) {
      foreach ((array)$this->request->data['delete_attachment_ids'] as $rid) {
        if (is_scalar($rid) && (int)$rid > 0) { $removeIds[] = (int)$rid; }
      }
    }
    $validRemoveIds = array();
    if (!empty($removeIds)) {
      $rows = $this->DailyMonitoringUpdateAttachment->find('all', array(
        'recursive' => -1,
        'fields' => array('DailyMonitoringUpdateAttachment.id'),
        'conditions' => array(
          'DailyMonitoringUpdateAttachment.id' => $removeIds,
          'DailyMonitoringUpdateAttachment.daily_monitoring_update_id' => $id,
          'DailyMonitoringUpdateAttachment.visible' => 1
        )
      ));
      foreach ($rows as $r) { $validRemoveIds[] = (int)$r['DailyMonitoringUpdateAttachment']['id']; }
    }

    $uploads = $this->_collectUploads($uploadError);
    if ($uploadError !== null) { return $this->_fail($uploadError); }

    $currentCount = $this->DailyMonitoringUpdateAttachment->find('count', array(
      'recursive' => -1,
      'conditions' => array(
        'DailyMonitoringUpdateAttachment.daily_monitoring_update_id' => $id,
        'DailyMonitoringUpdateAttachment.visible' => 1
      )
    ));
    if ($currentCount - count($validRemoveIds) + count($uploads) > 10) {
      return $this->_fail('A daily update can have no more than 10 files.');
    }

    // store new files first so a failure leaves everything untouched
    $storeError = $this->_storeUploads($id, $uploads);
    if ($storeError !== null) { return $this->_fail($storeError); }

    $this->DailyMonitoringUpdate->id = $id;
    if (!$this->DailyMonitoringUpdate->save(array(
      'submitted_by' => $submittedBy,
      'remarks' => $remarks,
      'update_date' => $date
    ))) {
      return $this->_fail('Daily update could not be saved.');
    }

    if (!empty($validRemoveIds)) {
      $this->DailyMonitoringUpdateAttachment->updateAll(
        array('DailyMonitoringUpdateAttachment.visible' => 0),
        array('DailyMonitoringUpdateAttachment.id' => $validRemoveIds)
      );
    }

    $this->_json(array('ok' => true, 'msg' => 'Daily update has been updated.'));
  }

  /** POST /api/daily_monitorings/delete_update { id } -> soft delete (visible = 0) */
  public function delete_update() {
    if (!$this->_hasDailyMonitoringAccess()) {
      $this->response->statusCode(403);
      return $this->_fail('You do not have permission to delete daily updates.');
    }
    $id = isset($this->request->data['id']) ? (int)$this->request->data['id'] : 0;
    $existing = $id ? $this->DailyMonitoringUpdate->find('first', array(
      'recursive' => -1,
      'conditions' => array('DailyMonitoringUpdate.id' => $id, 'DailyMonitoringUpdate.visible' => 1)
    )) : null;
    if (empty($existing)) {
      return $this->_fail('Daily update not found.');
    }

    $this->DailyMonitoringUpdate->id = $id;
    if (!$this->DailyMonitoringUpdate->saveField('visible', 0)) {
      return $this->_fail('Daily update could not be deleted.');
    }
    $this->DailyMonitoringUpdateAttachment->updateAll(
      array('DailyMonitoringUpdateAttachment.visible' => 0),
      array('DailyMonitoringUpdateAttachment.daily_monitoring_update_id' => $id)
    );

    $this->_json(array('ok' => true, 'msg' => 'Daily update has been deleted.'));
  }

  public function download_update_attachment($id = null) {
    // if (!$this->_hasDailyMonitoringAccess()) {
    //   $this->response->statusCode(403);
    //   $this->autoRender = false;
    //   return $this->response->body('You do not have permission to view daily updates.');
    // }
    $row = $this->DailyMonitoringUpdateAttachment->find('first', array(
      'conditions' => array(
        'DailyMonitoringUpdateAttachment.id' => (int)$id,
        'DailyMonitoringUpdateAttachment.visible' => 1
      ),
      'recursive' => -1
    ));
    if (empty($row['DailyMonitoringUpdateAttachment'])) {
      $this->response->statusCode(404);
      $this->autoRender = false;
      return $this->response->body('Attachment not found.');
    }
    $attachment = $row['DailyMonitoringUpdateAttachment'];
    $path = $this->_dailyUpdateDirectory($attachment['daily_monitoring_update_id'])
      . DS . basename($attachment['stored_name']);
    if (!is_file($path) || !is_readable($path)) {
      $this->response->statusCode(404);
      $this->autoRender = false;
      return $this->response->body('Attachment not found.');
    }
    $contents = file_get_contents($path);
    if ($contents === false) {
      CakeLog::error('Unable to read daily monitoring attachment ' . (int)$id . '.');
      $this->response->statusCode(500);
      $this->autoRender = false;
      return $this->response->body('Attachment could not be loaded.');
    }
    $filename = str_replace(array('"', "\r", "\n"), '', basename($attachment['original_name']));
    $mime = preg_match('/^[a-z0-9.+-]+\/[a-z0-9.+-]+$/i', $attachment['mime_type'])
      ? $attachment['mime_type'] : 'application/octet-stream';
    $this->autoRender = false;
    $this->response->type($mime);
    // $this->response->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    $viewable = array('application/pdf', 'image/jpeg', 'image/png', 'text/plain');
    $inline = !empty($this->request->query['inline']) && in_array($mime, $viewable, true);
    $this->response->header(
      'Content-Disposition',
      ($inline ? 'inline' : 'attachment') . '; filename="' . $filename . '"'
    );
    $this->response->header('X-Content-Type-Options', 'nosniff');
    $this->response->header('Cache-Control', 'private, no-store');
    $this->response->body($contents);
    return $this->response;
  }

}
