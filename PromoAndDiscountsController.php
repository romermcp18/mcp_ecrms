<?php

class PromoAndDiscountsController extends AppController {

  public $layout = null;

  public $uses = array(

    'PromoAndDiscount',

    'UserLog',

  );

  public function beforeFilter() {

    parent::beforeFilter();

    $this->RequestHandler->ext = 'json';

  }

  public function index() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->PromoAndDiscount->recursive = 0;

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND PromoAndDiscount.validity_date = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND PromoAndDiscount.validity_date >= '$start' AND PromoAndDiscount.validity_date <= '$end'";

    }

    $this->paginate = array('PromoAndDiscount' => array(

      'limit' => 25,

      'page' => $page,

      'conditions' => $conditions

    ));

    $tmpData = $this->paginate('PromoAndDiscount');

    $promo = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $promo[] = array(

          'id'                     => $datas['PromoAndDiscount']['id'],

          'promo'                  => $datas['PromoAndDiscount']['promo'],

          'description'            => $datas['PromoAndDiscount']['description'],

          'discount'               => $datas['PromoAndDiscount']['discount'],

          'validity_date'          => $datas['PromoAndDiscount']['validity_date'],

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $promo,

      'paginator'  => $this->request->params['paging']['PromoAndDiscount']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function view($id = null){

    $tmpData = $this->PromoAndDiscount->findById($id);

    $tmpData['PromoAndDiscount']['validity_date'] = isset($tmpData['PromoAndDiscount']['validity_date']) ? fdate($tmpData['PromoAndDiscount']['validity_date'],'m/d/Y') : null;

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

    $promo = @$this->request->data['PromoAndDiscount'];

    if($this->PromoAndDiscount->save($promo)){

      $response = array(

        'ok'   => true,

        'msg'  => 'Data has been saved.'

      );

      $this->UserLog->addLogs('Promo And Discount', 'Add',$promo['promo']);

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


    $promo = @$this->request->data['PromoAndDiscount'];

    if($this->PromoAndDiscount->save($promo)){

      $response = array(

        'ok'   => true,

        'msg'  => 'Data has been updated.',

      );

      $this->UserLog->addLogs('Promo And Discount', 'Edit',$promo['promo']);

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

    $data = $this->PromoAndDiscount->findById($id);

    if($this->PromoAndDiscount->hide($id)) {

      $response = array(

        'ok'    => true,

        'msg'   => 'Data has been deleted',

        'data'  => $this->request->data,

      );
      
      $this->UserLog->addLogs('Promo And Discount', 'Delete',' '.$data['PromoAndDiscount']['promo']);

      $this->set(array(

        'response'    => $response,

        '_serialize'  => 'response'

      ));

    }

  }


}