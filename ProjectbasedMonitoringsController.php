<?php

/**
 * Project-Based Monitoring module.
 *
 * "Project" = a row in the existing `client_managements` table where
 * contract_type = 'PROJECT-BASED'. No separate projects table.
 *
 * Models expected:
 *   ClientManagement          -> existing `client_managements` table
 *   ProjectWorkplanActivity   -> `project_workplan_activities`, belongsTo ClientManagement,
 *                                self-referencing via parent_id (hasMany 'Children' / belongsTo 'Parent')
 *   ProjectTerm               -> `project_terms`, belongsTo ClientManagement (1:1)
 *   ProjectTorFile             -> `project_tor_files`, belongsTo ClientManagement (used by TOR sub-tab, not built yet)
 */
class ProjectbasedMonitoringsController extends AppController {

  public $layout = null;

  public $uses = array(
    'ClientManagement',
    'ProjectWorkplanActivity',
    'ProjectTerm',
    'ProjectTorFile',
  );

  const PROJECT_CONTRACT_TYPE = 'PROJECT-BASED';

  const TOR_MAX_BYTES = 10485760; // 10 MB

  private $torAllowedExt = array('pdf', 'doc', 'docx', 'xls', 'xlsx', 'png', 'jpg', 'jpeg');

  private function torDir($clientManagementId) {
    $dir = APP . 'uploads' . DS . 'tor' . DS . (int) $clientManagementId . DS;
    if (!is_dir($dir)) {
      mkdir($dir, 0775, true);
    }
    return $dir;
  }

  private function jsonOut($arr) {
    $this->response->type('json');
    $this->response->body(json_encode($arr));
  }



  /**
   * 'projectbased_monitorings' is REST-mapped via Router::mapResources()
   * in routes.php, so CakePHP already routes GET /api/projectbased_monitorings
   * here — the method name is just `index()`, same as any other
   * controller; there's no "projectbased_monitorings__index" naming.
   * (That double-underscore form only shows up in the Angular
   * templateUrl string, e.g. tmp + 'projectbased_monitorings__index',
   * which is unrelated to PHP method names.)
   *
   * Not needed by this module today since the Dashboard tab uses
   * get_dashboard() instead — left as a safe stub so a stray GET to
   * the bare resource URL doesn't error.
   */
  public function index() {
    $this->response->type('json');
    $this->response->body(json_encode(array('ok' => true, 'msg' => 'Use get_dashboard, get_workplan, etc.')));
  }

  public function beforeFilter() {
    parent::beforeFilter();
    // These are custom routes (see routes.php), not the REST-mapped
    // index/view/add/edit/delete actions, so there's no .json extension
    // on the URL for RequestHandler to key off. Respond with raw JSON
    // instead of relying on $this->set() + '_serialize'.
    $this->autoRender = false;
  }

  /**
   * Serves the Dashboard tab: project-count summary, an overall
   * per-project completion bar chart, and a per-project card list.
   *
   * A project's "percent complete" = completed LEAF activities /
   * total LEAF activities in its workplan (group headers like
   * "Planning" or "Development" don't count — only rows with no
   * children do).
   *
   * GET /api/projectbased_monitorings/get_dashboard
   */
  public function get_dashboard() {

    $clients = $this->ClientManagement->find('all', array(
      'recursive'  => -1,
      'conditions' => array(
        'ClientManagement.contract_type' => self::PROJECT_CONTRACT_TYPE,
        'ClientManagement.visible'       => true
      ),
      'order' => array('ClientManagement.client_name' => 'ASC')
    ));

    $clientIds = array();
    foreach ($clients as $row) {
      $clientIds[] = $row['ClientManagement']['id'];
    }

    $activitiesByClient = array();

    if (!empty($clientIds)) {

      $activities = $this->ProjectWorkplanActivity->find('all', array(
        'conditions' => array('ProjectWorkplanActivity.client_management_id' => $clientIds),
        'order'      => array('ProjectWorkplanActivity.sort_order' => 'ASC')
      ));

      foreach ($activities as $a) {
        $activitiesByClient[$a['ProjectWorkplanActivity']['client_management_id']][] = $a['ProjectWorkplanActivity'];
      }

    }

    $totalProjects       = count($clients);
    $activeCount         = 0;
    $inactiveCount       = 0;
    $totalContractAmount = 0.0;

    $cards       = array();
    $overallBars = array();

    foreach ($clients as $row) {

      $c          = $row['ClientManagement'];
      $activities = isset($activitiesByClient[$c['id']]) ? $activitiesByClient[$c['id']] : array();

      $totalContractAmount += (float) $c['contract_price'];

      if ((int) $c['active_status'] === 1) {
        $activeCount++;
      } else {
        $inactiveCount++;
      }

      // A row is a "leaf" if no other row in this project has it as parent_id.
      $parentIds = array();
      foreach ($activities as $a) {
        if (!empty($a['parent_id'])) {
          $parentIds[$a['parent_id']] = true;
        }
      }

      $totalLeaves     = 0;
      $completedLeaves = 0;

      foreach ($activities as $a) {
        $isLeaf = !isset($parentIds[$a['id']]);
        if ($isLeaf) {
          $totalLeaves++;
          if ($a['status'] === 'completed') {
            $completedLeaves++;
          }
        }
      }

      $percentComplete = $totalLeaves > 0 ? (int) round(($completedLeaves / $totalLeaves) * 100) : 0;

      $card = array(
        'id'                => $c['id'],
        'client_name'       => $c['client_name'],
        'reference_number'  => $c['reference_number'],
        'contract_date'     => $c['started_date'],
        'contract_amount'   => $c['contract_price'],
        'billing_type'      => $c['billing_type'],
        'active_status'     => (int) $c['active_status'],
        'activity_count'    => $totalLeaves,
        'percent_complete'  => $percentComplete,
        'project_name'        => isset($c['project_name']) ? $c['project_name'] : '',
        'project_description' => isset($c['project_description']) ? $c['project_description'] : '',
      );

      $cards[] = $card;

      $overallBars[] = array(
        'label'   => $c['client_name'],
        'percent' => $percentComplete
      );

    }

    $response = array(
      'ok'      => true,
      'summary' => array(
        'total_projects'        => $totalProjects,
        'active'                => $activeCount,
        'inactive'              => $inactiveCount,
        'total_contract_amount' => $totalContractAmount
      ),
      'overall_bars' => $overallBars,
      'projects'     => $cards
    );

    $this->response->type('json');
    $this->response->body(json_encode($response));

  }

