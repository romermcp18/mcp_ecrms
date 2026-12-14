<?php

App::uses('BarcodeHelper', 'Controller');

class NoticeDisconnectionsController extends AppController {

  public $layout = null;

  public $uses = array(

    'Consumer',

    'ConsumerMeter',

    'ConsumerImage',

    'UserLog',

    'Reading',

    'MeterSize',

    'Classification',

    'Collection',

    'Billing',

    'ConsumerLedger',

    'NoticeDisconnection'

  );

  public function beforeFilter() {

    parent::beforeFilter();

    $this->RequestHandler->ext = 'json';

  }

  public function index() {

    $notice = $this->Billing->query("

      SELECT

        Billing.*

      FROM

        billings as Billing 

      WHERE

        Billing.visible = true AND

        Billing.paid = 0 

    ");

    $today = date("Y-m-d");

    $notice_disconnection_date = $today;

    foreach ($notice as $key => $value) {

      if($value['Billing']['penalty_date'] < $today){

        $date1=date_create($value['Billing']['penalty_date']);

        $date2=date_create($today);

        $diff=date_diff($date1,$date2);

        $tmp = $diff->format("%a");

        if($tmp == 5){

          $notice_disconnection_date = $value['Billing']['penalty_date'];

        }

      }
   
    }

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->NoticeDisconnection->recursive = 0;

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND Consumer.registration_date = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND Consumer.registration_date >= '$start' AND Consumer.registration_date <= '$end'";

    }

    if (isset($this->request->query['zone_id'])) {

      $zone_id = $this->request->query['zone_id'];

      $conditions['date'] = "AND Consumer.zone_id = '$zone_id'"; 

    }  

    $conditions['status'] = '';

    if (isset($this->request->query['status'])) {

      $status = $this->request->query['status'];

      $conditions['status'] = "AND Consumer.status = '$status'"; 

    }  

    $conditions['notice_disconnection_date'] = $notice_disconnection_date;

    $this->paginate = array('NoticeDisconnection' => array(

      'limit' => 25,

      'page' => $page,

      'conditions' => $conditions

    ));

    $tmpData = $this->paginate('NoticeDisconnection');

    $consumers = array();

    if(!empty($tmpData)){

      $tmp = 0;

      foreach ($tmpData as $datas) {

        $consumers[] = array(

          'id'              => $datas['Consumer']['id'],

          'application_no'  => $datas['Consumer']['application_no'],

          'code'            => $datas['Consumer']['code'],

          'name'            => $datas[0]['full_name'],

          'classification'   => $datas['Classification']['description'],

          'status'           => $datas['Consumer']['status'],

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $consumers,

      'paginator'  => $this->request->params['paging']['NoticeDisconnection']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

}