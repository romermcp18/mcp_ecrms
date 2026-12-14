<?php

class ChargeTypesController extends AppController {

  public $layout = null;

  public $uses = array(

    'ChargeType',

    'UserLog',

  );

  public function beforeFilter() {

    parent::beforeFilter();

    $this->RequestHandler->ext = 'json';

  }

  public function index() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->ChargeType->recursive = 0;

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND ChargeType.date = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND ChargeType.date >= '$start' AND ChargeType.date <= '$end'";

    }

    $this->paginate = array('ChargeType' => array(

      'limit' => 25,

      'page' => $page,

      'conditions' => $conditions

    ));

    $tmpData = $this->paginate('ChargeType');

    $bill = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $bill[] = array(

          'id'               => $datas['ChargeType']['id'],

          'code'             => $datas['ChargeType']['code'],

          'description'      => $datas['ChargeType']['description'],

          'date'             => fdate($datas['ChargeType']['date'],'m/d/Y')

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $bill,

      'paginator'  => $this->request->params['paging']['ChargeType']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function view($id = null){

    $tmpData = $this->ChargeType->findById($id);

    $tmpData['ChargeType']['date'] = isset($tmpData['ChargeType']['date']) ? fdate($tmpData['ChargeType']['date'],'m/d/Y') : null;

    $response = array(

      'ok'   => true,

      'data' => $tmpData

    );

    $this->set(array(

      'response'   => $response,

      '_serialize' => 'response'

    ));

  }

  public function add() {

    $main = $this->request->data['ChargeType'];

    $this->request->data['ChargeType']['date'] = isset($this->request->data['ChargeType']['date'])? date('Y/m/d', strtotime($this->request->data['ChargeType']['date'])):null;

    if($this->ChargeType->save($main)){

      $response = array(

        'ok'   => true,

        'msg'  => 'Data has been saved.'

      );

      $this->UserLog->addLogs('Charge Type', 'Add');

    } else {

      $response = array(

        'ok'   => false,

        'msg'  => 'Data could not be save this time.'

      );

    }

    $this->set(array(

      'response'   => $response,

      '_serialize' => 'response',

    ));

  }

  public function edit($id = null) {

    $main = $this->request->data['ChargeType'];

    if($this->ChargeType->save($main)){
    
      $response = array(

        'ok'   => true,

        'msg'  => 'Data has been updated.'

      );

      $this->UserLog->addLogs('Charge Type', 'Edit');

    } else {

      $response = array(

        'ok'   => false,

        'msg'  => 'Data could not be save this time.'

      );

    }

    $this->set(array(

      'response'   => $response,

      '_serialize' => 'response'

    ));

  }

  public function delete($id = null) {

    $main = $this->ChargeType->findById($id);

    if ($this->ChargeType->hide($id)) {

      $response = array(

        'ok'   => true,

        'msg'  => 'Charge Type has been deleted'

      );

      $this->loadModel('UserLog');

      $this->UserLog->addLogs('Charge Type', 'Delete');

    } else {

      $response = array(

        'ok'  => false,

        'msg' => 'Data cannot be deleted this time.'

      );

    }

    $this->set(array(

      'response'   => $response,

      '_serialize' => 'response',

    ));

  }

}