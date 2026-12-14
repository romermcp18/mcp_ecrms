<?php

App::uses('BarcodeHelper', 'Controller');
App::uses('CakeEmail', 'Network/Email');

class BillingConfirmationsController extends AppController
{

	public $layout = null;

	public $uses = array(

		'ClientManagement',

		'ClientManagementEmail',

		'Client',

		'UserLog',

		'ClientUpload',

		'BillingGeneration',

		'BillingProcessing',

		'BillingConfirmation',

		'ClientfileUpload',

		'ClientContract',

	);

	public function beforeFilter()
	{
		parent::beforeFilter();

	        $this->Auth->allow('download');

		if ($this->action !== 'download') {
			$this->RequestHandler->ext = 'json';
		} else {
			$this->autoRender = false;
		}
	}
	public function download($token = null)
	{
		$this->autoRender = false;

		$id   = $this->decryptId($token);
		$file = $this->ClientUpload->findById($id);

		if (!$file) {
			echo 'File not found.';
			exit;
		}

		$filePath = APP . 'webroot/uploads/client_files/'
			. $file['ClientUpload']['client_id'] . '/'
			. $file['ClientUpload']['file_name'];

		if (!file_exists($filePath)) {
			echo 'File not found on disk.';
			exit;
		}

		$mimeType = mime_content_type($filePath);
		header('Content-Type: ' . $mimeType);
		header('Content-Disposition: inline; filename="' . basename($filePath) . '"');
		header('Content-Length: ' . filesize($filePath));
		header('Cache-Control: no-cache');
		readfile($filePath);
		exit;
	}
	// public function index()
	// {

	// 	$page = isset($this->request->query['page']) ? $this->request->query['page'] : 1;

	// 	$conditions = array();

	// 	$conditionPrint = '';

	// 	$conditions['search'] = '';

	// 	if (isset($this->request->query['search'])) {

	// 		$search = $this->request->query['search'];

	// 		$conditions['search'] = $search;

	// 		$conditionPrint .= '&search=' . $search;

	// 	}

	// 	$conditions['date'] = '';

	// 	if (isset($this->request->query['date'])) {

	// 		$date = date('Y-m-d', strtotime($this->request->query['date']));

	// 		$conditions['date'] = "AND ClientContract.contract_date = '$date'";

	// 		$conditionPrint .= '&date=' . $date;


	// 	}

	// 	if (isset($this->request->query['startDate'])) {

	// 		$start = date('Y-m-d', strtotime($this->request->query['startDate']));

	// 		$end = date('Y-m-d', strtotime($this->request->query['endDate']));

	// 		$conditions['date'] = "AND ClientManagement.created >= '$start' AND ClientManagement.created <= '$end'";

	// 		$conditionPrint .= '&startDate=' . $start . '&endDate=' . $end;


	// 	}


	// 	$this->paginate = array(

	// 		'BillingConfirmation' => array(

	// 			'limit' => 25,

	// 			'page' => $page,

	// 			'conditions' => $conditions

	// 		)
	// 	);

	// 	$tmpData = $this->paginate('BillingConfirmation');



	// 	$clients = array();
	// 	if (!empty($tmpData)) {
	// 		foreach ($tmpData as $datas) {

	// 			$emails = $this->ClientManagementEmail->find(
	// 				'all',
	// 				array(
	// 					'conditions' => array(

	// 						'ClientManagementEmail.client_id' => $datas['ClientManagement']['id']
	// 					)
	// 				)
	// 			);

	// 			$clients[] = array(

	// 				'client_name' => $datas['ClientManagement']['client_name'],
	// 				'contract_type' => $datas['ClientContract']['contract_type'],
	// 				'gross_contract_amount' => $datas['ClientContract']['gross_contract_amount'],
	// 				'billing_type' => $datas['ClientContract']['billing_type'],
	// 				'term' => $datas['ClientContract']['term'],
	// 				'contract_status' => $datas['ClientContract']['contract_status'],


