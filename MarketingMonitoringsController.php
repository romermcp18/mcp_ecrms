<?php
App::uses('MarketingMonitoring', 'Model');

class MarketingMonitoringsController extends AppController
{
    public $layout = null;
    public $uses = array('MarketingMonitoring', 'MarketingMonitoringRegion', 'MarketingMonitoringFile', 'UserLog');
    private $_regionSectionsByName = null;
    private $_marketingFileAllowedExtensions = array(
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx',
        'jpg', 'jpeg', 'png', 'gif', 'txt', 'csv', 'zip'
    );

    public function beforeFilter()
    {
        parent::beforeFilter();
        $this->RequestHandler->ext = 'json';
    }

    private function _respond($response)
    {
        $this->set(array('response' => $response, '_serialize' => 'response'));
    }

    private function _fmtDate($d)
    {
        return ($d && $d !== '0000-00-00') ? date('m/d/Y', strtotime($d)) : '';
    }

    private function _row($m)
    {
        $row = array(
            'id' => (int) $m['id'],
            'module' => $m['module'],
            'business_type' => $m['business_type'],
            'section' => $this->_sectionForRegion(isset($m['region']) ? $m['region'] : null),
        );
        foreach (MarketingMonitoring::$fieldMap as $key => $f) {
            $v = $m[$key];
            if ($f[1] === 'date')        $v = $this->_fmtDate($v);
            elseif ($f[1] === 'number')  $v = ($v === null || $v === '') ? null : (float) $v;
            $row[$key] = $v;
        }
        return $row;
    }

    private function _sectionForRegion($name)
    {
        if ($this->_regionSectionsByName === null) {
            $regions = $this->MarketingMonitoringRegion->find('all', array(
                'conditions' => array('MarketingMonitoringRegion.visible' => 1),
                'fields' => array('MarketingMonitoringRegion.name', 'MarketingMonitoringRegion.section'),
                'recursive' => -1,
            ));
            $this->_regionSectionsByName = array();
            foreach ($regions as $region) {
                $this->_regionSectionsByName[$region['MarketingMonitoringRegion']['name']] =
                    $region['MarketingMonitoringRegion']['section'];
            }
        }
        return isset($this->_regionSectionsByName[$name]) ? $this->_regionSectionsByName[$name] : '';
    }

    // whitelist + normalise incoming data
    private function _clean($in)
    {
        $data = array();
        if (isset($in['business_type'])) $data['business_type'] = $in['business_type'];
        foreach (MarketingMonitoring::$fieldMap as $key => $f) {
            $v = isset($in[$key]) ? $in[$key] : null;
            if (is_string($v)) $v = trim($v);
            if ($f[1] === 'date') {
                $v = ($v !== null && $v !== '' && strtotime($v)) ? date('Y-m-d', strtotime($v)) : null;
            } elseif ($f[1] === 'number') {
                $v = ($v === null || $v === '') ? null : str_replace(',', '', $v);
            } elseif ($v === '') {
                $v = null;
            }
            $data[$key] = $v;
        }
        return $data;
    }

    private function _isActiveRegion($name)
    {
        if ($name === null || $name === '') {
            return true;
        }
        if (!is_string($name)) {
            return false;
        }
        return $this->MarketingMonitoringRegion->find('count', array(
            'conditions' => array(
                'MarketingMonitoringRegion.name' => $name,
                'MarketingMonitoringRegion.active' => 1,
                'MarketingMonitoringRegion.visible' => 1,
            ),
            'recursive' => -1,
        )) > 0;
    }

    private function _marketingFileDirectory($recordId)
    {
        return APP . 'files' . DS . 'marketing-monitoring' . DS . (int)$recordId;
    }

    private function _marketingFileRecord($recordId)
    {
        return $this->MarketingMonitoring->find('first', array(
            'conditions' => array(
                'MarketingMonitoring.id' => (int)$recordId,
                'MarketingMonitoring.visible' => 1,
            ),
            'fields' => array('MarketingMonitoring.id', 'MarketingMonitoring.module'),
            'recursive' => -1,
        ));
    }

