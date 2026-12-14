<?php



App::uses('AppController', 'Controller');

App::uses('CakeEmail', 'Network/Email');

App::uses('DailyReportPdf', 'Lib');



class DailyReportsController extends AppController

{

    public $layout = null;

    // public $uses = array('DailyReport', 'DailyReportTask');

    public $uses = array('DailyReport', 'DailyReportTask', 'DailyReportAttachment');

    public $components = array('Paginator', 'RequestHandler');



    const DEFAULT_TO_EMAIL = 'dailyreports.audit@mycreativepanda.ph';



    public function beforeFilter()

    {

        parent::beforeFilter();

        $this->RequestHandler->ext = 'json';

    }



    private function currentUserId()

    {

        return (int)$this->Session->read('Auth.User.id');

    }



    private function hasDailyReportPermission($action)

    {

        $user = isset($this->viewVars['currentUser']) ? $this->viewVars['currentUser'] : array();

        return !empty($user) && hasAccess('daily report/' . $action, $user);

    }



    private function canManageAll()

    {

        return $this->hasDailyReportPermission('manage all');

    }



    private function deny($message, $status = 403)

    {

        $this->response->statusCode($status);

        $this->set(array(

            'response' => array('ok' => false, 'msg' => $message),

            '_serialize' => 'response'

        ));

    }



    // Own reports: any status. Other users' reports (manage all): Sent only.

    private function visibilityCondition()

    {

        if (!$this->canManageAll()) {

            return array('DailyReport.user_id' => $this->currentUserId());

        }

        return array('OR' => array(

            'DailyReport.user_id' => $this->currentUserId(),

            'DailyReport.status' => 'Sent'

        ));

    }



    private function recordConditions($id)

    {

        return array(

            'DailyReport.id' => (int)$id,

            'DailyReport.visible' => true,

            $this->visibilityCondition()

        );

    }





    // private function recordConditions($id)

    // {

    //     $conditions = array(

    //         'DailyReport.id' => (int)$id,

    //         'DailyReport.visible' => true

    //     );

    //     if (!$this->canManageAll()) {

    //         $conditions['DailyReport.user_id'] = $this->currentUserId();

    //     }

    //     return $conditions;

    // }



    private function validatedFilters()

    {

        $filters = $this->request->query;

        foreach ($filters as $value) {

            if (!is_scalar($value)) {

                return false;

            }

        }

        if (!empty($filters['status']) && !in_array($filters['status'], array('Draft', 'Reviewed', 'Sent'), true)) {

            return false;

        }
        if (!empty($filters['user_id'])
            && (!ctype_digit((string)$filters['user_id']) || (int)$filters['user_id'] < 1)) {

            return false;

        }

        foreach (array('startDate', 'endDate') as $field) {

            if (!empty($filters[$field])) {

                $date = DateTime::createFromFormat('!Y-m-d', $filters[$field]);

                if (!$date || $date->format('Y-m-d') !== $filters[$field]) {

                    return false;

                }

            }

        }

        if (!empty($filters['startDate']) && !empty($filters['endDate']) && $filters['startDate'] > $filters['endDate']) {

            return false;

        }

        return $filters;

    }

	private function reportFilters($filters)

	{

		$conditions = array(

			'DailyReport.visible' => true,

			$this->visibilityCondition()

		);

		if (!empty($filters['status'])) {

			$conditions['DailyReport.status'] = $filters['status'];

		}
		if ($this->canManageAll() && !empty($filters['user_id'])) {

			$conditions['DailyReport.user_id'] = (int)$filters['user_id'];

		}

		if (!empty($filters['startDate']) && !empty($filters['endDate'])) {

			$conditions['DailyReport.report_date BETWEEN ? AND ?'] = array($filters['startDate'], $filters['endDate']);

		} elseif (!empty($filters['startDate'])) {

			$conditions['DailyReport.report_date >='] = $filters['startDate'];

		} elseif (!empty($filters['endDate'])) {

			$conditions['DailyReport.report_date <='] = $filters['endDate'];

		}

		if (!empty($filters['search'])) {

			$search = '%' . trim($filters['search']) . '%';

			$conditions[] = array('OR' => array(

				'DailyReport.name LIKE' => $search,

				'DailyReport.subject LIKE' => $search,

				'DailyReport.content LIKE' => $search

			));

		}

		return $conditions;

	}



    private function normalizeReport($row)

    {

        $report = $row['DailyReport'];

        $tasks = isset($row['DailyReportTask']) ? $row['DailyReportTask'] : array();

        $totalMinutes = 0;

        foreach ($tasks as &$task) {

            $start = strtotime($task['start_time']);

            $end = strtotime($task['end_time']);

            $task['start_label'] = date('g:i A', $start);

            $task['end_label'] = date('g:i A', $end);

            $task['minutes'] = (int)round(($end - $start) / 60);

            $task['time_consumed'] = DailyReportPdf::durationLabel($task['minutes']);

            $totalMinutes += $task['minutes'];

        }

        unset($task);

        $report['report_date_label'] = date('F j, Y', strtotime($report['report_date']));

        $report['tasks'] = $tasks;

        $report['total_minutes'] = $totalMinutes;

        $report['total_hours'] = DailyReportPdf::durationLabel($totalMinutes);

        $report['can_edit'] = $report['status'] !== 'Sent';

        $report['can_delete'] = $report['status'] === 'Draft';

        $report['can_review'] = $report['status'] !== 'Sent';

        $report['has_signature'] = !empty($report['signature_file'])

            && is_file(APP . 'files' . DS . 'daily-report-signatures' . DS . basename($report['signature_file']));

        $report['signature_url'] = $report['has_signature']

            ? Router::url('/api/daily_reports/signature/' . (int)$report['id'], true)

            : null;

        $report['email_logo_url'] = Router::url('/assets/img/Logo.png', true);

        $report['attachments'] = array();

        if (!empty($row['DailyReportAttachment'])) {

            foreach ($row['DailyReportAttachment'] as $file) {

                $report['attachments'][] = array(

                    'id' => (int)$file['id'],

                    'name' => $file['original_name'],

                    'size' => (int)$file['size'],

                    'url' => Router::url('/api/daily_reports/download_attachment/' . (int)$file['id'], true)

                );

            }

        }        

        unset($report['signature_file']);

        return $report;

    }



