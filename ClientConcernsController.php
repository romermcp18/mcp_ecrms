<?php



App::uses('AppController', 'Controller');

App::uses('CakeEmail', 'Network/Email');



class ClientConcernsController extends AppController

{

    public $layout = null;

    public $uses = array('ClientConcern');

    public $components = array('Paginator', 'RequestHandler');



    private $notificationFields = array(

        'receive' => 'received_email_sent_at',

        'reject' => 'rejected_email_sent_at',

        'clear' => 'cleared_email_sent_at'

    );



    public function beforeFilter()

    {

        parent::beforeFilter();

        $this->RequestHandler->ext = 'json';

    }



    private function hasConcernPermission($action)

    {

        $user = isset($this->viewVars['currentUser']) ? $this->viewVars['currentUser'] : array();

        return !empty($user) && hasAccess('client concerns/' . $action, $user);

    }



    private function deny($message, $status = 403)

    {

        $this->response->statusCode($status);

        $this->set(array(

            'response' => array('ok' => false, 'msg' => $message),

            '_serialize' => 'response'

        ));

    }



    private function formatConcernTimestamp($value)

    {

        $timestamp = $value ? strtotime($value) : false;

        return $timestamp === false ? null : date('M j, Y g:i A', $timestamp);

    }



    public function index()

