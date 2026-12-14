<?php

App::uses('AppController', 'Controller');

class  MaintenanceOrdersController  extends AppController {

  public $layout = null;

  public $components = array('Paginator', 'RequestHandler');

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

      $conditions['date'] = "AND MaintenanceOrder.date_requested = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND MaintenanceOrder.date_requested >= '$start' AND MaintenanceOrder.date_requested <= '$end'";

    }

    $this->paginate = array('MaintenanceOrder'=>array(

      'conditions' => $conditions,

      'limit' => 25,

      'page'  => $page,

      'extra' => array('conditions'=>$conditions)

    ));

    $tmpData = $this->paginate('MaintenanceOrder');

    $mjo = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $mjo[] = array(

          'id'           => $datas['MaintenanceOrder']['id'],

          'mjo_no'       => $datas['MaintenanceOrder']['mjo_no'],

          'code'         => $datas['MaintenanceOrder']['code'],

          'name'         => $datas['MaintenanceOrder']['consumer_name'],

          'description'  => $datas['MaintenanceOrder']['description'],

          'date'         => fdate($datas['MaintenanceOrder']['date_requested'],'m/d/Y').' '.$datas['MaintenanceOrder']['time_requested']

        );

      }

    }

    $response = array(

      'ok'        => true,  

      'data'      => $mjo,

      'paginator' => $this->request->params['paging']['MaintenanceOrder']

    );

    $this->set(array(

      'response'=>$response,

      '_serialize'=>'response'

    ));

  }  

  public function view($id = null){

    $tmpData = $this->MaintenanceOrder->find('first', array(

      'conditions' => array(

        'MaintenanceOrder.visible' => true ,

        'MaintenanceOrder.id'      => $id,

      )

    ));

    $tmpData['MaintenanceOrder']['date_requested'] = isset($tmpData['MaintenanceOrder']['date_requested']) ? fdate($tmpData['MaintenanceOrder']['date_requested'],'m/d/Y') : null;

    $tmpData['MaintenanceOrder']['date_accomplish'] = isset($tmpData['MaintenanceOrder']['date_accomplish']) ? fdate($tmpData['MaintenanceOrder']['date_accomplish'],'m/d/Y') : null;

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

    $main = $this->request->data['MaintenanceOrder'];

    $main['date_requested'] = isset($main['date_requested']) ? fdate($main['date_requested'],'Y-m-d') : null;

    $main['date_accomplish'] = isset($main['date_accomplish']) ? fdate($main['date_accomplish'],'Y-m-d') : null;

    if($this->MaintenanceOrder->save($main)) {

      $response = array(

        'ok'   => true,

        'msg'  => 'Maintenance Order Log has been saved.',

        'data' =>$this->request->data

      );

      $this->loadModel('UserLog');

      $this->UserLog->addLogs('Maintenance Order', 'Add',$main['mjo_no']);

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

    $main = $this->request->data['MaintenanceOrder'];

    $main['date_requested'] = isset($main['date_requested']) ? fdate($main['date_requested'],'Y-m-d') : null;

    $main['date_accomplish'] = isset($main['date_accomplish']) ? fdate($main['date_accomplish'],'Y-m-d') : null;

    if($this->MaintenanceOrder->save($main)) {
 
      $response = array(

        'ok'    => true,

        'msg'  => 'Maintenance Order has been updated.',

        'data'  => $this->request->data,

      );

      $this->loadModel('UserLog');

      $this->UserLog->addLogs('Maintenance Order', 'Edit',$main['mjo_no']);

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

    $main = $this->MaintenanceOrder->findById($id);

    if ($this->MaintenanceOrder->hide($id)) {

      $response = array(

        'ok'   => true,

        'msg'  => 'Maintenance Order has been deleted'

      );

      $this->loadModel('UserLog');

      $this->UserLog->addLogs('Maintenance Order', 'Delete'.$main['MaintenanceOrder']['mjo_no']);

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