    private function dailyReportEmailContent($name, $position)

    {

        return "--\nGood day, please see attached file. Thank you.\n--\n\nBest Regards,\n"

            . strtoupper(trim($name)) . "\n\n[Logo]\n\n"

            . trim($position)

            . "\nMY CREATIVE PANDA INC.\n"

            . "2nd Floor, Amari Building, Blk. 3, Brgy. San Nicolas, McArthur Highway, Tarlac City.\n"

            . "http://www.mycreativepanda.ph\n"

            . "janine@mycreativepanda.ph\n"

            . "Tel: +63 (045) 985-6909 | 0917-128-1476";

    }



    // private function dailyReportEmailHtml($name, $position)

    // {

    //     return '<div style="font-family:Arial,sans-serif;font-size:14px;color:#222">'

    //         . '<div>--<br>Good day, please see attached file. Thank you.<br>--</div>'

    //         . '<div style="margin-top:24px">Best Regards,</div>'

    //         . '<div style="margin-top:8px">' . h(strtoupper(trim($name))) . '</div>'

    //         . '<div style="margin-top:8px"><img src="cid:daily-report-logo" alt="MY CREATIVE PANDA INC." style="width:150px;height:auto"></div>'

    //         . '<div style="margin-top:32px">' . h(trim($position)) . '</div>'

    //         . '<div>MY CREATIVE PANDA INC.</div>'

    //         . '<div>2nd Floor, Amari Building, Blk. 3, Brgy. San Nicolas, McArthur Highway, Tarlac City.</div>'

    //         . '<div><a href="http://www.mycreativepanda.ph">http://www.mycreativepanda.ph</a></div>'

    //         . '<div><a href="mailto:janine@mycreativepanda.ph">janine@mycreativepanda.ph</a></div>'

    //         . '<div>Tel: +63 (045) 985-6909 | 0917-128-1476</div>'

    //         . '</div>';

    // }



    private function dailyReportEmailHtml($content, $logoSrc = 'cid:daily-report-logo')

    {

        $body = nl2br(h($content));

        $logo = '<img src="' . h($logoSrc) . '" alt="MY CREATIVE PANDA INC." style="width:150px;height:auto">';

        $body = str_replace('[Logo]', $logo, $body);

        return '<div style="font-family:Arial,sans-serif;font-size:14px;color:#222">' . $body . '</div>';

    }



    private function dailyReportPdfFilename($subject)

    {

        $filename = preg_replace('/[^A-Za-z0-9 _.-]/', '', (string)$subject);

        $filename = preg_replace('/-+/', '-', preg_replace('/\s+/', '-', trim($filename, " .-_")));

        if ($filename === '') {

            $filename = 'Daily-Report';

        }

        return $filename . '.pdf';

    }    



    public function defaults()

    {

        if (!$this->hasDailyReportPermission('add')) {

            return $this->deny('You do not have permission to create daily reports.');

        }

        $user = isset($this->viewVars['currentUser']['User']) ? $this->viewVars['currentUser']['User'] : array();

        $name = trim(

            (string)$this->Session->read('Auth.User.first_name') . ' ' .

            (string)$this->Session->read('Auth.User.last_name')

        );

        $fromEmail = $this->Global->Settings('email');

        // $position = !empty($previous['position']) ? $previous['position'] : (isset($user['position']) ? $user['position'] : '');

        $previous = $this->DailyReport->find('first', array(

            'conditions' => array(

                'DailyReport.user_id' => $this->currentUserId(),

                'DailyReport.visible' => true

            ),

            'fields' => array(

                'DailyReport.employee_number',

                'DailyReport.position',

                'DailyReport.from_email',

                'DailyReport.to_emails',

                'DailyReport.cc_emails',

                'DailyReport.subject'

            ),

            'order' => array('DailyReport.created' => 'DESC', 'DailyReport.id' => 'DESC'),

            'recursive' => -1

        ));

        $previous = !empty($previous['DailyReport']) ? $previous['DailyReport'] : array();

        $position = !empty($previous['position'])
            ? $previous['position']
            : (isset($user['position']) ? $user['position'] : '');        

        $previousSignature = $this->DailyReport->find('first', array(

            'conditions' => array(

                'DailyReport.user_id' => $this->currentUserId(),

                'DailyReport.visible' => true,

                'DailyReport.signature_file !=' => null

            ),

            'fields' => array('DailyReport.id', 'DailyReport.signature_file'),

            'order' => array('DailyReport.created' => 'DESC', 'DailyReport.id' => 'DESC'),

            'recursive' => -1

        ));

        $previousSignature = !empty($previousSignature['DailyReport']) ? $previousSignature['DailyReport'] : array();

        $previousSignaturePath = !empty($previousSignature['signature_file'])

            ? APP . 'files' . DS . 'daily-report-signatures' . DS . basename($previousSignature['signature_file'])

            : '';

        $hasPreviousSignature = $previousSignaturePath !== '' && is_file($previousSignaturePath);

        $this->set(array(

            'response' => array(

                'ok' => true,

                'data' => array(

                    'name' => $name,

                    // 'position' => !empty($previous['position']) ? $previous['position'] : (isset($user['position']) ? $user['position'] : ''),

                    'employee_number' => !empty($previous['employee_number']) ? $previous['employee_number'] : (isset($user['employee_number']) ? $user['employee_number'] : ''),

                    'position' => $position,

                    'to_emails' => !empty($previous['to_emails']) ? $previous['to_emails'] : self::DEFAULT_TO_EMAIL,

                    // 'content' => $this->dailyReportEmailContent($name, $position),   // new, see section 2

                    'from_email' => !empty($previous['from_email']) ? $previous['from_email'] : $fromEmail,

                    // 'to_emails' => isset($previous['to_emails']) ? $previous['to_emails'] : '',

                    'cc_emails' => isset($previous['cc_emails']) ? $previous['cc_emails'] : '',

                    'subject' => !empty($previous['subject']) ? $previous['subject'] : 'Daily Report',

                    'email_logo_url' => Router::url('/assets/img/Logo.png', true),

                    'has_signature' => $hasPreviousSignature,

                    'signature_source_id' => $hasPreviousSignature ? (int)$previousSignature['id'] : null,

                    'signature_url' => $hasPreviousSignature

                        ? Router::url('/api/daily_reports/signature/' . (int)$previousSignature['id'], true)

                        : null

                )

            ),

            '_serialize' => 'response'

        ));

    }