	// 				'id' => $datas['BillingGeneration']['id'],
	// 				'billing_amount' => $datas['BillingGeneration']['billing_amount'],
	// 				'invoice_number' => $datas['BillingGeneration']['invoice_number'],
	// 				'recepient' => $datas['BillingGeneration']['recepient'],
	// 				'date_issued' => fdate($datas['BillingGeneration']['date_issued'], "m/d/Y"),
	// 				'office' => $datas['BillingGeneration']['office'],
	// 				'address' => $datas['BillingGeneration']['address'],
	// 				'contract_period' => $datas['BillingGeneration']['contract_period'],
	// 				'done' => $datas['BillingGeneration']['done'],
	// 				'verified' => $datas['BillingGeneration']['verified'],
	// 				'contract_id' => $datas['BillingGeneration']['contract_id'],
	// 				'processed' => $datas['BillingGeneration']['processed'],
	// 				'emails' => $emails,

	// 			);

	// 		}

	// 	}

	// 	$response = array(

	// 		'ok' => true,

	// 		'data' => $clients,

	// 		'paginator' => $this->request->params['paging']['BillingConfirmation'],

	// 		'conditionPrint' => $conditionPrint,

	// 	);

	// 	$this->set(array(

	// 		'response' => @$response,

	// 		'_serialize' => 'response'

	// 	));

	// }