    private function _canViewMarketingFiles($module)
    {
        $user = isset($this->viewVars['currentUser']) ? $this->viewVars['currentUser'] : array();
        return !empty($user) && (
            hasAccess('marketing monitoring/' . strtolower($module), $user)
            || hasAccess('marketing monitoring/add', $user)
            || hasAccess('marketing monitoring/edit', $user)
            || hasAccess('marketing monitoring/delete', $user)
        );
    }

    private function _canManageMarketingFiles($module, $permission)
    {
        $user = isset($this->viewVars['currentUser']) ? $this->viewVars['currentUser'] : array();
        return !empty($user)
            && $this->_canViewMarketingFiles($module)
            && (
                hasAccess('marketing monitoring/' . $permission, $user)
                || hasAccess('marketing monitoring/edit', $user)
            );
    }

    private function _marketingFileData($file)
    {
        $file = $file['MarketingMonitoringFile'];
        $extension = strtolower(pathinfo($file['original_name'], PATHINFO_EXTENSION));
        $canView = in_array($extension, array('pdf', 'jpg', 'jpeg', 'png', 'gif', 'txt'), true)
            && in_array($file['mime_type'], array(
                'application/pdf', 'image/jpeg', 'image/png', 'image/gif', 'text/plain'
            ), true);
        return array(
            'id' => (int)$file['id'],
            'original_name' => $file['original_name'],
            'mime_type' => $file['mime_type'],
            'file_size' => (int)$file['file_size'],
            'created' => $file['created'],
            'can_view' => $canView,
        );
    }

    public function get_files($recordId = null)
    {
        $record = $this->_marketingFileRecord($recordId);
        if (empty($record)) {
            $this->response->statusCode(404);
            return $this->_respond(array('ok' => false, 'msg' => 'Marketing monitoring record not found.'));
        }
        // if (!$this->_canViewMarketingFiles($record['MarketingMonitoring']['module'])) {
        //     $this->response->statusCode(403);
        //     return $this->_respond(array('ok' => false, 'msg' => 'You do not have permission to view these files.'));
        // }

        $files = $this->MarketingMonitoringFile->find('all', array(
            'conditions' => array('MarketingMonitoringFile.marketing_monitoring_id' => (int)$recordId),
            'order' => array('MarketingMonitoringFile.created' => 'DESC', 'MarketingMonitoringFile.id' => 'DESC'),
            'recursive' => -1,
        ));
        $data = array();
        foreach ($files as $file) {
            $data[] = $this->_marketingFileData($file);
        }
        return $this->_respond(array('ok' => true, 'files' => $data));
    }

