<?php

App::uses('CakeEmail', 'Network/Email');
App::uses('BarcodeHelper', 'Controller');

class BillingGenerationsController extends AppController
{

	public $layout = null;

	public $components = array('Global');

	public $uses = array(

		'ClientManagement',

		'Client',

		'UserLog',

		'ClientUpload',

		'BillingGeneration',

		'BillingQuarterly',

		'ClientContract',

		'ClientManagementEmail',

		'BillingGenerationEmail'

	);

	public function beforeFilter()
	{

		parent::beforeFilter();

		$this->RequestHandler->ext = 'json';

		// Allow PDF tracking endpoint without authentication
		$this->Auth->allow('api_track_pdf', 'track_pdf');
	}

	// public function index()
	// {
	// 	$page = isset($this->request->query['page']) ? $this->request->query['page'] : 1;
	// 	$page2 = isset($this->request->query['page2']) ? $this->request->query['page2'] : 1;

	// 	$conditions = array();
	// 	$conditionPrint = '';

	// 	$conditions['search'] = '';

	// 	if (isset($this->request->query['search'])) {
	// 		$search = $this->request->query['search'];
	// 		$conditions['search'] = $search;
	// 		$conditionPrint .= '&search=' . $search;
	// 	}

	// 	$conditions['search2'] = '';

	// 	if (isset($this->request->query['search2'])) {
	// 		$search2 = $this->request->query['search2'];
	// 		$conditions['search2'] = $search2;
	// 		$conditionPrint .= '&search2=' . $search2;
	// 	}


	// 	$conditions['date'] = '';

	// 	if (isset($this->request->query['date'])) {
	// 		$date = date('Y-m-d', strtotime($this->request->query['date']));
	// 		$conditions['date'] = "AND ClientContract.contract_date = '$date'";
	// 		$conditionPrint .= '&date=' . $date;
	// 	}

	// 	// if (isset($this->request->query['startDate'])) {
	// 	// 	$start = date('Y-m-d', strtotime($this->request->query['startDate']));
	// 	// 	$end = date('Y-m-d', strtotime($this->request->query['endDate']));
	// 	// 	$conditions['date'] = "AND ClientContract.created >= '$start' AND ClientContract.created <= '$end'";
	// 	// 	$conditionPrint .= '&startDate=' . $start . '&endDate=' . $end;
	// 	// }

	// 	$conditions['tab'] = '';

	// 	if (isset($this->request->query['tab'])) {
	// 		$tab = $this->request->query['tab'];
	// 		$conditions['tab'] = " AND ClientContract.contract_type = '$tab' AND BillingGeneration.verified = 0";
	// 		$conditionPrint .= '&tab=' . $tab;
	// 	}

	// 	$conditions['tabV'] = '';

	// 	if (isset($this->request->query['tabV'])) {
	// 		$tabV = $this->request->query['tabV'];
	// 		$conditions['tabV'] = " AND ClientContract.contract_type = '$tabV' AND BillingGeneration.verified = 1";
	// 		$conditionPrint .= '&tabV=' . $tabV;
	// 	}

	// 	$conditions['quarter'] = '';

	// 	if (isset($this->request->query['quarter']) && $this->request->query['quarter'] != '') {
	// 		$quarter = $this->request->query['quarter'];
	// 		$conditions['quarter'] = "AND BillingGeneration.contract_period = '$quarter' AND BillingGeneration.verified = 0";
	// 		$conditionPrint .= '&quarter=' . $quarter;
	// 	}


	// 	$conditions['month'] = '';

	// 	if (isset($this->request->query['month']) && $this->request->query['month'] != '') {
	// 		$month = $this->request->query['month'];
	// 		$conditions['month'] = "AND BillingGeneration.contract_period = '$month' AND BillingGeneration.verified = 0";
	// 		$conditionPrint .= '&month=' . $month;
	// 	}


	// 	$conditions['tranche'] = '';

	// 	if (isset($this->request->query['tranche']) && $this->request->query['tranche'] != '') {
	// 		$tranche = $this->request->query['tranche'];
	// 		$conditions['tranche'] = "AND BillingGeneration.term = '$tranche' AND BillingGeneration.verified = 0";
	// 		$conditionPrint .= '&tranche=' . $tranche;
	// 	}


	// 	$conditions['annual'] = '';

	// 	if (isset($this->request->query['annual']) && $this->request->query['annual'] != '') {
	// 		$annual = $this->request->query['annual'];
	// 		$conditions['annual'] = "AND BillingGeneration.billing_type = '$annual' AND BillingGeneration.verified = 0";
	// 		$conditionPrint .= '&annual=' . $annual;
	// 	}


	// 	$conditions['quarterV'] = '';

	// 	if (isset($this->request->query['quarterV']) && $this->request->query['quarterV'] != '') {
	// 		$quarterV = $this->request->query['quarterV'];
	// 		$conditions['quarterV'] = "AND BillingGeneration.contract_period = '$quarterV' AND BillingGeneration.verified = 1";
	// 		$conditionPrint .= '&quarterV=' . $quarterV;
	// 	}


	// 	$conditions['monthV'] = '';

	// 	if (isset($this->request->query['monthV']) && $this->request->query['monthV'] != '') {
	// 		$monthV = $this->request->query['monthV'];
	// 		$conditions['monthV'] = "AND BillingGeneration.contract_period = '$monthV' AND BillingGeneration.verified = 1";
	// 		$conditionPrint .= '&monthV=' . $monthV;
	// 	}


	// 	$conditions['trancheV'] = '';

	// 	if (isset($this->request->query['trancheV']) && $this->request->query['trancheV'] != '') {
	// 		$trancheV = $this->request->query['trancheV'];
	// 		$conditions['trancheV'] = "AND BillingGeneration.term = '$trancheV' AND BillingGeneration.verified = 1";
	// 		$conditionPrint .= '&trancheV=' . $trancheV;
	// 	}


	// 	$conditions['annualV'] = '';

	// 	if (isset($this->request->query['annualV']) && $this->request->query['annualV'] != '') {
	// 		$annualV = $this->request->query['annualV'];
	// 		$conditions['annualV'] = "AND BillingGeneration.billing_type = '$annualV' AND BillingGeneration.verified = 1";
	// 		$conditionPrint .= '&annualV=' . $annualV;
	// 	}


	// 	// $conditions['subTab'] = '';

	// 	// if (isset($this->request->query['subTab'])) {
	// 	// 	$subTab = $this->request->query['subTab'];

	// 	// 	if ($subTab == 1) {

	// 	// 		$conditions['subTab'] = " AND ClientContract.contract_status = 1 AND BillingGeneration.verified = 0";
	// 	// 	} elseif ($subTab == 0) {

	// 	// 		$conditions['subTab'] = " AND ClientContract.contract_status = 0 AND BillingGeneration.verified = 0";
	// 	// 	} elseif ($subTab == 2) {

	// 	// 		$conditions['subTab'] = " AND BillingGeneration.verified = 1";
	// 	// 	} else {

	// 	// 		$conditions['subTab'] = '';
	// 	// 	}

	// 	// 	$conditionPrint .= '&subTab=' . $subTab;
	// 	// }

	// 	$conditionsUnverified = $conditions; // clone base conditions
	// 	$conditionsUnverified['tab'] = isset($conditions['tab']) ? $conditions['tab'] : " AND BillingGeneration.verified = 0";
	// 	$conditionsUnverified['search'] = isset($conditions['search']) ? $conditions['search'] : "";



	// 	$this->Paginator->settings = array(
	// 		'BillingGeneration' => array(
	// 			'limit' => 25,
	// 			'page' => $page,
	// 			'conditions' => $conditionsUnverified,
	// 			'order' => array('BillingGeneration.id' => 'DESC'),
	// 		)
	// 	);
	// 	$tmpDataUnverified = $this->Paginator->paginate('BillingGeneration');
	// 	$paginatorUnverified = $this->request->params['paging']['BillingGeneration'];

	// 	$clientUnverified = array();

	// 	$clientUnverified = array();
	// 	foreach ($tmpDataUnverified as $datas) {

	// 		$clientUnverified[] = [
	// 			'id' => $datas['BillingGeneration']['id'],
	// 			'reference_number' => $datas['ClientManagement']['reference_number'],
	// 			'client_name' => $datas['ClientManagement']['client_name'],
	// 			'url' => $datas['ClientManagement']['url'],
	// 			'tax_identification' => $datas['ClientManagement']['tax_identification'],
	// 			'focal_person' => $datas['ClientManagement']['focal_person'],
	// 			'contact_number' => $datas['ClientManagement']['contact_number'],
	// 			'contract_type' => $datas['ClientContract']['contract_type'],
	// 			'service_type' => $datas['ClientContract']['service_type'],
	// 			'gross_contract_amount' => $datas['ClientContract']['gross_contract_amount'],
	// 			'billing_type' => $datas['ClientContract']['billing_type'],
	// 			'term' => $datas['BillingGeneration']['term'],
	// 			'billing_amount' => $datas['BillingGeneration']['billing_amount'],
	// 			'abbreviation' => $datas['ClientManagement']['abbreviation'],
	// 			'contract_date' => fdate($datas['ClientContract']['contract_date'], "m/d/Y"),
	// 			'contract_expiration' => fdate($datas['ClientContract']['contract_expiration'], "m/d/Y"),
	// 			'contract_status' => $datas['ClientContract']['contract_status'],
	// 			'invoice_number' => $datas['BillingGeneration']['invoice_number'],
	// 			'recepient' => $datas['BillingGeneration']['recepient'],
	// 			'date_issued' => fdate($datas['BillingGeneration']['date_issued'], "m/d/Y"),
	// 			'due_date' => fdate($datas['BillingGeneration']['due_date'], "m/d/Y"),
	// 			'office' => $datas['BillingGeneration']['office'],
	// 			'address' => $datas['BillingGeneration']['address'],
	// 			'contract_period' => $datas['BillingGeneration']['contract_period'],
	// 			'contract' => $datas['BillingGeneration']['contract'],
	// 			'verified' => $datas['BillingGeneration']['verified'],
	// 			'contract_id' => $datas['BillingGeneration']['contract_id'],
	// 			'service_for' => $datas['BillingGeneration']['service_for'],
	// 			'service_description' => $datas['BillingGeneration']['service_description'],
	// 			'final_rate' => $datas['BillingGeneration']['final_rate'],
	// 		];
	// 	}


	// 	$conditionsVerified = $conditions;
	// 	$conditionsVerified['tabV'] = isset($conditions['tabV']) ? $conditions['tabV'] : " AND BillingGeneration.verified = 1";
	// 	$conditionsVerified['search2'] = isset($conditions['search2']) ? $conditions['search2'] : "";

	// 	$this->Paginator->settings = array(
	// 		'BillingGeneration' => array(
	// 			'limit' => 25,
	// 			'page' => $page2,
	// 			'conditions' => $conditionsVerified,
	// 			'order' => array('BillingGeneration.id' => 'DESC'),
	// 		)
	// 	);

	// 	$tmpDataVerified = $this->Paginator->paginate('BillingGeneration');
	// 	$paginatorVerified = $this->request->params['paging']['BillingGeneration'];




	// 	$clientVerified = array();
	// 	foreach ($tmpDataVerified as $datas) {

	// 		$clientVerified[] = [
	// 			'id' => $datas['BillingGeneration']['id'],
	// 			'reference_number' => $datas['ClientManagement']['reference_number'],
	// 			'client_name' => $datas['ClientManagement']['client_name'],
	// 			'url' => $datas['ClientManagement']['url'],
	// 			'contract_type' => $datas['ClientContract']['contract_type'],
	// 			'service_type' => $datas['ClientContract']['service_type'],
	// 			'gross_contract_amount' => $datas['ClientContract']['gross_contract_amount'],
	// 			'billing_type' => $datas['ClientContract']['billing_type'],
	// 			'term' => $datas['BillingGeneration']['term'],
	// 			'billing_amount' => $datas['BillingGeneration']['billing_amount'],
	// 			'abbreviation' => $datas['ClientManagement']['abbreviation'],
	// 			'contract_date' => fdate($datas['ClientContract']['contract_date'], "m/d/Y"),
	// 			'contract_expiration' => fdate($datas['ClientContract']['contract_expiration'], "m/d/Y"),
	// 			'contract_status' => $datas['ClientContract']['contract_status'],
	// 			'invoice_number' => $datas['BillingGeneration']['invoice_number'],
	// 			'recepient' => $datas['BillingGeneration']['recepient'],
	// 			'date_issued' => fdate($datas['BillingGeneration']['date_issued'], "m/d/Y"),
	// 			'due_date' => fdate($datas['BillingGeneration']['due_date'], "m/d/Y"),
	// 			'office' => $datas['BillingGeneration']['office'],
	// 			'address' => $datas['BillingGeneration']['address'],
	// 			'contract_period' => $datas['BillingGeneration']['contract_period'],
	// 			'verified' => $datas['BillingGeneration']['verified'],
	// 			'contract_id' => $datas['BillingGeneration']['contract_id'],
	// 			'service_for' => $datas['BillingGeneration']['service_for'],
	// 			'service_description' => $datas['BillingGeneration']['service_description'],
	// 			'final_rate' => $datas['BillingGeneration']['final_rate'],
	// 		];
	// 	}



	// 	$response = array(
	// 		'ok' => true,
	// 		'unverified' => $clientUnverified,
	// 		'verified' => $clientVerified,
	// 		'paginatorUnverified' => $paginatorUnverified,
	// 		'paginatorVerified' => $paginatorVerified,
	// 		'conditionPrint' => $conditionPrint,
	// 	);

	// 	$this->set(array(
	// 		'response' => @$response,
	// 		'_serialize' => 'response'
	// 	));
	// }

	// public function index()
	// {
	// 	$page = isset($this->request->query['page']) ? $this->request->query['page'] : 1;
	// 	$page2 = isset($this->request->query['page2']) ? $this->request->query['page2'] : 1;

	// 	$conditions = array();
	// 	$conditionPrint = '';

	// 	$conditions = array();

	// 	$conditions['search'] = '';
	// 	if (isset($this->request->query['search'])) {
	// 		$search = $this->request->query['search'];
	// 		$conditions['search'] = $search;
	// 		$conditionPrint .= '&search=' . $search;
	// 	}

	// 	$conditions['search2'] = '';
	// 	if (isset($this->request->query['search2'])) {
	// 		$search2 = $this->request->query['search2'];
	// 		$conditions['search2'] = $search2;
	// 		$conditionPrint .= '&search2=' . $search2;
	// 	}


	// 	$conditions['annual_type'] = '';
	// 	$conditions['tab_type'] = '';
	// 	$conditions['semi_type'] = '';
	// 	$conditions['tab_verified'] = '';
	// 	$conditions['quarterV'] = '';
	// 	$conditions['monthV'] = '';
	// 	$conditions['semi_type_v'] = '';
	// 	$conditions['tab_type_v'] = '';

	// 	$getFirstQueryValue = function ($keys) {
	// 		foreach ($keys as $key) {
	// 			if (isset($this->request->query[$key]) && $this->request->query[$key] !== '') {
	// 				return $this->request->query[$key];
	// 			}
	// 		}
	// 		return '';
	// 	};

	// 	$contractType = $getFirstQueryValue(array('tab', 'tabV', 'tabP', 'tabC', 'tabPaid'));
	// 	if ($contractType !== '') {
	// 		$conditions['contractType'] = " AND ClientContract.contract_type = '" . addslashes($contractType) . "'";
	// 	}

	// 	$quarter = $getFirstQueryValue(array('quarter', 'quarterV', 'quarterP', 'quarterC', 'quarterPaid'));
	// 	if ($quarter !== '') {
	// 		$conditions['quarter'] = " AND UPPER(BillingGeneration.contract_period) = '" . addslashes(strtoupper($quarter)) . "'";
	// 	}

	// 	$month = $getFirstQueryValue(array('month', 'monthV', 'monthP', 'monthC', 'monthPaid'));
	// 	if ($month !== '') {
	// 		$conditions['month'] = " AND UPPER(BillingGeneration.contract_period) = '" . addslashes(strtoupper($month)) . "'";
	// 	}

	// 	$tranche = $getFirstQueryValue(array('tranche', 'trancheV', 'trancheP', 'trancheC', 'tranchePaid'));
	// 	if ($tranche !== '') {
	// 		$conditions['tranche'] = " AND UPPER(BillingGeneration.term) = '" . addslashes(strtoupper($tranche)) . "'";
	// 	}

	// 	$annual = $getFirstQueryValue(array('annual', 'annualV', 'annualP', 'annualC', 'annualPaid'));
	// 	if ($annual !== '') {
	// 		$conditions['annual'] = " AND UPPER(BillingGeneration.billing_type) = '" . addslashes(strtoupper($annual)) . "'";
	// 	}

	// 	$semiType = $getFirstQueryValue(array('semi_type', 'semi_type_v', 'semi_type_p', 'semi_type_c', 'semi_type_paid'));
	// 	if ($semiType !== '') {
	// 		if ($semiType == 'First') {
	// 			$semiType = 'First Period';
	// 		} else if ($semiType == 'Second') {
	// 			$semiType = 'Second Period';
	// 		}

	// 		$conditions['semi_type'] = " AND UPPER(BillingGeneration.contract_period) = '" . addslashes(strtoupper($semiType)) . "'";
	// 	}

	// 	// ============================================================
	// 	// TABLE 1: UNVERIFIED (verified = 0)
	// 	// ============================================================
	// 	$conditionsUnverified = $conditions;
	// 	$conditionsUnverified['verified'] = " AND BillingGeneration.verified = 0  AND BillingGeneration.verified_state = 0";
	// 	$conditionsUnverified['search'] = isset($conditions['search']) ? $conditions['search'] : "";

