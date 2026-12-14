<?php

App::uses('BarcodeHelper', 'Controller');

class ClientCategorizationsController extends AppController
{

	public $layout = null;

	public $uses = array(

		'ClientManagement',

		'Client',

		'UserLog',

		'ClientUpload',

		'ClienContract'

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
			$subTab2 = isset($this->request->query['subTab2']) ? $this->request->query['subTab2'] : '1';


			$conditions['tab'] = " AND ClientManagement.business_type = '$tab'";

			$conditionPrint .= '&tab=' . $tab;
		}

		$conditions['subTab'] = '';

		if (isset($this->request->query['subTab'])) {

			$subTab = $this->request->query['subTab'];
			$subTab2 = isset($this->request->query['subTab2']) ? $this->request->query['subTab2'] : '1';

			$conditions['subTab'] = " AND ClientContract.contract_type = '$subTab' ";

			$conditionPrint .= '&subTab=' . $subTab;
		}

		$conditions['subTab2'] = '';
		if (isset($this->request->query['subTab2'])) {
			// $subTab2 = $this->request->query['subTab2'];
			$subTab2 = isset($this->request->query['subTab2']) ? $this->request->query['subTab2'] : '1';

			if ($subTab2 == '0') {

				$conditions['subTab2'] = " AND ClientManagement.id NOT IN (
					SELECT client_id FROM client_contracts WHERE contract_status = '1'
				) ";
			} else if ($subTab2 == '1') {

				$conditions['subTab2'] = " AND ClientContract.contract_status = '1' ";
			}

