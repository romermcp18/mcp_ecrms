<?php

App::uses('BarcodeHelper', 'Controller');

class ContactDirectoriesController extends AppController
{

	public $layout = null;

	public $uses = array(

		'ClientManagement',

		'Client',

		'UserLog',

		'ClientUpload',

		'ContactDirectory',

		'SupportFocalPerson',

		'BillingFocalPerson',

		'ContractFocalPerson'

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



		$this->paginate = array(

			'ContactDirectory' => array(

				'limit' => 25,

				'page' => $page,

				'conditions' => $conditions

			)
		);

		$tmpData = $this->paginate('ContactDirectory');


		$client = array();

		foreach ($tmpData as $datas) {
			$clientId = $datas['ClientManagement']['id'];

			if (!isset($client[$clientId])) {
				$client[$clientId] = array(
					'id' => $clientId,
					'reference_number' => $datas['ClientManagement']['reference_number'],
					'client_name' => $datas['ClientManagement']['client_name'],
					'address' => $datas['ClientManagement']['address'],
					'focal_person' => $datas['ClientManagement']['focal_person'],
					'contact_number' => $datas['ClientManagement']['contact_number'],
					'billing_focal_person' => [],
					'support_focal_person' => [],
					'contract_focal_person' => [],
				);
			}

			if (!empty($datas['BillingFocalPerson'])) {
				$bfp = $datas['BillingFocalPerson'];
				$bfpId = $bfp['id'];
				$client[$clientId]['billing_focal_person'][$bfpId] = $bfp;
			}

			if (!empty($datas['SupportFocalPerson'])) {
				$sfp = $datas['SupportFocalPerson'];
				$sfpId = $sfp['id'];
				$client[$clientId]['support_focal_person'][$sfpId] = $sfp;
			}
			// ADD THIS
			if (!empty($datas['ContractFocalPerson'])) {
				$cfp = $datas['ContractFocalPerson'];
				$cfpId = $cfp['id'];
				$client[$clientId]['contract_focal_person'][$cfpId] = $cfp;
			}
		}

		foreach ($client as &$clientData) {
			$clientData['billing_focal_person'] = array_values($clientData['billing_focal_person']);
			$clientData['support_focal_person'] = array_values($clientData['support_focal_person']);
			$clientData['contract_focal_person'] = array_values($clientData['contract_focal_person']); // ADD THIS
		}

		// Sort the client array by client_name ascending
		$sortedClient = array_values($client);
		usort($sortedClient, function($a, $b) {
			return strcasecmp($a['client_name'], $b['client_name']);
		});

		// debug($client);



		$response = array(

			'ok' => true,

			'data' => $sortedClient,

			'paginator' => $this->request->params['paging']['ContactDirectory'],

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


		$support = $this->SupportFocalPerson->find('all', array(
			'conditions' => array('SupportFocalPerson.client_id' => $client_id, 'SupportFocalPerson.visible' => true),
		));

		$billing = $this->BillingFocalPerson->find('all', array(
			'conditions' => array('BillingFocalPerson.client_id' => $client_id, 'BillingFocalPerson.visible' => true),
		));

		$contract = $this->ContractFocalPerson->find('all', array(
			'conditions' => array('ContractFocalPerson.client_id' => $client_id, 'ContractFocalPerson.visible' => true),
		));


		// $data = $this->ClientManagement->findById($id);

		$response = array(
			'data' => $tmpData,
			'support' => $support,
			'billing' => $billing,
			'contract' => $contract,
			'ok' => true
		);

		$this->set(array(
			'response' => $response,
			'_serialize' => 'response'
		));
	}


	// public function add()
	// {


	// 	$main = $this->request->data['Client'];

	// 	$client = $this->ClientManagement->find('first', array(
	// 		'conditions' => array('ClientManagement.id' => $main['client_id'], 'ClientManagement.visible' => true)
	// 	));

	// 	$supportFocal = $main['supportFocalPersons'];
	// 	$billingFocal = $main['billingFocalPersons'];
	// 	$contractFocal = $main['contractFocalPersons'];



	// 	$id = $main['client_id'];

	// 	if (!empty($supportFocal)) {
	// 		foreach ($supportFocal as $key => $value) {
	// 			$supportFocal[$key]['client_id'] = $id;
	// 			$this->SupportFocalPerson->saveMany($supportFocal);
	// 		}
	// 	}

	// 	if (!empty($billingFocal)) {
	// 		foreach ($billingFocal as $key => $value) {
	// 			$billingFocal[$key]['client_id'] = $id;
	// 			$this->BillingFocalPerson->saveMany($billingFocal);
	// 		}
	// 	}

	// 	// ADD THIS
	// 	if (!empty($contractFocal)) {
	// 		foreach ($contractFocal as $key => $value) {
	// 			$contractFocal[$key]['client_id'] = $id;
	// 			$this->ContractFocalPerson->saveMany($contractFocal);
	// 		}
	// 	}

	// 	$response = array(
	// 		'ok' => true,
	// 		'msg' => 'Data has been saved.',
	// 	);

	// 	$this->UserLog->addLogs($client['ClientManagement']['client_name'], 'Add', null, null, null, 'Contact Directory');

	// 	$this->set(array(
	// 		'response' => $response,
	// 		'_serialize' => 'response',
	// 	));
	// }

	public function add()
	{
		$main = $this->request->data['Client'] ?? array();

		$client = $this->ClientManagement->find('first', array(
			'conditions' => array(
				'ClientManagement.id' => $main['client_id'] ?? null, 
				'ClientManagement.visible' => true
			)
		));

		// Use null coalescing to handle missing keys
		$supportFocal = $main['supportFocalPersons'] ?? array();
		$billingFocal = $main['billingFocalPersons'] ?? array();
		$contractFocal = $main['contractFocalPersons'] ?? array();

		$id = $main['client_id'] ?? null;

		// Validate that we have a valid client_id
		if (empty($id)) {
			$response = array(
				'ok' => false,
				'msg' => 'Client ID is required.',
			);

			$this->set(array(
				'response' => $response,
				'_serialize' => 'response',
			));
			return;
		}

		if (!empty($supportFocal)) {
			foreach ($supportFocal as $key => $value) {
				$supportFocal[$key]['client_id'] = $id;
			}
			$this->SupportFocalPerson->saveMany($supportFocal);
		}

		if (!empty($billingFocal)) {
			foreach ($billingFocal as $key => $value) {
				$billingFocal[$key]['client_id'] = $id;
			}
			$this->BillingFocalPerson->saveMany($billingFocal);
		}

		if (!empty($contractFocal)) {
			foreach ($contractFocal as $key => $value) {
				$contractFocal[$key]['client_id'] = $id;
			}
			$this->ContractFocalPerson->saveMany($contractFocal);
		}

		$response = array(
			'ok' => true,
			'msg' => 'Data has been saved.',
		);

		// Add null check for client data
		$clientName = $client['ClientManagement']['client_name'] ?? 'Unknown Client';
		$this->UserLog->addLogs($clientName, 'Add', null, null, null, 'Contact Directory');

		$this->set(array(
			'response' => $response,
			'_serialize' => 'response',
		));
	}

	public function edit($id = null)
	{


		$supportFocal = $this->request->data['supportFocalPersons'];
		$billingFocal = $this->request->data['billingFocalPersons'];
		$contractFocal = $this->request->data['contractFocalPersons']; // ADD THIS

		$client = $this->ClientManagement->find('first', array(
			'conditions' => array('ClientManagement.id' => $id, 'ClientManagement.visible' => true)
		));



		if (!empty($supportFocal)) {

			$this->SupportFocalPerson->saveMany($supportFocal);
		}
		if (!empty($billingFocal)) {

			$this->BillingFocalPerson->saveMany($billingFocal);
		}


		// ADD THIS
		if (!empty($contractFocal)) {
			$this->ContractFocalPerson->saveMany($contractFocal);
		}

		$response = array(
			'ok' => true,
			'msg' => 'Data has been saved.',
		);

		$this->UserLog->addLogs($client['ClientManagement']['client_name'], 'Edit', null, null, null, 'Contact Directory');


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
