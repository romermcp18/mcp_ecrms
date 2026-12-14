<?php

App::uses('BarcodeHelper', 'Controller');

class BillingSummariesController extends AppController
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

		'Invoice',

		'BillingSummary',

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

		// Contract Type filter
		$conditions['contractType'] = '';
		if (isset($this->request->query['contractType']) && $this->request->query['contractType'] !== '') {
			$contractType = $this->request->query['contractType'];
			if ($contractType == 'Project') {
				$conditions['contractType'] =  "Project-Based";
			} else {
				$conditions['contractType'] = $contractType;
			}
			$conditionPrint .= '&contractType=' . urlencode($contractType);
		}


		// debug($conditions);
		// Quarter filter
		$conditions['quarter'] = '';
		if (isset($this->request->query['quarter']) && $this->request->query['quarter'] !== '') {
			$quarter = $this->request->query['quarter'];
			$conditions['quarter'] = $quarter;
			$conditionPrint .= '&quarter=' . urlencode($quarter);
		}

		// Month/Year filter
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

		$this->paginate = array(
			'BillingSummary' => array(
				'limit' => 25,
				'page' => $page,
				'conditions' => $conditions
			)
		);

		$tmpData = $this->paginate('BillingSummary');
		$clients = [];

		foreach ($tmpData as $data) {
			$clientId = $data['ClientManagement']['id'];
			if (!isset($clients[$clientId])) {
				$clients[$clientId] = [
					'id' => $clientId,
					'client_name' => $data['ClientManagement']['client_name'],
					'contract_type' => $data['ClientContract']['contract_type'],
					'billing_type' => $data['ClientContract']['billing_type'],
					'contract_status' => $data['ClientContract']['contract_status'],
					'contract_date' => fdate($data['ClientContract']['contract_date'], "m/d/Y"),
					'contract_expiration' => fdate($data['ClientContract']['contract_expiration'], "m/d/Y"),
					'total_invoices' => 0,
					'total_billing_amount' => 0,
					'total_amount_received' => 0,
					'total_outstanding_balance' => 0,
					'invoices' => [],
				];
			}

			$invoiceId = $data['BillingGeneration']['id'];
			if ($invoiceId) {
				$billingAmount = floatval($data['BillingGeneration']['billing_amount']);
				$amountReceived = floatval($data['BillingGeneration']['amount_received']);
				$outstandingBalance = $billingAmount - $amountReceived;

				$clients[$clientId]['invoices'][] = [
					'invoice_id' => $invoiceId,
					'invoice_number' => $data['BillingGeneration']['invoice_number'],
					'contract_period' => $data['BillingGeneration']['contract_period'],
					'date_issued' => fdate($data['BillingGeneration']['date_issued'], "m/d/Y"),
					'due_date' => fdate($data['BillingGeneration']['due_date'], "m/d/Y"),
					'billing_amount' => $billingAmount,
					'amount_received' => $data['BillingGeneration']['amount_received'],
					'payment_status' => $data['BillingGeneration']['payment_status'],
					'term' => $data['BillingGeneration']['term'],
					'percentage' => $data['BillingGeneration']['percentage'],
					'address' => $data['BillingGeneration']['address'],
					'office' => $data['BillingGeneration']['office'],
					'recepient' => $data['BillingGeneration']['recepient'],
				];

				$clients[$clientId]['total_invoices'] += 1;
				$clients[$clientId]['total_billing_amount'] += $billingAmount;
				$clients[$clientId]['total_amount_received'] += $amountReceived;
				$clients[$clientId]['total_outstanding_balance'] += $outstandingBalance;
			}
		}

		// Fetch distinct years from due_date
		$yearsRaw = $this->BillingSummary->query(
			$this->BillingSummary->getDistinctYears($conditions)
		);
		$availableYears = array_values(array_filter(array_map(function ($row) {
			return isset($row[0]['year']) ? intval($row[0]['year']) : null;
		}, $yearsRaw)));

		$response = array(
			'ok' => true,
			'data' => array_values($clients),
			'paginator' => $this->request->params['paging']['BillingSummary'],
			'conditionPrint' => $conditionPrint,
			'availableYears' => $availableYears,
		);

		$this->set(array(
			'response' => @$response,
			'_serialize' => 'response'
		));
	}
}
