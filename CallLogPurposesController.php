<?php

App::uses('AppController', 'Controller');

class CallLogPurposesController extends AppController
{
    public $layout = null;
    public $components = array('RequestHandler');

    public function beforeFilter()
    {
        parent::beforeFilter();
        $this->RequestHandler->ext = 'json';
    }

    private function allowed()
    {
        $user = isset($this->viewVars['currentUser']) ? $this->viewVars['currentUser'] : array();
        return !empty($user) && hasAccess('call logs/manage settings', $user);
    }

    private function respond($response, $status = 200)
    {
        if ($status !== 200) {
            $this->response->statusCode($status);
        }
        $this->set(array('response' => $response, '_serialize' => 'response'));
    }

    public function index()
    {
        $user = isset($this->viewVars['currentUser']) ? $this->viewVars['currentUser'] : array();
        $canManage = !empty($user) && hasAccess('call logs/manage settings', $user);
        if (empty($user) || (!hasAccess('call logs/index', $user) && !$canManage)) {
            return $this->respond(array('ok' => false, 'msg' => 'You do not have permission to view call log purposes.'), 403);
        }
        $conditions = array('CallLogPurpose.visible' => true);
        if (!$canManage) {
            $conditions['CallLogPurpose.active'] = true;
        }
        $rows = $this->CallLogPurpose->find('all', array(
            'conditions' => $conditions,
            'order' => array('CallLogPurpose.sort_order' => 'ASC', 'CallLogPurpose.name' => 'ASC')
        ));
        $this->respond(array('ok' => true, 'data' => $rows));
    }

    public function add()
    {
        if (!$this->allowed()) {
            return $this->respond(array('ok' => false, 'msg' => 'You do not have permission to manage call log purposes.'), 403);
        }
        $data = isset($this->request->data['CallLogPurpose']) && is_array($this->request->data['CallLogPurpose']) ? $this->request->data['CallLogPurpose'] : array();
        $name = isset($data['name']) && is_scalar($data['name']) ? trim($data['name']) : '';
        if ($name === '') {
            return $this->respond(array('ok' => false, 'msg' => 'Purpose name is required.'), 400);
        }
        if ($this->CallLogPurpose->find('count', array('conditions' => array('CallLogPurpose.name' => $name, 'CallLogPurpose.visible' => true))) > 0) {
            return $this->respond(array('ok' => false, 'msg' => 'That call purpose already exists.'), 400);
        }
        $sortOrder = isset($data['sort_order']) && is_scalar($data['sort_order']) ? (int)$data['sort_order'] : 0;
        $saved = $this->CallLogPurpose->save(array(
            'name' => $name,
            'active' => 1,
            'visible' => 1,
            'sort_order' => $sortOrder
        ));
        if (!$saved) {
            return $this->respond(array('ok' => false, 'msg' => 'Call purpose could not be saved.'), 400);
        }
        $this->respond(array('ok' => true, 'msg' => 'Call purpose has been added.'));
    }

    public function edit($id = null)
    {
        if (!$this->allowed()) {
            return $this->respond(array('ok' => false, 'msg' => 'You do not have permission to manage call log purposes.'), 403);
        }
        $current = $this->CallLogPurpose->find('first', array(
            'conditions' => array('CallLogPurpose.id' => (int)$id, 'CallLogPurpose.visible' => true)
        ));
        if (empty($current)) {
            return $this->respond(array('ok' => false, 'msg' => 'Call purpose not found.'), 404);
        }
        $data = isset($this->request->data['CallLogPurpose']) && is_array($this->request->data['CallLogPurpose']) ? $this->request->data['CallLogPurpose'] : array();
        $name = isset($data['name']) && is_scalar($data['name']) ? trim($data['name']) : $current['CallLogPurpose']['name'];
        if ($name === '') {
            return $this->respond(array('ok' => false, 'msg' => 'Purpose name is required.'), 400);
        }
        $duplicate = $this->CallLogPurpose->find('count', array(
            'conditions' => array(
                'CallLogPurpose.name' => $name,
                'CallLogPurpose.id !=' => (int)$id,
                'CallLogPurpose.visible' => true
            )
        ));
        if ($duplicate) {
            return $this->respond(array('ok' => false, 'msg' => 'That call purpose already exists.'), 400);
        }
        $active = isset($data['active']) && is_scalar($data['active'])
            ? (int)(bool)$data['active']
            : (int)$current['CallLogPurpose']['active'];
        $sortOrder = isset($data['sort_order']) && is_scalar($data['sort_order'])
            ? (int)$data['sort_order']
            : (int)$current['CallLogPurpose']['sort_order'];
        $saved = $this->CallLogPurpose->save(array(
            'id' => (int)$id,
            'name' => $name,
            'active' => $active,
            'sort_order' => $sortOrder
        ));
        if (!$saved) {
            return $this->respond(array('ok' => false, 'msg' => 'Call purpose could not be updated.'), 400);
        }
        $this->respond(array('ok' => true, 'msg' => 'Call purpose has been updated.'));
    }

    public function delete($id = null)
    {
        if (!$this->allowed()) {
            return $this->respond(array('ok' => false, 'msg' => 'You do not have permission to manage call log purposes.'), 403);
        }
        $purpose = $this->CallLogPurpose->find('first', array(
            'conditions' => array('CallLogPurpose.id' => (int)$id, 'CallLogPurpose.visible' => true)
        ));
        if (empty($purpose)) {
            return $this->respond(array('ok' => false, 'msg' => 'Call purpose not found.'), 404);
        }
        if (!$this->CallLogPurpose->save(array('id' => (int)$id, 'active' => 0))) {
            return $this->respond(array('ok' => false, 'msg' => 'Call purpose could not be deactivated.'), 400);
        }
        $this->respond(array('ok' => true, 'msg' => 'Call purpose has been deactivated.'));
    }
}
