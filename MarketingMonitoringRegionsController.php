<?php

class MarketingMonitoringRegionsController extends AppController
{
    public $layout = null;
    public $components = array('RequestHandler');
    public $uses = array('MarketingMonitoringRegion', 'MarketingMonitoring');
    private $sections = array('LUZON', 'VISAYAS', 'MINDANAO');

    public function beforeFilter()
    {
        parent::beforeFilter();
        $this->RequestHandler->ext = 'json';
    }

    private function currentUser()
    {
        return isset($this->viewVars['currentUser']) ? $this->viewVars['currentUser'] : array();
    }

    private function canManage()
    {
        $user = $this->currentUser();
        return !empty($user) && hasAccess('settings/module', $user);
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
        $user = $this->currentUser();
        $canManage = $this->canManage();
        $canViewMarketing = !empty($user) && (
            hasAccess('marketing monitoring/website', $user)
            || hasAccess('marketing monitoring/system', $user)
            || hasAccess('reports/module', $user)
        );
        if (!$canManage && !$canViewMarketing) {
            return $this->respond(array('ok' => false, 'msg' => 'You do not have permission to view marketing monitoring regions.'), 403);
        }

        $conditions = array('MarketingMonitoringRegion.visible' => 1);
        if (!$canManage) {
            $conditions['MarketingMonitoringRegion.active'] = 1;
        }
        $rows = $this->MarketingMonitoringRegion->find('all', array(
            'conditions' => $conditions,
            'order' => array('MarketingMonitoringRegion.name' => 'ASC'),
            'recursive' => -1,
        ));
        $data = array();
        foreach ($rows as $row) {
            $data[] = array(
                'id' => (int)$row['MarketingMonitoringRegion']['id'],
                'name' => $row['MarketingMonitoringRegion']['name'],
                'section' => $row['MarketingMonitoringRegion']['section'],
                'active' => (bool)$row['MarketingMonitoringRegion']['active'],
            );
        }
        $this->respond(array('ok' => true, 'data' => $data));
    }

    public function add()
    {
        if (!$this->canManage()) {
            return $this->respond(array('ok' => false, 'msg' => 'You do not have permission to manage marketing monitoring regions.'), 403);
        }
        $data = isset($this->request->data['MarketingMonitoringRegion']) && is_array($this->request->data['MarketingMonitoringRegion'])
            ? $this->request->data['MarketingMonitoringRegion'] : array();
        $name = isset($data['name']) && is_scalar($data['name']) ? strtoupper(trim($data['name'])) : '';
        $section = isset($data['section']) && is_scalar($data['section']) ? strtoupper(trim($data['section'])) : '';
        if ($name === '' || strlen($name) > 100 || !in_array($section, $this->sections, true)) {
            return $this->respond(array('ok' => false, 'msg' => 'Enter a region name and select a valid section.'), 400);
        }
        if ($this->MarketingMonitoringRegion->find('count', array(
            'conditions' => array('MarketingMonitoringRegion.name' => $name, 'MarketingMonitoringRegion.visible' => 1),
        ))) {
            return $this->respond(array('ok' => false, 'msg' => 'That region already exists.'), 400);
        }
        $saved = $this->MarketingMonitoringRegion->save(array(
            'name' => $name,
            'section' => $section,
            'active' => 1,
            'visible' => 1,
        ));
        if (!$saved) {
            return $this->respond(array('ok' => false, 'msg' => 'Region could not be added.'), 400);
        }
        $this->respond(array('ok' => true, 'msg' => 'Region has been added.'));
    }

    public function edit($id = null)
    {
        if (!$this->canManage()) {
            return $this->respond(array('ok' => false, 'msg' => 'You do not have permission to manage marketing monitoring regions.'), 403);
        }
        $id = (int)$id;
        $current = $this->MarketingMonitoringRegion->find('first', array(
            'conditions' => array('MarketingMonitoringRegion.id' => $id, 'MarketingMonitoringRegion.visible' => 1),
            'recursive' => -1,
        ));
        if (empty($current)) {
            return $this->respond(array('ok' => false, 'msg' => 'Region not found.'), 404);
        }
        $data = isset($this->request->data['MarketingMonitoringRegion']) && is_array($this->request->data['MarketingMonitoringRegion'])
            ? $this->request->data['MarketingMonitoringRegion'] : array();
        $name = isset($data['name']) && is_scalar($data['name']) ? strtoupper(trim($data['name'])) : $current['MarketingMonitoringRegion']['name'];
        $section = isset($data['section']) && is_scalar($data['section'])
            ? strtoupper(trim($data['section'])) : $current['MarketingMonitoringRegion']['section'];
        if ($name === '' || strlen($name) > 100 || !in_array($section, $this->sections, true)) {
            return $this->respond(array('ok' => false, 'msg' => 'Enter a region name and select a valid section.'), 400);
        }
        if ($this->MarketingMonitoringRegion->find('count', array(
            'conditions' => array(
                'MarketingMonitoringRegion.name' => $name,
                'MarketingMonitoringRegion.id !=' => $id,
                'MarketingMonitoringRegion.visible' => 1,
            ),
        ))) {
            return $this->respond(array('ok' => false, 'msg' => 'That region already exists.'), 400);
        }
        $active = isset($data['active']) ? (int)(bool)$data['active'] : (int)$current['MarketingMonitoringRegion']['active'];
        $oldName = $current['MarketingMonitoringRegion']['name'];
        $dataSource = $this->MarketingMonitoringRegion->getDataSource();
        $dataSource->begin();
        $saved = $this->MarketingMonitoringRegion->save(array(
            'id' => $id,
            'name' => $name,
            'section' => $section,
            'active' => $active,
        ));
        $recordsUpdated = true;
        if ($saved && $name !== $oldName) {
            $recordsUpdated = $this->MarketingMonitoring->updateAll(
                array('MarketingMonitoring.region' => $dataSource->value($name)),
                array('MarketingMonitoring.region' => $oldName)
            );
        }
        if (!$saved || !$recordsUpdated) {
            $dataSource->rollback();
            return $this->respond(array('ok' => false, 'msg' => 'Region could not be updated.'), 400);
        }
        $dataSource->commit();
        $this->respond(array('ok' => true, 'msg' => 'Region has been updated.'));
    }
}
