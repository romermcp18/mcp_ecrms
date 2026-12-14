<?php

class CollectionManageCollectionsController extends AppController {

  public $layout = null;

  public $uses = array(

    'CollectionManageCollection',

    'UserLog',

  );

  public function beforeFilter() {

    parent::beforeFilter();

    $this->RequestHandler->ext = 'json';

  }

  public function index() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->CollectionManageCollection->recursive = 0;

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND CollectionManageCollection.date = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND CollectionManageCollection.date >= '$start' AND CollectionManageCollection.date <= '$end'";

    }

    $this->paginate = array('CollectionManageCollection' => array(

      'limit' => 25,

      'page' => $page,

      'conditions' => $conditions

    ));

    $tmpData = $this->paginate('CollectionManageCollection');

    $CollectionManageCollection = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $CollectionManageCollection[] = array(

          'id'                            => $datas['CollectionManageCollection']['id'],

          'name'                          => $datas['CollectionManageCollection']['name'],

          'billing_no'                          => $datas['CollectionManageCollection']['billing_no'],

          'account_receivable'            => $datas['CollectionManageCollection']['account_receivable'],

          'date'                           => $datas['CollectionManageCollection']['date'],

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $CollectionManageCollection,

      'paginator'  => $this->request->params['paging']['CollectionManageCollection']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function view($id = null){

    $tmpData = $this->CollectionManageCollection->findById($id);

    $tmpData['CollectionManageCollection']['date'] = isset($tmpData['CollectionManageCollection']['date']) ? fdate($tmpData['CollectionManageCollection']['date'],'m/d/Y') : null;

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

    $CollectionManageCollection = @$this->request->data['CollectionManageCollection'];

    if($this->CollectionManageCollection->save($CollectionManageCollection)){

      $response = array(

        'ok'   => true,

        'msg'  => 'Data has been saved.'

      );

      $this->UserLog->addLogs('Manage Collection', 'Add',$CollectionManageCollection['name']);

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


    $CollectionManageCollection = @$this->request->data['CollectionManageCollection'];

    if($this->CollectionManageCollection->save($CollectionManageCollection)){

      $response = array(

        'ok'   => true,

        'msg'  => 'Data has been updated.',

      );

      $this->UserLog->addLogs('Manage Collection', 'Edit',$CollectionManageCollection['name']);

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

    $data = $this->CollectionManageCollection->findById($id);

    if($this->CollectionManageCollection->hide($id)) {

      $response = array(

        'ok'    => true,

        'msg'   => 'Data has been deleted',

        'data'  => $this->request->data,

      );
      
      $this->UserLog->addLogs('Manage Collection', 'Delete',' '.$data['CollectionManageCollection']['name']);

      $this->set(array(

        'response'    => $response,

        '_serialize'  => 'response'

      ));

    }

  }


}