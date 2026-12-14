<?php

App::uses('BarcodeHelper', 'Controller');

class InvoicesController extends AppController
{

	public $layout = null;

	public $uses = array(

		'ClientManagement',

		'Client',

		'UserLog',

		'ClientUpload',

		'BillingGeneration',

		'SalesInvoice',

		'ClientContract',

		'Invoice'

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
			$conditions['date'] = "AND ClientContract.contract_date = '$date'";
			$conditionPrint .= '&date=' . $date;
		}
		if (isset($this->request->query['startDate'])) {
			$start = date('Y-m-d', strtotime($this->request->query['startDate']));
			$end = date('Y-m-d', strtotime($this->request->query['endDate']));
			$conditions['date'] = "AND ClientManagement.created >= '$start' AND ClientManagement.created <= '$end'";
			$conditionPrint .= '&startDate=' . $start . '&endDate=' . $end;
		}

		$conditions['quarter'] = '';
		if (isset($this->request->query['quarter']) && $this->request->query['quarter'] !== '') {
			$quarter = $this->request->query['quarter'];
			$conditions['quarter'] = $quarter;
			$conditionPrint .= '&quarter=' . urlencode($quarter);
		}

		$conditions['month'] = '';
		$conditions['year'] = '';
		if (isset($this->request->query['month']) && $this->request->query['month'] !== '') {
			$month = intval($this->request->query['month']);
			$year = isset($this->request->query['year']) && $this->request->query['year'] !== ''
				? intval($this->request->query['year'])
				: date('Y');
			$conditions['month'] = $month;
			$conditions['year'] = $year;
			$conditionPrint .= '&month=' . $month . '&year=' . $year;
		}

		// Contract Type filter
		$conditions['contractType'] = '';
		if (isset($this->request->query['contractType']) && $this->request->query['contractType'] !== '') {
			$contractType = $this->request->query['contractType'];
			$conditions['contractType'] = $contractType;
			$conditionPrint .= '&contractType=' . urlencode($contractType);
		}

		$this->paginate = array(
			'Invoice' => array(
				'limit' => 25,
				'page' => $page,
				'conditions' => $conditions
			)
		);

		$tmpData = $this->paginate('Invoice');

		// debug($tmpData);

		$clients = [];
		foreach ($tmpData as $data) {

			$clientData = [
				'id' => $data['ClientManagement']['id'],
				'client_name' => $data['ClientManagement']['client_name'],
				'contract_type' => $data['ClientContract']['contract_type'],
				'billing_type' => $data['ClientContract']['billing_type'],
				'contract_status' => $data['ClientContract']['contract_status'],
				'contract_date' => fdate($data['ClientContract']['contract_date'], "m/d/Y"),
				'contract_expiration' => fdate($data['ClientContract']['contract_expiration'], "m/d/Y"),
				'invoice_id' => $data['BillingGeneration']['id'],
				'invoice_number' => $data['BillingGeneration']['invoice_number'],
				'contract_period' => $data['BillingGeneration']['contract_period'],
				'date_issued' => fdate($data['BillingGeneration']['date_issued'], "m/d/Y"),
				'due_date' => fdate($data['BillingGeneration']['due_date'], "m/d/Y"),
				'billing_amount' => $data['BillingGeneration']['billing_amount'],
				'amount_received' => $data['BillingGeneration']['amount_received'],
				'payment_status' => $data['BillingGeneration']['payment_status'],
				'term' => $data['BillingGeneration']['term'],
				'percentage' => $data['BillingGeneration']['percentage'],
				'address' => $data['BillingGeneration']['address'],
				'office' => $data['BillingGeneration']['office'],
				'recepient' => $data['BillingGeneration']['recepient'],

						'client_payment_status' => (
			$data['BillingGeneration']['amount_received'] >= $data['BillingGeneration']['billing_amount']
		) ? 'paid' : 'not paid',
				// 'contract_type' => $data['ClientContract']['contract_type'],
			];
			$clients[] = $clientData;
		}



		// Fetch distinct years from due_date
		$yearsRaw = $this->Invoice->query(
			$this->Invoice->getDistinctYears($conditions)
		);
		$availableYears = array_values(array_filter(array_map(function ($row) {
			return isset($row[0]['year']) ? intval($row[0]['year']) : null;
		}, $yearsRaw)));

		$response = array(
			'ok' => true,
			'data' => array_values($clients),
			'paginator' => $this->request->params['paging']['Invoice'],
			'conditionPrint' => $conditionPrint,
			'availableYears' => $availableYears,
		);