    public function index()

    {

        if (!$this->hasDailyReportPermission('index')) {

            return $this->deny('You do not have permission to view daily reports.');

        }

        $filters = $this->validatedFilters();

        if ($filters === false) {

            return $this->deny('Invalid daily report filter.', 400);

        }

        $page = isset($filters['page']) ? max(1, (int)$filters['page']) : 1;

        $this->paginate = array(

            'DailyReport' => array(

                'conditions' => $this->reportFilters($filters),

                'limit' => 25,

                'page' => $page,

                'order' => array('DailyReport.report_date' => 'DESC', 'DailyReport.id' => 'DESC')

            )

        );

        $rows = $this->paginate('DailyReport');

        $reports = array();

        foreach ($rows as $row) {

            $reports[] = $this->normalizeReport(array('DailyReport' => $row['DailyReport']));

        }

        $this->set(array(

            'response' => array(

                'ok' => true,

                'data' => $reports,

                'paginator' => $this->request->params['paging']['DailyReport'],

                'canManageAll' => $this->canManageAll()

            ),

            '_serialize' => 'response'

        ));

    }




    
    public function submissions()
    {
        if (!$this->hasDailyReportPermission('manage all')) {
            return $this->deny('You do not have permission to view employee submissions.');
        }
        $date = isset($this->request->query['date']) && is_scalar($this->request->query['date'])
            ? $this->request->query['date'] : '';
        $parsed = DateTime::createFromFormat('!Y-m-d', $date);
        if (!$parsed || $parsed->format('Y-m-d') !== $date) {
            return $this->deny('Choose a valid report date.', 400);
        }

        $rows = $this->DailyReport->find('all', array(
            'conditions' => array(
                'DailyReport.visible' => true,
                'DailyReport.report_date' => $date,
                'DailyReport.status !=' => 'Draft'
            ),
            'fields' => array(
                'DailyReport.id',
                'DailyReport.user_id',
                'DailyReport.name',
                'DailyReport.subject',
                'DailyReport.status',
                'DailyReport.created'
            ),
            'contain' => array(
                'User' => array('fields' => array('User.id', 'User.first_name', 'User.last_name'))
            ),
            'order' => array('DailyReport.created' => 'DESC', 'DailyReport.id' => 'DESC')
        ));
        $submissions = array();
        foreach ($rows as $row) {
            $report = $row['DailyReport'];
            $user = isset($row['User']) ? $row['User'] : array();
            $userId = !empty($report['user_id']) ? (int)$report['user_id'] : 0;
            $key = $userId ? 'user-' . $userId : 'report-' . (int)$report['id'];
            $employee = !empty($user)
                ? trim($user['first_name'] . ' ' . $user['last_name'])
                : $report['name'];
            if (!isset($submissions[$key])) {
                $submissions[$key] = array(
                    'user_id' => $userId,
                    'employee' => $employee,
                    'report_date' => $date,
                    'latest_report' => $report['created'],
                    'subject' => $report['subject'],
                    'status' => $report['status'],
                    'report_count' => 0
                );
            }
            $submissions[$key]['report_count']++;
        }

        $this->set(array(
            'response' => array('ok' => true, 'date' => $date, 'data' => array_values($submissions)),
            '_serialize' => 'response'
        ));
    }

    public function view($id = null)

    {

        if (!$this->hasDailyReportPermission('view')) {

            return $this->deny('You do not have permission to view daily reports.');

        }

        $row = $this->DailyReport->find('first', array(

            'conditions' => $this->recordConditions($id),

            // 'contain' => array('DailyReportTask')

            'contain' => array('DailyReportTask', 'DailyReportAttachment')

        ));

        if (empty($row)) {

            return $this->deny('Daily report not found.', 404);

        }

        $this->set(array(

            'response' => array('ok' => true, 'data' => $this->normalizeReport($row)),

            '_serialize' => 'response'

        ));

    }



    public function signature($id = null)

