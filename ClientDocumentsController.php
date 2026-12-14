<?php
class ClientDocumentsController extends AppController
{
    public $layout = null;
    public $uses = array('ClientDocument', 'ClientManagement', 'UserLog');
    
    const MAX_SIZE = 20971520;   // 20 MB per file
    private static $allowed = array('pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx',
        'jpg', 'jpeg', 'png', 'txt', 'csv', 'zip');
    private static $viewable = array('pdf', 'jpg', 'jpeg', 'png', 'txt');

    public function beforeFilter()
    {
        parent::beforeFilter();
        $this->RequestHandler->ext = 'json';
    }

    private function _respond($response)
    {
        $this->set(array('response' => $response, '_serialize' => 'response'));
    }

    private function _dir($clientId)
    {
        return APP . 'files' . DS . 'client_documents' . DS . (int) $clientId;
    }

    // POST client_documents  (multipart: client_id, title, files[])
    public function add()
    {
        // post_max_size exceeded -> PHP drops everything
        if (empty($_POST) && empty($_FILES) && !empty($_SERVER['CONTENT_LENGTH'])) {
            return $this->_respond(array('ok' => false, 'msg' => 'The upload is larger than the server limit.'));
        }

        $clientId = isset($this->request->data['client_id']) ? (int) $this->request->data['client_id'] : 0;
        $title = isset($this->request->data['title']) ? trim($this->request->data['title']) : '';

        $client = $this->ClientManagement->find('first', array(
            'conditions' => array('ClientManagement.id' => $clientId, 'ClientManagement.visible' => 1,
                'ClientManagement.active_status' => 1),
            'fields' => array('id', 'client_name'),
            'recursive' => -1,
        ));
        if (!$client) {
            return $this->_respond(array('ok' => false, 'msg' => 'Client not found or not active.'));
        }
        if (empty($_FILES['files']['name'])) {
            return $this->_respond(array('ok' => false, 'msg' => 'No file selected.'));
        }

        $dir = $this->_dir($clientId);
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
            return $this->_respond(array('ok' => false, 'msg' => 'Could not create the upload folder.'));
        }

        $uid = $this->Auth->user('id');
        if (!$uid) $uid = $this->Session->read('Auth.User.id');
        $uname = trim($this->Session->read('Auth.User.first_name') . ' ' . $this->Session->read('Auth.User.last_name'));

        $f = $_FILES['files'];
        $saved = 0;
        $errors = array();
        foreach ((array) $f['name'] as $i => $orig) {
            $orig = basename($orig);
            if ($f['error'][$i] !== UPLOAD_ERR_OK) { $errors[] = $orig . ': upload failed'; continue; }
            if ($f['size'][$i] > self::MAX_SIZE)   { $errors[] = $orig . ': larger than 20 MB'; continue; }
            $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
            if (!in_array($ext, self::$allowed))   { $errors[] = $orig . ': file type not allowed'; continue; }

            $stored = bin2hex(random_bytes(16)) . '.' . $ext;
            if (!move_uploaded_file($f['tmp_name'][$i], $dir . DS . $stored)) {
                $errors[] = $orig . ': could not be saved';
                continue;
            }

            $this->ClientDocument->create();
            $ok = $this->ClientDocument->save(array(
                'client_id' => $clientId,
                'title' => $title !== '' ? $title : null,
                'file_name' => mb_substr($orig, 0, 255),
                'stored_name' => $stored,
                'file_size' => (int) $f['size'][$i],
                'uploaded_by' => $uid,
                'uploaded_by_name' => $uname,
            ));
            if ($ok) {
                $saved++;
            } else {
                @unlink($dir . DS . $stored);
                $errors[] = $orig . ': could not be recorded';
            }
        }

        if ($saved > 0) {
            $this->UserLog->addLogs($client['ClientManagement']['client_name'], 'Upload', null, null, null, 'Document Management');
        }

        $msg = $saved . ' file(s) uploaded.' . ($errors ? ' Skipped: ' . implode('; ', $errors) : '');
        $this->_respond(array('ok' => $saved > 0, 'msg' => $saved > 0 ? $msg : implode('; ', $errors), 'errors' => $errors));
    }

    public function delete($id = null)
    {
        $d = $this->ClientDocument->find('first', array(
            'conditions' => array('ClientDocument.id' => (int) $id, 'ClientDocument.visible' => 1),
            'recursive' => -1,
        ));
        if ($d && $this->ClientDocument->hide($id)) {
            $this->UserLog->addLogs($d['ClientDocument']['file_name'], 'Delete', null, null, null, 'Document Management');
            $response = array('ok' => true, 'msg' => 'Deleted.');
        } else {
            $response = array('ok' => false, 'msg' => 'Not deleted.');
        }
        $this->_respond($response);
    }

    // GET client_documents/download/:id
    // GET client_documents/download/:id[?inline=1]
    public function download($id = null)
    {
        $d = $this->ClientDocument->find('first', array(
            'conditions' => array('ClientDocument.id' => (int) $id, 'ClientDocument.visible' => 1),
            'recursive' => -1,
        ));
        $path = $d ? $this->_dir($d['ClientDocument']['client_id']) . DS . $d['ClientDocument']['stored_name'] : '';
        if (!$d || !is_file($path)) {
            throw new NotFoundException('File not found.');
        }

        // only preview types that are safe to render in the browser
        $ext = strtolower(pathinfo($d['ClientDocument']['stored_name'], PATHINFO_EXTENSION));
        $inline = !empty($this->request->query['inline']) && in_array($ext, self::$viewable);

        $this->autoRender = false;
        $this->response->header('X-Content-Type-Options', 'nosniff');
        $this->response->file($path, array(
            'download' => !$inline,
            'name'     => $d['ClientDocument']['file_name'],
        ));
        return $this->response;
    }
}