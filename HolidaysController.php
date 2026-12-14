<?php

class HolidaysController extends AppController {

  public $layout = null;

  public $uses = array(

    'Holiday',

    'UserLog',

  );

  public function beforeFilter() {

    parent::beforeFilter();

    $this->RequestHandler->ext = 'json';

  }

  public function index() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->Holiday->recursive = 0;

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND Holiday.date = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND Holiday.date >= '$start' AND Holiday.date <= '$end'";

    }

    $this->paginate = array('Holiday' => array(

      'limit' => 25,

      'page' => $page,

      'conditions' => $conditions

    ));

    $tmpData = $this->paginate('Holiday');

    $bill = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $bill[] = array(

          'id'           => $datas['Holiday']['id'],

          'code'         => $datas['Holiday']['code'],

          'description'  => $datas['Holiday']['description'],

          'type'         => $datas['Holiday']['type'],

          'date'         => fdate($datas['Holiday']['date'],'m/d')

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $bill,

      'paginator'  => $this->request->params['paging']['Holiday']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function view($id = null){

    $tmpData = $this->Holiday->findById($id);

    $tmpData['Holiday']['date'] = isset($tmpData['Holiday']['date']) ? fdate($tmpData['Holiday']['date'],'m/d') : null;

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

    $main = $this->request->data['Holiday'];

    if($this->Holiday->save($main)){

      $response = array(

        'ok'   => true,

        'msg'  => 'Data has been saved.'

      );

      $this->UserLog->addLogs('Holiday', 'Add');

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

    $main = $this->request->data['Holiday'];

    if($this->Holiday->save($main)){
    
      $response = array(

        'ok'   => true,

        'msg'  => 'Data has been updated.'

      );

      $this->UserLog->addLogs('Holiday', 'Edit');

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

}