    public function upload_files()
    {
        if (empty($_POST) && empty($_FILES) && !empty($_SERVER['CONTENT_LENGTH'])) {
            return $this->_respond(array('ok' => false, 'msg' => 'The upload exceeds the server request size limit.'));
        }
        $recordId = isset($_POST['record_id']) ? (int)$_POST['record_id'] : 0;
        $record = $this->_marketingFileRecord($recordId);
        if (empty($record)) {
            $this->response->statusCode(404);
            return $this->_respond(array('ok' => false, 'msg' => 'Marketing monitoring record not found.'));
        }
        if (!$this->_canManageMarketingFiles($record['MarketingMonitoring']['module'], 'add')) {
            $this->response->statusCode(403);
            return $this->_respond(array('ok' => false, 'msg' => 'You do not have permission to upload files.'));
        }
        if (empty($_FILES['files']) || !isset($_FILES['files']['name'])) {
            return $this->_respond(array('ok' => false, 'msg' => 'Choose at least one file.'));
        }

        $uploads = array();
        foreach ((array)$_FILES['files']['name'] as $index => $originalName) {
            if ($originalName === '') {
                continue;
            }
            if (!is_scalar($originalName)) {
                return $this->_respond(array('ok' => false, 'msg' => 'A selected file has invalid upload data.'));
            }
            $originalName = basename(str_replace('\\', '/', $originalName));
            $error = isset($_FILES['files']['error'][$index]) ? (int)$_FILES['files']['error'][$index] : UPLOAD_ERR_NO_FILE;
            $size = isset($_FILES['files']['size'][$index]) ? (int)$_FILES['files']['size'][$index] : 0;
            $tmpName = isset($_FILES['files']['tmp_name'][$index]) ? $_FILES['files']['tmp_name'][$index] : '';
            $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            if ($error !== UPLOAD_ERR_OK || !is_scalar($tmpName) || !is_uploaded_file($tmpName)) {
                return $this->_respond(array('ok' => false, 'msg' => 'A selected file could not be uploaded.'));
            }
            if ($size > 20971520) {
                return $this->_respond(array('ok' => false, 'msg' => $originalName . ' exceeds the 20 MB file limit.'));
            }
            if (!in_array($extension, $this->_marketingFileAllowedExtensions, true)) {
                return $this->_respond(array('ok' => false, 'msg' => $originalName . ' has a file type that is not allowed.'));
            }
            $uploads[] = array(
                'original_name' => mb_substr($originalName, 0, 255),
                'extension' => $extension,
                'size' => $size,
                'tmp_name' => $tmpName,
            );
            if (count($uploads) > 10) {
                return $this->_respond(array('ok' => false, 'msg' => 'Choose no more than 10 files per upload.'));
            }
        }
        if (empty($uploads)) {
            return $this->_respond(array('ok' => false, 'msg' => 'Choose at least one file.'));
        }

        $directory = $this->_marketingFileDirectory($recordId);
        if (!is_dir($directory) && !mkdir($directory, 0755, true)) {
            return $this->_respond(array('ok' => false, 'msg' => 'The file upload folder could not be created.'));
        }

        $savedCount = 0;
        foreach ($uploads as $upload) {
            try {
                $storedName = bin2hex(random_bytes(24)) . '.' . $upload['extension'];
            } catch (Exception $exception) {
                CakeLog::error('Unable to generate a marketing monitoring filename: ' . $exception->getMessage());
                return $this->_respond(array('ok' => false, 'msg' => 'A secure filename could not be generated.'));
            }
            $path = $directory . DS . $storedName;
            if (!move_uploaded_file($upload['tmp_name'], $path)) {
                return $this->_respond(array(
                    'ok' => false,
                    'msg' => 'A file could not be stored. ' . $savedCount . ' file(s) were uploaded before the error.',
                ));
            }
            $mime = 'application/octet-stream';
            if (function_exists('finfo_open')) {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                if ($finfo) {
                    $detected = finfo_file($finfo, $path);
                    if (is_string($detected) && $detected !== '') {
                        $mime = $detected;
                    }
                    finfo_close($finfo);
                }
            }
            $this->MarketingMonitoringFile->create();
            $saved = $this->MarketingMonitoringFile->save(array(
                'marketing_monitoring_id' => $recordId,
                'original_name' => $upload['original_name'],
                'stored_name' => $storedName,
                'mime_type' => $mime,
                'file_size' => $upload['size'],
                'uploaded_by' => isset($this->viewVars['currentUser']['id'])
                    ? (int)$this->viewVars['currentUser']['id'] : null,
            ));
            if (!$saved) {
                @unlink($path);
                CakeLog::error('Unable to save marketing monitoring file metadata for record ' . $recordId . '.');
                return $this->_respond(array(
                    'ok' => false,
                    'msg' => 'A file record could not be saved. ' . $savedCount . ' file(s) were uploaded before the error.',
                ));
            }
            $savedCount++;
        }
        return $this->_respond(array('ok' => true, 'msg' => $savedCount . ' file(s) uploaded.'));
    }

