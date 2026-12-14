<?php

App::uses('BarcodeHelper', 'Controller');

class BusinessTypesController extends AppController
{

	public $layout = null;

	public $uses = array(

		'ClientManagement',

		'Client',

		'UserLog',

		'ClientUpload',

		'BusinessType',

		'ClientContract',

		'ContractUpload',

		'ClientDailyUpdate',

		'ClientDailyUpdateFile',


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

		if (!empty($this->request->query['date'])) {
			$date = date('Y-m-d', strtotime($this->request->query['date']));
			$conditions['date'] = "AND ClientContract.contract_date = '$date'";
			$conditionPrint .= '&date=' . $date;
		}

		if (!empty($this->request->query['startDate']) && !empty($this->request->query['endDate'])) {
			$start = date('Y-m-d', strtotime($this->request->query['startDate']));
			$end = date('Y-m-d', strtotime($this->request->query['endDate']));
			$conditions['date'] = "AND ClientManagement.created >= '$start' AND ClientManagement.created <= '$end'";
			$conditionPrint .= '&startDate=' . $start . '&endDate=' . $end;
		}

		$conditions['tab'] = '';

		if (!empty($this->request->query['tab']) && $this->request->query['tab'] !== 'ALL') {
			$tab = $this->request->query['tab'];
			$conditions['tab'] = " AND ClientManagement.business_type = '$tab'";
			$conditionPrint .= '&tab=' . $tab;
		}

		$conditions['subTab'] = '';

		if (isset($this->request->query['subTab'])) {

			$subTab = $this->request->query['subTab'];

			$conditions['subTab'] = $subTab == 0 ? " AND ClientContract.id IS NULL" : " AND ClientContract.id IS NOT NULL";

			$conditionPrint .= '&subTab=' . $subTab;

		}

		// only clients that have at least one (non-deleted) contract
		$conditions['subTab'] .= " AND EXISTS ("
			. "SELECT 1 FROM client_contracts cc_any "
			. "WHERE cc_any.client_id = ClientManagement.id "
			. "AND cc_any.visible = 1)";		

		$updateDate = !empty($this->request->query['update_date'])

			? fdate($this->request->query['update_date'], 'Y-m-d')

			: date('Y-m-d');

		$conditionPrint .= '&update_date=' . $updateDate;

		$updateStatus = isset($this->request->query['update_status'])
			? strtoupper($this->request->query['update_status'])
			: '';

		if ($updateStatus === 'UPDATED' || $updateStatus === 'NOT_UPDATED') {
			$op = $updateStatus === 'UPDATED' ? 'IN' : 'NOT IN';

			// appended to an existing condition string that the model already injects into its SQL
			$conditions['subTab'] .= " AND ClientManagement.id $op ("
				. "SELECT cdu.client_id FROM client_daily_updates cdu "
				. "WHERE cdu.client_id IS NOT NULL "
				. "AND cdu.update_date = '$updateDate' "
				. "AND cdu.visible = 1)";

			$conditionPrint .= '&update_status=' . $updateStatus;
		}

		$validStatuses = array('DID NOT RECEIVED', 'RECEIVED', 'SIGNED', 'FOR REVIEW', 'UNDER REVIEW');
		$dailyStatus = isset($this->request->query['daily_status'])
			? strtoupper(trim($this->request->query['daily_status']))
			: '';

		if (in_array($dailyStatus, $validStatuses)) {
			$conditions['subTab'] .= " AND ClientManagement.id IN ("
				. "SELECT cdu.client_id FROM client_daily_updates cdu "
				. "WHERE cdu.client_id IS NOT NULL "
				. "AND cdu.update_date = '$updateDate' "
				. "AND cdu.status = '$dailyStatus' "
				. "AND cdu.visible = 1)";

			$conditionPrint .= '&daily_status=' . urlencode($dailyStatus);
		}

		$this->paginate = array(
			'BusinessType' => array(
				'limit' => 25,
				'page' => $page,
				'conditions' => $conditions
			)
		);

		$tmpData = $this->paginate('BusinessType');

		$dailyByClient = array();
			if (!empty($tmpData)) {
				$ids = Hash::extract($tmpData, '{n}.ClientManagement.id');
				$dailyRows = $this->ClientDailyUpdate->find('all', array(
					'conditions' => array(
						'ClientDailyUpdate.client_id' => $ids,
						'ClientDailyUpdate.update_date' => $updateDate,
						'ClientDailyUpdate.visible' => true,
					),
					'recursive' => -1,
				));
				foreach ($dailyRows as $r) {
					$dailyByClient[$r['ClientDailyUpdate']['client_id']] = $r['ClientDailyUpdate'];
				}
			}

		$client = array();

		if (!empty($tmpData)) {
			foreach ($tmpData as $datas) {

				// Get earliest and latest contract dates
				$contracts = $this->ClientContract->find('all', array(
					'fields' => array('MIN(ClientContract.contract_date) AS earliest_date', 'MAX(ClientContract.contract_date) AS latest_date'),
					'conditions' => array(
						'ClientContract.visible' => true,
						'ClientContract.client_id' => $datas['ClientManagement']['id'],
					),
					'recursive' => -1
				));

				if (!empty($contracts[0][0]['earliest_date']) && !empty($contracts[0][0]['latest_date'])) {
					$startYear = (int) date('Y', strtotime($contracts[0][0]['earliest_date']));
					$endYear = (int) date('Y', strtotime($contracts[0][0]['latest_date']));
					$totalContractYears = $endYear - $startYear;
				} else {
					$totalContractYears = 'N/A';
				}

				$daily = isset($dailyByClient[$datas['ClientManagement']['id']])
					? $dailyByClient[$datas['ClientManagement']['id']] : null;

				$client[] = array(
					'id' => $datas['ClientManagement']['id'],
					'reference_number' => $datas['ClientManagement']['reference_number'],
					'client_name' => $datas['ClientManagement']['client_name'],
					'tax_identification' => $datas['ClientManagement']['tax_identification'],
					'address' => $datas['ClientManagement']['address'],
					'focal_person' => $datas['ClientManagement']['focal_person'],
					'url' => $datas['ClientManagement']['url'],
					'contact_number' => $datas['ClientManagement']['contact_number'],
					'business_type' => $datas['ClientManagement']['business_type'],
					'abbreviation' => $datas['ClientManagement']['abbreviation'],
					'total_contract_years' => $totalContractYears,
					'contact' => ($daily && trim($daily['contact']) !== '')
						? $daily['contact']
						: $datas['ClientManagement']['focal_person'],
					'status' => $daily ? $daily['status'] : '',
					'remarks' => $daily ? $daily['remarks'] : '',
					'other_details' => $daily ? $daily['other_details'] : '',
					'is_updated' => !empty($daily),
					'ClientContract' => array(),
				);
			}
		}





		$response = array(

			'ok' => true,

			'data' => $client,

			'paginator' => $this->request->params['paging']['BusinessType'],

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

		if (!empty($tmpData)) {
			$clientData = $this->ClientContract->find('all', array(
				'conditions' => array(
					'ClientContract.client_id' => $tmpData['ClientManagement']['id'],
					'ClientContract.visible' => true
				)
			));
		}

		$contractUploads = $this->ContractUpload->find('all', array(
			'conditions' => array(
				'ContractUpload.contract_id' => Hash::extract($clientData, '{n}.ClientContract.id'),
				'ContractUpload.visible' => true
			),
			'fields' => array('ContractUpload.id', 'ContractUpload.file_name', 'ContractUpload.contract_id'),
		));

		$uploadsByContractId = [];
		foreach ($contractUploads as $upload) {
			$contractId = $upload['ContractUpload']['contract_id'];
			if (!isset($uploadsByContractId[$contractId])) {
				$uploadsByContractId[$contractId] = [];
			}
			$uploadsByContractId[$contractId][] = $upload['ContractUpload'];
		}

		foreach ($clientData as &$contract) {
			$contractId = $contract['ClientContract']['id'];
			if (isset($uploadsByContractId[$contractId])) {
				$contract['ClientContract']['ContractUpload'] = $uploadsByContractId[$contractId];
			} else {
				$contract['ClientContract']['ContractUpload'] = [];
			}
		}

		$dailyUpdates = $this->ClientDailyUpdate->find('all', array(
			'conditions' => array('ClientDailyUpdate.client_id' => $id, 'ClientDailyUpdate.visible' => true),
			'order' => array('ClientDailyUpdate.update_date' => 'DESC'),
			'recursive' => -1,
		));
		// $tmpData['DailyUpdates'] = Hash::extract($dailyUpdates, '{n}.ClientDailyUpdate');
		$tmpData['DailyUpdates'] = $this->_attachDailyFiles(
			Hash::extract($dailyUpdates, '{n}.ClientDailyUpdate')
		);

		$tmpData['ClientContracts'] = $clientData;

		$tmpData['client_name'] = $tmpData['ClientManagement']['client_name'];

		$response = array(
			'data' => $tmpData,
			'ok' => true
		);

		$this->set(array(
			'response' => $response,
			'_serialize' => 'response',
		));
	}

	public function add()
	{
		$main = $this->request->data['Client'];
		$ClientContract = $this->request->data['ClientContract'];
		$id = !empty($main['client_id']) ? $main['client_id'] : null;

		// Client picked from the list: make sure it still exists
		if ($id) {
			$exists = $this->ClientManagement->find('count', array(
				'conditions' => array('ClientManagement.id' => $id, 'ClientManagement.visible' => true),
				'recursive' => -1,
			));
			if (!$exists) {
				return $this->_respond(array('ok' => false, 'msg' => 'Selected client not found.'));
			}
		}		

		$ds = $this->ClientManagement->getDataSource();
		$ds->begin();

		// Manual client: create the client record so list/view tabs keep working
		if (empty($id)) {
			if (empty($main['manual_client_name'])) {
				$ds->rollback();
				return $this->_respond(array('ok' => false, 'msg' => 'Please enter a client name.'));
			}

			$this->ClientManagement->create();
			$saved = $this->ClientManagement->save(array('ClientManagement' => array(
				'client_name' => strtoupper(trim($main['manual_client_name'])),
				'business_type' => !empty($main['business_type']) ? $main['business_type'] : 'PRIVATE',
				'focal_person' => !empty($ClientContract['contact_person']) ? $ClientContract['contact_person'] : null,
				'contact_number' => !empty($main['contact_number']) ? trim($main['contact_number']) : null,
				'address' => !empty($main['address']) ? strtoupper(trim($main['address'])) : null,
				'visible' => 1,
			)));

			if (!$saved) {
				$ds->rollback();
				return $this->_respond(array(
					'ok' => false,
					'msg' => 'Client could not be saved. ' . $this->_validationMessage($this->ClientManagement),
				));
			}
			$id = $this->ClientManagement->id;
		}

		// dates are optional: only convert them when they were sent
		$ClientContract['contract_date'] = !empty($ClientContract['contract_date'])
			? fdate($ClientContract['contract_date'], 'Y-m-d') : null;
		$ClientContract['contract_expiration'] = !empty($ClientContract['contract_expiration'])
			? fdate($ClientContract['contract_expiration'], 'Y-m-d') : null;

		$ClientContract['client_id'] = $id;

		// status only makes sense when there is an expiration date
		if ($ClientContract['contract_expiration']) {
			$ClientContract['contract_status'] = (new DateTime() > new DateTime($ClientContract['contract_expiration'])) ? 0 : 1;   // upcoming counts as active
		} else {
			$ClientContract['contract_status'] = null;
		}

		$this->ClientContract->create();
		if (!$this->ClientContract->save($ClientContract)) {
			$ds->rollback();
			return $this->_respond(array(
				'ok' => false,
				'msg' => 'Contract could not be saved. ' . $this->_validationMessage($this->ClientContract),
			));
		}

		// $ClientContract['contract_date'] = fdate($ClientContract['contract_date'], 'Y-m-d');
		// $ClientContract['contract_expiration'] = fdate($ClientContract['contract_expiration'], 'Y-m-d');

		// if (empty($ClientContract['contract_date']) || empty($ClientContract['contract_expiration'])) {
		// 	$ds->rollback();
		// 	return $this->_respond(array('ok' => false, 'msg' => 'Contract date and expiration are required.'));
		// }

		// $endDate = new DateTime($ClientContract['contract_expiration']);
		// $today = new DateTime();

		// $ClientContract['client_id'] = $id;
		// $ClientContract['contract_status'] = ($today > $endDate) ? 0 : 1;   // upcoming counts as active

		// $this->ClientContract->create();
		// if (!$this->ClientContract->save($ClientContract)) {
		// 	$ds->rollback();
		// 	return $this->_respond(array(
		// 		'ok' => false,
		// 		'msg' => 'Contract could not be saved. ' . $this->_validationMessage($this->ClientContract),
		// 	));
		// }

		$ds->commit();
		$this->UserLog->addLogs('Contract Management', 'Add');

		$this->_respond(array(
			'ok' => true,
			'msg' => 'Data has been saved.',
			'id' => $id,
			'contract_id' => $this->ClientContract->id,   // only available after save
		));
	}

	private function _respond($response)
	{
		$this->set(array('response' => $response, '_serialize' => 'response'));
	}

	// attaches visible files to a list of flat daily update rows
	private function _attachDailyFiles($updates)
	{
		if (empty($updates)) return $updates;

		$ids = Hash::extract($updates, '{n}.id');
		$files = $this->ClientDailyUpdateFile->find('all', array(
			'conditions' => array(
				'ClientDailyUpdateFile.daily_update_id' => $ids,
				'ClientDailyUpdateFile.visible' => true,
			),
			'fields' => array('id', 'daily_update_id', 'file_name'),
			'recursive' => -1,
		));

		$byUpdate = array();
		foreach ($files as $f) {
			$byUpdate[$f['ClientDailyUpdateFile']['daily_update_id']][] = $f['ClientDailyUpdateFile'];
		}
		foreach ($updates as &$u) {
			$u['files'] = isset($byUpdate[$u['id']]) ? $byUpdate[$u['id']] : array();
		}
		unset($u);

		return $updates;
	}

	private function _validationMessage($model)
	{
		$errors = array();
		foreach ($model->validationErrors as $field => $messages) {
			$errors[] = $field . ': ' . implode(', ', (array) $messages);
		}
		return implode('; ', $errors);
	}

	// public function add()
	// {
	// 	$main = $this->request->data['Client'];
	// 	$ClientContract = $this->request->data['ClientContract'];
	// 	$id = !empty($main['client_id']) ? $main['client_id'] : null;

	// 	// Manual client: create the client record so list/view tabs keep working
	// 	if (empty($id) && !empty($main['manual_client_name'])) {
	// 		$this->ClientManagement->create();
	// 		$saved = $this->ClientManagement->save(array('ClientManagement' => array(
	// 			'client_name' => strtoupper(trim($main['manual_client_name'])),
	// 			'business_type' => !empty($main['business_type']) ? $main['business_type'] : 'PRIVATE',
	// 			'focal_person' => !empty($ClientContract['contact_person']) ? $ClientContract['contact_person'] : null,
	// 			'visible' => 1,
	// 		)));
	// 		if ($saved) {
	// 			$id = $this->ClientManagement->id;
	// 		}
	// 	}

	// 	if (empty($id)) {
	// 		$this->set(array(
	// 			'response' => array('ok' => false, 'msg' => 'Please select or enter a client.'),
	// 			'_serialize' => 'response',
	// 		));
	// 		return;
	// 	}

	// 	$ClientContract['contract_date'] = fdate($ClientContract['contract_date'], 'Y-m-d');
	// 	$ClientContract['contract_expiration'] = fdate($ClientContract['contract_expiration'], 'Y-m-d');

	// 	if (!empty($ClientContract['contract_date']) && !empty($ClientContract['contract_expiration'])) {
	// 		$startDate = new DateTime($ClientContract['contract_date']);
	// 		$endDate = new DateTime($ClientContract['contract_expiration']);
	// 		$today = new DateTime();

	// 		$ClientContract['client_id'] = $id;


	// 		if ($today >= $startDate && $today <= $endDate) {
	// 			$ClientContract['contract_status'] = 1;
	// 		} elseif ($today > $endDate) {
	// 			$ClientContract['contract_status'] = 0;
	// 		}

	// 		$response = array(
	// 			'ok' => true,
	// 			'msg' => 'Data has been saved.',
	// 			'id' => $id,
	// 			'contract_id' => $this->ClientContract->id,
	// 		);

	// 		if (!$this->ClientContract->save($ClientContract)) {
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

	// 		$response = array(
	// 			'ok' => true,
	// 			'msg' => 'Data has been saved.',
	// 			'id' => $id,
	// 		);

	// 		$this->UserLog->addLogs('Contract Management', 'Add');
	// 	} else {
	// 		$response = array(
	// 			'ok' => false,
	// 			'msg' => 'Data could not be saved this time.'
	// 		);
	// 	}

	// 	$this->set(array(
	// 		'response' => $response,
	// 		'_serialize' => 'response',
	// 	));
	// }


	public function edit($id = null)
	{

		// Edit page: client + its latest contract
		if (isset($this->request->data['Client'])) {
			$c = $this->request->data['Client'];
			$k = isset($this->request->data['ClientContract']) ? $this->request->data['ClientContract'] : array();

			// list mode sends only client_id: the contract moves to that client
			$targetId = !empty($c['client_id']) ? $c['client_id'] : null;

			if (!$targetId && empty($c['client_name'])) {
				return $this->_respond(array('ok' => false, 'msg' => 'Please enter a client name.'));
			}

			$ds = $this->ClientManagement->getDataSource();
			$ds->begin();

			if ($targetId) {
				$target = $this->ClientManagement->find('first', array(
					'conditions' => array('ClientManagement.id' => $targetId, 'ClientManagement.visible' => true),
					'fields' => array('ClientManagement.client_name'),
					'recursive' => -1,
				));
				if (empty($target)) {
					$ds->rollback();
					return $this->_respond(array('ok' => false, 'msg' => 'Selected client not found.'));
				}
				$clientName = $target['ClientManagement']['client_name'];
				$contractClientId = $targetId;
			} else {
				$clientName = strtoupper(trim($c['client_name']));

				$this->ClientManagement->id = $id;
				$savedClient = $this->ClientManagement->save(array('ClientManagement' => array(
					'id' => $id,
					'client_name' => $clientName,
					'business_type' => !empty($c['business_type']) ? $c['business_type'] : 'PRIVATE',
					'contact_number' => isset($c['contact_number']) ? trim($c['contact_number']) : null,
					'address' => isset($c['address']) ? strtoupper(trim($c['address'])) : null,
					'focal_person' => !empty($k['contact_person']) ? trim($k['contact_person']) : null,
				)));

				if (!$savedClient) {
					$ds->rollback();
					return $this->_respond(array('ok' => false, 'msg' => 'Client could not be saved. ' . $this->_validationMessage($this->ClientManagement)));
				}
				$contractClientId = $id;
			}

			$contractId = null;
			$date = !empty($k['contract_date']) ? fdate($k['contract_date'], 'Y-m-d') : null;
			$exp = !empty($k['contract_expiration']) ? fdate($k['contract_expiration'], 'Y-m-d') : null;

			$fields = array('service_type', 'contract_type', 'billing_type', 'gross_contract_amount', 'contact_person', 'manual_status', 'remarks', 'other_details');
			$hasContractData = ($date || $exp);
			foreach ($fields as $f) {
				if (!empty($k[$f])) $hasContractData = true;
			}

			if (!empty($k['id']) || $hasContractData) {
				$row = array();
				foreach ($fields as $f) {
					$row[$f] = isset($k[$f]) ? $k[$f] : null;
				}
				$row['client_id'] = $contractClientId;
				$row['contract_date'] = $date;
				$row['contract_expiration'] = $exp;
				$row['contract_status'] = $exp ? ((new DateTime() > new DateTime($exp)) ? 0 : 1) : null;

				if (!empty($k['id'])) {
					// the contract must belong to the client whose page we are on
					$owned = $this->ClientContract->find('count', array(
						'conditions' => array('ClientContract.id' => $k['id'], 'ClientContract.client_id' => $id, 'ClientContract.visible' => true),
						'recursive' => -1,
					));
					if (!$owned) {
						$ds->rollback();
						return $this->_respond(array('ok' => false, 'msg' => 'Contract not found.'));
					}
					$row['id'] = $k['id'];
				} else {
					$this->ClientContract->create();
				}

				if (!$this->ClientContract->save($row)) {
					$ds->rollback();
					return $this->_respond(array('ok' => false, 'msg' => 'Contract could not be saved. ' . $this->_validationMessage($this->ClientContract)));
				}
				$contractId = $this->ClientContract->id;
			}

			$ds->commit();
			$this->UserLog->addLogs($clientName, 'Edit', null, null, null, 'Contract Management');

			return $this->_respond(array('ok' => true, 'msg' => 'Data has been updated.', 'id' => $id, 'contract_id' => $contractId));
		}

		// // Client-level edit (from the edit page)
		// if (isset($this->request->data['ClientManagement'])) {
		// 	$client = $this->request->data['ClientManagement'];
		// 	$client['id'] = $id;

		// 	if ($this->ClientManagement->save($client)) {
		// 		$this->UserLog->addLogs($client['client_name'], 'Edit', null, null, null, 'Contract Management');
		// 		$response = array('ok' => true, 'msg' => 'Data has been updated.');
		// 	} else {
		// 		$response = array('ok' => false, 'msg' => 'Data could not be save this time.');
		// 	}

		// 	$this->set(array('response' => $response, '_serialize' => 'response'));
		// 	return;
		// }

		$main = $this->request->data['ClientContract'];

		$clientRecord = $this->ClientManagement->find('first', array(
			'conditions' => array('ClientManagement.id' => $main['client_id']),
			'fields' => array('client_name'),
			'recursive' => -1
		));

		$client = $clientRecord['ClientManagement']['client_name'];

		$main['contract_date'] = fdate($main['contract_date'], 'Y-m-d');
		$main['contract_expiration'] = fdate($main['contract_expiration'], 'Y-m-d');


		if (!empty($main['contract_date']) && !empty($main['contract_expiration'])) {
			$startDate = new DateTime($main['contract_date']);
			$endDate = new DateTime($main['contract_expiration']);
			$today = new DateTime();


			if ($today >= $startDate && $today <= $endDate) {
				$main['contract_status'] = 1;
			} elseif ($today > $endDate) {
				$main['contract_status'] = 0;
			}
		}

		if ($this->ClientContract->save($main)) {

			$response = array(

				'data' => $main,

				'ok' => true,

				'msg' => 'Data has been updated.'

			);

			$this->UserLog->addLogs($client, 'Edit', null, null, null, 'Contract Management');

		} else {

			$response = array(

				'ok' => false,

				'msg' => 'Data could not be save this time.'

			);

		}

		$this->set(array(

			'response' => $response,

			'_serialize' => 'response'

		));

	}

	public function delete($id = null)
	{
		// find the client name for the log (the contract id is what we receive)
		$contract = $this->ClientContract->find('first', array(
			'conditions' => array('ClientContract.id' => $id),
			'fields' => array('ClientContract.client_id'),
			'recursive' => -1,
		));

		$client = '';
		if (!empty($contract)) {
			$clientRecord = $this->ClientManagement->find('first', array(
				'conditions' => array('ClientManagement.id' => $contract['ClientContract']['client_id']),
				'fields' => array('client_name'),
				'recursive' => -1,
			));
			$client = !empty($clientRecord) ? $clientRecord['ClientManagement']['client_name'] : '';
		}

		if ($this->ClientContract->hide($id)) {
			$response = array(
				'ok' => true,
				'msg' => 'Deleted.',
				'data' => $this->request->data,
			);

			$this->UserLog->addLogs($client, 'Delete', null, null, null, 'Contract Management');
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

	// public function delete($id = null)
	// {

	// 	$contract = $this->ClientContract->find('first', array(
	// 		'conditions' => array('ClientContract.id' => $id),
	// 		'fields' => array('ClientContract.client_id'),
	// 		'recursive' => -1,
	// 	));

	// 	$client = '';
	// 	if (!empty($contract)) {
	// 		$clientRecord = $this->ClientManagement->find('first', array(
	// 			'conditions' => array('ClientManagement.id' => $contract['ClientContract']['client_id']),
	// 			'fields' => array('client_name'),
	// 			'recursive' => -1,
	// 		));
	// 		$client = !empty($clientRecord) ? $clientRecord['ClientManagement']['client_name'] : '';
	// 	}

	// 	$clientRecord = $this->ClientManagement->find('first', array(
	// 		'conditions' => array('ClientManagement.id' => $main['client_id']),
	// 		'fields' => array('client_name'),
	// 		'recursive' => -1
	// 	));

	// 	// $client = $clientRecord['ClientManagement']['client_name'];


	// 	if ($this->ClientContract->hide($id)) {

	// 		$response = array(

	// 			'ok' => true,

	// 			'msg' => 'Deleted.',

	// 			'data' => $this->request->data,

	// 		);

	// 		$this->loadModel('UserLog');

	// 		$this->UserLog->addLogs($client, 'Delete', null, null, null, 'Client Management');
	// 		// $this->UserLog->addLogs('ClientManagement', 'Delete');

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

	public function api_upload_file($id = null)
	{
		if (isset($_SERVER["CONTENT_TYPE"]) && strpos($_SERVER["CONTENT_TYPE"], "application/json") !== false)
			$_POST = array_merge($_POST, (array) json_decode(trim(file_get_contents('php://input')), true));

		$this->request->data = json_decode($_POST['data'], true);


		if (!isset($this->request->data['ContractFileUpload']['contract_id'])) {
			$response = [
				'ok' => false,
				'msg' => 'Contract ID is missing.'
			];
			$this->set([
				'response' => $response,
				'_serialize' => 'response',
			]);
			return;
		}

		if (isset($_FILES['file']) && $_FILES['file']['error'] == 0) {
			$file = $_FILES['file'];
			$contractId = $this->request->data['ContractFileUpload']['contract_id'];
			$contractDirectory = 'uploads/contract_files/' . $contractId;

			if (!file_exists($contractDirectory)) {
				mkdir($contractDirectory, 0777, true);
			}

			$allowed = array('pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png');
			$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

			if (!in_array($ext, $allowed)) {
				$response = array('ok' => false, 'msg' => 'File type not allowed: ' . $file['name']);
			} else {
				$base = preg_replace('/[^A-Za-z0-9_\-\. ]/', '_', pathinfo($file['name'], PATHINFO_FILENAME));
				$fileName = $base . '.' . $ext;

				// keep both files when the name already exists
				if (file_exists($contractDirectory . '/' . $fileName)) {
					$fileName = $base . '_' . date('YmdHis') . '_' . mt_rand(100, 999) . '.' . $ext;
				}

				move_uploaded_file($file['tmp_name'], $contractDirectory . '/' . $fileName);

				$this->ContractUpload->create();
				if ($this->ContractUpload->save(array(
					'contract_id' => $contractId,
					'file_name' => $fileName,
					'visible' => 1,
					'created' => date('Y-m-d H:i:s'),
					'modified' => date('Y-m-d H:i:s'),
				))) {
					$response = array('ok' => true, 'msg' => 'File has been uploaded and saved.', 'file_name' => $fileName);
				} else {
					$response = array('ok' => false, 'msg' => 'File data could not be saved in the database.');
				}
			}
		} else {
			$codes = array(
				1 => 'File is larger than upload_max_filesize in php.ini.',
				2 => 'File is larger than the form size limit.',
				3 => 'File was only partially uploaded.',
				4 => 'No file was sent.',
				6 => 'Missing temp folder on the server.',
				7 => 'Failed to write the file to disk.',
			);
			$code = isset($_FILES['file']) ? $_FILES['file']['error'] : 4;
			$msg = isset($codes[$code]) ? $codes[$code] : 'Upload failed.';
			if (!isset($_FILES['file'])) {
				$msg .= ' No "file" field received. Fields: [' . implode(', ', array_keys($_FILES)) . ']'
					. ' Content-Type: ' . (isset($_SERVER['CONTENT_TYPE']) ? $_SERVER['CONTENT_TYPE'] : 'none');
			}
			$response = array('ok' => false, 'msg' => $msg);
		}

		$this->set(array('response' => $response, '_serialize' => 'response'));
	}

	public function delete_file()
	{
		$id = isset($this->request->data['id']) ? $this->request->data['id'] : null;

		$upload = $this->ContractUpload->find('first', array(
			'conditions' => array('ContractUpload.id' => $id, 'ContractUpload.visible' => true),
			'recursive' => -1,
		));

		if (empty($upload)) {
			$response = array('ok' => false, 'msg' => 'File not found.');
		} else {
			$u = $upload['ContractUpload'];
			$path = 'uploads/contract_files/' . $u['contract_id'] . '/' . basename($u['file_name']);

			$this->ContractUpload->id = $u['id'];
			if ($this->ContractUpload->saveField('visible', 0)) {
				if (file_exists($path)) {
					unlink($path);
				}
				$this->UserLog->addLogs($u['file_name'], 'Delete File', null, null, null, 'Contract Management');
				$response = array('ok' => true, 'msg' => 'File deleted.');
			} else {
				$response = array('ok' => false, 'msg' => 'File could not be deleted.');
			}
		}

		$this->set(array('response' => $response, '_serialize' => 'response'));
	}

	public function daily_update_history()
	{
		$clientId = isset($this->request->query['client_id']) ? $this->request->query['client_id'] : null;

		$rows = $this->ClientDailyUpdate->find('all', array(
			'conditions' => array('ClientDailyUpdate.client_id' => $clientId, 'ClientDailyUpdate.visible' => true),
			'order' => array('ClientDailyUpdate.update_date' => 'DESC'),
			'recursive' => -1,
		));

		$updates = Hash::extract($rows, '{n}.ClientDailyUpdate');
		$updates = $this->_attachDailyFiles($updates);

		$data = array();
		foreach ($updates as $u) {
			$data[] = array(
				'id' => $u['id'],
				'update_date_fmt' => date('m/d/Y', strtotime($u['update_date'])),
				'contact' => $u['contact'],
				'status' => $u['status'],
				'remarks' => $u['remarks'],
				'other_details' => $u['other_details'],
				'files' => $u['files'],
			);
		}

		$this->set(array('response' => array('ok' => true, 'data' => $data), '_serialize' => 'response'));
	}

	public function save_daily_update()
	{
		$data = $this->request->data;
		$clientId = isset($data['client_id']) ? $data['client_id'] : null;
		$date = !empty($data['update_date']) ? fdate($data['update_date'], 'Y-m-d') : null;

		$client = $clientId ? $this->ClientManagement->find('first', array(
			'conditions' => array('ClientManagement.id' => $clientId),
			'fields' => array('client_name'),
			'recursive' => -1,
		)) : null;

		if (empty($client) || empty($date)) {
			$response = array('ok' => false, 'msg' => 'Client and date are required.');
		} elseif ($date > date('Y-m-d')) {
			$response = array('ok' => false, 'msg' => 'You cannot add an update for a future date.');
		} else {
			$existing = $this->ClientDailyUpdate->find('first', array(
				'conditions' => array(
					'ClientDailyUpdate.client_id' => $clientId,
					'ClientDailyUpdate.update_date' => $date,
					'ClientDailyUpdate.visible' => true,
				),
				'recursive' => -1,
			));

			$row = array(
				'client_id' => $clientId,
				'update_date' => $date,
				'contact' => isset($data['contact']) ? trim($data['contact']) : null,
				'status' => isset($data['status']) ? $data['status'] : null,
				'remarks' => isset($data['remarks']) ? trim($data['remarks']) : null,
				'other_details' => isset($data['other_details']) ? trim($data['other_details']) : null,
				'visible' => 1,
			);

			if ($existing) {
				$row['id'] = $existing['ClientDailyUpdate']['id'];   // same day: update that day only
			} else {
				$this->ClientDailyUpdate->create();
			}

			if ($this->ClientDailyUpdate->save($row)) {
				$updateId = !empty($row['id']) ? $row['id'] : $this->ClientDailyUpdate->id;
				$this->UserLog->addLogs($client['ClientManagement']['client_name'], 'Daily Update', null, null, null, 'Contract Management');
				$response = array('ok' => true, 'msg' => 'Daily update has been saved.', 'id' => $updateId);
			} else {
				$response = array('ok' => false, 'msg' => 'Data could not be saved this time.');
			}
		}

		$this->set(array('response' => $response, '_serialize' => 'response'));
	}

	// public function delete_client()
	// {
	// 	$id = isset($this->request->data['id']) ? $this->request->data['id'] : null;

	// 	$client = $this->ClientManagement->find('first', array(
	// 		'conditions' => array('ClientManagement.id' => $id, 'ClientManagement.visible' => true),
	// 		'fields' => array('ClientManagement.id', 'ClientManagement.client_name'),
	// 		'recursive' => -1,
	// 	));

	// 	if (empty($client)) {
	// 		return $this->_respond(array('ok' => false, 'msg' => 'Client not found.'));
	// 	}

	// 	$ds = $this->ClientManagement->getDataSource();
	// 	$ds->begin();

	// 	$this->ClientManagement->id = $id;
	// 	$hidden = $this->ClientManagement->saveField('visible', 0);

	// 	if ($hidden) {
	// 		// hide the client's contracts too
	// 		$this->ClientContract->updateAll(
	// 			array('ClientContract.visible' => 0),
	// 			array('ClientContract.client_id' => $id)
	// 		);
	// 		$ds->commit();
	// 		$this->UserLog->addLogs($client['ClientManagement']['client_name'], 'Delete', null, null, null, 'Contract Management');
	// 		return $this->_respond(array('ok' => true, 'msg' => 'Deleted.'));
	// 	}

	// 	$ds->rollback();
	// 	return $this->_respond(array('ok' => false, 'msg' => 'Not deleted.'));
	// }

	public function delete_client_contracts()
	{
		$id = isset($this->request->data['id']) ? $this->request->data['id'] : null;

		$client = $this->ClientManagement->find('first', array(
			'conditions' => array('ClientManagement.id' => $id, 'ClientManagement.visible' => true),
			'fields' => array('ClientManagement.id', 'ClientManagement.client_name'),
			'recursive' => -1,
		));

		if (empty($client)) {
			return $this->_respond(array('ok' => false, 'msg' => 'Client not found.'));
		}

		$conds = array('ClientContract.client_id' => $id, 'ClientContract.visible' => true);

		$count = $this->ClientContract->find('count', array('conditions' => $conds, 'recursive' => -1));
		if (!$count) {
			return $this->_respond(array('ok' => false, 'msg' => 'No contract to delete.'));
		}

		// hide the contracts only; the client record stays untouched
		if ($this->ClientContract->updateAll(array('ClientContract.visible' => 0), $conds)) {
			$this->UserLog->addLogs($client['ClientManagement']['client_name'], 'Delete', null, null, null, 'Contract Management');
			return $this->_respond(array('ok' => true, 'msg' => 'Contract deleted.'));
		}

		return $this->_respond(array('ok' => false, 'msg' => 'Not deleted.'));
	}

	public function api_upload_daily_file($id = null)
	{
		if (isset($_SERVER["CONTENT_TYPE"]) && strpos($_SERVER["CONTENT_TYPE"], "application/json") !== false)
			$_POST = array_merge($_POST, (array) json_decode(trim(file_get_contents('php://input')), true));

		$this->request->data = json_decode($_POST['data'], true);
		$updateId = isset($this->request->data['DailyFileUpload']['daily_update_id'])
			? (int) $this->request->data['DailyFileUpload']['daily_update_id'] : 0;

		$exists = $updateId ? $this->ClientDailyUpdate->find('count', array(
			'conditions' => array('ClientDailyUpdate.id' => $updateId, 'ClientDailyUpdate.visible' => true),
			'recursive' => -1,
		)) : 0;

		if (!$exists) {
			return $this->_respond(array('ok' => false, 'msg' => 'Daily update not found.'));
		}

		if (isset($_FILES['file']) && $_FILES['file']['error'] == 0) {
			$file = $_FILES['file'];
			$dir = 'uploads/daily_update_files/' . $updateId;

			if (!file_exists($dir)) {
				mkdir($dir, 0777, true);
			}

			$allowed = array('pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png');
			$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

			if (!in_array($ext, $allowed)) {
				$response = array('ok' => false, 'msg' => 'File type not allowed: ' . $file['name']);
			} else {
				$base = preg_replace('/[^A-Za-z0-9_\-\. ]/', '_', pathinfo($file['name'], PATHINFO_FILENAME));
				$fileName = $base . '.' . $ext;

				if (file_exists($dir . '/' . $fileName)) {
					$fileName = $base . '_' . date('YmdHis') . '_' . mt_rand(100, 999) . '.' . $ext;
				}

				move_uploaded_file($file['tmp_name'], $dir . '/' . $fileName);

				$this->ClientDailyUpdateFile->create();
				if ($this->ClientDailyUpdateFile->save(array(
					'daily_update_id' => $updateId,
					'file_name' => $fileName,
					'visible' => 1,
					'created' => date('Y-m-d H:i:s'),
					'modified' => date('Y-m-d H:i:s'),
				))) {
					$response = array('ok' => true, 'msg' => 'File has been uploaded and saved.', 'file_name' => $fileName);
				} else {
					$response = array('ok' => false, 'msg' => 'File data could not be saved in the database.');
				}
			}
		} else {
			$code = isset($_FILES['file']) ? $_FILES['file']['error'] : 4;
			$response = array('ok' => false, 'msg' => 'Upload failed (error code ' . $code . ').');
		}

		$this->_respond($response);
	}

	public function delete_daily_file()
	{
		$id = isset($this->request->data['id']) ? $this->request->data['id'] : null;

		$upload = $this->ClientDailyUpdateFile->find('first', array(
			'conditions' => array('ClientDailyUpdateFile.id' => $id, 'ClientDailyUpdateFile.visible' => true),
			'recursive' => -1,
		));

		if (empty($upload)) {
			return $this->_respond(array('ok' => false, 'msg' => 'File not found.'));
		}

		$u = $upload['ClientDailyUpdateFile'];
		$path = 'uploads/daily_update_files/' . $u['daily_update_id'] . '/' . basename($u['file_name']);

		$this->ClientDailyUpdateFile->id = $u['id'];
		if ($this->ClientDailyUpdateFile->saveField('visible', 0)) {
			if (file_exists($path)) {
				unlink($path);
			}
			$this->UserLog->addLogs($u['file_name'], 'Delete File', null, null, null, 'Contract Management');
			$this->_respond(array('ok' => true, 'msg' => 'File deleted.'));
		} else {
			$this->_respond(array('ok' => false, 'msg' => 'File could not be deleted.'));
		}
	}

}
