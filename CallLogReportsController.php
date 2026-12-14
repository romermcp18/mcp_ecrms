<?php

App::uses('AppController', 'Controller');
App::uses('CakeEmail', 'Network/Email');
App::uses('CallLogReportPdf', 'Lib');

class CallLogReportsController extends AppController
{
    const DEFAULT_TO_EMAIL = 'dailyreports.audit@mycreativepanda.ph';

    public $layout = null;
    public $uses = array('CallLogReport', 'CallLogReportEntry', 'CallLogReportAttachment', 'CallLogPurpose');
    public $components = array('Paginator', 'RequestHandler');

    public function beforeFilter()
    {
        parent::beforeFilter();
        $this->RequestHandler->ext = 'json';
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

    private function reportConditions($id = null)
    {
        $conditions = array('CallLogReport.visible' => true);
        if ($id !== null) {
            $conditions['CallLogReport.id'] = (int)$id;
        }
        if (!$this->canViewAll()) {
            $conditions['CallLogReport.user_id'] = $this->currentUserId();
        }
        return $conditions;
    }

    private function reportFilterConditions($filters)
    {
        foreach ($filters as $value) {
            if (!is_scalar($value)) {
                return false;
            }
        }
        $conditions = $this->reportConditions();
        if (!empty($filters['status'])) {
            if (!in_array($filters['status'], array('Draft', 'Reviewed', 'Sent'), true)) {
                return false;
            }
            $conditions['CallLogReport.status'] = $filters['status'];
        }
        if (isset($filters['department_id']) && $filters['department_id'] !== '') {
            if (!ctype_digit((string)$filters['department_id']) || (int)$filters['department_id'] < 1) {
                return false;
            }
            $conditions['CallLogReport.department_id'] = (int)$filters['department_id'];
        }
        foreach (array('startDate' => '>=', 'endDate' => '<=') as $field => $operator) {
            if (!empty($filters[$field])) {
                $date = DateTime::createFromFormat('!Y-m-d', $filters[$field]);
                if (!$date || $date->format('Y-m-d') !== $filters[$field]) {
                    return false;
                }
                $conditions['CallLogReport.report_date ' . $operator] = $filters[$field];
            }
        }
        if (!empty($filters['startDate']) && !empty($filters['endDate']) && $filters['startDate'] > $filters['endDate']) {
            return false;
        }
        if (!empty($filters['search'])) {
            $search = '%' . trim($filters['search']) . '%';
            $conditions[] = array('OR' => array(
                'CallLogReport.subject LIKE' => $search,
                'CallLogReport.content LIKE' => $search
            ));
        }
        return $conditions;
    }

    private function normalizeReport($row, $includeEntries = false)
    {
        $report = $row['CallLogReport'];
        $report['department_name'] = !empty($row['CallLogPurpose']['name']) ? $row['CallLogPurpose']['name'] : '';
        $report['report_date_label'] = date('m/d/Y', strtotime($report['report_date']));
        $report['user_name'] = !empty($row['User']['id'])
            ? trim($row['User']['first_name'] . ' ' . $row['User']['last_name']) : '';
        $report['can_edit'] = in_array($report['status'], array('Draft', 'Reviewed'), true);
        $report['can_delete'] = $report['status'] === 'Draft';
        $report['email_logo_url'] = Router::url('/assets/img/Logo.png', true);
        if ($includeEntries) {
            $report['entries'] = isset($row['CallLogReportEntry']) ? $row['CallLogReportEntry'] : array();
            $report['attachments'] = array();
            if (!empty($row['CallLogReportAttachment'])) {
                foreach ($row['CallLogReportAttachment'] as $file) {
                    $report['attachments'][] = array(
                        'id' => (int)$file['id'],
                        'name' => $file['original_name'],
                        'size' => (int)$file['size'],
                        'url' => Router::url('/api/call_log_reports/download_attachment/' . (int)$file['id'], true)
                    );
                }
            }
        }
        return $report;
    }

    public function defaults()
    {
        if (!$this->hasCallLogPermission('add')) {
            return $this->deny('You do not have permission to create call log reports.');
        }

        $previous = $this->CallLogReport->find('first', array(
            'conditions' => array(
                'CallLogReport.user_id' => $this->currentUserId(),
                'CallLogReport.visible' => true
            ),
            'fields' => array('CallLogReport.from_email', 'CallLogReport.to_emails',
                'CallLogReport.cc_emails', 'CallLogReport.subject'),
            'order' => array('CallLogReport.created' => 'DESC', 'CallLogReport.id' => 'DESC'),
            'recursive' => -1
        ));
        $previous = !empty($previous['CallLogReport']) ? $previous['CallLogReport'] : array();

        $this->set(array(
            'response' => array(
                'ok' => true,
                'data' => array(
                    'report_date' => date('Y-m-d'),
                    'from_email' => !empty($previous['from_email']) ? $previous['from_email'] : $this->Global->Settings('email'),
                    'to_emails' => !empty($previous['to_emails']) ? $previous['to_emails'] : self::DEFAULT_TO_EMAIL,
                    'cc_emails' => isset($previous['cc_emails']) ? $previous['cc_emails'] : '',
                    'subject' => !empty($previous['subject']) ? $previous['subject'] : 'Call Logs Report',
                    'content' => $this->defaultEmailContent(),
                    'email_logo_url' => Router::url('/assets/img/Logo.png', true)
                )
            ),
            '_serialize' => 'response'
        ));
    }

    private function defaultEmailContent()
    {
        return "--\nGood day, please see attached file. Thank you.\n--\n\nBest Regards,\n\n[Logo]\n\n"
            . "MY CREATIVE PANDA INC.\n"
            . "2nd Floor, Amari Building, Blk. 3, Brgy. San Nicolas, McArthur Highway, Tarlac City.\n"
            . "http://www.mycreativepanda.ph\n"
            . "janine@mycreativepanda.ph\n"
            . "Tel: +63 (045) 985-6909 | 0917-128-1476";
    }

    private function callLogReportEmailHtml($content)
    {
        $body = nl2br(h($content));
        $logo = '<img src="cid:call-log-report-logo" alt="MY CREATIVE PANDA INC." style="width:150px;height:auto">';
        $body = str_replace('[Logo]', $logo, $body);
        return '<div style="font-family:Arial,sans-serif;font-size:14px;color:#222">' . $body . '</div>';
    }

    public function index()
    {
        if (!$this->hasCallLogPermission('index')) {
            return $this->deny('You do not have permission to view call log reports.');
        }
        $filters = $this->request->query;
        $conditions = $this->reportFilterConditions($filters);
        if ($conditions === false) {
            return $this->deny('Invalid report filter.', 400);
        }
        $this->paginate = array(
            'CallLogReport' => array(
                'conditions' => $conditions,
                'contain' => array('CallLogPurpose', 'User'),
                'limit' => 25,
                'page' => isset($filters['page']) ? max(1, (int)$filters['page']) : 1,
                'order' => array('CallLogReport.report_date' => 'DESC', 'CallLogReport.id' => 'DESC')
            )
        );
        $rows = $this->paginate('CallLogReport');
        $reports = array();
        foreach ($rows as $row) {
            $reports[] = $this->normalizeReport($row);
        }
        $this->set(array(
            'response' => array(
                'ok' => true,
                'data' => $reports,
                'paginator' => $this->request->params['paging']['CallLogReport'],
                'canViewAll' => $this->canViewAll()
            ),
            '_serialize' => 'response'
        ));
    }

    public function export()
    {
        if (!$this->hasCallLogPermission('export')) {
            return $this->deny('You do not have permission to export call log reports.');
        }
        $conditions = $this->reportFilterConditions($this->request->query);
        if ($conditions === false) {
            return $this->deny('Invalid report filter.', 400);
        }
        $rows = $this->CallLogReport->find('all', array(
            'conditions' => $conditions,
            'contain' => array('CallLogPurpose', 'CallLogReportEntry', 'User'),
            'order' => array('CallLogReport.report_date' => 'DESC', 'CallLogReport.id' => 'DESC')
        ));
        $escape = function ($value) {
            return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
        };
        $textStyle = ' style="mso-number-format:\'\\@\'; vertical-align:top;"';
        $html = '<html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
        $html .= '<table border="1"><tr style="background:#669839;color:#fff;font-weight:bold">';
        $html .= '<th>NO.</th><th>DEPARTMENT</th><th>DATE</th><th>SUBJECT</th><th>STATUS</th><th>CALL LOGS</th><th>ENCODED BY</th></tr>';
        foreach ($rows as $index => $row) {
            $report = $row['CallLogReport'];
            $department = !empty($row['CallLogPurpose']['name']) ? $row['CallLogPurpose']['name'] : '';
            $userName = !empty($row['User']['id'])
                ? trim($row['User']['first_name'] . ' ' . $row['User']['last_name']) : '';
            $html .= '<tr>';
            $html .= '<td style="text-align:center">' . ($index + 1) . '</td>';
            $html .= '<td' . $textStyle . '>' . $escape($department) . '</td>';
            $html .= '<td' . $textStyle . '>' . $escape(date('m/d/Y', strtotime($report['report_date']))) . '</td>';
            $html .= '<td' . $textStyle . '>' . $escape($report['subject']) . '</td>';
            $html .= '<td' . $textStyle . '>' . $escape($report['status']) . '</td>';
            $html .= '<td style="text-align:center">' . count($row['CallLogReportEntry']) . '</td>';
            $html .= '<td' . $textStyle . '>' . $escape($userName) . '</td>';
            $html .= '</tr>';
        }
        if (empty($rows)) {
            $html .= '<tr><td colspan="7" style="text-align:center">No call log reports found.</td></tr>';
        }
        $html .= '</table></body></html>';

        $this->autoRender = false;
        $this->response->type(array('xls' => 'application/vnd.ms-excel'));
        $this->response->type('xls');
        $this->response->download('call-log-reports-' . date('Y-m-d') . '.xls');
        $this->response->body($html);
        return $this->response;
    }

    public function view($id = null)
    {
        if (!$this->hasCallLogPermission('view')) {
            return $this->deny('You do not have permission to view call log reports.');
        }
        $row = $this->CallLogReport->find('first', array(
            'conditions' => $this->reportConditions($id),
            'contain' => array('CallLogPurpose', 'CallLogReportEntry', 'CallLogReportAttachment', 'User')
        ));
        if (empty($row)) {
            return $this->deny('Call log report not found.', 404);
        }
        $this->set(array(
            'response' => array('ok' => true, 'data' => $this->normalizeReport($row, true)),
            '_serialize' => 'response'
        ));
    }

    private function validEmailList($value, $required)
    {
        if (!is_scalar($value)) {
            return false;
        }
        $value = trim((string)$value);
        if ($value === '') {
            return !$required;
        }
        foreach (preg_split('/[,;]+/', $value) as $email) {
            if (!filter_var(trim($email), FILTER_VALIDATE_EMAIL)) {
                return false;
            }
        }
        return true;
    }

    private function validateReport($data, $entries, $existingDepartmentId = null)
    {
        $requiredMessages = array(
            'department_id' => 'Select a department.',
            'report_date' => 'Select the report date.',
            'from_email' => 'Enter the sender email address.',
            'to_emails' => 'Enter at least one recipient email address.',
            'subject' => 'Enter an email subject.',
            'content' => 'Enter the email content.'
        );
        foreach ($requiredMessages as $field => $message) {
            if (!isset($data[$field]) || !is_scalar($data[$field]) || trim((string)$data[$field]) === '') {
                return array('ok' => false, 'msg' => $message);
            }
        }
        if (!ctype_digit((string)$data['department_id'])) {
            return array('ok' => false, 'msg' => 'Select a department.');
        }
        $department = $this->CallLogPurpose->find('first', array(
            'conditions' => array(
                'CallLogPurpose.id' => (int)$data['department_id'],
                'CallLogPurpose.visible' => true
            ),
            'recursive' => -1
        ));
        if (empty($department) || (!$department['CallLogPurpose']['active']
            && (int)$existingDepartmentId !== (int)$data['department_id'])) {
            return array('ok' => false, 'msg' => 'Select an active department.');
        }
        $date = DateTime::createFromFormat('!Y-m-d', $data['report_date']);
        if (!$date || $date->format('Y-m-d') !== $data['report_date']) {
            return array('ok' => false, 'msg' => 'Enter a valid report date.');
        }
        if (!filter_var(trim($data['from_email']), FILTER_VALIDATE_EMAIL)
            || !$this->validEmailList($data['to_emails'], true)
            || !$this->validEmailList(isset($data['cc_emails']) ? $data['cc_emails'] : '', false)) {
            return array('ok' => false, 'msg' => 'Enter valid sender and recipient email addresses.');
        }
        if (strlen(trim($data['from_email'])) > 255 || mb_strlen(trim($data['subject'])) > 255 || strlen($data['to_emails']) > 4000
            || strlen(isset($data['cc_emails']) ? $data['cc_emails'] : '') > 4000
            || mb_strlen(trim($data['content'])) > 10000) {
            return array('ok' => false, 'msg' => 'Email fields exceed the allowed length.');
        }
        if (!is_array($entries) || count($entries) < 1 || count($entries) > 200) {
            return array('ok' => false, 'msg' => 'Add between 1 and 200 call log entries.');
        }
        $normalized = array();
        $entryNumber = 0;
        foreach ($entries as $entry) {
            $entryNumber++;
            if (!is_array($entry)) {
                return array('ok' => false, 'msg' => 'Call log entry ' . $entryNumber . ' is missing or invalid.');
            }
            if (!isset($entry['client_name']) || !is_scalar($entry['client_name']) || trim((string)$entry['client_name']) === '') {
                return array('ok' => false, 'msg' => 'Call log entry ' . $entryNumber . ': enter a client name.');
            }
            if (!isset($entry['purpose']) || !is_scalar($entry['purpose']) || trim((string)$entry['purpose']) === '') {
                return array('ok' => false, 'msg' => 'Call log entry ' . $entryNumber . ': enter the call purpose or details.');
            }
            if (!isset($entry['status']) || !is_scalar($entry['status'])) {
                return array('ok' => false, 'msg' => 'Call log entry ' . $entryNumber . ': select Incoming or Outgoing.');
            }
            $client = trim($entry['client_name']);
            $purpose = trim($entry['purpose']);
            if (mb_strlen($client) > 255) {
                return array('ok' => false, 'msg' => 'Call log entry ' . $entryNumber . ': client name must not exceed 255 characters.');
            }
            if (mb_strlen($purpose) > 2000) {
                return array('ok' => false, 'msg' => 'Call log entry ' . $entryNumber . ': purpose or details must not exceed 2,000 characters.');
            }
            if (!in_array($entry['status'], array('Incoming', 'Outgoing'), true)) {
                return array('ok' => false, 'msg' => 'Call log entry ' . $entryNumber . ': select Incoming or Outgoing.');
            }
            $normalized[] = array('client_name' => $client, 'purpose' => $purpose, 'status' => $entry['status']);
        }
        return array('ok' => true, 'department' => $department['CallLogPurpose'], 'entries' => $normalized);
    }

    private function saveReport($id = null)
    {
        $action = $id === null ? 'add' : 'edit';
        if (!$this->hasCallLogPermission($action)) {
            return $this->deny('You do not have permission to ' . $action . ' call log reports.');
        }
        $data = isset($this->request->data['CallLogReport']) && is_array($this->request->data['CallLogReport'])
            ? $this->request->data['CallLogReport'] : array();
        $entries = isset($this->request->data['CallLogReportEntry'])
            ? $this->request->data['CallLogReportEntry'] : array();
        $existing = array();
        if ($id !== null) {
            $existing = $this->CallLogReport->find('first', array(
                'conditions' => $this->reportConditions($id),
                'recursive' => -1
            ));
            if (empty($existing)) {
                return $this->deny('Call log report not found.', 404);
            }
            if (!in_array($existing['CallLogReport']['status'], array('Draft', 'Reviewed'), true)) {
                return $this->deny('Sent call log reports cannot be edited.', 400);
            }
            $data['id'] = (int)$id;
        }
        $existingDepartmentId = !empty($existing['CallLogReport']['department_id'])
            ? $existing['CallLogReport']['department_id'] : null;
        $validation = $this->validateReport($data, $entries, $existingDepartmentId);
        if (!$validation['ok']) {
            return $this->deny($validation['msg'], 400);
        }
        $reportData = array(
            'department_id' => (int)$data['department_id'],
            'report_date' => $data['report_date'],
            'from_email' => trim($data['from_email']),
            'to_emails' => trim($data['to_emails']),
            'cc_emails' => isset($data['cc_emails']) ? trim($data['cc_emails']) : '',
            'subject' => trim($data['subject']),
            'content' => trim($data['content']),
            'status' => 'Draft',
            'reviewed_at' => null,
            'sent_at' => null
        );
        $fields = array_keys($reportData);
        if ($id === null) {
            $reportData['user_id'] = $this->currentUserId();
            $reportData['visible'] = true;
            $fields[] = 'user_id';
            $fields[] = 'visible';
            $this->CallLogReport->create();
        } else {
            $reportData['id'] = (int)$id;
            $fields[] = 'id';
        }

        $source = $this->CallLogReport->getDataSource();
        $source->begin();
        if (!$this->CallLogReport->save($reportData, true, $fields)) {
            $source->rollback();
            return $this->deny('Call log report could not be saved.', 400);
        }
        $reportId = $this->CallLogReport->id;
        if ($id !== null && !$this->CallLogReportEntry->deleteAll(
            array('CallLogReportEntry.call_log_report_id' => $reportId), false
        )) {
            $source->rollback();
            return $this->deny('Existing call log entries could not be replaced.', 400);
        }
        foreach ($validation['entries'] as $order => $entry) {
            $this->CallLogReportEntry->create();
            $saved = $this->CallLogReportEntry->save(array(
                'call_log_report_id' => $reportId,
                'sort_order' => $order,
                'client_name' => $entry['client_name'],
                'purpose' => $entry['purpose'],
                'status' => $entry['status']
            ), true, array('call_log_report_id', 'sort_order', 'client_name', 'purpose', 'status'));
            if (!$saved) {
                $source->rollback();
                return $this->deny('Call log entries could not be saved.', 400);
            }
        }
        if (!$source->commit()) {
            $source->rollback();
            return $this->deny('The call log report could not be committed to the database.', 500);
        }
        $this->set(array(
            'response' => array('ok' => true, 'msg' => 'Call log report saved as a draft.', 'id' => $reportId),
            '_serialize' => 'response'
        ));
    }

    public function add()
    {
        return $this->saveReport();
    }

    public function edit($id = null)
    {
        return $this->saveReport($id);
    }

    public function delete($id = null)
    {
        if (!$this->hasCallLogPermission('delete')) {
            return $this->deny('You do not have permission to delete call log reports.');
        }
        $report = $this->CallLogReport->find('first', array(
            'conditions' => $this->reportConditions($id),
            'recursive' => -1
        ));
        if (empty($report)) {
            return $this->deny('Call log report not found.', 404);
        }
        if ($report['CallLogReport']['status'] !== 'Draft') {
            return $this->deny('Only draft call log reports can be deleted.', 400);
        }
        if (!$this->CallLogReport->save(array('id' => (int)$id, 'visible' => false), true, array('id', 'visible'))) {
            return $this->deny('Call log report could not be deleted.', 400);
        }
        $this->set(array(
            'response' => array('ok' => true, 'msg' => 'Call log report has been deleted.'),
            '_serialize' => 'response'
        ));
    }

    public function review($id = null)
    {
        if (!$this->hasCallLogPermission('view')) {
            return $this->deny('You do not have permission to review call log reports.');
        }
        $row = $this->CallLogReport->find('first', array(
            'conditions' => $this->reportConditions($id),
            'contain' => array('CallLogPurpose', 'CallLogReportEntry')
        ));
        if (empty($row)) {
            return $this->deny('Call log report not found.', 404);
        }
        $report = $row['CallLogReport'];
        if (!in_array($report['status'], array('Draft', 'Reviewed'), true)) {
            return $this->deny('This call log report has already been sent.', 400);
        }
        if (empty($row['CallLogReportEntry'])) {
            return $this->deny('The report has no call log entries to send.', 400);
        }
        $includeLogo = strpos((string)$report['content'], '[Logo]') !== false;
        $logoPath = WWW_ROOT . 'assets' . DS . 'img' . DS . 'Logo.png';
        if ($includeLogo && (!is_file($logoPath) || !is_readable($logoPath))) {
            CakeLog::error('Call log report email logo is missing or unreadable: ' . $logoPath);
            return $this->deny('The report email could not be sent because its logo image is unavailable.', 500);
        }
        $extraFiles = $this->storedAttachments($id);
        if ($extraFiles === false) {
            return $this->deny('An attached file is missing on the server. Remove it and upload it again.', 500);
        }
        if ($report['status'] === 'Draft') {
            if (!$this->CallLogReport->save(array(
                'id' => (int)$id,
                'status' => 'Reviewed',
                'reviewed_at' => date('Y-m-d H:i:s')
            ), true, array('id', 'status', 'reviewed_at'))) {
                return $this->deny('The report could not be marked as reviewed.', 400);
            }
        }
        $to = array_map('trim', preg_split('/[,;]+/', $report['to_emails']));
        $cc = trim($report['cc_emails']) === ''
            ? array() : array_map('trim', preg_split('/[,;]+/', $report['cc_emails']));
        $html = $this->callLogReportEmailHtml($report['content']);
        try {
            $email = new CakeEmail();
            $email->config('default');
            $email->emailFormat('html');
            $email->to($to);
            if (!empty($cc)) {
                $email->cc($cc);
            }
            $email->from(array($report['from_email'] => 'MY CREATIVE PANDA INC.'));
            $email->subject($report['subject']);
            $attachments = array();
            if ($includeLogo) {
                $attachments['Logo.png'] = array(
                    'file' => $logoPath,
                    'mimetype' => 'image/png',
                    'contentId' => 'call-log-report-logo'
                );
            }
            $attachments[$this->pdfFilename($report['subject'])] = array(
                'data' => CallLogReportPdf::render(
                    array_merge($report, array('department_name' => $row['CallLogPurpose']['name'])),
                    $row['CallLogReportEntry']
                ),
                'mimetype' => 'application/pdf'
            );
            foreach ($extraFiles as $name => $definition) {
                $attachmentName = $name;
                for ($index = 1; isset($attachments[$attachmentName]); $index++) {
                    $attachmentName = 'attachment_' . $index . '_' . $name;
                }
                $attachments[$attachmentName] = $definition;
            }
            $email->attachments($attachments);
            if ($email->send($html) === false) {
                throw new RuntimeException('The email transport did not confirm delivery.');
            }
        } catch (Exception $exception) {
            CakeLog::error('Call log report email failed for report ' . (int)$id . ': ' . $exception->getMessage());
            return $this->deny('The report was reviewed but the email could not be sent. Correct the email settings or address, then retry.', 502);
        }
        if (!$this->CallLogReport->save(array(
            'id' => (int)$id,
            'status' => 'Sent',
            'sent_at' => date('Y-m-d H:i:s')
        ), true, array('id', 'status', 'sent_at'))) {
            CakeLog::error('Call log report ' . (int)$id . ' was emailed but its sent status could not be saved.');
            return $this->deny('The email was sent, but the report status could not be updated. Contact an administrator.', 500);
        }
        $this->set(array(
            'response' => array('ok' => true, 'msg' => 'Call log report was emailed successfully.'),
            '_serialize' => 'response'
        ));
    }

    private function pdfFilename($subject)
    {
        $filename = preg_replace('/[^A-Za-z0-9_-]+/', '-', trim($subject));
        $filename = trim($filename, '-_');
        return ($filename !== '' ? $filename : 'call-logs-report') . '.pdf';
    }

    private function attachmentDirectory()
    {
        return APP . 'files' . DS . 'call-log-report-attachments' . DS;
    }

    private function uploadedFiles()
    {
        if (empty($_FILES['files']) || !is_array($_FILES['files']['name'])) {
            return array();
        }
        $raw = $_FILES['files'];
        $files = array();
        foreach ($raw['name'] as $index => $name) {
            $files[] = array(
                'name' => $name,
                'tmp_name' => $raw['tmp_name'][$index],
                'error' => $raw['error'][$index],
                'size' => $raw['size'][$index]
            );
        }
        return $files;
    }

    private function storedAttachments($reportId)
    {
        $rows = $this->CallLogReportAttachment->find('all', array(
            'conditions' => array('CallLogReportAttachment.call_log_report_id' => (int)$reportId),
            'order' => array('CallLogReportAttachment.id' => 'ASC')
        ));
        $files = array();
        foreach ($rows as $row) {
            $attachment = $row['CallLogReportAttachment'];
            $path = $this->attachmentDirectory() . basename($attachment['stored_file']);
            if (!is_file($path) || !is_readable($path)) {
                return false;
            }
            $name = $attachment['original_name'];
            for ($index = 1; isset($files[$name]); $index++) {
                $name = $index . '_' . $attachment['original_name'];
            }
            $files[$name] = array('file' => $path, 'mimetype' => $attachment['mime']);
        }
        return $files;
    }

    private function canEditReportAttachments()
    {
        return $this->hasCallLogPermission('edit') || $this->hasCallLogPermission('add');
    }

    public function attachments($id = null)
    {
        if (!$this->request->is('post')) {
            return $this->deny('Invalid request.', 405);
        }
        if (!$this->canEditReportAttachments()) {
            return $this->deny('You do not have permission to edit call log reports.');
        }
        $report = $this->CallLogReport->find('first', array(
            'conditions' => $this->reportConditions($id),
            'fields' => array('CallLogReport.id', 'CallLogReport.status'),
            'recursive' => -1
        ));
        if (empty($report)) {
            return $this->deny('Call log report not found.', 404);
        }
        if ($report['CallLogReport']['status'] === 'Sent') {
            return $this->deny('Sent call log reports cannot be changed.', 400);
        }
        $uploads = $this->uploadedFiles();
        if (empty($uploads)) {
            return $this->deny('Choose at least one file to attach.', 400);
        }
        $existingCount = $this->CallLogReportAttachment->find('count', array(
            'conditions' => array('CallLogReportAttachment.call_log_report_id' => (int)$id)
        ));
        if ($existingCount + count($uploads) > 10) {
            return $this->deny('A report can have up to 10 attachments.', 400);
        }

        $allowed = array('pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt', 'ppt', 'pptx', 'png', 'jpg', 'jpeg');
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $prepared = array();
        foreach ($uploads as $upload) {
            if ($upload['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) {
                return $this->deny('A file could not be uploaded. Check its size and try again.', 400);
            }
            if ($upload['size'] > 5242880) {
                return $this->deny('Each attachment must be 5 MB or smaller.', 400);
            }
            $name = trim(preg_replace('/[\x00-\x1F\x7F"\\\\\/]+/', '', basename($upload['name'])));
            $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if ($name === '' || !in_array($extension, $allowed, true)) {
                return $this->deny('Allowed attachments: PDF, Word, Excel, PowerPoint, CSV, TXT, PNG, JPG.', 400);
            }
            $mime = $finfo->file($upload['tmp_name']);
            $prepared[] = array(
                'tmp' => $upload['tmp_name'],
                'name' => mb_substr($name, 0, 255),
                'ext' => $extension,
                'size' => (int)$upload['size'],
                'mime' => $mime ? $mime : 'application/octet-stream'
            );
        }

        $directory = $this->attachmentDirectory();
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            return $this->deny('The attachment folder could not be created.', 500);
        }
        $stored = array();
        foreach ($prepared as $file) {
            $strong = false;
            $randomBytes = openssl_random_pseudo_bytes(16, $strong);
            if ($randomBytes === false || !$strong) {
                CakeLog::error('A cryptographically strong call log attachment filename could not be generated.');
                foreach ($stored as $savedFile) {
                    if (is_file($directory . $savedFile['file']) && !unlink($directory . $savedFile['file'])) {
                        CakeLog::warning('Unable to clean up call log attachment after filename generation failed: ' . $savedFile['file']);
                    }
                    $this->CallLogReportAttachment->delete($savedFile['id']);
                }
                return $this->deny('An attachment could not be stored securely.', 500);
            }
            $storedName = bin2hex($randomBytes) . '.' . $file['ext'];
            $moved = move_uploaded_file($file['tmp'], $directory . $storedName);
            $saved = false;
            if ($moved) {
                $this->CallLogReportAttachment->create();
                $saved = $this->CallLogReportAttachment->save(array(
                    'call_log_report_id' => (int)$id,
                    'original_name' => $file['name'],
                    'stored_file' => $storedName,
                    'mime' => $file['mime'],
                    'size' => $file['size'],
                    'created' => date('Y-m-d H:i:s')
                ), true, array('call_log_report_id', 'original_name', 'stored_file', 'mime', 'size', 'created'));
            }
            if (!$saved) {
                if (is_file($directory . $storedName) && !unlink($directory . $storedName)) {
                    CakeLog::warning('Unable to clean up failed call log attachment upload: ' . $storedName);
                }
                foreach ($stored as $savedFile) {
                    if (is_file($directory . $savedFile['file']) && !unlink($directory . $savedFile['file'])) {
                        CakeLog::warning('Unable to clean up call log attachment after a failed batch upload: ' . $savedFile['file']);
                    }
                    $this->CallLogReportAttachment->delete($savedFile['id']);
                }
                return $this->deny('The attachments could not be saved.', 500);
            }
            $stored[] = array('id' => $this->CallLogReportAttachment->id, 'file' => $storedName);
        }
        $this->set(array(
            'response' => array('ok' => true, 'msg' => 'Attachments saved.'),
            '_serialize' => 'response'
        ));
    }

    public function remove_attachment($attachmentId = null)
    {
        if (!$this->canEditReportAttachments()) {
            return $this->deny('You do not have permission to edit call log reports.');
        }
        $attachment = $this->CallLogReportAttachment->find('first', array(
            'conditions' => array('CallLogReportAttachment.id' => (int)$attachmentId)
        ));
        if (empty($attachment)) {
            return $this->deny('Attachment not found.', 404);
        }
        $report = $this->CallLogReport->find('first', array(
            'conditions' => $this->reportConditions($attachment['CallLogReportAttachment']['call_log_report_id']),
            'fields' => array('CallLogReport.id', 'CallLogReport.status'),
            'recursive' => -1
        ));
        if (empty($report)) {
            return $this->deny('Attachment not found.', 404);
        }
        if ($report['CallLogReport']['status'] === 'Sent') {
            return $this->deny('Sent call log reports cannot be changed.', 400);
        }
        if (!$this->CallLogReportAttachment->delete($attachment['CallLogReportAttachment']['id'])) {
            return $this->deny('The attachment could not be removed.', 400);
        }
        $path = $this->attachmentDirectory() . basename($attachment['CallLogReportAttachment']['stored_file']);
        if (is_file($path) && !unlink($path)) {
            CakeLog::warning('Unable to remove call log report attachment file: ' . basename($path));
        }
        $this->set(array(
            'response' => array('ok' => true, 'msg' => 'Attachment removed.'),
            '_serialize' => 'response'
        ));
    }

    public function download_attachment($attachmentId = null)
    {
        $this->autoRender = false;
        if (!$this->hasCallLogPermission('view')) {
            $this->response->statusCode(403);
            return $this->response->body('You do not have permission to view call log reports.');
        }
        $attachment = $this->CallLogReportAttachment->find('first', array(
            'conditions' => array('CallLogReportAttachment.id' => (int)$attachmentId)
        ));
        $report = !empty($attachment) ? $this->CallLogReport->find('first', array(
            'conditions' => $this->reportConditions($attachment['CallLogReportAttachment']['call_log_report_id']),
            'fields' => array('CallLogReport.id'),
            'recursive' => -1
        )) : array();
        $path = !empty($report)
            ? $this->attachmentDirectory() . basename($attachment['CallLogReportAttachment']['stored_file'])
            : '';
        if ($path === '' || !is_file($path) || !is_readable($path)) {
            $this->response->statusCode(404);
            return $this->response->body('Attachment not found.');
        }
        $this->response->header('X-Content-Type-Options', 'nosniff');
        $this->response->file($path, array(
            'download' => true,
            'name' => $attachment['CallLogReportAttachment']['original_name']
        ));
        return $this->response;
    }
}