		$this->set(array(
			'response' => @$response,
			'_serialize' => 'response'
		));
	}


	public function view($id = null)
	{
		//database table name
		$tmpData = $this->BillingGeneration->find('all', array(
			'conditions' => array('BillingGeneration.client_id' => $id, 'BillingGeneration.visible' => true),

		));
		$tmpData['Client'] = Set::extract('ClientManagement', $this->ClientManagement->find('first', array(
			'conditions' => array('ClientManagement.id' => $id, 'ClientManagement.visible' => true),
			'fields' => array('client_name', 'contract_type', 'billing_amount', 'billing_type'),

		)));



		$response = array(
			'data' => $tmpData,

			'ok' => true

		);

		$this->set(array(

			'response' => $response,

			'_serialize' => 'response',

		));
	}


	// public function add()
	// {
	// 	// Get client data
	// 	$main = $this->request->data['Client'];

	// 	// Get billing generation data (single object)
	// 	$billingGeneration = $this->request->data['billingGeneration'];

	// 	// Get client ID
	// 	$id = $main['client_id'];

	// 	// Ensure billingGeneration data is not empty
	// 	if (!empty($billingGeneration)) {

	// 		// Add client data (client_id, index_number, billing_amount) to the billingGeneration
	// 		$billingGeneration['client_id'] = $id;
	// 		$billingGeneration['index_number'] = $main['index_number']; // From Client
	// 		$billingGeneration['billing_amount'] = $main['billing_amount']; // From Client

	// 		if (isset($billingGeneration['date'])) {
	// 			// Convert the date from MM/dd/yyyy to yyyy-MM-dd format
	// 			$billingGeneration['date'] = date('Y-m-d', strtotime($billingGeneration['date']));
	// 		}

	// 		// Now save the single billing generation data
	// 		if (!$this->BillingGeneration->save($billingGeneration)) {
	// 			// If saving fails, send an error response
	// 			$response = array(
	// 				'ok' => false,
	// 				'msg' => 'Data could not be saved this time.',
	// 			);
	// 			$this->set(array(
	// 				'response' => $response,
	// 				'_serialize' => 'response',
	// 			));
	// 			return;
	// 		}

	// 		// Prepare success response if billing generation saved successfully
	// 		$response = array(
	// 			'ok' => true,
	// 			'msg' => 'Data has been saved.',
	// 		);

	// 		// Log the action (e.g., adding a new client billing generation)
	// 		$this->UserLog->addLogs('ClientManagement', 'Add', $main['reference_number']);
	// 	} else {
	// 		// If no billing generation data, send failure response
	// 		$response = array(
	// 			'ok' => false,
	// 			'msg' => 'No billing generation data provided.',
	// 		);
	// 	}

	// 	// Return the response
	// 	$this->set(array(
	// 		'response' => $response,
	// 		'_serialize' => 'response',
	// 	));
	// }

	// public function edit($id = null)
	// {

	// 	$main = $this->request->data['Client'];


	// 	if (isset($main['verified'])) {

	// 		$verifiedValue = $main['verified'] ? 1 : 0;


	// 		$clientData = array(
	// 			'id' => $id,
	// 			'verified' => $verifiedValue,
	// 		);


	// 		if (!$this->Client->save($clientData)) {

	// 			$response = array(
	// 				'ok' => false,
	// 				'msg' => 'Failed to update the client verification status.',
	// 			);
	// 			$this->set(array(
	// 				'response' => $response,
	// 				'_serialize' => 'response',
	// 			));
	// 			return;
	// 		}


	// 		$response = array(
	// 			'ok' => true,
	// 			'msg' => 'Client verification status has been updated.',
	// 		);


	// 	} else {
	// 		$response = array(
	// 			'ok' => false,
	// 			'msg' => 'No verification status provided.',
	// 		);
	// 	}

	// 	// Return the response
	// 	$this->set(array(
	// 		'response' => $response,
	// 		'_serialize' => 'response',
	// 	));
	// }



	// public function delete($id = null)
	// {

	// 	$this->BillingGeneration->id = $id;

	// 	if ($this->ClientManagement->hide($id)) {

	// 		$response = array(

	// 			'ok' => true,

	// 			'msg' => 'Deleted.',

	// 			'data' => $this->request->data,

	// 		);

	// 		$this->loadModel('UserLog');

	// 		$this->UserLog->addLogs('ClientManagement', 'Delete');

	// 	} else {

	// 		$response = array(

	// 			'ok' => false,

	// 			'msg' => 'Not deleted.',

	// 			'data' => $this->request->data,

	// 		);

	// 	}



	// 	$this->set(array(

	// 		'response' => $response,

	// 		'_serialize' => 'response',

	// 	));

	// }


	// public function api_processed($id = null)
	// {
	// 	$data = $this->request->data;


	// 	$this->BillingGeneration->query("UPDATE billing_generations SET processed = 1 WHERE id = $id");
	// 	$response = array(
	// 		'ok' => true,
	// 		'msg' => 'Saved.',
	// 	);


	// 	// Return the response
	// 	$this->set(array(
	// 		'response' => $response,
	// 		'_serialize' => 'response',
	// 	));
	// }




}
