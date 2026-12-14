<?php

App::uses('BarcodeHelper', 'Controller');
App::uses('CakeEmail', 'Network/Email');

class BillingCollectiblesController extends AppController
{

	public $layout = null;

	public $uses = array(

		'ClientManagement',

		'Client',

		'UserLog',

		'ClientUpload',

		'BillingGeneration',

		'BillingProcessing',

		'BillingConfirmation',

		'BillingCollectible',

		'ClientManagementEmail',

		'ClientfileUpload',

		'ClientContract',

	);

	// public function beforeFilter()
	// {

	// 	parent::beforeFilter();

	// 	$this->RequestHandler->ext = 'json';
	// }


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

	public function download($id = null)
	{
		$this->autoRender = false;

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

		$conditions['tab'] = '';

		if (isset($this->request->query['tab'])) {
			$tab = $this->request->query['tab'];
			$conditions['tab'] = " AND ClientContract.contract_type = '$tab' AND BillingGeneration.payment_status = 0";
			$conditionPrint .= '&tab=' . $tab;
		}

		$conditions['tabPaid'] = '';

		if (isset($this->request->query['tabPaid'])) {
			$tabPaid = $this->request->query['tabPaid'];
			$conditions['tabPaid'] = " AND ClientContract.contract_type = '$tabPaid' AND BillingGeneration.payment_status = 1";
			$conditionPrint .= '&tabPaid=' . $tabPaid;
		}


		$conditions['quarter'] = '';

		if (isset($this->request->query['quarter']) && $this->request->query['quarter'] != '') {
			$quarter = $this->request->query['quarter'];
			$conditions['quarter'] = "AND BillingGeneration.contract_period = '$quarter' AND BillingGeneration.payment_status = 0";
			$conditionPrint .= '&quarter=' . $quarter;
		}


		$conditions['month'] = '';

		if (isset($this->request->query['month']) && $this->request->query['month'] != '') {
			$month = $this->request->query['month'];
			$conditions['month'] = "AND BillingGeneration.contract_period = '$month' AND BillingGeneration.payment_status = 0";
			$conditionPrint .= '&month=' . $month;
		}


		$conditions['tranche'] = '';

		if (isset($this->request->query['tranche']) && $this->request->query['tranche'] != '') {
			$tranche = $this->request->query['tranche'];
			$conditions['tranche'] = "AND BillingGeneration.term = '$tranche' AND BillingGeneration.payment_status = 0";
			$conditionPrint .= '&tranche=' . $tranche;
		}


		$conditions['annual'] = '';

		if (isset($this->request->query['annual']) && $this->request->query['annual'] != '') {
			$annual = $this->request->query['annual'];
			$conditions['annual'] = "AND BillingGeneration.billing_type = '$annual' AND BillingGeneration.payment_status = 0";
			$conditionPrint .= '&annual=' . $annual;
		}


		$conditions['quarterPaid'] = '';

		if (isset($this->request->query['quarterPaid']) && $this->request->query['quarterPaid'] != '') {
			$quarterPaid = $this->request->query['quarterPaid'];
			$conditions['quarterPaid'] = "AND BillingGeneration.contract_period = '$quarterPaid' AND BillingGeneration.payment_status = 1";
			$conditionPrint .= '&quarterPaid=' . $quarterPaid;
		}


		$conditions['monthPaid'] = '';

		if (isset($this->request->query['monthPaid']) && $this->request->query['monthPaid'] != '') {
			$monthPaid = $this->request->query['monthPaid'];
			$conditions['monthPaid'] = "AND BillingGeneration.contract_period = '$monthPaid' AND BillingGeneration.payment_status = 1";
			$conditionPrint .= '&monthPaid=' . $monthPaid;
		}


		$conditions['tranchePaid'] = '';

		if (isset($this->request->query['tranchePaid']) && $this->request->query['tranchePaid'] != '') {
			$tranchePaid = $this->request->query['tranchePaid'];
			$conditions['tranchePaid'] = "AND BillingGeneration.term = '$tranchePaid' AND BillingGeneration.payment_status = 1";
			$conditionPrint .= '&tranchePaid=' . $tranchePaid;
		}


		$conditions['annualPaid'] = '';

		if (isset($this->request->query['annualPaid']) && $this->request->query['annualPaid'] != '') {
			$annualPaid = $this->request->query['annualPaid'];
			$conditions['annualPaid'] = "AND BillingGeneration.billing_type = '$annualPaid' AND BillingGeneration.payment_status = 1";
			$conditionPrint .= '&annualPaid=' . $annualPaid;
		}


		// if (isset($this->request->query['startDate'])) {
		// 	$start = date('Y-m-d', strtotime($this->request->query['startDate']));
		// 	$end = date('Y-m-d', strtotime($this->request->query['endDate']));
		// 	$conditions['date'] = "AND ClientManagement.created >= '$start' AND ClientManagement.created <= '$end'";
		// 	$conditionPrint .= '&startDate=' . $start . '&endDate=' . $end;
		// }


		$conditionsUnpaid = $conditions; // clone base conditions
		$conditionsUnpaid['tab'] = isset($conditions['tab']) ? $conditions['tab'] : " AND BillingGeneration.payment_status = 0";
		$conditionsUnpaid['search'] = isset($conditions['search']) ? $conditions['search'] : "";



		$this->Paginator->settings = array(
			'BillingCollectible' => array(
				'limit' => 25,
				'page' => $page,
				'conditions' => $conditionsUnpaid,
				'order' => array('BillingGeneration.id' => 'DESC'),
			)
		);
		$tmpDataUnpaid = $this->Paginator->paginate('BillingCollectible');
		$paginatorUnpaid = $this->request->params['paging']['BillingCollectible'];


		$clientUnpaid = array();

		$clientUnpaid = array();
		foreach ($tmpDataUnpaid as $datas) {
			$clientUnpaid[] = [
				'id' => $datas['BillingGeneration']['id'],
				'reference_number' => $datas['ClientManagement']['reference_number'],
				'client_name' => $datas['ClientManagement']['client_name'],
				'contract_type' => $datas['ClientContract']['contract_type'],
				'gross_contract_amount' => $datas['ClientContract']['gross_contract_amount'],
				'billing_type' => $datas['ClientContract']['billing_type'],
				'term' => $datas['BillingGeneration']['term'],
				'billing_amount' => $datas['BillingGeneration']['billing_amount'],
				'amount_received' => $datas['BillingGeneration']['amount_received'],
				'contract_status' => $datas['ClientContract']['contract_status'],
				'invoice_number' => $datas['BillingGeneration']['invoice_number'],
				'recepient' => $datas['BillingGeneration']['recepient'],
				'date_issued' => fdate($datas['BillingGeneration']['date_issued'], "m/d/Y"),
				'due_date' => fdate($datas['BillingGeneration']['due_date'], "m/d/Y"),
				'office' => $datas['BillingGeneration']['office'],
				'address' => $datas['BillingGeneration']['address'],
				'contract_period' => $datas['BillingGeneration']['contract_period'],
				'contract' => $datas['BillingGeneration']['contract'],
				'verified' => $datas['BillingGeneration']['verified'],
				'contract_id' => $datas['BillingGeneration']['contract_id'],
				'transaction_id' => $datas['BillingGeneration']['transaction_id'],
				'processed' => $datas['BillingGeneration']['processed'],
				'payment_status' => $datas['BillingGeneration']['payment_status'],
			];
		}

		$conditionsPaid = $conditions;
		$conditionsPaid['tabPaid'] = isset($conditions['tabPaid']) ? $conditions['tabPaid'] : " AND BillingGeneration.payment_status = 1";
		$conditionsPaid['search2'] = isset($conditions['search2']) ? $conditions['search2'] : "";

		$this->Paginator->settings = array(
			'BillingCollectible' => array(
				'limit' => 25,
				'page' => $page2,
				'conditions' => $conditionsPaid,
				'order' => array('BillingGeneration.id' => 'DESC'),
			)
		);

		$tmpDataPaid = $this->Paginator->paginate('BillingCollectible');
		$paginatorPaid = $this->request->params['paging']['BillingCollectible'];



		$clientPaid = array();
		foreach ($tmpDataPaid as $datas) {
			$clientPaid[] = [
				'id' => $datas['BillingGeneration']['id'],
				'reference_number' => $datas['ClientManagement']['reference_number'],
				'client_name' => $datas['ClientManagement']['client_name'],
				'contract_type' => $datas['ClientContract']['contract_type'],
				'gross_contract_amount' => $datas['ClientContract']['gross_contract_amount'],
				'billing_type' => $datas['ClientContract']['billing_type'],
				'term' => $datas['BillingGeneration']['term'],
				'billing_amount' => $datas['BillingGeneration']['billing_amount'],
				'amount_received' => $datas['BillingGeneration']['amount_received'],
				'contract_status' => $datas['ClientContract']['contract_status'],
				'invoice_number' => $datas['BillingGeneration']['invoice_number'],
				'recepient' => $datas['BillingGeneration']['recepient'],
				'date_issued' => fdate($datas['BillingGeneration']['date_issued'], "m/d/Y"),
				'due_date' => fdate($datas['BillingGeneration']['due_date'], "m/d/Y"),
				'office' => $datas['BillingGeneration']['office'],
				'address' => $datas['BillingGeneration']['address'],
				'contract_period' => $datas['BillingGeneration']['contract_period'],
				'verified' => $datas['BillingGeneration']['verified'],
				'contract_id' => $datas['BillingGeneration']['contract_id'],
				'transaction_id' => $datas['BillingGeneration']['transaction_id'],
				'processed' => $datas['BillingGeneration']['processed'],
				'payment_status' => $datas['BillingGeneration']['payment_status'],
			];
		}

		$response = array(
			'ok' => true,
			'unpaid' => $clientUnpaid,
			'paid' => $clientPaid,
			'paginatorUnpaid' => $paginatorUnpaid,
			'paginatorPaid' => $paginatorPaid,
			'conditionPrint' => $conditionPrint,
		);

		$this->set(array(
			'response' => @$response,
			'_serialize' => 'response'
		));
	}

