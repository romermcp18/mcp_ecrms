<?php

App::uses('CompanyAccess', 'Model');
App::uses('CompanyAccessPassword', 'Model');
App::uses('TechnicalAccessRequest', 'Model');
App::uses('TechnicalAccessManagement', 'Model');
App::uses('AdminAccessManagement', 'Model');
App::uses('CakeSession', 'Model/Datasource');

class CompanyAccessesController extends AppController
{
    public $layout = null;
    public $uses = array('CompanyAccess', 'TechnicalAccessManagement', 'AdminAccessManagement', 'CompanyAccessPassword', 'TechnicalAccessRequest', 'User', 'UserLog');

    // which access types use an extended URL
    // private static $extendedTypes = array('WEBSITE', 'SECRETARY_WEBSITE');
    private static $extendedTypes = array('WEBSITE', 'SECRETARY WEBSITE');

    // make sure a link has http(s):// (only http/https are kept as written)
    private function _withScheme($url)
    {
        $url = trim((string) $url);
        if ($url === '') return '';
        if (preg_match('#^https?://#i', $url)) return $url;
        return 'https://' . ltrim($url, '/');
    }

    private function _fullUrl($url, $ext)
    {
        $url = $this->_withScheme($url);
        $ext = trim((string) $ext);
        if ($ext === '') return $url;
        if ($ext[0] === '?' || $ext[0] === '#') return $url . $ext;
        return rtrim($url, '/') . '/' . ltrim($ext, '/');
    }

    public function beforeFilter()
    {
        parent::beforeFilter();
        $this->RequestHandler->ext = 'json';
    }

    private function _respond($response)
    {
        $this->set(array('response' => $response, '_serialize' => 'response'));
    }


    // plain CompanyAccess row (no joins) or null
    private function _accessRow($id)
    {
        $r = $this->CompanyAccess->find('first', array(
            'conditions' => array('CompanyAccess.id' => (int) $id),
            'fields' => array(
                'CompanyAccess.id', 'CompanyAccess.module', 'CompanyAccess.type', 'CompanyAccess.client_id',
                'CompanyAccess.label', 'CompanyAccess.url', 'CompanyAccess.extended_url',
                'CompanyAccess.username', 'CompanyAccess.active_status',
            ),
            'recursive' => -1,
        ));
        return $r ? $r['CompanyAccess'] : null;
    }

    // writes a Technical Access History entry; technical module only; never breaks the real action
    private function _techLog($action, $access, $description)
    {
        if (!$access || $access['module'] !== 'technical' || $description === '' || $description === null) {
            return;
        }
        try {
            ClassRegistry::init('TechnicalAccessLog')->record($action, $access, $description);
        } catch (Exception $e) {
            $this->log('TechnicalAccessLog failed: ' . $e->getMessage(), 'debug');
        }
    }

    // private function _validModuleType($module, $type)
    // {
    //     return isset(CompanyAccess::$types[$module]) && in_array($type, CompanyAccess::$types[$module]);
    // }

    private function _validModuleType($module, $type)
    {
        if (!is_string($type) || trim($type) === '') {
            return false;
        }

        $models = array(
            'technical' => 'TechnicalAccessManagement',
            'admin'     => 'AdminAccessManagement',
        );
        if (!isset($models[$module])) {
            return false;
        }

        $m = $models[$module];
        return $this->{$m}->find('count', array(
            'conditions' => array(
                $m . '.visible' => true,
                $m . '.name'    => $type,
            ),
            'recursive' => -1,
        )) > 0;
    }

    private function _hasAccessPermission($permission)
    {
        $userId = $this->Session->read('Auth.User.id');
        if (!$userId) {
            return false;
        }
        $user = $this->User->find('first', array(
            'contain' => array('Role', 'UserPermission' => array('Permission')),
            'conditions' => array('User.id' => $userId),
        ));
        if (empty($user)) {
            return false;
        }
        if ((int) $user['User']['roleId'] === 1) {
            return true;
        }

        foreach ($user['UserPermission'] as $userPermission) {
            $granted = $userPermission['Permission']['module'] . '/'
                . $userPermission['Permission']['action'];
            if ($granted === $permission) {
                return true;
            }
        }

        return false;
    }