	public function index()
	{

		$page = isset($this->request->query['page']) ? $this->request->query['page'] : 1;

		$page2 = isset($this->request->query['page2']) ? $this->request->query['page2'] : 1;


		$conditions = array();
		$conditionPrint = '';

		$conditions['search'] = '';

		if (isset($this->request->query['search'])) {
			$search = $this->request->query['search'];
			$conditions['search'] = $search;
			$conditionPrint .= '&search=' . $search;
		}

		$conditions['search2'] = '';

		if (isset($this->request->query['search2'])) {
			$search2 = $this->request->query['search2'];
			$conditions['search2'] = $search2;
			$conditionPrint .= '&search2=' . $search2;
		}

		$conditions['date'] = '';

		if (isset($this->request->query['date'])) {
			$date = date('Y-m-d', strtotime($this->request->query['date']));
			$conditions['date'] = "AND ClientContract.contract_date = '$date'";
			$conditionPrint .= '&date=' . $date;
		}

		// if (isset($this->request->query['startDate'])) {
		// 	$start = date('Y-m-d', strtotime($this->request->query['startDate']));
		// 	$end = date('Y-m-d', strtotime($this->request->query['endDate']));
		// 	$conditions['date'] = "AND Bill.created >= '$start' AND Bill.created <= '$end'";
		// 	$conditionPrint .= '&startDate=' . $start . '&endDate=' . $end;
		// }


		$conditions['tab'] = '';

		if (isset($this->request->query['tab'])) {
			$tab = $this->request->query['tab'];
			$conditions['tab'] = " AND ClientContract.contract_type = '$tab' AND BillingGeneration.done = 0";
			$conditionPrint .= '&tab=' . $tab;
		}


		$conditions['tabC'] = '';

		if (isset($this->request->query['tabC'])) {
			$tabC = $this->request->query['tabC'];
			$conditions['tabC'] = " AND ClientContract.contract_type = '$tabC' AND BillingGeneration.done = 1";
			$conditionPrint .= '&tabC=' . $tabC;
		}


		$conditions['quarter'] = '';

		if (isset($this->request->query['quarter']) && $this->request->query['quarter'] != '') {
			$quarter = $this->request->query['quarter'];
			$conditions['quarter'] = "AND BillingGeneration.contract_period = '$quarter' AND BillingGeneration.done = 0";
			$conditionPrint .= '&quarter=' . $quarter;
		}


		$conditions['month'] = '';

		if (isset($this->request->query['month']) && $this->request->query['month'] != '') {
			$month = $this->request->query['month'];
			$conditions['month'] = "AND BillingGeneration.contract_period = '$month' AND BillingGeneration.done = 0";
			$conditionPrint .= '&month=' . $month;
		}


		$conditions['tranche'] = '';

		if (isset($this->request->query['tranche']) && $this->request->query['tranche'] != '') {
			$tranche = $this->request->query['tranche'];
			$conditions['tranche'] = "AND BillingGeneration.term = '$tranche' AND BillingGeneration.done = 0";
			$conditionPrint .= '&tranche=' . $tranche;
		}


		$conditions['annual'] = '';

		if (isset($this->request->query['annual']) && $this->request->query['annual'] != '') {
			$annual = $this->request->query['annual'];
			$conditions['annual'] = "AND BillingGeneration.billing_type = '$annual' AND BillingGeneration.done = 0";
			$conditionPrint .= '&annual=' . $annual;
		}


		$conditions['quarterC'] = '';

		if (isset($this->request->query['quarterC']) && $this->request->query['quarterC'] != '') {
			$quarterC = $this->request->query['quarterC'];
			$conditions['quarterC'] = "AND BillingGeneration.contract_period = '$quarterC' AND BillingGeneration.done = 1";
			$conditionPrint .= '&quarterC=' . $quarterC;
		}


		$conditions['monthC'] = '';

		if (isset($this->request->query['monthC']) && $this->request->query['monthC'] != '') {
			$monthC = $this->request->query['monthC'];
			$conditions['monthC'] = "AND BillingGeneration.contract_period = '$monthC' AND BillingGeneration.done = 1";
			$conditionPrint .= '&monthC=' . $monthC;
		}


		$conditions['trancheC'] = '';

		if (isset($this->request->query['trancheC']) && $this->request->query['trancheC'] != '') {
			$trancheC = $this->request->query['trancheC'];
			$conditions['trancheC'] = "AND BillingGeneration.term = '$trancheC' AND BillingGeneration.done = 1";
			$conditionPrint .= '&trancheC=' . $trancheC;
		}


		$conditions['annualC'] = '';

		if (isset($this->request->query['annualC']) && $this->request->query['annualC'] != '') {
			$annualC = $this->request->query['annualC'];
			$conditions['annualC'] = "AND BillingGeneration.billing_type = '$annualC' AND BillingGeneration.done = 1";
			$conditionPrint .= '&annualC=' . $annualC;
		}


		$conditionsUnconfirmed = $conditions;
		$conditionsUnconfirmed['tab'] = isset($conditions['tab']) ? $conditions['tab'] : " AND BillingGeneration.done = 0";
		$conditionsUnconfirmed['search'] = isset($conditions['search']) ? $conditions['search'] : "";


		$this->Paginator->settings = array(
			'BillingConfirmation' => array(
				'limit' => 25,
				'page' => $page,
				'conditions' => $conditionsUnconfirmed,
				'order' => array('BillingGeneration.id' => 'DESC'),
			)
		);

		$tmpDataUnconfirmed = $this->Paginator->paginate('BillingConfirmation');
		$paginatorUnconfirmed = $this->request->params['paging']['BillingConfirmation'];


		$clientUnconfirmed = array();
		foreach ($tmpDataUnconfirmed as $datas) {

			$emails = $this->ClientManagementEmail->find(
				'all',
				array(
					'conditions' => array(

						'ClientManagementEmail.client_id' => $datas['ClientManagement']['id']
					)
				)
			);

			$clientUnconfirmed[] = [


				'client_name' => $datas['ClientManagement']['client_name'],
				'contract_type' => $datas['ClientContract']['contract_type'],
				'gross_contract_amount' => $datas['ClientContract']['gross_contract_amount'],
				'billing_type' => $datas['ClientContract']['billing_type'],
				'term' => $datas['ClientContract']['term'],
				'contract_status' => $datas['ClientContract']['contract_status'],


				'id' => $datas['BillingGeneration']['id'],
				'billing_amount' => $datas['BillingGeneration']['billing_amount'],
				'invoice_number' => $datas['BillingGeneration']['invoice_number'],
				'recepient' => $datas['BillingGeneration']['recepient'],
				'date_issued' => fdate($datas['BillingGeneration']['date_issued'], "m/d/Y"),
				'due_date' => fdate($datas['BillingGeneration']['due_date'], "m/d/Y"),
				'office' => $datas['BillingGeneration']['office'],
				'address' => $datas['BillingGeneration']['address'],
				'contract_period' => $datas['BillingGeneration']['contract_period'],
				'done' => $datas['BillingGeneration']['done'],
				'verified' => $datas['BillingGeneration']['verified'],
				'contract_id' => $datas['BillingGeneration']['contract_id'],
				'processed' => $datas['BillingGeneration']['processed'],
				'emails' => $emails,
			];
		}




		$conditionsConfirmed = $conditions;
		$conditionsConfirmed['tabC'] = isset($conditions['tabC']) ? $conditions['tabC'] : " AND BillingGeneration.done = 1 ";
		$conditionsConfirmed['search2'] = isset($conditions['search2']) ? $conditions['search2'] : "";



		$this->Paginator->settings = array(
			'BillingConfirmation' => array(
				'limit' => 25,
				'page' => $page2,
				'conditions' => $conditionsConfirmed,
				'order' => array('BillingGeneration.id' => 'DESC'),
			)
		);

		$tmpDataConfirmed = $this->Paginator->paginate('BillingConfirmation');
		$paginatorConfirmed = $this->request->params['paging']['BillingConfirmation'];

		$clientConfirmed = array();
		foreach ($tmpDataConfirmed as $datas) {

			$emails = $this->ClientManagementEmail->find(
				'all',
				array(
					'conditions' => array(

						'ClientManagementEmail.client_id' => $datas['ClientManagement']['id']
					)
				)
			);

			$clientConfirmed[] = [


				'client_name' => $datas['ClientManagement']['client_name'],
				'contract_type' => $datas['ClientContract']['contract_type'],
				'gross_contract_amount' => $datas['ClientContract']['gross_contract_amount'],
				'billing_type' => $datas['ClientContract']['billing_type'],
				'term' => $datas['ClientContract']['term'],
				'contract_status' => $datas['ClientContract']['contract_status'],


				'id' => $datas['BillingGeneration']['id'],
				'billing_amount' => $datas['BillingGeneration']['billing_amount'],
				'invoice_number' => $datas['BillingGeneration']['invoice_number'],
				'recepient' => $datas['BillingGeneration']['recepient'],
				'date_issued' => fdate($datas['BillingGeneration']['date_issued'], "m/d/Y"),
				'due_date' => fdate($datas['BillingGeneration']['due_date'], "m/d/Y"),
				'office' => $datas['BillingGeneration']['office'],
				'address' => $datas['BillingGeneration']['address'],
				'contract_period' => $datas['BillingGeneration']['contract_period'],
				'done' => $datas['BillingGeneration']['done'],
				'verified' => $datas['BillingGeneration']['verified'],
				'contract_id' => $datas['BillingGeneration']['contract_id'],
				'processed' => $datas['BillingGeneration']['processed'],
				'emails' => $emails,
			];
		}

		$response = array(
			'ok' => true,
			'unconfirmed' => $clientUnconfirmed,
			'confirmed' => $clientConfirmed,
			'paginatorUnconfirmed' => $paginatorUnconfirmed,
			'paginatorConfirmed' => $paginatorConfirmed,
			'conditionPrint' => $conditionPrint,
		);

		$this->set(array(
			'response' => @$response,
			'_serialize' => 'response'
		));
	}

