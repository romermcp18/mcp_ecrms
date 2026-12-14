<?php

App::uses('BarcodeHelper', 'Controller');

class FinancialHistoriesController extends AppController
{

	public $layout = null;

	public $uses = array(

		'PaymentCollection',

		'ClientManagement',

		'Client',

		'UserLog',

		'ClientUpload',

		'BillingCollectible',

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
		// debug($conditions);
		// die;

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

		// Contract Type filter
		$conditions['contractTypeFilter'] = '';
		if (isset($this->request->query['contractTypeFilter']) && $this->request->query['contractTypeFilter'] !== '') {
			$contractTypeFilter = $this->request->query['contractTypeFilter'];
			$conditions['contractTypeFilter'] = $contractTypeFilter;
			$conditionPrint .= '&contractTypeFilter=' . urlencode($contractTypeFilter);
		}

		// Quarter filter
		$conditions['quarterFilter'] = '';
		if (isset($this->request->query['quarterFilter']) && $this->request->query['quarterFilter'] !== '') {
			$quarterFilter = $this->request->query['quarterFilter'];
			$conditions['quarterFilter'] = $quarterFilter;
			$conditionPrint .= '&quarterFilter=' . urlencode($quarterFilter);
		}

		// Month/Year filter
		$conditions['monthFilter'] = '';
		$conditions['yearFilter'] = '';
		if (isset($this->request->query['monthFilter']) && $this->request->query['monthFilter'] !== '') {
			$monthFilter = intval($this->request->query['monthFilter']);
			$yearFilter = isset($this->request->query['yearFilter']) && $this->request->query['yearFilter'] !== ''
				? intval($this->request->query['yearFilter'])
				: date('Y');
			$conditions['monthFilter'] = $monthFilter;
			$conditions['yearFilter'] = $yearFilter;
			$conditionPrint .= '&monthFilter=' . $monthFilter . '&yearFilter=' . $yearFilter;
		}

		$this->paginate = array(
			'BillingCollectible' => array(
				'limit' => 25,
				'page' => $page,
				'conditions' => $conditions
			)
		);

		$tmpData = $this->paginate('BillingCollectible');

		$client = array();
		if (!empty($tmpData)) {
			foreach ($tmpData as $datas) {
				$client[] = array(
					'id'                    => $datas['BillingGeneration']['id'],
					'reference_number'      => $datas['ClientManagement']['reference_number'],
					'client_name'           => $datas['ClientManagement']['client_name'],
					'contract_type'         => $datas['ClientContract']['contract_type'],
					'gross_contract_amount' => $datas['ClientContract']['gross_contract_amount'],
					'billing_type'          => $datas['ClientContract']['billing_type'],
					'term'                  => $datas['ClientContract']['term'],
					'billing_amount'        => $datas['BillingGeneration']['billing_amount'],
					'amount_received'       => $datas['BillingGeneration']['amount_received'],
					'contract_status'       => $datas['ClientContract']['contract_status'],
					'invoice_number'        => $datas['BillingGeneration']['invoice_number'],
					'recepient'             => $datas['BillingGeneration']['recepient'],
					'date_issued'           => fdate($datas['BillingGeneration']['date_issued'], "m/d/Y"),
					'office'                => $datas['BillingGeneration']['office'],
					'address'               => $datas['BillingGeneration']['address'],
					'contract_period'       => $datas['BillingGeneration']['contract_period'],
					'contract'              => $datas['BillingGeneration']['contract'],
					'verified'              => $datas['BillingGeneration']['verified'],
					'contract_id'           => $datas['BillingGeneration']['contract_id'],
					'processed'             => $datas['BillingGeneration']['processed'],
					'transaction_id'        => $datas['BillingGeneration']['transaction_id'],
					'payment_status'        => $datas['BillingGeneration']['payment_status'] == 1 ? 'COMPLETED' : 'PENDING',
					'outstanding_balance'   => $datas['BillingGeneration']['billing_amount'] - floatval($datas['BillingGeneration']['amount_received']),
					'status'                => 'PENDING',
					'event_type'            => 'INVOICE ISSUED',
				);

				if ($datas['BillingGeneration']['payment_status'] == 1) {
					$outstanding_balance = $datas['BillingGeneration']['billing_amount'] - $datas['BillingGeneration']['amount_received'];
					$client[] = array(
						'id'                    => $datas['BillingGeneration']['id'],
						'reference_number'      => $datas['ClientManagement']['reference_number'],
						'client_name'           => $datas['ClientManagement']['client_name'],
						'contract_type'         => $datas['ClientContract']['contract_type'],
						'gross_contract_amount' => $datas['ClientContract']['gross_contract_amount'],
						'billing_type'          => $datas['ClientContract']['billing_type'],
						'term'                  => $datas['ClientContract']['term'],
						'billing_amount'        => $datas['BillingGeneration']['billing_amount'],
						'amount_received'       => $datas['BillingGeneration']['amount_received'],
						'contract_status'       => $datas['ClientContract']['contract_status'],
						'invoice_number'        => $datas['BillingGeneration']['invoice_number'],
						'recepient'             => $datas['BillingGeneration']['recepient'],
						'date_issued'           => fdate($datas['BillingGeneration']['date_issued'], "m/d/Y"),
						'office'                => $datas['BillingGeneration']['office'],
						'address'               => $datas['BillingGeneration']['address'],
						'contract_period'       => $datas['BillingGeneration']['contract_period'],
						'contract'              => $datas['BillingGeneration']['contract'],
						'verified'              => $datas['BillingGeneration']['verified'],
						'contract_id'           => $datas['BillingGeneration']['contract_id'],
						'processed'             => $datas['BillingGeneration']['processed'],
						'transaction_id'        => $datas['BillingGeneration']['transaction_id'],
						'payment_status'        => 'COMPLETED',
						'outstanding_balance'   => $outstanding_balance,
						'status'                => $outstanding_balance == 0 ? 'COMPLETED' : 'PENDING',
						'event_type'            => 'PAYMENT RECEIVED',
					);
				}
			}
		}

		// Fetch distinct years from date_issued
		$yearsRaw = $this->BillingCollectible->query(
			$this->BillingCollectible->getDistinctYears($conditions)
		);
		$availableYears = array_values(array_filter(array_map(function ($row) {
			return isset($row[0]['year']) ? intval($row[0]['year']) : null;
		}, $yearsRaw)));

		$response = array(
			'ok'             => true,
			'data'           => $client,
			'paginator'      => $this->request->params['paging']['BillingCollectible'],
			'conditionPrint' => $conditionPrint,
			'availableYears' => $availableYears,
		);

		$this->set(array(
			'response'   => @$response,
			'_serialize' => 'response'
		));
	}