    public function delete_file()
    {
        $fileId = isset($this->request->data['id']) ? (int)$this->request->data['id'] : 0;
        $file = $this->MarketingMonitoringFile->find('first', array(
            'conditions' => array('MarketingMonitoringFile.id' => $fileId),
            'recursive' => -1,
        ));
        if (empty($file)) {
            $this->response->statusCode(404);
            return $this->_respond(array('ok' => false, 'msg' => 'File not found.'));
        }
        $recordId = (int)$file['MarketingMonitoringFile']['marketing_monitoring_id'];
        $record = $this->_marketingFileRecord($recordId);
        if (empty($record)
            || !$this->_canManageMarketingFiles($record['MarketingMonitoring']['module'], 'delete')) {
            $this->response->statusCode(403);
            return $this->_respond(array('ok' => false, 'msg' => 'You do not have permission to delete this file.'));
        }
        $path = $this->_marketingFileDirectory($recordId) . DS
            . basename($file['MarketingMonitoringFile']['stored_name']);
        if (!$this->MarketingMonitoringFile->delete($fileId)) {
            return $this->_respond(array('ok' => false, 'msg' => 'File could not be deleted.'));
        }
        if (is_file($path) && !unlink($path)) {
            CakeLog::error('Unable to remove marketing monitoring file from disk: ' . $path);
            return $this->_respond(array('ok' => false, 'msg' => 'File record was deleted but the stored file could not be removed.'));
        }
        return $this->_respond(array('ok' => true, 'msg' => 'File deleted.'));
    }

    public function download_file($fileId = null)
    {
        $file = $this->MarketingMonitoringFile->find('first', array(
            'conditions' => array('MarketingMonitoringFile.id' => (int)$fileId),
            'recursive' => -1,
        ));
        if (empty($file)) {
            throw new NotFoundException('File not found.');
        }
        $file = $file['MarketingMonitoringFile'];
        $recordId = (int)$file['marketing_monitoring_id'];
        $record = $this->_marketingFileRecord($recordId);
        if (empty($record)) {
            throw new NotFoundException('Marketing monitoring record not found.');
        }
        if (!$this->_canViewMarketingFiles($record['MarketingMonitoring']['module'])) {
            $this->response->statusCode(403);
            $this->autoRender = false;
            return $this->response->body('You do not have permission to access this file.');
        }
        $path = $this->_marketingFileDirectory($recordId) . DS . basename($file['stored_name']);
        if (!is_file($path) || !is_readable($path)) {
            throw new NotFoundException('File is missing from storage.');
        }
        $inline = isset($this->request->query['inline']) && $this->request->query['inline'] === '1'
            && in_array($file['mime_type'], array('application/pdf', 'image/jpeg', 'image/png', 'image/gif', 'text/plain'), true);
        $this->response->header('X-Content-Type-Options', 'nosniff');
        if ($inline) {
            $this->response->type($file['mime_type']);
            $this->response->header('Content-Security-Policy', 'sandbox');
        }
        $this->response->file($path, array(
            'download' => !$inline,
            'name' => $file['original_name'],
        ));
        return $this->response;
    }

    // shared by index() and print_report()
    private function _buildOpts($q)
    {
        $module = isset($q['module']) ? strtoupper($q['module']) : 'WEBSITE';

        $conditions = array('MarketingMonitoring.visible' => 1, 'MarketingMonitoring.module' => $module);

        if (!empty($q['tab'])) {
            $conditions['MarketingMonitoring.business_type'] = $q['tab'];
        }
        if (!empty($q['region'])) {
            $conditions['MarketingMonitoring.region'] = $q['region'];
        }
        foreach (array('status', 'incharged', 'operation_status', 'final_status') as $f) {
            if (!empty($q[$f])) {
                $conditions['MarketingMonitoring.' . $f . ' LIKE'] = '%' . $q[$f] . '%';
            }
        }
        $ranges = array(
            'contract_from' => array('contract_date >=', 'contract_date'),
            'contract_to'   => array('contract_date <=', 'contract_date'),
            'follow_from'   => array('follow_up_date >=', 'follow_up_date'),
            'follow_to'     => array('follow_up_date <=', 'follow_up_date'),
        );
        foreach ($ranges as $param => $r) {
            if (!empty($q[$param]) && strtotime($q[$param])) {
                $conditions['MarketingMonitoring.' . $r[0]] = date('Y-m-d', strtotime($q[$param]));
            }
        }

        // index status filter: manual text, so match word stems/variants
        if (!empty($q['index_status']) && isset(MarketingMonitoring::$statusPatterns[$q['index_status']])) {
            $conditions['MarketingMonitoring.status REGEXP'] =
                '(^|[^A-Za-z])(' . MarketingMonitoring::$statusPatterns[$q['index_status']] . ')';
        }

        // index date filter (date added)
        if (!empty($q['index_date']) && strtotime($q['index_date'])) {
            $conditions['MarketingMonitoring.date_added'] = date('Y-m-d', strtotime($q['index_date']));
        }

        if (!empty($q['search'])) {
            $s = '%' . $q['search'] . '%';
            $conditions['OR'] = array(
                'MarketingMonitoring.prospect_client_name LIKE' => $s,
                'MarketingMonitoring.project_title LIKE'        => $s,
                'MarketingMonitoring.url LIKE'                  => $s,
                'MarketingMonitoring.incharged LIKE'            => $s,
                'MarketingMonitoring.focal_person LIKE'         => $s,
                'MarketingMonitoring.remarks LIKE'              => $s,
            );
        }

        return array(
            'conditions' => $conditions,
            'order' => array('MarketingMonitoring.id' => 'DESC'),
            'recursive' => -1,
        );
    }    

