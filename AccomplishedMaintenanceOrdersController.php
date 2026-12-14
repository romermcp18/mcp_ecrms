<?php

App::uses('AppController', 'Controller');

class AccomplishedMaintenanceOrdersController  extends AppController {

  public $layout = null;

  public $components = array('Paginator', 'RequestHandler');

  public function beforeFilter() {

    parent::beforeFilter();

    $this->RequestHandler->ext = 'json';

  }

  public $uses = array(

    'AccomplishedMaintenanceOrder',
    
    'Consumer'
  );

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

      $conditions['date'] = "AND AccomplishedMaintenanceOrder.date_accomplish = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND AccomplishedMaintenanceOrder.date_accomplish >= '$start' AND AccomplishedMaintenanceOrder.date_accomplish <= '$end'";

    }

    $this->paginate = array('AccomplishedMaintenanceOrder'=>array(

      'conditions' => $conditions,

      'limit' => 25,

      'page'  => $page,

      'extra' => array('conditions'=>$conditions)

    ));

    $tmpData = $this->paginate('AccomplishedMaintenanceOrder');

    $mjo = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $mjo[] = array(

          'id'           => $datas['AccomplishedMaintenanceOrder']['id'],

          'mjo_no'       => $datas['AccomplishedMaintenanceOrder']['mjo_no'],

          'code'         => $datas['MaintenanceOrder']['code'],

          'name'         => $datas['MaintenanceOrder']['consumer_name'],

          'description'  => $datas['MaintenanceOrder']['description'],

          'date'         => fdate($datas['AccomplishedMaintenanceOrder']['date_accomplish'],'m/d/Y').' '.$datas['AccomplishedMaintenanceOrder']['time_accomplish']

        );

      }

    }

    $response = array(

      'ok'        => true,  

      'data'      => $mjo,

      'paginator' => $this->request->params['paging']['AccomplishedMaintenanceOrder']

    );

    $this->set(array(

      'response'=>$response,

      '_serialize'=>'response'

    ));

  }  

  public function view($id = null){

    $tmpData = $this->AccomplishedMaintenanceOrder->find('first', array(

      'contain' => array(

        'MeterSize',

      ),
      
      'conditions' => array(

        'AccomplishedMaintenanceOrder.visible' => true ,

        'AccomplishedMaintenanceOrder.id'      => $id,

      )

    ));

    $tmpData['AccomplishedMaintenanceOrder']['date_accomplish'] = isset($tmpData['AccomplishedMaintenanceOrder']['date_accomplish']) ? fdate($tmpData['AccomplishedMaintenanceOrder']['date_accomplish'],'m/d/Y') : null;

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

    $main = $this->request->data['AccomplishedMaintenanceOrder'];

    // var_dump($main);

    $main['date_accomplish'] = isset($main['date_accomplish']) ? fdate($main['date_accomplish'],'Y-m-d') : null;

    $code = $main['code'];

    $meter_size_id = isset($main['meter_size_id']) ? $main['meter_size_id']:null;

    $meter_no = isset($main['meter_no']) ? $main['meter_no']:null;

    $brand = isset($main['brand']) ? $main['brand']:null;

    $initial = isset($main['initial_reading']) ? $main['initial_reading']:null;

    if($this->AccomplishedMaintenanceOrder->save($main)) {

      if($meter_no != '' || $meter_no !=null){

        $this->Consumer->query("

          UPDATE 

            consumers

          SET 
          
            meter_size_id = '$meter_size_id', meter_no = '$meter_no', brand = '$brand', initial_reading = '$initial'

          WHERE 
          
            code = '$code'  

        ");

      }

      $response = array(

        'ok'   => true,

        'msg'  => 'Accomplished Maintenance Order Log has been saved.',

        'data' =>$this->request->data

      );

      $this->loadModel('UserLog');

      $this->UserLog->addLogs('Accomplished Maintenance Order', 'Add',$main['mjo_no']);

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

    $main = $this->request->data['AccomplishedMaintenanceOrder'];

    $main['date_accomplish'] = isset($main['date_accomplish']) ? fdate($main['date_accomplish'],'Y-m-d') : null;

    $code = $main['code'];

    $meter_size_id = isset($main['meter_size_id']) ? $main['meter_size_id']:null;

    $meter_no = isset($main['meter_no']) ? $main['meter_no']:null;

    $brand = isset($main['brand']) ? $main['brand']:null;

    $initial = isset($main['initial_reading']) ? $main['initial_reading']:null;

    if($this->AccomplishedMaintenanceOrder->save($main)) {

      if($meter_no != '' || $meter_no !=null){

        $this->Consumer->query("

          UPDATE 

            consumers

          SET 
          
            meter_size_id = '$meter_size_id', meter_no = '$meter_no', brand = '$brand', initial_reading = '$initial'

          WHERE 
          
            code = '$code'  

        ");

      }
 
      $response = array(

        'ok'    => true,

        'msg'  => 'Accomplished Maintenance Order has been updated.',

        'data'  => $this->request->data,

      );

      $this->loadModel('UserLog');

      $this->UserLog->addLogs('Accomplished Maintenance Order', 'Edit',$main['mjo_no']);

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

    $main = $this->AccomplishedMaintenanceOrder->findById($id);

    if ($this->AccomplishedMaintenanceOrder->hide($id)) {

      $response = array(

        'ok'   => true,

        'msg'  => 'Accomplished Maintenance Order has been deleted'

      );

      $this->loadModel('UserLog');

      $this->UserLog->addLogs('Accomplished Maintenance Order', 'Delete',$main['AccomplishedMaintenanceOrder']['mjo_no']);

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