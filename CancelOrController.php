<?php

App::uses('AppController', 'Controller');

class CancelOrController extends AppController {

  public $layout = null;

  public $components = array('Paginator', 'RequestHandler');

  public $uses = array(
    
    'CancelOr',

    'Collection',

    'CollectionSub',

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

      $conditions['date'] = "AND CancelOr.date = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND CancelOr.date >= '$start' AND CancelOr.date <= '$end'";

    }

    $this->paginate = array('CancelOr'=>array(

      'conditions' => $conditions,

      'limit' => 25,

      'page'  => $page,

      'extra' => array('conditions'=>$conditions)

    ));

    $tmpData = $this->paginate('CancelOr');

    $ors = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $ors[] = array(

          'id'           => $datas['CancelOr']['id'],

          'or_no'        => $datas['CancelOr']['or_no'],

          'code'         => $datas['CancelOr']['code'],

          'name'         => $datas['CancelOr']['consumer_name'],

          'remarks'      => $datas['CancelOr']['remarks'],

          'date'         => fdate($datas['CancelOr']['date'],'m/d/Y')

        );

      }

    }

    $response = array(

      'ok'        => true,  

      'data'      => $ors,

      'paginator' => $this->request->params['paging']['CancelOr']

    );

    $this->set(array(

      'response'=>$response,

      '_serialize'=>'response'

    ));

  }  

  public function view($id = null){

    $tmpData = $this->CancelOr->find('first', array(

      'conditions' => array(

        'CancelOr.visible' => true ,

        'CancelOr.id'      => $id,

      )

    ));

    $tmpData['CancelOr']['date'] = isset($tmpData['CancelOr']['date']) ? fdate($tmpData['CancelOr']['date'],'m/d/Y') : null;

    $tmpData['CancelOr']['date_paid'] = isset($tmpData['CancelOr']['date_paid']) ? fdate($tmpData['CancelOr']['date_paid'],'m/d/Y') : null;

    $tmpData['CancelOr']['collection_id_old'] = $tmpData['CancelOr']['collection_id'];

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

    $main = $this->request->data['CancelOr'];

    $main['date'] = isset($main['date']) ? fdate($main['date'],'Y-m-d') : null;

    $main['date_paid'] = isset($main['date_paid']) ? fdate($main['date_paid'],'Y-m-d') : null;

    if($this->CancelOr->save($main)) {

      $this->Collection->create();

      $this->Collection->save(array(
          
        'id' => $main['collection_id'],

        'cancelled' => true

      ));
    
      $sub = $this->CollectionSub->find('all',array(
                
        'conditions' => array(

          'CollectionSub.visible' => true,
   
          'CollectionSub.collection_id' => $main['collection_id']

        ),
   
      ));

      if(!empty($sub)){

        foreach ($sub as $key => $value) {

          $this->Billing->updateAll(

            array('Billing.paid' => 0),

            array('Billing.id' => $value['CollectionSub']['billing_id'])

          );

        }

      }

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

    $main = $this->request->data['CancelOr'];

    $main['date'] = isset($main['date']) ? fdate($main['date'],'Y-m-d') : null;

    $main['date_paid'] = isset($main['date_paid']) ? fdate($main['date_paid'],'Y-m-d') : null;

    if($this->CancelOr->save($main)) {
      
      $this->Collection->updateAll(

        array('Collection.cancelled' => 0),

        array('Collection.id' => $main['collection_id_old'])

      );

      $this->Collection->create();

      $this->Collection->save(array(
          
        'id' => $main['collection_id'],

        'cancelled' => true

      ));

      $response = array(

        'ok'    => true,

        'msg'  => 'Cancel Or has been updated.',

        'data'  => $this->request->data,

      );

      $this->loadModel('UserLog');

      $this->UserLog->addLogs('CancelOr', 'Edit',$main['or_no']);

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

    $main = $this->CancelOr->findById($id);

    if ($this->CancelOr->hide($id)) {

      $this->Collection->create();

      $this->Collection->save(array(
          
        'id' => $main['CancelOr']['collection_id'],

        'cancelled' => false

      ));
      
      $sub = $this->CollectionSub->find('all',array(
                
        'conditions' => array(

          'CollectionSub.visible' => true,
   
          'CollectionSub.collection_id' => $main['CancelOr']['collection_id']

        ),
   
      ));

      if(!empty($sub)){

        foreach ($sub as $key => $value) {

          $this->Billing->updateAll(

            array('Billing.paid' => 2),

            array('Billing.id' => $value['CollectionSub']['billing_id'])

          );

        }

      }

      $response = array(

        'ok'   => true,

        'msg'  => 'Cancel Or has been deleted'

      );

      $this->loadModel('UserLog');

      $this->UserLog->addLogs('Cancel Or', 'Delete'.$main['CancelOr']['or_no']);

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