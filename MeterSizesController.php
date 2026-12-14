<?php
App::uses('AppController', 'Controller');

class MeterSizesController extends AppController {

  public function beforeFilter() {

    parent::beforeFilter();

    $this->RequestHandler->ext = 'json';

  }

  public function index(){

    //with pagination
    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $conditions['search'] = '';

    if(isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $search = strtolower($search);

      $conditions['search'] = $search;

    }

    $this->paginate = array('MeterSize'=>array(

      'limit'   => 25,

      'page'    => $page,

      'extra'   => array('conditions'=>$conditions),

    ));

    $tmpData = $this->paginate('MeterSize');

    //transform data

    foreach ($tmpData as $meter_size) {

      $meter_sizes_array[]=array(

        'id'             => $meter_size['MeterSize']['id'],

        'size'     => properCase($meter_size['MeterSize']['size']),

      );

    }

    $response = array(

        'ok'=>true,

        'msg'=>'index',

        'data'=>@$meter_sizes_array,

        'paginator'=>$this->request->params['paging']['MeterSize']

      );

    $this->set(array(

      'response'=>$response,

      '_serialize'=>'response'

    ));
   
  }

  public function add(){

    $meter_size = $this->request->data['MeterSize'];

    $response = $this->MeterSize->validSave($meter_size);

    $this->set(array(

      'response'=>$response,

      '_serialize'=>'response'

    ));

  }

  public function view($id = null){

    $data = $this->MeterSize->find('first', array(


      'conditions' => array(

        'MeterSize.id' => $id,

      )

    ));

    $response = array(

      'ok' => true,

      'msg' => 'view',

      'data' => $data

    );

    $this->set(array(

      'response'=>$response,

      '_serialize'=>'response'

    ));

  }

  public function edit($id = null){

    $meter = $this->request->data['MeterSize'];

    $valid = $this->MeterSize->validSave($meter);

    if ($valid['ok']){

      $response = array(

        'ok'=>true,

        'msg'=>'Meter size has been updated.',

        'data'=>$this->request->data,

      );

    } 

    else {

      $response = array(

        'ok'=>false,

        'msg'=>'Meter size cannot be updated this time.',

        'data'=>$this->request->data,

      );

    }

    $this->set(array(

      'response'=>$response,

      '_serialize'=>'response'

    ));

  }

  public function delete($id = null){

    if($this->MeterSize->hide($id)){

      $response = array(

        'ok' => true,

        'msg' => 'deleted',

        'data' => $id,

      );

    }

    else {

       $response = array(

        'ok' => false,

        'msg' => 'not deleted',

        'data' => $id,

      );

    }

     $this->set(array(

      'response'=>$response,

      '_serialize'=>'response'

    ));

  }

}

?>
