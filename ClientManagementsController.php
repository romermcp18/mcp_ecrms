<?php

App::uses('BarcodeHelper', 'Controller');

class ClientManagementsController extends AppController
{

	public $layout = null;

	public $uses = array(

		'ClientManagement',

		'Client',

		'UserLog',

		'ClientUpload',

		'ClientManagementEmail',

		'ClientContract'

	);

	public function beforeFilter()
	{

		parent::beforeFilter();

		$this->RequestHandler->ext = 'json';
	}

	public function index()
	{

		// $page = isset($this->request->query['page']) ? $this->request->query['page'] : 1;

		    $page = isset($this->request->query['page']) ? $this->request->query['page'] : 1;

    // ── Dropdown mode: return everything, no pagination, no legacy condition-fragment logic ──
    if (!empty($this->request->query['all'])) {
        $dropdownConditions = array('ClientManagement.visible' => true);

        if (!empty($this->request->query['statusTab'])) {
            if ($this->request->query['statusTab'] === 'active') {
                $dropdownConditions['ClientManagement.active_status'] = 1;
            } elseif ($this->request->query['statusTab'] === 'inactive') {
                $dropdownConditions['ClientManagement.active_status'] = 0;
            }
        }

        $tmpData = $this->ClientManagement->find('all', array(
            'conditions' => $dropdownConditions,
            'order' => array('ClientManagement.client_name' => 'ASC'),
        ));

        $client = array();
        foreach ($tmpData as $datas) {
            $client[] = array(
                'id' => $datas['ClientManagement']['id'],
                'reference_number' => $datas['ClientManagement']['reference_number'],
                'client_name' => $datas['ClientManagement']['client_name'],
                // add any other fields your dropdown actually needs
            );
        }

        $response = array(
            'ok' => true,
            'data' => $client,
        );

        $this->set(array(
            'response' => $response,
            '_serialize' => 'response',
        ));
        return;
    }
		
		$conditions = array();

		$conditionPrint = '';

		foreach (array('startDate', 'endDate') as $dateField) {
			if (!empty($this->request->query[$dateField])) {
				$value = $this->request->query[$dateField];
				$parsed = is_string($value) ? DateTime::createFromFormat('!Y-m-d', $value) : false;
				if (!$parsed || $parsed->format('Y-m-d') !== $value) {
					$this->response->statusCode(400);
					$this->set(array('response' => array('ok' => false, 'msg' => 'Invalid client creation date filter.'), '_serialize' => 'response'));
					return;
				}
			}
		}
		if (!empty($this->request->query['startDate']) && !empty($this->request->query['endDate'])
			&& $this->request->query['startDate'] > $this->request->query['endDate']) {
			$this->response->statusCode(400);
			$this->set(array('response' => array('ok' => false, 'msg' => 'The start date must not be after the end date.'), '_serialize' => 'response'));
			return;
		}
		if (!empty($this->request->query['user_id'])
			&& (!is_scalar($this->request->query['user_id']) || !ctype_digit((string)$this->request->query['user_id']) || (int)$this->request->query['user_id'] < 1)) {
			$this->response->statusCode(400);
			$this->set(array('response' => array('ok' => false, 'msg' => 'Invalid user filter.'), '_serialize' => 'response'));
			return;
		}

		$conditions['search'] = '';

		if (isset($this->request->query['search'])) {

			$search = $this->request->query['search'];

			$conditions['search'] = $search;

			$conditionPrint .= '&search=' . urlencode($search);
		}

		$conditions['date'] = '';

		if (isset($this->request->query['date'])) {

			$date = date('Y-m-d', strtotime($this->request->query['date']));

			$conditions['date'] = "AND ClientContract.contract_date = '$date'";

			$conditionPrint .= '&date=' . $date;
		}

		if (!empty($this->request->query['startDate'])) {
			$start = $this->request->query['startDate'];
			$conditions['date'] = "AND ClientManagement.created >= '$start 00:00:00'";
			$conditionPrint .= '&startDate=' . urlencode($start);
		}
		if (!empty($this->request->query['endDate'])) {
			$end = $this->request->query['endDate'];
			$conditions['date'] .= " AND ClientManagement.created <= '$end 23:59:59'";
			$conditionPrint .= '&endDate=' . urlencode($end);
		}
		if (!empty($this->request->query['user_id'])) {
			$conditions['user_id'] = (string)(int)$this->request->query['user_id'];
			$conditionPrint .= '&user_id=' . (int)$this->request->query['user_id'];
		}

		// $conditions['tab'] = '';

		// if (isset($this->request->query['tab'])) {

		// 	$tab = $this->request->query['tab'];

		// 	$conditions['tab'] = " AND ClientManagement.business_type = '$tab'";

		// 	$conditionPrint .= '&tab=' . $tab;


		// }




		// ─── Business Type Filter ─────────────────────────────────────
		$conditions['tab'] = '';
		if (!empty($this->request->query['tab'])) {
			$tab = $this->request->query['tab'];
			$conditions['tab'] = " AND ClientManagement.business_type = '$tab'";
			$conditionPrint .= '&tab=' . $tab;
		}

		// ─── Contract Type Filter ─────────────────────────────────────
		$conditions['subTab'] = '';
		if (!empty($this->request->query['subTab'])) {
			$subTab = strtoupper($this->request->query['subTab']);
			$conditions['subTab'] = " AND ClientManagement.contract_type = '$subTab'";
			$conditionPrint .= '&subTab=' . $subTab;
		}

		// ─── Status Filter ────────────────────────────────────────────
		$conditions['statusTab'] = '';
		if (!empty($this->request->query['statusTab'])) {
			$statusTab = $this->request->query['statusTab'];
			if ($statusTab == 'active') {
				$conditions['statusTab'] = " AND ClientManagement.active_status = 1";
			} else if ($statusTab == 'inactive') {
				$conditions['statusTab'] = " AND ClientManagement.active_status = 0";
			}
			$conditionPrint .= '&statusTab=' . $statusTab;
		}

		// ─── Billing Type Filter ──────────────────────────────────────
		$conditions['billingTab'] = '';
		if (!empty($this->request->query['billingTab'])) {
			$billingTab = strtoupper($this->request->query['billingTab']);
			$conditions['billingTab'] = " AND ClientManagement.billing_type = '$billingTab'";
			$conditionPrint .= '&billingTab=' . $billingTab;
		}

		// $this->paginate = array(
		// 	'ClientManagement' => array(
		// 		'limit' => 25,
		// 		'page'  => $page,
		// 		'conditions' => $conditions
		// 	)
		// );

		// $tmpData = $this->paginate('ClientManagement');

		if (!empty($this->request->query['all'])) {
			// No pagination — return everything, for dropdowns
			$tmpData = $this->ClientManagement->find('all', array(
				'conditions' => $conditions,
			));
		} else {
			$this->paginate = array(
				'ClientManagement' => array(
					'limit' => 25,
					'page' => $page,
					'conditions' => $conditions,
				)
			);
			$tmpData = $this->paginate('ClientManagement');
		}


		$client = array();

		if (!empty($tmpData)) {

			foreach ($tmpData as $datas) {

				// debug($datas);

				$client[] = array(
					'id'                        => $datas['ClientManagement']['id'],
					'reference_number'          => $datas['ClientManagement']['reference_number'],
					'client_name'               => $datas['ClientManagement']['client_name'],
					'status'                    => ($datas['ClientManagement']['active_status'] == 1) ? 'Active' : 'Inactive',
					'tax_identification'        => $datas['ClientManagement']['tax_identification'],
					'address'                   => $datas['ClientManagement']['address'],
					'focal_person'              => $datas['ClientManagement']['focal_person'],
					'url'                       => $datas['ClientManagement']['url'],
					'contact_number'            => $datas['ClientManagement']['contact_number'],
					'business_type'             => $datas['ClientManagement']['business_type'],
					'abbreviation'              => $datas['ClientManagement']['abbreviation'],
					'billing_type'              => $datas['ClientManagement']['billing_type'],
					'organization_head'         => $datas['ClientManagement']['organization_head'],
					'contract_price'            => $datas['ClientManagement']['contract_price'],
					'office_department'         => $datas['ClientManagement']['office_department'],
					// ← new fields
					'billing_focal_person'      => $datas['ClientManagement']['billing_focal_person'],
					'billing_office_department' => $datas['ClientManagement']['billing_office_department'],
					'billing_contact_number'    => $datas['ClientManagement']['billing_contact_number'],
					'contract_focal_person'     => $datas['ClientManagement']['contract_focal_person'],
					'contract_office_department' => $datas['ClientManagement']['contract_office_department'],
					'contract_contact_number'   => $datas['ClientManagement']['contract_contact_number'],
				);

				// $client[] = array(
				// 	'id' => $datas['ClientManagement']['id'],
				// 	'reference_number' => $datas['ClientManagement']['reference_number'],
				// 	'client_name' => $datas['ClientManagement']['client_name'],
				// 	'status' => ($datas['ClientManagement']['active_status'] == 1) ? 'Active' : 'Inactive',
				// 	'tax_identification' => $datas['ClientManagement']['tax_identification'],
				// 	'address' => $datas['ClientManagement']['address'],
				// 	'focal_person' => $datas['ClientManagement']['focal_person'],
				// 	'url' => $datas['ClientManagement']['url'],
				// 	'contact_number' => $datas['ClientManagement']['contact_number'],
				// 	'business_type' => $datas['ClientManagement']['business_type'],
				// 	'abbreviation' => $datas['ClientManagement']['abbreviation'],
				// 	'billing_type' => $datas['ClientManagement']['billing_type'],
				// 	'organization_head'  => $datas['ClientManagement']['organization_head'],
				// 	'contract_price'     => $datas['ClientManagement']['contract_price'],
				// );
			}
		}

		$response = array(

			'ok' => true,

			'data' => $client,

			'paginator' => $this->request->params['paging']['ClientManagement'],

			'conditionPrint' => $conditionPrint,

		);

		$this->set(array(

			'response' => @$response,

			'_serialize' => 'response'

		));
	}


