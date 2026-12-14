<?php

class BillAdjustmentsController extends AppController {

  public $layout = null;

  public $uses = array(

    'BillAdjustment',

    'UserLog',

  );

  public function beforeFilter() {

    parent::beforeFilter();

    $this->RequestHandler->ext = 'json';

  }

  public function index() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->BillAdjustment->recursive = 0;

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND BillAdjustment.date = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND BillAdjustment.date >= '$start' AND BillAdjustment.date <= '$end'";

    }

    $this->paginate = array('BillAdjustment' => array(

      'limit' => 25,

      'page' => $page,

      'conditions' => $conditions

    ));

    $tmpData = $this->paginate('BillAdjustment');

    $billAdjustment = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $billAdjustment[] = array(

          'id'                            => $datas['BillAdjustment']['id'],

          'name'                          => $datas['BillAdjustment']['name'],

          'billing_no'                          => $datas['BillAdjustment']['billing_no'],

          'account_receivable'            => $datas['BillAdjustment']['account_receivable'],

          'date'                           => $datas['BillAdjustment']['date'],

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $billAdjustment,

      'paginator'  => $this->request->params['paging']['BillAdjustment']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function view($id = null){

    $tmpData = $this->BillAdjustment->findById($id);

    $tmpData['BillAdjustment']['date'] = isset($tmpData['BillAdjustment']['date']) ? fdate($tmpData['BillAdjustment']['date'],'m/d/Y') : null;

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

    $billAdjustment = @$this->request->data['BillAdjustment'];

    if($this->BillAdjustment->save($billAdjustment)){

      $response = array(

        'ok'   => true,

        'msg'  => 'Data has been saved.'

      );

      $this->UserLog->addLogs('Bill Adjustment', 'Add',$billAdjustment['name']);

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


    $billAdjustment = @$this->request->data['BillAdjustment'];

    if($this->BillAdjustment->save($billAdjustment)){

      $response = array(

        'ok'   => true,

        'msg'  => 'Data has been updated.',

      );

      $this->UserLog->addLogs('Bill Adjustment', 'Edit',$billAdjustment['name']);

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

  public function delete($id = null){

    $data = $this->BillAdjustment->findById($id);

    if($this->BillAdjustment->hide($id)) {

      $response = array(

        'ok'    => true,

        'msg'   => 'Data has been deleted',

        'data'  => $this->request->data,

      );
      
      $this->UserLog->addLogs('Bill Adjustment', 'Delete',' '.$data['BillAdjustment']['name']);

      $this->set(array(

        'response'    => $response,

        '_serialize'  => 'response'

      ));

    }

  }


}