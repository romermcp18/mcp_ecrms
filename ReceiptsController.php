<?php 

class ReceiptsController extends AppController {

	public function api_index(){
    
  }

  public $layout = null;

  public $uses = array(

    'Receipt',

    'User'

  );

  public function beforeFilter() {

    parent::beforeFilter();

    $this->RequestHandler->ext = 'json';

  }
  
  public function index() {

    // default page 1

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $date = date('y');

    // default conditions

    $conditions = array();

    $conditions['search'] = '';

    // search conditions

    if (isset($this->request->query['search'])) {

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }
    
    $this->paginate = array('Receipt'=>array(

      'limit'  => 25,

      'page'   =>$page,

      'extra'  => array('conditions'=>$conditions)

    ));

    $tmpData =$this->paginate('Receipt');

    $datax = array();

    foreach ($tmpData as $data) {

      // $receipt = $data['Receipt'];

      $datax[] = array(

        'id'            =>  $data['Receipt']['id'],

        'accountable_name'     =>  $data['Receipt']['accountable_name'],

        'full_name'     =>  $data['User']['first_name'].' '.$data['User']['last_name'],

        'date'          =>  fdate($data['Receipt']['date'],'m-d-Y'),

        'inclusiveFrom' =>  $data['Receipt']['inclusiveFrom'],

        'inclusiveTo'   =>  $data['Receipt']['inclusiveTo'],

        'qty'           =>  $data['Receipt']['qty'],

      );

    }

    $response = array(

      'ok'        => true,

      'data'      => $datax,

      'paginator' => $this->request->params['paging']['Receipt']

    );
        
    $this->set(array(

      'response'   => $response,

      '_serialize' => 'response'

    ));

  }

  public function view($id = null) {

    $data = $this->Receipt->find('first', array(  

      'conditions' => array(

        'Receipt.id' => $id

      )

    ));

    $data['Receipt']['date'] = fdate($data['Receipt']['date'] ,'m-d-Y');

    $response = array(

      'ok'    => true,

      'data'  => $data

    );
     
    $this->set(array(

      'response'   => $response,

      '_serialize' => 'response'

    ));

  }

  public function add() {

    if ($this->Receipt->save($this->request->data)) {

      $response = array(

        'ok'  => true,

        'msg' => 'Receipt Issuance has been saved.',

        'data' => $this->request->data

      );

      $this->loadModel('UserLog');

      $this->UserLog->addLogs('Setting', 'Receipt Issuance'.'-'.@$this->request->data['Receipt']['name']); 

    }

    $this->set(array(

      'response'   => $response,

      '_serialize' => 'response'

    ));

  }

  public function edit($id = null) {

    if ($this->Receipt->save($this->request->data)) {

      $response = array(

        'ok'  => true,

        'msg' => 'Receipt Issuance has been updated.',

        'data' => $this->request->data

      );

      $this->loadModel('UserLog');

      $this->UserLog->addLogs('Setting', 'Receipt Issuance'.'-'.@$this->request->data['Receipt']['name']); 

    }

    $this->set(array(

      'response'   => $response,

      '_serialize' => 'response'

    ));

  }

  public function delete($id = null) {

    if ($this->Receipt->hide($id)) {

      $response = array(

        'ok'  => true,

        'msg' => 'Receipt has been deleted.'

      );

      $this->loadModel('UserLog');

      $this->UserLog->addLogs('Setting', 'Receipt Issuance'.'-'.@$data['Receipt']['name']); 

    } else {

      $response = array(

        'ok'  => false,

        'msg' => 'Receipt cannot be deleted this time.'

      );

    }

    $this->set(array(

      'response'   => $response,

      '_serialize' => 'response'

    ));

  }

}