	// ediiter
	// public function index()
	// {
	//     $page = isset($this->request->query['page']) ? max(1, (int)$this->request->query['page']) : 1;
	//     $conditions = [];
	//     $conditionPrint = '';

	//     // Search query with length check
	//     if (!empty($this->request->query['search'])) {
	//         $search = trim($this->request->query['search']);
	//         if (strlen($search) <= 100) {
	//             $conditions['OR'] = [
	//                 'ClientManagement.client_name LIKE' => '%' . $search . '%',
	//                 'ClientManagement.reference_number LIKE' => '%' . $search . '%',
	//             ];
	//             $conditionPrint .= '&search=' . urlencode($search);
	//         }
	//     }

	//     // Exact date filter for contract date
	//     if (!empty($this->request->query['date'])) {
	//         $dateInput = $this->request->query['date'];
	//         $timestamp = strtotime($dateInput);
	//         if ($timestamp !== false) {
	//             $date = date('Y-m-d', $timestamp);
	//             $conditions['ClientContract.contract_date'] = $date;
	//             $conditionPrint .= '&date=' . urlencode($date);
	//         }
	//     }

	//     // Date range filter on created date
	//     if (!empty($this->request->query['startDate']) && !empty($this->request->query['endDate'])) {
	//         $startTimestamp = strtotime($this->request->query['startDate']);
	//         $endTimestamp = strtotime($this->request->query['endDate']);
	//         if ($startTimestamp !== false && $endTimestamp !== false) {
	//             $start = date('Y-m-d', $startTimestamp);
	//             $end = date('Y-m-d', $endTimestamp);
	//             if ($start <= $end) {
	//                 $conditions['ClientManagement.created >='] = $start . ' 00:00:00';
	//                 $conditions['ClientManagement.created <='] = $end . ' 23:59:59';
	//                 $conditionPrint .= '&startDate=' . urlencode($start) . '&endDate=' . urlencode($end);
	//             }
	//         }
	//     }

