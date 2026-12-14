<?php

class BillingsController extends AppController {

  public $layout = null;

  public $uses = array(

    'BillingMain',

    'Billing',

    'UserLog',

    'ConsumerLedger',

    'Consumer',

    'Sms',

    'Send',

    'WaterRate'

  );

  public function beforeFilter() {

    parent::beforeFilter();

    $this->RequestHandler->ext = 'json';

  }

  public function index() {

    $bill = @$this->request->data['BillingMain'];

    $billSub = @$this->request->data['Billing'];

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->Billing->recursive = 0;

    $conditions = array();

    $conditionPrint = '';

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

      $conditionPrint .= '&search='.$search;

    }

    $conditions['zone_id'] = '';

    if (isset($this->request->query['zone_id'])) {

      $zone_id = $this->request->query['zone_id'];

      $conditions['zone_id'] = "AND BillingMain.zone_id = '$zone_id'"; 

      $conditionPrint .= '&zone_id='.$zone_id;

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND BillingMain.date = '$date'"; 

      $conditionPrint .= '&date='.$date;

    }

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND BillingMain.date >= '$start' AND BillingMain.date <= '$end'";

      $conditionPrint .= '&startDate='.$start.'&endDate='.$end;

    }

    $this->paginate = array('BillingMain' => array(

      'limit' => 25,

      'page' => $page,

      'conditions' => $conditions

    ));

    $tmpData = $this->paginate('BillingMain');

    $bill = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $bill[] = array(

          'id'              => $datas['BillingMain']['id'],

          'code'            => $datas['BillingMain']['code'],

          'month'           => $datas['BillingMain']['month'],

          'zone'            => $datas['Zone']['description'],

          'date'            => fdate($datas['BillingMain']['date'],'m/d/Y'),

          'due_date'        => fdate($datas['BillingMain']['due_date'],'m/d/Y'),

          'total'           => @$datas[0]['total'],

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $bill,

      'conditionPrint' => $conditionPrint,

      'total'      => $this->BillingMain->getTotal($conditions),

      'paginator'  => $this->request->params['paging']['BillingMain']

    );

    // $this->UserLog->addLogs('Billing', 'view', $bill['code']);

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

    

  }

  public function view($id = null){



    $tmpData = $this->BillingMain->find('first',array(

      'contain' => array(

        'Billing' => array(

          'conditions' => array(

            'Billing.visible' => true,

            'Billing.selected' => true

          ),

          'order' => array('Billing.code' => 'ASC')

        ),

      ),

      'conditions' => array(

        'BillingMain.id' => $id,

        'BillingMain.visible' => true

      ),
    
    ));

    $tmpData['BillingMain']['date'] = isset($tmpData['BillingMain']['date']) ? fdate($tmpData['BillingMain']['date'],'m/d/Y') : null;

    $tmpData['BillingMain']['due_date'] = isset($tmpData['BillingMain']['due_date']) ? fdate($tmpData['BillingMain']['due_date'],'m/d/Y') : null;

    $tmpData['BillingMain']['penalty_date'] = isset($tmpData['BillingMain']['penalty_date']) ? fdate($tmpData['BillingMain']['penalty_date'],'m/d/Y') : null;

    $addedBilling = array();

    $tmpData['BillingView'] = $tmpData['Billing'];

    if(!empty($tmpData['Billing'])){

      foreach ($tmpData['Billing'] as $key => $value) {

        $addedBilling[] = @$value['consumer_id'];

      }

    }

    $bill = @$this->request->data['BillingMain'];

    // this part is checheck if added lahat ng concessionaire sa zone na selected, if wala sa current billing mag aadd ng new row

    $zone_id = $tmpData['BillingMain']['zone_id'];


    $cons = '';

    if(!empty($addedBilling)){

      $ids = implode(',',$addedBilling);

      $cons = "Consumer.id NOT IN ($ids) AND";

    }

    $tmp = $this->Consumer->query("

      SELECT 

        Consumer.*,

        CONCAT(Consumer.lastName, ' , ', IFNULL(Consumer.firstName, ''),'', IFNULL(CONCAT(' ',Consumer.middleName), '')) as full_name,

        IFNULL(ConsumerLedger.current_reading,IFNULL(Consumer.initial_reading,0)) as previous_reading,

        Classification.*

      FROM

        consumers as Consumer LEFT JOIN

        classifications as Classification ON Classification.id = Consumer.classification_id LEFT JOIN

      (

        SELECT 

          ConsumerLedger.consumer_id,

          max(ConsumerLedger.current_reading) as current_reading

        FROM

          consumer_ledgers as ConsumerLedger

        WHERE

          ConsumerLedger.visible = true 

        GROUP BY

          ConsumerLedger.consumer_id

        ORDER BY

          ConsumerLedger.current_reading DESC

      ) AS ConsumerLedger ON ConsumerLedger.consumer_id = Consumer.id

      WHERE

        Consumer.visible = true AND $cons

        Consumer.zone_id = $zone_id

      ORDER BY

        Consumer.code ASC

    ");

    if(!empty($tmp)){

      foreach ($tmp as $k => $data) {

        $rates = $this->WaterRate->find('first',array(

          'conditions' => array(

            'WaterRate.visible' => true,

            'WaterRate.classification_id' => $data['Consumer']['classification_id']

          ),

        ));

        $tmpData['Billing'][] = array(

          'additional'    => true,

          'consumer_id'   => $data['Consumer']['id'],

          'code'          => $data['Consumer']['code'],

          'consumer_name' => $data[0]['full_name'],

          'meter_no'      => $data['Consumer']['meter_no'],

          'status'        => $data['Consumer']['status'],

          'address'       => $data['Consumer']['address'],

          'meter_size_id' => $data['Consumer']['meter_size_id'],

          'rates'         => @$rates['WaterRate'],

          'previous_reading'     => $data[0]['previous_reading'],

          'classification_id'    => $data['Consumer']['classification_id'],

          'type'                 => $data['Classification']['description'],

          'current_consumption'  => 0,

          'discount'  => 0,

          'current_due'  => 0,

          'selected'  => false

        );

      }

    }

    // end

    if(!empty($tmpData['Billing'])){

      foreach ($tmpData['Billing'] as $key => $value) {

        $rates = $this->WaterRate->find('first',array(

          'conditions' => array(

            'WaterRate.visible' => true,

            'WaterRate.classification_id' => $value['classification_id']

          ),

        ));

        $tmpData['Billing'][$key]['rates'] = !is_null(@$rates['WaterRate']) ? @$rates['WaterRate'] : array();

      }

    }

    $response = array(

      'ok'   => true,

      'data' => $tmpData,

    );

    // $this->UserLog->addLogs('Billing', 'edit', $bill['code']);


    $this->set(array(

      'response'   => $response,

      '_serialize' => 'response'

    ));

  }

  public function add() {

    $bill = @$this->request->data['BillingMain'];

    $billSub = @$this->request->data['Billing'];

    $bill['date'] = isset($bill['date']) ? fdate($bill['date'],'Y-m-d') : null;

    $bill['due_date'] = isset($bill['due_date']) ? fdate($bill['due_date'],'Y-m-d') : null;

    $bill['penalty_date'] = isset($bill['penalty_date']) ? fdate($bill['penalty_date'],'Y-m-d') : null;

    if($this->BillingMain->save($bill)) {

      $id = $this->BillingMain->getLastInsertId();

      if(!empty($billSub)){

        foreach ($billSub as $key => $value) {

          if($value['selected']){

            $value['bill_no'] = rand(0,1000000);

            $value['date'] = $bill['date'];

            $value['due_date'] = $bill['due_date'];

            $value['penalty_date'] = $bill['penalty_date'];

            $value['month'] = $bill['month'];

            $value['billing_main_id'] = $id;

            $this->Billing->create();
            
            if($this->Billing->save($value)){
        
              $this->ConsumerLedger->create();

              $this->ConsumerLedger->save(array(
                
                'billing_main_id'   => $id,

                'consumer_id'       => $value['consumer_id'],
                
                'transaction_id'    => $this->Billing->getLastInsertId(),

                'date'              => $bill['date'],

                'particulars'       => $bill['month'],

                'reference'         => $value['bill_no'],

                'previous_reading'  => @$value['previous_reading'],

                'current_reading'   => @$value['current_reading'],

                'consumption'       => @$value['current_consumption'],

                'billing'           => @$value['current_due'],

                'collection'        => 0.00,

                'type'              => 'BILLING',

                'user_id'           => $this->Session->read('Auth.User.id'),

              ));

              //sms

              // $phone = $this->Sms->find('first',array(

              //   'conditions' => array(

              //     'Sms.consumer_id' => $value['consumer_id'],

              //     'Sms.visible' => true

              //   )

              // ));

              // if(!empty($phone)){

              //   $date = date('Y-m-d',strtotime('-'.(1).' month',strtotime($bill['date'])));

              //   $sms['address'] = $phone['Sms']['phone_number'];

              //   $sms['message'] = 'Dear '.$value['consumer_name'].', We are pleased to send your Water e-Bill with the following details.Account Number : '.$value['code'].', Mobile Number : '.$phone['Sms']['phone_number'].', Billing Period : '.fdate($date,'m/d/Y').' - '.fdate($value['date'],'m/d/Y').' ,Bill Number : '.$value['bill_no'].' ,Amount to Pay : '.fnumber($value['current_due'],2).' ,Due Date : '.fdate($bill['due_date'],'m/d/Y');

              //   $this->Send->sendSms($sms);

              // }

              //end sms
        
            }

          }

        }

      }
              
      $response = array(

        'ok'   => true,

        'msg'  => 'Billing has been saved.'

      );


    } else {

      $response = array(

        'ok'   => false,

        'msg'  => 'Billing could not be save this time.'

      );

    }

      $this->UserLog->addLogs('Billing', 'add', $bill['code']);


    $this->set(array(

      'response'   => $response,

      '_serialize' => 'response',

    ));

  }

  public function edit($id = null) {

    $bill = @$this->request->data['BillingMain'];

    $billSub = @$this->request->data['Billing'];

    $bill['date'] = isset($bill['date']) ? fdate($bill['date'],'Y-m-d') : null;

    $bill['due_date'] = isset($bill['due_date']) ? fdate($bill['due_date'],'Y-m-d') : null;

    $bill['penalty_date'] = isset($bill['penalty_date']) ? fdate($bill['penalty_date'],'Y-m-d') : null;

    if($this->BillingMain->save($bill)) {
      
      $this->ConsumerLedger->updateAll(

        array('ConsumerLedger.visible' => 0),

        array('ConsumerLedger.billing_main_id' => $id,'ConsumerLedger.type' => 'BILLING')

      );
      
      if(!empty($billSub)){

        foreach ($billSub as $key => $value) {

          if(!$value['selected']){

            $value['visible'] = 0;

          }

          if(@$value['additional']){

            $value['bill_no'] = rand(0,1000000);

          }

          $value['date'] = $bill['date'];

          $value['due_date'] = $bill['due_date'];

          $value['penalty_date'] = $bill['penalty_date'];

          $value['month'] = $bill['month'];

          $value['billing_main_id'] = $id;

          $this->Billing->create();
          
          if($this->Billing->save($value)){

            if(@$value['additional']){

              $value['id'] = $this->Billing->getLastInsertId();

            }
          
            $this->ConsumerLedger->create();

            $this->ConsumerLedger->save(array(
              
              'billing_main_id'   => $id,

              'consumer_id'       => $value['consumer_id'],
              
              'transaction_id'    => $value['id'],

              'date'              => $bill['date'],

              'particulars'       => $bill['month'],

              'reference'         => $value['bill_no'],

              'previous_reading'  => @$value['previous_reading'],

              'current_reading'   => @$value['current_reading'],

              'consumption'       => @$value['current_consumption'],

              'billing'           => @$value['current_due'],

              'collection'        => 0.00,

              'type'              => 'BILLING',

              'user_id'           => $this->Session->read('Auth.User.id'),

            ));

            if(@$value['additional']){

              //sms

              // $phone = $this->Sms->find('first',array(

              //   'conditions' => array(

              //     'Sms.consumer_id' => $value['consumer_id'],

              //     'Sms.visible' => true

              //   )

              // ));

              // if(!empty($phone)){

              //   $date = date('Y-m-d',strtotime('-'.(1).' month',strtotime($bill['date'])));

              //   $sms['address'] = $phone['Sms']['phone_number'];

              //   $sms['message'] = 'Dear '.$value['consumer_name'].', We are pleased to send your Water e-Bill with the following details.Account Number : '.$value['code'].', Mobile Number : '.$phone['Sms']['phone_number'].', Billing Period : '.fdate($date,'m/d/Y').' - '.fdate($value['date'],'m/d/Y').' ,Bill Number : '.$value['bill_no'].' ,Amount to Pay : '.fnumber($value['current_due'],2).' ,Due Date : '.fdate($bill['due_date'],'m/d/Y');

              //   $this->Send->sendSms($sms);

              // }

              //end sms
              
            }

          }
          
        }

      }
              
      $response = array(

        'ok'   => true,

        'msg'  => 'Billing has been updated.'

      );

  

    } else {

      $response = array(

        'ok'   => false,

        'msg'  => 'Billing could not be update this time.'

      );

    }


    $this->set(array(

      'response'   => $response,

      '_serialize' => 'response',

    ));

  }
  
  public function delete($id = null) {

    $bill = @$this->request->data['BillingMain'];

    $main = $this->BillingMain->findById($id);

    if ($this->BillingMain->hide($id)) {
      
      $this->ConsumerLedger->updateAll(

        array('ConsumerLedger.visible' => 0),

        array('ConsumerLedger.billing_main_id' => $id,'ConsumerLedger.type' => 'BILLING')

      );
      
      $this->Billing->updateAll(

        array('Billing.visible' => 0),

        array('Billing.billing_main_id' => $id)

      );

      $response = array(

        'ok'   => true,

        'msg'  => 'Billing has been deleted'

      );

      $this->loadModel('UserLog');

      $this->UserLog->addLogs('Billing', 'Delete'.$main['BillingMain']['code']);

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

    $this->UserLog->addLogs('Billing', 'delete', $bill['code']);

  }

}