    public function index()
    {
        $q    = $this->request->query;
        $page = isset($q['page']) ? (int) $q['page'] : 1;
        $opts = $this->_buildOpts($q);

        if (!empty($q['all'])) {
            // print / export: everything that matches, no pagination
            $rows = $this->MarketingMonitoring->find('all', $opts);
        } else {
            $this->paginate = array('MarketingMonitoring' => $opts + array('limit' => 25, 'page' => $page));
            $rows = $this->paginate('MarketingMonitoring');
        }

        $data = array();
        foreach ($rows as $r) $data[] = $this->_row($r['MarketingMonitoring']);

        $this->_respond(array(
            'ok' => true,
            'data' => $data,
            'paginator' => isset($this->request->params['paging']['MarketingMonitoring'])
                ? $this->request->params['paging']['MarketingMonitoring'] : null,
        ));
    }



   public function activity()
    {
        $query = $this->request->query;
        $module = isset($query['module']) && is_scalar($query['module']) ? strtoupper($query['module']) : '';
        $month = isset($query['month']) && is_scalar($query['month']) ? $query['month'] : date('Y-m');
        if (!in_array($module, MarketingMonitoring::$modules, true)
            || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            return $this->_respond(array('ok' => false, 'msg' => 'Choose a valid module and month.'));
        }

        $start = $month . '-01 00:00:00';
        $end = date('Y-m-d H:i:s', strtotime($start . ' +1 month'));
        $rows = $this->UserLog->find('all', array(
            'conditions' => array(
                'UserLog.module' => array('Marketing Monitoring', 'Marketing Monitoring - ' . $module),
                'UserLog.visible' => 1,
                'UserLog.created >=' => $start,
                'UserLog.created <' => $end
            ),
            'fields' => array('UserLog.id', 'UserLog.action', 'UserLog.description', 'UserLog.created', 'UserLog.userId'),
            'contain' => array(
                'User' => array('fields' => array('User.id', 'User.first_name', 'User.last_name'))
            ),
            'order' => array('UserLog.created' => 'ASC', 'UserLog.id' => 'ASC')
        ));
        $events = array();
        foreach ($rows as $row) {
            $log = $row['UserLog'];
            $user = isset($row['User']) ? $row['User'] : array();
            $events[] = array(
                'id' => (int)$log['id'],
                'date' => date('Y-m-d', strtotime($log['created'])),
                'time' => date('g:i A', strtotime($log['created'])),
                'action' => $log['action'],
                'description' => $log['description'],
                'user' => !empty($user)
                    ? trim($user['first_name'] . ' ' . $user['last_name'])
                    : 'Unknown user'
            );
        }
        return $this->_respond(array('ok' => true, 'month' => $month, 'data' => $events));
    }

    public function view($id = null)
    {
        $r = $this->MarketingMonitoring->find('first', array(
            'conditions' => array('MarketingMonitoring.id' => (int) $id, 'MarketingMonitoring.visible' => 1),
            'recursive' => -1,
        ));
        $this->_respond(array('ok' => (bool) $r, 'data' => $r ? $this->_row($r['MarketingMonitoring']) : null));
    }

