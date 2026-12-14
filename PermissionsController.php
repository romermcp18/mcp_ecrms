<?php

App::uses('AppController', 'Controller');

class PermissionsController extends AppController {

	public $components = array('Paginator');

	public function beforeFilter() {

    parent::beforeFilter();

    $this->RequestHandler->ext = 'json';

  }

  public $uses = array(

    'Permission'

  );

  public function index() {

    // default page 1
    
    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;
    
    // default conditions

    $conditions = array();

    $conditions['Permission.visible'] = true;

    $conditions['search'] = '';

    // search conditions

    if(isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $search = strtolower($search);

      $conditions['search'] = $search;

    }

      $this->paginate = array('Permission'=>array(

      'conditions' => $conditions,

      'limit' => 25,

      'page'  => $page,

      'extra' => array('conditions'=>$conditions)

    ));

    $tmpData = $this->paginate('Permission');

    $response = array(

      'ok'        =>   true,  

      'data'      => $tmpData,

      'paginator' => $this->request->params['paging']['Permission']

    );

    $this->set(array(

      'response'=>$response,

      '_serialize'=>'response'

    ));

  }

  public function view($id = null) {

    $user = $this->Permission->find('first', array(

      'conditions' => array(

        'Permission.id' => $id,

        'Permission.visible' => true

      )

    ));

    $response = array(

      'ok'        => true,

      'data'      => $user,

    );

    $this->set(array(

      'response'=>$response,

      '_serialize'=>'response'

    ));

  }

  public function add () {

    $response = array(

      'ok'   => false,

      'data' => $this->request->data,

      // 'files' => $membership_date

    );

    // $save = ;

    $module = $this->Permission->find('first', array(

      'conditions' => array(

        'Permission.module' => $this->request->data['Permission']['module'],

        'Permission.action' => $this->request->data['Permission']['action']

      )

    ));

    if(count($module) > 0){

      $response = array(

        'exists'   => true,

        'data' => $this->request->data,

         'msg' => 'The module and action is already exists'

        // 'files' => $membership_date

      );

    } else {

      if($this->Permission->save($this->request->data['Permission'])){

        $response = array(

          'ok'   => true,

          'data' => $this->request->data,

          // 'files' => $membership_date

          'msg' => 'Succesfully save'

        );
        
      }

    }

    $this->loadModel('UserLog');

    $this->UserLog->addLogs('Permission Management', 'Save', ' ');

    $this->set(array(

      'response'   => $response,

      '_serialize' => 'response'

    ));

  }

  public function edit($id = null) {

    $response = array(

      'ok'   => false,

      'data' => $this->request->data,

        // 'files' => $membership_date

    );

    if($this->Permission->save($this->request->data['Permission'])){

      $response = array(

        'ok'   => true,

        'data' => $this->request->data,

        // 'files' => $membership_date

        'msg' => 'Succesfully Update'

      );

    }
    
    $this->set(array(

      'response'   => $response,

      '_serialize' => 'response'

    ));

    $this->loadModel('UserLog');

    $this->UserLog->addLogs('Permission Management', 'Update', ' ');

  }

  public function delete ($id = null) {

    $response = array(

      'ok' => false,

      'msg' => 'not deleted.',

      'data' => $this->request->data,

    );

    $permission = $id ? $this->Permission->find('first', array(

      'recursive'  => -1,

      'conditions' => array(

        'Permission.id' => $id,

        'Permission.visible' => true

      )

    )) : null;

    if (empty($permission)) {

      $response['msg'] = 'Permission not found.';

    } else {

      $this->Permission->id = $id;

      if ($this->Permission->saveField('visible', 0)) {

        $response = array(

          'ok' => true,

          'msg' => 'Successfully deleted.',

          'data' => $this->request->data,

        );

        $this->loadModel('UserLog');

        $this->UserLog->addLogs('Permission Management', 'Delete', ' ');

      }

    }

    $this->set(array(

      'response'=>$response,

      '_serialize'=>'response'

    ));

  }

}