	// 	$this->Paginator->settings = array(
	// 		'BillingGeneration' => array(
	// 			'limit' => 25,
	// 			'page' => $page,
	// 			'conditions' => $conditionsUnverified,
	// 			'order' => array('BillingGeneration.id' => 'DESC'),
	// 		)
	// 	);
	// 	$tmpDataUnverified = $this->Paginator->paginate('BillingGeneration');
	// 	$paginatorUnverified = $this->request->params['paging']['BillingGeneration'];

	// 	$clientUnverified = $this->formatBillingData($tmpDataUnverified);

	// 	// ============================================================
	// 	// TABLE 2: VERIFIED (verified = 1)
	// 	// ============================================================
	// 	$conditionsVerified = $conditions;
	// 	$conditionsVerified['verified'] = " AND BillingGeneration.verified_state >= 1";
	// 	$conditionsVerified['search'] = isset($conditions['search2']) ? $conditions['search2'] : "";

	// 	$this->Paginator->settings = array(
	// 		'BillingGeneration' => array(
	// 			'limit' => 25,
	// 			'page' => $page2,
	// 			'conditions' => $conditionsVerified,
	// 			'order' => array('BillingGeneration.id' => 'DESC'),
	// 		)
	// 	);
	// 	$tmpDataVerified = $this->Paginator->paginate('BillingGeneration');
	// 	$paginatorVerified = $this->request->params['paging']['BillingGeneration'];

	// 	$clientVerified = $this->formatBillingData($tmpDataVerified);

	// 	// ============================================================
	// 	// TABLE 3: UNPROCESSED (verified = 1) - Same as verified but for Tab 2
	// 	// ============================================================
	// 	$conditionsUnprocessed = $conditions;
	// 	$conditionsUnprocessed['verified'] = " AND BillingGeneration.verified = 0 AND BillingGeneration.verified_state = 1";
	// 	$conditionsUnprocessed['search'] = isset($conditions['search']) ? $conditions['search'] : "";

	// 	$this->Paginator->settings = array(
	// 		'BillingGeneration' => array(
	// 			'limit' => 25,
	// 			'page' => $page,
	// 			'conditions' => $conditionsUnprocessed,
	// 			'order' => array('BillingGeneration.id' => 'DESC'),
	// 		)
	// 	);

	// 	$tmpDataUnprocessed = $this->Paginator->paginate('BillingGeneration');
	// 	$paginatorUnprocessed = $this->request->params['paging']['BillingGeneration'];

	// 	$clientUnprocessed = $this->formatBillingDataWithEmails($tmpDataUnprocessed);

	// 	// ============================================================
	// 	// TABLE 4: PROCESSED (verified = 2)
	// 	// ============================================================
	// 	$conditionsProcessed = $conditions;
	// 	$conditionsProcessed['verified'] = " AND BillingGeneration.verified_state >= 2";
	// 	$conditionsProcessed['search'] = isset($conditions['search2']) ? $conditions['search2'] : "";

	// 	$this->Paginator->settings = array(
	// 		'BillingGeneration' => array(
	// 			'limit' => 25,
	// 			'page' => $page2,
	// 			'conditions' => $conditionsProcessed,
	// 			'order' => array('BillingGeneration.id' => 'DESC'),
	// 		)
	// 	);
	// 	$tmpDataProcessed = $this->Paginator->paginate('BillingGeneration');
	// 	$paginatorProcessed = $this->request->params['paging']['BillingGeneration'];

	// 	$clientProcessed = $this->formatBillingDataWithEmails($tmpDataProcessed);

	// 	// ============================================================
	// 	// TABLE 5: UNCONFIRMED (verified = 2) - Same as processed but for Tab 3
	// 	// ============================================================
	// 	$conditionsUnconfirmed = $conditions;
	// 	$conditionsUnconfirmed['verified'] = " AND BillingGeneration.verified = 1 AND BillingGeneration.verified_state = 2";
	// 	$conditionsUnconfirmed['search'] = isset($conditions['search']) ? $conditions['search'] : "";

	// 	$this->Paginator->settings = array(
	// 		'BillingGeneration' => array(
	// 			'limit' => 25,
	// 			'page' => $page,
	// 			'conditions' => $conditionsUnconfirmed,
	// 			'order' => array('BillingGeneration.id' => 'DESC'),
	// 		)
	// 	);
	// 	$tmpDataUnconfirmed = $this->Paginator->paginate('BillingGeneration');
	// 	$paginatorUnconfirmed = $this->request->params['paging']['BillingGeneration'];

	// 	$clientUnconfirmed = $this->formatBillingDataWithEmails($tmpDataUnconfirmed);

	// 	// ============================================================
	// 	// TABLE 6: CONFIRMED (verified = 3)
	// 	// ============================================================
	// 	$conditionsConfirmed = $conditions;
	// 	$conditionsConfirmed['verified'] = " AND BillingGeneration.verified_state >= 3";
	// 	$conditionsConfirmed['search'] = isset($conditions['search2']) ? $conditions['search2'] : "";

	// 	$this->Paginator->settings = array(
	// 		'BillingGeneration' => array(
	// 			'limit' => 25,
	// 			'page' => $page2,
	// 			'conditions' => $conditionsConfirmed,
	// 			'order' => array('BillingGeneration.id' => 'DESC'),
	// 		)
	// 	);
	// 	$tmpDataConfirmed = $this->Paginator->paginate('BillingGeneration');
	// 	$paginatorConfirmed = $this->request->params['paging']['BillingGeneration'];

	// 	$clientConfirmed = $this->formatBillingDataWithEmails($tmpDataConfirmed);

	// 	// ============================================================
	// 	// TABLE 7: UNPAID (verified = 3) - Same as confirmed but for Tab 4
	// 	// ============================================================
	// 	$conditionsUnpaid = $conditions;
	// 	$conditionsUnpaid['verified'] = " AND BillingGeneration.verified = 2 AND BillingGeneration.verified_state = 3";
	// 	$conditionsUnpaid['search'] = isset($conditions['search']) ? $conditions['search'] : "";

	// 	$this->Paginator->settings = array(
	// 		'BillingGeneration' => array(
	// 			'limit' => 25,
	// 			'page' => $page,
	// 			'conditions' => $conditionsUnpaid,
	// 			'order' => array('BillingGeneration.id' => 'DESC'),
	// 		)
	// 	);
	// 	$tmpDataUnpaid = $this->Paginator->paginate('BillingGeneration');
	// 	$paginatorUnpaid = $this->request->params['paging']['BillingGeneration'];

	// 	$clientUnpaid = $this->formatBillingData($tmpDataUnpaid);

	// 	// ============================================================
	// 	// TABLE 8: PAID (ed = 4)
	// 	// ============================================================
	// 	$conditionsPaid = $conditions;
	// 	$conditionsPaid['verified'] = " AND BillingGeneration.verified = 4 AND BillingGeneration.verified_state >= 3";
	// 	$conditionsPaid['search'] = isset($conditions['search2']) ? $conditions['search2'] : "";

	// 	$this->Paginator->settings = array(
	// 		'BillingGeneration' => array(
	// 			'limit' => 25,
	// 			'page' => $page2,
	// 			'conditions' => $conditionsPaid,
	// 			'order' => array('BillingGeneration.id' => 'DESC'),
	// 		)
	// 	);
	// 	$tmpDataPaid = $this->Paginator->paginate('BillingGeneration');
	// 	$paginatorPaid = $this->request->params['paging']['BillingGeneration'];

	// 	$clientPaid = $this->formatBillingData($tmpDataPaid);

	// 	$response = array(
	// 		'ok' => true,
	// 		// Tab 1: Billing Generation
	// 		'unverified' => $clientUnverified,
	// 		'verified' => $clientVerified,
	// 		'paginatorUnverified' => $paginatorUnverified,
	// 		'paginatorVerified' => $paginatorVerified,
	// 		// Tab 2: Billing Processing
	// 		'unprocessed' => $clientUnprocessed,
	// 		'processed' => $clientProcessed,
	// 		'paginatorUnprocessed' => $paginatorUnprocessed,
	// 		'paginatorProcessed' => $paginatorProcessed,
	// 		// Tab 3: Billing Confirmation
	// 		'unconfirmed' => $clientUnconfirmed,
	// 		'confirmed' => $clientConfirmed,
	// 		'paginatorUnconfirmed' => $paginatorUnconfirmed,
	// 		'paginatorConfirmed' => $paginatorConfirmed,
	// 		// Tab 4: Billing Collectible
	// 		'unpaid' => $clientUnpaid,
	// 		'paid' => $clientPaid,
	// 		'paginatorUnpaid' => $paginatorUnpaid,
	// 		'paginatorPaid' => $paginatorPaid,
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

		$conditions = array();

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


		$conditions['annual_type'] = '';
		$conditions['tab_type'] = '';
		$conditions['semi_type'] = '';
		$conditions['tab_verified'] = '';
		$conditions['quarterV'] = '';
		$conditions['monthV'] = '';
		$conditions['semi_type_v'] = '';
		$conditions['tab_type_v'] = '';

		$getFirstQueryValue = function ($keys) {
			foreach ($keys as $key) {
				if (isset($this->request->query[$key]) && $this->request->query[$key] !== '') {
					return $this->request->query[$key];
				}
			}
			return '';
		};

		$contractType = $getFirstQueryValue(array('tab', 'tabV', 'tabP', 'tabC', 'tabPaid'));
		if ($contractType !== '') {
			$conditions['contractType'] = " AND ClientContract.contract_type = '" . addslashes($contractType) . "'";
		}

		$quarter = $getFirstQueryValue(array('quarter', 'quarterV', 'quarterP', 'quarterC', 'quarterPaid'));
		if ($quarter !== '') {
			$conditions['quarter'] = " AND UPPER(BillingGeneration.contract_period) = '" . addslashes(strtoupper($quarter)) . "'";
		}

		$month = $getFirstQueryValue(array('month', 'monthV', 'monthP', 'monthC', 'monthPaid'));
		if ($month !== '') {
			$conditions['month'] = " AND UPPER(BillingGeneration.contract_period) = '" . addslashes(strtoupper($month)) . "'";
		}

		$tranche = $getFirstQueryValue(array('tranche', 'trancheV', 'trancheP', 'trancheC', 'tranchePaid'));
		if ($tranche !== '') {
			$conditions['tranche'] = " AND UPPER(BillingGeneration.term) = '" . addslashes(strtoupper($tranche)) . "'";
		}

		$annual = $getFirstQueryValue(array('annual', 'annualV', 'annualP', 'annualC', 'annualPaid'));
		if ($annual !== '') {
			$conditions['annual'] = " AND UPPER(BillingGeneration.billing_type) = '" . addslashes(strtoupper($annual)) . "'";
		}

		$semiType = $getFirstQueryValue(array('semi_type', 'semi_type_v', 'semi_type_p', 'semi_type_c', 'semi_type_paid'));
		if ($semiType !== '') {
			if ($semiType == 'First') {
				$semiType = 'First Period';
			} else if ($semiType == 'Second') {
				$semiType = 'Second Period';
			}

			$conditions['semi_type'] = " AND UPPER(BillingGeneration.contract_period) = '" . addslashes(strtoupper($semiType)) . "'";
		}

		// ============================================================
		// TABLE 1: UNVERIFIED (verified = 0)
		// ============================================================
		$conditionsUnverified = $conditions;
		$conditionsUnverified['verified'] = " AND BillingGeneration.verified = 0  AND BillingGeneration.verified_state = 0";
		$conditionsUnverified['search'] = isset($conditions['search']) ? $conditions['search'] : "";

		$this->Paginator->settings = array(
			'BillingGeneration' => array(
				'limit' => 25,
				'page' => $page,
				'conditions' => $conditionsUnverified,
				'order' => array('BillingGeneration.id' => 'DESC'),
			)
		);
		try {
			$tmpDataUnverified = $this->Paginator->paginate('BillingGeneration');
			$paginatorUnverified = $this->request->params['paging']['BillingGeneration'];
		} catch (NotFoundException $e) {
			$this->Paginator->settings['BillingGeneration']['page'] = 1;
			$tmpDataUnverified = $this->Paginator->paginate('BillingGeneration');
			$paginatorUnverified = $this->request->params['paging']['BillingGeneration'];
		}

		$clientUnverified = $this->formatBillingData($tmpDataUnverified);

		// ============================================================
		// TABLE 2: VERIFIED (verified = 1)
		// ============================================================
		$conditionsVerified = $conditions;
		$conditionsVerified['verified'] = " AND BillingGeneration.verified_state >= 1";
		$conditionsVerified['search'] = isset($conditions['search2']) ? $conditions['search2'] : "";

		$this->Paginator->settings = array(
			'BillingGeneration' => array(
				'limit' => 25,
				'page' => $page2,
				'conditions' => $conditionsVerified,
				'order' => array('BillingGeneration.id' => 'DESC'),
			)
		);
		try {
			$tmpDataVerified = $this->Paginator->paginate('BillingGeneration');
			$paginatorVerified = $this->request->params['paging']['BillingGeneration'];
		} catch (NotFoundException $e) {
			$this->Paginator->settings['BillingGeneration']['page'] = 1;
			$tmpDataVerified = $this->Paginator->paginate('BillingGeneration');
			$paginatorVerified = $this->request->params['paging']['BillingGeneration'];
		}

		$clientVerified = $this->formatBillingData($tmpDataVerified);

		// ============================================================
		// TABLE 3: UNPROCESSED (verified = 1) - Same as verified but for Tab 2
		// ============================================================
		$conditionsUnprocessed = $conditions;
		$conditionsUnprocessed['verified'] = " AND BillingGeneration.verified = 0 AND BillingGeneration.verified_state = 1";
		$conditionsUnprocessed['search'] = isset($conditions['search']) ? $conditions['search'] : "";

		$this->Paginator->settings = array(
			'BillingGeneration' => array(
				'limit' => 25,
				'page' => $page,
				'conditions' => $conditionsUnprocessed,
				'order' => array('BillingGeneration.id' => 'DESC'),
			)
		);
		try {
			$tmpDataUnprocessed = $this->Paginator->paginate('BillingGeneration');
			$paginatorUnprocessed = $this->request->params['paging']['BillingGeneration'];
		} catch (NotFoundException $e) {
			$this->Paginator->settings['BillingGeneration']['page'] = 1;
			$tmpDataUnprocessed = $this->Paginator->paginate('BillingGeneration');
			$paginatorUnprocessed = $this->request->params['paging']['BillingGeneration'];
		}

		$clientUnprocessed = $this->formatBillingDataWithEmails($tmpDataUnprocessed);

		// ============================================================
		// TABLE 4: PROCESSED (verified = 2)
		// ============================================================
		$conditionsProcessed = $conditions;
		$conditionsProcessed['verified'] = " AND BillingGeneration.verified_state >= 2";
		$conditionsProcessed['search'] = isset($conditions['search2']) ? $conditions['search2'] : "";

		$this->Paginator->settings = array(
			'BillingGeneration' => array(
				'limit' => 25,
				'page' => $page2,
				'conditions' => $conditionsProcessed,
				'order' => array('BillingGeneration.id' => 'DESC'),
			)
		);
		try {
			$tmpDataProcessed = $this->Paginator->paginate('BillingGeneration');
			$paginatorProcessed = $this->request->params['paging']['BillingGeneration'];
		} catch (NotFoundException $e) {
			$this->Paginator->settings['BillingGeneration']['page'] = 1;
			$tmpDataProcessed = $this->Paginator->paginate('BillingGeneration');
			$paginatorProcessed = $this->request->params['paging']['BillingGeneration'];
		}

		$clientProcessed = $this->formatBillingDataWithEmails($tmpDataProcessed);

		// ============================================================
		// TABLE 5: UNCONFIRMED (verified = 2) - Same as processed but for Tab 3
		// ============================================================
		$conditionsUnconfirmed = $conditions;
		$conditionsUnconfirmed['verified'] = " AND BillingGeneration.verified = 1 AND BillingGeneration.verified_state = 2";
		$conditionsUnconfirmed['search'] = isset($conditions['search']) ? $conditions['search'] : "";

		$this->Paginator->settings = array(
			'BillingGeneration' => array(
				'limit' => 25,
				'page' => $page,
				'conditions' => $conditionsUnconfirmed,
				'order' => array('BillingGeneration.id' => 'DESC'),
			)
		);
		try {
			$tmpDataUnconfirmed = $this->Paginator->paginate('BillingGeneration');
			$paginatorUnconfirmed = $this->request->params['paging']['BillingGeneration'];
		} catch (NotFoundException $e) {
			$this->Paginator->settings['BillingGeneration']['page'] = 1;
			$tmpDataUnconfirmed = $this->Paginator->paginate('BillingGeneration');
			$paginatorUnconfirmed = $this->request->params['paging']['BillingGeneration'];
		}

		$clientUnconfirmed = $this->formatBillingDataWithEmails($tmpDataUnconfirmed);

		// ============================================================
		// TABLE 6: CONFIRMED (verified = 3)
		// ============================================================
		$conditionsConfirmed = $conditions;
		$conditionsConfirmed['verified'] = " AND BillingGeneration.verified_state >= 3";
		$conditionsConfirmed['search'] = isset($conditions['search2']) ? $conditions['search2'] : "";