    private function _hasApprovedRequestForAccess($accessId)
    {
        $userId = $this->Session->read('Auth.User.id');
        if (!$userId || !$accessId) {
            return false;
        }

        return $this->TechnicalAccessRequest->find('count', array(
            'conditions' => array(
                'TechnicalAccessRequest.requester_id' => $userId,
                'TechnicalAccessRequest.company_access_id' => (int) $accessId,
                'TechnicalAccessRequest.status' => 'APPROVED',
            ),
            'recursive' => -1,
        )) > 0;
    }

    // private static $monthShort = array('JAN','FEB','MAR','APR','MAY','JUN','JUL','AUG','SEP','OCT','NOV','DEC');

    private static $tabLabels = array(
        'WEBSITE' => 'WEBSITE', 'SECRETARY_WEBSITE' => 'SECRETARY WEBSITE', 'WA_SYSTEM' => 'WA SYSTEM',
        'SS_SYSTEM' => 'SS SYSTEM', 'DEMO' => 'DEMO ACCESS',
        'MCP_INC_EMAIL' => 'MCP INC COMPANY EMAIL', 'MCP_SOLE_EMAIL' => 'MCP SOLE COMPANY EMAIL',
        'GOOGLE' => 'GOOGLE ACCESS',
    );

    // selected month/year (defaults to now; invalid values fall back to now)
    private function _period($src)
    {
        $m = isset($src['month']) ? (int) $src['month'] : (int) date('n');
        $y = isset($src['year'])  ? (int) $src['year']  : (int) date('Y');
        if ($m < 1 || $m > 12)     $m = (int) date('n');
        if ($y < 2000 || $y > 2100) $y = (int) date('Y');
        return array($m, $y);
    }

    // which of $ids have a password recorded for that month/year
    private function _pwSet($ids, $month, $year)
    {
        $set = array();
        if (empty($ids)) return $set;
        $rows = $this->CompanyAccessPassword->find('list', array(
            'conditions' => array('company_access_id' => $ids, 'year' => $year, 'month' => $month),
            'fields' => array('company_access_id', 'id'),
        ));
        foreach ($rows as $accessId => $x) $set[(int) $accessId] = true;
        return $set;
    }

    // shared by index() and print_report()
    private function _buildOpts($q, $month, $year)
    {
        $module = isset($q['module']) ? $q['module'] : 'technical';

        $conditions = array(
            'CompanyAccess.visible' => 1,
            'CompanyAccess.module'  => $module,
        );
        if (!empty($q['type'])) {
            $conditions['CompanyAccess.type'] = $q['type'];
        }
        if (!empty($q['client_id'])) {
            $conditions['CompanyAccess.client_id'] = (int) $q['client_id'];
        }
        if (isset($q['active_status']) && $q['active_status'] !== '') {
            $conditions['CompanyAccess.active_status'] = (int) $q['active_status'];
        }
        // if (!empty($q['pw']) && in_array($q['pw'], array('set', 'not_set'))) {
        //     $conditions[] = 'CompanyAccess.id ' . ($q['pw'] === 'set' ? 'IN' : 'NOT IN')
        //         . ' (SELECT company_access_id FROM company_access_passwords WHERE year = '
        //         . (int) $year . ' AND month = ' . (int) date('n') . ')';
        // }
        if (!empty($q['pw']) && in_array($q['pw'], array('set', 'not_set'))) {
            $conditions[] = 'CompanyAccess.id ' . ($q['pw'] === 'set' ? 'IN' : 'NOT IN')
                . ' (SELECT company_access_id FROM company_access_passwords WHERE year = '
                . (int) $year . ' AND month = ' . (int) $month . ')';
        }
        if (!empty($q['search'])) {
            $s = '%' . $q['search'] . '%';
            $conditions['OR'] = array(
                'CompanyAccess.label LIKE'          => $s,
                // 'CompanyAccess.company_email LIKE'  => $s,
                'CompanyAccess.username LIKE'       => $s,
                'CompanyAccess.url LIKE'            => $s,
                'ClientManagement.client_name LIKE' => $s,
            );
        }

        return array(
            'conditions' => $conditions,
            'joins' => array(array(
                'table' => 'client_managements', 'alias' => 'ClientManagement', 'type' => 'LEFT',
                'conditions' => array('ClientManagement.id = CompanyAccess.client_id'),
            )),
            'fields' => array('CompanyAccess.*', 'ClientManagement.client_name'),
            'order' => array('CompanyAccess.id' => 'ASC'),
            'recursive' => -1,
        );
    }