    {

        if (!$this->hasConcernPermission('index')) {

            return $this->deny('You do not have permission to manage client concerns.');

        }

        $query = $this->request->query;

        foreach ($query as $value) {

            if (!is_scalar($value)) {

                return $this->deny('Invalid concern filter.', 400);

            }

        }

        if (!empty($query['status']) && !in_array($query['status'], array('Pending', 'Received', 'Rejected', 'Cleared', 'Confirmed'), true)) {

            return $this->deny('Invalid concern status filter.', 400);

        }

        foreach (array('startDate', 'endDate') as $field) {

            if (!empty($query[$field])) {

                $date = is_string($query[$field]) ? DateTime::createFromFormat('!Y-m-d', $query[$field]) : false;

                if (!$date || $date->format('Y-m-d') !== $query[$field]) {

                    return $this->deny('Invalid concern date filter.', 400);

                }

            }

        }

        if (!empty($query['startDate']) && !empty($query['endDate']) && $query['startDate'] > $query['endDate']) {

            return $this->deny('The start date must not be after the end date.', 400);

        }

        if (isset($query['submitter']) && mb_strlen(trim((string)$query['submitter'])) > 150) {

            return $this->deny('Invalid concern submitter filter.', 400);

        }

        $conditions = array();

        if (!empty($query['status'])) {

            $conditions['ClientConcern.status'] = $query['status'];

        }

        if (!empty($query['search'])) {

            $search = '%' . trim($query['search']) . '%';

            // (a) search now includes the ticket code

            $conditions['OR'] = array(

                'ClientConcern.name LIKE' => $search,

                'ClientConcern.organization LIKE' => $search,

                'ClientConcern.email LIKE' => $search,

                'ClientConcern.ticket_code LIKE' => $search,

                'ClientConcern.concern_title LIKE' => $search,

                'ClientConcern.concern_details LIKE' => $search

            );

        }

        if (!empty($query['submitter'])) {

            $conditions['ClientConcern.name'] = trim($query['submitter']);

        }

        if (!empty($query['startDate']) && !empty($query['endDate'])) {

            $conditions['ClientConcern.received_at BETWEEN ? AND ?'] = array(

                $query['startDate'] . ' 00:00:00',

                $query['endDate'] . ' 23:59:59'

            );

        } elseif (!empty($query['startDate'])) {

            $conditions['ClientConcern.received_at >='] = $query['startDate'] . ' 00:00:00';

        } elseif (!empty($query['endDate'])) {

            $conditions['ClientConcern.received_at <='] = $query['endDate'] . ' 23:59:59';

        }

        $this->paginate = array(

            'ClientConcern' => array(

                'conditions' => $conditions,

                'limit' => 25,

                'page' => isset($query['page']) ? max(1, (int)$query['page']) : 1,

                'order' => array('ClientConcern.received_at' => 'DESC', 'ClientConcern.id' => 'DESC')

            )

        );

        $submitterRows = $this->ClientConcern->find('all', array(

            'fields' => array('ClientConcern.name'),

            'conditions' => array('ClientConcern.name !=' => ''),

            'group' => array('ClientConcern.name'),

            'order' => array('ClientConcern.name' => 'ASC'),

            'recursive' => -1

        ));

        $submitters = array();

        foreach ($submitterRows as $submitterRow) {

            $submitters[] = $submitterRow['ClientConcern']['name'];

        }

        $rows = $this->paginate('ClientConcern');

        $concernIds = array();

        $userIds = array();

        foreach ($rows as $row) {

            $concernIds[] = (int)$row['ClientConcern']['id'];

            foreach (array('acknowledged_by_user_id', 'rejected_by_user_id', 'accomplished_by_user_id') as $field) {

                if (!empty($row['ClientConcern'][$field])) {

                    $userIds[] = (int)$row['ClientConcern'][$field];

                }

            }

        }



        $attachmentsByConcern = array();

        if (!empty($concernIds)) {

            $this->loadModel('ClientConcernAttachment');

            $attachmentRows = $this->ClientConcernAttachment->find('all', array(

                'conditions' => array(

                    'ClientConcernAttachment.client_concern_id' => array_values(array_unique($concernIds)),

                    'ClientConcernAttachment.client_concern_message_id' => null

                ),

                'order' => array('ClientConcernAttachment.id' => 'ASC'),

                'recursive' => -1

            ));

            foreach ($attachmentRows as $attachmentRow) {

                $attachment = $attachmentRow['ClientConcernAttachment'];

                $concernId = (int)$attachment['client_concern_id'];

                $attachmentsByConcern[$concernId][] = array(

                    'id' => (int)$attachment['id'],

                    'original_name' => $attachment['original_name'],

                    'file_size' => (int)$attachment['file_size'],

                    'download_url' => Router::url('/api/client_concerns/attachment/' . (int)$attachment['id'], true)

                );

            }

        }



        $userNamesById = array();

        $userIds = array_values(array_unique($userIds));

        if (!empty($userIds)) {

            $this->loadModel('User');

            $users = $this->User->find('all', array(

                'conditions' => array('User.id' => $userIds),

                'fields' => array('User.id', 'User.first_name', 'User.last_name'),

                'recursive' => -1

            ));

            foreach ($users as $user) {

                $userData = $user['User'];

                $userNamesById[(int)$userData['id']] = trim($userData['first_name'] . ' ' . $userData['last_name']);

            }

        }



        $data = array();

        foreach ($rows as $row) {

            $concern = $row['ClientConcern'];

            // (c) cast so the "new" badge only shows when there is an unread message

            $concern['staff_unread'] = (int)$concern['staff_unread'];

            $acknowledgedById = !empty($concern['acknowledged_by_user_id'])

                ? (int)$concern['acknowledged_by_user_id'] : null;

            $accomplishedById = !empty($concern['accomplished_by_user_id'])

                ? (int)$concern['accomplished_by_user_id'] : null;

            $rejectedById = !empty($concern['rejected_by_user_id'])

                ? (int)$concern['rejected_by_user_id'] : null;

            $concern['acknowledged_by'] = $acknowledgedById !== null && isset($userNamesById[$acknowledgedById])

                ? $userNamesById[$acknowledgedById] : null;

            $concern['rejected_by'] = $rejectedById !== null && isset($userNamesById[$rejectedById])

                ? $userNamesById[$rejectedById] : null;

            $concern['accomplished_by'] = $accomplishedById !== null && isset($userNamesById[$accomplishedById])

                ? $userNamesById[$accomplishedById] : null;

            $concern['acknowledged_at_display'] = $this->formatConcernTimestamp(
                isset($concern['acknowledged_at']) ? $concern['acknowledged_at'] : null
            );

            $concern['accomplished_at_display'] = $this->formatConcernTimestamp(
                isset($concern['accomplished_at']) ? $concern['accomplished_at'] : null
            );
            $concern['received_at_display'] = $this->formatConcernTimestamp(
                isset($concern['received_at']) ? $concern['received_at'] : null
            );
            $concern['rejected_at_display'] = $this->formatConcernTimestamp(
                isset($concern['rejected_at']) ? $concern['rejected_at'] : null
            );
            $concern['confirmed_at_display'] = $this->formatConcernTimestamp(
                isset($concern['confirmed_at']) ? $concern['confirmed_at'] : null
            );
            $concern['rejected_email_sent_at_display'] = $this->formatConcernTimestamp(
                isset($concern['rejected_email_sent_at']) ? $concern['rejected_email_sent_at'] : null
            );
            $concern['cleared_email_sent_at_display'] = $this->formatConcernTimestamp(
                isset($concern['cleared_email_sent_at']) ? $concern['cleared_email_sent_at'] : null
            );

            $concern['attachments'] = isset($attachmentsByConcern[(int)$concern['id']])
                ? $attachmentsByConcern[(int)$concern['id']] : array();

            $data[] = $concern;

        }

        $this->set(array(
            'response' => array(
                'ok' => true,
                'data' => $data,
                'submitters' => $submitters,
                'pendingCount' => $this->ClientConcern->navbarCount(),
                'paginator' => $this->request->params['paging']['ClientConcern']
            ),
            '_serialize' => 'response'
        ));

    }

    

    public function attachment($id = null)