    public function add()
    {
        $in = $this->request->data['MarketingMonitoring'];
        $module = isset($in['module']) ? strtoupper($in['module']) : '';
        if (!in_array($module, MarketingMonitoring::$modules)) {
            return $this->_respond(array('ok' => false, 'msg' => 'Invalid module.'));
        }

        $data = $this->_clean($in);
        $data['module'] = $module;
        if (!$this->_isActiveRegion($data['region'])) {
            return $this->_respond(array('ok' => false, 'msg' => 'Select an active region.'));
        }

        $this->MarketingMonitoring->create();
        if ($this->MarketingMonitoring->save($data)) {
            $id = $this->MarketingMonitoring->id;
            // $this->UserLog->addLogs($data['prospect_client_name'], 'Add', null, null, null, 'Marketing Monitoring');
            $this->UserLog->addLogs(
                'Added "' . $data['prospect_client_name'] . '" to ' . $module . ' monitoring.',
                'Add',
                null,
                null,
                null,
                'Marketing Monitoring - ' . $module
            );            
            $response = array('ok' => true, 'msg' => 'Data has been saved.', 'id' => $id);
        } else {
            $response = array('ok' => false, 'msg' => 'Data could not be saved.',
                'errors' => $this->MarketingMonitoring->validationErrors);
        }
        $this->_respond($response);
    }

    public function edit($id = null)
    {
        $in = $this->request->data['MarketingMonitoring'];
        $data = $this->_clean($in);          // module is intentionally not editable
        $data['id'] = (int) $id;

        $existing = $this->MarketingMonitoring->find('first', array(
            'conditions' => array('MarketingMonitoring.id' => (int)$id, 'MarketingMonitoring.visible' => 1),
            'recursive' => -1
        ));
        if (empty($existing)) {
            return $this->_respond(array('ok' => false, 'msg' => 'Marketing monitoring record not found.'));
        }
        $existingRegion = isset($existing['MarketingMonitoring']['region']) ? $existing['MarketingMonitoring']['region'] : null;
        if ($data['region'] !== $existingRegion && !$this->_isActiveRegion($data['region'])) {
            return $this->_respond(array('ok' => false, 'msg' => 'Select an active region.'));
        }

        if ($this->MarketingMonitoring->save($data)) {
            // $this->UserLog->addLogs($data['prospect_client_name'], 'Edit', null, null, null, 'Marketing Monitoring');
            $changed = array();
            foreach (MarketingMonitoring::$fieldMap as $key => $field) {
                $before = isset($existing['MarketingMonitoring'][$key]) ? $existing['MarketingMonitoring'][$key] : null;
                $after = isset($data[$key]) ? $data[$key] : null;
                if ((string)$before !== (string)$after) {
                    $changed[] = $field[0];
                }
            }
            if (!empty($changed)) {
                $this->UserLog->addLogs(
                    'Updated "' . $data['prospect_client_name'] . '": ' . implode(', ', $changed) . '.',
                    'Edit',
                    null,
                    null,
                    null,
                    'Marketing Monitoring - ' . $existing['MarketingMonitoring']['module']
                );
            }
            $response = array('ok' => true, 'msg' => 'Data has been updated.');
        } else {
            $response = array('ok' => false, 'msg' => 'Could not update.',
                'errors' => $this->MarketingMonitoring->validationErrors);
        }
        $this->_respond($response);
    }

    public function delete($id = null)
    {
        $r = $this->MarketingMonitoring->findById((int) $id);
        if ($r && $this->MarketingMonitoring->hide($id)) {
            // $this->UserLog->addLogs($r['MarketingMonitoring']['prospect_client_name'], 'Delete', null, null, null, 'Marketing Monitoring');
            $this->UserLog->addLogs(
                'Deleted "' . $r['MarketingMonitoring']['prospect_client_name'] . '".',
                'Delete',
                null,
                null,
                null,
                'Marketing Monitoring - ' . $r['MarketingMonitoring']['module']
            );
            $response = array('ok' => true, 'msg' => 'Deleted.');
        } else {
            $response = array('ok' => false, 'msg' => 'Not deleted.');
        }
        $this->_respond($response);
    }


}