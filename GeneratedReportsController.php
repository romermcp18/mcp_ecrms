<?php
App::uses('AppController', 'Controller');

class GeneratedReportsController extends AppController
{
    public $layout = null;
    public $uses = array(
        'GeneratedReport',
        'GeneratedReportSequence',
        'User',
        'CallLogPurpose',
        'ClientConcern',
        'ClientManagement',
        'ClientContract',
        'CompanyAccess',
        'AccessReport'
    );

    public function beforeFilter()
    {
        parent::beforeFilter();
        $this->RequestHandler->ext = 'json';
    }

    private function currentUserId()
    {
        return (int)$this->Session->read('Auth.User.id');
    }

    private function canUseReports()
    {
        $user = isset($this->viewVars['currentUser']) ? $this->viewVars['currentUser'] : array();
        return !empty($user) && hasAccess('reports/module', $user);
    }

    private function respond($response, $status = 200)
    {
        if ($status !== 200) {
            $this->response->statusCode($status);
        }
        $this->set(array('response' => $response, '_serialize' => 'response'));
    }

    private function deny()
    {
        return $this->respond(array('ok' => false, 'msg' => 'You do not have permission to access report history.'), 403);
    }

    private function normalize($row)
    {
        $report = $row['GeneratedReport'];
        return array(
            'id' => (int)$report['id'],
            'reference_no' => $report['reference_no'],
            'report_key' => $report['report_key'],
            'report_title' => isset($this->GeneratedReport->reportTypes[$report['report_key']])
                ? $this->GeneratedReport->reportTypes[$report['report_key']]['title'] : $report['report_key'],
            'filters' => json_decode($report['filters_json'], true) ?: array(),
            'created' => $report['created'],
        );
    }

    private function optionRows($rows, $field, $labelField = null)
    {
        $options = array();
        foreach ($rows as $row) {
            $value = isset($row[$field]) ? trim((string)$row[$field]) : '';
            if ($value === '') {
                continue;
            }
            $label = $labelField && isset($row[$labelField]) ? trim((string)$row[$labelField]) : $value;
            $options[] = array('value' => $value, 'label' => $label === '' ? $value : $label);
        }
        return $options;
    }

