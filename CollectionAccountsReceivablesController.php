<?php

class CollectionAccountsReceivablesController extends AppController {

  public $layout = null;

  public $uses = array(

    'CollectionAccountsReceivable',

    'UserLog',

  );

  public function beforeFilter() {

    parent::beforeFilter();

    $this->RequestHandler->ext = 'json';

  }

  public function index() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->CollectionAccountsReceivable->recursive = 0;

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND CollectionAccountsReceivable.date = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND CollectionAccountsReceivable.date >= '$start' AND CollectionAccountsReceivable.date <= '$end'";

    }

    $this->paginate = array('CollectionAccountsReceivable' => array(

      'limit' => 25,

      'page' => $page,

      'conditions' => $conditions

    ));

    $tmpData = $this->paginate('CollectionAccountsReceivable');

    $accountsReceivable = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $accountsReceivable[] = array(

          'id'                            => $datas['CollectionAccountsReceivable']['id'],

          'name'                          => $datas['CollectionAccountsReceivable']['name'],

          'billing_no'                          => $datas['CollectionAccountsReceivable']['billing_no'],

          'account_receivable'            => $datas['CollectionAccountsReceivable']['account_receivable'],

          'date'                           => $datas['CollectionAccountsReceivable']['date'],

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $accountsReceivable,

      'paginator'  => $this->request->params['paging']['CollectionAccountsReceivable']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function view($id = null){

    $tmpData = $this->CollectionAccountsReceivable->findById($id);

    $tmpData['CollectionAccountsReceivable']['date'] = isset($tmpData['CollectionAccountsReceivable']['date']) ? fdate($tmpData['CollectionAccountsReceivable']['date'],'m/d/Y') : null;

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

    $accountsReceivable = @$this->request->data['CollectionAccountsReceivable'];

    if($this->CollectionAccountsReceivable->save($accountsReceivable)){

      $response = array(

        'ok'   => true,

        'msg'  => 'Data has been saved.'

      );

      $this->UserLog->addLogs('Collection Accounts Receivable', 'Add',$accountsReceivable['name']);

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


    $accountsReceivable = @$this->request->data['CollectionAccountsReceivable'];

    if($this->CollectionAccountsReceivable->save($accountsReceivable)){

      $response = array(

        'ok'   => true,

        'msg'  => 'Data has been updated.',

      );

      $this->UserLog->addLogs('Collections Accounts Receivable', 'Edit',$accountsReceivable['name']);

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

    $data = $this->CollectionAccountsReceivable->findById($id);

    if($this->CollectionAccountsReceivable->hide($id)) {

      $response = array(

        'ok'    => true,

        'msg'   => 'Data has been deleted',

        'data'  => $this->request->data,

      );
      
      $this->UserLog->addLogs('Collection Accounts Receivable', 'Delete',' '.$data['CollectionAccountsReceivable']['name']);

      $this->set(array(

        'response'    => $response,

        '_serialize'  => 'response'

      ));

    }

  }


}