    {

        if (!$this->hasConcernPermission('index')) {

            $this->response->statusCode(403);

            $this->autoRender = false;

            return $this->response->body('You do not have permission to view client concerns.');

        }

        $this->loadModel('ClientConcernAttachment');

        $row = $this->ClientConcernAttachment->find('first', array(

            'conditions' => array('ClientConcernAttachment.id' => (int)$id),

            'recursive' => -1

        ));

        if (empty($row['ClientConcernAttachment'])) {

            $this->response->statusCode(404);

            $this->autoRender = false;

            return $this->response->body('Attachment not found.');

        }

        $attachment = $row['ClientConcernAttachment'];

        $path = APP . 'files' . DS . 'client-concern-attachments' . DS

            . (int)$attachment['client_concern_id'] . DS . basename($attachment['stored_name']);

        if (!is_file($path) || !is_readable($path)) {

            $this->response->statusCode(404);

            $this->autoRender = false;

            return $this->response->body('Attachment not found.');

        }

        $contents = file_get_contents($path);

        if ($contents === false) {

            CakeLog::error('Unable to read client concern attachment ' . (int)$id . '.');

            $this->response->statusCode(500);

            $this->autoRender = false;

            return $this->response->body('Attachment could not be loaded.');

        }

        $filename = str_replace(array('"', "\r", "\n"), '', basename($attachment['original_name']));

        $mime = preg_match('/^[a-z0-9.+-]+\/[a-z0-9.+-]+$/i', $attachment['mime_type'])

            ? $attachment['mime_type'] : 'application/octet-stream';

        $this->autoRender = false;

        $this->response->type($mime);

        $this->response->header('Content-Disposition', 'attachment; filename="' . $filename . '"');

        $this->response->header('X-Content-Type-Options', 'nosniff');

        $this->response->header('Cache-Control', 'private, no-store');

        $this->response->body($contents);

        return $this->response;

    }



    public function decide($id = null)

    {

        if (!$this->hasConcernPermission('decide')) {

            return $this->deny('You do not have permission to update client concerns.');

        }

        if (!$this->request->is('post')) {

            return $this->deny('Use POST to update a concern.', 405);

        }

        $action = isset($this->request->data['action']) && is_scalar($this->request->data['action'])

            ? $this->request->data['action'] : '';

        if (!isset($this->notificationFields[$action])) {

            return $this->deny('Choose a valid concern decision.', 400);

        }

        $concern = $this->ClientConcern->find('first', array(

            'conditions' => array('ClientConcern.id' => (int)$id),

            'recursive' => -1

        ));

        if (empty($concern)) {

            return $this->deny('Client concern not found.', 404);

        }



        $status = $concern['ClientConcern']['status'];

        $targetStatus = array('receive' => 'Received', 'reject' => 'Rejected', 'clear' => 'Cleared')[$action];

        $priority = isset($this->request->data['priority']) && is_scalar($this->request->data['priority'])
            ? $this->request->data['priority'] : '';
        if ($action === 'receive' && $status === 'Pending'
            && !in_array($priority, array('High', 'Medium', 'Low'), true)) {
            return $this->deny('Choose a valid priority before receiving this concern.', 400);
        }

        if ($action === 'clear' && empty($concern['ClientConcern']['received_email_sent_at'])) {

            return $this->deny('Send the client’s received confirmation before clearing this concern.', 409);

        }

        $allowed = ($action === 'receive' && $status === 'Pending')

            || ($action === 'reject' && $status === 'Pending')

            || ($action === 'clear' && $status === 'Received');

        $notificationField = $this->notificationFields[$action];

        $userField = $action === 'receive'
            ? 'acknowledged_by_user_id'
            : ($action === 'reject' ? 'rejected_by_user_id' : ($action === 'clear' ? 'accomplished_by_user_id' : null));

        $timestampField = $action === 'receive'
            ? 'acknowledged_at'
            : ($action === 'reject' ? 'rejected_at' : ($action === 'clear' ? 'accomplished_at' : null));



        $retry = $status === $targetStatus && empty($concern['ClientConcern'][$notificationField]);

        if (!$allowed && !$retry) {

            if ($status === $targetStatus && !empty($concern['ClientConcern'][$notificationField])) {

                return $this->setConcernResponse('This concern has already been updated and the client email was sent.', $concern['ClientConcern']);

            }

            return $this->deny('This decision is not available for the concern current status.', 409);

        }



        if ($allowed) {

            $userId = (int)$this->Session->read('Auth.User.id');

            if (!$userId) {

                return $this->deny('Your user session could not be identified. Sign in again.', 401);

            }

            $update = array('ClientConcern.status' => "'" . $targetStatus . "'");
            if ($action === 'receive') {
                $update['ClientConcern.priority'] = "'" . $priority . "'";
            }

            if ($userField !== null) {

                $update['ClientConcern.' . $userField] = $userId;

            }

            if ($timestampField !== null) {

                $actionTimestamp = date('Y-m-d H:i:s');

                $update['ClientConcern.' . $timestampField] = "'" . $actionTimestamp . "'";

            }

            $saved = $this->ClientConcern->updateAll(

                $update,

                array(

                    'ClientConcern.id' => (int)$id,

                    'ClientConcern.status' => $status

                )

            );

            if (!$saved) {

                return $this->deny('The concern was changed by another user. Reload the list and try again.', 409);

            }

            $current = $this->ClientConcern->find('first', array(

                'conditions' => array('ClientConcern.id' => (int)$id),

                'fields' => array('ClientConcern.status', 'ClientConcern.priority'),

                'recursive' => -1

            ));

            if (empty($current['ClientConcern']['status']) || $current['ClientConcern']['status'] !== $targetStatus
                || ($action === 'receive' && $current['ClientConcern']['priority'] !== $priority)) {
                return $this->deny('The concern was changed by another user. Reload the list and try again.', 409);
            }

            $concern['ClientConcern']['status'] = $targetStatus;
            if ($action === 'receive') {
                $concern['ClientConcern']['priority'] = $priority;
            }

            if ($userField !== null) {

                $concern['ClientConcern'][$userField] = $userId;

            }

            if ($timestampField !== null) {

                $concern['ClientConcern'][$timestampField] = $actionTimestamp;

            }

        } elseif ($retry && $userField !== null && empty($concern['ClientConcern'][$userField])) {

            $userId = (int)$this->Session->read('Auth.User.id');

            if (!$userId) {

                return $this->deny('Your user session could not be identified. Sign in again.', 401);

            }

            if (!$this->ClientConcern->save(

                array('id' => (int)$id, $userField => $userId),

                true,

                array('id', $userField)

            )) {

                return $this->deny('The concern user record could not be saved.', 500);

            }

            $concern['ClientConcern'][$userField] = $userId;

        }



        if ($action === 'receive' && empty($concern['ClientConcern']['received_message_id'])) {

            $fromEmail = $this->Global->Settings('email');

            $host = is_string($fromEmail) && strpos($fromEmail, '@') !== false

                ? substr(strrchr(trim($fromEmail), '@'), 1) : 'localhost';

            $messageId = '<cc-' . (int)$id . '-' . bin2hex(openssl_random_pseudo_bytes(8)) . '@' . $host . '>';

            $this->ClientConcern->updateAll(

                array('ClientConcern.received_message_id' => "'" . $messageId . "'"),

                array('ClientConcern.id' => (int)$id)

            );

            $concern['ClientConcern']['received_message_id'] = $messageId;

        }        



        try {

            $this->sendDecisionEmail($concern['ClientConcern'], $action);

        } catch (Exception $exception) {

            CakeLog::error('Client concern email failed for concern ' . (int)$id . ': ' . $exception->getMessage());

            $this->response->statusCode(502);

            $this->set(array(

                'response' => array(

                    'ok' => false,

                    'msg' => 'The concern status is ' . $targetStatus . ', but its email could not be sent. Use Retry Email to try again; the mail transport error was recorded in the application log.',

                    'data' => $concern['ClientConcern']

                ),

                '_serialize' => 'response'

            ));

            return;

        }

        if (!$this->ClientConcern->save(array(

            'id' => (int)$id,

            $notificationField => date('Y-m-d H:i:s')

        ), true, array('id', $notificationField))) {

            CakeLog::error('Client concern ' . (int)$id . ' email sent but its notification timestamp could not be saved.');

            return $this->deny('The email was sent, but its delivery record could not be saved. Contact an administrator.', 500);

        }

        $concern['ClientConcern'][$notificationField] = date('Y-m-d H:i:s');

        return $this->setConcernResponse('Concern updated and client notified.', $concern['ClientConcern']);

    }



