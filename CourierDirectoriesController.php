<?php

App::uses('BarcodeHelper', 'Controller');

class CourierDirectoriesController extends AppController
{

	public $layout = null;

	public $uses = array(

		'ClientManagement',

		'Client',

		'UserLog',

		'ClientUpload',

		'ContactDirectory',

		'CourierDirectory',

	);

	public function beforeFilter()
	{

		parent::beforeFilter();

		$this->RequestHandler->ext = 'json';

	}

	public function index()
	{

		$page = isset($this->request->query['page']) ? $this->request->query['page'] : 1;

		$conditions = array();

		$conditionPrint = '';

		$conditions['search'] = '';

		if (isset($this->request->query['search'])) {

			$search = $this->request->query['search'];

			$conditions['search'] = $search;

			$conditionPrint .= '&search=' . $search;

		}

		$conditions['date'] = '';

		if (isset($this->request->query['date'])) {

			$date = date('Y-m-d', strtotime($this->request->query['date']));

			$conditions['date'] = "AND ClientManagement.contract_date = '$date'";

			$conditionPrint .= '&date=' . $date;


		}

		if (isset($this->request->query['startDate'])) {

			$start = date('Y-m-d', strtotime($this->request->query['startDate']));

			$end = date('Y-m-d', strtotime($this->request->query['endDate']));

			$conditions['date'] = "AND ClientManagement.created >= '$start' AND ClientManagement.created <= '$end'";

			$conditionPrint .= '&startDate=' . $start . '&endDate=' . $end;


		}

		$conditions['tab'] = '';

		if (isset($this->request->query['tab'])) {

			$tab = $this->request->query['tab'];

			$conditions['tab'] = " AND ClientManagement.business_type = '$tab'";

			$conditionPrint .= '&tab=' . $tab;


		}

		// $conditions['subTab'] = '';

		// if (isset($this->request->query['subTab'])) {

		// 	$subTab = $this->request->query['subTab'];

		// 	$conditions['subTab'] = " AND ClientManagement.status = '$subTab' ";

		// 	$conditionPrint .= '&subTab=' . $subTab;


		// }

		$this->paginate = array(
			'CourierDirectory' => array(
				'limit' => 25,
				'page' => $page,
				'conditions' => $conditions,
			)
		);


		$tmpData = $this->paginate('CourierDirectory');

		$client = array();

		if (!empty($tmpData)) {

			foreach ($tmpData as $datas) {

				$client[] = array(

					'id' => $datas['ClientManagement']['id'],
					'client_name' => $datas['ClientManagement']['client_name'],
					'url' => $datas['ClientManagement']['url'],
					'abbreviation' => $datas['ClientManagement']['abbreviation'],
				);
			}
		}

		$response = array(

			'ok' => true,

			'data' => $client,

			'paginator' => $this->request->params['paging']['CourierDirectory'],

			'conditionPrint' => $conditionPrint,

		);

		$this->set(array(

			'response' => @$response,

			'_serialize' => 'response'

		));

	}

	public function view($id = null)
	{

		$tmpData = $this->ClientManagement->find('first', array(
			'conditions' => array('ClientManagement.id' => $id, 'ClientManagement.visible' => true)
		));

		$client_id = $tmpData['ClientManagement']['id'];


		$courier = $this->CourierDirectory->find('all', array(
			'conditions' => array('CourierDirectory.client_id' => $client_id, 'CourierDirectory.visible' => true),
		));

		// $billing = $this->BillingFocalPerson->find('all', array(
		// 	'conditions' => array('BillingFocalPerson.client_id' => $client_id, 'BillingFocalPerson.visible' => true),
		// ));



		// $data = $this->ClientManagement->findById($id);

		$response = array(
			'data' => $tmpData,
			'courier' => $courier,
			'ok' => true
		);

		$this->set(array(
			'response' => $response,
			'_serialize' => 'response'
		));
	}


	public function add()
	{


		$main = $this->request->data['Client'];

		$client = $this->ClientManagement->find('first', array(
			'conditions' => array('ClientManagement.id' => $main['client_id'], 'ClientManagement.visible' => true)
		));

		$courierDirectory = $main['courierDirectory'];
		$id = $main['client_id'];

		if (isset($courierDirectory['date_sent'])) {
			$courierDirectory['date_sent'] = date('Y-m-d', strtotime($courierDirectory['date_sent']));
		}

		if (isset($courierDirectory['date_received'])) {
			$courierDirectory['date_received'] = date('Y-m-d', strtotime($courierDirectory['date_received']));
		}

		if (!empty($courierDirectory)) {

			$courierDirectory['client_id'] = $id;
			$this->CourierDirectory->save($courierDirectory);

		}



		$response = array(
			'ok' => true,
			'msg' => 'Data has been saved.',
		);

		$this->UserLog->addLogs($client['ClientManagement']['client_name'], 'Add', null, null, null, 'Courier Directory');

		$this->set(array(
			'response' => $response,
			'_serialize' => 'response',
		));
	}

	public function edit($id = null)
	{

		$courierDirectory = $this->request->data['courierDirectory'];
		$client = $this->ClientManagement->find('first', array(
			'conditions' => array('ClientManagement.id' => $id, 'ClientManagement.visible' => true)
		));

		foreach ($courierDirectory as $key => $value) {
			$value = $value['CourierDirectory'];

			$courierDirectory[$key]['CourierDirectory']['date_sent'] = fdate($value['date_sent'], 'Y-m-d');
			$courierDirectory[$key]['CourierDirectory']['date_received'] = fdate($value['date_received'], 'Y-m-d');
		}

		// if (isset($courierDirectory['date_sent'])) {
		// 	$courierDirectory['date_sent'] = date('Y-m-d', strtotime($courierDirectory['date_sent']));
		// }

		// if (isset($courierDirectory['date_received'])) {
		// 	$courierDirectory['date_received'] = date('Y-m-d', strtotime($courierDirectory['date_received']));
		// }

		if (!empty($courierDirectory)) {

			$this->CourierDirectory->saveMany($courierDirectory);
		}

		$response = array(
			'ok' => true,
			'msg' => 'Data has been saved.',
		);

		$this->UserLog->addLogs($client['ClientManagement']['client_name'], 'Edit', null, null, null, 'Courier Directory');


		$this->set(array(
			'response' => $response,
			'_serialize' => 'response',
		));
	}

	// public function delete($id = null)
	// {

	// 	if ($id !== null) {
	// 		$this->ClientManagement->id = $id;

	// 		$this->ClientManagement->saveField('visible', 0);

	// 		$response = array(
	// 			'ok' => true,
	// 			'msg' => 'Data has been marked as invisible.'
	// 		);
	// 	} else {
	// 		$response = array(
	// 			'ok' => false,
	// 			'msg' => 'Invalid ID.'
	// 		);
	// 	}

	// 	$this->set(array(
	// 		'response' => $response,
	// 		'_serialize' => 'response'
	// 	));
	// }



}

