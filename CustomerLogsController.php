<?php

App::uses('AppController', 'Controller');

class CustomerLogsController extends AppController {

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

    $conditionPrint = '';

    $conditions['search'] = '';

    // search conditions

    if(isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $search = strtolower($search);

      $conditions['search'] = $search;

      $conditionPrint .= '&search='.$search;

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND CustomerLog.date = '$date'"; 

      $conditionPrint .= '&date='.$date;

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND CustomerLog.date >= '$start' AND CustomerLog.date <= '$end'";

      $conditionPrint .= '&startDate='.$start.'&endDate='.$end;

    }

    $this->paginate = array('CustomerLog'=>array(

      'conditions' => $conditions,

      'limit' => 25,

      'page'  => $page,

      'extra' => array('conditions'=>$conditions)

    ));

    $tmpData = $this->paginate('CustomerLog');

    $logs = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $logs[] = array(

          'id'           => $datas['CustomerLog']['id'],

          'refno'        => $datas['CustomerLog']['refno'],

          'concern'      => $datas['CustomerLog']['concern'],

          'name'         => $datas['CustomerLog']['consumer_name'],
        
          'date'         => fdate($datas['CustomerLog']['date'],'m/d/Y'),

        );

      }

    }

    $response = array(

      'ok'        => true,  

      'data'      => $logs,

      'conditionPrint' => $conditionPrint,

      'paginator' => $this->request->params['paging']['CustomerLog']

    );

    $this->set(array(

      'response'=>$response,

      '_serialize'=>'response'

    ));

  }  

  public function view($id = null){

    $tmpData = $this->CustomerLog->find('first', array(

      'conditions' => array(

        'CustomerLog.visible' => true ,

        'CustomerLog.id'      => $id,

      )

    ));

    $data = $tmpData['CustomerLog'];

    $data['date'] = isset($data['date']) ? fdate($data['date'],'m/d/Y') : null;

    $response = array(

      'ok'   => true,

      'data' => $data,

    );

    $this->loadModel('UserLog');

    $this->UserLog->addLogs('Customer Log', 'view',$data['code']);

    $this->set(array(

      'response'   => $response,

      '_serialize' => 'response'

    ));

  }

  public function add() {

    $main = $this->request->data['CustomerLog'];

    $main['date'] = isset($main['date']) ? fdate($main['date'],'Y-m-d') : null;

    if($this->CustomerLog->save($main)) {

      $response = array(

        'ok'   => true,

        'msg'  => 'Customer Log has been saved.',

        'data' =>$this->request->data

      );

      $this->loadModel('UserLog');

      $this->UserLog->addLogs('Customer Log', 'add',$main['refno']);

    } else {

       $response = array(

        'ok'  =>true,

        'data'=>$this->request->data

      );

    }

    $this->set(array(

      'response'=>$response,

      '_serialize'=>'response'

    ));

  }  

  public function edit($id = null){

    $main = $this->request->data['CustomerLog'];

    $main['date'] = isset($main['date']) ? fdate($main['date'],'Y-m-d') : null;

    if($this->CustomerLog->save($main)) {
 
      $response = array(

        'ok'    => true,

        'msg'  => 'Customer Log has been updated.',

        'data'  => $this->request->data,

      );

      $this->loadModel('UserLog');

      $this->UserLog->addLogs('Customer Log', 'Edit',$main['refno']);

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

    $main = $this->CustomerLog->findById($id);

    if ($this->CustomerLog->hide($id)) {

      $response = array(

        'ok'   => true,

        'msg'  => 'Customer Log has been deleted'

      );

      $this->loadModel('UserLog');

      $this->UserLog->addLogs('Department', 'Delete'.$main['CustomerLog']['refno']);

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