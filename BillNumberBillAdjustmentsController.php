<?php

class BillNumberBillAdjustmentsController extends AppController {

  public $layout = null;

  public $uses = array(

    'BillNumberBillAdjustment',

    'UserLog'

  );

  public function beforeFilter() {

    parent::beforeFilter();

    $this->RequestHandler->ext = 'json';

  }

  public function index() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->BillNumberBillAdjustment->recursive = 0;

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND BillNumberBillAdjustment.date = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND BillNumberBillAdjustment.date >= '$start' AND BillNumberBillAdjustment.date <= '$end'";

    }

    $this->paginate = array('BillNumberBillAdjustment' => array(

      'limit' => 25,

      'page' => $page,

      'conditions' => $conditions

    ));

    $tmpData = $this->paginate('BillNumberBillAdjustment');

    $bill = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $bill[] = array(

          'id'              => $datas['BillNumberBillAdjustment']['id'],

          'bill_no'         => $datas['BillNumberBillAdjustment']['bill_no'],

          'amount_due'     => $datas['BillNumberBillAdjustment']['amount_due'],

          'code'            => $datas['BillNumberBillAdjustment']['code'],

          'name'            => $datas['BillNumberBillAdjustment']['consumer_name']

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $bill,

      'paginator'  => $this->request->params['paging']['BillNumberBillAdjustment']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function view($id = null){

    $tmpData = $this->BillNumberBillAdjustment->findById($id);

    // $tmpData['Billing']['date'] = isset($tmpData['Billing']['date']) ? fdate($tmpData['Billing']['date'],'m/d/Y') : null;

    // $tmpData['Billing']['due_date'] = isset($tmpData['Billing']['due_date']) ? fdate($tmpData['Billing']['due_date'],'m/d/Y') : null;

    // $tmpData['Billing']['penalty_date'] = isset($tmpData['Billing']['penalty_date']) ? fdate($tmpData['Billing']['penalty_date'],'m/d/Y') : null;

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

    $adjustment = @$this->request->data['BillAdjustment'];

    // var_dump($adjustment);

    // $bill['date'] = isset($bill['date']) ? fdate($bill['date'],'Y-m-d') : null;

    // $bill['due_date'] = isset($bill['due_date']) ? fdate($bill['due_date'],'Y-m-d') : null;

    // $bill['penalty_date'] = isset($bill['penalty_date']) ? fdate($bill['penalty_date'],'Y-m-d') : null;

    if($this->BillNumberBillAdjustment->save($adjustment)){
      
      // $this->ConsumerLedger->create();

      // $this->ConsumerLedger->save(array(
        
      //   'consumer_id'       => $bill['consumer_id'],
        
      //   'transaction_id'    => $this->Billing->getLastInsertId(),

      //   'date'              => $bill['date'],

      //   'particulars'       => $bill['month'],

      //   'reference'         => $bill['bill_no'],

      //   'previous_reading'  => $bill['previous_reading'],

      //   'current_reading'   => $bill['current_reading'],

      //   'consumption'       => $bill['current_consumption'],

      //   'billing'           => $bill['current_due'],

      //   'collection'        => 0.00,

      //   'type'              => 'BILLING',

      //   'user_id'           => $this->Session->read('Auth.User.id'),

      // ));
      
      $response = array(

        'ok'   => true,

        'msg'  => 'Adjustment has been saved.'

      );

      $this->UserLog->addLogs('Billing Adjustment', 'Add',$adjustment['bill_no']);

    } else {

      $response = array(

        'ok'   => false,

        'msg'  => 'Adjustment could not be save this time.'

      );

    }

    $this->set(array(

      'response'   => $response,

      '_serialize' => 'response',

    ));

  }

  public function edit($id = null) {

    // $bill = @$this->request->data['Billing'];

    // $bill['date'] = isset($bill['date']) ? fdate($bill['date'],'Y-m-d') : null;

    // $bill['due_date'] = isset($bill['due_date']) ? fdate($bill['due_date'],'Y-m-d') : null;

    // $bill['penalty_date'] = isset($bill['penalty_date']) ? fdate($bill['penalty_date'],'Y-m-d') : null;

    $adjustment = @$this->request->data['BillNumberBillAdjustment'];

    if($this->BillNumberBillAdjustment->save($adjustment)){
    
      $response = array(

        'ok'   => true,

        'msg'  => 'Adjustment has been updated.'

      );

      $this->UserLog->addLogs('Billing Adjustment', 'Edit',$adjustment['bill_no']);

    } else {

      $response = array(

        'ok'   => false,

        'msg'  => 'Billing Adjustment could not be save this time.'

      );

    }

    $this->set(array(

      'response'   => $response,

      '_serialize' => 'response'

    ));

  }

  public function delete($id = null){

    if($this->BillNumberBillAdjustment->hide($id)){

      $response = array(

        'ok' => true,

        'msg' => 'Data has been deleted.',

        'data' => $id,

      );

    }

    else {

       $response = array(

        'ok' => false,

        'msg' => 'Data cannnot be deleted this time',

        'data' => $id,

      );

    }

     $this->set(array(

      'response'=>$response,

      '_serialize'=>'response'

    ));

  }

}