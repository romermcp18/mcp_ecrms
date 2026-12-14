<?php

App::uses('BarcodeHelper', 'Controller');
App::uses('Billings', 'Controller');
App::uses('CakeEmail', 'Network/Email');
// App::import('Vendor', 'TCPDF.tcpdf');



class BillingProcessingsController extends AppController
{

	public $layout = null;

	public $uses = array(

		'ClientManagement',

		'Client',

		'UserLog',

		'ClientUpload',

		'BillingGeneration',

		'BillingProcessing',

		'ClientManagementEmail',

		'ClientContract',

	);

	public function beforeFilter()
	{

		parent::beforeFilter();

		$this->RequestHandler->ext = 'json';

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

		// if (isset($this->request->query['startDate'])) {
		// 	$start = date('Y-m-d', strtotime($this->request->query['startDate']));
		// 	$end = date('Y-m-d', strtotime($this->request->query['endDate']));
		// 	$conditions['date'] = "AND ClientManagement.created >= '$start' AND ClientManagement.created <= '$end'";
		// 	$conditionPrint .= '&startDate=' . $start . '&endDate=' . $end;
		// }


		$conditions['tab'] = '';

		if (isset($this->request->query['tab'])) {
			$tab = $this->request->query['tab'];
			$conditions['tab'] = " AND ClientContract.contract_type = '$tab' AND BillingGeneration.processed = 0";
			$conditionPrint .= '&tab=' . $tab;
		}


		$conditions['tabP'] = '';

		if (isset($this->request->query['tabP'])) {
			$tabP = $this->request->query['tabP'];
			$conditions['tabP'] = " AND ClientContract.contract_type = '$tabP' AND BillingGeneration.processed = 1";
			$conditionPrint .= '&tabP=' . $tabP;
		}


		$conditions['quarter'] = '';

		if (isset($this->request->query['quarter']) && $this->request->query['quarter'] != '') {
			$quarter = $this->request->query['quarter'];
			$conditions['quarter'] = "AND BillingGeneration.contract_period = '$quarter' AND BillingGeneration.processed = 0";
			$conditionPrint .= '&quarter=' . $quarter;
		}


		$conditions['month'] = '';

		if (isset($this->request->query['month']) && $this->request->query['month'] != '') {
			$month = $this->request->query['month'];
			$conditions['month'] = "AND BillingGeneration.contract_period = '$month' AND BillingGeneration.processed = 0";
			$conditionPrint .= '&month=' . $month;
		}


		$conditions['tranche'] = '';

		if (isset($this->request->query['tranche']) && $this->request->query['tranche'] != '') {
			$tranche = $this->request->query['tranche'];
			$conditions['tranche'] = "AND BillingGeneration.term = '$tranche' AND BillingGeneration.processed = 0";
			$conditionPrint .= '&tranche=' . $tranche;
		}


		$conditions['annual'] = '';

		if (isset($this->request->query['annual']) && $this->request->query['annual'] != '') {
			$annual = $this->request->query['annual'];
			$conditions['annual'] = "AND BillingGeneration.billing_type = '$annual' AND BillingGeneration.processed = 0";
			$conditionPrint .= '&annual=' . $annual;
		}


		$conditions['quarterP'] = '';

		if (isset($this->request->query['quarterP']) && $this->request->query['quarterP'] != '') {
			$quarterP = $this->request->query['quarterP'];
			$conditions['quarterP'] = "AND BillingGeneration.contract_period = '$quarterP' AND BillingGeneration.processed = 1";
			$conditionPrint .= '&quarterP=' . $quarterP;
		}


		$conditions['monthP'] = '';

		if (isset($this->request->query['monthP']) && $this->request->query['monthP'] != '') {
			$monthP = $this->request->query['monthP'];
			$conditions['monthP'] = "AND BillingGeneration.contract_period = '$monthP' AND BillingGeneration.processed = 1";
			$conditionPrint .= '&monthP=' . $monthP;
		}


		$conditions['trancheP'] = '';

		if (isset($this->request->query['trancheP']) && $this->request->query['trancheP'] != '') {
			$trancheP = $this->request->query['trancheP'];
			$conditions['trancheP'] = "AND BillingGeneration.term = '$trancheP' AND BillingGeneration.processed = 1";
			$conditionPrint .= '&trancheP=' . $trancheP;
		}


		$conditions['annualP'] = '';

		if (isset($this->request->query['annualP']) && $this->request->query['annualP'] != '') {
			$annualP = $this->request->query['annualP'];
			$conditions['annualP'] = "AND BillingGeneration.billing_type = '$annualP' AND BillingGeneration.processed = 1";
			$conditionPrint .= '&annualP=' . $annualP;
		}




		$conditionsUnprocessed = $conditions;
		$conditionsUnprocessed['tab'] = isset($conditions['tab']) ? $conditions['tab'] : " AND BillingGeneration.processed = 0";
		$conditionsUnprocessed['search'] = isset($conditions['search']) ? $conditions['search'] : "";


		$this->Paginator->settings = array(
			'BillingProcessing' => array(
				'limit' => 25,
				'page' => $page,
				'conditions' => $conditionsUnprocessed,
				'order' => array('BillingGeneration.id' => 'DESC'),
			)
		);

		$tmpDataUnprocessed = $this->Paginator->paginate('BillingProcessing');
		$paginatorUnprocessed = $this->request->params['paging']['BillingProcessing'];


		$clientUnprocessed = array();
		foreach ($tmpDataUnprocessed as $datas) {

			$emails = $this->ClientManagementEmail->find(
				'all',
				array(
					'conditions' => array(

						'ClientManagementEmail.client_id' => $datas['ClientManagement']['id']
					)
				)
			);

			$clientUnprocessed[] = [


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



		$conditionsProcessed = $conditions;
		$conditionsProcessed['tabP'] = isset($conditions['tabP']) ? $conditions['tabP'] : " AND BillingGeneration.processed = 1 ";
		$conditionsProcessed['search2'] = isset($conditions['search2']) ? $conditions['search2'] : "";



		$this->Paginator->settings = array(
			'BillingProcessing' => array(
				'limit' => 25,
				'page' => $page2,
				'conditions' => $conditionsProcessed,
				'order' => array('BillingGeneration.id' => 'DESC'),
			)
		);

		$tmpDataProcessed = $this->Paginator->paginate('BillingProcessing');
		$paginatorProcessed = $this->request->params['paging']['BillingProcessing'];

		$clientProcessed = array();
		foreach ($tmpDataProcessed as $datas) {

			$emails = $this->ClientManagementEmail->find(
				'all',
				array(
					'conditions' => array(

						'ClientManagementEmail.client_id' => $datas['ClientManagement']['id']
					)
				)
			);

			$clientProcessed[] = [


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
			'unprocessed' => $clientUnprocessed,
			'processed' => $clientProcessed,
			'paginatorUnprocessed' => $paginatorUnprocessed,
			'paginatorProcessed' => $paginatorProcessed,
			'conditionPrint' => $conditionPrint,
		);

		$this->set(array(
			'response' => @$response,
			'_serialize' => 'response'
		));
	}

	// public function view($id = null)
	// {
	// 	//database table name
	// 	$tmpData = $this->ClientManagement->find('first', array(
	// 		'conditions' => array('ClientManagement.id' => $id, 'ClientManagement.visible' => true)
	// 	));

	// 	$response = array(
	// 		'data' => $tmpData,

	// 		'ok' => true

	// 	);

	// 	$this->set(array(

	// 		'response' => $response,

	// 		'_serialize' => 'response',

	// 	));
	// }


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



	public function delete($id = null)
	{


		$this->loadModel('BillingGeneration');

		$billing = $this->BillingGeneration->find('first', array(
			'conditions' => array('BillingGeneration.id' => $id),
			'contain' => array(
				'ClientContract' => array(
					'ClientManagement'
				)
			)
		));

		$clientName = $billing['ClientContract']['ClientManagement']['client_name'];

		if ($this->BillingGeneration->hide($id)) {

			$response = array(

				'ok' => true,

				'msg' => 'Deleted.',

				'data' => $this->request->data,

			);

			$this->loadModel('UserLog');

			$this->UserLog->addLogs($clientName . ' - ' . $billing['BillingGeneration']['invoice_number'], 'Delete', null, null, null, 'Billing Processing');

		} else {

			$response = array(

				'ok' => false,

				'msg' => 'Not deleted.',

				'data' => $this->request->data,

			);

		}



		$this->set(array(

			'response' => $response,

			'_serialize' => 'response',

		));

	}


	public function api_sendBill($id = null)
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
			// $id = $billingData['ClientManagement']['id'];
			$clientName = $billingData['ClientManagement']['client_name'];
			$invoiceNumber = $billingData['BillingGeneration']['invoice_number'];
			$contractPeriod = $billingData['BillingGeneration']['contract_period'];
			$contractDate = $billingData['ClientContract']['contract_date'];
			$billingType = $billingData['ClientContract']['billing_type'];
			$serviceDescription = $billingData['BillingGeneration']['service_description'];
			$hours = 'N/A';
			$rate = $billingData['BillingGeneration']['final_rate'];
			$amount = $billingData['BillingGeneration']['billing_amount'];
			// $dateCovered = $this->calculateDateCovered($contractPeriod, $contractDate);
			$from = new DateTime($billingData['BillingGeneration']['from']);
			$to = new DateTime($billingData['BillingGeneration']['to']);
			$dateCovered = $from->format('F j, Y') . ' - ' . $to->format('F j, Y');


			// debug($dateCovered);
			// die();


			$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
			$host = $_SERVER['HTTP_HOST'];
			$base_url = $protocol . "://" . $host;
			$signature = $base_url . '/assets/img/esign.png';


			$emailData = array(
				// 'id' => $id,
				'invoice_number' => $invoiceNumber,
				'current_date' => date("F j, Y"),
				'office' => $billingData['BillingGeneration']['office'],
				'recepient' => $billingData['BillingGeneration']['recepient'],
				'address' => $billingData['BillingGeneration']['address'],
				'service_for' => $billingData['BillingGeneration']['service_for'],
				'date_issued' => $billingData['BillingGeneration']['date_issued'],
				'date_covered' => $dateCovered,
				'billing_type' => $billingType,
				'term' => $billingData['BillingGeneration']['term'],
				'contract_period' => $contractPeriod,
				'service_type' => $serviceDescription,
				'hours' => $hours,
				'rate' => $rate,
				'billing_amount' => $amount,
				'signature' => $signature,
			);

			$filePath = $this->bp_generatePdf($emailData);

			$email = $data['recipient_email'];
			$name = 'MYCREATIVEPANDA';


			if ($email != '') {
				$Email = new CakeEmail();
				$Email->emailFormat('html');
				$Email->template('bill-processing-notification', 'mytemplate');


				$Email->viewVars($emailData);


				$Email->to($email, $name);
				$Email->cc('reports@mycreativepanda.ph');
				// $Email->cc('avernold@mycreativepanda.ph');
				$Email->subject('MCP INC - SALES INVOICE');
				$Email->from(array($this->Global->Settings('email') => 'My Creative Panda Inc.'));
				$Email->replyTo('billing@mycreativepanda.ph');
				$Email->attachments(array(
					'invoice_' . $emailData['invoice_number'] . '.pdf' => array(
						'file' => $filePath,
						'mimetype' => 'application/pdf'
					)
				));
				$Email->send();
			}


			$response = array(
				'ok' => true,
				'msg' => 'Saved.',
			);

			$this->loadModel('UserLog');
			$this->UserLog->addLogs($clientName . ' - ' . $invoiceNumber, 'Send Invoice', null, null, null, 'Billing Processing');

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

	public function api_processed($id = null)
	{


		$this->BillingGeneration->query("UPDATE billing_generations SET processed = 1 WHERE id = $id");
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

		$response = array(
			'ok' => true,
			'msg' => 'Saved.',
		);


		$this->loadModel('UserLog');
		$this->UserLog->addLogs($clientName . ' - ' . $invoiceNumber, 'Processed', null, null, null, 'Billing Processing');

		$this->set(array(
			'response' => $response,
			'_serialize' => 'response',
		));
	}



	public function calculateDateCovered($contractPeriod, $contractDate)
	{
		if (empty($contractDate)) {
			return "Invalid Date";
		}

		$start = DateTime::createFromFormat('Y-m-d', $contractDate);
		if (!$start) {
			return "Invalid Date";
		}

		$startMonth = (int) $start->format('m');
		$startYear = (int) $start->format('Y');

		$startQuarterDate = $start;
		$endQuarterDate = $start;

		switch ($contractPeriod) {
			case "1st Quarter":
				$startQuarterDate = DateTime::createFromFormat('Y-m-d', "$startYear-$startMonth-01");
				$endQuarterDate = (clone $startQuarterDate)->modify('+2 months')->modify('last day of this month');
				break;
			case "2nd Quarter":
				$startQuarterDate = DateTime::createFromFormat('Y-m-d', "$startYear-" . ($startMonth + 3) . "-01");
				$endQuarterDate = (clone $startQuarterDate)->modify('+2 months')->modify('last day of this month');
				break;
			case "3rd Quarter":
				$startQuarterDate = DateTime::createFromFormat('Y-m-d', "$startYear-" . ($startMonth + 6) . "-01");
				$endQuarterDate = (clone $startQuarterDate)->modify('+2 months')->modify('last day of this month');
				break;
			case "4th Quarter":
				$startQuarterDate = DateTime::createFromFormat('Y-m-d', "$startYear-" . ($startMonth + 9) . "-01");
				$endQuarterDate = (clone $startQuarterDate)->modify('+2 months')->modify('last day of this month');
				break;
			default:
				return "Invalid Contract Period";
		}


		if (!$startQuarterDate || !$endQuarterDate) {
			return "Invalid Date Range";
		}

		return $startQuarterDate->format('F j, Y') . " - " . $endQuarterDate->format('F j, Y');
	}


	public function bp_generatePdf($data = null)
	{
		require("wordwrap.php");

		$pdf = new ConductPDF();
		$pdf->SetMargins(13, 10, 13);
		$pdf->SetAutoPageBreak(true, 20);
		$pdf->footerBool = true;
		$pdf->footerSystem = true;
		$pdf->AliasNbPages();
		$pdf->AddPage("P");

		$pdf->Image($this->serverUrl() . '/assets/img/banner.png', 0, 0, 110, 50);
		$pdf->Image($this->serverUrl() . '/assets/img/MCP.png', 20, $pdf->GetY() + 5, 30, 30);
		$pdf->Ln(25);

		$pdf->SetFont("Times", 'B', 12);
		$pdf->SetXY($pdf->GetX() + 45, $pdf->GetY() - 15);
		$pdf->Cell(0, 5, 'MY CREATIVE PANDA INC.', 0, 1, 'L');

		$pdf->SetXY($pdf->GetX() + 45, $pdf->GetY() + 0);
		$pdf->SetFont("Times", '', 12);
		$pdf->Cell(0, 5, '2nd Floor, Amari Building, Blk. 3, Brgy. San Nicolas, McArthur Highway, Tarlac City', 0, 1, 'L');

		$pdf->SetXY($pdf->GetX() + 45, $pdf->GetY() + 0);
		$pdf->Cell(0, 5, 'VAT Reg. TIN: 009-927-023-000', 0, 1, 'L');
		$pdf->Ln(15);

		$pdf->SetDrawColor(102, 152, 57);
		$pdf->Rect(13, $pdf->GetY(), $pdf->usableWidth(), 0);
		$pdf->Ln(5);

		$pdf->SetFont("Times", 'B', 14);
		$pdf->Cell(0, 10, 'BILLING INVOICE', 0, 1, 'C');
		$pdf->Ln(10);

		$pdf->SetFont("Times", 'B', 12);
		$pdf->Cell(0, 6, 'INVOICE #: ' . strtoupper($data['invoice_number']), 0, 1, 'L');
		$pdf->Cell(0, 6, 'DATE: ' . strtoupper($data['current_date']), 0, 1, 'L');
		$pdf->Ln(8);

		$pdf->SetFont("Times", 'B', 12);
		$pdf->Cell(0, 6, 'TO:', 0, 1, 'L');
		$pdf->SetFont("Times", '', 12);
		$pdf->Cell(0, 6, strtoupper($data['recepient']), 0, 1, 'L');
		$pdf->Cell(0, 6, strtoupper($data['office']), 0, 1, 'L');
		$pdf->Cell(0, 6, strtoupper($data['address']), 0, 1, 'L');
		$pdf->Ln(7);

		$pdf->SetFont("Times", 'B', 12);
		$pdf->Cell(0, 6, 'SERVICE FOR:', 0, 1, 'L');
		$pdf->SetFont("Times", '', 12);
		$pdf->Cell(0, 6, strtoupper($data['service_for']), 0, 1, 'L');
		$pdf->Ln(7);

		$pdf->SetFont("Times", 'B', 12);
		$pdf->SetFillColor(217, 234, 211);
		$pdf->Cell(30, 8, 'DATE COVERED', 1, 0, 'C', true);
		$pdf->Cell(40, 8, 'CONTRACT PERIOD', 1, 0, 'C', true);
		$pdf->Cell(70, 8, 'SERVICE DESCRIPTION', 1, 0, 'C', true);
		$pdf->Cell(20, 8, 'HOURS', 1, 0, 'C', true);
		$pdf->Cell(30, 8, 'AMOUNT', 1, 1, 'C', true);

		$pdf->SetFont("Times", '', 12);
		// $pdf->Cell(
		// 	30,
		// 	6,
		// 	($data['billing_type'] == 'ANNUAL'
		// 		? 'N/A'
		// 		: ($data['billing_type'] == 'TERMS'
		// 			? strtoupper($data['date_issued'])
		// 			: ($data['billing_type'] == 'MONTHLY'
		// 				? strtoupper($data['contract_period'])
		// 				: strtoupper($data['date_covered'])
		// 			)
		// 		)
		// 	),
		// 	1,
		// 	0,
		// 	'C'
		// );
		$pdf->Cell(30, 6, strtoupper($data['date_covered']), 1, 0, 'C');

		$pdf->Cell(
			40,
			6,
			($data['billing_type'] == 'ANNUAL'
				? 'ANNUAL'
				: ($data['billing_type'] == 'TERMS'
					? strtoupper($data['term'])
					: ($data['billing_type'] == 'MONTHLY'
						? 'MONTHLY'
						: strtoupper($data['contract_period'])
					)
				)
			),
			1,
			0,
			'C'
		);
		$pdf->Cell(70, 6, strtoupper($data['service_type']), 1, 0, 'C');
		$pdf->Cell(20, 6, strtoupper($data['hours']), 1, 0, 'C');
		$pdf->Cell(30, 6, strtoupper(number_format($data['billing_amount'], 2)), 1, 1, 'C');
		$pdf->Ln(10);

		$pdf->SetFont("Times", '', 12);
		$pdf->Cell(0, 6, 'Prepared by:', 0, 1, 'L');

		$pdf->Image($data['signature'], 13, $pdf->GetY() + 7, 30, 15);
		$pdf->SetY($pdf->GetY() + 15);
		$pdf->SetFont('Times', 'U', 12);
		$pdf->Cell(50, 6, 'JANINE A. RICAFORT', 0, 0, 'L');
		$pdf->Ln(6);
		$pdf->SetFont("Times", '', 12);
		$pdf->Cell(0, 6, 'OIC - Administrative Manager', 0, 1, 'L');

		$pdf->Ln(10);
		$pdf->SetFont("Times", 'I', 12);
		$pdf->MultiCell(0, 6, "Note:\nPlease deposit payment through this LANDBANK Account:\nAccount #: 007-2118-561\nAccount Name: My Creative Panda Inc.\nLANDBANK: Tarlac Branch", 0, 'L');
		$pdf->Ln(3);

		$pdf->SetDrawColor(102, 152, 57);
		$pdf->Rect(13, $pdf->GetY(), $pdf->usableWidth(), 0);
		$pdf->Ln(3);


		$footerImgY = $pdf->GetY() + 14;
		$footerImage = $this->serverUrl() . '/assets/img/footer.png';

		$pdf->Image($footerImage, $pdf->GetPageWidth() - 100 - 10, $footerImgY, 110, 40);
		$pdf->SetY($footerImgY + 3);

		$pdf->SetTextColor(128, 128, 128);
		$pdf->SetFont("Times", 'B', 12);
		$pdf->Cell(0, 6, 'MY CREATIVE PANDA INC.', 0, 1, 'C');

		$pdf->SetFont("Times", '', 12);
		$pdf->MultiCell(
			0,
			6,
			"Website: www.mycreativepanda.ph\nEmail: billing@mycreativepanda.ph\nTel: (045) 985-6906 / 0917-128-1476",
			0,
			'C'
		);


		if (!file_exists('pdf')) {
			if (!mkdir('pdf', 0777, true)) {
				throw new Exception("Failed to create directory: ");
			}
		}

		$filePath = 'pdf' . '/' . $data['invoice_number'] . '.pdf';
		$pdf->Output('F', $filePath);

		return $filePath;
	}

}
