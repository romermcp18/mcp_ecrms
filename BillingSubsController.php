<?php

class BillingSubsController extends AppController {

  public $layout = null;

  public $uses = array(

    'Billing',

    'UserLog',

    'ConsumerLedger',

    'Consumer',

    'WaterRate'

  );

  public function beforeFilter() {

    parent::beforeFilter();

    $this->RequestHandler->ext = 'json';

  }

  public function index() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->Billing->recursive = 0;

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['zone_id'] = '';

    if (isset($this->request->query['zone_id'])) {

      $zone_id = $this->request->query['zone_id'];

      $conditions['zone_id'] = "AND Consumer.zone_id = '$zone_id'"; 

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND Billing.date = '$date'"; 

    }else{

      $date = date('Y-m-d');

      $conditions['date'] = "AND Billing.date = '$date'"; 

    }    

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND Billing.date >= '$start' AND Billing.date <= '$end'";

    }

    $this->paginate = array('Billing' => array(

      'limit' => 25,

      'page' => $page,

      'conditions' => $conditions

    ));

    $tmpData = $this->paginate('Billing');

    $bill = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $bill[] = array(

          'id'              => $datas['Billing']['id'],

          'bill_no'         => $datas['Billing']['bill_no'],

          'month'           => $datas['Billing']['month'],

          'due_date'        => fdate($datas['Billing']['due_date'],'m/d/Y'),

          'current_due'     => $datas['Billing']['current_due'],

          'code'            => $datas['Consumer']['code'],

          'name'            => $datas[0]['full_name']

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $bill,

      'total'      => $this->Billing->getTotal($conditions),

      'paginator'  => $this->request->params['paging']['Billing']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function view($id = null){

    $tmpData = $this->Billing->findById($id);

    $tmpData['Billing']['date'] = isset($tmpData['Billing']['date']) ? fdate($tmpData['Billing']['date'],'m/d/Y') : null;

    $tmpData['Billing']['due_date'] = isset($tmpData['Billing']['due_date']) ? fdate($tmpData['Billing']['due_date'],'m/d/Y') : null;

    $tmpData['Billing']['penalty_date'] = isset($tmpData['Billing']['penalty_date']) ? fdate($tmpData['Billing']['penalty_date'],'m/d/Y') : null;

    $consumer = $this->Consumer->find('first',array(

      'contain' => array(

        'Classification'

      ),

      'conditions' => array(

        'Consumer.id' => $tmpData['Billing']['consumer_id']

      )
    
    ));

    $rates = $this->WaterRate->find('first',array(

      'conditions' => array(

        'WaterRate.visible' => true,

        'WaterRate.classification_id' => @$consumer['Consumer']['classification_id']

      ),

    ));
      
    $tmpData['rates'] = @$rates['WaterRate'];
      
    $tmpData['Billing']['meter_size_id'] = @@$consumer['Consumer']['meter_size_id'];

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

    $bill = @$this->request->data['Billing'];

    $billSub = @$this->request->data['BillingSub'];

    $bill['date'] = isset($bill['date']) ? fdate($bill['date'],'Y-m-d') : null;

    $bill['due_date'] = isset($bill['due_date']) ? fdate($bill['due_date'],'Y-m-d') : null;

    $bill['penalty_date'] = isset($bill['penalty_date']) ? fdate($bill['penalty_date'],'Y-m-d') : null;

    if(!empty($billSub)){

      foreach ($billSub as $key => $value) {
        
        if($value['selected']){

          $value['bill_no'] = rand(0,1000000);

          $value['date'] = $bill['date'];

          $value['due_date'] = $bill['due_date'];

          $value['penalty_date'] = $bill['penalty_date'];

          $value['month'] = $bill['month'];

          $this->Billing->create();
          
          if($this->Billing->save($value)){
        
            $this->ConsumerLedger->create();

            $this->ConsumerLedger->save(array(
              
              'consumer_id'       => $value['consumer_id'],
              
              'transaction_id'    => $this->Billing->getLastInsertId(),

              'date'              => $bill['date'],

              'particulars'       => $bill['month'],

              'reference'         => $bill['bill_no'],

              'previous_reading'  => @$value['previous_reading'],

              'current_reading'   => @$value['current_reading'],

              'consumption'       => @$value['current_consumption'],

              'billing'           => @$value['current_due'],

              'collection'        => 0.00,

              'type'              => 'BILLING',

              'user_id'           => $this->Session->read('Auth.User.id'),

            ));

          }

        }
        
      }
            
      $response = array(

        'ok'   => true,

        'msg'  => 'Billing has been saved.'

      );

      $this->UserLog->addLogs('Billing', 'Add',$bill['bill_no']);

    } else {

      $response = array(

        'ok'   => false,

        'msg'  => 'Billing could not be save this time.'

      );

    }

    $this->set(array(

      'response'   => $response,

      '_serialize' => 'response',

    ));

  }

  public function edit($id = null) {

    $bill = @$this->request->data['Billing'];

    $bill['date'] = isset($bill['date']) ? fdate($bill['date'],'Y-m-d') : null;

    $bill['due_date'] = isset($bill['due_date']) ? fdate($bill['due_date'],'Y-m-d') : null;

    $bill['penalty_date'] = isset($bill['penalty_date']) ? fdate($bill['penalty_date'],'Y-m-d') : null;

    if($this->Billing->save($bill)){
      
      $this->ConsumerLedger->updateAll(

        array('ConsumerLedger.visible' => 0),

        array('ConsumerLedger.transaction_id' => $id,'ConsumerLedger.type' => 'BILLING')

      );
      
      $this->ConsumerLedger->create();

      $this->ConsumerLedger->save(array(
        
        'consumer_id'       => $bill['consumer_id'],
        
        'transaction_id'    => $id,

        'date'              => $bill['date'],

        'particulars'       => $bill['month'],

        'reference'         => $bill['bill_no'],

        'previous_reading'  => @$bill['previous_reading'],

        'current_reading'   => @$bill['current_reading'],

        'consumption'       => @$bill['current_consumption'],

        'billing'           => $bill['current_due'],

        'collection'        => 0.00,

        'type'              => 'BILLING',

        'user_id'           => $this->Session->read('Auth.User.id'),

      ));
    
      $response = array(

        'ok'   => true,

        'msg'  => 'Billing has been updated.'

      );

      $this->UserLog->addLogs('Billing', 'Edit',$bill['bill_no']);

    } else {

      $response = array(

        'ok'   => false,

        'msg'  => 'Billing could not be save this time.'

      );

    }

    $this->set(array(

      'response'   => $response,

      '_serialize' => 'response'

    ));

  }
  
  public function delete($id = null) {

    $main = $this->Billing->findById($id);

    if ($this->Billing->hide($id)) {
      
      $this->ConsumerLedger->updateAll(

        array('ConsumerLedger.visible' => 0),

        array('ConsumerLedger.transaction_id' => $id,'ConsumerLedger.type' => 'BILLING')

      );

      $response = array(

        'ok'   => true,

        'msg'  => 'Billing has been deleted'

      );

      $this->loadModel('UserLog');

      $this->UserLog->addLogs('Billing', 'Delete'.$main['Billing']['bill_no']);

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