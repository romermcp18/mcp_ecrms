<?php

App::uses('AppController', 'Controller');

class ChangeOrController extends AppController {

  public $layout = null;

  public $components = array('Paginator', 'RequestHandler');

  public $uses = array(
    
    'ChangeOr',

    'Collection',

    'CollectionSub',

    'ConsumerLedger',

    'Billing'

  );
  
  public function beforeFilter() {

    parent::beforeFilter();

    $this->RequestHandler->ext = 'json';

  }

  public function index(){

    // default page 1

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;
    
    // default conditions

    $conditions = array();

    $conditions['search'] = '';

    // search conditions

    if(isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $search = strtolower($search);

      $conditions['search'] = $search;

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND ChangeOr.date = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND ChangeOr.date >= '$start' AND ChangeOr.date <= '$end'";

    }

    $this->paginate = array('ChangeOr'=>array(

      'conditions' => $conditions,

      'limit' => 25,

      'page'  => $page,

      'extra' => array('conditions'=>$conditions)

    ));

    $tmpData = $this->paginate('ChangeOr');

    $ors = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $ors[] = array(

          'id'           => $datas['ChangeOr']['id'],

          'or_no'        => $datas['ChangeOr']['or_no'],

          'or_no_old'    => $datas['ChangeOr']['or_no_old'],

          'code'         => $datas['ChangeOr']['code'],

          'name'         => $datas['ChangeOr']['consumer_name'],

          'remarks'      => $datas['ChangeOr']['remarks'],

          'date'         => fdate($datas['ChangeOr']['date'],'m/d/Y')

        );

      }

    }

    $response = array(

      'ok'        => true,  

      'data'      => $ors,

      'paginator' => $this->request->params['paging']['ChangeOr']

    );

    $this->set(array(

      'response'=>$response,

      '_serialize'=>'response'

    ));

  }  

  public function view($id = null){

    $tmpData = $this->ChangeOr->find('first', array(

      'conditions' => array(

        'ChangeOr.visible' => true ,

        'ChangeOr.id'      => $id,

      )

    ));

    $tmpData['ChangeOr']['date'] = isset($tmpData['ChangeOr']['date']) ? fdate($tmpData['ChangeOr']['date'],'m/d/Y') : null;

    $tmpData['ChangeOr']['date_paid'] = isset($tmpData['ChangeOr']['date_paid']) ? fdate($tmpData['ChangeOr']['date_paid'],'m/d/Y') : null;

    $tmpData['ChangeOr']['collection_id_old'] = $tmpData['ChangeOr']['collection_id'];

    $tmpData['ChangeOr']['new_or_no'] = isset($tmpData['ChangeOr']['or_no']) ? $tmpData['ChangeOr']['or_no'] : null;

    $tmpData['ChangeOr']['or_no'] = isset($tmpData['ChangeOr']['or_no_old']) ? $tmpData['ChangeOr']['or_no_old'] : null;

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

    $main = $this->request->data['ChangeOr'];

    $main['or_no_old'] = $main['or_no'];

    $main['or_no'] = $main['new_or_no'];
    
    $main['date'] = isset($main['date']) ? fdate($main['date'],'Y-m-d') : null;

    $main['date_paid'] = isset($main['date_paid']) ? fdate($main['date_paid'],'Y-m-d') : null;

    if($this->ChangeOr->save($main)) {

      $or = @$main['or_no'];

      $collection_id = @$main['collection_id'];

      $this->Collection->query("

        UPDATE

          collections as Collection

        SET

          Collection.or_no = '$or'

        WHERE

          Collection.id = $collection_id

      ");

      $this->ConsumerLedger->query("

        UPDATE

          consumer_ledgers as ConsumerLedger

        SET

          ConsumerLedger.reference = '$or'

        WHERE

          ConsumerLedger.transaction_id = $collection_id AND

          ConsumerLedger.type = 'COLLECTION'

      ");

      $response = array(

        'ok'   => true,

        'msg'  => 'Cancel Or has been saved.',

        'data' =>$this->request->data

      );

      $this->loadModel('UserLog');

      $this->UserLog->addLogs('Cancel Or', 'Add',$main['or_no']);

    } else {

       $response = array(

        'ok'  => true,

        'data' => $this->request->data

      );

    }

    $this->set(array(

      'response'=>$response,

      '_serialize'=>'response'

    ));

  }  

  public function edit($id = null){

    $main = $this->request->data['ChangeOr'];

    $main['or_no_old'] = $main['or_no'];

    $main['or_no'] = $main['new_or_no'];

    $main['date'] = isset($main['date']) ? fdate($main['date'],'Y-m-d') : null;

    $main['date_paid'] = isset($main['date_paid']) ? fdate($main['date_paid'],'Y-m-d') : null;

    if($this->ChangeOr->save($main)) {

      $this->Collection->create();

      $this->Collection->save(array(
          
        'id' => $main['collection_id'],

        'or_no' => $main['or_no']

      ));

      $response = array(

        'ok'    => true,

        'msg'  => 'Cancel Or has been updated.',

        'data'  => $this->request->data,

      );

      $this->loadModel('UserLog');

      $this->UserLog->addLogs('ChangeOr', 'Edit',$main['or_no']);

    } else {

      $response = array(

        'ok'    => true,

        'msg'   => 'Cannot update',

        'data'  => $this->request->data,

      );

    }

    $this->set(array(

      'response'    => $response,

      '_serialize'  => 'response'

    ));

  }

  public function delete($id = null) {

    $main = $this->ChangeOr->findById($id);

    if ($this->ChangeOr->hide($id)) {

      $response = array(

        'ok'   => true,

        'msg'  => 'Cancel Or has been deleted'

      );

      $this->loadModel('UserLog');

      $this->UserLog->addLogs('Cancel Or', 'Delete'.$main['ChangeOr']['or_no']);

    } else {

      $response = array(

        'ok'  => false,

        'msg' => 'Data cannot be deleted this time.'

      );

    }

    $this->set(array(

      'response'   => $response,

      '_serialize' => 'response',

    ));

  }

}