    // shared by reveal() and print_token()
    private function _verifyAccountPassword($given)
    {
        $given = (string) $given;
        if ($given === '') {
            return false;
        }
        $uid = $this->Auth->user('id');
        if (!$uid) {
            $uid = $this->Session->read('Auth.User.id');
        }
        $me = $this->User->find('first', array(
            'conditions' => array('User.id' => $uid),
            'fields' => array('User.id', 'User.password'),
            'recursive' => -1,
        ));
        return $me && hash_equals((string) $me['User']['password'], (string) AuthComponent::password($given));
    }

    // POST company_accesses/print_token  { user_password, module, month, year }
    // Returns a short-lived token that lets the print page show real passwords.
    public function print_token()
    {
        $module = isset($this->request->data['module']) ? $this->request->data['module'] : 'technical';
        if (!in_array($module, array('technical', 'admin'), true)) {
            return $this->_respond(array('ok' => false, 'msg' => 'Invalid module.'));
        }

        // $permission = $module === 'admin' ? 'company access/admin' : 'company access/technical';
        // if (!$this->_hasAccessPermission($permission)) {
        //     return $this->_respond(array('ok' => false, 'msg' => 'You do not have access to this action.'));
        // }

        $given = isset($this->request->data['user_password']) ? $this->request->data['user_password'] : '';
        if (!$this->_verifyAccountPassword($given)) {
            return $this->_respond(array('ok' => false, 'msg' => 'Incorrect account password.'));
        }

        list($month, $year) = $this->_period($this->request->data);

        // drop expired grants, then store a new one
        $grants = CakeSession::read('CompanyAccessPrint');
        $grants = is_array($grants) ? $grants : array();
        foreach ($grants as $k => $g) {
            if ($g['expires'] < time()) unset($grants[$k]);
        }
        $token = bin2hex(random_bytes(16));
        $grants[$token] = array(
            'user_id' => (int) $this->Session->read('Auth.User.id'),
            'module'  => $module,
            'month'   => $month,
            'year'    => $year,
            'expires' => time() + 120,
        );
        CakeSession::write('CompanyAccessPrint', $grants);

        $this->UserLog->addLogs('Print ' . $module . ' passwords', 'Print Passwords', null, null, null, 'Company Access');
        $this->_respond(array('ok' => true, 'token' => $token));
    }