	public function view($id = null)
	{
		// Fetch BillingGeneration along with the client_name from ClientManagement through ClientContract
		$tmpData = $this->BillingGeneration->find('first', [
			'conditions' => [
				'BillingGeneration.id' => $id,
				'BillingGeneration.visible' => true
			],
			'joins' => [
				[
					'table' => 'client_contracts', // ClientContract table
					'alias' => 'ClientContract',
					'type' => 'INNER',
					'conditions' => ['BillingGeneration.contract_id = ClientContract.id']
				],
				[
					'table' => 'client_managements', // ClientManagement table
					'alias' => 'ClientManagement',
					'type' => 'INNER',
					'conditions' => ['ClientContract.client_id = ClientManagement.id']
				]
			],
			'fields' => ['BillingGeneration.*', 'ClientManagement.client_name'] // Include the client_name from ClientManagement
		]);


		// Fetch the uploaded files associated with this client
		// $clientUploads = $this->ClientUpload->find('all', array(
		// 	'conditions' => array(
		// 		'ClientUpload.client_id' => $id,
		// 		'ClientUpload.submodule' => 2, // Assuming 2 is the submodule for billing confirmation
		// 		'ClientUpload.visible' => 1
		// 	),
		// 	'fields' => array('ClientUpload.file_name', 'ClientUpload.client_id', 'ClientUpload.id'), // Adjust fields as needed
		// ));

		$clientUploads = $this->ClientUpload->find('all', array(
			'conditions' => array(
				'ClientUpload.client_id' => $id,
				'ClientUpload.submodule' => 2,
				'ClientUpload.visible'   => 1
			),
			'fields' => array(
				'ClientUpload.file_name',
				'ClientUpload.client_id',
				'ClientUpload.id'
			),
		));

		// Add encrypted token to each file
		foreach ($clientUploads as &$file) {
			$file['ClientUpload']['token'] = $this->encryptId($file['ClientUpload']['id']);
		}
		// Add the uploaded files to the response data
		$tmpData['ClientUploads'] = $clientUploads;


		$response = array(
			'data' => $tmpData,

			'ok' => true

		);

		$this->set(array(

			'response' => $response,

			'_serialize' => 'response',

		));
	}

