<?php

class MeterReadersController extends AppController {

  public $layout = null;

  public $uses = array(

    'MeterReader',

    'UserLog',

  );

  public function beforeFilter() {

    parent::beforeFilter();

    $this->RequestHandler->ext = 'json';

  }

  public function index() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->MeterReader->recursive = 0;

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND MeterReader.date = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND MeterReader.date >= '$start' AND MeterReader.date <= '$end'";

    }

    $this->paginate = array('MeterReader' => array(

      'limit' => 25,

      'page' => $page,

      'conditions' => $conditions

    ));

    $tmpData = $this->paginate('MeterReader');

    $bill = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $bill[] = array(

          'id'               => $datas['MeterReader']['id'],

          'code'             => $datas['MeterReader']['code'],

          'description'      => $datas['MeterReader']['description'],

          'date'             => fdate($datas['MeterReader']['date'],'m/d/Y')

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $bill,

      'paginator'  => $this->request->params['paging']['MeterReader']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function view($id = null){

    $tmpData = $this->MeterReader->findById($id);

    $tmpData['MeterReader']['date'] = isset($tmpData['MeterReader']['date']) ? fdate($tmpData['MeterReader']['date'],'m/d/Y') : null;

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

    $main = $this->request->data['MeterReader'];

    $this->request->data['MeterReader']['date'] = isset($this->request->data['MeterReader']['date'])? date('Y/m/d', strtotime($this->request->data['MeterReader']['date'])):null;

    if($this->MeterReader->save($main)){

      $response = array(

        'ok'   => true,

        'msg'  => 'Data has been saved.'

      );

      $this->UserLog->addLogs('Meter Reader', 'Add',$main['code']);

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

    $main = $this->request->data['MeterReader'];

    if($this->MeterReader->save($main)){
    
      $response = array(

        'ok'   => true,

        'msg'  => 'Data has been updated.'

      );

      $this->UserLog->addLogs('Meter Reader', 'Edit',$main['code']);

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