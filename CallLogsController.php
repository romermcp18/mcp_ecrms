<?php

App::uses('AppController', 'Controller');

class CallLogsController extends AppController
{
    public $layout = null;
    public $components = array('Paginator', 'RequestHandler');

    public function beforeFilter()
    {
        parent::beforeFilter();
        $this->RequestHandler->ext = 'json';
        $this->loadModel('CallLogPurpose');
        $this->loadModel('ClientManagement');
    }

    private function currentUserId()
    {
        return (int)$this->Session->read('Auth.User.id');
    }

    private function hasCallLogPermission($action)
    {
        $user = isset($this->viewVars['currentUser']) ? $this->viewVars['currentUser'] : array();
        return !empty($user) && hasAccess('call logs/' . $action, $user);
    }

    private function canViewAll()
    {
        return $this->hasCallLogPermission('manage all');
    }

    private function deny($message, $status = 403)
    {
        $this->response->statusCode($status);
        $this->set(array(
            'response' => array('ok' => false, 'msg' => $message),
            '_serialize' => 'response'
        ));
    }

    private function validatedFilters()
    {
        $filters = $this->request->query;
        foreach ($filters as $value) {
            if (!is_scalar($value)) {
                return false;
            }
        }
        if (!empty($filters['type']) && !in_array($filters['type'], array('Incoming', 'Outgoing'), true)) {
            return false;
        }
        if (isset($filters['answered']) && $filters['answered'] !== '' && !in_array($filters['answered'], array('0', '1'), true)) {
            return false;
        }
        if (isset($filters['purposeId']) && $filters['purposeId'] !== '') {
            if (!ctype_digit((string)$filters['purposeId']) || (int)$filters['purposeId'] < 1) {
                return false;
            }
        }
        if (isset($filters['scope']) && !in_array($filters['scope'], array('all', 'mine'), true)) {
            return false;
        }
        if (!empty($filters['user_id'])
            && (!ctype_digit((string)$filters['user_id']) || (int)$filters['user_id'] < 1)) {
            return false;
        }
        foreach (array('date', 'startDate', 'endDate') as $field) {
            if (!empty($filters[$field])) {
                $value = $filters[$field];
                if (!is_string($value)) {
                    return false;
                }
                $date = DateTime::createFromFormat('!Y-m-d', $value);
                if (!$date || $date->format('Y-m-d') !== $value) {
                    return false;
                }
            }
        }
        if (!empty($filters['startDate']) && !empty($filters['endDate']) && $filters['startDate'] > $filters['endDate']) {
            return false;
        }
        return $filters;
    }

    private function filteredRows($filters)
    {
        return $this->CallLog->find('all', array(
            'conditions' => $this->CallLog->filterConditions($filters, $this->currentUserId(), $this->canViewAll()),
            // 'contain' => array('CallLogPurpose'),
            'contain' => array('CallLogPurpose', 'User'),
            'order' => array('CallLog.date' => 'DESC', 'CallLog.start_time' => 'DESC', 'CallLog.id' => 'DESC')
        ));
    }

    private function normalizeLog($row, $includeEditFields = false)
    {
        $log = $row['CallLog'];
        $log['purpose_name'] = !empty($row['CallLogPurpose']['name']) ? $row['CallLogPurpose']['name'] : $log['purpose'];
        $log['user_name'] = '';
        if (!empty($row['User']['id'])) {
            $log['user_name'] = trim($row['User']['first_name'] . ' ' . $row['User']['last_name']); // adjust
        }
        $log['answered_label'] = $log['answered'] ? 'YES' : 'NO';
        $log['answered'] = (string)(int)$log['answered'];
        $log['time'] = ($log['start_time'] && $log['end_time'])
            ? $this->formatTime($log['start_time'], 'g:i A') . ' - ' . $this->formatTime($log['end_time'], 'g:i A')
            : '';
        $log['start_time'] = $this->formatTime($log['start_time'], 'h:i A');
        $log['end_time'] = $this->formatTime($log['end_time'], 'h:i A');
        if (!$includeEditFields) {
            $log['date'] = date('m/d/Y', strtotime($log['date']));
        }
        return $log;
    }