    private function setConcernResponse($message, $concern)

    {

        $this->set(array(

            'response' => array('ok' => true, 'msg' => $message, 'data' => $concern),

            '_serialize' => 'response'

        ));

    }



    private function sendDecisionEmail($concern, $action)

    {

        $name = h($concern['name']);

        $title = h($concern['concern_title']);

        $safeTitle = trim(preg_replace('/[\r\n]+/', ' ', $concern['concern_title']));

        $ticketCode = h($concern['ticket_code']);

        $ticketUrl = h(Router::url(array(

            'controller' => 'public_client_concerns',

            'action' => 'ticket',

            'api' => false,

            $concern['ticket_code']

        ), true));

        $receivedSubject = 'We received your concern: ' . $safeTitle;

        $receivedId = !empty($concern['received_message_id']) ? $concern['received_message_id'] : null;

        $setMessageId = null;

        $replyToId = null;



        if ($action === 'receive') {

            $subject = $receivedSubject;

            $body = '<p>Good day!</p>'

                . '<p>This is to inform you that we have received and reviewed your email and are currently processing your request. We will provide you with an update once it is completed.</p>'

                . '<p>Your ticket code is <strong>' . $ticketCode . '</strong>.</p>'

                . '<p><a href="' . $ticketUrl . '">View your ticket here</a>, or enter the ticket code under "Search Your Concern" on the form to check for updates, replies and send additional messages.</p>'

                . '<p><strong>Important Note:</strong> If you wish to send a message or reply regarding your concern, you must click the ticket link above and submit your message through the ticket page. Replies sent directly via email will not be received or recorded in our system.</p>'

                . '<p>Thank you!</p>';

            $setMessageId = $receivedId;

        } elseif ($action === 'reject') {

            $subject = 'Update regarding your concern: ' . $safeTitle;

            $body = '<p>Dear ' . $name . ',</p><p>After review, we are unable to accept your concern, <strong>' . $title . '</strong>, for processing at this time.</p><p>Please contact us if you need further clarification.</p>'

                . '<p>Regards,<br>MY CREATIVE PANDA INC.</p>';

        } else {

            // Same subject with "Re:" so mail clients thread it under the received email

            $subject = 'Re: ' . $receivedSubject;

            $body = '<p>Good day,</p>'

                . '<p>We would like to inform you that we have completed your request. Kindly review and verify it on your end.</p>'

                . '<p>To confirm that your request has been completed, open your ticket using the link below and click <strong>Confirmed</strong>. If you are not satisfied with the result, click <strong>Not yet</strong> and send us a message through the ticket page.</p>'

                . '<p>Thank you.</p>'

                . '<p>Your ticket code is <strong>' . $ticketCode . '</strong>.</p>'

                . '<p><a href="' . $ticketUrl . '">View your ticket here</a>, or enter the ticket code under "Search Your Concern" on the form to check for updates, replies and send additional messages.</p>'

                . '<p><strong>Important Note:</strong> If you wish to send a message or reply regarding your concern, you must click the ticket link above and submit your message through the ticket page. Replies sent directly via email will not be received or recorded in our system.</p>';

            $replyToId = $receivedId;

        }

        $clientEmail = $this->prepareClientConcernEmail($body);

        $email = new CakeEmail();

        $email->config('default');

        $email->emailFormat('html');

        $fromEmail = $this->Global->Settings('email');

        if (!is_string($fromEmail) || !filter_var(trim($fromEmail), FILTER_VALIDATE_EMAIL)) {

            throw new RuntimeException('The configured system sender email is missing or invalid.');

        }

        $email->from(array(trim($fromEmail) => 'MY CREATIVE PANDA INC.'));

        $email->replyTo(trim($fromEmail));

        $email->to($concern['email']);

        $email->subject($subject);

        if ($setMessageId) {

            $email->messageId($setMessageId);

        }

        if ($replyToId) {

            $email->addHeaders(array('In-Reply-To' => $replyToId, 'References' => $replyToId));

        }

        if (!empty($clientEmail['attachments'])) {
            $email->attachments($clientEmail['attachments']);
        }

        if ($email->send($clientEmail['body']) === false) {

            throw new RuntimeException('The email transport did not confirm delivery.');

        }

    }



