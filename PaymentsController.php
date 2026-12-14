<?php

class PaymentsController extends AppController {

  public $layout = null;

  public $uses = array(

    'Payment',

    'PaymentSub',

    'PaymentAdditionalFee',

    'BillingAdditionalFee',

    'Reading',

    'BillingSchedule',

    'UserLog',

  );

  public function beforeFilter() {

    parent::beforeFilter();

    $this->RequestHandler->ext = 'json';

  }

  public function index() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->Payment->recursive = 0;

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND Payment.date = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND Payment.date >= '$start' AND Payment.date <= '$end'";

    }

    $this->paginate = array('Payment' => array(

      'limit' => 25,

      'page' => $page,

      'conditions' => $conditions

    ));

    $tmpData = $this->paginate('Payment');

    $bill = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $bill[] = array(

          'id'        => $datas['Payment']['id'],

          'total'     => $datas['Payment']['total'],

          'or_no'     => $datas['Payment']['or_no'],

          'date'      => fdate($datas['Payment']['date'],'m/d/Y'),

          'code'      => $datas['Consumer']['code'],

          'full_name' => $datas[0]['full_name'],

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $bill,

      'paginator'  => $this->request->params['paging']['Payment']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function view($id = null){

    $tmpData = $this->Payment->findById($id);

    $tmpData['Payment']['date'] = isset($tmpData['Payment']['date']) ? fdate($tmpData['Payment']['date'],'m/d/Y') : null;

    $paymentsub = $this->PaymentSub->find('all',array(
              
      'conditions' => array(
 
        'PaymentSub.selected' => true,
 
        'PaymentSub.visible' => true,
 
        'PaymentSub.payment_id' => $id

      ),
 
    )); 

    $paymentsubedit = $this->PaymentSub->find('all',array(
              
      'conditions' => array(
 
        'PaymentSub.visible' => true,
 
        'PaymentSub.payment_id' => $id

      ),
 
    ));

    $additionalfee = $this->PaymentAdditionalFee->find('all',array(
              
      'conditions' => array(
 
        'PaymentAdditionalFee.visible' => true,
 
        'PaymentAdditionalFee.payment_id' => $id

      ),
 
    )); 

    $tmpData['PaymentSubEdit'] = !empty($paymentsubedit) ? Set::extract('{}.PaymentSub',$paymentsubedit) : array();

    $tmpData['PaymentSub'] = !empty($paymentsub) ? Set::extract('{}.PaymentSub',$paymentsub) : array();

    $tmpData['PaymentAdditionalFee'] = !empty($additionalfee) ? Set::extract('{}.PaymentAdditionalFee',$additionalfee) : array();

    if(!empty($tmpData['PaymentSub'])){

      foreach ($tmpData['PaymentSub'] as $key => $value) {

        $tmpData['PaymentSub'][$key]['date'] = isset($value['date']) ? fdate($value['date'],'m/d/Y') : null;

        $tmpData['PaymentSub'][$key]['due_date'] = isset($value['due_date']) ? fdate($value['due_date'],'m/d/Y') : null;

      }
    
    }
    
    if(!empty($tmpData['PaymentSubEdit'])){

      foreach ($tmpData['PaymentSubEdit'] as $key => $value) {

        $tmpData['PaymentSubEdit'][$key]['date'] = isset($value['date']) ? fdate($value['date'],'m/d/Y') : null;

        $tmpData['PaymentSubEdit'][$key]['due_date'] = isset($value['due_date']) ? fdate($value['due_date'],'m/d/Y') : null;
        
        if($value['selected']){

          $tmpData['PaymentSubEdit'][$key]['selected'] = true;

        }
        
      }
    
    }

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

    $main = $this->request->data['Payment'];

    $sub = $this->request->data['PaymentSub'];

    $additional = $this->request->data['BillingAdditionalFee'];

    $main['user_id'] = $this->Session->read('Auth.User.id');

    if($this->Payment->save($main)){
      
      if(!empty($sub)){

        foreach ($sub as $key => $value) {

          //updating reading to be paid

          if($value['selected']){

            $bs_id = $value['bs_id'];

            $this->BillingSchedule->updateAll(

              array('BillingSchedule.payment_id' => $this->Payment->getLastInsertId()),

              array('BillingSchedule.id' => $bs_id)

            );

          }
          
          //end 

          $sub[$key]['payment_id'] = $this->Payment->getLastInsertId();

          $sub[$key]['due_date'] = isset($value['due_date']) ? fdate($value['due_date'],'Y-m-d') : null;

          $sub[$key]['date'] = isset($value['date']) ? fdate($value['date'],'Y-m-d') : null;

        }

        $this->PaymentSub->saveMany($sub);

      }

      if(!empty($additional)){

        foreach ($additional as $key => $value) {

          $additional[$key]['payment_id'] = $this->Payment->getLastInsertId();

        }

        $this->PaymentAdditionalFee->saveMany($additional);

      }

      $response = array(

        'ok'   => true,

        'msg'  => 'Payment has been saved.'

      );

      $this->UserLog->addLogs('Payment', 'Add',$main['or_no']);

    } else {

      $response = array(

        'ok'   => false,

        'msg'  => 'Payment could not be save this time.'

      );

    }

    $this->set(array(

      'response'   => $response,

      '_serialize' => 'response',

    ));

  }

  public function edit($id = null) {

    $main = $this->request->data['Payment'];

    $sub = $this->request->data['PaymentSub'];

    $additional = $this->request->data['PaymentAdditionalFee'];

    $main['user_id'] = $this->Session->read('Auth.User.id');

    if($this->Payment->save($main)){
      
      $this->BillingSchedule->updateAll(

        array('BillingSchedule.payment_id' => NULL),

        array('BillingSchedule.payment_id' => $id)

      );

      $this->PaymentAdditionalFee->updateAll(

        array('PaymentAdditionalFee.visible' => 0),

        array('PaymentAdditionalFee.payment_id' => $id)

      );

      if(!empty($sub)){

        foreach ($sub as $key => $value) {

          //updating reading to be paid

          if($value['selected']){

            $bs_id = $value['bs_id'];

            $this->BillingSchedule->updateAll(

              array('BillingSchedule.payment_id' => $id),

              array('BillingSchedule.id' => $bs_id)

            );

          }
          
          //end 

          $sub[$key]['payment_id'] = $id;

          $sub[$key]['due_date'] = isset($value['due_date']) ? fdate($value['due_date'],'Y-m-d') : null;

          $sub[$key]['date'] = isset($value['date']) ? fdate($value['date'],'Y-m-d') : null;

        }

        $this->PaymentSub->saveMany($sub);

      }

      if(!empty($additional)){

        foreach ($additional as $key => $value) {

          $additional[$key]['payment_id'] = $id;

        }

        $this->PaymentAdditionalFee->saveMany($additional);

      }
    
      $response = array(

        'ok'   => true,

        'msg'  => 'Payment has been updated.'

      );

      $this->UserLog->addLogs('Payment', 'Edit',$main['or_no']);

    } else {

      $response = array(

        'ok'   => false,

        'msg'  => 'Payment could not be save this time.'

      );

    }

    $this->set(array(

      'response'   => $response,

      '_serialize' => 'response'

    ));

  }

}