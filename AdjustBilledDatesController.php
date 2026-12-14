<?php

class AdjustBilledDatesController  extends AppController {

  public $layout = null;

  public function beforeFilter() {

    parent::beforeFilter();

    $this->RequestHandler->ext = 'json';

  }

  public $uses = array(
    
    'Billing',

    'Zone',

    'ConsumerLedger'

  );
  
  public function add(){

    $data = $this->request->data;

    $date = isset($data['date']) ? fdate($data['date'],'Y-m-d') : null;

    $due_date = isset($data['due_date']) ? fdate($data['due_date'],'Y-m-d') : null;

    $penalty_date = isset($data['penalty_date']) ? fdate($data['penalty_date'],'Y-m-d') : null;

    $should_date = isset($data['should_date']) ? fdate($data['should_date'],'Y-m-d') : null;

    $should_due_date = isset($data['should_due_date']) ? fdate($data['should_due_date'],'Y-m-d') : null;

    $should_penalty_date = isset($data['should_penalty_date']) ? fdate($data['should_penalty_date'],'Y-m-d') : null;

    $zone_id = isset($data['zone_id']) ? $data['zone_id'] : null;

    $month = isset($data['month']) ? $data['month'] : null;

    $should_month = isset($data['should_month']) ? $data['should_month'] : null;

    $queryUpdate = $this->Billing->query("

      UPDATE

        billings as Billing LEFT JOIN

        consumers as Consumer ON Consumer.id = Billing.consumer_id

      SET 

        Billing.date = '$should_date',

        Billing.due_date = '$should_due_date',

        Billing.penalty_date = '$should_penalty_date',

        Billing.month = '$should_month'

      WHERE

        Billing.date = '$date' AND

        Billing.due_date = '$due_date' AND

        Consumer.zone_id = $zone_id

    ");

    $count = $this->Billing->getAffectedRows();

    $zone = $this->Zone->findById($zone_id);

    //updating ledger
    
    $query = $this->ConsumerLedger->query("

      UPDATE

        consumer_ledgers as ConsumerLedger LEFT JOIN

        billings as Billing ON Billing.id = ConsumerLedger.transaction_id

      SET 

        ConsumerLedger.date = Billing.date,

        ConsumerLedger.particulars = Billing.month

      WHERE 

        Billing.date = '$should_date' AND

        ConsumerLedger.visible = 1 AND

        ConsumerLedger.type = 'BILLING'

    ");

    $response = array(

      'ok'    => true,

      'msg'   => $count.' billing has been changed for zone '. @$zone['Zone']['code']   

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

}