    {

        if (!$this->hasDailyReportPermission('view')) {

            $this->response->statusCode(403);

            $this->autoRender = false;

            return $this->response->body('You do not have permission to view daily reports.');

        }

        $report = $this->DailyReport->find('first', array(

            'conditions' => $this->recordConditions($id),

            'fields' => array('DailyReport.signature_file'),

            'recursive' => -1

        ));

        if (empty($report['DailyReport']['signature_file'])) {

            $this->response->statusCode(404);

            $this->autoRender = false;

            return $this->response->body('Signature not found.');

        }

        $path = APP . 'files' . DS . 'daily-report-signatures' . DS . basename($report['DailyReport']['signature_file']);

        $imageInfo = is_file($path) ? getimagesize($path) : false;

        if (!$imageInfo || !in_array($imageInfo['mime'], array('image/png', 'image/jpeg'), true)) {

            $this->response->statusCode(404);

            $this->autoRender = false;

            return $this->response->body('Signature not found.');

        }

        $contents = file_get_contents($path);

        if ($contents === false) {

            CakeLog::error('Unable to read daily report signature file: ' . basename($path));

            $this->response->statusCode(500);

            $this->autoRender = false;

            return $this->response->body('Signature could not be loaded.');

        }

        $this->autoRender = false;

        $this->response->type($imageInfo['mime']);

        $this->response->header('Cache-Control', 'private, no-store');

        $this->response->header('X-Content-Type-Options', 'nosniff');

        $this->response->body($contents);

        return $this->response;

    }



    private function validateReportData($data, $tasks)

    {

        // $required = array('name', 'report_date', 'position', 'employee_number', 'from_email', 'to_emails', 'subject');

        $required = array('name', 'report_date', 'position', 'employee_number', 'from_email', 'to_emails', 'subject', 'content');

        foreach ($required as $field) {

            if (!isset($data[$field]) || !is_scalar($data[$field]) || trim((string)$data[$field]) === '') {

                return array('ok' => false, 'msg' => 'Complete all required report and email fields.');

            }

        }

        $date = DateTime::createFromFormat('!Y-m-d', $data['report_date']);

        if (!$date || $date->format('Y-m-d') !== $data['report_date']) {

            return array('ok' => false, 'msg' => 'Enter a valid report date.');

        }

        if (!filter_var(trim($data['from_email']), FILTER_VALIDATE_EMAIL)) {

            return array('ok' => false, 'msg' => 'Enter a valid From email address.');

        }

        if (preg_match('/[\r\n]/', trim($data['name']) . trim($data['subject']))) {

            return array('ok' => false, 'msg' => 'Name and subject must not contain line breaks.');

        }

        if (strlen($data['to_emails']) > 4000 || (isset($data['cc_emails']) && strlen($data['cc_emails']) > 4000)) {

            return array('ok' => false, 'msg' => 'Email recipients or content exceed the allowed length.');

        }

        if (!$this->isValidEmailList($data['to_emails'], true) || !$this->isValidEmailList(isset($data['cc_emails']) ? $data['cc_emails'] : '', false)) {

            return array('ok' => false, 'msg' => 'Enter valid email addresses separated by commas.');

        }

        if (mb_strlen(trim($data['name'])) > 150 || mb_strlen(trim($data['position'])) > 150

            || mb_strlen(trim($data['employee_number'])) > 50 || mb_strlen(trim($data['subject'])) > 255) {

            return array('ok' => false, 'msg' => 'One or more report fields exceed the allowed length.');

        }

        if (strlen(trim($data['from_email'])) > 255) {

            return array('ok' => false, 'msg' => 'The From email address is too long.');

        }

        if (!is_array($tasks) || count($tasks) < 1 || count($tasks) > 100) {

            return array('ok' => false, 'msg' => 'Add at least one task (up to 100 tasks per report).');

        }

        if (mb_strlen(trim($data['content'])) > 10000) {

            return array('ok' => false, 'msg' => 'Email content must not exceed 10,000 characters.');

        }        

        $normalizedTasks = array();
        $taskNumber = 0;

        foreach ($tasks as $task) {
            $taskNumber++;

            if (!is_array($task) || empty($task['task']) || !is_scalar($task['task']) || mb_strlen(trim($task['task'])) > 2000) {

                return array('ok' => false, 'msg' => 'Task ' . $taskNumber . ': enter a description of 2,000 characters or fewer.');

            }

            $startValue = isset($task['start_time']) && is_scalar($task['start_time']) ? $task['start_time'] : '';

            $endValue = isset($task['end_time']) && is_scalar($task['end_time']) ? $task['end_time'] : '';

            $start = $this->parseTaskTime($startValue);

            $end = $this->parseTaskTime($endValue);

            if (!$start) {

                return array('ok' => false, 'msg' => 'Task ' . $taskNumber . ': start time is missing or invalid. Enter a time such as 9:00 AM.');

            }

            if (!$end) {

                return array('ok' => false, 'msg' => 'Task ' . $taskNumber . ': end time is missing or invalid. Enter a time such as 5:00 PM.');

            }

            if ($end <= $start) {

                return array(
                    'ok' => false,
                    'msg' => 'Task ' . $taskNumber . ' has a time mismatch: end time (' . $end->format('g:i A')
                        . ') must be later than start time (' . $start->format('g:i A') . '). Check the AM/PM values.'
                );

            }

            $normalizedTasks[] = array(

                'task' => trim($task['task']),

                'start_time' => $start->format('H:i'),

                'end_time' => $end->format('H:i')

            );

        }

        return array('ok' => true, 'tasks' => $normalizedTasks);

    }



    private function parseTaskTime($value)