    public function options()
    {
        if (!$this->canUseReports()) {
            return $this->deny();
        }
        $key = isset($this->request->query['report_key']) && is_string($this->request->query['report_key'])
            ? $this->request->query['report_key'] : '';
        if (!isset($this->GeneratedReport->reportTypes[$key])) {
            return $this->respond(array('ok' => false, 'msg' => 'Invalid report type.'), 400);
        }

        $data = array();
        if ($key === 'call-logs') {
            $rows = $this->CallLogPurpose->find('all', array(
                'conditions' => array('CallLogPurpose.visible' => 1, 'CallLogPurpose.active' => 1),
                'fields' => array('CallLogPurpose.id', 'CallLogPurpose.name'),
                'order' => array('CallLogPurpose.name' => 'ASC'),
                'recursive' => -1,
            ));
            $data['callPurposes'] = array();
            foreach ($rows as $row) {
                $data['callPurposes'][] = array(
                    'value' => (int)$row['CallLogPurpose']['id'],
                    'label' => $row['CallLogPurpose']['name'],
                );
            }
        } elseif ($key === 'daily-report') {
            $userConditions = array('User.visible' => 1);
            $user = isset($this->viewVars['currentUser']) ? $this->viewVars['currentUser'] : array();
            if (!hasAccess('daily report/manage all', $user)) {
                $userConditions['User.id'] = $this->currentUserId();
            }
            $rows = $this->User->find('all', array(
                'conditions' => $userConditions,
                'fields' => array('User.id', 'User.first_name', 'User.last_name', 'User.username'),
                'order' => array('User.first_name' => 'ASC', 'User.last_name' => 'ASC'),
                'recursive' => -1,
            ));
            $data['employees'] = array();
            foreach ($rows as $row) {
                $user = $row['User'];
                $name = trim(
                    (isset($user['first_name']) ? $user['first_name'] : '')
                    . ' '
                    . (isset($user['last_name']) ? $user['last_name'] : '')
                );
                $data['employees'][] = array(
                    'value' => (int)$user['id'],
                    'label' => $name !== '' ? $name : (isset($user['username']) ? $user['username'] : (string)$user['id']),
                );
            }
        } elseif ($key === 'client-concerns') {
            $rows = $this->ClientConcern->find('all', array(
                'conditions' => array('ClientConcern.name !=' => ''),
                'fields' => array('ClientConcern.name'),
                'group' => array('ClientConcern.name'),
                'order' => array('ClientConcern.name' => 'ASC'),
                'recursive' => -1,
            ));
            $data['submitters'] = $this->optionRows($this->extractOptionField($rows, 'ClientConcern', 'name'), 'name');
        } elseif ($key === 'client-information') {
            $businessRows = $this->ClientManagement->find('all', array(
                'conditions' => array(
                    'ClientManagement.visible' => 1,
                    'ClientManagement.business_type !=' => '',
                ),
                'fields' => array('ClientManagement.business_type'),
                'group' => array('ClientManagement.business_type'),
                'order' => array('ClientManagement.business_type' => 'ASC'),
                'recursive' => -1,
            ));
            $contractRows = $this->ClientContract->find('all', array(
                'conditions' => array('ClientContract.contract_type !=' => ''),
                'fields' => array('ClientContract.contract_type'),
                'group' => array('ClientContract.contract_type'),
                'order' => array('ClientContract.contract_type' => 'ASC'),
                'recursive' => -1,
            ));
            $data['businessTypes'] = $this->optionRows($this->extractOptionField($businessRows, 'ClientManagement', 'business_type'), 'business_type');
            $data['contractTypes'] = $this->optionRows($this->extractOptionField($contractRows, 'ClientContract', 'contract_type'), 'contract_type');
        
        } elseif ($key === 'technical-access') {
            $rows = $this->CompanyAccess->find('all', array(
                'conditions' => array('CompanyAccess.module' => 'technical', 'CompanyAccess.visible' => 1),
                'fields' => array('CompanyAccess.type'),
                'group' => array('CompanyAccess.type'),
                'order' => array('CompanyAccess.type' => 'ASC'),
                'recursive' => -1,
            ));
            $data['companyAccessTypes'] = array();
            foreach ($rows as $row) {
                $value = trim((string)$row['CompanyAccess']['type']);
                if ($value !== '') {
                    $data['companyAccessTypes'][] = array('value' => $value, 'label' => str_replace('_', ' ', $value));
                }
            }
        } elseif (in_array($key, array('admin-access', 'technical-request'), true)) {
            $accessTypes = array();
            if ($key === 'admin-access') {
                $rows = $this->CompanyAccess->find('all', array(
                    'conditions' => array('CompanyAccess.module' => 'admin', 'CompanyAccess.visible' => 1),
                    'fields' => array('CompanyAccess.type'),
                    'group' => array('CompanyAccess.type'),
                    'order' => array('CompanyAccess.type' => 'ASC'),
                    'recursive' => -1,
                ));
                foreach ($rows as $row) {
                    $value = trim((string)$row['CompanyAccess']['type']);
                    if ($value !== '') {
                        $accessTypes[] = array('value' => $value, 'label' => $value);
                    }
                }
                if (empty($accessTypes)) {
                    $accessTypes[] = array('value' => 'GOOGLE ACCESS', 'label' => 'GOOGLE ACCESS');
                }
                $data['adminAccessTypes'] = $accessTypes;
            } else {
                $accessReportType = $key === 'technical-request' ? 'technical_request' : 'technical_access';
                foreach ($this->AccessReport->typesFor($accessReportType) as $value) {
                    $accessTypes[] = array(
                        'value' => $value,
                        'label' => isset(AccessReport::$typeLabels[$value])
                            ? AccessReport::$typeLabels[$value] : $value,
                    );
                }
                $data['technicalAccessTypes'] = $accessTypes;
            }
        }
        return $this->respond(array('ok' => true, 'data' => $data));
    }

    public function api_next_reference()
    {
        if (!$this->canUseReports()) {
            return $this->deny();
        }
        $key = isset($this->request->query['report_key']) && is_string($this->request->query['report_key'])
            ? $this->request->query['report_key'] : '';
        if (!isset($this->GeneratedReport->reportTypes[$key])) {
            return $this->respond(array('ok' => false, 'msg' => 'Invalid report type.'), 400);
        }
        $row = $this->GeneratedReportSequence->find('first', array(
            'conditions' => array('GeneratedReportSequence.report_key' => $key),
            'recursive' => -1
        ));
        if (empty($row)) {
            return $this->respond(array('ok' => false, 'msg' => 'A report reference sequence is not configured.'), 500);
        }
        $next = (int)$row['GeneratedReportSequence']['last_number'] + 1;
        $reference = $this->GeneratedReport->reportTypes[$key]['prefix'] . '-' . str_pad($next, 5, '0', STR_PAD_LEFT);
        return $this->respond(array('ok' => true, 'data' => array('reference_no' => $reference)));
    }   

    private function extractOptionField($rows, $model, $field)
    {
        $values = array();
        foreach ($rows as $row) {
            if (isset($row[$model][$field])) {
                $values[] = array($field => $row[$model][$field]);
            }
        }
        return $values;
    }

    public function index()
    {
        if (!$this->canUseReports()) {
            return $this->deny();
        }
        $query = $this->request->query;
        $conditions = array(
            // 'GeneratedReport.user_id' => $this->currentUserId(),
            'GeneratedReport.visible' => 1,
        );
        if (!empty($query['report_key'])) {
            if (!isset($this->GeneratedReport->reportTypes[$query['report_key']])) {
                return $this->respond(array('ok' => false, 'msg' => 'Invalid report type.'), 400);
            }
            $conditions['GeneratedReport.report_key'] = $query['report_key'];
        }
        if (!empty($query['search'])) {
            $conditions['GeneratedReport.reference_no LIKE'] = '%' . trim($query['search']) . '%';
        }
        $rows = $this->GeneratedReport->find('all', array(
            'conditions' => $conditions,
            'order' => array('GeneratedReport.created' => 'DESC', 'GeneratedReport.id' => 'DESC'),
            'limit' => 100,
            'recursive' => -1,
        ));
        $data = array();
        foreach ($rows as $row) {
            $data[] = $this->normalize($row);
        }
        return $this->respond(array('ok' => true, 'data' => $data));
    }