    public function api_messages($id = null)

    {

        if (!$this->hasConcernPermission('index')) {

            return $this->deny('You do not have permission to manage client concerns.');

        }

        $this->loadModel('ClientConcernMessage');

        $this->loadModel('ClientConcernAttachment');

        $rows = $this->ClientConcernMessage->find('all', array(

            'conditions' => array('ClientConcernMessage.client_concern_id' => (int)$id),

            'order' => array('ClientConcernMessage.created' => 'ASC', 'ClientConcernMessage.id' => 'ASC'),

            'recursive' => -1

        ));

        $files = $this->ClientConcernAttachment->find('all', array(

            'conditions' => array(

                'ClientConcernAttachment.client_concern_id' => (int)$id,

                'NOT' => array('ClientConcernAttachment.client_concern_message_id' => null)

            ),

            'recursive' => -1

        ));

        $byMessage = array();

        foreach ($files as $f) {

            $a = $f['ClientConcernAttachment'];

            $byMessage[(int)$a['client_concern_message_id']][] = array(

                'id' => (int)$a['id'],

                'original_name' => $a['original_name'],

                'file_size' => (int)$a['file_size'],

                'download_url' => Router::url('/api/client_concerns/attachment/' . (int)$a['id'], true)

            );

        }

        $data = array();

        foreach ($rows as $r) {

            $m = $r['ClientConcernMessage'];

            $m['attachments'] = isset($byMessage[(int)$m['id']]) ? $byMessage[(int)$m['id']] : array();

            $data[] = $m;

        }

        $this->ClientConcern->updateAll(array('ClientConcern.staff_unread' => 0), array('ClientConcern.id' => (int)$id));

        // $this->set(array('response' => array('ok' => true, 'data' => $data), '_serialize' => 'response'));
        $this->set(array(
            'response' => array(
                'ok' => true,
                'data' => $data,
                'pendingCount' => $this->ClientConcern->navbarCount()
            ),
            '_serialize' => 'response'
        ));

    }

    public function api_navbar_count()
    {
        if (!$this->hasConcernPermission('index')) {
            return $this->deny('You do not have permission to manage client concerns.');
        }
        $this->set(array(
            'response' => array('ok' => true, 'count' => $this->ClientConcern->navbarCount()),
            '_serialize' => 'response'
        ));
    }

    // public function api_reply($id = null)

    // {

    //     if (!$this->hasConcernPermission('reply')) {

    //         return $this->deny('You do not have permission to reply to client concerns.');

    //     }

    //     if (!$this->request->is('post')) {

    //         return $this->deny('Use POST to send a reply.', 405);