	//     // Business type whitelist filter
	//     if (!empty($this->request->query['tab'])) {
	//         $allowedTabs = ['type1', 'type2', 'type3']; // Adjust these values
	//         $tab = $this->request->query['tab'];
	//         if (in_array($tab, $allowedTabs)) {
	//             $conditions['ClientManagement.business_type'] = $tab;
	//             $conditionPrint .= '&tab=' . urlencode($tab);
	//         }
	//     }

	//     // Contract type whitelist filter
	//     if (!empty($this->request->query['subTab'])) {
	//         $allowedSubTabs = ['contract1', 'contract2', 'contract3']; // Adjust these values
	//         $subTab = $this->request->query['subTab'];
	//         if (in_array($subTab, $allowedSubTabs)) {
	//             $conditions['ClientContract.contract_type'] = $subTab;
	//             $conditionPrint .= '&subTab=' . urlencode($subTab);
	//         }
	//     }

	//     // Contract status must be either 0 or 1
	//     $conditions['ClientContract.contract_status'] = [0, 1];

	//     // Setup pagination with conditions
	//     $this->paginate = [
	//         'ClientManagement' => [
	//             'limit' => 25,
	//             'page' => $page,
	//             'conditions' => $conditions,
	//             'order' => ['ClientManagement.created' => 'DESC'],
	//             'contain' => ['ClientContract'] // Make sure related model is loaded
	//         ]
	//     ];

