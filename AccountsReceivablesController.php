<?php

class AccountsReceivablesController extends AppController {

  public $layout = null;

  public $uses = array(

    'AccountsReceivable',

    'UserLog',

  );

  public function beforeFilter() {

    parent::beforeFilter();

    $this->RequestHandler->ext = 'json';

  }

  public function index() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->AccountsReceivable->recursive = 0;

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND AccountsReceivable.date = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND AccountsReceivable.date >= '$start' AND AccountsReceivable.date <= '$end'";

    }

    $this->paginate = array('AccountsReceivable' => array(

      'limit' => 25,

      'page' => $page,

      'conditions' => $conditions

    ));

    $tmpData = $this->paginate('AccountsReceivable');

    $accountsReceivable = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $accountsReceivable[] = array(

          'id'                            => $datas['AccountsReceivable']['id'],

          'name'                          => $datas['AccountsReceivable']['name'],

          'billing_no'                          => $datas['AccountsReceivable']['billing_no'],

          'account_receivable'            => $datas['AccountsReceivable']['account_receivable'],

          'date'                           => $datas['AccountsReceivable']['date'],

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $accountsReceivable,

      'paginator'  => $this->request->params['paging']['AccountsReceivable']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function view($id = null){

    $tmpData = $this->AccountsReceivable->findById($id);

    $tmpData['AccountsReceivable']['date'] = isset($tmpData['AccountsReceivable']['date']) ? fdate($tmpData['AccountsReceivable']['date'],'m/d/Y') : null;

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

    $accountsReceivable = @$this->request->data['AccountsReceivable'];

    if($this->AccountsReceivable->save($accountsReceivable)){

      $response = array(

        'ok'   => true,

        'msg'  => 'Data has been saved.'

      );

      $this->UserLog->addLogs('Accounts Receivable', 'Add',$accountsReceivable['name']);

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


    $accountsReceivable = @$this->request->data['AccountsReceivable'];

    if($this->AccountsReceivable->save($accountsReceivable)){

      $response = array(

        'ok'   => true,

        'msg'  => 'Data has been updated.',

      );

      $this->UserLog->addLogs('Accounts Receivable', 'Edit',$accountsReceivable['name']);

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

    $data = $this->AccountsReceivable->findById($id);

    if($this->AccountsReceivable->hide($id)) {

      $response = array(

        'ok'    => true,

        'msg'   => 'Data has been deleted',

        'data'  => $this->request->data,

      );
      
      $this->UserLog->addLogs('Accounts Receivable', 'Delete',' '.$data['AccountsReceivable']['name']);

      $this->set(array(

        'response'    => $response,

        '_serialize'  => 'response'

      ));

    }

  }


}