	// public function edit($id = null)
	// {

	// 	// Get the data from the request
	// 	$main = $this->request->data['ClientManagement'];

	// 	// You may want to fetch the existing record by $id
	// 	$clientData = $this->BillingGeneration->findById($id);
	// 	if (!$clientData) {
	// 		$response = array(
	// 			'ok' => false,
	// 			'msg' => 'Record not found.',
	// 		);
	// 		$this->set(array(
	// 			'response' => $response,
	// 			'_serialize' => 'response',
	// 		));
	// 		return;
	// 	}

	// 	// Set the data to be saved (assuming $main contains updated values)
	// 	$this->BillingGeneration->id = $id;  // Make sure to set the ID
	// 	$this->BillingGeneration->set($main);

	// 	// Validate and save the data
	// 	if (!$this->BillingGeneration->save($main)) {
	// 		$response = array(
	// 			'ok' => false,
	// 			'msg' => 'Failed to save.',
	// 		);
	// 		$this->set(array(
	// 			'response' => $response,
	// 			'_serialize' => 'response',
	// 		));
	// 		return;
	// 	}

	// 	// Success response
	// 	$response = array(
	// 		'ok' => true,
	// 		'msg' => 'Successfully updated.',
	// 	);
	// 	$this->set(array(
	// 		'response' => $response,
	// 		'_serialize' => 'response',
	// 	));
	// }


	public function api_done($id = null)
	{

		$this->BillingGeneration->query("UPDATE billing_generations SET done = 1 WHERE id = $id");
		$response = array(
			'ok' => true,
			'msg' => 'Saved.',
		);

		$billing = $this->BillingGeneration->find('first', array(
			'conditions' => array('BillingGeneration.id' => $id),
			'contain' => array(
				'ClientContract' => array(
					'ClientManagement'
				)
			)
		));
		$clientName = $billing['ClientContract']['ClientManagement']['client_name'];
		$invoiceNumber = $billing['BillingGeneration']['invoice_number'];


		$this->loadModel('UserLog');
		$this->UserLog->addLogs($clientName . ' - ' . $invoiceNumber, 'Done', null, null, null, 'Billing Confirmation');


		// Return the response
		$this->set(array(
			'response' => $response,
			'_serialize' => 'response',
		));
	}

