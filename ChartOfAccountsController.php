<?php

class ChartOfAccountsController extends AppController {

  public $layout = null;

  public $uses = array(

    'ChartOfAccount',

    'UserLog',

  );

  public function beforeFilter() {

    parent::beforeFilter();

    $this->RequestHandler->ext = 'json';

  }

  public function index() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->ChartOfAccount->recursive = 0;

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND ChartOfAccount.date = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND ChartOfAccount.date >= '$start' AND ChartOfAccount.date <= '$end'";

    }

    $this->paginate = array('ChartOfAccount' => array(

      'limit' => 25,

      'page' => $page,

      'conditions' => $conditions

    ));

    $tmpData = $this->paginate('ChartOfAccount');

    $bill = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $bill[] = array(

          'id'               => $datas['ChartOfAccount']['id'],

          'code'             => $datas['ChartOfAccount']['code'],

          'description'      => $datas['ChartOfAccount']['description'],

          'date'             => fdate($datas['ChartOfAccount']['date'],'m/d/Y')

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $bill,

      'paginator'  => $this->request->params['paging']['ChartOfAccount']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function view($id = null){

    $tmpData = $this->ChartOfAccount->findById($id);

    $tmpData['ChartOfAccount']['date'] = isset($tmpData['ChartOfAccount']['date']) ? fdate($tmpData['ChartOfAccount']['date'],'m/d/Y') : null;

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

    $main = $this->request->data['ChartOfAccount'];

    $this->request->data['ChartOfAccount']['date'] = isset($this->request->data['ChartOfAccount']['date'])? date('Y/m/d', strtotime($this->request->data['ChartOfAccount']['date'])):null;

    if($this->ChartOfAccount->save($main)){

      $response = array(

        'ok'   => true,

        'msg'  => 'Data has been saved.'

      );

      $this->UserLog->addLogs('Chart Of Account', 'Add',$main['code']);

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

    $main = $this->request->data['ChartOfAccount'];

    if($this->ChartOfAccount->save($main)){
    
      $response = array(

        'ok'   => true,

        'msg'  => 'Data has been updated.'

      );

      $this->UserLog->addLogs('Chart Of Account', 'Edit',$main['code']);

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