    public function index()
    {
        if (!$this->hasCallLogPermission('index')) {
            return $this->deny('You do not have permission to view call logs.');
        }

        $filters = $this->validatedFilters();
        if ($filters === false) {
            return $this->deny('Invalid date filter.', 400);
        }

        $page = isset($filters['page']) ? max(1, (int)$filters['page']) : 1;
        $this->paginate = array(
            'CallLog' => array(
                'conditions' => $this->CallLog->filterConditions($filters, $this->currentUserId(), $this->canViewAll()),
                // 'contain' => array('CallLogPurpose'),
                'contain' => array('CallLogPurpose', 'User'),
                'limit' => 25,
                'page' => $page,
                'order' => array('CallLog.date' => 'DESC', 'CallLog.start_time' => 'DESC', 'CallLog.id' => 'DESC')
            )
        );

        $rows = $this->paginate('CallLog');
        $logs = array();
        foreach ($rows as $row) {
            $logs[] = $this->normalizeLog($row);
        }

        $this->set(array(
            'response' => array(
                'ok' => true,
                'data' => $logs,
                'paginator' => $this->request->params['paging']['CallLog'],
                'canViewAll' => $this->canViewAll(),
                'users' => $this->canViewAll() ? $this->usersWithLogs() : array()
            ),
            '_serialize' => 'response'
        ));
    }

    public function view($id = null)
    {
        if (!$this->hasCallLogPermission('view')) {
            return $this->deny('You do not have permission to view call logs.');
        }

        $row = $this->CallLog->find('first', array(
            'conditions' => $this->recordConditions($id),
            'contain' => array('CallLogPurpose')
        ));
        if (empty($row)) {
            return $this->deny('Call log not found.', 404);
        }

        $this->set(array(
            'response' => array('ok' => true, 'data' => $this->normalizeLog($row, true)),
            '_serialize' => 'response'
        ));
    }

    private function recordConditions($id)
    {
        $conditions = array(
            'CallLog.id' => (int)$id,
            'CallLog.visible' => true
        );
        if (!$this->canViewAll()) {
            $conditions['CallLog.user_id'] = $this->currentUserId();
        }
        return $conditions;
    }

