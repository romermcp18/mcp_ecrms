<?php

App::uses('BarcodeHelper', 'Controller');

class ConcessionairesController extends AppController {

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

    'ConsumerLedger'

  );

  public function beforeFilter() {

    parent::beforeFilter();

    $this->RequestHandler->ext = 'json';

  }

  public function index() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->Consumer->recursive = 0;

    $conditions = array();

    $conditionPrint = '';

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

      $conditionPrint .= '&search='.$search;
    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND Consumer.registration_date = '$date'"; 

      $conditionPrint .= '&date='.$date;

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND Consumer.registration_date >= '$start' AND Consumer.registration_date <= '$end'";

      $conditionPrint .= '&startDate='.$start.'&endDate='.$end;

    }

    if (isset($this->request->query['zone_id'])) {

      $zone_id = $this->request->query['zone_id'];

      $conditions['date'] = "AND Consumer.zone_id = '$zone_id'"; 

      $conditionPrint .= '&zone_id='.$zone_id;

    }  

    $conditions['status'] = '';

    if (isset($this->request->query['status'])) {

      $status = $this->request->query['status'];

      $conditions['status'] = "AND Consumer.status = '$status'"; 

      $conditionPrint .= '&status='.$status;

    }  

    $this->paginate = array('Consumer' => array(

      'limit' => 25,

      'page' => $page,

      'conditions' => $conditions

    ));

    $tmpData = $this->paginate('Consumer');

    $consumers = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $consumers[] = array(

          'id'              => $datas['Consumer']['id'],

          'application_no'  => $datas['Consumer']['application_no'],

          'code'            => $datas['Consumer']['code'],

          'name'            => $datas[0]['full_name'],

          'classification'   => $datas['Classification']['description'],

          'status'           => $datas['Consumer']['status'],

          'registration_date'=> fdate($datas['Consumer']['registration_date'],'m/d/Y'),

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $consumers,

      'conditionPrint' => $conditionPrint,

      'paginator'  => $this->request->params['paging']['Consumer']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function view($id = null){

    $tmpData = $this->Consumer->find('first',array(

      'contain' => array(

        'MeterSize',

        'Classification',

        'Zone',

        'ConsumerLedger' => array(

          'conditions' => array(

            'ConsumerLedger.visible' => true,

            'OR' => array(

              'ConsumerLedger.billing >' => 0,

              'ConsumerLedger.collection >' => 0

            ),
          
          ),

          'order' => array(

            'ConsumerLedger.date' => 'ASC',

            'ConsumerLedger.id' => 'ASC'

          )

        )

      ),

      'conditions' => array(

        'Consumer.id' => $id

      )
    
    ));

    $balance = 0;

    if(!empty($tmpData['ConsumerLedger'])){

      foreach ($tmpData['ConsumerLedger'] as $key => $value) {

        $tmpData['ConsumerLedger'][$key]['date'] = fdate($value['date'],'m/d/Y');

        if($value['type'] == 'BILLING'){

          $billing = $this->Billing->findById(@$value['transaction_id']);

          $balance += (float)($value['billing']);

          if(@$billing['Billing']['penalty'] > 0){

            $tmpData['ConsumerLedger'][$key]['penalty'] = @$billing['Billing']['penalty'];

            $balance += (float)($billing['Billing']['penalty']);

          }

        }else if($value['type'] == 'COLLECTION'){

          $collection = $this->Collection->findById(@$value['transaction_id']);

          if(!@$collection['Collection']['cancelled']){

            $balance -= (float)($value['collection']);

          }else{

            $tmpData['ConsumerLedger'][$key]['cancelled'] = true;
            
          }

        }else if($value['type'] == 'ADVANCE'){

          $balance -= (float)($value['collection']);

        }

        if($balance >= 0){

          $tmpData['ConsumerLedger'][$key]['balance'] = $balance;

        }else{

          $tmpData['ConsumerLedger'][$key]['balance'] = 0;

          $tmpData['ConsumerLedger'][$key]['advance'] = abs($balance);

        }

      }

    }

    $tmpData['Consumer']['registration_date'] = isset($tmpData['Consumer']['registration_date']) ? fdate($tmpData['Consumer']['registration_date'],'m/d/Y') : null;

    $tmpData['Consumer']['remarks'] = isset($tmpData['Consumer']['remarks']) ? $tmpData['Consumer']['remarks']: 'N/A';

    // this is for displaying of image

    $UpImage = $tmpData['Consumer']['image'];

    if (file_exists("uploads/concessionaire/$id/$UpImage") && !is_null($tmpData['Consumer']['image'])) {
      $image = $this->serverUrl() . $this->Thumbnail->render(
        "/uploads/concessionaire/$id/$UpImage",
        array(
          'path'    => '',
          'width'   => 250,
          'height'  => 250,
          'resize'  => 'crop',
          'quality' => 100,
        )
      );

    } else {
      $image = $this->serverUrl() . $this->Thumbnail->render(
        "/assets/img/user.jpg",
        array(
          'path'    => '',
          'width'   => 250,
          'height'  => 250,
          'resize'  => 'crop',
          'quality' => 100,
        )
      );

    }

    $tmpData['Consumer']['imageTmp'] = $image;

    // this is for displaying of image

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

    if(isset($_SERVER["CONTENT_TYPE"]) && strpos($_SERVER["CONTENT_TYPE"], "application/json") !== false)

    $_POST = array_merge($_POST, (array) json_decode(trim(file_get_contents('php://input')), true));

    $this->request->data = json_decode($_POST['data'], true);

    $consumer = @$this->request->data['Consumer'];

    if (isset($_FILES['image'])) $consumer['image'] = $_FILES['image']['name'];

    if($this->Consumer->save($consumer)){
      
      // upload consumer image

      if (isset($_FILES['image'])) {

        $id = $this->Consumer->getLastInsertId();

        $file = $_FILES['image'];

        if(!file_exists('uploads')) mkdir('uploads');

        if(!file_exists('uploads/concessionaire')) mkdir('uploads/concessionaire');

        $imagePath = "uploads/concessionaire/$id";

        if(!file_exists($imagePath)) mkdir($imagePath);

        move_uploaded_file($file['tmp_name'], $imagePath . '/' . $file['name']);

        $tags[] = $imagePath . '/' . $file['name'];

      }


      // barcode geenerator

      // sample data to encode

      $data_to_encode = $consumer['code'];
          
      $barcode = new BarcodeHelper();
              
      // Generate Barcode data

      $barcode->barcode();

      $barcode->setType('C128');

      $barcode->setCode($data_to_encode);

      $barcode->setSize(80,200);
          
      // Generate filename    

      $random = rand(0,1000000);

      $file = 'img/barcode/code_'.$random.'.png';
          
      // Generates image file on server  

      $barcode->writeBarcodeFile($file);

      $this->Consumer->create();

      $this->Consumer->save(array(

        'id' => $this->Consumer->getLastInsertId(),

        'bar_code' => $file

      ));
      
      // .upload consumer image 

      $response = array(

        'ok'   => true,

        'msg'  => 'Consumer has been saved.'

      );

      $this->UserLog->addLogs('Consumer', 'Add',$consumer['application_no']);

    } else {

      $response = array(

        'ok'   => false,

        'msg'  => 'Consumer could not be save this time.'

      );

    }

    $this->set(array(

      'response'   => $response,

      '_serialize' => 'response',

    ));

  }

  public function edit($id = null) {

    if(isset($_SERVER["CONTENT_TYPE"]) && strpos($_SERVER["CONTENT_TYPE"], "application/json") !== false)

    $_POST = array_merge($_POST, (array) json_decode(trim(file_get_contents('php://input')), true));

    $this->request->data = json_decode($_POST['data'], true);

    $consumer = @$this->request->data['Consumer'];

    if (isset($_FILES['image'])) $consumer['image'] = @$_FILES['image']['name'];

    if($this->Consumer->save($consumer)){
      
       // upload member image

        if (isset($_FILES['image'])) {

        $file = $_FILES['image'];

        if(!file_exists('uploads')) mkdir('uploads');

        if(!file_exists('uploads/concessionaire')) mkdir('uploads/concessionaire');

        $imagePath = "uploads/concessionaire/$id";

        if(!file_exists($imagePath)) mkdir($imagePath);

        move_uploaded_file($file['tmp_name'], $imagePath . '/' . $file['name']);

        $tags[] = $imagePath . '/' . $file['name'];

      }

        // .upload member image 

      $response = array(

        'ok'   => true,

        'msg'  => 'Consumer has been updated.',

      );

      $this->UserLog->addLogs('Consumer', 'Edit',$consumer['application_no']);

    } else {

      $response = array(

        'ok'   => false,

        'msg'  => 'Consumer could not be save this time.'

      );

    }

    $this->set(array(

      'response'   => $response,

      '_serialize' => 'response'

    ));

  }

  public function delete($id = null) {

    $main = $this->ConsumerLedger->findById($id);

    if ($this->ConsumerLedger->hide($id)) {
      
      $this->Billing->updateAll(

        array('Billing.visible' => 0),

        array('Billing.id' => $main['ConsumerLedger']['transaction_id'])

      );

      $response = array(

        'ok'   => true,

        'msg'  => 'Concessionaire Ledger has been deleted'

      );

      $this->loadModel('UserLog');

      $this->UserLog->addLogs('Concessionaire Ledger', 'Delete'.$main['ConsumerLedger']['reference']);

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