  // ------------------------------------------------------------
  // MONITORING > WORKPLAN sub-tab
  // ------------------------------------------------------------

  /**
   * Returns the full workplan tree for one project, flattened and
   * already ordered by sort_order — the client just walks the array
   * in order and indents each row by its `level`.
   *
   * GET /api/projectbased_monitorings/get_workplan?client_management_id=1
   */
  public function get_workplan() {

    $clientManagementId = isset($this->request->query['client_management_id'])
      ? (int) $this->request->query['client_management_id']
      : null;

    if (empty($clientManagementId)) {
      $this->response->type('json');
      $this->response->body(json_encode(array('ok' => false, 'msg' => 'client_management_id is required.')));
      return;
    }

    $activities = $this->ProjectWorkplanActivity->find('all', array(
      'conditions' => array('ProjectWorkplanActivity.client_management_id' => $clientManagementId),
      'order'      => array('ProjectWorkplanActivity.sort_order' => 'ASC')
    ));

    $rows = array();
    foreach ($activities as $a) {
      $rows[] = $a['ProjectWorkplanActivity'];
    }

    $response = array(
      'ok'         => true,
      'activities' => $rows
    );

    $this->response->type('json');
    $this->response->body(json_encode($response));

  }

  /**
   * Creates or updates a single workplan row. Pass `id` to update an
   * existing row; omit it to create a new one. `parent_id` + `level`
   * define its place in the tree, `sort_order` its position among
   * its siblings/overall flattened order (the frontend renumbers and
   * resends sort_order for affected rows after a drag-reorder or an
   * insert).
   *
   * POST /api/projectbased_monitorings/save_workplan
   *   { id?, client_management_id, parent_id?, level, sort_order,
   *     activity_name, responsible, employee_incharge, date_start,
   *     date_end, num_days, status, remarks }
   */
  public function save_workplan() {

    $data = $this->request->data;

    if (empty($data['client_management_id']) || empty($data['activity_name'])) {
      $this->response->type('json');
      $this->response->body(json_encode(array('ok' => false, 'msg' => 'client_management_id and activity_name are required.')));
      return;
    }

    if (!empty($data['id'])) {
      $this->ProjectWorkplanActivity->id = $data['id'];
    } else {
      $this->ProjectWorkplanActivity->create();
    }

    $saved = $this->ProjectWorkplanActivity->save($data);

    $response = array(
      'ok'  => (bool) $saved,
      'id'  => $saved ? $this->ProjectWorkplanActivity->id : null,
      'msg' => $saved ? 'Saved.' : 'Could not save this activity.'
    );

    $this->response->type('json');
    $this->response->body(json_encode($response));

  }

  /**
   * Deletes a workplan row (and, via ON DELETE CASCADE, its children).
   *
   * POST /api/projectbased_monitorings/delete_workplan { id }
   */
  public function delete_workplan() {

    $id = isset($this->request->data['id']) ? (int) $this->request->data['id'] : null;

    $deleted = !empty($id) && $this->ProjectWorkplanActivity->delete($id);

    $this->response->type('json');
    $this->response->body(json_encode(array('ok' => (bool) $deleted)));

  }