    public function index()
    {

        $q      = $this->request->query;
        $module = isset($q['module']) ? $q['module'] : 'technical';

        // Dropdown for the request form: client names only, any logged-in user
        if (!empty($q['names_only']) && $module === 'technical') {
            if (!$this->Session->read('Auth.User.id')) {
                return $this->_respond(array('ok' => false, 'msg' => 'Please log in.'));
            }
            list($month, $year) = $this->_period($q);
            $opts = $this->_buildOpts($q, $month, $year);
            $opts['conditions']['CompanyAccess.active_status'] = 1;
            $opts['conditions']['ClientManagement.visible']    = 1;
            $opts['fields'] = array(
                'CompanyAccess.id', 'CompanyAccess.label', 'CompanyAccess.url',
                'CompanyAccess.extended_url', 'ClientManagement.client_name',
            );
            $opts['order'] = array('ClientManagement.client_name' => 'ASC', 'CompanyAccess.id' => 'ASC');

            $data = array();
            foreach ($this->CompanyAccess->find('all', $opts) as $r) {
                if (empty($r['ClientManagement']['client_name'])) continue;
                $data[] = array(
                    'id'          => (int) $r['CompanyAccess']['id'],
                    'client_name' => $r['ClientManagement']['client_name'],
                    'label'       => $r['CompanyAccess']['label'],
                    'full_url'    => $this->_fullUrl($r['CompanyAccess']['url'], $r['CompanyAccess']['extended_url']),
                );
            }
            return $this->_respond(array('ok' => true, 'data' => $data));
        }

        $permission = $module === 'admin'
            ? 'company access/admin'
            : 'company access/technical';
        // if (!$this->_hasAccessPermission($permission)) {
        //     return $this->_respond(array('ok' => false, 'msg' => 'You do not have access to this page.'));
        // }
        // $q    = $this->request->query;
        // $module = isset($q['module']) ? $q['module'] : 'technical';

        // $permission = $module === 'admin'
        //     ? 'company access/admin'
        //     : 'company access/technical';
        // if (!$this->_hasAccessPermission($permission)) {
        //     return $this->_respond(array('ok' => false, 'msg' => 'You do not have access to this page.'));
        // }

        $page = isset($q['page']) ? (int) $q['page'] : 1;
        list($month, $year) = $this->_period($q);
        $opts = $this->_buildOpts($q, $month, $year);

        if (!empty($q['all'])) {
            $rows = $this->CompanyAccess->find('all', $opts);
        } else {
            $this->paginate = array('CompanyAccess' => $opts + array('limit' => 25, 'page' => $page));
            $rows = $this->paginate('CompanyAccess');
        }

        $ids = array();
        foreach ($rows as $r) $ids[] = $r['CompanyAccess']['id'];
        $set = $this->_pwSet($ids, $month, $year);

        $data = array();
        foreach ($rows as $r) {
            $id = $r['CompanyAccess']['id'];
            $data[] = array(
                'id' => $id,
                'type' => $r['CompanyAccess']['type'],
                'client_id' => $r['CompanyAccess']['client_id'],
                'client_name' => $r['ClientManagement']['client_name'],
                'label' => $r['CompanyAccess']['label'],
                // 'company_email' => $r['CompanyAccess']['company_email'],
                'url' => $r['CompanyAccess']['url'],
                'extended_url' => $r['CompanyAccess']['extended_url'],
                'full_url' => $this->_fullUrl($r['CompanyAccess']['url'], $r['CompanyAccess']['extended_url']),
                'username' => $r['CompanyAccess']['username'],
                'status' => $r['CompanyAccess']['active_status'] == 1 ? 'Active' : 'Inactive',
                'active_status' => (int) $r['CompanyAccess']['active_status'],
                'has_password' => !empty($set[$id]),
            );
        }

        // pending technical access requests (for the badge on the TECHNICAL REQUESTS button)
        $pendingRequests = 0;
        if ((isset($q['module']) ? $q['module'] : 'technical') === 'technical') {
            $pendingRequests = (int) ClassRegistry::init('TechnicalAccessRequest')->find('count', array(
                'conditions' => array('TechnicalAccessRequest.status' => 'PENDING'),
                'recursive' => -1,
            ));
        }        

        $this->_respond(array(
            'ok' => true,
            'data' => $data,
            'month' => $month,
            'year' => $year,
            'pending_requests' => $pendingRequests,
            'paginator' => isset($this->request->params['paging']['CompanyAccess'])
                ? $this->request->params['paging']['CompanyAccess'] : null,
        ));
    }

    public function add()
    {
        // if (!$this->_hasAccessPermission('company access/edit')) {
        //     return $this->_respond(array('ok' => false, 'msg' => 'You do not have access to this action.'));
        // }

        $main = $this->request->data['CompanyAccess'];
        if (!$this->_validModuleType($main['module'], $main['type'])) {
            return $this->_respond(array('ok' => false, 'msg' => 'Invalid module or type.'));
        }
        if (!in_array($main['type'], self::$extendedTypes)) {
            $main['extended_url'] = null;
        }
        $plain = isset($main['password']) ? $main['password'] : '';
        unset($main['password'], $main['id']);

        if (!empty($main['url'])) {
            $main['url'] = $this->_withScheme($main['url']);
        }

        if ($this->CompanyAccess->save($main)) {
            $id = $this->CompanyAccess->id;
            if ($plain !== '') $this->CompanyAccessPassword->setForMonth($id, $plain);

            $name = !empty($main['label']) ? $main['label'] : 'Access #' . $id;
            $this->UserLog->addLogs($name, 'Add', null, null, null, 'Company Access');
            $this->_techLog('CREATED', $this->_accessRow($id), 'New technical access created.');
            $response = array('ok' => true, 'msg' => 'Access has been saved.', 'id' => $id);
        } else {
            $response = array('ok' => false, 'msg' => 'Access could not be saved.',
                'errors' => $this->CompanyAccess->validationErrors);
        }
        $this->_respond($response);
    }