	//     try {
	//         $tmpData = $this->paginate('ClientManagement');
	//     } catch (Exception $e) {
	//         $this->log($e->getMessage(), 'error');
	//         $tmpData = [];
	//     }

	//     // Format the results
	//     $client = [];
	//     if (!empty($tmpData)) {
	//         foreach ($tmpData as $data) {
	//             $client[] = [
	//                 'id' => $data['ClientManagement']['id'],
	//                 'reference_number' => $data['ClientManagement']['reference_number'],
	//                 'client_name' => $data['ClientManagement']['client_name'],
	//                 'tax_identification' => $data['ClientManagement']['tax_identification'],
	//                 'address' => $data['ClientManagement']['address'],
	//                 'focal_person' => $data['ClientManagement']['focal_person'],
	//                 'url' => $data['ClientManagement']['url'],
	//                 'contact_number' => $data['ClientManagement']['contact_number'],
	//                 'business_type' => $data['ClientManagement']['business_type'],
	//                 'abbreviation' => $data['ClientManagement']['abbreviation'],
	//                 // add more fields from ClientContract if needed, e.g.:
	//                 // 'contract_date' => $data['ClientContract']['contract_date'],
	//             ];
	//         }
	//     }

	//     $response = [
	//         'ok' => true,
	//         'data' => $client,
	//         'paginator' => $this->request->params['paging']['ClientManagement'] ?? [],
	//         'conditionPrint' => $conditionPrint,
	//     ];

	//     $this->set([
	//         'response' => $response,
	//         '_serialize' => 'response',
	//     ]);
	// }

	// Extract data formatting to separate method
	private function _formatClientData($tmpData)
	{
		$client = array();

		if (!empty($tmpData)) {
			foreach ($tmpData as $data) {
				$client[] = array(
					'id' => (int)$data['ClientManagement']['id'],
					'reference_number' => h($data['ClientManagement']['reference_number']),
					'client_name' => h($data['ClientManagement']['client_name']),
					'tax_identification' => h($data['ClientManagement']['tax_identification']),
					'address' => h($data['ClientManagement']['address']),
					'focal_person' => h($data['ClientManagement']['focal_person']),
					'url' => h($data['ClientManagement']['url']),
					'contact_number' => h($data['ClientManagement']['contact_number']),
					'business_type' => h($data['ClientManagement']['business_type']),
					'abbreviation' => h($data['ClientManagement']['abbreviation']),
				);
			}
		}

		return $client;
	}