			$conditionPrint .= '&subTab2=' . $subTab2;
		}


		// $conditions['subTab2'] = '';

		// if (isset($this->request->query['subTab2'])) {

		// 	$subTab2 = $this->request->query['subTab2'];

		// 	$conditions['subTab2'] = " AND ClientContract.contract_status = '$subTab2' ";

		// 	$conditionPrint .= '&subTab2=' . $subTab2;
		// }

		// debug($conditions['subTab2']);


		$this->paginate = array(

			'ClientManagement' => array(

				'limit' => 25,

				'page' => $page,

				'conditions' => $conditions

			)
		);

		$tmpData = $this->paginate('ClientManagement');

		$client = array();

		if (!empty($tmpData)) {

			foreach ($tmpData as $datas) {

				if (!isset($client[$datas['ClientManagement']['id']])) {
					$client[$datas['ClientManagement']['id']] = array(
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
						'ClientContract' => array(),
					);
				}


				$client[$datas['ClientManagement']['id']]['ClientContract'][] = array(
					'service_type' => $datas['ClientContract']['service_type'],
					'gross_contract_amount' => $datas['ClientContract']['gross_contract_amount'],
					'billing_type' => $datas['ClientContract']['billing_type'],
					'term' => $datas['ClientContract']['term'],
					'contract_date' => fdate($datas['ClientContract']['contract_date'], "m/d/Y"),
					'contract_expiration' => fdate($datas['ClientContract']['contract_expiration'], "m/d/Y"),
					'contract_status' => $datas['ClientContract']['contract_status'],
					'contract_type' => $datas['ClientContract']['contract_type'],
				);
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

	public function view($id = null)
	{
		// Fetch client data based on ID and ensure the client is visible
		$tmpData = $this->ClientManagement->find('first', array(
			'conditions' => array(
				'ClientManagement.id' => $id,
				'ClientManagement.visible' => true
			)
		));

		// Fetch the uploaded files associated with this client
		$clientUploads = $this->ClientUpload->find('all', array(
			'conditions' => array(
				'ClientUpload.client_id' => $id
			),
			'fields' => array('ClientUpload.file_name', 'ClientUpload.client_id'), // Adjust fields as needed
		));

		// Add the uploaded files to the response data
		$tmpData['ClientUploads'] = $clientUploads;

		// Prepare the response
		$response = array(
			'data' => $tmpData,
			'ok' => true
		);

		// Set the response to be serialized and sent back as JSON
		$this->set(array(
			'response' => $response,
			'_serialize' => 'response',
		));
	}



	public function edit($id = null)
	{
		// debug($this->request->data);

		$main = $this->request->data['ClientManagement'];

		$main['contract_date'] = fdate($main['contract_date'], 'Y-m-d');
		$main['contract_expiration'] = fdate($main['contract_expiration'], 'Y-m-d');
		//model name
		if ($this->ClientManagement->save($main)) {

			$response = array(

				'data' => $main,

				'ok' => true,

				'msg' => 'Data has been updated.'

			);

			$this->UserLog->addLogs('ClientManagement', 'Edit', $main['reference_number']);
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



		if ($this->ClientManagement->hide($id)) {

			$response = array(

				'ok' => true,

				'msg' => 'Deleted.',

				'data' => $this->request->data,

			);

			$this->loadModel('UserLog');

			$this->UserLog->addLogs('ClientManagement', 'Delete');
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

	public function api_upload_file($id = null)
	{
		// Check if content type is JSON
		if (isset($_SERVER["CONTENT_TYPE"]) && strpos($_SERVER["CONTENT_TYPE"], "application/json") !== false)
			$_POST = array_merge($_POST, (array) json_decode(trim(file_get_contents('php://input')), true));

		// Extract the data from the request
		$this->request->data = json_decode($_POST['data'], true);

		// Get the file from the request
		$file = $this->request->data['ClientfileUpload'];

		// debug($this->request->data);

		// Ensure the client data exists in the request (i.e., a valid client_id)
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

		// Fetch the client_id (which refers to the client in the client_management table)
		// $clientId = $this->request->data['Client']['id'];

		// Check if the client exists in the database
		$client = $this->ClientManagement->findById($id);
		if (!$client) {
			$response = [
				'ok' => false,
				'msg' => 'Client not found.'
			];
			$this->set([
				'response' => $response,
				'_serialize' => 'response',
			]);
			return;
		}

		// Now handle the file upload
		if (isset($_FILES['file']) && $_FILES['file']['error'] == 0) {
			$file = $_FILES['file']; // Assign the uploaded file to the $file variable

			// Ensure upload directories exist
			if (!file_exists('uploads'))
				mkdir('uploads');

			if (!file_exists('uploads/client_files'))
				mkdir('uploads/client_files');

			// Create a directory for the client based on the client ID
			$clientDirectory = 'uploads/client_files/' . $id;

			// Check if the directory exists, if not, create it
			if (!file_exists($clientDirectory)) {
				mkdir($clientDirectory, 0777, true); // Create directory recursively if needed
			}

			// Create a unique file name to avoid overwriting
			$fileExtension = pathinfo($file['name'], PATHINFO_EXTENSION);
			$fileBaseName = pathinfo($file['name'], PATHINFO_FILENAME);
			$uniqueFileName = $fileBaseName . '_' . time() . '.' . $fileExtension;  // Appending timestamp to file name

			// Set the path to save the uploaded file in the client-specific directory
			$targetPath = $clientDirectory . '/' . $uniqueFileName;

			// Move the uploaded file to the target directory
			move_uploaded_file($file['tmp_name'], $targetPath);

			// Save the file information in the database table client_uploads
			$fileData = [
				'client_id' => $id, // Corrected: client_id in client_uploads table
				'file_name' => $uniqueFileName, // Save the unique file name
				'visible' => 1, // Set the file as visible (you can change this as needed)
				'created' => date('Y-m-d H:i:s'), // Set the current timestamp for creation
				'modified' => date('Y-m-d H:i:s') // Set the current timestamp for modification
			];

			// Save the file data to the client_uploads table
			if ($this->ClientUpload->save($fileData)) {
				// Return a success response
				$response = [
					'ok' => true,
					'msg' => 'File has been uploaded and saved.',
					'file_name' => $uniqueFileName
				];
			} else {
				// If file data could not be saved in the database
				$response = [
					'ok' => false,
					'msg' => 'File data could not be saved in the database.'
				];
			}
		} else {
			// Return an error if no file was uploaded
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
}