    public function edit($id = null)
    {
        // if (!$this->_hasAccessPermission('company access/edit')) {
        //     return $this->_respond(array('ok' => false, 'msg' => 'You do not have access to this action.'));
        // }

        $main = $this->request->data['CompanyAccess'];
        $main['id'] = (int) $id;
        // type/module/password are intentionally not editable here
        unset($main['module'], $main['type'], $main['password']);

        $existing = $this->CompanyAccess->find('first', array(
            'conditions' => array('CompanyAccess.id' => (int) $id),
            'fields' => array('CompanyAccess.type'),
            'recursive' => -1,
        ));
        if ($existing && !in_array($existing['CompanyAccess']['type'], self::$extendedTypes)) {
            $main['extended_url'] = null;
        }

        if (!empty($main['url'])) {
            $main['url'] = $this->_withScheme($main['url']);
        }

        $old = $this->_accessRow($id);    

        if ($this->CompanyAccess->save($main)) {
            $this->UserLog->addLogs('Access #' . $id, 'Edit', null, null, null, 'Company Access');
            $new = $this->_accessRow($id);                   // AFTER, inside the success branch
            if ($old && $new) {
                $this->_techLog('EDITED', $new, ClassRegistry::init('TechnicalAccessLog')->describeChanges($old, $new));
            }
            $response = array('ok' => true, 'msg' => 'Access has been updated.');
        } else {
            $response = array('ok' => false, 'msg' => 'Could not update.',
                'errors' => $this->CompanyAccess->validationErrors);
        }
        $this->_respond($response);
    }

    // POST company_accesses/change_password/:id   { password: '...' }
    public function change_password($id = null)
    {
        // if (!$this->_hasAccessPermission('company access/edit')) {
        //     return $this->_respond(array('ok' => false, 'msg' => 'You do not have access to this action.'));
        // }

        $plain = isset($this->request->data['password']) ? $this->request->data['password'] : '';
        list($month, $year) = $this->_period($this->request->data);

        if (!$id || $plain === '') {
            return $this->_respond(array('ok' => false, 'msg' => 'Password is required.'));
        }
        if ($this->CompanyAccessPassword->setForMonth((int) $id, $plain, $year, $month)) {
            $label = date('F Y', mktime(0, 0, 0, $month, 1, $year));
            $this->_techLog('PASSWORD_CHANGED', $this->_accessRow($id), 'Password changed for ' . $label . '.');
            $this->UserLog->addLogs('Access #' . $id, 'Change Password', null, null, null, 'Company Access');
            $response = array('ok' => true, 'msg' => 'Password updated for ' . $label . '.');
        } else {
            $response = array('ok' => false, 'msg' => 'Password could not be saved.');
        }
        $this->_respond($response);
    }

    public function password_status($id = null)
    {
        $access = $this->CompanyAccess->find('first', array(
            'conditions' => array(
                'CompanyAccess.id' => (int) $id,
                'CompanyAccess.module' => 'technical',
                'CompanyAccess.visible' => 1,
            ),
            'fields' => array('CompanyAccess.id'),
            'recursive' => -1,
        ));
        if (!$access) {
            return $this->_respond(array('ok' => false, 'msg' => 'Access record not found.'));
        }
        // if (!$this->_hasAccessPermission('company access/technical')
        //     && !$this->_hasApprovedRequestForAccess((int) $id)) {
        //     return $this->_respond(array('ok' => false, 'msg' => 'You do not have access to this record.'));
        // }

        list($month, $year) = $this->_period($this->request->query);
        $hasPassword = $this->CompanyAccessPassword->find('count', array(
            'conditions' => array(
                'CompanyAccessPassword.company_access_id' => (int) $id,
                'CompanyAccessPassword.month' => $month,
                'CompanyAccessPassword.year' => $year,
            ),
            'recursive' => -1,
        )) > 0;

        return $this->_respond(array(
            'ok' => true,
            'has_password' => $hasPassword,
            'month' => $month,
            'year' => $year,
        ));
    }