    {

        $value = trim((string)$value);

        $formats = array('!H:i', '!g:i A', '!h:i A');

        foreach ($formats as $format) {

            $time = DateTime::createFromFormat($format, strtoupper($value));

            $errors = DateTime::getLastErrors();

            if ($time && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {

                $expectedFormat = $format === '!H:i' ? 'H:i' : substr($format, 1);

                $expected = $time->format($expectedFormat);

                if ($expected === strtoupper($value)) {

                    return $time;

                }

            }

        }

        return false;

    }



    private function isValidEmailList($value, $required)

    {

        if (!is_scalar($value)) {

            return false;

        }

        $value = trim((string)$value);

        if ($value === '') {

            return !$required;

        }

        $emails = preg_split('/[,;]+/', $value);

        foreach ($emails as $email) {

            if (!filter_var(trim($email), FILTER_VALIDATE_EMAIL)) {

                return false;

            }

        }

        return count($emails) > 0;

    }



    private function decodeSignature($value)

    {

        if (!is_string($value) || strlen($value) > 2800000

            || !preg_match('/^data:image\/(png|jpeg);base64,([A-Za-z0-9+\/=]+)$/', $value, $matches)) {

            return false;

        }

        $image = base64_decode($matches[2], true);

        if ($image === false || strlen($image) > 2097152) {

            return false;

        }

        $imageInfo = getimagesizefromstring($image);

        $expectedMime = $matches[1] === 'png' ? 'image/png' : 'image/jpeg';

        if (!$imageInfo || !isset($imageInfo['mime']) || $imageInfo['mime'] !== $expectedMime

            || $imageInfo[0] < 1 || $imageInfo[1] < 1 || $imageInfo[0] > 5000 || $imageInfo[1] > 5000) {

            return false;

        }

        return array(

            'contents' => $image,

            'extension' => $matches[1] === 'png' ? 'png' : 'jpg'

        );

    }



    private function removeSignatureFile($filename)

    {

        if (!empty($filename)) {

            $path = APP . 'files' . DS . 'daily-report-signatures' . DS . basename($filename);

            if (is_file($path) && !unlink($path)) {

                CakeLog::warning('Unable to remove replaced daily report signature file: ' . basename($filename));

            }

        }

    }



    private function saveReport($id = null)

    {

        $action = $id === null ? 'add' : 'edit';

        if (!$this->hasDailyReportPermission($action)) {

            return $this->deny('You do not have permission to ' . $action . ' daily reports.');

        }

        $data = isset($this->request->data['DailyReport']) && is_array($this->request->data['DailyReport'])

            ? $this->request->data['DailyReport'] : array();

        $tasks = isset($this->request->data['DailyReportTask']) ? $this->request->data['DailyReportTask'] : array();

        $existing = array();

        if ($id !== null) {

            $existing = $this->DailyReport->find('first', array(

                'conditions' => $this->recordConditions($id),

                'contain' => false

            ));

            if (empty($existing)) {

                return $this->deny('Daily report not found.', 404);

            }

            if (!in_array($existing['DailyReport']['status'], array('Draft', 'Reviewed'), true)) {

                return $this->deny('Sent daily reports cannot be edited.', 400);

            }

            $data['id'] = (int)$id;

        } else {

            unset($data['id']);

        }

        $validation = $this->validateReportData($data, $tasks);

        if (!$validation['ok']) {

            return $this->deny($validation['msg'], 400);

        }

        $signature = null;

        if (isset($data['signature_data']) && $data['signature_data'] !== '') {

            $signature = $this->decodeSignature($data['signature_data']);

            if ($signature === false) {

                return $this->deny('Upload a valid PNG or JPEG signature image up to 2 MB.', 400);

            }

        } elseif ($id === null && isset($data['signature_source_id']) && $data['signature_source_id'] !== '') {

            if (!is_scalar($data['signature_source_id']) || !ctype_digit((string)$data['signature_source_id'])) {

                return $this->deny('The saved signature could not be verified. Please upload a signature image again.', 400);

            }

            $source = $this->DailyReport->find('first', array(

                'conditions' => array(

                    'DailyReport.id' => (int)$data['signature_source_id'],

                    'DailyReport.user_id' => $this->currentUserId(),

                    'DailyReport.visible' => true,

                    'DailyReport.signature_file !=' => null

                ),

                'fields' => array('DailyReport.signature_file'),

                'recursive' => -1

            ));

            if (empty($source['DailyReport']['signature_file'])) {

                return $this->deny('The saved signature could not be verified. Please upload a signature image again.', 400);

            }

            $sourcePath = APP . 'files' . DS . 'daily-report-signatures' . DS . basename($source['DailyReport']['signature_file']);

            $sourceInfo = is_file($sourcePath) ? getimagesize($sourcePath) : false;

            $sourceContents = $sourceInfo ? file_get_contents($sourcePath) : false;

            if (!$sourceInfo || !in_array($sourceInfo['mime'], array('image/png', 'image/jpeg'), true)

                || $sourceContents === false || strlen($sourceContents) > 2097152) {

                return $this->deny('The saved signature could not be read. Please upload a signature image again.', 400);

            }

            $signature = array(

                'contents' => $sourceContents,

                'extension' => $sourceInfo['mime'] === 'image/png' ? 'png' : 'jpg'

            );

        }



        $newSignatureFile = null;

        if ($signature !== null) {

            $signatureDirectory = APP . 'files' . DS . 'daily-report-signatures' . DS;

            if (!is_dir($signatureDirectory) && !mkdir($signatureDirectory, 0750, true) && !is_dir($signatureDirectory)) {

                return $this->deny('The signature upload folder could not be created.', 500);

            }

            try {

                $strong = false;

                $randomBytes = openssl_random_pseudo_bytes(16, $strong);

            } catch (Exception $exception) {

                CakeLog::error('Unable to generate a daily report signature filename: ' . $exception->getMessage());

                return $this->deny('The signature could not be stored. Please try again.', 500);

            }

            if ($randomBytes === false || !$strong) {

                CakeLog::error('A cryptographically strong daily report signature filename could not be generated.');

                return $this->deny('The signature could not be stored. Please try again.', 500);

            }

            $randomName = bin2hex($randomBytes);

            $newSignatureFile = $randomName . '.' . $signature['extension'];

            $signaturePath = $signatureDirectory . $newSignatureFile;

            $written = file_put_contents($signaturePath, $signature['contents'], LOCK_EX);

            if ($written !== strlen($signature['contents'])) {

                if (is_file($signaturePath) && !unlink($signaturePath)) {

                    CakeLog::warning('Unable to clean up incomplete daily report signature upload: ' . $newSignatureFile);

                }

                return $this->deny('The signature image could not be stored.', 500);

            }

        }



        $reportData = array(

            'name' => trim($data['name']),

            'report_date' => $data['report_date'],

            'position' => trim($data['position']),

            'employee_number' => trim($data['employee_number']),

            'from_email' => trim($data['from_email']),

            'to_emails' => trim($data['to_emails']),

            'cc_emails' => isset($data['cc_emails']) ? trim($data['cc_emails']) : '',

            'subject' => trim($data['subject']),

            // 'content' => $this->dailyReportEmailContent($data['name'], $data['position']),

            'content' => trim($data['content']),

            'status' => 'Draft',

            'reviewed_at' => null

        );

        if ($newSignatureFile !== null) {

            $reportData['signature_file'] = $newSignatureFile;

        } elseif ($id === null) {

            $reportData['signature_file'] = null;

        }

        $fields = array_keys($reportData);

        if ($id === null) {

            $reportData['user_id'] = $this->currentUserId();

            $reportData['visible'] = true;

            $fields[] = 'user_id';

            $fields[] = 'visible';

            $this->DailyReport->create();

        } else {

            $reportData['id'] = (int)$id;

            $fields[] = 'id';

        }



        $dataSource = $this->DailyReport->getDataSource();

        $dataSource->begin();

        if (!$this->DailyReport->save($reportData, true, $fields)) {

            $dataSource->rollback();

            $this->removeSignatureFile($newSignatureFile);

            return $this->deny('Daily report could not be saved.', 400);

        }

        $reportId = $this->DailyReport->id;

        $oldSignatureFile = !empty($existing['DailyReport']['signature_file']) ? $existing['DailyReport']['signature_file'] : null;

        if ($id !== null) {

            if (!$this->DailyReportTask->deleteAll(array('DailyReportTask.daily_report_id' => $reportId), false)) {

                $dataSource->rollback();

                $this->removeSignatureFile($newSignatureFile);

                return $this->deny('Existing task details could not be replaced.', 400);

            }

        }

        foreach ($validation['tasks'] as $order => $task) {

            $this->DailyReportTask->create();

            $saved = $this->DailyReportTask->save(array(

                'daily_report_id' => $reportId,

                'sort_order' => $order,

                'task' => trim($task['task']),

                'start_time' => $task['start_time'] . ':00',

                'end_time' => $task['end_time'] . ':00'

            ), true, array('daily_report_id', 'sort_order', 'task', 'start_time', 'end_time'));

            if (!$saved) {

                $dataSource->rollback();

                $this->removeSignatureFile($newSignatureFile);

                return $this->deny('Daily report task details could not be saved.', 400);

            }

        }

        if (!$dataSource->commit()) {

            $dataSource->rollback();

            $this->removeSignatureFile($newSignatureFile);

            return $this->deny('The daily report could not be committed to the database.', 500);

        }

        if ($newSignatureFile !== null && $oldSignatureFile !== $newSignatureFile) {

            $this->removeSignatureFile($oldSignatureFile);

        }

        $savedSignatureFile = $newSignatureFile !== null ? $newSignatureFile : $oldSignatureFile;

        $hasSavedSignature = !empty($savedSignatureFile)

            && is_file(APP . 'files' . DS . 'daily-report-signatures' . DS . basename($savedSignatureFile));

        $this->set(array(

            'response' => array(

                'ok' => true,

                'msg' => 'Daily report saved as a draft.',

                'id' => $reportId,

                'has_signature' => $hasSavedSignature

            ),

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

        if (!$this->hasDailyReportPermission('delete')) {

            return $this->deny('You do not have permission to delete daily reports.');

        }

        $row = $this->DailyReport->find('first', array('conditions' => $this->recordConditions($id)));

        if (empty($row)) {

            return $this->deny('Daily report not found.', 404);

        }

        if ($row['DailyReport']['status'] !== 'Draft') {

            return $this->deny('Only draft daily reports can be deleted.', 400);

        }

        if (!$this->DailyReport->save(array('id' => (int)$id, 'visible' => false), true, array('id', 'visible'))) {

            return $this->deny('Daily report could not be deleted.', 400);

        }

        $this->set(array(

            'response' => array('ok' => true, 'msg' => 'Daily report deleted.'),

            '_serialize' => 'response'

        ));

    }



    public function review($id = null)

    {

        if (!$this->hasDailyReportPermission('send')) {

            return $this->deny('You do not have permission to send daily reports.');

        }

        $row = $this->DailyReport->find('first', array(

            'conditions' => $this->recordConditions($id),

            'contain' => array('DailyReportTask')

        ));

        if (empty($row)) {

            return $this->deny('Daily report not found.', 404);

        }

        $report = $row['DailyReport'];

        if (!in_array($report['status'], array('Draft', 'Reviewed'), true)) {

            return $this->deny('This daily report has already been sent.', 400);

        }

        if (empty($row['DailyReportTask'])) {

            return $this->deny('The report has no task details to send.', 400);

        }



        if ($report['status'] === 'Draft') {

            $reviewed = $this->DailyReport->save(array(

                'id' => $report['id'],

                'status' => 'Reviewed',

                'reviewed_at' => date('Y-m-d H:i:s')

            ), true, array('id', 'status', 'reviewed_at'));

            if (!$reviewed) {

                return $this->deny('The report could not be marked as reviewed.', 400);

            }

            $report['status'] = 'Reviewed';

        }



        $to = array_map('trim', preg_split('/[,;]+/', $report['to_emails']));

        $cc = trim($report['cc_emails']) === '' ? array() : array_map('trim', preg_split('/[,;]+/', $report['cc_emails']));



        // $logoPath = WWW_ROOT . 'assets' . DS . 'img' . DS . 'Logo.png';

        // if (!is_file($logoPath) || !is_readable($logoPath)) {

        //     CakeLog::error('Daily report email logo is missing or unreadable: ' . $logoPath);

        //     return $this->deny('The report email could not be sent because its logo image is unavailable.', 500);

        // }

        // $html = $this->dailyReportEmailHtml($report['name'], $report['position']);

        // try {

        //     $email = new CakeEmail();

        //     $email->config('default');

        //     $email->emailFormat('html');

        //     $email->to($to);

        //     if (!empty($cc)) {

        //         $email->cc($cc);

        //     }

        //     $email->from(array($report['from_email'] => $report['name']));

        //     $email->subject($report['subject']);

        //     $email->attachments(array(

        //         'Logo.png' => array(

        //             'file' => $logoPath,

        //             'mimetype' => 'image/png',

        //             'contentId' => 'daily-report-logo'

        //         ),

        //         $this->dailyReportPdfFilename($report['subject']) => array(

        //             'data' => DailyReportPdf::render($report, $row['DailyReportTask']),

        //             'mimetype' => 'application/pdf'

        //         )

        //     ));

        //     if ($email->send($html) === false) {

        //         throw new RuntimeException('The email transport did not confirm delivery.');

        //     }

        // }  catch (Exception $exception) {

        //     CakeLog::error('Daily report email failed for report ' . (int)$id . ': ' . $exception->getMessage());

        //     return $this->deny('The report was reviewed but the email could not be sent. Correct the email settings or address, then retry.', 502);

        // }



        $includeLogo = strpos((string)$report['content'], '[Logo]') !== false;

        $logoPath = WWW_ROOT . 'assets' . DS . 'img' . DS . 'Logo.png';

        if ($includeLogo && (!is_file($logoPath) || !is_readable($logoPath))) {

            CakeLog::error('Daily report email logo is missing or unreadable: ' . $logoPath);

            return $this->deny('The report email could not be sent because its logo image is unavailable.', 500);

        }

        $extraFiles = $this->storedAttachments($report['id']);

        if ($extraFiles === false) {

            return $this->deny('An attached file is missing on the server. Remove it and upload it again.', 500);

        }

        $html = $this->dailyReportEmailHtml($report['content']);

        try {

            $email = new CakeEmail();

            $email->config('default');

            $email->emailFormat('html');

            $email->to($to);

            if (!empty($cc)) {

                $email->cc($cc);

            }

            $email->from(array($report['from_email'] => $report['name']));

            $email->subject($report['subject']);



            $attachments = array();

            if ($includeLogo) {

                $attachments['Logo.png'] = array(

                    'file' => $logoPath,

                    'mimetype' => 'image/png',

                    'contentId' => 'daily-report-logo'

                );

            }

            $attachments[$this->dailyReportPdfFilename($report['subject'])] = array(

                'data' => DailyReportPdf::render($report, $row['DailyReportTask']),

                'mimetype' => 'application/pdf'

            );

            foreach ($extraFiles as $name => $definition) {

                if (isset($attachments[$name])) {

                    $name = 'attachment_' . $name;

                }

                $attachments[$name] = $definition;

            }

            $email->attachments($attachments);

            if ($email->send($html) === false) {

                throw new RuntimeException('The email transport did not confirm delivery.');

            }

        } catch (Exception $exception) {

            CakeLog::error('Daily report email failed for report ' . (int)$id . ': ' . $exception->getMessage());

            return $this->deny('The report was reviewed but the email could not be sent. Correct the email settings or address, then retry.', 502);

        }        



        if (!$this->DailyReport->save(array(

            'id' => $report['id'],

            'status' => 'Sent',

            'sent_at' => date('Y-m-d H:i:s')

        ), true, array('id', 'status', 'sent_at'))) {

            CakeLog::error('Daily report ' . (int)$id . ' was emailed but its sent status could not be saved.');

            return $this->deny('The email was sent, but the report status could not be updated. Contact an administrator.', 500);

        }

        $this->set(array(

            'response' => array('ok' => true, 'msg' => 'Report reviewed and sent.', 'status' => 'Sent'),

            '_serialize' => 'response'

        ));

    }



    private function attachmentDirectory()

    {

        return APP . 'files' . DS . 'daily-report-attachments' . DS;

    }



    private function uploadedFiles()

    {

        if (empty($_FILES['files']) || !is_array($_FILES['files']['name'])) {

            return array();

        }

        $raw = $_FILES['files'];

        $files = array();

        foreach ($raw['name'] as $i => $name) {

            $files[] = array(

                'name' => $name,

                'tmp_name' => $raw['tmp_name'][$i],

                'error' => $raw['error'][$i],

                'size' => $raw['size'][$i]

            );

        }

        return $files;

    }



    private function storedAttachments($reportId)

    {

        $rows = $this->DailyReportAttachment->find('all', array(

            'conditions' => array('DailyReportAttachment.daily_report_id' => (int)$reportId),

            'order' => array('DailyReportAttachment.id' => 'ASC')

        ));

        $files = array();

        foreach ($rows as $row) {

            $a = $row['DailyReportAttachment'];

            $path = $this->attachmentDirectory() . basename($a['stored_file']);

            if (!is_file($path) || !is_readable($path)) {

                return false;

            }

            $name = $a['original_name'];

            for ($i = 1; isset($files[$name]); $i++) {

                $name = $i . '_' . $a['original_name'];

            }

            $files[$name] = array('file' => $path, 'mimetype' => $a['mime']);

        }

        return $files;

    }



    public function attachments($id = null)

    {

        if (!$this->request->is('post')) {

            return $this->deny('Invalid request.', 405);

        }

        if (!$this->hasDailyReportPermission('edit')) {

            return $this->deny('You do not have permission to edit daily reports.');

        }

        $report = $this->DailyReport->find('first', array(

            'conditions' => $this->recordConditions($id),

            'fields' => array('DailyReport.id', 'DailyReport.status'),

            'recursive' => -1

        ));

        if (empty($report)) {

            return $this->deny('Daily report not found.', 404);

        }

        if ($report['DailyReport']['status'] === 'Sent') {

            return $this->deny('Sent daily reports cannot be changed.', 400);

        }

        $uploads = $this->uploadedFiles();

        if (empty($uploads)) {

            return $this->deny('Choose at least one file to attach.', 400);

        }

        $existing = $this->DailyReportAttachment->find('count', array(

            'conditions' => array('DailyReportAttachment.daily_report_id' => (int)$id)

        ));

        if ($existing + count($uploads) > 10) {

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

            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

            if ($name === '' || !in_array($ext, $allowed, true)) {

                return $this->deny('Allowed attachments: PDF, Word, Excel, PowerPoint, CSV, TXT, PNG, JPG.', 400);

            }

            $mime = $finfo->file($upload['tmp_name']);

            $prepared[] = array(

                'tmp' => $upload['tmp_name'],

                'name' => mb_substr($name, 0, 255),

                'ext' => $ext,

                'size' => (int)$upload['size'],

                'mime' => $mime ? $mime : 'application/octet-stream'

            );

        }



        $dir = $this->attachmentDirectory();

        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {

            return $this->deny('The attachment folder could not be created.', 500);

        }

        $stored = array();

        foreach ($prepared as $file) {

            $randomBytes = openssl_random_pseudo_bytes(16);

            $storedName = bin2hex($randomBytes) . '.' . $file['ext'];

            $ok = move_uploaded_file($file['tmp'], $dir . $storedName);

            if ($ok) {

                $this->DailyReportAttachment->create();

                $ok = $this->DailyReportAttachment->save(array(

                    'daily_report_id' => (int)$id,

                    'original_name' => $file['name'],

                    'stored_file' => $storedName,

                    'mime' => $file['mime'],

                    'size' => $file['size'],

                    'created' => date('Y-m-d H:i:s')

                ), true, array('daily_report_id', 'original_name', 'stored_file', 'mime', 'size', 'created'));

            }

            if (!$ok) {

                if (is_file($dir . $storedName)) {

                    unlink($dir . $storedName);

                }

                foreach ($stored as $done) {

                    unlink($dir . $done['file']);

                    $this->DailyReportAttachment->delete($done['id']);

                }

                return $this->deny('The attachments could not be saved.', 500);

            }

            $stored[] = array('id' => $this->DailyReportAttachment->id, 'file' => $storedName);

        }

        $this->set(array(

            'response' => array('ok' => true, 'msg' => 'Attachments saved.'),

            '_serialize' => 'response'

        ));

    }



    public function remove_attachment($attachmentId = null)

    {

        if (!$this->hasDailyReportPermission('edit')) {

            return $this->deny('You do not have permission to edit daily reports.');

        }

        $att = $this->DailyReportAttachment->find('first', array(

            'conditions' => array('DailyReportAttachment.id' => (int)$attachmentId)

        ));

        if (empty($att)) {

            return $this->deny('Attachment not found.', 404);

        }

        $report = $this->DailyReport->find('first', array(

            'conditions' => $this->recordConditions($att['DailyReportAttachment']['daily_report_id']),

            'fields' => array('DailyReport.id', 'DailyReport.status'),

            'recursive' => -1

        ));

        if (empty($report)) {

            return $this->deny('Attachment not found.', 404);

        }

        if ($report['DailyReport']['status'] === 'Sent') {

            return $this->deny('Sent daily reports cannot be changed.', 400);

        }

        if (!$this->DailyReportAttachment->delete($att['DailyReportAttachment']['id'])) {

            return $this->deny('The attachment could not be removed.', 400);

        }

        $path = $this->attachmentDirectory() . basename($att['DailyReportAttachment']['stored_file']);

        if (is_file($path)) {

            unlink($path);

        }

        $this->set(array(

            'response' => array('ok' => true, 'msg' => 'Attachment removed.'),

            '_serialize' => 'response'

        ));

    }



    public function download_attachment($attachmentId = null)

    {

        $this->autoRender = false;

        if (!$this->hasDailyReportPermission('view')) {

            $this->response->statusCode(403);

            return $this->response->body('You do not have permission to view daily reports.');

        }

        $att = $this->DailyReportAttachment->find('first', array(

            'conditions' => array('DailyReportAttachment.id' => (int)$attachmentId)

        ));

        $report = !empty($att) ? $this->DailyReport->find('first', array(

            'conditions' => $this->recordConditions($att['DailyReportAttachment']['daily_report_id']),

            'fields' => array('DailyReport.id'),

            'recursive' => -1

        )) : array();

        $path = !empty($report) ? $this->attachmentDirectory() . basename($att['DailyReportAttachment']['stored_file']) : '';

        if ($path === '' || !is_file($path)) {

            $this->response->statusCode(404);

            return $this->response->body('Attachment not found.');

        }

        $this->response->header('X-Content-Type-Options', 'nosniff');

        $this->response->file($path, array('download' => true, 'name' => $att['DailyReportAttachment']['original_name']));

        return $this->response;

    }



}
