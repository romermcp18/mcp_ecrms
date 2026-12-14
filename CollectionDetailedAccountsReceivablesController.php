<?php

class CollectionDetailedAccountsReceivablesController extends AppController {

  public $layout = null;

  public $uses = array(

    'CollectionDetailedAccountsReceivable',

    'UserLog',

  );

  public function beforeFilter() {

    parent::beforeFilter();

    $this->RequestHandler->ext = 'json';

  }

  public function index() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->CollectionDetailedAccountsReceivable->recursive = 0;

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND CollectionDetailedAccountsReceivable.date = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND CollectionDetailedAccountsReceivable.date >= '$start' AND CollectionDetailedAccountsReceivable.date <= '$end'";

    }

    $this->paginate = array('CollectionDetailedAccountsReceivable' => array(

      'limit' => 25,

      'page' => $page,

      'conditions' => $conditions

    ));

    $tmpData = $this->paginate('CollectionDetailedAccountsReceivable');

    $accountsReceivable = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $accountsReceivable[] = array(

          'id'                            => $datas['CollectionDetailedAccountsReceivable']['id'],

          'name'                          => $datas['CollectionDetailedAccountsReceivable']['name'],

          'billing_no'                          => $datas['CollectionDetailedAccountsReceivable']['billing_no'],

          'account_receivable'            => $datas['CollectionDetailedAccountsReceivable']['account_receivable'],

          'date'                           => $datas['CollectionDetailedAccountsReceivable']['date'],

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $accountsReceivable,

      'paginator'  => $this->request->params['paging']['CollectionDetailedAccountsReceivable']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function view($id = null){

    $tmpData = $this->CollectionDetailedAccountsReceivable->findById($id);

    $tmpData['CollectionDetailedAccountsReceivable']['date'] = isset($tmpData['CollectionDetailedAccountsReceivable']['date']) ? fdate($tmpData['CollectionDetailedAccountsReceivable']['date'],'m/d/Y') : null;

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

    $accountsReceivable = @$this->request->data['CollectionDetailedAccountsReceivable'];

    if($this->CollectionDetailedAccountsReceivable->save($accountsReceivable)){

      $response = array(

        'ok'   => true,

        'msg'  => 'Data has been saved.'

      );

      $this->UserLog->addLogs('Collection Detailed Accounts Receivable', 'Add',$accountsReceivable['name']);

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


    $accountsReceivable = @$this->request->data['CollectionDetailedAccountsReceivable'];

    if($this->CollectionDetailedAccountsReceivable->save($accountsReceivable)){

      $response = array(

        'ok'   => true,

        'msg'  => 'Data has been updated.',

      );

      $this->UserLog->addLogs('Collections Detailed Accounts Receivable', 'Edit',$accountsReceivable['name']);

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

    $data = $this->CollectionDetailedAccountsReceivable->findById($id);

    if($this->CollectionDetailedAccountsReceivable->hide($id)) {

      $response = array(

        'ok'    => true,

        'msg'   => 'Data has been deleted',

        'data'  => $this->request->data,

      );
      
      $this->UserLog->addLogs('Collection Detailed Accounts Receivable', 'Delete',' '.$data['CollectionDetailedAccountsReceivable']['name']);

      $this->set(array(

        'response'    => $response,

        '_serialize'  => 'response'

      ));

    }

  }


}