    //     }

    //     $message = isset($this->request->data['message']) && is_scalar($this->request->data['message'])

    //         ? trim((string)$this->request->data['message']) : '';

    //     if ($message === '' || mb_strlen($message) > 5000) {

    //         return $this->deny('Enter a reply (up to 5,000 characters).', 400);

    //     }

    //     $concern = $this->ClientConcern->find('first', array('conditions' => array('ClientConcern.id' => (int)$id), 'recursive' => -1));

    //     if (empty($concern)) {

    //         return $this->deny('Client concern not found.', 404);

    //     }

    //     $c = $concern['ClientConcern'];

    //     $user = isset($this->viewVars['currentUser']) ? $this->viewVars['currentUser'] : array();



    //     $this->loadModel('ClientConcernMessage');

    //     $this->ClientConcernMessage->create();

    //     if (!$this->ClientConcernMessage->save(array('ClientConcernMessage' => array(

    //         'client_concern_id' => (int)$id,

    //         'sender_type' => 'staff',

    //         'sender_user_id' => isset($user['id']) ? (int)$user['id'] : null,

    //         'message' => $message

    //     )))) {

    //         return $this->deny('The reply could not be saved.', 500);

    //     }

    //     $messageId = (int)$this->ClientConcernMessage->id;

    //     $this->ClientConcern->updateAll(

    //         array('ClientConcern.last_message_at' => "'" . date('Y-m-d H:i:s') . "'", 'ClientConcern.staff_unread' => 0),

    //         array('ClientConcern.id' => (int)$id)

    //     );



    //     try {

    //         $link = Router::url(array('controller' => 'public_client_concerns', 'action' => 'ticket', $c['ticket_code']), true);

    //         $this->sendClientEmail($c['email'], 'Reply to your concern ' . $c['ticket_code'] . ': ' . $c['concern_title'],

    //             '<p>Dear ' . h($c['name']) . ',</p><p>We replied to your concern <strong>' . h($c['concern_title']) . '</strong>:</p>'

    //             . '<blockquote>' . nl2br(h($message)) . '</blockquote>'

    //             . '<p><a href="' . h($link) . '">View the conversation and reply</a> (ticket code: <strong>' . h($c['ticket_code']) . '</strong>)</p>'

    //             . '<p>Regards,<br>MY CREATIVE PANDA INC.</p>');

    //         $this->ClientConcernMessage->id = $messageId;

    //         $this->ClientConcernMessage->saveField('email_sent_at', date('Y-m-d H:i:s'));

    //     } catch (Exception $e) {

    //         CakeLog::error('Client concern reply email failed for concern ' . (int)$id . ': ' . $e->getMessage());

    //         $this->response->statusCode(502);

    //         $this->set(array(

    //             'response' => array('ok' => false, 'msg' => 'Reply saved and visible on the ticket page, but the email could not be sent.'),

    //             '_serialize' => 'response'

    //         ));

    //         return;

    //     }

    //     $this->set(array('response' => array('ok' => true, 'msg' => 'Reply sent to client.'), '_serialize' => 'response'));

    // }   

    

    public function api_reply($id = null)

