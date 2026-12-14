<?php

class ManageMetersController extends AppController {

  public $layout = null;

  public $uses = array(

    'ManageMeter',

    'UserLog',

  );

  public function beforeFilter() {

    parent::beforeFilter();

    $this->RequestHandler->ext = 'json';

  }

  public function index() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->ManageMeter->recursive = 0;

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND ManageMeter.date = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND ManageMeter.date >= '$start' AND ManageMeter.date <= '$end'";

    }

    $this->paginate = array('ManageMeter' => array(

      'limit' => 25,

      'page' => $page,

      'conditions' => $conditions

    ));

    $tmpData = $this->paginate('ManageMeter');

    $bill = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $bill[] = array(

          'id'               => $datas['ManageMeter']['id'],

          'code'             => $datas['ManageMeter']['code'],

          'description'      => $datas['ManageMeter']['description'],

          'date'             => fdate($datas['ManageMeter']['date'],'m/d/Y')

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $bill,

      'paginator'  => $this->request->params['paging']['ManageMeter']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function view($id = null){

    $tmpData = $this->ManageMeter->findById($id);

    $tmpData['ManageMeter']['date'] = isset($tmpData['ManageMeter']['date']) ? fdate($tmpData['ManageMeter']['date'],'m/d/Y') : null;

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

    $main = $this->request->data['ManageMeter'];

    $this->request->data['ManageMeter']['date'] = isset($this->request->data['ManageMeter']['date'])? date('Y/m/d', strtotime($this->request->data['ManageMeter']['date'])):null;

    if($this->ManageMeter->save($main)){

      $response = array(

        'ok'   => true,

        'msg'  => 'Data has been saved.'

      );

      $this->UserLog->addLogs('Manage Meter', 'Add',$main['code']);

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

    $main = $this->request->data['ManageMeter'];

    if($this->ManageMeter->save($main)){
    
      $response = array(

        'ok'   => true,

        'msg'  => 'Data has been updated.'

      );

      $this->UserLog->addLogs('Manage Meter', 'Edit',$main['code']);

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

    $main = $this->ManageMeter->findById($id);

    if ($this->ManageMeter->hide($id)) {

      $response = array(

        'ok'   => true,

        'msg'  => 'Data has been deleted'

      );

      $this->loadModel('UserLog');

      $this->UserLog->addLogs('Meter', 'Delete'.$main['ManageMeter']['code']);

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