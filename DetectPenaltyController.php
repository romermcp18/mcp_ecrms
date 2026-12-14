<?php

class DetectPenaltyController extends AppController {

  public $layout = null;

  public $uses = array(

    'DetectPenalty',

    'Billing',

    'Consumer',

    'UserLog'

  );

  public function beforeFilter() {

    parent::beforeFilter();

    $this->RequestHandler->ext = 'json';

  }

  public function index(){

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $filtered = isset($this->request->query['filtered'])? $this->request->query['filtered'] : false;

    $this->DetectPenalty->recursive = 0;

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

    if (isset($this->request->query['penalty_date'])){

      $penalty_date = fdate($this->request->query['penalty_date'],'Y-m-d');

      $conditions['filter'] .= " AND Billing.penalty_date = '$penalty_date'";

    }

    $this->paginate = array('DetectPenalty' => array(

      'limit' => 25,

      'page' => $page,

      'conditions' => $conditions

    ));

    $tmpData = $this->paginate('DetectPenalty');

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

      'paginator'  => $this->request->params['paging']['DetectPenalty']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function api_apply_penalty(){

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

    $queryUpdate = $this->DetectPenalty->query("

      UPDATE

        billings as Billing LEFT JOIN 

        consumers as Consumer ON Consumer.id = Billing.consumer_id

      SET 

        Billing.penalty = 200

      WHERE

        Billing.visible = true $filter AND

        Billing.paid = 0 AND
        
        Consumer.visible = true AND

        IFNULL(Consumer.excemption,'NOT EXCEMPTED') <> 'EXCEMPTED'

    ");

    $response = array(

      'ok'    => true,

      'msg'   => 'Penalty has beed added'   

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

}