    // Approved request holders can view the linked password without a second password prompt.
    public function reveal($id = null)
    {
        $access = $this->CompanyAccess->find('first', array(
            'conditions' => array(
                'CompanyAccess.id' => (int) $id,
                'CompanyAccess.visible' => 1,
            ),
            'fields' => array('CompanyAccess.module'),
            'recursive' => -1,
        ));
        if (!$access) {
            return $this->_respond(array('ok' => false, 'msg' => 'Access record not found.'));
        }

        $permission = $access['CompanyAccess']['module'] === 'admin'
            ? 'company access/admin'
            : 'company access/technical';
        $hasApprovedRequest = $this->_hasApprovedRequestForAccess((int) $id);
        // if (!$this->_hasAccessPermission($permission) && !$hasApprovedRequest) {
        //     return $this->_respond(array('ok' => false, 'msg' => 'You do not have access to this page.'));
        // }

        if (!$hasApprovedRequest) {
            $given = isset($this->request->data['user_password']) ? $this->request->data['user_password'] : '';
            if (!$this->_verifyAccountPassword($given)) {
                return $this->_respond(array('ok' => false, 'msg' => 'Incorrect account password.'));
            }
        }

        // if (!$hasApprovedRequest) {
        //     $given = isset($this->request->data['user_password']) ? $this->request->data['user_password'] : '';

        //     // who is logged in
        //     $uid = $this->Auth->user('id');
        //     if (!$uid) {
        //         $uid = $this->Session->read('Auth.User.id');
        //     }

        //     $me = $this->User->find('first', array(
        //         'conditions' => array('User.id' => $uid),
        //         'fields' => array('User.id', 'User.password'),
        //         'recursive' => -1,
        //     ));

        //     $ok = $me
        //         && $given !== ''
        //         && hash_equals((string) $me['User']['password'], (string) AuthComponent::password($given));

        //     $this->log(array(
        //         'stored_len'   => $me ? strlen($me['User']['password']) : null,
        //         'computed_len' => strlen(AuthComponent::password($given)),
        //         'given_len'    => strlen($given),
        //         'sha1_salt'    => $me ? hash_equals($me['User']['password'], Security::hash($given, 'sha1', true)) : null,
        //         'sha256_salt'  => $me ? hash_equals($me['User']['password'], Security::hash($given, 'sha256', true)) : null,
        //         'bcrypt_mobile'=> $this->User->field('mobile_password', array('User.id' => $uid)) ? password_verify($given, $this->User->field('mobile_password', array('User.id' => $uid))) : null,
        //     ), 'debug');

        //     if (!$ok) {
        //         return $this->_respond(array('ok' => false, 'msg' => 'Incorrect account password.'));
        //     }
        // }

        list($month, $year) = $this->_period($this->request->data);

        $row = $this->CompanyAccessPassword->find('first', array('conditions' => array(
            'company_access_id' => (int) $id, 'year' => $year, 'month' => $month,
        )));
        if (!$row) {
            return $this->_respond(array('ok' => false,
                'msg' => 'No password set for ' . date('F Y', mktime(0, 0, 0, $month, 1, $year)) . '.'));
        }        

        // $row = $this->CompanyAccessPassword->find('first', array('conditions' => array(
        //     'company_access_id' => (int) $id, 'year' => (int) date('Y'), 'month' => (int) date('n'),
        // )));
        // if (!$row) {
        //     return $this->_respond(array('ok' => false, 'msg' => 'No password set for this month.'));
        // }

        $this->UserLog->addLogs('Access #' . $id, 'View Password', null, null, null, 'Company Access');
        $this->_respond(array('ok' => true,
            'password' => CompanyAccessPassword::dec($row['CompanyAccessPassword']['password'])));
    }

