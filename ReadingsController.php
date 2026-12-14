<?php

class ReadingsController extends AppController {

  public $layout = null;

  public $uses = array(

    'Reading',

    'UserLog',

  );

  public function beforeFilter() {

    parent::beforeFilter();

    $this->RequestHandler->ext = 'json';

  }

  public function index() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->Reading->recursive = 0;

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND Reading.date = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND Reading.date >= '$start' AND Reading.date <= '$end'";

    }

    $this->paginate = array('Reading' => array(

      'limit' => 25,

      'page' => $page,

      'conditions' => $conditions

    ));

    $tmpData = $this->paginate('Reading');

    $read = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $read[] = array(

          'id'              => $datas['Reading']['id'],

          'bill_no'         => $datas['Reading']['bill_no'],

          'date_covered'    => fdate($datas['Reading']['date_from'],'m/d/Y').' - '.fdate($datas['Reading']['date_to'],'m/d/Y'),

          'due_date'        => fdate($datas['Reading']['due_date'],'m/d/Y'),

          'current_due'     => $datas['Reading']['current_due'],

          'code'            => $datas['Consumer']['code'],

          'name'            => $datas[0]['full_name']

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $read,

      'paginator'  => $this->request->params['paging']['Reading']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function view($id = null){

    $tmpData = $this->Reading->findById($id);

    $tmpData['Reading']['date_from'] = isset($tmpData['Reading']['date_from']) ? fdate($tmpData['Reading']['date_from'],'m/d/Y') : null;

    $tmpData['Reading']['date_to'] = isset($tmpData['Reading']['date_to']) ? fdate($tmpData['Reading']['date_to'],'m/d/Y') : null;

    $tmpData['Reading']['due_date'] = isset($tmpData['Reading']['due_date']) ? fdate($tmpData['Reading']['due_date'],'m/d/Y') : null;

    $tmpData['Reading']['date'] = isset($tmpData['Reading']['date']) ? fdate($tmpData['Reading']['date'],'m/d/Y') : null;

    $tmpData['Reading']['date_covered'] = fdate($tmpData['Reading']['date_from'],'m/d/Y').' - '.fdate($tmpData['Reading']['date_to'],'m/d/Y');

    $response = array(

      'ok'   => true,

      'data' => $tmpData,

    );

    $this->set(array(

      'response'   => $response,

      '_serialize' => 'response'

    ));

  }

  public function add() {

    $reading = @$this->request->data['Reading'];

    if($this->Reading->save($reading)){
    
      $response = array(

        'ok'   => true,

        'msg'  => 'Reading has been saved.'

      );

      $this->UserLog->addLogs('Reading', 'Add',$reading['bill_no']);

    } else {

      $response = array(

        'ok'   => false,

        'msg'  => 'Reading could not be save this time.'

      );

    }

    $this->set(array(

      'response'   => $response,

      '_serialize' => 'response',

    ));

  }

  public function edit($id = null) {

    $reading = @$this->request->data['Reading'];

    if($this->Reading->save($reading)){
    
      $response = array(

        'ok'   => true,

        'msg'  => 'Reading has been updated.'

      );

      $this->UserLog->addLogs('Reading', 'Edit',$reading['bill_no']);

    } else {

      $response = array(

        'ok'   => false,

        'msg'  => 'Reading could not be save this time.'

      );

    }

    $this->set(array(

      'response'   => $response,

      '_serialize' => 'response'

    ));

  }

}