	public function view($id = null)
	{

		$tmpData = $this->ClientManagement->find('first', array(
			'conditions' => array(
				'ClientManagement.id' => $id,
				'ClientManagement.visible' => true
			),
			'fields' => array('ClientManagement.*')
		));


		$emails = $this->ClientManagement->query("
		    SELECT email_address
		    FROM client_management_emails
		    WHERE client_id = $id
		");


		$tmpData['ClientManagementEmail'] = $emails;


		$response = array(
			'data' => $tmpData,
			'ok' => true
		);

		// Send the response back
		$this->set(array(
			'response' => $response,
			'_serialize' => 'response',
		));
	}


	public function add()
	{
		$main = $this->request->data['Client'];

		$ClientManagementEmail = $this->request->data['ClientManagementEmail'];



		if ($this->ClientManagement->save($main)) {
			$clientId = $this->ClientManagement->id;

			if (!empty($ClientManagementEmail['emails'])) {
				foreach ($ClientManagementEmail['emails'] as $email) {
					$emailAddress = $email['email'];
					$this->ClientManagement->query(
						"INSERT INTO client_management_emails (client_id, email_address) VALUES ('" . $clientId . "', '" . $emailAddress . "')"
					);
				}
			}

			$response = array(
				'ok' => true,
				'msg' => 'Data has been saved, including emails.',
				'id' => $clientId,
			);

			$this->UserLog->addLogs($main['client_name'], 'Add', null, null, null, 'Client Management');
		} else {
			$response = array(
				'ok' => false,
				'msg' => 'Client data could not be saved.',
			);
		}

		// Send the response back
		$this->set(array(
			'response' => $response,
			'_serialize' => 'response',
		));
	}



	// public function api_upload_file($id = null)
	// {

	// 	if (isset($_SERVER["CONTENT_TYPE"]) && strpos($_SERVER["CONTENT_TYPE"], "application/json") !== false)

	// 		$_POST = array_merge($_POST, (array) json_decode(trim(file_get_contents('php://input')), true));

	// 	$this->request->data = json_decode($_POST['data'], true);


	// 	$id = $this->request->data['ClientManagement']['id'];



	// 	if (isset($_FILES['file'])) {

	// 		$file = $_FILES['file'];

	// 		if (!file_exists('uploads'))
	// 			mkdir('uploads');

	// 		if (!file_exists('uploads/clients'))
	// 			mkdir('uploads/clients');

	// 		$imagePath = "uploads/clients/$id";

	// 		if (!file_exists($imagePath))
	// 			mkdir($imagePath);

	// 		move_uploaded_file($file['tmp_name'], $imagePath . '/' . $file['name']);
	// 	}

	// 	// if (isset($_FILES['signature'])) {

	// 	// 	$file = $_FILES['signature'];

	// 	// 	if (!file_exists('uploads'))
	// 	// 		mkdir('uploads');

	// 	// 	if (!file_exists('uploads/signatures'))
	// 	// 		mkdir('uploads/signatures');

	// 	// 	$imagePath = "uploads/signatures/$id ";

	// 	// 	if (!file_exists($imagePath))
	// 	// 		mkdir($imagePath);

	// 	// 	move_uploaded_file($file['tmp_name'], $imagePath . '/' . $file['name']);
	// 	// }

	// 	// if (isset($_FILES['mark'])) {

	// 	// 	$file = $_FILES['mark'];

	// 	// 	if (!file_exists('uploads'))
	// 	// 		mkdir('uploads');

	// 	// 	if (!file_exists('uploads/marks'))
	// 	// 		mkdir('uploads/marks');

	// 	// 	$imagePath = "uploads/marks/$id";
	// 	// 	if (!file_exists($imagePath))
	// 	// 		mkdir($imagePath);

	// 	// 	move_uploaded_file($file['tmp_name'], $imagePath . '/' . $file['name']);
	// 	// }

	// 	if (count($_FILES) > 0) {

	// 		$tmpFiles = array();

	// 		$tmpFiles[] = isset($_FILES) ? $_FILES : '';

	// 	}

	// }



	// public function edit($id = null)
	// {
	// 	$main = $this->request->data['ClientManagement'];
	// 	$main['id'] = $id;

	// 	$main['started_date'] = fdate($main['started_date'], 'Y-m-d');


	// 	$emails = isset($main['emails']) ? $main['emails'] : [];

	// 	if ($this->ClientManagement->save($main)) {

	// 		$query = "DELETE FROM client_management_emails WHERE client_id = " . (int) $id;
	// 		$this->ClientManagement->query($query);

	// 		if (!empty($X)) {
	// 			foreach ($emails as $email) {
	// 				if (filter_var($email['email_address'], FILTER_VALIDATE_EMAIL)) {
	// 					$query = "INSERT INTO client_management_emails (client_id, email_address) 
	// 																								VALUES (:client_id, :email_address)";

	// 					$this->ClientManagement->query($query, array(
	// 						'client_id' => (int) $id,
	// 						'email_address' => $email['email_address']
	// 					));
	// 				} else {
	// 					$response = array(
	// 						'ok' => false,
	// 						'msg' => 'Invalid email address detected.',
	// 					);
	// 					$this->set(array(
	// 						'response' => $response,
	// 						'_serialize' => 'response'
	// 					));
	// 					return;
	// 				}
	// 			}
	// 		}

	// 		$response = array(
	// 			'data' => $main,
	// 			'ok' => true,
	// 			'msg' => 'Data has been updated.',
	// 		);

	// 		$this->UserLog->addLogs($main['client_name'], 'Edit', null, null, null, 'Client Management');
	// 	} else {
	// 		$response = array(
	// 			'ok' => false,
	// 			'msg' => 'Data could not be saved this time.',
	// 		);
	// 	}

	// 	$this->set(array(
	// 		'response' => $response,
	// 		'_serialize' => 'response'
	// 	));
	// }


	public function edit($id = null)
	{
		if (!$id) {
			$response = array(
				'ok' => false,
				'msg' => 'Invalid client ID.'
			);
			$this->set(array(
				'response' => $response,
				'_serialize' => 'response'
			));
			return;
		}

		// ✅ Use CakePHP 2.x request data
		$main = $this->request->data['ClientManagement'];
		$main['id'] = (int) $id;

		// ✅ Convert started_date safely
		if (!empty($main['started_date'])) {
			$main['started_date'] = fdate($main['started_date'], 'Y-m-d');
		}

		// ✅ Handle active_status (don’t overwrite if missing)
		if (array_key_exists('active_status', $main)) {
			$main['active_status'] = (int)$main['active_status'];
		} else {
			unset($main['active_status']);
		}

		// ✅ Extract emails (if provided)
		$emails = !empty($main['emails']) ? $main['emails'] : array();

		// ✅ Attempt to save client data
		if ($this->ClientManagement->save($main)) {

			// Delete existing emails
			$this->ClientManagement->query(
				"DELETE FROM client_management_emails WHERE client_id = :client_id",
				array('client_id' => (int)$id)
			);

			// Insert updated email list
			foreach ($emails as $email) {
				$emailAddr = trim(isset($email['email_address']) ? $email['email_address'] : '');
				if ($emailAddr !== '' && filter_var($emailAddr, FILTER_VALIDATE_EMAIL)) {
					$this->ClientManagement->query(
						"INSERT INTO client_management_emails (client_id, email_address) VALUES (:client_id, :email_address)",
						array(
							'client_id' => (int)$id,
							'email_address' => $emailAddr
						)
					);
				} elseif ($emailAddr !== '') {
					// Invalid email found
					$response = array(
						'ok' => false,
						'msg' => "Invalid email address: {$emailAddr}"
					);
					$this->set(array(
						'response' => $response,
						'_serialize' => 'response'
					));
					return;
				}
			}

			// ✅ Log the update
			$this->UserLog->addLogs(
				!empty($main['client_name']) ? $main['client_name'] : 'Unknown Client',
				'Edit',
				null,
				null,
				null,
				'Client Management'
			);

			$response = array(
				'ok' => true,
				'msg' => 'Client data has been updated successfully.',
				'data' => $main
			);
		} else {
			// Save failed
			$response = array(
				'ok' => false,
				'msg' => 'Data could not be saved at this time.'
			);
		}

		// ✅ Send JSON response
		$this->set(array(
			'response' => $response,
			'_serialize' => 'response'
		));
	}







	public function delete($id = null)
	{
		$this->loadModel('ClientManagement');
		$client = $this->ClientManagement->findById($id);

		if (!$client) {
			$response = array(
				'ok' => false,
				'msg' => 'Client not found.',
				'data' => $this->request->data,
			);
		} elseif ($this->ClientManagement->hide($id)) {
			$clientName = $client['ClientManagement']['client_name'];


			$this->loadModel('UserLog');
			$this->UserLog->addLogs($clientName, 'Delete', null, null, null, 'Client Management');

			$response = array(
				'ok' => true,
				'msg' => 'Deleted.',
				'data' => $this->request->data,
			);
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
}