  /**
   * POST /api/projectbased_monitorings/save_project_info
   *   { client_management_id, project_name, project_description }
   */
  public function save_project_info() {

    $cid = isset($this->request->data['client_management_id'])
      ? (int) $this->request->data['client_management_id'] : 0;

    if (!$cid) {
      return $this->jsonOut(array('ok' => false, 'msg' => 'client_management_id is required.'));
    }

    $this->ClientManagement->id = $cid;
    $saved = $this->ClientManagement->save(array(
      'project_name'        => isset($this->request->data['project_name']) ? trim($this->request->data['project_name']) : '',
      'project_description' => isset($this->request->data['project_description']) ? trim($this->request->data['project_description']) : '',
    ), array(
      'validate'  => false,
      'callbacks' => false,
      'fieldList' => array('project_name', 'project_description'),
    ));

    $this->jsonOut(array('ok' => (bool) $saved, 'msg' => $saved ? 'Saved.' : 'Could not save project info.'));
  }

  // ------------------------------------------------------------
  // MONITORING > TERMS sub-tab
  // ------------------------------------------------------------

  /**
   * GET /api/projectbased_monitorings/get_terms?client_management_id=1
   */
  public function get_terms() {

    $clientManagementId = isset($this->request->query['client_management_id'])
      ? (int) $this->request->query['client_management_id']
      : null;

    $term = $this->ProjectTerm->find('first', array(
      'conditions' => array('ProjectTerm.client_management_id' => $clientManagementId)
    ));

    $response = array(
      'ok'         => true,
      'terms_text' => $term ? $term['ProjectTerm']['terms_text'] : ''
    );

    $this->response->type('json');
    $this->response->body(json_encode($response));

  }

  /**
   * POST /api/projectbased_monitorings/save_terms { client_management_id, terms_text }
   */
  public function save_terms() {

    $clientManagementId = isset($this->request->data['client_management_id'])
      ? (int) $this->request->data['client_management_id']
      : null;
    $termsText = isset($this->request->data['terms_text']) ? $this->request->data['terms_text'] : '';

    if (empty($clientManagementId)) {
      $this->response->type('json');
      $this->response->body(json_encode(array('ok' => false, 'msg' => 'client_management_id is required.')));
      return;
    }

    // project_terms has client_management_id as its PRIMARY KEY, so this
    // is a plain upsert.
    $this->ProjectTerm->id = $clientManagementId;
    $saved = $this->ProjectTerm->save(array(
      'client_management_id' => $clientManagementId,
      'terms_text'           => $termsText
    ));

    $this->jsonOut(array(
      'ok'  => (bool) $saved,
      'msg' => $saved ? 'Saved.' : json_encode($this->ProjectTerm->validationErrors)
    ));

  }

  // ------------------------------------------------------------
  // MONITORING > TOR sub-tab — stubs to build out next.
  // ------------------------------------------------------------

  public function get_tor() {

    $cid = isset($this->request->query['client_management_id'])
      ? (int) $this->request->query['client_management_id'] : 0;

    if (!$cid) {
      return $this->jsonOut(array('ok' => false, 'msg' => 'client_management_id is required.'));
    }

    $files = $this->ProjectTorFile->find('all', array(
      'recursive'  => -1,
      'conditions' => array('ProjectTorFile.client_management_id' => $cid),
      'order'      => array('ProjectTorFile.created' => 'DESC')
    ));

    $rows = array();
    foreach ($files as $f) {
      $r = $f['ProjectTorFile'];
      unset($r['stored_filename']); // never expose the server-side name
      $rows[] = $r;
    }

    $this->jsonOut(array('ok' => true, 'files' => $rows));
  }

  public function upload_tor() {

    $cid  = isset($this->request->data['client_management_id'])
      ? (int) $this->request->data['client_management_id'] : 0;
    $file = isset($this->request->form['file']) ? $this->request->form['file'] : null;

    if (!$cid || !$file) {
      return $this->jsonOut(array('ok' => false, 'msg' => 'Project and file are required.'));
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
      return $this->jsonOut(array('ok' => false, 'msg' => 'Upload failed (code ' . $file['error'] . ').'));
    }
    if ($file['size'] > self::TOR_MAX_BYTES) {
      return $this->jsonOut(array('ok' => false, 'msg' => 'File exceeds 10 MB.'));
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $this->torAllowedExt)) {
      return $this->jsonOut(array('ok' => false, 'msg' => 'File type not allowed.'));
    }