	public function view($id = null)
	{
		$tmpData = $this->BillingGeneration->find('first', array(
			'conditions' => array('BillingGeneration.id' => $id, 'BillingGeneration.visible' => true),
		));

		if (!$tmpData) {
			$response = array(
				'message' => 'Billing Generation not found.',
				'ok' => false,
			);
			$this->set(array(
				'response' => $response,
				'_serialize' => 'response',
			));
			return;
		}

		$clientContract = $this->ClientContract->find('first', array(
			'conditions' => array('ClientContract.id' => $tmpData['BillingGeneration']['contract_id'], 'ClientContract.visible' => true),
			'fields' => array('client_id'),
		));

		if (!$clientContract) {
			$response = array(
				'message' => 'Client Contract not found.',
				'ok' => false,
			);
			$this->set(array(
				'response' => $response,
				'_serialize' => 'response',
			));
			return;
		}

		$clientData = $this->ClientManagement->find('first', array(
			'conditions' => array('ClientManagement.id' => $clientContract['ClientContract']['client_id'], 'ClientManagement.visible' => true),
			'fields' => array('client_name', 'id'),
		));

		if (!$clientData) {
			$response = array(
				'message' => 'Client not found.',
				'ok' => false,
			);
			$this->set(array(
				'response' => $response,
				'_serialize' => 'response',
			));
			return;
		}

		// $clientEmails = $this->ClientManagementEmail->find('list', array(
		// 	'conditions' => array('ClientManagementEmail.client_id' => $clientContract['ClientContract']['client_id']),
		// 	'fields' => array('ClientManagementEmail.email_address'),
		// ));

		$clientEmails = $this->ClientManagementEmail->find('list', array(
			'conditions' => array('ClientManagementEmail.client_id' => $clientContract['ClientContract']['client_id']),
			'fields'     => array('ClientManagementEmail.id', 'ClientManagementEmail.email_address'),
		));

		// Prepend static ALL option
		array_unshift($clientEmails, 'ALL');

		$clientUploads = $this->ClientUpload->find('all', array(
			'conditions' => array(
				'ClientUpload.client_id' => $id,
				'ClientUpload.submodule' => 3, // 3 means submodule billing collectible
				'ClientUpload.visible' => true
			),
			'fields' => array('ClientUpload.id', 'ClientUpload.file_name', 'ClientUpload.client_id'),
		));

		$clientData['ClientManagement']['ClientUploads'] = $clientUploads;

		$clientData['ClientManagement']['ClientContract'] = $clientContract;

		$tmpData['Client'] = array(
			'id' => $clientData['ClientManagement']['id'],
			'client_name' => $clientData['ClientManagement']['client_name'],
			'emails' => $clientEmails,
			'ClientUploads' => $clientData['ClientManagement']['ClientUploads'],
			'ClientContract' => $clientData['ClientManagement']['ClientContract'],
		);

		$response = array(
			'data' => $tmpData,
			'ok' => true,
		);

		$this->set(array(
			'response' => $response,
			'_serialize' => 'response',
		));
	}


