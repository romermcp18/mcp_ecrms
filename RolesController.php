<?php

App::uses('AppController', 'Controller');

class RolesController extends AppController
{
    public $layout = null;
    public $uses = array('Role', 'RolePermission', 'Permission', 'User');
    public $components = array('Paginator', 'RequestHandler');

    public function beforeFilter()
    {
        parent::beforeFilter();
        $this->RequestHandler->ext = 'json';
    }

    private function hasRolePermission($action)
    {
        $user = isset($this->viewVars['currentUser']) ? $this->viewVars['currentUser'] : array();
        return !empty($user) && hasAccess('roles/' . $action, $user);
    }

    private function deny($message, $status = 403)
    {
        $this->response->statusCode($status);
        $this->set(array(
            'response' => array('ok' => false, 'msg' => $message),
            '_serialize' => 'response'
        ));
    }

    public function index()
    {
        // if (!$this->hasRolePermission('index')) {
        //     return $this->deny('You do not have permission to view roles.');
        // }
        $query = $this->request->query;
        $conditions = array('Role.visible' => true);
        if (!empty($query['search']) && is_scalar($query['search'])) {
            $search = '%' . trim($query['search']) . '%';
            $conditions['OR'] = array(
                'Role.name LIKE' => $search,
                'Role.code LIKE' => $search,
                'Role.description LIKE' => $search
            );
        }
        $this->paginate = array('Role' => array(
            'conditions' => $conditions,
            'limit' => 25,
            'page' => isset($query['page']) ? max(1, (int)$query['page']) : 1,
            'order' => array('Role.name' => 'ASC'),
            'recursive' => -1
        ));
        $rows = $this->paginate('Role');

        $ids = array();
        foreach ($rows as $row) {
            $ids[] = (int)$row['Role']['id'];
        }
        $permissionTotals = array();
        $userTotals = array();
        if (!empty($ids)) {
            $counts = $this->RolePermission->find('all', array(
                'fields' => array('RolePermission.role_id', 'COUNT(*) AS total'),
                'conditions' => array('RolePermission.role_id' => $ids, 'RolePermission.visible' => true),
                'group' => array('RolePermission.role_id'),
                'recursive' => -1
            ));
            foreach ($counts as $count) {
                $permissionTotals[(int)$count['RolePermission']['role_id']] = (int)$count[0]['total'];
            }
            $counts = $this->User->find('all', array(
                'fields' => array('User.roleId', 'COUNT(*) AS total'),
                'conditions' => array('User.roleId' => $ids, 'User.visible' => true),
                'group' => array('User.roleId'),
                'recursive' => -1
            ));
            foreach ($counts as $count) {
                $userTotals[(int)$count['User']['roleId']] = (int)$count[0]['total'];
            }
        }

        $data = array();
        foreach ($rows as $row) {
            $role = $row['Role'];
            $roleId = (int)$role['id'];
            $role['permission_count'] = isset($permissionTotals[$roleId]) ? $permissionTotals[$roleId] : 0;
            $role['user_count'] = isset($userTotals[$roleId]) ? $userTotals[$roleId] : 0;
            $data[] = $role;
        }
        $this->set(array(
            'response' => array(
                'ok' => true,
                'data' => $data,
                'paginator' => $this->request->params['paging']['Role']
            ),
            '_serialize' => 'response'
        ));
    }

    // id 0 = blank role + the full permission list (used by the Add form)
    public function view($id = null)
    {
        $id = (int)$id;
        $allowed = $id === 0
            ? $this->hasRolePermission('add')
            : ($this->hasRolePermission('edit') || $this->hasRolePermission('view'));
        // if (!$allowed) {
        //     return $this->deny('You do not have permission to open this role.');
        // }

        $role = array('id' => null, 'name' => '', 'description' => '');
        $selectedIds = array();
        if ($id > 0) {
            $row = $this->Role->find('first', array(
                'conditions' => array('Role.id' => $id, 'Role.visible' => true),
                'recursive' => -1
            ));
            if (empty($row)) {
                return $this->deny('Role not found.', 404);
            }
            $role = $row['Role'];
            $assigned = $this->RolePermission->find('list', array(
                'conditions' => array('RolePermission.role_id' => $id, 'RolePermission.visible' => true),
                'fields' => array('RolePermission.permission_id', 'RolePermission.permission_id')
            ));
            $selectedIds = array_map('intval', array_values($assigned));
        }

        $permissions = $this->Permission->find('all', array(
            'conditions' => array('Permission.visible' => true),
            'order' => array('Permission.module' => 'ASC', 'Permission.action' => 'ASC'),
            'recursive' => -1
        ));
        $modules = array();
        foreach ($permissions as $row) {
            $permission = $row['Permission'];
            if (!isset($modules[$permission['module']])) {
                $modules[$permission['module']] = array('module' => $permission['module'], 'permissions' => array());
            }
            $modules[$permission['module']]['permissions'][] = array(
                'id' => (int)$permission['id'],
                'action' => $permission['action']
            );
        }

        $this->set(array(
            'response' => array('ok' => true, 'data' => array(
                'Role' => $role,
                'permission_ids' => $selectedIds,
                'modules' => array_values($modules)
            )),
            '_serialize' => 'response'
        ));
    }