		$this->Paginator->settings = array(
			'BillingGeneration' => array(
				'limit' => 25,
				'page' => $page2,
				'conditions' => $conditionsConfirmed,
				'order' => array('BillingGeneration.id' => 'DESC'),
			)
		);
		try {
			$tmpDataConfirmed = $this->Paginator->paginate('BillingGeneration');
			$paginatorConfirmed = $this->request->params['paging']['BillingGeneration'];
		} catch (NotFoundException $e) {
			$this->Paginator->settings['BillingGeneration']['page'] = 1;
			$tmpDataConfirmed = $this->Paginator->paginate('BillingGeneration');
			$paginatorConfirmed = $this->request->params['paging']['BillingGeneration'];
		}

		$clientConfirmed = $this->formatBillingDataWithEmails($tmpDataConfirmed);

		// ============================================================
		// TABLE 7: UNPAID (verified = 3) - Same as confirmed but for Tab 4
		// ============================================================
		$conditionsUnpaid = $conditions;
		$conditionsUnpaid['verified'] = " AND BillingGeneration.verified = 2 AND BillingGeneration.verified_state = 3";
		$conditionsUnpaid['search'] = isset($conditions['search']) ? $conditions['search'] : "";

		$this->Paginator->settings = array(
			'BillingGeneration' => array(
				'limit' => 25,
				'page' => $page,
				'conditions' => $conditionsUnpaid,
				'order' => array('BillingGeneration.id' => 'DESC'),
			)
		);
		try {
			$tmpDataUnpaid = $this->Paginator->paginate('BillingGeneration');
			$paginatorUnpaid = $this->request->params['paging']['BillingGeneration'];
		} catch (NotFoundException $e) {
			$this->Paginator->settings['BillingGeneration']['page'] = 1;
			$tmpDataUnpaid = $this->Paginator->paginate('BillingGeneration');
			$paginatorUnpaid = $this->request->params['paging']['BillingGeneration'];
		}

		$clientUnpaid = $this->formatBillingData($tmpDataUnpaid);

		// ============================================================
		// TABLE 8: PAID (verified = 4)
		// ============================================================
		$conditionsPaid = $conditions;
		$conditionsPaid['verified'] = " AND BillingGeneration.verified = 4 AND BillingGeneration.verified_state >= 3";
		$conditionsPaid['search'] = isset($conditions['search2']) ? $conditions['search2'] : "";

		$this->Paginator->settings = array(
			'BillingGeneration' => array(
				'limit' => 25,
				'page' => $page2,
				'conditions' => $conditionsPaid,
				'order' => array('BillingGeneration.id' => 'DESC'),
			)
		);
		try {
			$tmpDataPaid = $this->Paginator->paginate('BillingGeneration');
			$paginatorPaid = $this->request->params['paging']['BillingGeneration'];
		} catch (NotFoundException $e) {
			$this->Paginator->settings['BillingGeneration']['page'] = 1;
			$tmpDataPaid = $this->Paginator->paginate('BillingGeneration');
			$paginatorPaid = $this->request->params['paging']['BillingGeneration'];
		}

		$clientPaid = $this->formatBillingData($tmpDataPaid);