	public function api_collect_payment($id = null)
	{
		$data = $this->request->data;

		$date_of_payment = fdate($data['date_of_payment'], 'Y-m-d');
		$amount_received = $data['amount_received'];
		$billing_amount = $data['billing_amount'];
		$clientName = $data['client_name'];
		$invoiceNumber = $data['invoice_number'];
		$checkNumber = $data['check_number'];
		$issuedBank = $data['issued_bank'];


		$count_billing = $this->BillingGeneration->find('count', array(
			'conditions' => array(
				'BillingGeneration.visible' => true,
				'BillingGeneration.processed' => 1,
			)
		));



		function generateTransactionID($transactionCount)
		{
			$randomNumber = str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT);
			$monthYear = date('mY');
			$count = str_pad($transactionCount, 4, '0', STR_PAD_LEFT);

			return "{$randomNumber}-{$monthYear}-{$count}";
		}

		$payment_status = 1;

		$data = [
			'id' => $id,
			'date_of_payment' => $date_of_payment,
			'amount_received' => $amount_received,
			'billing_amount' => $billing_amount,
			'payment_status' => $payment_status,
			'transaction_id' => generateTransactionID($count_billing),
			'check_number' => $check_number,
			'issued_bank' => $issued_bank,
		];


		$this->BillingGeneration->save($data);


