<?php

class LocationsController extends AppController {

  public $layout = null;

  public $uses = array(

    'Location',

    'UserLog',

  );

  public function beforeFilter() {

    parent::beforeFilter();

    $this->RequestHandler->ext = 'json';

  }

  public function index() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->Location->recursive = 0;

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND Location.date = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND Location.date >= '$start' AND Location.date <= '$end'";

    }

    $this->paginate = array('Location' => array(

      'limit' => 25,

      'page' => $page,

      'conditions' => $conditions

    ));

    $tmpData = $this->paginate('Location');

    $bill = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $bill[] = array(

          'id'               => $datas['Location']['id'],

          'code'             => $datas['Location']['code'],

          'description'      => $datas['Location']['description'],

          'date'             => fdate($datas['Location']['date'],'m/d/Y')

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $bill,

      'paginator'  => $this->request->params['paging']['Location']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function view($id = null){

    $tmpData = $this->Location->findById($id);

    $tmpData['Location']['date'] = isset($tmpData['Location']['date']) ? fdate($tmpData['Location']['date'],'m/d/Y') : null;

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

    $main = $this->request->data['Location'];

    $this->request->data['Location']['date'] = isset($this->request->data['Location']['date'])? date('Y/m/d', strtotime($this->request->data['Location']['date'])):null;

    if($this->Location->save($main)){

      $response = array(

        'ok'   => true,

        'msg'  => 'Data has been saved.'

      );

      $this->UserLog->addLogs('Location', 'Add',$main['code']);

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

    $main = $this->request->data['Location'];

    if($this->Location->save($main)){
    
      $response = array(

        'ok'   => true,

        'msg'  => 'Data has been updated.'

      );

      $this->UserLog->addLogs('Location', 'Edit',$main['code']);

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