		$response = array(
			'ok' => true,
			// Tab 1: Billing Generation
			'unverified' => $clientUnverified,
			'verified' => $clientVerified,
			'paginatorUnverified' => $paginatorUnverified,
			'paginatorVerified' => $paginatorVerified,
			// Tab 2: Billing Processing
			'unprocessed' => $clientUnprocessed,
			'processed' => $clientProcessed,
			'paginatorUnprocessed' => $paginatorUnprocessed,
			'paginatorProcessed' => $paginatorProcessed,
			// Tab 3: Billing Confirmation
			'unconfirmed' => $clientUnconfirmed,
			'confirmed' => $clientConfirmed,
			'paginatorUnconfirmed' => $paginatorUnconfirmed,
			'paginatorConfirmed' => $paginatorConfirmed,
			// Tab 4: Billing Collectible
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




		// Search term



		// // Date filter
		// $conditions['date'] = '';
		// if (isset($this->request->query['date'])) {
		// 	$date = date('Y-m-d', strtotime($this->request->query['date']));
		// 	$conditions['date'] = "AND ClientContract.contract_date = '$date'";
		// 	$conditionPrint .= '&date=' . $date;
		// }

		// // Tab filter (contract type)
		// $conditions['contractType'] = '';
		// if (isset($this->request->query['tab'])) {
		// 	$tab = $this->request->query['tab'];
		// 	$conditions['contractType'] = " AND ClientContract.contract_type = '$tab'";
		// 	$conditionPrint .= '&tab=' . $tab;
		// }

		// if (isset($this->request->query['tabV'])) {
		// 	$tabV = $this->request->query['tabV'];
		// 	$conditions['contractType'] = " AND ClientContract.contract_type = '$tabV'";
		// 	$conditionPrint .= '&tabV=' . $tabV;
		// }

		// if (isset($this->request->query['tabP'])) {
		// 	$tabP = $this->request->query['tabP'];
		// 	$conditions['contractType'] = " AND ClientContract.contract_type = '$tabP'";
		// 	$conditionPrint .= '&tabP=' . $tabP;
		// }

		// if (isset($this->request->query['tabC'])) {
		// 	$tabC = $this->request->query['tabC'];
		// 	$conditions['contractType'] = " AND ClientContract.contract_type = '$tabC'";
		// 	$conditionPrint .= '&tabC=' . $tabC;
		// }

		// if (isset($this->request->query['tabPaid'])) {
		// 	$tabPaid = $this->request->query['tabPaid'];
		// 	$conditions['contractType'] = " AND ClientContract.contract_type = '$tabPaid'";
		// 	$conditionPrint .= '&tabPaid=' . $tabPaid;
		// }

		// // Quarter filter
		// $conditions['quarter'] = '';
		// if (isset($this->request->query['quarter']) && $this->request->query['quarter'] != '') {
		// 	$quarter = $this->request->query['quarter'];
		// 	$conditions['quarter'] = " AND BillingGeneration.contract_period = '$quarter'";
		// 	$conditionPrint .= '&quarter=' . $quarter;
		// }

		// if (isset($this->request->query['quarterV']) && $this->request->query['quarterV'] != '') {
		// 	$quarterV = $this->request->query['quarterV'];
		// 	$conditions['quarter'] = " AND BillingGeneration.contract_period = '$quarterV'";
		// 	$conditionPrint .= '&quarterV=' . $quarterV;
		// }

		// if (isset($this->request->query['quarterP']) && $this->request->query['quarterP'] != '') {
		// 	$quarterP = $this->request->query['quarterP'];
		// 	$conditions['quarter'] = " AND BillingGeneration.contract_period = '$quarterP'";
		// 	$conditionPrint .= '&quarterP=' . $quarterP;
		// }

		// if (isset($this->request->query['quarterC']) && $this->request->query['quarterC'] != '') {
		// 	$quarterC = $this->request->query['quarterC'];
		// 	$conditions['quarter'] = " AND BillingGeneration.contract_period = '$quarterC'";
		// 	$conditionPrint .= '&quarterC=' . $quarterC;
		// }

		// if (isset($this->request->query['quarterPaid']) && $this->request->query['quarterPaid'] != '') {
		// 	$quarterPaid = $this->request->query['quarterPaid'];
		// 	$conditions['quarter'] = " AND BillingGeneration.contract_period = '$quarterPaid'";
		// 	$conditionPrint .= '&quarterPaid=' . $quarterPaid;
		// }

		// // Month filter
		// $conditions['month'] = '';
		// if (isset($this->request->query['month']) && $this->request->query['month'] != '') {
		// 	$month = $this->request->query['month'];
		// 	$conditions['month'] = " AND BillingGeneration.contract_period = '$month'";
		// 	$conditionPrint .= '&month=' . $month;
		// }

		// if (isset($this->request->query['monthV']) && $this->request->query['monthV'] != '') {
		// 	$monthV = $this->request->query['monthV'];
		// 	$conditions['month'] = " AND BillingGeneration.contract_period = '$monthV'";
		// 	$conditionPrint .= '&monthV=' . $monthV;
		// }

		// if (isset($this->request->query['monthP']) && $this->request->query['monthP'] != '') {
		// 	$monthP = $this->request->query['monthP'];
		// 	$conditions['month'] = " AND BillingGeneration.contract_period = '$monthP'";
		// 	$conditionPrint .= '&monthP=' . $monthP;
		// }

		// if (isset($this->request->query['monthC']) && $this->request->query['monthC'] != '') {
		// 	$monthC = $this->request->query['monthC'];
		// 	$conditions['month'] = " AND BillingGeneration.contract_period = '$monthC'";
		// 	$conditionPrint .= '&monthC=' . $monthC;
		// }

		// if (isset($this->request->query['monthPaid']) && $this->request->query['monthPaid'] != '') {
		// 	$monthPaid = $this->request->query['monthPaid'];
		// 	$conditions['month'] = " AND BillingGeneration.contract_period = '$monthPaid'";
		// 	$conditionPrint .= '&monthPaid=' . $monthPaid;
		// }

		// // Tranche filter
		// $conditions['tranche'] = '';
		// if (isset($this->request->query['tranche']) && $this->request->query['tranche'] != '') {
		// 	$tranche = $this->request->query['tranche'];
		// 	$conditions['tranche'] = " AND BillingGeneration.term = '$tranche'";
		// 	$conditionPrint .= '&tranche=' . $tranche;
		// }

		// if (isset($this->request->query['trancheV']) && $this->request->query['trancheV'] != '') {
		// 	$trancheV = $this->request->query['trancheV'];
		// 	$conditions['tranche'] = " AND BillingGeneration.term = '$trancheV'";
		// 	$conditionPrint .= '&trancheV=' . $trancheV;
		// }

		// if (isset($this->request->query['trancheP']) && $this->request->query['trancheP'] != '') {
		// 	$trancheP = $this->request->query['trancheP'];
		// 	$conditions['tranche'] = " AND BillingGeneration.term = '$trancheP'";
		// 	$conditionPrint .= '&trancheP=' . $trancheP;
		// }

		// if (isset($this->request->query['trancheC']) && $this->request->query['trancheC'] != '') {
		// 	$trancheC = $this->request->query['trancheC'];
		// 	$conditions['tranche'] = " AND BillingGeneration.term = '$trancheC'";
		// 	$conditionPrint .= '&trancheC=' . $trancheC;
		// }

		// if (isset($this->request->query['tranchePaid']) && $this->request->query['tranchePaid'] != '') {
		// 	$tranchePaid = $this->request->query['tranchePaid'];
		// 	$conditions['tranche'] = " AND BillingGeneration.term = '$tranchePaid'";
		// 	$conditionPrint .= '&tranchePaid=' . $tranchePaid;
		// }

		// // Annual filter
		// // $conditions['annual'] = '';
		// // if (isset($this->request->query['annual']) && $this->request->query['annual'] != '') {
		// // 	$annual = $this->request->query['annual'];
		// // 	$conditions['annual'] = " AND BillingGeneration.billing_type = '$annual'";
		// // 	$conditionPrint .= '&annual=' . $annual;
		// // }

		// if (isset($this->request->query['annualV']) && $this->request->query['annualV'] != '') {
		// 	$annualV = $this->request->query['annualV'];
		// 	$conditions['annual'] = " AND BillingGeneration.billing_type = '$annualV'";
		// 	$conditionPrint .= '&annualV=' . $annualV;
		// }

		// if (isset($this->request->query['annualP']) && $this->request->query['annualP'] != '') {
		// 	$annualP = $this->request->query['annualP'];
		// 	$conditions['annual'] = " AND BillingGeneration.billing_type = '$annualP'";
		// 	$conditionPrint .= '&annualP=' . $annualP;
		// }

		// if (isset($this->request->query['annualC']) && $this->request->query['annualC'] != '') {
		// 	$annualC = $this->request->query['annualC'];
		// 	$conditions['annual'] = " AND BillingGeneration.billing_type = '$annualC'";
		// 	$conditionPrint .= '&annualC=' . $annualC;
		// }

		// if (isset($this->request->query['annualPaid']) && $this->request->query['annualPaid'] != '') {
		// 	$annualPaid = $this->request->query['annualPaid'];
		// 	$conditions['annual'] = " AND BillingGeneration.billing_type = '$annualPaid'";
		// 	$conditionPrint .= '&annualPaid=' . $annualPaid;
		// }

		// // Semi-annual filter
		// $conditions['semiAnnual1'] = '';
		// $conditions['semiAnnual2'] = '';
		// $conditions['semiAnnual3'] = '';
		// $conditions['semiAnnual4'] = '';

		// if (isset($this->request->query['semiAnnual1']) && $this->request->query['semiAnnual1'] != '') {
		// 	$semiAnnual1 = $this->request->query['semiAnnual1'];
		// 	$conditions['semiAnnual1'] = " AND BillingGeneration.billing_type = '$semiAnnual1'";
		// 	$conditionPrint .= '&semiAnnual1=' . $semiAnnual1;
		// }

		// if (isset($this->request->query['semiAnnual2']) && $this->request->query['semiAnnual2'] != '') {
		// 	$semiAnnual2 = $this->request->query['semiAnnual2'];
		// 	$conditions['semiAnnual2'] = " AND BillingGeneration.billing_type = '$semiAnnual2'";
		// 	$conditionPrint .= '&semiAnnual2=' . $semiAnnual2;
		// }

		// if (isset($this->request->query['semiAnnual3']) && $this->request->query['semiAnnual3'] != '') {
		// 	$semiAnnual3 = $this->request->query['semiAnnual3'];
		// 	$conditions['semiAnnual3'] = " AND BillingGeneration.billing_type = '$semiAnnual3'";
		// 	$conditionPrint .= '&semiAnnual3=' . $semiAnnual3;
		// }

		// if (isset($this->request->query['semiAnnual4']) && $this->request->query['semiAnnual4'] != '') {
		// 	$semiAnnual4 = $this->request->query['semiAnnual4'];
		// 	$conditions['semiAnnual4'] = " AND BillingGeneration.contract_type = '$semiAnnual4'";
		// 	$conditionPrint .= '&semiAnnual4=' . $semiAnnual4;
		// }


		// // Semi-annual filter
		// $conditions['semiAnnual1'] = '';
		// $conditions['semiAnnual2'] = '';
		// $conditions['semiAnnual3'] = '';
		// $conditions['semiAnnual4'] = '';

		// if (isset($this->request->query['semiAnnual1']) && $this->request->query['semiAnnual1'] != '') {
		// 	$semiAnnual1 = $this->request->query['semiAnnual1'];
		// 	$conditions['semiAnnual1'] = " AND BillingGeneration.contract_period = '$semiAnnual1'";
		// 	$conditionPrint .= '&semiAnnual1=' . $semiAnnual1;
		// }

		// if (isset($this->request->query['semiAnnual2']) && $this->request->query['semiAnnual2'] != '') {
		// 	$semiAnnual2 = $this->request->query['semiAnnual2'];
		// 	$conditions['semiAnnual2'] = " AND BillingGeneration.contract_period = '$semiAnnual2'";
		// 	$conditionPrint .= '&semiAnnual2=' . $semiAnnual2;
		// }

		// if (isset($this->request->query['semiAnnual3']) && $this->request->query['semiAnnual3'] != '') {
		// 	$semiAnnual3 = $this->request->query['semiAnnual3'];
		// 	$conditions['semiAnnual3'] = " AND BillingGeneration.contract_period = '$semiAnnual3'";
		// 	$conditionPrint .= '&semiAnnual3=' . $semiAnnual3;
		// }

		// if (isset($this->request->query['semiAnnual4']) && $this->request->query['semiAnnual4'] != '') {
		// 	$semiAnnual4 = $this->request->query['semiAnnual4'];
		// 	$conditions['semiAnnual4'] = " AND BillingGeneration.contract_period = '$semiAnnual4'";
		// 	$conditionPrint .= '&semiAnnual4=' . $semiAnnual4;
		// }

	// Helper function to format billing data
	private function formatBillingData($data)
	{
		$result = array();
		foreach ($data as $datas) {

			$result[] = [
				'id' => $datas['BillingGeneration']['id'],
				'reference_number' => $datas['ClientManagement']['reference_number'],
				'client_name' => $datas['ClientManagement']['client_name'],
				'url' => $datas['ClientManagement']['url'],
				'tax_identification' => $datas['ClientManagement']['tax_identification'],
				'focal_person' => $datas['ClientManagement']['focal_person'],
				'contact_number' => $datas['ClientManagement']['contact_number'],
				'contract_type' => $datas['ClientContract']['contract_type'],
				'service_type' => $datas['ClientContract']['service_type'],
				'gross_contract_amount' => $datas['ClientContract']['gross_contract_amount'],
				'billing_type' => $datas['BillingGeneration']['billing_type'],
				'term' => $datas['BillingGeneration']['term'],
				'percentage' => $datas['BillingGeneration']['percentage'],
				'contract_type' => $datas['ClientContract']['contract_type'],
				'billing_amount' => $datas['BillingGeneration']['billing_amount'],
				'abbreviation' => $datas['ClientManagement']['abbreviation'],
				'contract_date' => fdate($datas['ClientContract']['contract_date'], "m/d/Y"),
				'contract_expiration' => fdate($datas['ClientContract']['contract_expiration'], "m/d/Y"),
				'contract_status' => $datas['ClientContract']['contract_status'],
				'invoice_number' => $datas['BillingGeneration']['invoice_number'],
				'recepient' => $datas['BillingGeneration']['recepient'],
				'date_issued' => fdate($datas['BillingGeneration']['date_issued'], "m/d/Y"),
				'due_date' => fdate($datas['BillingGeneration']['due_date'], "m/d/Y"),
				'office' => $datas['BillingGeneration']['office'],
				'address' => $datas['BillingGeneration']['address'],
				'contract_period' => $datas['BillingGeneration']['contract_period'] ?? $datas['BillingGeneration']['from'] . $datas['BillingGeneration']['to'],
				'from' => $datas['BillingGeneration']['from'],
				'to' => $datas['BillingGeneration']['to'],
				'contract' => $datas['BillingGeneration']['contract'],
				'verified' => $datas['BillingGeneration']['verified'],
				'verified_state' => $datas['BillingGeneration']['verified_state'],
				'contract_id' => $datas['BillingGeneration']['contract_id'],
				'service_for' => $datas['BillingGeneration']['service_for'],
				'service_description' => $datas['BillingGeneration']['service_description'],
				'final_rate' => $datas['BillingGeneration']['final_rate'],
				'amount_received' => isset($datas['BillingGeneration']['amount_received']) ? $datas['BillingGeneration']['amount_received'] : null,
				'date_of_payment' => isset($datas['BillingGeneration']['date_of_payment']) ? fdate($datas['BillingGeneration']['date_of_payment'], "m/d/Y") : null,
				'pdf_opened_at'   => isset($datas['BillingGeneration']['pdf_opened_at']) ? $datas['BillingGeneration']['pdf_opened_at'] : null,
			];
		}
		return $result;
	}

	// Helper function to format billing data with emails
	// private function formatBillingDataWithEmails($data)
	// {
	// 	$result = $this->formatBillingData($data);

	// 	// Load emails for each record
	// 	$this->loadModel('ClientManagementEmail');
	// 	foreach ($result as &$record) {
	// 		$client_id = $this->BillingGeneration->ClientContract->find('first', array(
	// 			'conditions' => array('ClientContract.id' => $record['contract_id']),
	// 			'fields' => array('ClientContract.client_id')
	// 		));

	// 		if ($client_id) {
	// 			$emails = $this->ClientManagementEmail->find('all', array(
	// 				'conditions' => array('ClientManagementEmail.client_id' => $client_id['ClientContract']['client_id']),
	// 				'fields' => array('ClientManagementEmail.email_address')
	// 			));
	// 			$record['emails'] = $emails;
	// 		} else {
	// 			$record['emails'] = array();
	// 		}
	// 	}

	// 	return $result;
	// }
	private function formatBillingDataWithEmails($data)
	{
		$result = $this->formatBillingData($data);

		// Load emails for each record
		$this->loadModel('ClientManagementEmail');
		foreach ($result as &$record) {
			$client_id = $this->BillingGeneration->ClientContract->find('first', array(
				'conditions' => array('ClientContract.id' => $record['contract_id']),
				'fields' => array('ClientContract.client_id')
			));

			if ($client_id) {

				$emails = $this->ClientManagementEmail->find('all', array(
					'conditions' => array(
						'ClientManagementEmail.client_id' => $client_id['ClientContract']['client_id']
					),
					'fields' => array(
						'ClientManagementEmail.email_address'
					)
				));

				// Add static ALL option
				array_unshift($emails, array(
					'ClientManagementEmail' => array(
						'email_address' => 'ALL'
					)
				));

				$record['emails'] = $emails;
			} else {

				$record['emails'] = array(
					array(
						'ClientManagementEmail' => array(
							'email_address' => 'ALL'
						)
					)
				);
			}
		}

		return $result;
	}

	// 	private function formatBillingDataWithEmails($data)
	// {
	// 	$result = $this->formatBillingData($data);

	// 	$this->loadModel('ClientManagementEmail');

	// 	foreach ($result as &$record) {

	// 		$client_contract = $this->BillingGeneration->ClientContract->find('first', array(
	// 			'conditions' => array(
	// 				'ClientContract.id' => $record['contract_id']
	// 			),
	// 			'fields' => array(
	// 				'ClientContract.client_id'
	// 			),
	// 			'recursive' => -1
	// 		));

	// 		if (!empty($client_contract['ClientContract']['client_id'])) {

	// 			$emails = $this->ClientManagementEmail->find('all', array(
	// 				'conditions' => array(
	// 					'ClientManagementEmail.client_id' => $client_contract['ClientContract']['client_id']
	// 				),
	// 				'fields' => array(
	// 					'ClientManagementEmail.email_address',
	// 				),
	// 				'recursive' => -1
	// 			));

	// 			$record['emails'] = array();

	// 			// Add ALL option
	// 			$record['emails'][] = array(
	// 				'emails' => 'ALL',
	// 			);

	// 			$record['default_email'] = null;

	// 			foreach ($emails as $email) {

	// 				$emailData = array(
	// 					'emails' => $email['ClientManagementEmail']['email_address'],
	// 				);

	// 				$record['emails'][] = $emailData;

	// 				// Set default email

	// 			}

	// 		} else {

	// 			$record['emails'] = array(
	// 				array(
	// 					'emails' => 'ALL',
	// 				)
	// 			);

	// 			$record['default_email'] = null;

	// 		}
	// 	}

	// 	return $result;
	// }

	public function view($id = null)
	{
		$tmpData = $this->BillingGeneration->find('first', [
			'conditions' => [
				'BillingGeneration.id' => $id,
				'BillingGeneration.visible' => true
			],
			'joins' => [
				[
					'table' => 'client_contracts',
					'alias' => 'ClientContract',
					'type' => 'INNER',
					'conditions' => ['BillingGeneration.contract_id = ClientContract.id']
				],
				[
					'table' => 'client_managements',
					'alias' => 'ClientManagement',
					'type' => 'INNER',
					'conditions' => ['ClientContract.client_id = ClientManagement.id']
				]
			],
			'fields' => [
				'BillingGeneration.*',
				'ClientManagement.client_name',
				'ClientManagement.address',
				'ClientContract.*',
			]
		]);

		$this->loadModel('Signatory');
		$prep  = $this->Signatory->find('first', array(
			'conditions' => array(
				'Signatory.visible' => true,
				'Signatory.type' => 'prep',
			)
		));
		$app  = $this->Signatory->find('first', array(
			'conditions' => array(
				'Signatory.visible' => true,
				'Signatory.type' => 'app',
			)
		));

		$this->set([
			'response' => [
				'data' => $tmpData,
				'ok' => true,
				'prep' => $prep,
				'app' => $app
			],
			'_serialize' => 'response',
		]);
		// debug($tmpData);
		// die;
	}



	public function add()
	{


		$main = $this->request->data['ClientContract'];
		$BillingGeneration = $this->request->data['BillingGeneration'];
		$id = isset($main['id']) ? $main['id'] : null;
		$clientId = $this->request->data['Client'];

		if (empty($main['contract_type']) && !empty($BillingGeneration['contract_type'])) {
			$main['contract_type'] = $BillingGeneration['contract_type'];
		}
		// $client = $this->ClientManagement->find('first', array(
		// 	'conditions' => array('ClientManagement.id' => $clientId['client_id'], 'ClientManagement.visible' => true)
		// ));
		$clientIdValue = isset($clientId['client_id']) ? $clientId['client_id'] : null;


		if (!empty($BillingGeneration)) {

			$BillingGeneration['contract_id'] = $id;

			$BillingGeneration['billing_amount'] = $main['billing_amount'];
			$BillingGeneration['billing_type'] = $main['billing_type'];

			if (isset($BillingGeneration['date_issued'])) {
				$BillingGeneration['date_issued'] = date('Y-m-d', strtotime($BillingGeneration['date_issued']));
			}

			if (isset($BillingGeneration['due_date'])) {
				$BillingGeneration['due_date'] = date('Y-m-d', strtotime($BillingGeneration['due_date']));
			}

			if (isset($BillingGeneration['from'])) {
				$BillingGeneration['from'] = date('Y-m-d', strtotime($BillingGeneration['from']));
			}

			if (isset($BillingGeneration['to'])) {
				$BillingGeneration['to'] = date('Y-m-d', strtotime($BillingGeneration['to']));
			}

			if (!$this->BillingGeneration->save($BillingGeneration)) {
				$response = array(
					'ok' => false,
					'msg' => 'Data could not be saved this time.',
				);
				$this->set(array(
					'response' => $response,
					'_serialize' => 'response',
				));
				return;
			}

			if (!empty($id) && isset($main['contract_type'])) {
				$this->ClientContract->id = $id;
				$this->ClientContract->saveField('contract_type', $main['contract_type']);
			}

			$response = array(
				'ok' => true,
				'msg' => 'Data has been saved.',
			);

			$this->loadModel('UserLog');
			// ✅ Safe client name
			$clientName = isset($client['ClientManagement']['client_name']) ? $client['ClientManagement']['client_name'] : 'Unknown';
			// $this->UserLog->addLogs($client['ClientManagement']['client_name'] . ' - ' . $BillingGeneration['invoice_number'], 'Add', null, null, null, 'Billing Generation');
		} else {
			$response = array(
				'ok' => false,
				'msg' => 'No billing generation data provided.',
			);
		}

		$this->set(array(
			'response' => $response,
			'_serialize' => 'response',
		));
	}


	// public function edit($id = null)
	// {
	// 	$main = $this->request->data['BillingGeneration'];
	// 	$client = $this->request->data['ClientManagement'];

	// 	debug($main);
	// 	die();

	// 	$main['date_issued'] = fdate($main['date_issued'], 'Y-m-d');
	// 	$main['due_date'] = fdate($main['due_date'], 'Y-m-d');
	// 	$main['from'] = fdate($main['from'], 'Y-m-d');
	// 	$main['to'] = fdate($main['to'], 'Y-m-d');




	// 	if ($this->BillingGeneration->save($main)) {
	// 		$response = array(
	// 			'data' => $main,
	// 			'ok' => true,
	// 			'msg' => 'Data has been updated',
	// 		);

	// 		$this->loadModel('UserLog');
	// 		$this->UserLog->addLogs($client['client_name'] . ' - ' . $main['invoice_number'], 'Edit', null, null, null, 'Billing Generation');
	// 	} else {
	// 		$response = array(
	// 			'ok' => false,
	// 			'msg' => 'Failed to update',
	// 		);
	// 	}

	// 	$this->set(array(
	// 		'response' => $response,
	// 		'_serialize' => 'response',
	// 	));
	// }

	// public function edit($id = null)
	// {
	// 	// $main = $this->request->data['BillingGeneration'];
	// 	// $client = $this->request->data['ClientManagement'];

	// 	// $main['date_issued'] = fdate($main['date_issued'], 'Y-m-d');
	// 	// $main['due_date'] = fdate($main['due_date'], 'Y-m-d');
	// 	// $main['from'] = fdate($main['from'], 'Y-m-d');
	// 	// $main['to'] = fdate($main['to'], 'Y-m-d');

	// 	// Handle the new fields
	// 	// $main['amount_received'] = isset($main['amount_received']) ? $main['amount_received'] : 0;
	// 	// $main['date_of_payment'] = isset($main['date_of_payment']) ? fdate($main['date_of_payment'], 'Y-m-d') : null;
	// 	// $main['verified'] = isset($main['verified']) ? $main['verified'] : 0;

	// 	$main = $this->BillingGeneration->findById($id);

	// 	$main['BillingGeneration']['verified'] = isset($this->request->data['verified']) ? $this->request->data['verified'] : '';

	// 	$main['BillingGeneration']['amount_received'] = isset($this->request->data['amount_received']) ? $this->request->data['amount_received'] : '';

	// 	$main['BillingGeneration']['date_of_payment'] = isset($this->request->data['date_of_payment']) ? date('Y-m-d', strtotime($this->request->data['date_of_payment'])) : '';



	// 	if ($this->BillingGeneration->save($main)) {
	// 		$response = array(
	// 			'data' => $main,
	// 			'ok' => true,
	// 			'msg' => 'Data has been updated',
	// 		);

	// 		$this->loadModel('UserLog');
	// 		// $this->UserLog->addLogs($client['client_name'] . ' - ' . $main['invoice_number'], 'Edit', null, null, null, 'Billing Generation');
	// 	} else {
	// 		$response = array(
	// 			'ok' => false,
	// 			'msg' => 'Failed to update',
	// 		);
	// 	}

	// 	$this->set(array(
	// 		'response' => $response,
	// 		'_serialize' => 'response',
	// 	));
	// }

	public function api_payment($id = null)
	{

		$response = array(
			'ok'  => false,
			'msg' => 'Failed to update',
		);

		$existing = $this->BillingGeneration->findById($id);

		if (!empty($existing)) {

			$amount_received = $this->request->data['amount_received'];
			$date_of_payment = date('Y-m-d', strtotime($this->request->data['date_of_payment']));

			$this->BillingGeneration->id = $id;

			if ($this->BillingGeneration->save(array(
				'amount_received' => $amount_received,
				'date_of_payment' => $date_of_payment,
				'verified' => 4
			))) {

				$response = array(
					'ok'  => true,
					'msg' => 'Payment updated successfully',
				);
			}
		}

		$this->set(array(
			'response' => $response,
			'_serialize' => 'response',
		));
	}
	public function edit($id = null)
	{


		// Load existing record to preserve protected fields
		$existing = $this->BillingGeneration->findById($id);

		if (!$existing) {
			$response = array(
				'ok'  => false,
				'msg' => 'Record not found.',
			);
			$this->set(array('response' => $response, '_serialize' => 'response'));
			return;
		}

		$data = $this->request->data['BillingGeneration'] ?? '';
		$contractData = isset($this->request->data['ClientContract'])
			? $this->request->data['ClientContract'] : array();
		$client = isset($this->request->data['ClientManagement'])
			? $this->request->data['ClientManagement'] : array();

		// Fields allowed to be updated from the edit form
		$existing['BillingGeneration']['invoice_number']      = isset($data['invoice_number'])      ? $data['invoice_number']      : $existing['BillingGeneration']['invoice_number'];
		$existing['BillingGeneration']['recepient']           = isset($data['recepient'])            ? $data['recepient']           : $existing['BillingGeneration']['recepient'];
		$existing['BillingGeneration']['office']              = isset($data['office'])               ? $data['office']              : $existing['BillingGeneration']['office'];
		$existing['BillingGeneration']['address']             = isset($data['address'])              ? $data['address']             : $existing['BillingGeneration']['address'];
		$existing['BillingGeneration']['billing_amount']      = isset($data['billing_amount'])       ? $data['billing_amount']      : $existing['BillingGeneration']['billing_amount'];
		$existing['BillingGeneration']['billing_type']        = isset($data['billing_type'])         ? $data['billing_type']        : $existing['BillingGeneration']['billing_type'];
		$existing['BillingGeneration']['contract_period']     = isset($data['contract_period'])      ? $data['contract_period']     : $existing['BillingGeneration']['contract_period'];
		$existing['BillingGeneration']['term']                = isset($data['term'])                 ? $data['term']                : $existing['BillingGeneration']['term'];
		$existing['BillingGeneration']['percentage']          = isset($data['percentage'])           ? $data['percentage']          : $existing['BillingGeneration']['percentage'];
		$existing['BillingGeneration']['tax']                 = isset($data['tax'])                  ? $data['tax']                 : $existing['BillingGeneration']['tax'];
		$existing['BillingGeneration']['final_rate']          = isset($data['final_rate'])           ? $data['final_rate']          : $existing['BillingGeneration']['final_rate'];
		$existing['BillingGeneration']['service_for']         = isset($data['service_for'])          ? $data['service_for']         : $existing['BillingGeneration']['service_for'];
		$existing['BillingGeneration']['service_description'] = isset($data['service_description'])  ? $data['service_description'] : $existing['BillingGeneration']['service_description'];

		// Date fields — convert from YYYY-MM-DD (already converted by frontend)
		if (!empty($data['date_issued'])) {
			$existing['BillingGeneration']['date_issued'] = date('Y-m-d', strtotime($data['date_issued']));
		}
		if (!empty($data['due_date'])) {
			$existing['BillingGeneration']['due_date'] = date('Y-m-d', strtotime($data['due_date']));
		}
		if (!empty($data['from'])) {
			$existing['BillingGeneration']['from'] = date('Y-m-d', strtotime($data['from']));
		}
		if (!empty($data['to'])) {
			$existing['BillingGeneration']['to'] = date('Y-m-d', strtotime($data['to']));
		}

		// Protected fields — NEVER overwrite from edit form
		// verified, processed, payment_status, date_of_payment, 
		// amount_received, done are managed by other actions only

		if ($this->BillingGeneration->save($existing)) {
			// ✅ Now update ClientContract with contract_type if provided
			if (!empty($contractData) && isset($contractData['contract_type'])) {
				$contractId = $existing['BillingGeneration']['contract_id'];
				$this->ClientContract->id = $contractId;
				$this->ClientContract->saveField('contract_type', $contractData['contract_type']);
			}

			$response = array(
				'data' => $existing,
				'ok'   => true,
				'msg'  => 'Data has been updated',
			);

			$this->loadModel('UserLog');
			$clientName = isset($client['client_name']) ? $client['client_name'] : 'Unknown';
			$this->UserLog->addLogs(
				$clientName . ' - ' . $existing['BillingGeneration']['invoice_number'],
				'Edit',
				null,
				null,
				null,
				'Billing Generation'
			);
		} else {
			$response = array(
				'ok'  => false,
				'msg' => 'Failed to update',
			);
		}

		$this->set(array(
			'response' => $response,
			'_serialize' => 'response',
		));
	}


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
			$this->UserLog->addLogs($clientName . ' - ' . $billing['BillingGeneration']['invoice_number'], 'Delete', null, null, null, 'Billing Generation');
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



	// public function api_verified($id = null)
	// {

	// 	$billing = $this->BillingGeneration->find('first', array(
	// 		'conditions' => array('BillingGeneration.id' => $id),
	// 		'contain' => array(
	// 			'ClientContract' => array(
	// 				'ClientManagement'
	// 			)
	// 		)
	// 	));


	// 	$clientName = $billing['ClientContract']['ClientManagement']['client_name'];
	// 	$verify_status = $billing['BillingGeneration']['verified'];


	// 	switch ((int)$verify_status) {
	// 		case 0:
	// 			$this->BillingGeneration->query(
	// 				"UPDATE billing_generations SET verified = 1 WHERE id = " . (int)$id
	// 			);
	// 			break;

	// 		case 1:
	// 			$this->BillingGeneration->query(
	// 				"UPDATE billing_generations SET verified = 2 WHERE id = " . (int)$id
	// 			);
	// 			break;
	// 	}


	// 	$response = array(
	// 		'ok' => true,
	// 		'msg' => 'Saved.',
	// 	);

	// 	$this->loadModel('UserLog');
	// 	$this->UserLog->addLogs($clientName . ' - ' . $billing['BillingGeneration']['invoice_number'], 'Verified', null, null, null, 'Billing Generation');


	// 	$this->set(array(
	// 		'response' => $response,
	// 		'_serialize' => 'response',
	// 	));
	// }

	public function api_verified($id = null)
	{
		$billing = $this->BillingGeneration->find('first', array(
			'conditions' => array('BillingGeneration.id' => $id),
			'contain' => array(
				'ClientContract' => array(
					'ClientManagement'
				)
			)
		));




		if (!$billing) {
			$response = array(
				'ok' => false,
				'msg' => 'Billing not found.',
			);

			$this->set(array(
				'response' => $response,
				'_serialize' => 'response',
			));
			return;
		}

		$clientName = $billing['ClientContract']['ClientManagement']['client_name'];
		$invoice_number = $billing['BillingGeneration']['invoice_number'];
		$verify_status = $billing['BillingGeneration']['verified'];
		$state = $billing['BillingGeneration']['verified_state'];

		$action = '';
		$msg = '';

		if ($verify_status == 0 && $state == 0) {
			$this->BillingGeneration->query(
				"UPDATE billing_generations SET verified = 0, verified_state = 1 WHERE id = " . (int)$id
			);
			$action = 'Verified';
			$msg = 'Bill has been verified successfully.';
		}

		if ($verify_status == 0 && $state == 1) {
			$this->BillingGeneration->query(
				"UPDATE billing_generations SET verified = 1, verified_state = 2 WHERE id = " . (int)$id
			);
			$action = 'Verified';
			$msg = 'Bill has been verified successfully.';
		}

		if ($verify_status == 1 && $state == 2) {
			$this->BillingGeneration->query(
				"UPDATE billing_generations SET verified = 2, verified_state = 3  WHERE id = " . (int)$id
			);
			$action = 'Processed';
			$msg = 'Bill has been processed successfully.';
		}


		if ($verify_status == 2 && $state == 3) {
			$this->BillingGeneration->query(
				"UPDATE billing_generations SET verified = 3, verified_state = 4  WHERE id = " . (int)$id
			);
			$action = 'Generated';
			$msg = 'Bill has been generated successfully.';
		}


		if ($verify_status == 3 && $state == 4) {
			$this->BillingGeneration->query(
				"UPDATE billing_generations SET verified = 4, verified_state = 5  WHERE id = " . (int)$id
			);
			$action = 'Collected';
			$msg = 'Bill has been collected successfully.';
		}

		if ($verify_status == 4 && $state == 3) {
			$paymentDate = isset($this->request->data['date_of_payment']) && !empty($this->request->data['date_of_payment'])
				? date('Y-m-d', strtotime($this->request->data['date_of_payment']))
				: date('Y-m-d'); // fallback to today if none provided

			$this->BillingGeneration->id = $id;
			$this->BillingGeneration->save(array(
				'verified'         => 4,
				'verified_state'   => 6,
				'date_of_payment'  => $paymentDate,
				'payment_status'   => 1,
			));

			$action = 'Collected';
			$msg = 'Bill has been collected successfully.';
		}

		// if ($verify_status == 4 && $state == 3) {
		// 	$this->BillingGeneration->query(
		// 		"UPDATE billing_generations SET verified = 4, verified_state = 6, date_of_payment = CURDATE(), payment_status = 1  WHERE id = " . (int)$id
		// 	);
		// 	$action = 'Collected';
		// 	$msg = 'Bill has been collected successfully.';
		// }





		// switch ((int)$verify_status) {


		// 	case 0:
		// 		// Unverified → Verified
		// 		$this->BillingGeneration->query(
		// 			"UPDATE billing_generations SET verified_state = 1 WHERE id = " . (int)$id
		// 		);
		// 		$action = 'Verified';
		// 		$msg = 'Bill has been verified successfully.';
		// 		break;

		// 	case 1:
		// 		// Verified → Processed
		// 		$this->BillingGeneration->query(
		// 			"UPDATE billing_generations SET verified = 1, verified_state = 2 WHERE id = " . (int)$id
		// 		);
		// 		$action = 'Processed';
		// 		$msg = 'Bill has been processed successfully.';
		// 		break;

		// 	case 2:
		// 		// Processed → Confirmed
		// 		$this->BillingGeneration->query(
		// 			"UPDATE billing_generations SET verified = 2, verified_state = 3  WHERE id = " . (int)$id
		// 		);
		// 		$action = 'Confirmed';
		// 		$msg = 'Bill has been confirmed successfully.';
		// 		break;

		// 	case 3:
		// 		// Processed → Confirmed
		// 		$this->BillingGeneration->query(
		// 			"UPDATE billing_generations SET verified = 3, verified_state = 4,  date_of_payment = CURDATE() WHERE id = " . (int)$id

		// 		);
		// 		$action = 'Collected';
		// 		$msg = 'Bill has been collected successfully.';
		// 		break;

		// 	case 4:
		// 		// Already at final stage - can't verify further
		// 		$action = 'Already collected';
		// 		$msg = 'This bill is already collected. Please use the payment feature in the Collectible tab.';
		// 		break;

		// 	default:
		// 		$action = 'Unknown Status';
		// 		$msg = 'Unable to process this bill. Unknown verification status.';
		// 		break;
		// }


		$response = array(
			'ok' => true,
			'msg' => $msg,
			'action' => $action,
			'new_status' => (int)$verify_status < 3 ? (int)$verify_status + 1 : 3
		);

		// Log the action only if status was updated
		if ((int)$verify_status < 3) {
			$this->loadModel('UserLog');
			$this->UserLog->addLogs(
				$clientName . ' - ' . $invoice_number,
				$action,
				null,
				null,
				null,
				'Billing Generation'
			);
		}

		$this->set(array(
			'response' => $response,
			'_serialize' => 'response',
		));
	}

	// public function api_send_email($id = null)
	// {
	// 	$billing = $this->BillingGeneration->find('first', array(
	// 		'conditions' => array('BillingGeneration.id' => $id),
	// 		'contain' => array(
	// 			'ClientContract' => array(
	// 				'ClientManagement'
	// 			)
	// 		)
	// 	));


	// 	if (!$billing) {
	// 		$response = array(
	// 			'ok' => false,
	// 			'msg' => 'Billing not found.',
	// 		);

	// 		$this->set(array(
	// 			'response' => $response,
	// 			'_serialize' => 'response',
	// 		));
	// 		return;
	// 	}

	// 	$clientName = $billing['ClientContract']['ClientManagement']['client_name'];
	// 	$invoice_number = $billing['BillingGeneration']['invoice_number'];
	// 	$verify_status = $billing['BillingGeneration']['verified'];

	// 	$action = '';
	// 	$msg = '';



	// 	switch ((int)$verify_status) {


	// 		case 0:
	// 			// Unverified → Verified
	// 			$this->BillingGeneration->query(
	// 				"UPDATE billing_generations SET verified = 1 WHERE id = " . (int)$id
	// 			);
	// 			$action = 'Verified';
	// 			$msg = 'Bill has been verified successfully.';
	// 			break;

	// 		case 1:
	// 			// Verified → Processed
	// 			$this->BillingGeneration->query(
	// 				"UPDATE billing_generations SET verified = 2 WHERE id = " . (int)$id
	// 			);
	// 			$action = 'Processed';
	// 			$msg = 'Bill has been processed successfully.';
	// 			break;

	// 		case 2:
	// 			// Processed → Confirmed
	// 			$this->BillingGeneration->query(
	// 				"UPDATE billing_generations SET verified = 3 WHERE id = " . (int)$id
	// 			);
	// 			$action = 'Confirmed';
	// 			$msg = 'Bill has been confirmed successfully.';
	// 			break;

	// 		case 3:
	// 			// Processed → Confirmed
	// 			$this->BillingGeneration->query(
	// 				"UPDATE billing_generations SET verified = 4, date_of_payment = CURDATE() WHERE id = " . (int)$id

	// 			);
	// 			$action = 'Collected';
	// 			$msg = 'Bill has been collected successfully.';
	// 			break;

	// 		case 4:
	// 			// Already at final stage - can't verify further
	// 			$action = 'Already collected';
	// 			$msg = 'This bill is already collected. Please use the payment feature in the Collectible tab.';
	// 			break;

	// 		default:
	// 			$action = 'Unknown Status';
	// 			$msg = 'Unable to process this bill. Unknown verification status.';
	// 			break;
	// 	}


	// 	$response = array(
	// 		'ok' => true,
	// 		'msg' => $msg,
	// 		'action' => $action,
	// 		'new_status' => (int)$verify_status < 3 ? (int)$verify_status + 1 : 3
	// 	);

	// 	// Log the action only if status was updated
	// 	if ((int)$verify_status < 3) {
	// 		$this->loadModel('UserLog');
	// 		$this->UserLog->addLogs(
	// 			$clientName . ' - ' . $invoice_number,
	// 			$action,
	// 			null,
	// 			null,
	// 			null,
	// 			'Billing Generation'
	// 		);
	// 	}

	// 	$this->set(array(
	// 		'response' => $response,
	// 		'_serialize' => 'response',
	// 	));
	// }


	public function api_send_email_notif($id = null)
	{
		$this->loadModel('BillingGenerationEmail');

		$emailr = $this->request->data['email'] ?? "";


		$billing = $this->BillingGeneration->find('first', array(
			'conditions' => array('BillingGeneration.id' => $id),
			'contain' => array(
				'ClientContract' => array(
					'ClientManagement'
				)
			)
		));


		if (!$billing) {
			$response = array(
				'ok'  => false,
				'msg' => 'Billing not found.',
			);
			$this->set(array('response' => $response, '_serialize' => 'response'));
			return;
		}

		$clientName     = $billing['ClientContract']['ClientManagement']['client_name'];
		$clientEmail    = $this->request->data['email'] ?? ""; // make sure this field exists
		$invoice_number = $billing['BillingGeneration']['invoice_number'];
		$verify_status  = $billing['BillingGeneration']['verified'];
		$billing_type  = $billing['BillingGeneration']['billing_type'];
		$from  = $billing['BillingGeneration']['from'];
		$to  = $billing['BillingGeneration']['to'];
		$state = $billing['BillingGeneration']['verified_state'];
		$amount_received = $billing['BillingGeneration']['billing_amount'];
		$service_desc = $billing['BillingGeneration']['service_description'];
		$due = $billing['BillingGeneration']['due_date'];
		$service_for = $billing['BillingGeneration']['service_for'];

		$action     = '';
		$msg        = '';
		$emailSent  = false;
		$newStatus  = (int)$verify_status;


			if ($emailr == 'ALL') {

			$all_emails = $this->ClientManagementEmail->find('all', array(
				'conditions' => array(
					'ClientManagementEmail.visible' => true,
					'ClientManagementEmail.client_id' => $billing['ClientContract']['ClientManagement']['id'],
				)
			));
				

			if (!empty($all_emails)) {

				foreach ($all_emails as $emailx) {



					$this->_sendBillingEmailNotif(
						$emailx['ClientManagementEmail']['email_address'],
						$clientName,
						$invoice_number,
						"Billing Notification: Invoice #" . $invoice_number,
						"Dear <strong>" . $clientName . "</strong>,<br><br>
						We would like to inform you that your bill with invoice number 
						<strong>#" . $invoice_number . "</strong> is now being processed.<br><br>
						We will send a separate email once the bill has been processed.<br><br>
						Thank you.
						<br><br>
						Status: <strong>Processing</strong>
						",
						$billing_type,
						$from,
						$to,
						$service_desc,
						$amount_received,
						$due,
						$service_for
					);
				}
			}
		} else {

			$this->_sendBillingEmailNotif(
				$clientEmail,
				$clientName,
				$invoice_number,
				"Billing Notification: Invoice #" . $invoice_number,
				"Dear <strong>" . $clientName . "</strong>,<br><br>
				We would like to inform you that your bill with invoice number 
				<strong>#" . $invoice_number . "</strong> is now being processed.<br><br>
				We will send a separate email once the bill has been processed.<br><br>
				Thank you.
				<br><br>
				
				Status: <strong>Processing</strong>
				",
						$billing_type,
						$from,
						$to,
						$service_desc,
						$amount_received,
						$due,
						$service_for
					);
		}

		// $this->_sendBillingEmailNotif(
		// 	$clientEmail,
		// 	$clientName,
		// 	$invoice_number,
		// 	"Billing Notification: Invoice #" . $invoice_number,
		// 	"Dear <strong>" . $clientName . "</strong>,<br><br>
		// We would like to inform you that your bill with invoice number 
		// <strong>#" . $invoice_number . "</strong> is now being processed.<br><br>
		// We will send a separate email once the bill has been processed.<br><br>
		// Thank you.
		// <br><br>
		
		// Status: <strong>Processing</strong>
		// ",
		// 	$billing_type,
		// 	$from,
		// 	$to,
		// 	$service_desc,
		// 	$amount_received,
		// 	$due,
		// 	$service_for
		// );

		$response = array(
			'ok'         => true,
			'msg'        => $msg,
		);

		$this->set(array('response' => $response, '_serialize' => 'response'));
	}


	private function _sendBillingEmailNotif($clientEmail, $clientName, $invoiceNumber, $subject, $bodyLine, $billing_type, $from, $to, $service_desc, $amount_received, $due, $service_for, $logoUrl = null)
	{
		if (empty($clientEmail)) {
			return false;
		}

		try {
			App::uses('CakeEmail', 'Network/Email');

			// ── Logo block ────────────────────────────────────────────────────
			// Option 1: Use a URL passed in (e.g. https://yourdomain.com/img/logo.png)
			// Option 2: Fallback to a default logo path from your public folder
			// Option 3: No logo — header will still look clean without it
			if (empty($logoUrl)) {
				$logoUrl = $this->serverUrl() . '/img/Logo.png'; // ← set your default logo URL here
			}

			$logoBlock = '
            <div style="margin-bottom: 14px;">
                <img src="' . $logoUrl . '"
                     alt="My Creative Panda Inc."
                     width="160"
                     style="display: block; margin: 0 auto; max-height: 60px; object-fit: contain;"
                     onerror="this.style.display=\'none\'"
                />
            </div>
        ';

			// ── Full HTML body ─────────────────────────────────────────────────
			$htmlBody = '
        <div style="font-family: Arial, sans-serif; background-color: #f4f4f4; padding: 30px 0; margin: 0;">
            <div style="max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 8px; overflow: hidden; border: 1px solid #e0e0e0;">

                <!-- Header -->
                <div style="background-color: #1a6b3c; padding: 28px 32px; text-align: center;">
                    ' . $logoBlock . '
                    <h1 style="margin: 0; color: #ffffff; font-size: 22px; font-weight: 600; letter-spacing: 0.5px;">
                        Billing Notification
                    </h1>
                    <p style="margin: 6px 0 0; color: #a8d9bc; font-size: 13px;">My Creative Panda Inc.</p>
                </div>

                <!-- Body -->
                <div style="padding: 32px;">
                    <p style="margin: 0 0 24px; font-size: 15px; color: #555555; line-height: 1.7;">
                        ' . $bodyLine . '
                    </p>

                    <!-- Invoice Badge -->
                    <div style="background-color: #eef8f2; border-left: 4px solid #1a6b3c; border-radius: 4px; padding: 14px 20px; margin-bottom: 28px;">
                        <p style="margin: 0; font-size: 13px; color: #666666; text-transform: uppercase; letter-spacing: 0.5px;">Invoice Number</p>
                        <p style="margin: 4px 0 0; font-size: 20px; font-weight: 700; color: #1a6b3c;">#' . $invoiceNumber . '</p>
                    </div>

                    <p style="margin: 0 0 28px; font-size: 14px; color: #777777; line-height: 1.6;">
                        If you have any questions, please don\'t hesitate to contact our billing department.
                    </p>
                    <p style="margin: 0; font-size: 14px; color: #333333; line-height: 1.6;">
                        Best regards,
                    </p>
                </div>

                <!-- Footer / Signature -->
                <div style="background-color: #f4faf6; border-top: 1px solid #d4eddc; padding: 24px 32px;">
                    <p style="margin: 0 0 4px; font-size: 15px; font-weight: 700; color: #1a6b3c;">
                        MY CREATIVE PANDA INC.
                    </p>
                    <p style="margin: 0 0 12px; font-size: 13px; color: #777777; line-height: 1.6;">
                        2nd Floor, Amari Building, Blk. 3, Brgy. San Nicolas,<br>
                        McArthur Highway, Tarlac City.
                    </p>
                    <table style="border-collapse: collapse; width: 100%;">
                        <tr>
                            <td style="padding: 3px 0; font-size: 13px; color: #555555;">
                                &#127760;
                                <a href="http://www.mycreativepanda.ph" style="color: #1a6b3c; text-decoration: none;">
                                    www.mycreativepanda.ph
                                </a>
                            </td>
                        </tr>
                        <tr>
                            <td style="padding: 3px 0; font-size: 13px; color: #555555;">
                                &#9993;
                                <a href="mailto:billing@mycreativepanda.ph" style="color: #1a6b3c; text-decoration: none;">
                                    billing@mycreativepanda.ph
                                </a>
                            </td>
                        </tr>
                        <tr>
                            <td style="padding: 3px 0; font-size: 13px; color: #555555;">
                                &#128222; (0458005828) &nbsp;|&nbsp; 0917-128-1476
                            </td>
                        </tr>
                    </table>
                    <div style="border-top: 1px solid #d4eddc; margin-top: 16px; padding-top: 12px;">
                        <p style="margin: 0; font-size: 11px; color: #aaaaaa; text-align: center;">
                            &copy; ' . '2006' . ' My Creative Panda Inc. All rights reserved.
                        </p>
                    </div>
                </div>

            </div>
        </div>
        ';

			$Email = new CakeEmail();
			$Email->emailFormat('html');
			$Email->template('', 'billing_notification');
			$Email->to($clientEmail, $clientName);
			$Email->subject($subject);
			$Email->from(array($this->Global->Settings('email') => 'MY CREATIVE PANDA INC.'));

			// ── Attach a file ──────────────────────────────────────────────────────────
			// $Email->attachments(array(
			// 	'invoice_' . $invoiceNumber . '.pdf' => array(   // ← name shown in email
			// 		'file'     => APP . 'webroot/files/invoices/' . $invoiceNumber . '.pdf',  // ← actual file path on server
			// 		'mimetype' => 'application/pdf',
			// 	)
			// ));

			return $Email->send($htmlBody);
		} catch (Exception $e) {
			CakeLog::error('Billing Email Error: ' . $e->getMessage());
			return false;
		}
	}

	public function api_send_email($id = null)
	{


		$this->loadModel('BillingGenerationEmail');

		$billing = $this->BillingGeneration->find('first', array(
			'conditions' => array('BillingGeneration.id' => $id),
			'contain' => array(
				'ClientContract' => array(
					'ClientManagement'
				)
			)
		));


		$email_all = $this->request->data['email'];




		if (!$billing) {
			$response = array(
				'ok'  => false,
				'msg' => 'Billing not found.',
			);
			$this->set(array('response' => $response, '_serialize' => 'response'));
			return;
		}

		$clientName     = $billing['ClientContract']['ClientManagement']['client_name'];
		$clientEmail    = $this->request->data['email'] ?? ""; // make sure this field exists
		$invoice_number = $billing['BillingGeneration']['invoice_number'];
		$verify_status  = $billing['BillingGeneration']['verified'];
		$billing_type  = $billing['BillingGeneration']['billing_type'] == 'ANNUAL' ? 'ANNUAL' : $billing['BillingGeneration']['contract_period'];
		$from  = $billing['BillingGeneration']['from'];
		$to  = $billing['BillingGeneration']['to'];
		$state = $billing['BillingGeneration']['verified_state'];
		$amount_received = $billing['BillingGeneration']['billing_amount'];
		$service_desc = $billing['BillingGeneration']['service_description'];
		$due = $billing['BillingGeneration']['due_date'];
		$date_issued = $billing['BillingGeneration']['date_issued'];
		$service_for = $billing['BillingGeneration']['service_for'];


		$action     = '';
		$msg        = '';
		$emailSent  = false;
		$newStatus  = (int)$verify_status;

		// ─── Status transition + email ───────────────────────────────────────────




		// if($verify_status == 2 && $state == 3){

		// 	if($email_all == 'ALL'){

		// 	$all_emails = $this->BillingGenerator->find('all', array(
		// 				'conditions' => array(
		// 						'BillingGenerator.visible' => true,
		// 						'BillingGenerator.billing_genarator_id' => $id,
		// 				)
		// 		));

		// 		if(!empty($all_emails )){
		// 			foreach($all_emails as $email__){
		// 				 $this->_sendBillingEmailOR(
		// 	$email_['BillingGenerator']['email'],
		// 	$clientName,
		// 	$invoice_number,
		// 	// "Billing Status Update: " . ($verify_status == 1 && $state == 2 ? 'Processed' : ($verify_status == 2 && $state == 3 ? 'Generated' : ($verify_status == 3 && $state == 4 ? 'Collected' : ))),

		// 	"Billing Status Update: " . (
		// 			($verify_status == 1 && $state == 2) ? 'Processed' :
		// 			(($verify_status == 2 && $state == 3) ? 'Generated' :
		// 			(($verify_status == 3 && $state == 4) ? 'Collected' : 'Unknown'))
		// 		),
		// 		"Dear " . $clientName . ",<br><br>
		// 			Your bill with invoice number <strong>" . $invoice_number . "</strong> 
		// 			has been updated to status: <strong>" . 
		// 			(
		// 				($verify_status == 1 && $state == 2) ? 'Processed' :
		// 				(($verify_status == 2 && $state == 3) ? 'Generated' :
		// 				(($verify_status == 3 && $state == 4) ? 'Collected' : 'Unknown'))
		// 			) . 
		// 			"</strong>.<br><br>Thank you.",


		// 		);
		// 			}
		// 		}

		// 	 $this->_sendBillingEmailOR(
		// 	$clientEmail,
		// 	$clientName,
		// 	$invoice_number,
		// 	// "Billing Status Update: " . ($verify_status == 1 && $state == 2 ? 'Processed' : ($verify_status == 2 && $state == 3 ? 'Generated' : ($verify_status == 3 && $state == 4 ? 'Collected' : ))),

		// 	"Billing Status Update: " . (
		// 			($verify_status == 1 && $state == 2) ? 'Processed' :
		// 			(($verify_status == 2 && $state == 3) ? 'Generated' :
		// 			(($verify_status == 3 && $state == 4) ? 'Collected' : 'Unknown'))
		// 		),
		// 		"Dear " . $clientName . ",<br><br>
		// 			Your bill with invoice number <strong>" . $invoice_number . "</strong> 
		// 			has been updated to status: <strong>" . 
		// 			(
		// 				($verify_status == 1 && $state == 2) ? 'Processed' :
		// 				(($verify_status == 2 && $state == 3) ? 'Generated' :
		// 				(($verify_status == 3 && $state == 4) ? 'Collected' : 'Unknown'))
		// 			) . 
		// 			"</strong>.<br><br>Thank you.",


		// 		);

		// 	} else {

		// 	}

		// } 

		if ($verify_status == 2 && $state == 3) {

			$status_text = (
				($verify_status == 1 && $state == 2) ? 'Processed' : (($verify_status == 2 && $state == 3) ? 'Generated' : (($verify_status == 3 && $state == 4) ? 'Collected' : 'Unknown'))
			);

			if ($email_all == 'ALL') {

				$all_emails = $this->ClientManagementEmail->find('all', array(
					'conditions' => array(
						'ClientManagementEmail.visible' => true,
						'ClientManagementEmail.client_id' => $billing['ClientContract']['ClientManagement']['id'],
					)
				));


				if (!empty($all_emails)) {

					foreach ($all_emails as $email__) {

						// 	$this->_sendBillingEmailOR(
						// 		$email__['ClientManagementEmail']['email_address'],
						// 		$clientName,
						// 		$invoice_number,
						// 		"Billing Status Update: " . $status_text,
						// 		"Dear <strong>" . $clientName . "</srong>,<br><br>
						// Your bill with invoice number <strong>" . $invoice_number . "</strong> 
						// has been updated to status: <strong>" . $status_text . "</strong>.
						// <br><br>Thank you.",
						// 		$billing_type,
						// 		$from,
						// 		$to,
						// 		$service_desc,
						// 		$amount_received,
						// 		$due,
						// 	);

						$this->_sendBillingEmailOR(
							$email__['ClientManagementEmail']['email_address'],
							$clientName,
							$invoice_number,
							"Billing Status Update: " . $status_text,
							"Dear <strong>" . $clientName . "</strong>,<br><br>
							Your bill with invoice number <strong>" . $invoice_number . "</strong> 
							has been updated to the status: <strong>" . $status_text . "</strong>.<br><br>
							Please find below your billing statement.<br><br>
							Thank you.",
							$billing_type,
							$from,
							$to,
							$service_desc,
							$amount_received,
							$due,
							$date_issued,
							$service_for
						);
					}
				}
			} else {

				$this->_sendBillingEmailOR(
					$clientEmail,
					$clientName,
					$invoice_number,
					"Billing Status Update: " . $status_text,
					"Dear <strong>" . $clientName . "</strong>,<br><br>
							Your bill with invoice number <strong>" . $invoice_number . "</strong> 
							has been updated to the status: <strong>" . $status_text . "</strong>.<br><br>
							Please find below your billing statement.<br><br>
							Thank you.",
					$billing_type,
					$from,
					$to,
					$service_desc,
					$amount_received,
					$due,
					$date_issued,
					$service_for
				);
			}
		}




		// if($verify_status != 2 && $state != 3){
		// 	$this->_sendBillingEmail(
		// 	$clientEmail,
		// 	$clientName,
		// 	$invoice_number,
		// 	// "Billing Status Update: " . ($verify_status == 1 && $state == 2 ? 'Processed' : ($verify_status == 2 && $state == 3 ? 'Generated' : ($verify_status == 3 && $state == 4 ? 'Collected' : ))),

		// 	"Billing Status Update: " . (
		// 			($verify_status == 1 && $state == 2) ? 'Processed' :
		// 			(($verify_status == 2 && $state == 3) ? 'Generated' :
		// 			(($verify_status == 3 && $state == 4) ? 'Collected' : 'Unknown'))
		// 		),
		// 		"Dear " . $clientName . ",<br><br>
		// 			Your bill with invoice number <strong>" . $invoice_number . "</strong> 
		// 			has been updated to status: <strong>" . 
		// 			(
		// 				($verify_status == 1 && $state == 2) ? 'Processed' :
		// 				(($verify_status == 2 && $state == 3) ? 'Generated' :
		// 				(($verify_status == 3 && $state == 4) ? 'Collected' : 'Unknown'))
		// 			) . 
		// 			"</strong>.<br><br>Thank you.",




		// );
		// }


		if ($verify_status != 2 && $state != 3) {

			$status_text = (
				($verify_status == 1 && $state == 2) ? 'Processed' : (($verify_status == 2 && $state == 3) ? 'Generated' : (($verify_status == 3 && $state == 4) ? 'Collected' : 'Unknown'))
			);

			if ($email_all == 'ALL') {

				$all_emails = $this->ClientManagementEmail->find('all', array(
					'conditions' => array(
						'ClientManagementEmail.visible' => true,
						'ClientManagementEmail.client_id' => $billing['ClientContract']['ClientManagement']['id'],

					)
				));


				if (!empty($all_emails)) {

					foreach ($all_emails as $email__) {

						$this->_sendBillingEmail(
							$email__['ClientManagementEmail']['email_address'],

							$clientName,
							$invoice_number,
							"Billing Status Update: " . $status_text,
							"Dear <strong>" . $clientName . "</strong>,<br><br>
							We would like to inform you that your bill with invoice number <strong>" . $invoice_number . "</strong> is now processed.<br><br>
							Status: <strong>" . $status_text . "</strong><br><br>
							We will send a separate email once the bill has been generated.<br><br>
							Thank you.",
							$billing_type,
							$from,
							$to,
							$service_desc,
							$amount_received,
							$due,
							$date_issued,
							$service_for
						);
					}
				}
			} else {

				// 	$this->_sendBillingEmail(
				// 		$clientEmail,
				// 		$clientName,
				// 		$invoice_number,
				// 		"Billing Status Update: " . $status_text,
				// 		"Dear <strong>" . $clientName . "</strong>,<br><br>
				// Your bill with invoice number <strong>" . $invoice_number . "</strong> 
				// has been updated to status: <strong>" . $status_text . "</strong>.
				// <br><br>Thank you.",
				// 		$billing_type,
				// 		$from,
				// 		$to,
				// 		$service_desc,
				// 		$amount_received,
				// 		$due,
				// 	);

				$this->_sendBillingEmail(
					$clientEmail,
					$clientName,
					$invoice_number,
					"Billing Status Update: " . $status_text,
					"Dear <strong>" . $clientName . "</strong>,<br><br>
					We would like to inform you that your bill with invoice number <strong>" . $invoice_number . "</strong> is now processed.<br><br>
					Status: <strong>" . $status_text . "</strong><br><br>
					We will send a separate email once the bill has been generated.<br><br>
					Thank you.",
					$billing_type,
					$from,
					$to,
					$service_desc,
					$amount_received,
					$due,
					$date_issued,
					$service_for
				);
			}
		}



		// ─── Response ────────────────────────────────────────────────────────────
		$response = array(
			'ok'         => true,
			'msg'        => $msg,
			'action'     => $action,
			'new_status' => $newStatus,
			'email_sent' => $emailSent,
		);

		$this->set(array('response' => $response, '_serialize' => 'response'));
	}


// ─── Private email helper ─────────────────────────────────────────────────────
	/**
	 * Sends a billing status email to the client.
	 *
	 * @param  string $toEmail        Recipient email address
	 * @param  string $clientName     Recipient display name
	 * @param  string $invoiceNumber  Invoice reference number
	 * @param  string $subject        Email subject line
	 * @param  string $bodyLine       Main message line (HTML allowed)
	 * @return bool                   TRUE if email was sent successfully
	 */
	private function _sendBillingEmail($clientEmail, $clientName, $invoiceNumber, $subject, $bodyLine, $billing_type, $from, $to, $service_desc, $amount_received, $due, $date_issued, $service_for, $logoUrl = null)
	{
		if (empty($clientEmail)) {
			return false;
		}

		try {
			App::uses('CakeEmail', 'Network/Email');

			// ── Logo block ────────────────────────────────────────────────────
			// Option 1: Use a URL passed in (e.g. https://yourdomain.com/img/logo.png)
			// Option 2: Fallback to a default logo path from your public folder
			// Option 3: No logo — header will still look clean without it
			if (empty($logoUrl)) {
				$logoUrl = $this->serverUrl() . '/img/Logo.png'; // ← set your default logo URL here
			}

			$logoBlock = '
            <div style="margin-bottom: 14px;">
                <img src="' . $logoUrl . '"
                     alt="My Creative Panda Inc."
                     width="160"
                     style="display: block; margin: 0 auto; max-height: 60px; object-fit: contain;"
                     onerror="this.style.display=\'none\'"
                />
            </div>
        ';

			// ── Full HTML body ─────────────────────────────────────────────────
			$htmlBody = '
        <div style="font-family: Arial, sans-serif; background-color: #f4f4f4; padding: 30px 0; margin: 0;">
            <div style="max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 8px; overflow: hidden; border: 1px solid #e0e0e0;">

                <!-- Header -->
                <div style="background-color: #1a6b3c; padding: 28px 32px; text-align: center;">
                    ' . $logoBlock . '
                    <h1 style="margin: 0; color: #ffffff; font-size: 22px; font-weight: 600; letter-spacing: 0.5px;">
                        Billing Notification
                    </h1>
                    <p style="margin: 6px 0 0; color: #a8d9bc; font-size: 13px;">My Creative Panda Inc.</p>
                </div>

                <!-- Body -->
                <div style="padding: 32px;">
                    <p style="margin: 0 0 24px; font-size: 15px; color: #555555; line-height: 1.7;">
                        ' . $bodyLine . '
                    </p>

                    <!-- Invoice Badge -->
                    <div style="background-color: #eef8f2; border-left: 4px solid #1a6b3c; border-radius: 4px; padding: 14px 20px; margin-bottom: 28px;">
                        <p style="margin: 0; font-size: 13px; color: #666666; text-transform: uppercase; letter-spacing: 0.5px;">Invoice Number</p>
                        <p style="margin: 4px 0 0; font-size: 20px; font-weight: 700; color: #1a6b3c;">#' . $invoiceNumber . '</p>
                    </div>

                    <p style="margin: 0 0 28px; font-size: 14px; color: #777777; line-height: 1.6;">
                        If you have any questions, please don\'t hesitate to contact our billing department.
                    </p>
                    <p style="margin: 0; font-size: 14px; color: #333333; line-height: 1.6;">
                        Best regards,
                    </p>
                </div>

                <!-- Footer / Signature -->
                <div style="background-color: #f4faf6; border-top: 1px solid #d4eddc; padding: 24px 32px;">
                    <p style="margin: 0 0 4px; font-size: 15px; font-weight: 700; color: #1a6b3c;">
                        MY CREATIVE PANDA INC.
                    </p>
                    <p style="margin: 0 0 12px; font-size: 13px; color: #777777; line-height: 1.6;">
                        2nd Floor, Amari Building, Blk. 3, Brgy. San Nicolas,<br>
                        McArthur Highway, Tarlac City.
                    </p>
                    <table style="border-collapse: collapse; width: 100%;">
                        <tr>
                            <td style="padding: 3px 0; font-size: 13px; color: #555555;">
                                &#127760;
                                <a href="http://www.mycreativepanda.ph" style="color: #1a6b3c; text-decoration: none;">
                                    www.mycreativepanda.ph
                                </a>
                            </td>
                        </tr>
                        <tr>
                            <td style="padding: 3px 0; font-size: 13px; color: #555555;">
                                &#9993;
                                <a href="mailto:billing@mycreativepanda.ph" style="color: #1a6b3c; text-decoration: none;">
                                    billing@mycreativepanda.ph
                                </a>
                            </td>
                        </tr>
                        <tr>
                            <td style="padding: 3px 0; font-size: 13px; color: #555555;">
                                &#128222; (0458005828) &nbsp;|&nbsp; 0917-128-1476
                            </td>
                        </tr>
                    </table>
                    <div style="border-top: 1px solid #d4eddc; margin-top: 16px; padding-top: 12px;">
                        <p style="margin: 0; font-size: 11px; color: #aaaaaa; text-align: center;">
                            &copy; ' . '2006' . ' My Creative Panda Inc. All rights reserved.
                        </p>
                    </div>
                </div>

            </div>
        </div>
        ';

			$Email = new CakeEmail();
			$Email->emailFormat('html');
			$Email->template('', 'billing_notification');
			$Email->to($clientEmail, $clientName);
			$Email->subject($subject);
			$Email->from(array($this->Global->Settings('email') => 'MY CREATIVE PANDA INC.'));

			// ── Attach a file ──────────────────────────────────────────────────────────
			// $Email->attachments(array(
			// 	'invoice_' . $invoiceNumber . '.pdf' => array(   // ← name shown in email
			// 		'file'     => APP . 'webroot/files/invoices/' . $invoiceNumber . '.pdf',  // ← actual file path on server
			// 		'mimetype' => 'application/pdf',
			// 	)
			// ));

			return $Email->send($htmlBody);
		} catch (Exception $e) {
			CakeLog::error('Billing Email Error: ' . $e->getMessage());
			return false;
		}
	}

	private function _sendBillingEmailOR($clientEmail, $clientName, $invoiceNumber, $subject, $bodyLine, $billing_type, $from, $to, $service_desc, $amount_received, $due, $date_issued, $service_for, $logoUrl = null)
	{
		if (empty($clientEmail)) {
			return false;
		}

		try {

			App::uses('CakeEmail', 'Network/Email');

			// ══════════════════════════════════════════════════════════════
			// STEP 0 — GENERATE / PERSIST PDF TRACKING TOKEN
			// ══════════════════════════════════════════════════════════════

			// Look up the billing record by invoice number to get/set a token
			$billingRecord = $this->BillingGeneration->find('first', array(
				'conditions' => array(
					'BillingGeneration.invoice_number' => $invoiceNumber,
					'BillingGeneration.visible'         => true,
				),
				'fields'    => array('BillingGeneration.id', 'BillingGeneration.pdf_tracking_token'),
				'recursive' => -1,
			));

			$trackingToken = null;
			if ($billingRecord) {
				if (!empty($billingRecord['BillingGeneration']['pdf_tracking_token'])) {
					$trackingToken = $billingRecord['BillingGeneration']['pdf_tracking_token'];
				} else {
					$trackingToken = bin2hex(random_bytes(24)); // 48-char hex token
					$this->BillingGeneration->id = $billingRecord['BillingGeneration']['id'];
					$this->BillingGeneration->saveField('pdf_tracking_token', $trackingToken);
				}
			}

			$baseUrl       = rtrim($this->serverUrl(), '/');
			$trackPixelUrl = $baseUrl . '/track/pdf/' . $trackingToken . '?action=pixel';
			$trackPdfUrl   = $baseUrl . '/track/pdf/' . $trackingToken . '?action=pdf';

			// ══════════════════════════════════════════════════════════════
			// STEP 1 — GENERATE PDF WITH FPDF AND SAVE TO DISK
			// ══════════════════════════════════════════════════════════════

			require_once("wordwrap.php");

			$this->loadModel('Signatory');
			$prep  = $this->Signatory->find('first', array(
				'conditions' => array(
					'Signatory.visible' => true,
					'Signatory.type' => 'prep',
				)
			));
			$app  = $this->Signatory->find('first', array(
				'conditions' => array(
					'Signatory.visible' => true,
					'Signatory.type' => 'app',
				)
			));


			$pdf = new ConductPDF();
			$pdf->SetMargins(10, 10, 10);
			$pdf->AliasNbPages();
			$pdf->AddPage("P");

			// ── HEADER ────────────────────────────────────────────────────
			// $pdf->Image($this->serverUrl() . '/assets/img/header.png', 0, 0, 100);
			// $pdf->Image($this->serverUrl() . 'assets/img/Logo.png', 20, 15, 25);
			$pdf->Image($this->serverUrl() . '/img/NEWSS.png', 0, 0, 210, 300);
			$pdf->Image($this->serverUrl() . '/assets/img/MCP.png', 20, 10, 30, 30);
			$pdf->Image($this->serverUrl() . '/assets/img/f-final.png', 35, 267, 150);



			// $pdf->Image($this->serverUrl() . '/assets/img/print-footer.png', 0, 255, 210);

			$pdf->SetXY(55, 20);
			$pdf->SetFont("Times", 'B', 12);
			$pdf->Cell(0, 6, 'MY CREATIVE PANDA INC.', 0, 1);

			$pdf->SetX(55);
			$pdf->SetFont("Times", '', 12);
			$pdf->Cell(0, 5, '2nd Floor, Amari Building, Blk. 3, Brgy. San Nicolas, McArthur Highway, Tarlac City', 0, 1);

			$pdf->SetX(55);
			$pdf->Cell(0, 5, 'VAT Reg. TIN: 009-927-023-000', 0, 1);

			// ── TITLE ─────────────────────────────────────────────────────
			$pdf->Ln(10);
			$pdf->SetFont("Times", 'B', 14);
			$pdf->Cell(0, 8, 'BILLING STATEMENT', 0, 1, 'C');

			$pdf->SetFont("Times", '', 12);
			$pdf->Cell(0, 6, 'Invoice #: ' . $invoiceNumber, 0, 1, 'C');
			$pdf->Cell(0, 6, 'DATE: ' . strtoupper(date('F d, Y', strtotime($date_issued))), 0, 1, 'C');

			// ── CLIENT ────────────────────────────────────────────────────
			$pdf->Ln(5);
			$pdf->SetFont("Times", 'B', 12);
			$pdf->Cell(0, 5, 'TO:', 0, 1);

			$pdf->SetFont("Times", 'B', 12);
			$pdf->Cell(0, 5, strtoupper($clientName), 0, 1);

			$pdf->SetFont("Times", '', 12);
			$pdf->MultiCell(0, 5, strtoupper('2nd Floor, Amari Building, Blk. 3, Brgy. San Nicolas, McArthur Highway, Tarlac City')); // static address

			$pdf->Ln(3);
			$pdf->SetFont("Times", 'B', 12);
			$pdf->Cell(0, 5, 'SERVICE FOR:', 0, 1);

			$pdf->SetFont("Times", 'B', 12);
			$pdf->Cell(0, 5, strtoupper($service_for), 0, 1); // static service

			// ── TABLE ─────────────────────────────────────────────────────
			$pdf->Ln(5);

			// Table Header
			$pdf->SetFont("Times", 'B', 12);
			$pdf->SetFillColor(255, 255, 255);
			$pdf->Cell(65, 8, 'DATE COVERED',        1, 0, 'C');
			$pdf->Cell(40, 8, 'BILLING PERIOD',     1, 0, 'C');
			$pdf->Cell(55, 8, 'SERVICE DESCRIPTION', 1, 0, 'C');
			$pdf->Cell(30, 8, 'AMOUNT',              1, 1, 'C');

			// Table Row — static data
			//   $pdf->SetFont("Times", '', 10);
			//   $pdf->Cell(45, 10, 'YEAR ' . date('Y'),                               1, 0, 'C');
			//   $pdf->Cell(45, 10, 'ANNUAL',                                           1, 0, 'C');
			//   $pdf->Cell(60, 10, 'Website Maintenance and Professional Assistance',  1, 0, 'C');
			//   $pdf->Cell(40, 10, number_format(12000.00, 2),                 1, 1, 'C');

			//   // Total Row
			//   $pdf->Cell(150, 8, '', 0, 0);
			//   $pdf->Cell(40, 8, number_format(12000.00, 2), 1, 1, 'C');

			$pdf->SetFont("Times", '', 12);

			// $y = $pdf->GetY();
			// $x = $pdf->GetX();

			// // Column heights
			// $lineHeight = 5;
			// $desc = 'Website Maintenance and Professional Assistance';

			// // Calculate height needed
			// $startY = $pdf->GetY();

			// // DATE COVERED
			// $pdf->Cell(45, 10, date('F', strtotime($from)) . ' - ' . date('F, Y', strtotime($to)), 1, 0, 'C');

			// // CONTRACT PERIOD
			// $pdf->Cell(45, 10, $billing_type, 1, 0, 'C');

			// // SERVICE DESCRIPTION (wrapped)
			// $xDesc = $pdf->GetX();
			// $yDesc = $pdf->GetY();

			// $pdf->MultiCell(60, 5, $service_desc, 1, 'C');

			// // Get height used by MultiCell
			// $afterY = $pdf->GetY();
			// $rowHeight = $afterY - $yDesc;

			// // Move to AMOUNT column position
			// $pdf->SetXY($xDesc + 70, $yDesc);

			// // AMOUNT
			// $pdf->Cell(40, $rowHeight, 'P ' . $amount_received, 1, 1, 'C');

			// // Total Row
			// $pdf->Cell(150, 8, '', 0, 0);
			// $pdf->Cell(40, 8, 'P ' . $amount_received, 1, 1, 'C');

			$startX = $pdf->GetX();
			$startY = $pdf->GetY();

			// --- Draw DATE COVERED ---
			$pdf->MultiCell(65, 8, date('F', strtotime($from)) . ' - ' . date('F, Y', strtotime($to)), 0, 'C');
			$afterY1 = $pdf->GetY();

			// --- Draw CONTRACT PERIOD ---
			$pdf->SetXY($startX + 65, $startY);
			$pdf->MultiCell(40, 8, $billing_type, 0, 'C');
			$afterY2 = $pdf->GetY();

			// --- Draw SERVICE DESCRIPTION ---
			$pdf->SetXY($startX + 65 + 40, $startY);
			$pdf->MultiCell(55, 8, $service_desc, 0, 'C');
			$afterY3 = $pdf->GetY();

			// --- Calculate uniform row height ---
			$rowHeight = max($afterY1, $afterY2, $afterY3) - $startY;

			// --- Draw borders manually with uniform height ---
			$pdf->Rect($startX,              $startY, 65, $rowHeight);
			$pdf->Rect($startX + 65,         $startY, 40, $rowHeight);
			$pdf->Rect($startX + 65 + 40,    $startY, 55, $rowHeight);
			$pdf->Rect($startX + 65 + 40 + 55, $startY, 30, $rowHeight);

			// --- Draw AMOUNT text centered in its cell ---
			$pdf->SetXY($startX + 65 + 40 + 55, $startY);
			$pdf->Cell(30, $rowHeight, $amount_received, 0, 1, 'C');

			// --- Move cursor below the row ---
			$pdf->SetXY($startX, $startY + $rowHeight);

			// --- Total Row ---
			$pdf->Cell(65 + 40 + 55, 8, '', 0, 0);
			$pdf->Cell(30, 8, $amount_received, 1, 1, 'C');

			// ── DUE DATE ──────────────────────────────────────────────────
			$pdf->Ln(3);
			$pdf->SetFont("Times", 'B', 12);
			$pdf->Cell(0, 6, 'DUE DATE: ' . $due, 0, 1, 'R'); // static due date

			// // ── SIGNATURES ────────────────────────────────────────────────
			// $pdf->Ln(5);
			// $startY = $pdf->GetY();
			// $width  = 80;

			// // Prepared By
			// $pdf->SetX(15);
			// $pdf->SetFont("Times", '', 10);
			// $pdf->Cell($width, 5, 'Prepared by:', 0, 1, 'L');

			// $pdf->SetX(0);
			// $pdf->SetFont("Times", 'B', 11);
			// $pdf->Cell(10, 5, '', 0, 1, 'L');
			// $pdf->Cell(60, 6, !empty($prep) ? strtoupper($prep['Signatory']['name']) : '', 0, 1, 'C');


			// $pdf->SetX(15);
			// $pdf->Cell($width - 30, 0, '', 'B', 1);

			// $pdf->SetX(0);
			// $pdf->SetFont("Times", 'I', 10);
			// $pdf->Cell($width, 5, !empty($prep) ? strtoupper($prep['Signatory']['position']) : '', 0, 1, 'C');


			// $pdf->Ln(8);

			// // Approved By
			// $pdf->SetX(15);
			// $pdf->SetFont("Times", '', 10);
			// $pdf->Cell($width, 5, 'Approved by:', 0, 1, 'L');

			// $pdf->SetX(0);
			// $pdf->SetFont("Times", 'B', 11);
			// $pdf->Cell(10, 5, '', 0, 1, 'L');
			// $pdf->Cell(60, 6,  !empty($app) ? strtoupper($app['Signatory']['name']) : '', 0, 1, 'C');


			// $pdf->SetX(15);
			// $pdf->Cell($width - 30, 0, '', 'B', 1);

			// $pdf->SetX(0);
			// $pdf->SetFont("Times", 'I', 10);
			// $pdf->Cell($width, 5, !empty($app) ? strtoupper($app['Signatory']['position']) : '', 0, 1, 'C');


			// // ── NOTE BOX (RIGHT SIDE) ─────────────────────────────────────
			// $pdf->SetXY(110, $startY);
			// $x = 110;
			// $y = $startY;
			// $w = 80;

			// $noteText = "Note:\nPlease deposit payment through this\n\nLANDBANK Account:\n\nAccount #: 007-2118-561\nAccount Name: My Creative Panda Inc.\nLANDBANK: Tarlac Branch";

			// $pdf->SetFont("Times", '', 10);
			// $lineHeight = 5;
			// $nbLines    = substr_count($noteText, "\n") + 1;
			// $h          = $nbLines * $lineHeight + 4;

			// $pdf->SetDrawColor(76, 175, 80);
			// $pdf->SetLineWidth(0.5);
			// $pdf->SetDash(2, 2);
			// $pdf->Rect($x, $y, $w, $h);
			// $pdf->SetDash();

			// $pdf->SetXY($x + 2, $y + 2);
			// $pdf->SetTextColor(0, 0, 0);
			// $pdf->MultiCell($w - 4, 5, $noteText, 0);

			// // ── FOOTER ────────────────────────────────────────────────────
			// $pdf->Ln(20);
			// $pdf->SetFont("Times", '', 10);
			// $pdf->Cell(0, 5, 'Attn: Make all check payable to "MY CREATIVE PANDA INC."', 0, 1);

			// // Prepared by signature
			// if (!empty($prep['Signatory']['signature_file'])) {
			// 	$pdf->Image(
			// 		$this->serverUrl() . '/uploads/signatories/' . $prep['Signatory']['signature_file'],
			// 		18,
			// 		150,
			// 		35,
			// 		15
			// 	);
			// }

			// // Approved by signature
			// if (!empty($app['Signatory']['signature_file'])) {
			// 	$pdf->Image(
			// 		$this->serverUrl() . '/uploads/signatories/' . $app['Signatory']['signature_file'],
			// 		18,
			// 		178,
			// 		35,
			// 		15
			// 	);
			// }

			// ================= SIGNATURES =================
			$pdf->Ln(8);

			$tableBottomY    = $pdf->GetY();
			$pageHeight      = 330.2;
			$bottomMargin    = 20;
			$totalSigsHeight = 80;   // approx height for both signature blocks

			if (($tableBottomY + $totalSigsHeight) > ($pageHeight - $bottomMargin)) {
				$pdf->AddPage();
				$cursorY = 15;
			} else {
				$cursorY = $tableBottomY;
			}

			$startY = $cursorY; // used later for the note box alignment
			$sigX   = 15;
			$lineW  = 50;
			$sigW   = 35;
			$sigH   = 13;

			$signatures = [
				[
					'label'    => 'Prepared by',
					'name'     => !empty($prep) ? strtoupper($prep['Signatory']['name'])      : '',
					'position' => !empty($prep) ? strtoupper($prep['Signatory']['position'])  : '',
					'file'     => !empty($prep) ? $prep['Signatory']['signature_file']        : '',
				],
				[
					'label'    => 'Approved by',
					'name'     => !empty($app)  ? strtoupper($app['Signatory']['name'])       : '',
					'position' => !empty($app)  ? strtoupper($app['Signatory']['position'])   : '',
					'file'     => !empty($app)  ? $app['Signatory']['signature_file']         : '',
				],
			];
			foreach ($signatures as $sig) {
				// ① Label: "Prepared by:" / "Approved by:" — TOP, with space below
				$pdf->SetFont("Times", '', 12);
				$pdf->SetXY($sigX, $cursorY);
				$pdf->Cell($lineW, 6, $sig['label'] . ':', 0, 1, 'L');
				$cursorY += 1; // ✅ space between label and signature image

				// ② Signature image — sits directly above the name
				if (!empty($sig['file'])) {
					$pdf->Image(
						$this->serverUrl() . '/uploads/signatories/' . $sig['file'],
						$sigX,
						$cursorY,
						$sigW,
						$sigH
					);
				}
				$cursorY += $sigH - 5; // advance past image

				// ③ Name (bold, centered) — right below image
				$pdf->SetFont("Times", 'B', 12);
				$pdf->SetXY(0, $cursorY);
				$pdf->Cell(72, 6, $sig['name'], 0, 1, 'C');
				$cursorY += 6;

				// ④ Underline
				$pdf->SetXY($sigX, $cursorY);
				$pdf->Cell($lineW - 5, 0, '', 'B', 1);
				$cursorY += 1;

				// ⑤ Position (italic, centered)
				$pdf->SetFont("Times", '', 12);
				$pdf->SetXY(0, $cursorY);
				$pdf->Cell(72, 6, $sig['position'], 0, 1, 'C');
				$cursorY += 6;

				// ⑥ Gap before next block
				$cursorY += 8; // ✅ space between "Prepared by" and "Approved by" blocks
			}

			// -------- NOTE BOX (RIGHT SIDE) — aligned to $startY --------
			$x = 110;
			$y = $startY + 20;
			$w = 80;

			$text = "Note:\nPlease deposit payment through this\n\nLANDBANK Account:\n\nAccount #: 007-2118-561\nAccount Name: My Creative Panda Inc.\nLANDBANK: Tarlac Branch";

			$pdf->SetFont("Times", '', 12);
			$lineHeight = 6;
			$nbLines    = substr_count($text, "\n") + 1;
			$h          = $nbLines * $lineHeight + 4;

			// Dashed green border
			$pdf->SetDrawColor(76, 175, 80);
			$pdf->SetLineWidth(0.5);
			$pdf->SetDash(2, 2);
			$pdf->Rect($x, $y, $w, $h);
			$pdf->SetDash();

			// Text inside box
			$pdf->SetXY($x + 2, $y + 2);
			$pdf->SetTextColor(0, 0, 0);
			$pdf->MultiCell($w - 4, 6, $text, 0);

			// ================= FOOTER =================
			$pdf->Ln(10);
			$pdf->SetFont("Times", '', 12);
			$pdf->Cell(0, 5, 'Attn: Make all check payable to "MY CREATIVE PANDA INC."', 0, 1);



			// ── SAVE PDF TO DISK ──────────────────────────────────────────
			$invoiceDir = APP . 'webroot/files/invoices/';
			$filePath   = $invoiceDir . 'invoice_' . $invoiceNumber . '.pdf';

			if (!is_dir($invoiceDir)) {
				mkdir($invoiceDir, 0755, true);
			}

			$pdf->Output($filePath, 'F'); // 'F' = save to file

			// ══════════════════════════════════════════════════════════════
			// STEP 2 — BUILD HTML EMAIL BODY
			// ══════════════════════════════════════════════════════════════

			if (empty($logoUrl)) {
				$logoUrl = $this->serverUrl() . '/assets/img/MCP.png';
			}

			$logoBlock = '
            <div style="margin-bottom: 14px;">
                <img src="' . $logoUrl . '"
                     alt="My Creative Panda Inc."
                     width="160"
                     style="display: block; margin: 0 auto; max-height: 60px; object-fit: contain;"
                     onerror="this.style.display=\'none\'"
                />
            </div>
        ';

			$htmlBody = '
        <div style="font-family: Arial, sans-serif; background-color: #f4f4f4; padding: 30px 0; margin: 0;">
            <div style="max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 8px; overflow: hidden;
		border: 1px solid #e0e0e0;">

                <!-- Header -->
                <div style="background-color: #1a6b3c; padding: 28px 32px; text-align: center;">
                    ' . $logoBlock . '
                    <h1 style="margin: 0; color: #ffffff; font-size: 22px; font-weight: 600; letter-spacing: 0.5px;">
                        Billing Notification
                    </h1>
                    <p style="margin: 6px 0 0; color: #a8d9bc; font-size: 13px;">My Creative Panda Inc.</p>
                </div>

                <!-- Body -->
                <div style="padding: 32px;">
                    <p style="margin: 0 0 16px; font-size: 15px; color: #333333; line-height: 1.6;">
                        
                    </p>
                    <p style="margin: 0 0 24px; font-size: 15px; color: #555555; line-height: 1.7;">
                        ' . $bodyLine . '
                    </p>

                    <!-- Invoice Badge -->
                    <div style="background-color: #eef8f2; border-left: 4px solid #1a6b3c; border-radius: 4px; padding: 14px 20px; margin-bottom: 28px;">
                        <p style="margin: 0; font-size: 13px; color: #666666; text-transform: uppercase; letter-spacing: 0.5px;">Invoice Number</p>
                        <p style="margin: 4px 0 0; font-size: 20px; font-weight: 700; color: #1a6b3c;">#' . htmlspecialchars($invoiceNumber) . '</p>
                    </div>

                    <!-- Invoice Table -->
                    <table style="width: 100%; border-collapse: collapse; margin-bottom: 28px; font-size: 14px;">
                        <thead>
                            <tr style="background-color: #1a6b3c; color: #ffffff;">
                                <th style="padding: 10px 12px; text-align: left;">Date Covered</th>
                                <th style="padding: 10px 12px; text-align: left;">Billing Period</th>
                                <th style="padding: 10px 12px; text-align: left;">Service Description</th>
                                <th style="padding: 10px 12px; text-align: right;">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr style="background-color: #f9f9f9;">
                                <td style="padding: 10px 12px; color: #444444; border-bottom: 1px solid #e0e0e0;">' . date("F", strtotime($from)) . ' - ' .  date("F, Y", strtotime($to)) . '</td>
                                <td style="padding: 10px 12px; color: #444444; border-bottom: 1px solid #e0e0e0;">' . $billing_type . '</td>
                                <td style="padding: 10px 12px; color: #444444; border-bottom: 1px solid #e0e0e0;">' . $service_desc . '</td>
                                <td style="padding: 10px 12px; color: #444444; border-bottom: 1px solid #e0e0e0; text-align: right;">' . $amount_received . '</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" style="padding: 10px 12px; text-align: right; font-weight: 700; color: #333333;">Total:</td>
                                <td style="padding: 10px 12px; text-align: right; font-weight: 700; color: #1a6b3c;">' . $amount_received . '</td>
                            </tr>
                        </tfoot>
                    </table>

                    <!-- Due Date -->
                    <div style="background-color: #fff8e1; border-left: 4px solid #f9a825; border-radius: 4px; padding: 12px 20px; margin-bottom: 28px;">
                        <p style="margin: 0; font-size: 13px; color: #888888; text-transform: uppercase; letter-spacing: 0.5px;">Due Date</p>
                        <p style="margin: 4px 0 0; font-size: 16px; font-weight: 700; color: #f9a825;">' . $due . '</p>
                    </div>

                    <!-- Tracked PDF Button -->
                    ' . ($trackingToken ? '
                    <div style="text-align: center; margin-bottom: 28px;">
                        <a href="' . $trackPdfUrl . '"
                           style="display: inline-block; background-color: #1a6b3c; color: #ffffff;
                                  font-size: 14px; font-weight: 600; text-decoration: none;
                                  padding: 12px 28px; border-radius: 4px; letter-spacing: 0.3px;">
                           📄 View / Download Billing Statement
                        </a>
                    </div>' : '') . '

                    <!-- Payment Details -->
                    <div style="background-color: #f0f8f4; border: 1px dashed #1a6b3c; border-radius: 4px; padding: 16px 20px; margin-bottom: 28px;">
                        <p style="margin: 0 0 8px; font-size: 13px; font-weight: 700; color: #1a6b3c; text-transform: uppercase;">Payment Details</p>
                        <p style="margin: 0 0 4px; font-size: 13px; color: #555555;">Please deposit payment through:</p>
                        <p style="margin: 8px 0 2px; font-size: 13px; font-weight: 700; color: #333333;">LANDBANK Account:</p>
                        <p style="margin: 2px 0; font-size: 13px; color: #555555;">Account #: <strong>007-2118-561</strong></p>
                        <p style="margin: 2px 0; font-size: 13px; color: #555555;">Account Name: <strong>My Creative Panda Inc.</strong></p>
                        <p style="margin: 2px 0; font-size: 13px; color: #555555;">Branch: <strong>LANDBANK Tarlac Branch</strong></p>
                        <p style="margin: 12px 0 0; font-size: 12px; color: #888888; font-style: italic;">
                            Attn: Make all checks payable to "MY CREATIVE PANDA INC."
                        </p>
                    </div>

                    <p style="margin: 0 0 8px; font-size: 14px; color: #777777; line-height: 1.6;">
                        If you have any questions, please don\'t hesitate to contact our billing department.
                    </p>
                    <p style="margin: 0; font-size: 14px; color: #333333;">Best regards,</p>
                </div>

                <!-- Footer -->
                <div style="background-color: #f4faf6; border-top: 1px solid #d4eddc; padding: 24px 32px;">
                    <p style="margin: 0 0 2px; font-size: 15px; font-weight: 700; color: #1a6b3c;">MY CREATIVE PANDA INC.</p>
                    <p style="margin: 0 0 12px; font-size: 13px; color: #777777; line-height: 1.6;">
                        2nd Floor, Amari Building, Blk. 3, Brgy. San Nicolas,<br>
                        McArthur Highway, Tarlac City.
                    </p>
                    <table style="border-collapse: collapse; width: 100%;">
                        <tr>
                            <td style="padding: 3px 0; font-size: 13px; color: #555555;">
                                &#127760;
                                <a href="http://www.mycreativepanda.ph" style="color: #1a6b3c; text-decoration: none;">www.mycreativepanda.ph</a>
                            </td>
                        </tr>
                        <tr>
                            <td style="padding: 3px 0; font-size: 13px; color: #555555;">
                                &#9993;
                                <a href="mailto:billing@mycreativepanda.ph" style="color: #1a6b3c; text-decoration: none;">billing@mycreativepanda.ph</a>
                            </td>
                        </tr>
                        <tr>
                            <td style="padding: 3px 0; font-size: 13px
							; color: #555555;">
                                &#128222; (0458005828) &nbsp;|&nbsp; 0917-128-1476
                            </td>
                        </tr>
                    </table>
                    <div style="border-top: 1px solid #d4eddc; margin-top: 16px; padding-top: 12px;">
                        <p style="margin: 0; font-size: 11px; color: #aaaaaa; text-align: center;">
                            &copy; ' . '2006' . ' My Creative Panda Inc. All rights reserved.
                        </p>
                    </div>
                </div>

            </div>
        </div>
        ' . ($trackingToken ? '<img src="' . $trackPixelUrl . '" width="1" height="1" style="display:none;border:0;" alt="" />' : '') . '
        ';

			// ══════════════════════════════════════════════════════════════
			// STEP 3 — SEND EMAIL WITH PDF ATTACHED
			// ══════════════════════════════════════════════════════════════

			$Email = new CakeEmail();
			$Email->emailFormat('html');
			$Email->to($clientEmail, $clientName);
			$Email->subject($subject);
			$Email->from(array($this->Global->Settings('email') => 'MY CREATIVE PANDA INC.'));

			// if (file_exists($filePath)) {
			// 	$Email->attachments(array(
			// 		'BILLING STATEMENT.pdf' => array(
			// 			'file'     => $filePath,
			// 			'mimetype' => 'application/pdf',
			// 		)
			// 	));
			// } else {
			// 	CakeLog::warning('Billing Email: PDF not found at ' . $filePath . ' — sending without attachment.');
			// }

			return $Email->send($htmlBody);
		} catch (Exception $e) {
			CakeLog::error('Billing Email Error: ' . $e->getMessage());
			return false;
		}
	}

	// ══════════════════════════════════════════════════════════════
	// PDF TRACKING — called when client opens/downloads the PDF
	// Route: GET /track/pdf/:token
	// No auth required (accessed by the client via email link)
	// ══════════════════════════════════════════════════════════════
	public function track_pdf($token = null)
	{
		$this->RequestHandler->ext = 'json';

		if (empty($token)) {
			// Return transparent 1x1 GIF pixel regardless
			$this->_serveTrackingPixel();
			return;
		}

		// Sanitize token (alphanumeric + dash only)
		$safeToken = preg_replace('/[^a-zA-Z0-9\-]/', '', $token);

		// Find billing record by token
		$billing = $this->BillingGeneration->find('first', array(
			'conditions' => array(
				'BillingGeneration.pdf_tracking_token' => $safeToken,
				'BillingGeneration.visible' => true,
			),
			'fields' => array(
				'BillingGeneration.id',
				'BillingGeneration.pdf_opened_at',
				'BillingGeneration.invoice_number',
			),
			'recursive' => -1,
		));

		if ($billing) {
			// Only record first open — don't overwrite subsequent opens
			if (empty($billing['BillingGeneration']['pdf_opened_at'])) {
				$this->BillingGeneration->id = $billing['BillingGeneration']['id'];
				$this->BillingGeneration->saveField('pdf_opened_at', date('Y-m-d H:i:s'));
				CakeLog::info('PDF Tracking: Invoice ' . $billing['BillingGeneration']['invoice_number'] . ' opened at ' . date('Y-m-d H:i:s'));
			}
		}

		// Determine if this is a pixel request or a PDF serve request
		$action = isset($this->request->query['action']) ? $this->request->query['action'] : 'pixel';

		if ($action === 'pdf' && $billing) {
			// Serve the actual PDF file
			$invoiceNumber = $billing['BillingGeneration']['invoice_number'];
			$filePath = APP . 'webroot/files/invoices/invoice_' . $invoiceNumber . '.pdf';

			if (file_exists($filePath)) {
				$this->response->type('application/pdf');
				$this->response->header('Content-Disposition', 'inline; filename="BILLING STATEMENT.pdf"');
				$this->response->header('Content-Length', filesize($filePath));
				$this->response->body(file_get_contents($filePath));
				$this->response->send();
				exit;
			}
		}

		// Default: serve tracking pixel (1x1 transparent GIF)
		$this->_serveTrackingPixel();
	}

	/**
	 * Outputs a 1×1 transparent GIF and halts execution.
	 */
	private function _serveTrackingPixel()
	{
		$gif = base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
		header('Content-Type: image/gif');
		header('Content-Length: ' . strlen($gif));
		header('Cache-Control: no-store, no-cache, must-revalidate');
		header('Pragma: no-cache');
		echo $gif;
		exit;
	}

	public function reverse($id = null)
	{
		$billing = $this->BillingGeneration->find('first', array(
			'conditions' => array('BillingGeneration.id' => $id),
			'contain' => array(
				'ClientContract' => array(
					'ClientManagement'
				)
			)
		));

		if (!$billing) {
			$response = array(
				'ok' => false,
				'msg' => 'Billing not found.',
			);
			$this->set(array('response' => $response, '_serialize' => 'response'));
			return;
		}

		$clientName     = $billing['ClientContract']['ClientManagement']['client_name'];
		$invoice_number = $billing['BillingGeneration']['invoice_number'];
		$verify_status  = (int)$billing['BillingGeneration']['verified'];
		$state          = (int)$billing['BillingGeneration']['verified_state'];

		$action   = '';
		$msg      = '';
		$reverted = false;

		// Verified (0,1) -> Unverified (0,0)
		if ($verify_status == 0 && $state == 1) {
			$this->BillingGeneration->query(
				"UPDATE billing_generations SET verified = 0, verified_state = 0 WHERE id = " . (int)$id
			);
			$action   = 'Reverted to Unverified';
			$msg      = 'Bill has been reverted back to Unverified.';
			$reverted = true;
		}

		// Processed/Unconfirmed (1,2) -> Verified/Unprocessed (0,1)
		if ($verify_status == 1 && $state == 2) {
			$this->BillingGeneration->query(
				"UPDATE billing_generations SET verified = 0, verified_state = 1 WHERE id = " . (int)$id
			);
			$action   = 'Reverted to Verified';
			$msg      = 'Bill has been reverted back to the Verified stage.';
			$reverted = true;
		}

		// Confirmed/Unpaid (2,3) -> Processed/Unconfirmed (1,2)
		if ($verify_status == 2 && $state == 3) {
			$this->BillingGeneration->query(
				"UPDATE billing_generations SET verified = 1, verified_state = 2 WHERE id = " . (int)$id
			);
			$action   = 'Reverted to Processed';
			$msg      = 'Bill has been reverted back to the Processed stage.';
			$reverted = true;
		}

		if ($verify_status == 4 && $state == 6) {
			$this->BillingGeneration->query(
				"UPDATE billing_generations SET verified_state = 3, payment_status = 0 WHERE id = " . (int)$id
			);
			$action   = 'Reverted to Unverified';
			$msg      = 'Bill has been reverted back to Unverified status.';
			$reverted = true;
		}

		// Paid (4,3) -> Unpaid (2,3) — also clears the payment that was recorded
		if ($verify_status == 4 && $state == 3) {
			$this->BillingGeneration->query(
				"UPDATE billing_generations
				SET verified = 2, verified_state = 3,
					amount_received = NULL, date_of_payment = NULL, payment_status = 0
				WHERE id = " . (int)$id
			);
			$action   = 'Reverted to Unpaid';
			$msg      = 'Payment has been reversed; bill is back in Unpaid.';
			$reverted = true;
		}

		if (!$reverted) {
			$response = array(
				'ok'  => false,
				'msg' => 'This bill is already at its earliest stage and cannot be reverted further.',
			);
			$this->set(array('response' => $response, '_serialize' => 'response'));
			return;
		}

		$response = array(
			'ok'     => true,
			'msg'    => $msg,
			'action' => $action,
		);

		$this->loadModel('UserLog');
		$this->UserLog->addLogs(
			$clientName . ' - ' . $invoice_number,
			$action,
			null,
			null,
			null,
			'Billing Generation'
		);

		$this->set(array(
			'response'    => $response,
			'_serialize'  => 'response',
		));
	}


}