		$response = array(
			'ok' => true,
			'msg' => 'Saved.',
		);

		$this->loadModel('UserLog');
		$this->UserLog->addLogs($clientName . ' - ' . $invoiceNumber, 'Collect Payment', null, null, null, 'Billing Collectible');


		// Return the response
		$this->set(array(
			'response' => $response,
			'_serialize' => 'response',
		));
	}


	// public function api_sendOR($id = null)
	// {
	// 	$data = $this->request->data;

	// 	$billingData = $this->request->data['billingData'];
	// 	$files = $billingData['Client']['ClientUploads'];
	// 	$selected = $this->request->data['files'];

	// 	if (!empty($billingData)) {
	// 		$invoiceNumber = $billingData['BillingGeneration']['invoice_number'];
	// 		$amount = $billingData['BillingGeneration']['billing_amount'];
	// 		$serviceFor = $billingData['BillingGeneration']['service_for'];
	// 		$amountReceived = $billingData['BillingGeneration']['amount_received'];

	// 		$clientData = $this->ClientManagement->find('first', array(
	// 			'conditions' => array('ClientManagement.id' => $id)
	// 		));

	// 		if (!empty($clientData)) {
	// 			$clientName = $clientData['ClientManagement']['client_name'];
	// 		} else {
	// 			$clientName = 'Unknown Client';
	// 		}

	// 		$emailData = array(
	// 			'invoice_number' => $invoiceNumber,
	// 			'current_date' => date("F j, Y"),
	// 			'billing_amount' => $amount,
	// 			'client_name' => $clientName,
	// 			'service_for' => $serviceFor,
	// 			'amount_received' => $amountReceived
	// 		);

	// 		$email = $data['recipient_email'];
	// 		$fileToAttach = $selected;
	// 		$name = 'MYCREATIVEPANDA';

	// 		if ($email != '') {
	// 			$Email = new CakeEmail();
	// 			$Email->emailFormat('html');
	// 			$Email->template('official-receipt', 'mytemplate');
	// 			$Email->viewVars($emailData);

	// 			if (!empty($fileToAttach)) {
	// 				$filePath = 'uploads/client_files/' . $billingData['BillingGeneration']['id'] . '/' . $fileToAttach;

	// 				if (file_exists($filePath)) {
	// 					// Get MIME type of the file
	// 					$mimeType = mime_content_type($filePath);

	// 					// Prepare the attachment
	// 					$attachmentName = 'official_receipt.' . pathinfo($fileToAttach, PATHINFO_EXTENSION);
	// 					$Email->attachments(array(
	// 						$attachmentName => array(
	// 							'file' => $filePath,
	// 							'mimetype' => $mimeType,
	// 						)
	// 					));
	// 				} else {
	// 					$response = array(
	// 						'ok' => false,
	// 						'msg' => 'File not found.',
	// 					);
	// 					$this->set(array(
	// 						'response' => $response,
	// 						'_serialize' => 'response',
	// 					));
	// 					return;
	// 				}
	// 			}

	// 			// Send the email
	// 			$Email->to($email, $name);
	// 			$Email->cc('reports@mycreativepanda.ph');
	// 			$Email->subject('MY CREATIVE PANDA INC. - OFFICIAL RECEIPT');
	// 			$Email->from(array($this->Global->Settings('email') => 'My Creative Panda Inc.'));
	// 			$Email->replyTo('billing@mycreativepanda.ph');
	// 			$Email->send();

	// 			$response = array(
	// 				'ok' => true,
	// 				'msg' => 'Email sent successfully.',
	// 			);
	// 		} else {
	// 			$response = array(
	// 				'ok' => false,
	// 				'msg' => 'Recipient email not provided.',
	// 			);
	// 		}
	// 	} else {
	// 		$response = array(
	// 			'ok' => false,
	// 			'msg' => 'Billing data not found.',
	// 		);
	// 	}

	// 	$this->loadModel('UserLog');
	// 	$this->UserLog->addLogs($clientName . ' - ' . $invoiceNumber, 'Send OR', null, null, null, 'Billing Collectible');


	// 	$this->set(array(
	// 		'response' => $response,
	// 		'_serialize' => 'response',
	// 	));
	// }

	public function api_sendOR($id = null)
	{
		$data        = $this->request->data;
		$billingData = $this->request->data['billingData'];
		$selected    = $this->request->data['files']; // array of file names now



		if (!empty($billingData)) {
			$invoiceNumber  = $billingData['BillingGeneration']['invoice_number'];
			$amount         = $billingData['BillingGeneration']['billing_amount'];
			$serviceFor     = $billingData['BillingGeneration']['service_for'];
			$amountReceived = $billingData['BillingGeneration']['amount_received'];
			$clientId       = $billingData['Client']['id'] ?? $id;

			$clientData = $this->ClientManagement->find('first', array(
				'conditions' => array('ClientManagement.id' => $id)
			));
			$clientName = !empty($clientData) ? $clientData['ClientManagement']['client_name'] : 'Unknown Client';

			$emailData = array(
				'invoice_number'  => $invoiceNumber,
				'current_date'    => date("F j, Y"),
				'billing_amount'  => $amount,
				'client_name'     => $clientName,
				'service_for'     => $serviceFor,
				'amount_received' => $amountReceived,
			);

			$email = $data['recipient_email'];

			if (!empty($email)) {

				App::uses('CakeEmail', 'Network/Email');
				$Email = new CakeEmail();
				$Email->emailFormat('html');
				$Email->template('official-receipt', 'mytemplate');
				$Email->viewVars($emailData);

				// ── Attach multiple files ────────────────────────────────────
				$attachments   = array();
				$missingFiles  = array();

				if (!empty($selected) && is_array($selected)) {
					foreach ($selected as $fileName) {
						// Find the client_id for this file from ClientUploads
						$uploadRecord = $this->ClientUpload->find('first', array(
							'conditions' => array(
								'ClientUpload.file_name' => $fileName,
								'ClientUpload.client_id' => $clientId,
								'ClientUpload.visible'   => 1,
							)
						));

						if ($uploadRecord) {
							$filePath = WWW_ROOT . 'uploads/client_files/'
								. $uploadRecord['ClientUpload']['client_id'] . '/'
								. $fileName;
						} else {
							// Fallback to billing generation id path
							$filePath = WWW_ROOT . 'uploads/client_files/'
								. $billingData['BillingGeneration']['id'] . '/'
								. $fileName;
						}

						if (file_exists($filePath)) {
							$mimeType      = mime_content_type($filePath);
							$attachmentKey =  pathinfo($fileName, PATHINFO_FILENAME)
								. '.' . pathinfo($fileName, PATHINFO_EXTENSION);

							$attachments[$attachmentKey] = array(
								'file'     => $filePath,
								'mimetype' => $mimeType,
							);
						} else {
							$missingFiles[] = $fileName;
						}
					}
				}

				// Warn if some files missing but continue with found ones
				if (!empty($missingFiles) && empty($attachments)) {
					$response = array(
						'ok'  => false,
						'msg' => 'Files not found: ' . implode(', ', $missingFiles),
					);
					$this->set(array('response' => $response, '_serialize' => 'response'));
					return;
				}

				if (!empty($attachments)) {
					$Email->attachments($attachments);
				}

				// ── Send email ───────────────────────────────────────────────
				$Email->to($email, 'MYCREATIVEPANDA');
				$Email->cc('reports@mycreativepanda.ph');
				$Email->subject('MY CREATIVE PANDA INC. - OFFICIAL RECEIPT');
				$Email->from(array($this->Global->Settings('email') => 'My Creative Panda Inc.'));
				$Email->replyTo('billing@mycreativepanda.ph');
				$Email->send();

				$msg = 'Email sent successfully.';
				if (!empty($missingFiles)) {
					$msg .= ' Note: ' . count($missingFiles) . ' file(s) not found and were skipped.';
				}

				$response = array('ok' => true, 'msg' => $msg);
			} else {
				$response = array('ok' => false, 'msg' => 'Recipient email not provided.');
			}
		} else {
			$response = array('ok' => false, 'msg' => 'Billing data not found.');
		}

		$this->loadModel('UserLog');
		$this->UserLog->addLogs(
			$clientName . ' - ' . $invoiceNumber,
			'Send OR',
			null,
			null,
			null,
			'Billing Collectible'
		);

		$this->set(array('response' => $response, '_serialize' => 'response'));
	}



	public function api_upload_file($id = null)
	{
		if (isset($_SERVER["CONTENT_TYPE"]) && strpos($_SERVER["CONTENT_TYPE"], "application/json") !== false)
			$_POST = array_merge($_POST, (array) json_decode(trim(file_get_contents('php://input')), true));

		$this->request->data = json_decode($_POST['data'], true);


		// debug($_FILES);
		// die();
		// $file = $this->request->data['selectedFile'];
		$main = $this->request->data['BillingGeneration'];

		if (!isset($this->request->data['Client']['id'])) {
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

			// Check if "uploads" and "client_files" directories exist, create them if they don't
			if (!file_exists('uploads'))
				mkdir('uploads');

			if (!file_exists('uploads/client_files'))
				mkdir('uploads/client_files');

			// Use client_id for the directory path instead of contract_id
			$clientId = $this->request->data['Client']['id']; // Fetch client_id from the request
			$clientDirectory = 'uploads/client_files/' . $clientId;


			// Create a directory for the client if it doesn't exist
			if (!file_exists($clientDirectory)) {
				mkdir($clientDirectory, 0777, true);
			}

			// Generate a unique file name based on current timestamp and file extension
			$fileExtension = pathinfo($file['name'], PATHINFO_EXTENSION);
			$fileBaseName = pathinfo($file['name'], PATHINFO_FILENAME);
			$uniqueFileName = $fileBaseName . '_' . time() . '.' . $fileExtension;

			// Set the target path for the uploaded file
			$targetPath = $clientDirectory . '/' . $uniqueFileName;

			// Move the uploaded file to the target directory
			move_uploaded_file($file['tmp_name'], $targetPath);

			// Prepare the data to save to the database
			$fileData = [
				'client_id' => $clientId, // Store the client_id
				'file_name' => $uniqueFileName,
				'submodule' => 3, // 3 means submodule billing collectible
				'visible' => 1,
				'created' => date('Y-m-d H:i:s'),
				'modified' => date('Y-m-d H:i:s')
			];

			// Save the file information to the database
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

		// Return the response
		$this->set([
			'response' => $response,
			'_serialize' => 'response',
		]);
	}

	public function api_delete_upload($id = null)
	{
		$response = [
			'ok' => false,
			'msg' => 'Invalid file.',
		];

		if (!$id) {
			$response['msg'] = 'File id is missing.';
		} else {
			$upload = $this->ClientUpload->findById($id);
			if ($upload && !empty($upload['ClientUpload'])) {
				$filePath = 'uploads/client_files/' . $upload['ClientUpload']['client_id'] . '/' . $upload['ClientUpload']['file_name'];
				if ($this->ClientUpload->delete($id, true)) {
					if (file_exists($filePath)) {
						unlink($filePath);
					}
					$response = [
						'ok' => true,
						'msg' => 'File deleted successfully.',
					];
				} else {
					$response['msg'] = 'Unable to delete file record.';
				}
			} else {
				$response['msg'] = 'Upload not found.';
			}
		}

		$this->set([
			'response' => $response,
			'_serialize' => 'response',
		]);
	}

	public function api_deleteMultiple()
	{
		$this->request->data = $this->request->input('json_decode', true);
		$ids = $this->request->data['ids'];

		$success = true;
		foreach ($ids as $id) {
			$file = $this->ClientUpload->findById($id);
			if ($file) {
				$filePath = WWW_ROOT . 'uploads/client_files/'
					. $file['ClientUpload']['client_id'] . '/'
					. $file['ClientUpload']['file_name'];

				if (file_exists($filePath)) {
					unlink($filePath);
				}

				$this->ClientUpload->id = $id;
				if (!$this->ClientUpload->saveField('visible', 0)) {
					$success = false;
				}
			}
		}

		$response = array(
			'ok'  => $success,
			'msg' => $success ? count($ids) . ' file(s) deleted successfully.' : 'Some files could not be deleted.'
		);

		$this->set(array('response' => $response, '_serialize' => 'response'));
	}
}