    $storedName = uniqid('tor_', true) . '.' . $ext;
    $dest       = $this->torDir($cid) . $storedName;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
      return $this->jsonOut(array('ok' => false, 'msg' => 'Could not store the file.'));
    }

    $this->ProjectTorFile->create();
    $saved = $this->ProjectTorFile->save(array(
      'client_management_id' => $cid,
      'original_filename'    => basename($file['name']),
      'stored_filename'      => $storedName,
      'uploaded_by'          => isset($this->currentUser['id']) ? $this->currentUser['id'] : null
    ));

    if (!$saved) {
      @unlink($dest);
      return $this->jsonOut(array('ok' => false, 'msg' => 'Could not save file record.'));
    }

    $r = $saved['ProjectTorFile'];
    $r['id'] = $this->ProjectTorFile->id;
    unset($r['stored_filename']);

    $this->jsonOut(array('ok' => true, 'file' => $r));
  }

  public function download_tor() {

    $id = isset($this->request->query['id']) ? (int) $this->request->query['id'] : 0;
    $f  = $this->ProjectTorFile->findById($id);

    if (!$f) { throw new NotFoundException('File not found.'); }

    $path = $this->torDir($f['ProjectTorFile']['client_management_id']) . $f['ProjectTorFile']['stored_filename'];
    if (!is_file($path)) { throw new NotFoundException('File is missing on disk.'); }

    $this->response->file($path, array(
      'download' => true,
      'name'     => $f['ProjectTorFile']['original_filename']
    ));
    return $this->response;
  }

  public function delete_tor() {

    $id = isset($this->request->data['id']) ? (int) $this->request->data['id'] : 0;
    $f  = $this->ProjectTorFile->findById($id);

    if (!$f) {
      return $this->jsonOut(array('ok' => false, 'msg' => 'File not found.'));
    }

    $path = $this->torDir($f['ProjectTorFile']['client_management_id']) . $f['ProjectTorFile']['stored_filename'];

    if ($this->ProjectTorFile->delete($id)) {
      if (is_file($path)) { @unlink($path); }
      return $this->jsonOut(array('ok' => true));
    }

    $this->jsonOut(array('ok' => false, 'msg' => 'Could not delete.'));
  }

  /**
   * Loads everything the print/export need for one project.
   */
  private function projectReportData($cid) {

    $client = $this->ClientManagement->find('first', array(
      'recursive'  => -1,
      'conditions' => array(
        'ClientManagement.id'            => $cid,
        'ClientManagement.contract_type' => self::PROJECT_CONTRACT_TYPE
      )
    ));
    if (empty($client)) { return false; }

    $acts = $this->ProjectWorkplanActivity->find('all', array(
      'recursive'  => -1,
      'conditions' => array('ProjectWorkplanActivity.client_management_id' => $cid),
      'order'      => array('ProjectWorkplanActivity.sort_order' => 'ASC')
    ));
    $term = $this->ProjectTerm->find('first', array(
      'recursive'  => -1,
      'conditions' => array('ProjectTerm.client_management_id' => $cid)
    ));
    $tor = $this->ProjectTorFile->find('all', array(
      'recursive'  => -1,
      'conditions' => array('ProjectTorFile.client_management_id' => $cid),
      'order'      => array('ProjectTorFile.created' => 'DESC')
    ));

    $statusLabels = array(
      'not_started' => 'NOT STARTED', 'ongoing' => 'ONGOING',
      'completed'   => 'COMPLETED',   'delayed' => 'DELAYED'
    );

    $rows = array();
    foreach ($acts as $a) {
      $a = $a['ProjectWorkplanActivity'];
      $rows[] = array(
        'level'    => (int) $a['level'],
        'activity' => $a['activity_name'],
        'resp'     => $a['responsible'],
        'incharge' => $a['employee_incharge'],
        'start'    => !empty($a['date_start']) ? date('m/d/Y', strtotime($a['date_start'])) : '',
        'end'      => !empty($a['date_end'])   ? date('m/d/Y', strtotime($a['date_end']))   : '',
        'days'     => $a['num_days'],
        'status'   => isset($statusLabels[$a['status']]) ? $statusLabels[$a['status']] : strtoupper($a['status']),
        'remarks'  => $a['remarks'],
      );
    }

    $files = array();
    foreach ($tor as $f) {
      $files[] = array(
        'name'    => $f['ProjectTorFile']['original_filename'],
        'created' => date('m/d/Y h:i A', strtotime($f['ProjectTorFile']['created']))
      );
    }

    $c = $client['ClientManagement'];
    return array(
      'client' => array(
        'name'        => $c['client_name'],
        'abbr'        => !empty($c['abbreviation']) ? $c['abbreviation'] : $c['client_name'],
        // adjust these three to your real columns; they fall back to the client name
        'project'     => !empty($c['project_name'])        ? $c['project_name']        : $c['client_name'],
        'description' => !empty($c['project_description']) ? $c['project_description'] : '',
        'site'        => !empty($c['address'])             ? $c['address']             : '',
        'reference'   => $c['reference_number'],
        'date'        => !empty($c['started_date']) ? date('m/d/Y', strtotime($c['started_date'])) : '',
        'amount'      => number_format((float) $c['contract_price'], 2),
        'billing'     => $c['billing_type'],
        'status'      => ((int) $c['active_status'] === 1) ? 'ACTIVE' : 'INACTIVE',
      ),
      'rows'  => $rows,
      'terms' => !empty($term['ProjectTerm']['terms_text']) ? $term['ProjectTerm']['terms_text'] : '',
      'tor'   => $files,
    );
  }

  /**
   * GET /api/projectbased_monitorings/print_report?client_management_id=1
   */
  public function print_report() {

    $cid  = isset($this->request->query['client_management_id']) ? (int) $this->request->query['client_management_id'] : 0;
    $generatedReportReference = '';
    foreach (array('generated_report_reference', 'preview_reference') as $referenceField) {
      if (isset($this->request->query[$referenceField])
        && is_scalar($this->request->query[$referenceField])
        && preg_match('/^[A-Z]{2}-[0-9]{5,}$/', (string)$this->request->query[$referenceField])) {
        $generatedReportReference = (string)$this->request->query[$referenceField];
        break;
      }
    }
    $data = $this->projectReportData($cid);
    if (!$data) {
      return $this->jsonOut(array('ok' => false, 'msg' => 'Project not found.'));
    }
    $c = $data['client'];

    require("wordwrap.php");
    $pdf = new ConductPDF('L', 'mm', array(215.9, 330.2));
    $pdf->letterhead   = true;
    $pdf->footerSystem = true;
    $pdf->SetMargins(13, 10, 13);
    $pdf->AliasNbPages();

    // $heads  = array('ACTIVITY', 'RESPONSIBLE', 'EMPLOYEE IN-CHARGE', 'DATE START', 'DATE END', '# DAYS', 'STATUS', 'REMARKS');
    // $widths = $pdf->fitWidths(array(80, 28, 32, 22, 22, 14, 24, 60));

    // $showHeads = true;   // table headings only while the workplan table is printing

    // $pdf->bodyHeaderFn = function ($pdf) use (&$showHeads, $c, $heads, $widths) {
    //   $pdf->SetFont("Times", 'B', 15);
    //   $pdf->Cell(0, 6, 'Project-Based Monitoring', 0, 1, 'C');
    //   $pdf->SetFont("Times", 'B', 12);
    //   $pdf->Cell(0, 5, strtoupper($c['name']), 0, 1, 'C');
    //   $pdf->SetFont("Times", 'I', 9);
    //   $pdf->Cell(0, 5,
    //     'Ref: ' . $c['reference'] . '   |   Contract Date: ' . $c['date'] .
    //     '   |   Amount: PHP ' . $c['amount'] . '   |   Billing: ' . $c['billing'] .
    //     '   |   Status: ' . $c['status'], 0, 1, 'C');
    //   $pdf->Ln(3);

    //   if ($showHeads) {
    //     $pdf->SetFont("Arial", '', 6);
    //     $pdf->SetDrawColor(102, 152, 57);
    //     $pdf->SetFillColor(102, 152, 57);
    //     foreach ($heads as $i => $h) {
    //       $pdf->Cell($widths[$i], 5, $h, 1, 0, 'C', 1);
    //     }
    //     $pdf->Ln();
    //   }
    // };

    // $pdf->AddPage('L');

    // // ---- Workplan ----
    // $pdf->SetFont("Arial", '', 6);
    // $pdf->rowLineHeight = 4;
    // $pdf->SetWidths($widths);
    // $pdf->SetAligns(array('L', 'C', 'C', 'C', 'C', 'C', 'C', 'L'));

    // if (!empty($data['rows'])) {
    //   foreach ($data['rows'] as $r) {
    //     $pdf->SetFont("Arial", $r['level'] === 0 ? 'B' : '', 6);   // group rows in bold
    //     $pdf->Row2(array(
    //       str_repeat(' ', $r['level'] * 4) . strtoupper($r['activity']),
    //       strtoupper($r['resp']),
    //       strtoupper($r['incharge']),
    //       $r['start'],
    //       $r['end'],
    //       $r['days'],
    //       $r['status'],
    //       $r['remarks'],
    //     ));
    //   }
    // } else {
    //   $pdf->Cell(0, 5, 'No workplan activities.', 1, 1, 'C');
    // }

    $widths = $pdf->fitWidths(array(85, 32, 30, 22, 22, 14, 26, 58));
    $totalW = array_sum($widths);
    $green  = array(196, 215, 155);

    $showHeads = true;

    $pdf->bodyHeaderFn = function ($pdf) use (&$showHeads, $c, $widths, $totalW, $green, $generatedReportReference) {
      if ($generatedReportReference !== '') {
        $bodyX = $pdf->GetX();
        $bodyY = $pdf->GetY();
        $pdf->SetFont('Times', 'B', 12);
        $pdf->SetXY($pdf->GetPageWidth() - 13 - 80, 5);
        $pdf->Cell(80, 5, 'REF NO: ' . $generatedReportReference, 0, 0, 'R');
        $pdf->SetXY($bodyX, $bodyY);
      }

      // ---- title box ----
      $pdf->SetDrawColor(0, 0, 0);
      $pdf->SetFillColor($green[0], $green[1], $green[2]);
      $pdf->SetFont('Times', 'BI', 14);
      $pdf->Cell($totalW, 8, 'PROJECT WORK PLAN FOR ' . strtoupper($c['project']), 1, 1, 'C', 1);

      // ---- project info ----
      $info = array(
        'Project Name:'        => $c['project'],
        'Project Description:' => $c['description'],
        'Name of Client:'      => $c['name'],
        'Project Site:'        => $c['site'],
      );
      foreach ($info as $label => $value) {
        $pdf->SetFont('Times', 'B', 12);
        $pdf->Cell(50, 6, $label, 0, 0, 'L');
        $pdf->SetFont('Times', 'I', 12);
        $pdf->Cell($totalW - 50, 6, $value, 0, 1, 'L');
      }
      $pdf->Ln(1.5);

      if (!$showHeads) { return; }

      // ---- two-row table heading ----
      $x = $pdf->GetX();
      $y = $pdf->GetY();
      $pdf->SetFont('Times', 'B', 12);
      $pdf->SetTextColor(0, 0, 0);
      $pdf->SetFillColor(217, 234, 211);

      $box = function ($bx, $by, $bw, $bh, $text) use ($pdf) {
        $pdf->Rect($bx, $by, $bw, $bh, 'DF');
        $lines = substr_count($text, "\n") + 1;
        $pdf->SetXY($bx, $by + ($bh - $lines * 6) / 2);
        $pdf->MultiCell($bw, 6, $text, 0, 'C');
      };

      $cx = $x;
      $box($cx, $y, $widths[0], 12, "ACTIVITY");   $cx += $widths[0];
      $box($cx, $y, $widths[1], 12, "RESPONSIBLE");                  $cx += $widths[1];
      $box($cx, $y, $widths[2], 12, "EMPLOYEE\nINCHARGE");           $cx += $widths[2];
      $box($cx, $y, $widths[3] + $widths[4], 6, "DATE");
      $box($cx, $y + 6, $widths[3], 6, "START");
      $box($cx + $widths[3], $y + 6, $widths[4], 6, "END");          $cx += $widths[3] + $widths[4];
      $box($cx, $y, $widths[5], 12, "# OF\nDAY/S");                  $cx += $widths[5];
      $box($cx, $y, $widths[6], 12, "STATUS");                       $cx += $widths[6];
      $box($cx, $y, $widths[7], 12, "REMARKS");

      $pdf->SetXY($x, $y + 12);
    };

    $pdf->AddPage('L');

    // ---- Workplan (no cell borders; style depends on level) ----
    $lh = 6;
    $drawRow = function ($r, $first) use ($pdf, $widths, $totalW, $lh) {

      $lvl    = (int) $r['level'];
      $style  = $lvl === 0 ? 'B' : ($lvl === 1 ? 'U' : ($lvl === 2 ? 'I' : ''));
      $indent = $lvl * 4;
      $text   = array(
        $r['activity'], $r['resp'], $r['incharge'], $r['start'], $r['end'],
        $r['days'], $r['status'], $r['remarks']
      );
      $aligns = array('L', 'C', 'C', 'C', 'C', 'C', 'C', 'L');

      // row height from the tallest cell
      $nb = 1;
      $pdf->SetFont('Times', $style, 12);
      $nb = max($nb, $pdf->NbLines($widths[0] - $indent, (string) $text[0]));
      $pdf->SetFont('Times', '', 12);
      for ($i = 1; $i < 8; $i++) {
        $nb = max($nb, $pdf->NbLines($widths[$i], (string) $text[$i]));
      }
      $h   = $lh * $nb + ($lvl === 0 ? 1 : 0);
      $gap = 0;   // no blank gap, so the table stays one continuous grid

      if ($pdf->GetY() + $h > $pdf->pageBreakAt()) {
        $pdf->AddPage('L');   // header repeats automatically
      }

      $x = $pdf->GetX();
      $y = $pdf->GetY();

      $pdf->SetDrawColor(0, 0, 0);

      // group band shading (fill only, borders are drawn below)
      if ($lvl === 0) {
        $pdf->SetFillColor(235, 241, 222);
        $pdf->Rect($x, $y, $totalW, $h, 'F');
      }

      // cell borders for every row
      $pdf->SetLineWidth(0.2);
      $cx = $x;
      for ($i = 0; $i < 8; $i++) {
        $pdf->Rect($cx, $y, $widths[$i], $h);
        $cx += $widths[$i];
      }

      // heavier outline around group rows
      if ($lvl === 0) {
        $pdf->SetLineWidth(0.3);
        $pdf->Rect($x, $y, $totalW, $h);
        $pdf->SetLineWidth(0.2);
      }

      // text
      $cx = $x;
      for ($i = 0; $i < 8; $i++) {
        $pdf->SetFont('Times', $i === 0 ? $style : '', 12);
        $off = ($i === 0) ? $indent : 0;
        $pdf->SetXY($cx + $off, $y + ($lvl === 0 ? 0.5 : 0));
        $pdf->MultiCell($widths[$i] - $off, $lh, (string) $text[$i], 0, $aligns[$i]);
        $cx += $widths[$i];
      }
      $pdf->SetXY($x, $y + $h);
    };

    if (!empty($data['rows'])) {
      foreach ($data['rows'] as $k => $r) {
        $drawRow($r, $k === 0);
      }
    } else {
      $pdf->SetFont('Times', '', 12);
      $pdf->Cell(0, 6, 'No workplan activities.', 0, 1, 'C');
    }

    // ---- Terms ----
    // $showHeads = false;   // later pages drop the workplan table headings
    // $pdf->Ln(6);
    // $pdf->SetDrawColor(0, 0, 0);
    // $pdf->SetFont("Times", 'B', 12);
    // $pdf->Cell(0, 6, 'TERMS', 0, 1, 'L');
    // $pdf->SetFont("Times", '', 12);
    // if (trim($data['terms']) !== '') {
    //   $pdf->MultiCell(0, 6, $data['terms'], 0, 'L');
    // } else {
    //   $pdf->Cell(0, 6, 'No terms recorded.', 0, 1, 'L');
    // }

    // // ---- TOR files ----
    // $pdf->Ln(6);
    // $pdf->SetFont("Times", 'B', 12);
    // $pdf->Cell(0, 6, 'TOR FILES', 0, 1, 'L');
    // if (!empty($data['tor'])) {
    //   $pdf->SetFont("Times", '', 12);
    //   $pdf->SetFillColor(217, 234, 211);
    //   $torWidths = $pdf->fitWidths(array(200, 60));
    //   $pdf->Cell($torWidths[0], 7, 'FILE NAME', 1, 0, 'C', 1);
    //   $pdf->Cell($torWidths[1], 7, 'UPLOADED', 1, 1, 'C', 1);
    //   $pdf->SetWidths($torWidths);
    //   $pdf->SetAligns(array('L', 'C'));
    //   $pdf->rowLineHeight = 6;
    //   foreach ($data['tor'] as $f) {
    //     $pdf->Row2(array($f['name'], $f['created']));
    //   }
    // } else {
    //   $pdf->SetFont("Times", '', 12);
    //   $pdf->Cell(0, 6, 'No TOR files uploaded.', 0, 1, 'L');
    // }

    $pdf->NameStamp($this->printedByName(), $this->printedByPosition());
    $pdf->output();
    exit();
  }

  /**
   * GET /api/projectbased_monitorings/export_report?client_management_id=1
   * Excel (.xls) download of the same data.
   */
  public function export_report() {

    $cid  = isset($this->request->query['client_management_id']) ? (int) $this->request->query['client_management_id'] : 0;
    $data = $this->projectReportData($cid);
    if (!$data) {
      return $this->jsonOut(array('ok' => false, 'msg' => 'Project not found.'));
    }
    $c = $data['client'];

    $th = 'style="background:#669839;color:#fff;border:1px solid #000;"';
    $td = 'style="border:1px solid #000;"';

    $green = '#C4D79B';
    $html  = '<html><head><meta charset="UTF-8"></head><body>';

    $html .= '<table style="border-collapse:collapse">';
    $html .= '<tr><td colspan="8" align="center" style="background:' . $green . ';border:1px solid #000;font-weight:bold;font-style:italic;font-size:14pt">'
           . 'PROJECT WORK PLAN FOR ' . h(strtoupper($c['abbr'])) . '</td></tr>';
    foreach (array(
      'Project Name:' => $c['project'], 'Project Description:' => $c['description'],
      'Name of Client:' => $c['name'],  'Project Site:' => $c['site']
    ) as $label => $value) {
      $html .= '<tr><td><b>' . $label . '</b></td><td colspan="7"><i>' . h($value) . '</i></td></tr>';
    }

    $hd = 'style="background:' . $green . ';border:1px solid #000;font-weight:bold;text-align:center;vertical-align:middle"';
    $html .= '<tr>'
      . '<th rowspan="2" ' . $hd . '>ACTIVITY</th>'
      . '<th rowspan="2" ' . $hd . '>RESPONSIBLE</th>'
      . '<th rowspan="2" ' . $hd . '>EMPLOYEE INCHARGE</th>'
      . '<th colspan="2" ' . $hd . '>DATE</th>'
      . '<th rowspan="2" ' . $hd . '># OF DAY/S</th>'
      . '<th rowspan="2" ' . $hd . '>STATUS</th>'
      . '<th rowspan="2" ' . $hd . '>REMARKS</th></tr>'
      . '<tr><th ' . $hd . '>START</th><th ' . $hd . '>END</th></tr>';

    foreach ($data['rows'] as $i => $r) {
      $lvl  = $r['level'];
      $pad  = str_repeat('&nbsp;&nbsp;&nbsp;&nbsp;', $lvl);
      $name = $pad . h($r['activity']);

      // every cell gets a border; group rows also get shading, bold and a heavier top/bottom line
      $cell = 'border:1px solid #000;';
      if ($lvl === 0) {
        $cell .= 'font-weight:bold;background:#EBF1DE;border-top:2px solid #000;border-bottom:2px solid #000;';
      } elseif ($lvl === 1) {
        $name = '<u>' . $name . '</u>';
      } elseif ($lvl === 2) {
        $name = '<i>' . $name . '</i>';
      }

      $html .= '<tr>'
        . '<td style="' . $cell . '">' . $name . '</td>'
        . '<td align="center" style="' . $cell . '">' . h($r['resp']) . '</td>'
        . '<td align="center" style="' . $cell . '">' . h($r['incharge']) . '</td>'
        . '<td align="center" style="' . $cell . '">' . h($r['start']) . '</td>'
        . '<td align="center" style="' . $cell . '">' . h($r['end']) . '</td>'
        . '<td align="center" style="' . $cell . '">' . h($r['days']) . '</td>'
        . '<td align="center" style="' . $cell . '">' . h($r['status']) . '</td>'
        . '<td style="' . $cell . '">' . h($r['remarks']) . '</td>'
        . '</tr>';
    }
    $html .= '</table><br>';

    // $html  = '<html><head><meta charset="UTF-8"></head><body>';
    // $html .= '<table>';
    // $html .= '<tr><td colspan="8"><b>PROJECT-BASED MONITORING - ' . h(strtoupper($c['name'])) . '</b></td></tr>';
    // $html .= '<tr><td colspan="8">Ref: ' . h($c['reference']) . ' | Contract Date: ' . h($c['date'])
    //        . ' | Amount: PHP ' . h($c['amount']) . ' | Billing: ' . h($c['billing']) . ' | Status: ' . h($c['status']) . '</td></tr>';
    // $html .= '<tr><td colspan="8"></td></tr></table>';

    // $html .= '<table><tr>';
    // foreach (array('ACTIVITY', 'RESPONSIBLE', 'EMPLOYEE IN-CHARGE', 'DATE START', 'DATE END', '# DAYS', 'STATUS', 'REMARKS') as $h) {
    //   $html .= '<th ' . $th . '>' . $h . '</th>';
    // }
    // $html .= '</tr>';
    // foreach ($data['rows'] as $r) {
    //   $name = str_repeat('&nbsp;&nbsp;&nbsp;&nbsp;', $r['level']) . h($r['activity']);
    //   if ($r['level'] === 0) { $name = '<b>' . $name . '</b>'; }
    //   $html .= '<tr>'
    //     . '<td ' . $td . '>' . $name . '</td>'
    //     . '<td ' . $td . '>' . h($r['resp']) . '</td>'
    //     . '<td ' . $td . '>' . h($r['incharge']) . '</td>'
    //     . '<td ' . $td . '>' . h($r['start']) . '</td>'
    //     . '<td ' . $td . '>' . h($r['end']) . '</td>'
    //     . '<td ' . $td . '>' . h($r['days']) . '</td>'
    //     . '<td ' . $td . '>' . h($r['status']) . '</td>'
    //     . '<td ' . $td . '>' . h($r['remarks']) . '</td>'
    //     . '</tr>';
    // }
    // $html .= '</table><br>';



    $html .= '<table><tr><td colspan="8"><b>TERMS</b></td></tr>'
           . '<tr><td colspan="8">' . nl2br(h($data['terms'])) . '</td></tr></table><br>';

    $html .= '<table><tr><td colspan="8"><b>TOR FILES</b></td></tr><tr>'
           . '<th ' . $th . '>FILE NAME</th><th ' . $th . '>UPLOADED</th></tr>';
    foreach ($data['tor'] as $f) {
      $html .= '<tr><td ' . $td . '>' . h($f['name']) . '</td><td ' . $td . '>' . h($f['created']) . '</td></tr>';
    }
    $html .= '</table></body></html>';

    $filename = 'Project-' . preg_replace('/[^A-Za-z0-9_-]+/', '-', $c['name']) . '.xls';

    $this->response->type('application/vnd.ms-excel');
    $this->response->download($filename);
    $this->response->body($html);
    return $this->response;
  }  

}