    {

        if (!$this->hasConcernPermission('reply')) {

            return $this->deny('You do not have permission to reply to client concerns.');

        }

        if (!$this->request->is('post')) {

            return $this->deny('Use POST to send a reply.', 405);

        }

        $message = isset($this->request->data['message']) && is_scalar($this->request->data['message'])

            ? trim((string)$this->request->data['message']) : '';

        if (mb_strlen($message) > 5000) {

            return $this->deny('Reply must be 5,000 characters or fewer.', 400);

        }

        $upload = $this->validateReplyUploads($this->replyUploads());

        if (!$upload['ok']) {

            return $this->deny($upload['msg'], 400);

        }

        $files = $upload['files'];

        if ($message === '' && empty($files)) {

            return $this->deny('Enter a reply (up to 5,000 characters) or attach a file.', 400);

        }

        if ($message === '') {

            $message = count($files) === 1 ? 'Sent an attachment.' : 'Sent ' . count($files) . ' attachments.';

        }

        $concern = $this->ClientConcern->find('first', array('conditions' => array('ClientConcern.id' => (int)$id), 'recursive' => -1));

        if (empty($concern)) {

            return $this->deny('Client concern not found.', 404);

        }

        $c = $concern['ClientConcern'];
        if ($c['status'] === 'Confirmed') {
            return $this->deny('This concern has been confirmed and is closed to further replies.', 409);
        }
        $user = isset($this->viewVars['currentUser']) ? $this->viewVars['currentUser'] : array();



        $this->loadModel('ClientConcernMessage');

        $this->loadModel('ClientConcernAttachment');

        $this->ClientConcernMessage->create();

        if (!$this->ClientConcernMessage->save(array('ClientConcernMessage' => array(

            'client_concern_id' => (int)$id,

            'sender_type' => 'staff',

            'sender_user_id' => isset($user['id']) ? (int)$user['id'] : null,

            'message' => $message

        )))) {

            return $this->deny('The reply could not be saved.', 500);

        }

        $messageId = (int)$this->ClientConcernMessage->id;



        $stored = array();

        if (!empty($files)) {

            $dir = $this->attachmentDirectory($id);

            if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {

                $this->discardReply($messageId, $stored);

                return $this->deny('The attachment folder could not be created. The reply was not sent.', 500);

            }

            foreach ($files as $file) {

                $storedName = bin2hex(openssl_random_pseudo_bytes(16)) . '.' . $file['ext'];

                $path = $dir . $storedName;

                if (!move_uploaded_file($file['tmp'], $path)) {

                    $this->discardReply($messageId, $stored);

                    return $this->deny('The attachments could not be saved. The reply was not sent.', 500);

                }



                // $this->ClientConcernAttachment->create();

                // $saved = $this->ClientConcernAttachment->save(array('ClientConcernAttachment' => array(

                //     'client_concern_id' => (int)$id,

                //     'client_concern_message_id' => $messageId,

                //     'original_name' => $file['name'],

                //     'stored_name' => $storedName,

                //     'mime_type' => $file['mime'],

                //     'file_size' => $file['size']

                // )));



                $this->ClientConcernAttachment->create();

                $saved = $this->ClientConcernAttachment->save(array(

                    'client_concern_id' => (int)$id,

                    'client_concern_message_id' => $messageId,

                    'original_name' => $file['name'],

                    'stored_name' => $storedName,

                    'mime_type' => $file['mime'],

                    'file_size' => $file['size']

                ), true, array('client_concern_id', 'client_concern_message_id', 'original_name', 'stored_name', 'mime_type', 'file_size'));                



                $stored[] = array(

                    'path' => $path,

                    'id' => $saved ? $this->ClientConcernAttachment->id : null,

                    'name' => $file['name'],

                    'mime' => $file['mime']

                );

                if (!$saved) {

                    $this->discardReply($messageId, $stored);

                    return $this->deny('The attachments could not be saved. The reply was not sent.', 500);

                }

            }

        }



        $this->ClientConcern->updateAll(

            array('ClientConcern.last_message_at' => "'" . date('Y-m-d H:i:s') . "'", 'ClientConcern.staff_unread' => 0),

            array('ClientConcern.id' => (int)$id)

        );



        $mailFiles = array();

        foreach ($stored as $item) {

            $name = $item['name'];

            for ($n = 1; isset($mailFiles[$name]); $n++) {

                $name = $n . '_' . $item['name'];

            }

            $mailFiles[$name] = array('file' => $item['path'], 'mimetype' => $item['mime']);

        }



        try {

            // $link = Router::url(array(

            //     'controller' => 'public_client_concerns', 

            //     'action' => 'ticket', 

            //     $c['ticket_code']), 

            //     true);



            $link = Router::url(array(

                'controller' => 'public_client_concerns',

                'action' => 'ticket',

                'api' => false,

                $c['ticket_code']

            ), true);

            $fileNote = !empty($stored)

                ? '<p><em>' . count($stored) . (count($stored) === 1 ? ' file is' : ' files are') . ' attached to this email.</em></p>' : '';

            $replyBody = '<p>Dear ' . h($c['name']) . ',</p><p>We replied to your concern <strong>' . h($c['concern_title']) . '</strong>:</p>'
                . '<blockquote>' . nl2br(h($message)) . '</blockquote>'
                . $fileNote
                . '<p><a href="' . h($link) . '">View the conversation and reply</a> (ticket code: <strong>' . h($c['ticket_code']) . '</strong>)</p>'
                . '<p>Regards,<br>MY CREATIVE PANDA INC.</p>';
            $clientEmail = $this->prepareClientConcernEmail($replyBody, $mailFiles);
            $this->sendClientEmail(
                $c['email'],
                'Reply to your concern ' . $c['ticket_code'] . ': ' . $c['concern_title'],
                $clientEmail['body'],
                $clientEmail['attachments']
            );

            $this->ClientConcernMessage->id = $messageId;

            $this->ClientConcernMessage->saveField('email_sent_at', date('Y-m-d H:i:s'));

        } catch (Exception $e) {

            CakeLog::error('Client concern reply email failed for concern ' . (int)$id . ': ' . $e->getMessage());

            $this->response->statusCode(502);

            $this->set(array(

                'response' => array('ok' => false, 'msg' => 'Reply saved and visible on the ticket page, but the email could not be sent.'),

                '_serialize' => 'response'

            ));

            return;

        }

        $this->set(array('response' => array('ok' => true, 'msg' => 'Reply sent to client.'), '_serialize' => 'response'));

    }    



    private function attachmentDirectory($concernId)

    {

        return APP . 'files' . DS . 'client-concern-attachments' . DS . (int)$concernId . DS;

    }



    private function replyUploads()