    private function validateLogData($data, $existing = array())
    {

    $requiredMessages = array(
        'purpose_id' => 'Select a call purpose.',
        'date' => 'Select the call date.',
        'type' => 'Select whether the call was incoming or outgoing.'
    );
    foreach ($requiredMessages as $field => $message) {
        if (!isset($data[$field]) || !is_scalar($data[$field]) || trim((string)$data[$field]) === '') {
            return array('ok' => false, 'msg' => $message);
        }
    }
    if (isset($data['client_name'])) {
        if (!is_scalar($data['client_name'])) {
            return array('ok' => false, 'msg' => 'Enter the client name as text.');
        }
        if (mb_strlen(trim($data['client_name'])) > 255) {
            return array('ok' => false, 'msg' => 'Client name must not exceed 255 characters.');
        }
    }
    if (!ctype_digit((string)$data['purpose_id'])) {
        return array('ok' => false, 'msg' => 'Select an active call purpose.');
    }
    if (!in_array($data['type'], array('Incoming', 'Outgoing'), true)) {
        return array('ok' => false, 'msg' => 'Select a valid call type.');
    }
    if (!isset($data['answered']) || !is_scalar($data['answered']) || !in_array((string)$data['answered'], array('0', '1'), true)) {
        return array('ok' => false, 'msg' => 'Select whether the call was answered.');
    }
    $date = DateTime::createFromFormat('!Y-m-d', $data['date']);
    if (!$date || $date->format('Y-m-d') !== $data['date']) {
        return array('ok' => false, 'msg' => 'Enter a valid call date.');
    }
    $times = array('start_time' => null, 'end_time' => null);
    foreach (array('start_time', 'end_time') as $field) {
        if (!isset($data[$field]) || (is_scalar($data[$field]) && trim((string)$data[$field]) === '')) {
            continue; // optional
        }
        if (!is_scalar($data[$field])) {
            return array('ok' => false, 'msg' => 'The call ' . str_replace('_', ' ', $field) . ' must be a valid time, such as 9:00 AM.');
        }
        $times[$field] = $this->normalizeClockTime($data[$field]);
        if ($times[$field] === false) {
            return array('ok' => false, 'msg' => 'The call ' . str_replace('_', ' ', $field) . ' is invalid. Enter a time such as 9:00 AM.');
        }
    }
    if ($times['start_time'] !== null && $times['end_time'] !== null
        && $times['end_time'] <= $times['start_time']) {
        return array(
            'ok' => false,
            'msg' => 'Call end time (' . date('g:i A', strtotime($times['end_time']))
                . ') must be later than call start time (' . date('g:i A', strtotime($times['start_time']))
                . '). Check the AM/PM values.'
        );
    }
        // $required = array('client_management_id', 'purpose_id', 'date', 'start_time', 'end_time', 'type');
        // foreach ($required as $field) {
        //     if (!isset($data[$field]) || !is_scalar($data[$field]) || trim((string)$data[$field]) === '') {
        //         return array('ok' => false, 'msg' => 'Please complete all required fields.');
        //     }
        // }
        // if (!ctype_digit((string)$data['client_management_id']) || (int)$data['client_management_id'] < 1) {
        //     return array('ok' => false, 'msg' => 'Select a client from Client Management.');
        // }
        // $client = $this->ClientManagement->find('first', array(
        //     'conditions' => array(
        //         'ClientManagement.id' => (int)$data['client_management_id'],
        //         'ClientManagement.visible' => true
        //     ),
        //     'fields' => array('ClientManagement.id', 'ClientManagement.client_name')
        // ));
        // if (empty($client)) {
        //     return array('ok' => false, 'msg' => 'The selected client is no longer available in Client Management.');
        // }
        // if (!ctype_digit((string)$data['purpose_id'])) {
        //     return array('ok' => false, 'msg' => 'Select an active call purpose.');
        // }
        // if (!in_array($data['type'], array('Incoming', 'Outgoing'), true)) {
        //     return array('ok' => false, 'msg' => 'Select a valid call type.');
        // }
        // if (!isset($data['answered']) || !is_scalar($data['answered']) || !in_array((string)$data['answered'], array('0', '1'), true)) {
        //     return array('ok' => false, 'msg' => 'Select whether the call was answered.');
        // }
        // $date = DateTime::createFromFormat('!Y-m-d', $data['date']);
        // if (!$date || $date->format('Y-m-d') !== $data['date']) {
        //     return array('ok' => false, 'msg' => 'Enter a valid call date.');
        // }
        // $times = array();
        // foreach (array('start_time', 'end_time') as $field) {
        //     $times[$field] = $this->normalizeClockTime($data[$field]);
        //     if ($times[$field] === false) {
        //         return array('ok' => false, 'msg' => 'Enter valid call start and end times.');
        //     }
        // }


        if (isset($data['remarks']) && !is_scalar($data['remarks'])) {
            return array('ok' => false, 'msg' => 'Enter remarks as text.');
        }

        if (isset($data['focal_person'])) {
            if (!is_scalar($data['focal_person'])) {
                return array('ok' => false, 'msg' => 'Enter the focal person as text.');
            }
            if (mb_strlen(trim($data['focal_person'])) > 255) {
                return array('ok' => false, 'msg' => 'Focal person must not exceed 255 characters.');
            }
        }

        $purpose = $this->CallLogPurpose->find('first', array(
            'conditions' => array(
                'CallLogPurpose.id' => (int)$data['purpose_id'],
                'CallLogPurpose.visible' => true
            )
        ));
        $unchangedInactivePurpose = !empty($existing)
            && (int)$existing['purpose_id'] === (int)$data['purpose_id'];
        if (empty($purpose) || (!$purpose['CallLogPurpose']['active'] && !$unchangedInactivePurpose)) {
            return array('ok' => false, 'msg' => 'Select an active call purpose.');
        }
        return array(
            'ok' => true,
            'purpose' => $purpose['CallLogPurpose']['name'],
            // 'client_name' => trim($data['client_name']),
            'client_name' => isset($data['client_name']) ? trim($data['client_name']) : '',
            'times' => $times
        );
    }

    private function normalizeClockTime($value)
    {
        $formats = array('!g:i A', '!g:i a', '!H:i', '!H:i:s');
        foreach ($formats as $format) {
            $time = DateTime::createFromFormat($format, trim($value));
            $errors = DateTime::getLastErrors();
            if ($time && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                return $time->format('H:i:s');
            }
        }
        return false;
    }

