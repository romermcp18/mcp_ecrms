<?php

class BalanceInquiryController  extends AppController {

  public $layout = null;

  public $uses = array(

    'Billing',

    'UserLog',

    'ConsumerLedger'

  );

  public function beforeFilter() {

    parent::beforeFilter();

    $this->RequestHandler->ext = 'json';

  }

  public function api_index() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->loadModel('BalanceInquiry');

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['filter'] = '';

    if (isset($this->request->query['zone'])) {

      $zone = $this->request->query['zone'];

      $conditions['filter'] .= " AND Consumer.zone_id = '$zone'"; 

    }  

    if (isset($this->request->query['twoLess'])) {

      $twoLess = $this->request->query['twoLess'];

      $conditions['filter'] .= " AND BillingCount.month <= $twoLess"; 

    }  

    if (isset($this->request->query['twoAbove'])) {

      $twoAbove = $this->request->query['twoAbove'];

      $conditions['filter'] .= " AND BillingCount.month >= $twoAbove"; 

    }  

    $this->paginate = array('BalanceInquiry' => array(

      'limit' => 25,

      'page' => $page,

      'conditions' => $conditions

    ));

    $tmpData = $this->paginate('BalanceInquiry');

    $bill = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $bill[] = array(

          'id'              => $datas['Billing']['id'],

          'bill_no'         => $datas['Billing']['bill_no'],

          'month'           => $datas['Billing']['month'],

          'due_date'        => fdate($datas['Billing']['due_date'],'m/d/Y'),

          'current_due'     => $datas[0]['current_due'],

          'penalty'         => $datas[0]['penalty'],

          'code'            => $datas['Consumer']['code'],

          'name'            => $datas[0]['full_name'],

          'status'          => $datas['Consumer']['status'],

          'month'           => $datas['BillingCount']['month'],

          'arrears'         => $datas[0]['arrears'],

          'balance'         => $datas[0]['balance'],

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $bill,

      'paginator'  => $this->request->params['paging']['BalanceInquiry']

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

    $bill['date'] = isset($bill['date']) ? fdate($bill['date'],'Y-m-d') : null;

    $bill['due_date'] = isset($bill['due_date']) ? fdate($bill['due_date'],'Y-m-d') : null;

    $bill['penalty_date'] = isset($bill['penalty_date']) ? fdate($bill['penalty_date'],'Y-m-d') : null;

    if($this->Billing->save($bill)){
      
      $this->ConsumerLedger->create();

      $this->ConsumerLedger->save(array(
        
        'consumer_id'       => $bill['consumer_id'],
        
        'transaction_id'    => $this->Billing->getLastInsertId(),

        'date'              => $bill['date'],

        'particulars'       => $bill['month'],

        'reference'         => $bill['bill_no'],

        'previous_reading'  => $bill['previous_reading'],

        'current_reading'   => $bill['current_reading'],

        'consumption'       => $bill['current_consumption'],

        'billing'           => $bill['current_due'],

        'collection'        => 0.00,

        'type'              => 'BILLING',

        'user_id'           => $this->Session->read('Auth.User.id'),

      ));
      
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

}