	public function api_follow_up($id = null)
	{
		$data = $this->request->data;

		$billingData = $this->BillingGeneration->find('first', array(
			'conditions' => array('BillingGeneration.id' => $id),
			'joins' => array(
				array(
					'table' => 'client_contracts',
					'alias' => 'ClientContract',
					'type' => 'INNER',
					'conditions' => array(
						'ClientContract.id = BillingGeneration.contract_id'
					),
				),
				array(
					'table' => 'client_managements',
					'alias' => 'ClientManagement',
					'type' => 'INNER',
					'conditions' => array(
						'ClientManagement.id = ClientContract.client_id'
					),
				),
			),
			'fields' => array(
				'BillingGeneration.*',
				'ClientContract.contract_date',
				'ClientManagement.client_name',
				// 'ClientManagement.id',
				'ClientContract.billing_type'
			),
		));


		if (!empty($billingData)) {
			$invoiceNumber = $billingData['BillingGeneration']['invoice_number'];
			$clientName = $billingData['ClientManagement']['client_name'];
			$contractPeriod = $billingData['BillingGeneration']['contract_period'];
			$contractDate = $billingData['ClientContract']['contract_date'];
			$dueDate = $billingData['BillingGeneration']['due_date'];
			$serviceFor = $billingData['BillingGeneration']['service_for'];
			$amount = $billingData['BillingGeneration']['billing_amount'];
			$term = $billingData['BillingGeneration']['term'];
			$billingType = $billingData['BillingGeneration']['billing_type'];
			// $dateCovered = $this->calculateDateCovered($contractPeriod, $contractDate);
			$from = new DateTime($billingData['BillingGeneration']['from']);
			$to = new DateTime($billingData['BillingGeneration']['to']);
			$dateCovered = $from->format('F j, Y') . ' - ' . $to->format('F j, Y');

			$emailData = array(
				'invoice_number' => $invoiceNumber,
				'current_date' => date("F j, Y"),
				'client_name' => $clientName,
				'service_for' => $serviceFor,
				'due_date' => date("F j, Y", strtotime($dueDate)),
				'date_covered' => $dateCovered,
				'billing_amount' => $amount,
				'contract_period' => $contractPeriod,
				'billing_type' => $billingType,
				'term' => $term
			);


			$email = $data['recipient_email'];
			$name = 'MYCREATIVEPANDA';


			if ($email != '') {
				$Email = new CakeEmail();
				$Email->emailFormat('html');
				$Email->template('bill-follow-up', 'mytemplate');


				$Email->viewVars($emailData);


				$Email->to($email, $name);
				$Email->cc('reports@mycreativepanda.ph');
				// $Email->cc('avernold@mycreativepanda.ph');
				$Email->subject('MCP INC - BILLING INVOICE REMINDER');
				$Email->from(array($this->Global->Settings('email') => 'My Creative Panda Inc.'));
				$Email->replyTo('billing@mycreativepanda.ph');
				$Email->send();
			}




			$response = array(
				'ok' => true,
				'msg' => 'Saved.',
			);

			$this->loadModel('UserLog');
			$this->UserLog->addLogs($clientName . ' - ' . $invoiceNumber, 'Follow up email Sent', null, null, null, 'Billing Confirmation');
		} else {

			$response = array(
				'ok' => false,
				'msg' => 'Billing data not found.',
			);
		}


		$this->set(array(
			'response' => $response,
			'_serialize' => 'response',
		));
	}