    {

        if (empty($_FILES['files']) || !is_array($_FILES['files']['name'])) {

            return array();

        }

        $raw = $_FILES['files'];

        $uploads = array();

        foreach ($raw['name'] as $i => $name) {

            if ($raw['error'][$i] === UPLOAD_ERR_NO_FILE) {

                continue;

            }

            $uploads[] = array(

                'name' => $name,

                'tmp_name' => $raw['tmp_name'][$i],

                'error' => $raw['error'][$i],

                'size' => $raw['size'][$i]

            );

        }

        return $uploads;

    }



    // private function validateReplyUploads($uploads)

    // {

    //     $allowed = array('pdf', 'png', 'jpg', 'jpeg', 'gif', 'txt', 'doc', 'docx', 'xls', 'xlsx');

    //     if (count($uploads) > 5) {

    //         return array('ok' => false, 'msg' => 'You can attach up to 5 files.');

    //     }

    //     $finfo = new finfo(FILEINFO_MIME_TYPE);

    //     $total = 0;

    //     $files = array();

    //     foreach ($uploads as $upload) {

    //         if ($upload['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) {

    //             return array('ok' => false, 'msg' => 'A file could not be uploaded. Check its size and try again.');

    //         }

    //         $size = (int)$upload['size'];

    //         $total += $size;

    //         if ($size > 10485760) {

    //             return array('ok' => false, 'msg' => 'Each attachment must be 10 MB or smaller.');

    //         }

    //         if ($total > 20971520) {

    //             return array('ok' => false, 'msg' => 'Attachments must be 20 MB or smaller in total.');

    //         }

    //         $name = trim(preg_replace('/[\x00-\x1F\x7F"\\\\\/]+/', '', basename($upload['name'])));

    //         $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

    //         if ($name === '' || !in_array($ext, $allowed, true)) {

    //             return array('ok' => false, 'msg' => 'Accepted files: PDF, images, text, Word, and Excel.');

    //         }

    //         if (in_array($ext, array('png', 'jpg', 'jpeg', 'gif'), true) && !getimagesize($upload['tmp_name'])) {

    //             return array('ok' => false, 'msg' => $name . ' is not a valid image.');

    //         }

    //         $mime = $finfo->file($upload['tmp_name']);

    //         $files[] = array(

    //             'tmp' => $upload['tmp_name'],

    //             'name' => mb_substr($name, 0, 255),

    //             'ext' => $ext,

    //             'size' => $size,

    //             'mime' => $mime ? $mime : 'application/octet-stream'

    //         );

    //     }

    //     return array('ok' => true, 'files' => $files);

    // }



    private function uploadMimeMap()

    {

        return array(

            'pdf' => array('application/pdf'),

            'png' => array('image/png'),

            'jpg' => array('image/jpeg'),

            'jpeg' => array('image/jpeg'),

            'gif' => array('image/gif'),

            'txt' => array('text/plain'),

            'doc' => array('application/msword', 'application/x-ole-storage'),

            'docx' => array('application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'),

            'xls' => array('application/vnd.ms-excel', 'application/x-ole-storage'),

            'xlsx' => array('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip')

        );

    }



    private function validateReplyUploads($uploads)

    {

        if (count($uploads) > 5) {

            return array('ok' => false, 'msg' => 'You can attach up to 5 files.');

        }

        $map = $this->uploadMimeMap();

        $finfo = new finfo(FILEINFO_MIME_TYPE);

        $total = 0;

        $files = array();

        foreach ($uploads as $upload) {

            if ($upload['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) {

                return array('ok' => false, 'msg' => 'A file could not be uploaded. Check its size and try again.');

            }

            $size = (int)$upload['size'];

            $total += $size;

            if ($size < 1 || $size > 10485760) {

                return array('ok' => false, 'msg' => 'Each attachment must be a non-empty file of 10 MB or smaller.');

            }

            if ($total > 20971520) {

                return array('ok' => false, 'msg' => 'Attachments must be 20 MB or smaller in total.');

            }

            $name = trim(preg_replace('/[\x00-\x1F\x7F"\\\\\/]+/', '', basename($upload['name'])));

            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

            if ($name === '' || !isset($map[$ext])) {

                return array('ok' => false, 'msg' => 'Accepted files: PDF, images, text, Word, and Excel.');

            }

            $mime = $finfo->file($upload['tmp_name']);

            if (!$mime || !in_array($mime, $map[$ext], true)) {

                return array('ok' => false, 'msg' => $name . ': the file type could not be verified.');

            }

            $files[] = array(

                'tmp' => $upload['tmp_name'],

                'name' => mb_substr($name, 0, 255),

                'ext' => $ext,

                'size' => $size,

                'mime' => $mime

            );

        }

        return array('ok' => true, 'files' => $files);

    }



    // Undo a reply whose attachments could not all be stored

    private function discardReply($messageId, $stored)

    {

        foreach ($stored as $item) {

            if (is_file($item['path'])) {

                unlink($item['path']);

            }

            if (!empty($item['id'])) {

                $this->ClientConcernAttachment->delete($item['id']);

            }

        }

        $this->ClientConcernMessage->delete($messageId);

    }


}

