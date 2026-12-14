<?php

class DetectDuplicateReadingsController extends AppController {

  public $layout = null;

  public $uses = array(

    'DetectDuplicateReading',

    'Billing',

    'Consumer',

    'ConsumerLedger',

    'UserLog'

  );

  public function beforeFilter() {

    parent::beforeFilter();

    $this->RequestHandler->ext = 'json';

  }

  public function index(){

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $filtered = isset($this->request->query['filtered'])? $this->request->query['filtered'] : false;

    $this->DetectDuplicateReading->recursive = 0;

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['filter'] = '';

    if (isset($this->request->query['zone'])){

      $zone = $this->request->query['zone'];

      $conditions['filter'] .= " AND Consumer.zone_id = $zone";

    }

    if (isset($this->request->query['date'])){

      $date = fdate($this->request->query['date'],'Y-m-d');

      $conditions['filter'] .= " AND Billing.date = '$date'";

    }

    if (isset($this->request->query['due_date'])){

      $due_date = fdate($this->request->query['due_date'],'Y-m-d');

      $conditions['filter'] .= " AND Billing.due_date = '$due_date'";

    }

    // if (isset($this->request->query['penalty_date'])){

    //   $penalty_date = fdate($this->request->query['penalty_date'],'Y-m-d');

    //   $conditions['filter'] .= " AND Billing.penalty_date = '$penalty_date'";

    // }

    $this->paginate = array('DetectDuplicateReading' => array(

      'limit' => 25,

      'page' => $page,

      'conditions' => $conditions

    ));

    $tmpData = $this->paginate('DetectDuplicateReading');

    $date = date('Y-m-d');

    $data = array();
    
    if(!empty($tmpData) && $filtered){

      foreach ($tmpData as $datas) {

        $data[] = array(

          'id'              => $datas['Billing']['id'],

          'bill_no'         => $datas['Billing']['bill_no'],

          'consumer_name'   => $datas['Billing']['consumer_name'],

          'date'            => date('m/d/Y', strtotime($datas['Billing']['date'])),

          'code'            => $datas['Billing']['code'],

          'name'            => $datas['Billing']['consumer_name'],

          'due_date'        => date('m/d/Y', strtotime($datas['Billing']['due_date'])),

          'penalty_date'    => date('m/d/Y', strtotime($datas['Billing']['penalty_date'])),

          'current_due'     => $datas['Billing']['current_due'],

          'penalty'         => is_null($datas['Billing']['penalty']) ? '0.00' : $datas['Billing']['penalty'],

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $data,

      'paginator'  => $this->request->params['paging']['DetectDuplicateReading']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function api_apply_duplicate_reading(){

    $request = $this->request->data['data'];

    $filter = '';

    if (isset($request['zone'])){

      $zone = $request['zone'];

      $filter .= " AND Consumer.zone_id = $zone";

    }

    if (isset($request['date'])){

      $date = fdate($request['date'],'Y-m-d');

      $filter .= " AND Billing.date = '$date'";

    }

    if (isset($request['due_date'])){

      $due_date = fdate($request['due_date'],'Y-m-d');

      $filter .= " AND Billing.due_date = '$due_date'";

    }

    // if (isset($request['penalty_date'])){

    //   $penalty_date = fdate($request['penalty_date'],'Y-m-d');

    //   $filter .= " AND Billing.penalty_date = '$penalty_date'";

    // }

    $querySelect = $this->DetectDuplicateReading->query("

      SELECT

        Billing.*,

        COUNT(*)

      FROM

        billings as Billing LEFT JOIN 

        consumers as Consumer ON Consumer.id = Billing.consumer_id

      WHERE

        Billing.visible = true $filter AND

        Consumer.visible = true AND

        IFNULL(Consumer.excemption,'NOT EXCEMPTED') <> 'EXCEMPTED'

      GROUP BY

        Consumer.id,

        Consumer.zone_id,

        Billing.date,

        Billing.due_date

      HAVING COUNT(*) > 1

      ORDER BY

        Consumer.code ASC

    ");

    if(!empty($querySelect)){

      foreach ($querySelect as $key => $value) {
        
        $id = $value['Billing']['id'];
        
        $consumer_id = $value['Billing']['consumer_id'];

        $this->Billing->create();

        $update = $this->Billing->query("

          UPDATE 

            billings as Billing LEFT JOIN 

            consumers as Consumer ON Consumer.id = Billing.consumer_id

          SET 

            Billing.visible = 0

          WHERE 

            Billing.id <> $id AND

            Consumer.id = $consumer_id AND

            Billing.visible = true $filter AND

            Consumer.visible = true AND

            Billing.paid = 0 AND

            IFNULL(Consumer.excemption,'NOT EXCEMPTED') <> 'EXCEMPTED'

        ");
        
        $this->ConsumerLedger->create();

        $updateLedger = $this->ConsumerLedger->query("

          UPDATE 

            consumer_ledgers as ConsumerLedger LEFT JOIN

            billings as Billing ON Billing.id = ConsumerLedger.transaction_id

          SET

            ConsumerLedger.visible = 0

          WHERE

            Billing.visible = 0 AND

            ConsumerLedger.type = 'BILLING'

        ");

      }

    }

    $response = array(

      'ok'    => true,

      'msg'   => 'Duplicate reading has beed removed.'   

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

}