    private function saveLog($id = null)
    {
        $action = $id === null ? 'add' : 'edit';
        if (!$this->hasCallLogPermission($action)) {
            return $this->deny('You do not have permission to ' . $action . ' call logs.');
        }

        $posted = isset($this->request->data['CallLog']) && is_array($this->request->data['CallLog']) ? $this->request->data['CallLog'] : array();
        if ($id !== null) {
            $existing = $this->CallLog->find('first', array('conditions' => $this->recordConditions($id)));
            if (empty($existing)) {
                return $this->deny('Call log not found.', 404);
            }
            $posted['id'] = (int)$id;
        } else {
            unset($posted['id']);
            $this->CallLog->create();
        }

        $validation = $this->validateLogData($posted, isset($existing['CallLog']) ? $existing['CallLog'] : array());
        if (!$validation['ok']) {
            return $this->deny($validation['msg'], 400);
        }

        $posted['purpose'] = $validation['purpose'];
        $posted['client_name'] = $validation['client_name'];
        $posted['start_time'] = $validation['times']['start_time'];
        $posted['end_time'] = $validation['times']['end_time'];
        unset($posted['client_management_id']); // no longer posted from the form
        $posted['answered'] = (int)$posted['answered'];
        $posted['remarks'] = isset($posted['remarks']) ? trim($posted['remarks']) : '';
        $posted['focal_person'] = isset($posted['focal_person']) ? trim($posted['focal_person']) : '';

        // $posted['purpose'] = $validation['purpose'];
        // $posted['client_management_id'] = (int)$posted['client_management_id'];
        // $posted['client_name'] = $validation['client_name'];
        // $posted['start_time'] = $validation['times']['start_time'];
        // $posted['end_time'] = $validation['times']['end_time'];
        // $posted['answered'] = (int)$posted['answered'];
        // $posted['remarks'] = isset($posted['remarks']) ? trim($posted['remarks']) : '';
        // $posted['focal_person'] = isset($posted['focal_person']) ? trim($posted['focal_person']) : '';
        // $posted['client_name'] = trim($posted['client_name']);
        if ($id === null) {
            $posted['user_id'] = $this->currentUserId();
            $posted['visible'] = true;
        }

        // $fields = array('client_management_id', 'client_name', 'purpose_id', 'purpose', 'date', 'start_time', 'end_time', 'type', 'answered', 'remarks');
        // $fields = array('client_name', 'focal_person', 'purpose_id', 'purpose', 'date', 'start_time', 'end_time', 'type', 'answered', 'remarks');
        $fields = array('client_name', 'focal_person', 'purpose_id', 'purpose', 'date', 'start_time', 'end_time', 'type', 'answered', 'remarks');
        if ($id === null) {
            $fields[] = 'user_id';
            $fields[] = 'visible';
        }
        if (!$this->CallLog->save($posted, true, $fields)) {
            return $this->deny('Call log could not be saved. Check the entered values.', 400);
        }
        $this->set(array(
            'response' => array('ok' => true, 'msg' => 'Call log has been saved.', 'id' => $this->CallLog->id),
            '_serialize' => 'response'
        ));
    }

    public function add()
    {
        return $this->saveLog();
    }

    public function edit($id = null)
    {
        return $this->saveLog($id);
    }

    public function delete($id = null)
    {
        if (!$this->hasCallLogPermission('delete')) {
            return $this->deny('You do not have permission to delete call logs.');
        }
        $row = $this->CallLog->find('first', array('conditions' => $this->recordConditions($id)));
        if (empty($row)) {
            return $this->deny('Call log not found.', 404);
        }
        if (!$this->CallLog->hide($id)) {
            return $this->deny('Call log could not be deleted.', 400);
        }
        $this->set(array(
            'response' => array('ok' => true, 'msg' => 'Call log has been deleted.'),
            '_serialize' => 'response'
        ));
    }

    // public function export()
    // {
    //     if (!$this->hasCallLogPermission('export')) {
    //         return $this->deny('You do not have permission to export call logs.');
    //     }
    //     $filters = $this->validatedFilters();
    //     if ($filters === false) {
    //         return $this->deny('Invalid date filter.', 400);
    //     }

    //     $this->autoRender = false;
    //     $this->response->type('csv');
    //     $this->response->download('call-logs-' . date('Y-m-d') . '.csv');
    //     $output = fopen('php://temp', 'r+');
    //     fputcsv($output, array('Client Name', 'Purpose', 'Time', 'Type', 'Answered', 'Date', 'Remarks', 'Encoded By'));
    //     foreach ($this->filteredRows($filters) as $row) {
    //         $log = $row['CallLog'];
    //         $values = array(
    //             $log['client_name'],
    //             !empty($row['CallLogPurpose']['name']) ? $row['CallLogPurpose']['name'] : $log['purpose'],
    //             date('g:i A', strtotime($log['start_time'])) . ' - ' . date('g:i A', strtotime($log['end_time'])),
    //             $log['type'],
    //             $log['answered'] ? 'YES' : 'NO',
    //             $log['date'],
    //             $log['remarks'],
    //             !empty($row['User']['id']) ? trim($row['User']['first_name'] . ' ' . $row['User']['last_name']) : ''
    //         );
    //         foreach ($values as &$value) {
    //             if (preg_match('/^\s*[=+\-@]/', (string)$value)) {
    //                 $value = "'" . $value;
    //             }
    //         }
    //         unset($value);
    //         fputcsv($output, $values);
    //     }
    //     rewind($output);
    //     $csv = stream_get_contents($output);
    //     fclose($output);
    //     $this->response->body($csv);
    //     return $this->response;
    // }

