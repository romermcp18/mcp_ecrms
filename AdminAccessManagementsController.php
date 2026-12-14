<?php 

class AdminAccessManagementsController extends AppController {

	public function api_index(){
    
  }

  public $layout = null;

  public $uses = array(

    'AdminAccessManagement',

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
    
    $this->paginate = array('AdminAccessManagement'=>array(

      'limit'  => 25,

      'page'   =>$page,

      'extra'  => array('conditions'=>$conditions)

    ));

    $tmpData =$this->paginate('AdminAccessManagement');

    $datax = array();

    foreach ($tmpData as $data) {

      $datax[] = array(

        'id'            =>  $data['AdminAccessManagement']['id'],

        'name'     =>  $data['AdminAccessManagement']['name'],

      );

    }

    $response = array(

      'ok'        => true,

      'data'      => $datax,

      'paginator' => $this->request->params['paging']['AdminAccessManagement']

    );
        
    $this->set(array(

      'response'   => $response,

      '_serialize' => 'response'

    ));

  }

  public function view($id = null) {

    $data = $this->AdminAccessManagement->find('first', array(  

      'conditions' => array(

        'AdminAccessManagement.id' => $id

      )

    ));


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

    // debug($this->request->data);
    // die;
    if ($this->AdminAccessManagement->save($this->request->data['AdminAccess'])) {

      $response = array(

        'ok'  => true,

        'msg' => 'AdminAccessManagement Issuance has been saved.',

        'data' => $this->request->data

      );

      $this->loadModel('UserLog');

      $this->UserLog->addLogs('Setting', 'AdminAccessManagement'.'-'.@$this->request->data['AdminAccess']['name']); 

    }

    $this->set(array(

      'response'   => $response,

      '_serialize' => 'response'

    ));

  }

  public function edit($id = null) {

    if ($this->AdminAccessManagement->save($this->request->data)) {

      $response = array(

        'ok'  => true,

        'msg' => 'Admin Access Management  has been updated.',

        'data' => $this->request->data

      );

      $this->loadModel('UserLog');

      $this->UserLog->addLogs('Setting', 'AdminAccessManagement'.'-'.@$this->request->data['AdminAccessManagement']['name']); 

    }

    $this->set(array(

      'response'   => $response,

      '_serialize' => 'response'

    ));

  }

  public function delete($id = null) {

    if ($this->AdminAccessManagement->hide($id)) {

      $response = array(

        'ok'  => true,

        'msg' => 'Admin Access Management has been deleted.'

      );

    //   $this->loadModel('UserLog');

    //   $this->UserLog->addLogs('Setting', 'Admin Access Management'.'-'.@$data['AdminAccess']['name']); 

    } else {

      $response = array(

        'ok'  => false,

        'msg' => 'Admin Access Management cannot be deleted this time.'

      );

    }

    $this->set(array(

      'response'   => $response,

      '_serialize' => 'response'

    ));

  }

}