	// public function add(){
	//     debug($this->request->data);
	// }

	// public function view($id = null)
	// {
	// 	// Fetch client data based on ID and ensure the client is visible
	// 	$tmpData = $this->ClientManagement->find('first', array(
	// 		'conditions' => array(
	// 			'ClientManagement.id' => $id,
	// 			'ClientManagement.visible' => true
	// 		)
	// 	));

	// 	// Fetch the uploaded files associated with this client
	// 	$clientUploads = $this->ClientUpload->find('all', array(
	// 		'conditions' => array(
	// 			'ClientUpload.client_id' => $id
	// 		),
	// 		'fields' => array('ClientUpload.file_name', 'ClientUpload.client_id'), // Adjust fields as needed
	// 	));

	// 	// Add the uploaded files to the response data
	// 	$tmpData['ClientUploads'] = $clientUploads;

	// 	// Prepare the response
	// 	$response = array(
	// 		'data' => $tmpData,
	// 		'ok' => true
	// 	);

	// 	// Set the response to be serialized and sent back as JSON
	// 	$this->set(array(
	// 		'response' => $response,
	// 		'_serialize' => 'response',
	// 	));
	// }



	// public function edit($id = null)
	// {
	// 	// debug($this->request->data);

	// 	$main = $this->request->data['ClientManagement'];

	// 	$main['contract_date'] = fdate($main['contract_date'], 'Y-m-d');
	// 	$main['contract_expiration'] = fdate($main['contract_expiration'], 'Y-m-d');
	// 	//model name
	// 	if ($this->ClientManagement->save($main)) {

	// 		$response = array(

	// 			'data' => $main,

	// 			'ok' => true,

	// 			'msg' => 'Data has been updated.'

	// 		);

	// 		$this->UserLog->addLogs('ClientManagement', 'Edit', $main['reference_number']);

	// 	} else {

	// 		$response = array(

	// 			'ok' => false,

	// 			'msg' => 'Data could not be save this time.'

	// 		);

	// 	}

	// 	$this->set(array(

	// 		'response' => $response,

	// 		'_serialize' => 'response'

	// 	));

	// }

	// public function delete($id = null)
	// {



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









}
