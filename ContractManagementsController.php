<?php

App::uses('BarcodeHelper', 'Controller');

class ContractManagementsController extends AppController
{

	public $layout = null;

	public $uses = array(

		'ContractManagement',

		'Client',

		'UserLog',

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

			$conditions['date'] = "AND Client.contract_date = '$date'";

			$conditionPrint .= '&date=' . $date;

		}

		if (isset($this->request->query['startDate'])) {

			$start = date('Y-m-d', strtotime($this->request->query['startDate']));

			$end = date('Y-m-d', strtotime($this->request->query['endDate']));

			$conditions['date'] = "AND Client.created >= '$start' AND Client.created <= '$end'";

			$conditionPrint .= '&startDate=' . $start . '&endDate=' . $end;

		}

		$conditions['tab'] = '';

		if (isset($this->request->query['tab'])) {

			$tab = $this->request->query['tab'];

			$conditions['tab'] = " AND Client.client_type = '$tab'";

			$conditionPrint .= '&tab=' . $tab;

		}

		$conditions['subTab'] = '';

		if (isset($this->request->query['subTab'])) {

			$subTab = $this->request->query['subTab'];

			$conditions['subTab'] = " AND Client.status = '$subTab' ";

			$conditionPrint .= '&subTab=' . $subTab;

		}

		$this->paginate = array(

			'ContractManagement' => array(

				'limit' => 25,

				'page' => $page,

				'conditions' => $conditions

			)
		);

		$tmpData = $this->paginate('ContractManagement');

		$client = array();

		if (!empty($tmpData)) {

			foreach ($tmpData as $datas) {

				$client[] = array(

					'id' => $datas['Client']['id'],

					'reference_number' => $datas['Client']['reference_number'],

					'client_type' => $datas['Client']['client_type'],

					'client_name' => $datas['Client']['client_name'],

					'abbreviation' => $datas['Client']['abbreviation'],

					'url' => $datas['Client']['url'],

					'contract_date' => fdate($datas['Client']['contract_date'], "m/d/Y"),

					'contract_expiration' => fdate($datas['Client']['contract_expiration'], "m/d/Y"),

					'contract_price' => $datas['Client']['contract_price'],

					'status' => $datas['Client']['status'],


				);

			}

		}

		$response = array(

			'ok' => true,

			'data' => $client,

			'paginator' => $this->request->params['paging']['ContractManagement'],

			'conditionPrint' => $conditionPrint,

		);

		$this->set(array(

			'response' => @$response,

			'_serialize' => 'response'

		));

	}

	public function view($id = null)
	{
		//database table name
		$tmpData = $this->Client->find('first', array(

			'conditions' => array(

				'Client.id' => $id

			)

		));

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


		$main = $this->request->data['Contract'];

		$main['contract_date'] = fdate($main['contract_date'], 'Y-m-d');
		$main['contract_expiration'] = fdate($main['contract_expiration'], 'Y-m-d');
		//model name
		if ($this->Client->save($main)) {

			$response = array(

				'ok' => true,

				'msg' => 'Data has been saved.'

			);

			$this->UserLog->addLogs('Client', 'Add', $main['reference_number']);

		} else {

			$response = array(

				'ok' => false,

				'msg' => 'Data could not be save this time.'

			);

		}


		$this->set(array(

			'response' => $response,

			'_serialize' => 'response',

		));

	}

	public function edit($id = null)
	{

		$main = $this->request->data['Client'];

		$main['contract_date'] = fdate($main['contract_date'], 'Y-m-d');
		$main['contract_expiration'] = fdate($main['contract_expiration'], 'Y-m-d');
		//model name
		if ($this->Client->save($main)) {

			$response = array(

				'data' => $main,

				'ok' => true,

				'msg' => 'Data has been updated.'

			);

			$this->UserLog->addLogs('Client', 'Edit', $main['reference_number']);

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


		if ($this->Client->hide($id)) {

			$response = array(

				'ok' => true,

				'msg' => 'Deleted.',

				'data' => $this->request->data,

			);

			$this->loadModel('UserLog');

			$this->UserLog->addLogs('Client', 'Delete');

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
