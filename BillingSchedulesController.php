<?php

class BillingSchedulesController extends AppController {

  public $layout = null;

  public $uses = array(

    'BillingSchedule',

    'UserLog',

    'Reading',

    'BillingAdditionalFee'

  );

  public function beforeFilter() {

    parent::beforeFilter();

    $this->RequestHandler->ext = 'json';

  }

  public function index() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->BillingSchedule->recursive = 0;

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND BillingSchedule.date = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND BillingSchedule.date >= '$start' AND BillingSchedule.date <= '$end'";

    }

    $this->paginate = array('BillingSchedule' => array(

      'limit' => 25,

      'page' => $page,

      'conditions' => $conditions

    ));

    $tmpData = $this->paginate('BillingSchedule');

    $billingSchedule = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $billingSchedule[] = array(

          'id'              => $datas['BillingSchedule']['id'],

          'reading_bill_no' => $datas['BillingSchedule']['reading_bill_no'],

          'consumer_name'   => $datas['BillingSchedule']['consumer_name'],

          'code'            => $datas['BillingSchedule']['code'],

          'date'            => fdate($datas['BillingSchedule']['date'],'m/d/Y'),

          'status'          => is_null($datas['BillingSchedule']['payment_id']) ? false : true,

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $billingSchedule,

      'paginator'  => $this->request->params['paging']['BillingSchedule']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function view($id = null){

    $conditions = array();

    $conditions['BillingSchedule.id'] = $id;

    $conditions['BillingSchedule.visible'] = true;
            
    $tmpData = $this->BillingSchedule->find('first',array(

      'contain' => array(

        'Reading' => array('bill_no'),

      ),
              
      'conditions' => $conditions

    ));

    $additionalfee = $this->BillingAdditionalFee->find('all',array(
              
      'conditions' => array(
 
        'BillingAdditionalFee.visible' => true,
 
        'BillingAdditionalFee.billing_id' => $id

      ),
 
    )); 

    $tmpData['BillingSchedule']['date'] = isset($tmpData['BillingSchedule']['date']) ? fdate($tmpData['BillingSchedule']['date'],'m/d/Y') : null;

    $tmpData['BillingAdditionalFee'] = !empty($additionalfee) ? Set::extract('{}.BillingAdditionalFee',$additionalfee) : array();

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

    $billingSchedule = @$this->request->data['BillingSchedule'];

    $additional = $this->request->data['BillingAdditionalFee'];

    if($this->BillingSchedule->save($billingSchedule)){

      if(!empty($additional)){

        foreach ($additional as $key => $value) {

          $additional[$key]['billing_id'] = $this->BillingSchedule->getLastInsertId();

        }

        $this->BillingAdditionalFee->saveMany($additional);

      }

      $response = array(

        'ok'   => true,

        'msg'  => 'Data has been saved.'

      );

      $this->UserLog->addLogs('Billing Schedule', 'Add',$billingSchedule['reading_bill_no']);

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


    $billingSchedule = @$this->request->data['BillingSchedule'];

    if($this->BillingSchedule->save($billingSchedule)){

      $response = array(

        'ok'   => true,

        'msg'  => 'Data has been updated.',

      );

      $this->UserLog->addLogs('Billing Schedule', 'Edit',$billingSchedule['reading_bill_no']);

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

    $data = $this->BillingSchedule->findById($id);

    if($this->BillingSchedule->hide($id)) {

      $response = array(

        'ok'    => true,

        'msg'   => 'Data has been deleted',

        'data'  => $this->request->data,

      );
      
      $this->UserLog->addLogs('Billing Schedule', 'Delete',' '.$data['BillingSchedule']['reading_bill_no']);

      $this->set(array(

        'response'    => $response,

        '_serialize'  => 'response'

      ));

    }

  }


}