    public function delete($id = null)
    {
        // if (!$this->_hasAccessPermission('company access/delete')) {
        //     return $this->_respond(array('ok' => false, 'msg' => 'You do not have access to this action.'));
        // }

        $row = $this->_accessRow($id);  

        if ($this->CompanyAccess->hide($id)) {
            $this->UserLog->addLogs('Access #' . $id, 'Delete', null, null, null, 'Company Access');
            $this->_techLog('DELETED', $row, 'Technical access deleted.');
            $response = array('ok' => true, 'msg' => 'Deleted.');
        } else {
            $response = array('ok' => false, 'msg' => 'Not deleted.');
        }
        $this->_respond($response);
    }

    public function view($id = null)
    {
        $row = $this->CompanyAccess->find('first', array(
            'conditions' => array('CompanyAccess.id' => (int) $id, 'CompanyAccess.visible' => 1),
            'joins' => array(array(
                'table' => 'client_managements', 'alias' => 'ClientManagement', 'type' => 'LEFT',
                'conditions' => array('ClientManagement.id = CompanyAccess.client_id'),
            )),
            'fields' => array('CompanyAccess.*', 'ClientManagement.client_name'),
            'recursive' => -1,
        ));
        if (!$row) {
            return $this->_respond(array('ok' => false, 'data' => null, 'msg' => 'Access record not found.'));
        }

        $a = $row['CompanyAccess'];
        // $permission = $a['module'] === 'admin' ? 'company access/admin' : 'company access/technical';
        // if (!$this->_hasAccessPermission($permission)) {
        //     return $this->_respond(array('ok' => false, 'msg' => 'You do not have access to this page.'));
        // }

        $clientName = isset($row['ClientManagement']['client_name']) ? $row['ClientManagement']['client_name'] : '';

        $history = array();
        if ($a['module'] === 'technical') {
            $reqs = $this->TechnicalAccessRequest->find('all', array(
                'conditions' => array('OR' => array(
                    'TechnicalAccessRequest.company_access_id' => (int) $id,
                    // older requests that were never linked: match by type and client name
                    array(
                        'TechnicalAccessRequest.company_access_id' => null,
                        'TechnicalAccessRequest.access_type' => $a['type'],
                        'TechnicalAccessRequest.target_name' => $clientName,
                    ),
                )),
                'order' => array('TechnicalAccessRequest.created' => 'DESC'),
                'recursive' => -1,
            ));

            $userIds = array();
            foreach ($reqs as $r) {
                $userIds[] = (int) $r['TechnicalAccessRequest']['requester_id'];
                if (!empty($r['TechnicalAccessRequest']['reviewed_by'])) {
                    $userIds[] = (int) $r['TechnicalAccessRequest']['reviewed_by'];
                }
            }
            $names = empty($userIds) ? array() : $this->User->find('list', array(
                'fields' => array('User.id', 'User.username'),
                'conditions' => array('User.id' => array_unique($userIds)),
                'recursive' => -1,
            ));

            foreach ($reqs as $r) {
                $t = $r['TechnicalAccessRequest'];
                $history[] = array(
                    'requester_name'   => isset($names[$t['requester_id']]) ? $names[$t['requester_id']] : '',
                    'date_requested'   => $t['created'],
                    'reason'           => $t['reason'],
                    'status'           => $t['status'],
                    'decided_by_name'  => !empty($t['reviewed_by']) && isset($names[$t['reviewed_by']])
                                            ? $names[$t['reviewed_by']] : '',
                    'decided_at'       => $t['reviewed_at'],
                    'decision_remarks' => $t['admin_notes'],
                );
            }
        }

        $this->_respond(array(
            'ok'          => true,
            'data'        => $a,
            'client_name' => $clientName,
            'full_url'    => $this->_fullUrl($a['url'], $a['extended_url']),
            'history'     => $history,
        ));
    }
}