	public function api_upload_file($id = null)
	{

		if (isset($_SERVER["CONTENT_TYPE"]) && strpos($_SERVER["CONTENT_TYPE"], "application/json") !== false)
			$_POST = array_merge($_POST, (array) json_decode(trim(file_get_contents('php://input')), true));


		$this->request->data = json_decode($_POST['data'], true);



		$file = $this->request->data['ClientfileUpload'];

		if (!isset($this->request->data['ClientManagement']['id'])) {
			$response = [
				'ok' => false,
				'msg' => 'Client data is missing or invalid.'
			];
			$this->set([
				'response' => $response,
				'_serialize' => 'response',
			]);
			return;
		}

		if (isset($_FILES['file']) && $_FILES['file']['error'] == 0) {
			$file = $_FILES['file'];


			if (!file_exists('uploads'))
				mkdir('uploads');

			if (!file_exists('uploads/client_files'))
				mkdir('uploads/client_files');


			$clientDirectory = 'uploads/client_files/' . $id;


			if (!file_exists($clientDirectory)) {
				mkdir($clientDirectory, 0777, true);
			}


			$fileExtension = pathinfo($file['name'], PATHINFO_EXTENSION);
			$fileBaseName = pathinfo($file['name'], PATHINFO_FILENAME);
			$uniqueFileName = $fileBaseName . '_' . time() . '.' . $fileExtension;


			$targetPath = $clientDirectory . '/' . $uniqueFileName;


			move_uploaded_file($file['tmp_name'], $targetPath);


			$fileData = [
				'client_id' => $id,
				'file_name' => $uniqueFileName,
				'submodule' => 2, // 2 means submodule billing confirmation
				'visible' => 1,
				'created' => date('Y-m-d H:i:s'),
				'modified' => date('Y-m-d H:i:s')
			];


			if ($this->ClientUpload->save($fileData)) {

				$response = [
					'ok' => true,
					'msg' => 'File has been uploaded and saved.',
					'file_name' => $uniqueFileName
				];
			} else {

				$response = [
					'ok' => false,
					'msg' => 'File data could not be saved in the database.'
				];
			}
		} else {

			$response = [
				'ok' => false,
				'msg' => 'No file uploaded or there was an error with the file.'
			];
		}


		$this->set([
			'response' => $response,
			'_serialize' => 'response',
		]);
	}


	public function calculateDateCovered($contractPeriod, $contractDate)
	{
		// Check if the contract date is provided and valid
		if (empty($contractDate)) {
			return "Invalid Date";
		}

		// Attempt to parse the date using the correct format 'Y-m-d'
		$start = DateTime::createFromFormat('Y-m-d', $contractDate);
		if (!$start) {
			return "Invalid Date";  // If parsing failed, return "Invalid Date"
		}

		// Extract the month and year from the parsed date
		$startMonth = (int) $start->format('m');  // 1-based month (1 = January, 12 = December)
		$startYear = (int) $start->format('Y');

		$startQuarterDate = $start;
		$endQuarterDate = $start;

		// Calculate the start and end dates based on the contract period
		switch ($contractPeriod) {
			case "1st Quarter":
				$startQuarterDate = new DateTime();
				$startQuarterDate->setDate($startYear, $startMonth, $start->format('d')); // January, February, March
				$endQuarterDate = new DateTime();
				$endQuarterDate->setDate($startYear, $startMonth + 2, $start->format('d')); // March, April, May
				break;
			case "2nd Quarter":
				$startQuarterDate = new DateTime();
				$startQuarterDate->setDate($startYear, $startMonth + 3, $start->format('d')); // April, May, June
				$endQuarterDate = new DateTime();
				$endQuarterDate->setDate($startYear, $startMonth + 5, $start->format('d')); // June, July, August
				break;
			case "3rd Quarter":
				$startQuarterDate = new DateTime();
				$startQuarterDate->setDate($startYear, $startMonth + 6, $start->format('d')); // July, August, September
				$endQuarterDate = new DateTime();
				$endQuarterDate->setDate($startYear, $startMonth + 8, $start->format('d')); // September, October, November
				break;
			case "4th Quarter":
				$startQuarterDate = new DateTime();
				$startQuarterDate->setDate($startYear, $startMonth + 9, $start->format('d')); // October, November, December
				$endQuarterDate = new DateTime();
				$endQuarterDate->setDate($startYear, $startMonth + 11, $start->format('d')); // December, January, February
				break;
			default:
				// If no valid contract period is specified, return the start date itself
				return "Invalid Contract Period";
		}

		// Ensure that the dates are valid
		if (!$startQuarterDate || !$endQuarterDate) {
			return "Invalid Date Range";
		}

		// Format the dates as needed (e.g., "March 1, 2025 - May 31, 2025")
		return $startQuarterDate->format('F j, Y') . " - " . $endQuarterDate->format('F j, Y');
	}
}
