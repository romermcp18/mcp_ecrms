<?php

class CollectionsManagementsController extends AppController {

  public $layout = null;

  public $uses = array(

    'CollectionsManagement',

    'UserLog',

  );

  public function beforeFilter() {

    parent::beforeFilter();

    $this->RequestHandler->ext = 'json';

  }

  public function index() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->CollectionsManagement->recursive = 0;

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND CollectionsManagement.date = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND CollectionsManagement.date >= '$start' AND CollectionsManagement.date <= '$end'";

    }

    $this->paginate = array('CollectionsManagement' => array(

      'limit' => 25,

      'page' => $page,

      'conditions' => $conditions

    ));

    $tmpData = $this->paginate('CollectionsManagement');

    $collections = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $collections[] = array(

          'id'                            => $datas['CollectionsManagement']['id'],

          'name'                          => $datas['CollectionsManagement']['name'],

          'billing_no'                          => $datas['CollectionsManagement']['billing_no'],

          'account_receivable'            => $datas['CollectionsManagement']['account_receivable'],

          'date'                           => $datas['CollectionsManagement']['date'],

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $collections,

      'paginator'  => $this->request->params['paging']['CollectionsManagement']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function view($id = null){

    $tmpData = $this->CollectionsManagement->findById($id);

    $tmpData['CollectionsManagement']['date'] = isset($tmpData['CollectionsManagement']['date']) ? fdate($tmpData['CollectionsManagement']['date'],'m/d/Y') : null;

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

    $collections = @$this->request->data['CollectionsManagement'];

    if($this->CollectionsManagement->save($collections)){

      $response = array(

        'ok'   => true,

        'msg'  => 'Data has been saved.'

      );

      $this->UserLog->addLogs('Collections Management', 'Add',$collections['name']);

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


    $collections = @$this->request->data['CollectionsManagement'];

    if($this->CollectionsManagement->save($collections)){

      $response = array(

        'ok'   => true,

        'msg'  => 'Data has been updated.',

      );

      $this->UserLog->addLogs('Collections Management', 'Edit',$collections['name']);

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

    $data = $this->CollectionsManagement->findById($id);

    if($this->CollectionsManagement->hide($id)) {

      $response = array(

        'ok'    => true,

        'msg'   => 'Data has been deleted',

        'data'  => $this->request->data,

      );
      
      $this->UserLog->addLogs('Collections Management', 'Delete',' '.$data['CollectionsManagement']['name']);

      $this->set(array(

        'response'    => $response,

        '_serialize'  => 'response'

      ));

    }

  }


}