    public function add()
    {
        if (!$this->canUseReports()) {
            return $this->deny();
        }
        $data = isset($this->request->data['GeneratedReport']) && is_array($this->request->data['GeneratedReport'])
            ? $this->request->data['GeneratedReport'] : $this->request->data;
        $key = isset($data['report_key']) && is_string($data['report_key']) ? $data['report_key'] : '';
        if (!isset($this->GeneratedReport->reportTypes[$key])) {
            return $this->respond(array('ok' => false, 'msg' => 'Invalid report type.'), 400);
        }
        $filters = isset($data['filters']) && is_array($data['filters']) ? $data['filters'] : array();
        if (count($filters) > 20) {
            return $this->respond(array('ok' => false, 'msg' => 'Too many report filters.'), 400);
        }
        foreach ($filters as $name => $value) {
            if (!is_string($name) || !preg_match('/^[a-zA-Z0-9_]{1,40}$/', $name) || !is_scalar($value)) {
                return $this->respond(array('ok' => false, 'msg' => 'Invalid report filters.'), 400);
            }
        }

        $type = $this->GeneratedReport->reportTypes[$key];
        $dataSource = $this->GeneratedReport->getDataSource();
        $dataSource->begin();
        $sequenceRows = $this->GeneratedReportSequence->query(
            'SELECT `last_number` FROM `generated_report_sequences` WHERE `report_key` = '
            . $dataSource->value($key) . ' FOR UPDATE'
        );
        $lastNumber = null;
        if (isset($sequenceRows[0]['generated_report_sequences']['last_number'])) {
            $lastNumber = $sequenceRows[0]['generated_report_sequences']['last_number'];
        } elseif (isset($sequenceRows[0][0]['last_number'])) {
            $lastNumber = $sequenceRows[0][0]['last_number'];
        }
        if (!is_numeric($lastNumber)) {
            $dataSource->rollback();
            return $this->respond(array('ok' => false, 'msg' => 'A report reference sequence is not configured.'), 500);
        }
        $nextNumber = (int)$lastNumber + 1;
        $this->GeneratedReportSequence->id = $key;
        if (!$this->GeneratedReportSequence->save(array(
            'report_key' => $key,
            'last_number' => $nextNumber,
        ))) {
            $dataSource->rollback();
            return $this->respond(array('ok' => false, 'msg' => 'A report reference could not be assigned.'), 500);
        }
        $referenceNo = $type['prefix'] . '-' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
        $record = array(
            'reference_no' => $referenceNo,
            'report_key' => $key,
            'filters_json' => json_encode($filters),
            'user_id' => $this->currentUserId(),
            'visible' => 1,
        );
        $this->GeneratedReport->create();
        if (!$this->GeneratedReport->save($record)) {
            $dataSource->rollback();
            return $this->respond(array('ok' => false, 'msg' => 'The report could not be saved.'), 400);
        }
        $saved = $this->GeneratedReport->find('first', array(
            'conditions' => array('GeneratedReport.id' => $this->GeneratedReport->id),
            'recursive' => -1,
        ));
        $dataSource->commit();
        return $this->respond(array('ok' => true, 'msg' => 'Report saved.', 'data' => $this->normalize($saved)));
    }

    public function view($id = null)
    {
        if (!$this->canUseReports()) {
            return $this->deny();
        }
        $row = $this->GeneratedReport->find('first', array(
            'conditions' => array(
                'GeneratedReport.id' => (int)$id,
                // 'GeneratedReport.user_id' => $this->currentUserId(),
                'GeneratedReport.visible' => 1,
            ),
            'recursive' => -1,
        ));
        if (empty($row)) {
            return $this->respond(array('ok' => false, 'msg' => 'Saved report not found.'), 404);
        }
        return $this->respond(array('ok' => true, 'data' => $this->normalize($row)));
    }

    public function delete($id = null)
    {
        if (!$this->canUseReports()) {
            return $this->deny();
        }
        $row = $this->GeneratedReport->find('first', array(
            'conditions' => array(
                'GeneratedReport.id' => (int)$id,
                // 'GeneratedReport.user_id' => $this->currentUserId(),
                'GeneratedReport.visible' => 1,
            ),
            'recursive' => -1,
        ));
        if (empty($row)) {
            return $this->respond(array('ok' => false, 'msg' => 'Saved report not found.'), 404);
        }
        if (!$this->GeneratedReport->save(array('id' => (int)$id, 'visible' => 0))) {
            return $this->respond(array('ok' => false, 'msg' => 'Saved report could not be deleted.'), 400);
        }
        return $this->respond(array('ok' => true, 'msg' => 'Saved report deleted.'));
    }
}