    public function export()
    {
        if (!$this->hasCallLogPermission('export')) {
            return $this->deny('You do not have permission to export call logs.');
        }
        $filters = $this->validatedFilters();
        if ($filters === false) {
            return $this->deny('Invalid date filter.', 400);
        }

        $esc = function ($value) {
            return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
        };
        // mso-number-format forces Excel to treat the cell as text (also blocks formula injection)
        $text = ' style="mso-number-format:\'\\@\'; vertical-align:top;"';

        $html  = '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head>';
        $html .= '<meta http-equiv="Content-Type" content="text/html; charset=utf-8">';
        $html .= '</head><body>';
        $html .= '<table border="1">';
        $html .= '<tr><td colspan="10" style="font-size:16px; font-weight:bold; text-align:center;">CALL LOGS</td></tr>';
        $html .= '<tr><td colspan="10" style="text-align:center;">Generated on ' . date('F j, Y') . '</td></tr>';
        $html .= '<tr style="background:#669839; color:#ffffff; font-weight:bold; text-align:center;">';
        $html .= '<th>NO.</th><th>CLIENT NAME</th><th>FOCAL PERSON</th><th>DEPARTMENT</th><th>TIME</th><th>TYPE</th>';
        $html .= '<th>ANSWERED</th><th>DATE</th><th>REMARKS</th><th>ENCODED BY</th>';
        $html .= '</tr>';


        $rows = $this->filteredRows($filters);
        if (!empty($rows)) {
            foreach ($rows as $i => $row) {
                $log = $row['CallLog'];
                $purposeName = !empty($row['CallLogPurpose']['name']) ? $row['CallLogPurpose']['name'] : $log['purpose'];
                $userName = !empty($row['User']['id'])
                    ? trim($row['User']['first_name'] . ' ' . $row['User']['last_name']) // adjust to your users table
                    : '';

                $html .= '<tr>';
                $html .= '<td style="text-align:center; vertical-align:top;">' . ($i + 1) . '</td>';
                $html .= '<td' . $text . '>' . $esc(strtoupper($log['client_name'])) . '</td>';
                $html .= '<td' . $text . '>' . $esc(strtoupper($log['focal_person'])) . '</td>'; 
                $html .= '<td' . $text . '>' . $esc(strtoupper($purposeName)) . '</td>';
                // $html .= '<td' . $text . '>' . $esc(date('g:i A', strtotime($log['start_time'])) . ' - ' . date('g:i A', strtotime($log['end_time']))) . '</td>';
                $timeText = ($log['start_time'] && $log['end_time'])
                    ? date('g:i A', strtotime($log['start_time'])) . ' - ' . date('g:i A', strtotime($log['end_time']))
                    : '';
                $html .= '<td' . $text . '>' . $esc($timeText) . '</td>';
                $html .= '<td' . $text . '>' . $esc($log['type']) . '</td>';
                $html .= '<td' . $text . '>' . ($log['answered'] ? 'YES' : 'NO') . '</td>';
                $html .= '<td' . $text . '>' . $esc(date('m/d/Y', strtotime($log['date']))) . '</td>';
                $html .= '<td' . $text . '>' . nl2br($esc($log['remarks'])) . '</td>';
                $html .= '<td' . $text . '>' . $esc(strtoupper($userName)) . '</td>';
                $html .= '</tr>';
            }
        } else {
            $html .= '<tr><td colspan="10" style="text-align:center;">No call logs found.</td></tr>';
        }
        $html .= '</table></body></html>';

        $this->autoRender = false;
        $this->response->type(array('xls' => 'application/vnd.ms-excel'));
        $this->response->type('xls');
        $this->response->download('call-logs-' . date('Y-m-d') . '.xls');
        $this->response->body($html);
        return $this->response;
    }

    private function formatTime($value, $format)
    {
        return empty($value) ? '' : date($format, strtotime($value));
    }

    private function usersWithLogs()
    {
        $rows = $this->CallLog->find('all', array(
            'conditions' => array(
                'CallLog.visible' => true,
                'CallLog.user_id >' => 0
            ),
            'fields' => array('User.id', 'User.first_name', 'User.last_name'),
            'contain' => array('User'),
            'group' => array('User.id', 'User.first_name', 'User.last_name'),
            'order' => array('User.first_name' => 'ASC', 'User.last_name' => 'ASC')
        ));

        $users = array();
        foreach ($rows as $row) {
            if (empty($row['User']['id'])) {
                continue;
            }
            $users[] = array(
                'id' => (int)$row['User']['id'],
                'value' => trim($row['User']['first_name'] . ' ' . $row['User']['last_name'])
            );
        }
        return $users;
    }

}