    private function saveRole($id = null)
    {
        $action = $id === null ? 'add' : 'edit';
        // if (!$this->hasRolePermission($action)) {
        //     return $this->deny('You do not have permission to ' . $action . ' roles.');
        // }
        $data = isset($this->request->data['Role']) && is_array($this->request->data['Role'])
            ? $this->request->data['Role'] : array();
        $name = isset($data['name']) && is_scalar($data['name'])
            ? trim(preg_replace('/\s+/', ' ', (string)$data['name'])) : '';
        $description = isset($data['description']) && is_scalar($data['description'])
            ? trim((string)$data['description']) : '';
        if ($name === '' || mb_strlen($name) > 100) {
            return $this->deny('Enter a role name (up to 100 characters).', 400);
        }
        if (mb_strlen($description) > 255) {
            return $this->deny('The description must be 255 characters or fewer.', 400);
        }

        if ($id !== null) {
            $existing = $this->Role->find('first', array(
                'conditions' => array('Role.id' => (int)$id, 'Role.visible' => true),
                'recursive' => -1
            ));
            if (empty($existing)) {
                return $this->deny('Role not found.', 404);
            }
            if ((int)$id === 1 && (int)$this->Session->read('Auth.User.roleId') !== 1) {
                return $this->deny('Only a Superadmin can change the Superadmin role.');
            }
            $code = $existing['Role']['code'];   // the code never changes after creation
        } else {
            $code = trim(preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9 ]+/', '', strtolower($name))));
        }

        $duplicate = array(
            'Role.visible' => true,
            'OR' => array('Role.code' => $code, 'Role.name' => $name)
        );
        if ($id !== null) {
            $duplicate['Role.id !='] = (int)$id;
        }
        if ($this->Role->find('count', array('conditions' => $duplicate, 'recursive' => -1))) {
            return $this->deny('A role with this name already exists.', 400);
        }

        $ids = isset($this->request->data['permission_ids']) && is_array($this->request->data['permission_ids'])
            ? $this->request->data['permission_ids'] : array();
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!empty($ids)) {
            $valid = $this->Permission->find('list', array(
                'conditions' => array('Permission.id' => $ids, 'Permission.visible' => true),
                'fields' => array('Permission.id', 'Permission.id'),
                'recursive' => -1
            ));
            $ids = array_map('intval', array_keys($valid));
        }

        $dataSource = $this->Role->getDataSource();
        $dataSource->begin();

        $roleData = array('name' => $name, 'description' => $description);
        if ($id === null) {
            $roleData['code'] = $code;
            $roleData['visible'] = true;
            $this->Role->create();
        } else {
            $roleData['id'] = (int)$id;
        }
        if (!$this->Role->save($roleData, true, array_keys($roleData))) {
            $dataSource->rollback();
            return $this->deny('The role could not be saved.', 400);
        }
        $roleId = (int)$this->Role->id;

        if (!$this->RolePermission->deleteAll(array('RolePermission.role_id' => $roleId), false)) {
            $dataSource->rollback();
            return $this->deny('The role permissions could not be updated.', 400);
        }
        $rows = array();
        foreach ($ids as $permissionId) {
            $rows[] = array('RolePermission' => array(
                'role_id' => $roleId,
                'permission_id' => $permissionId,
                'visible' => 1
            ));
        }
        if (!empty($rows) && !$this->RolePermission->saveMany($rows)) {
            $dataSource->rollback();
            return $this->deny('The role permissions could not be saved.', 400);
        }
        $dataSource->commit();

        // push the role's permissions to everyone who has it
        $this->User->syncRole($roleId);

        $this->set(array(
            'response' => array('ok' => true, 'msg' => 'Role has been saved.', 'id' => $roleId),
            '_serialize' => 'response'
        ));
    }

    public function add()
    {
        return $this->saveRole();
    }

    public function edit($id = null)
    {
        return $this->saveRole((int)$id);
    }

    public function delete($id = null)
    {
        // if (!$this->hasRolePermission('delete')) {
        //     return $this->deny('You do not have permission to delete roles.');
        // }
        $id = (int)$id;
        if ($id === 1) {
            return $this->deny('The Superadmin role cannot be deleted.', 400);
        }
        $row = $this->Role->find('first', array(
            'conditions' => array('Role.id' => $id, 'Role.visible' => true),
            'recursive' => -1
        ));
        if (empty($row)) {
            return $this->deny('Role not found.', 404);
        }
        $inUse = $this->User->find('count', array(
            'conditions' => array('User.roleId' => $id, 'User.visible' => true),
            'recursive' => -1
        ));
        if ($inUse) {
            return $this->deny('This role still has users assigned. Move them to another role first.', 409);
        }
        if (!$this->Role->save(array('id' => $id, 'visible' => false), true, array('id', 'visible'))) {
            return $this->deny('The role could not be deleted.', 400);
        }
        $this->RolePermission->deleteAll(array('RolePermission.role_id' => $id), false);
        $this->set(array(
            'response' => array('ok' => true, 'msg' => 'Role has been deleted.'),
            '_serialize' => 'response'
        ));
    }
}