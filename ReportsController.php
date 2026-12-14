<?php

class ReportsController extends AppController {

  public $layout = null;

  public $uses = array(

    'Consumer',

    'UserLog',

    'CollectionSub',

    'Billing',

    'Collection',

    'Receipt',

    'Classification',

    'MeterSize',

    'Billing',

    'Zone'

  );

  public function beforeFilter() {

    parent::beforeFilter();

    $this->RequestHandler->ext = 'json';

  }

  public function api_meter_reading_form(){

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->loadModel('Report');

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['zone_id'] = '';

    if (isset($this->request->query['zone_id'])) {

      $zone_id = $this->request->query['zone_id'];

      $conditions['zone_id'] = "AND Consumer.zone_id = '$zone_id'"; 

    }  

    $conditions['date'] = '';

    if (isset($this->request->query['endDate'])) {

      $end = $this->request->query['endDate'];

      $conditions['date'] = " AND ConsumerLedger.date <= '$end'";

    }

    $this->paginate = array('Report' => array(

      'limit' => 25,

      'page' => $page,

      'extra'  => array(

        'conditions' => $conditions,

        'type' => 'meter-reading-form'

      )

    ));

    $tmpData = $this->paginate('Report');

    $payments = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $payments[] = array(

          'id'            => $datas['Report']['id'],

          'code'          => $datas['Report']['code'],

          'consumer_name' => $datas['Report']['consumer_name'],

          'address'       => $datas['Report']['address'],

          'meter_no'      => $datas['Report']['meter_no'],

          'previous_reading' => $datas['Report']['previous_reading_new'],

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $payments,

      'paginator'  => $this->request->params['paging']['Report']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function api_client_information(){

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->loadModel('Report');

    $conditions = array();

    $conditions['search'] = '';

    // if (isset($this->request->query['search'])){

    //   $search = $this->request->query['search'];

    //   $conditions['search'] = $search;

    // }

    // $conditions['zone_id'] = '';

    // if (isset($this->request->query['zone_id'])) {

    //   $zone_id = $this->request->query['zone_id'];

    //   $conditions['zone_id'] = "AND Consumer.zone_id = '$zone_id'"; 

    // }  

    // $conditions['date'] = '';

    // if (isset($this->request->query['endDate'])) {

    //   $end = $this->request->query['endDate'];

    //   $conditions['date'] = " AND ConsumerLedger.date <= '$end'";

    // }

    $this->paginate = array('Report' => array(

      'limit' => 25,

      'page' => $page,

      'extra'  => array(

        'conditions' => $conditions,

        'type' => 'client-info'

      )

    ));

    $tmpData = $this->paginate('Report');

    $payments = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {


        // debug($data);
        
        $payments[] = array(

          'id'            => $datas['Report']['id'],

          'code'          => $datas['Report']['code'],

          'consumer_name' => $datas['Report']['consumer_name'],

          'address'       => $datas['Report']['address'],

          'meter_no'      => $datas['Report']['meter_no'],

          'previous_reading' => $datas['Report']['previous_reading_new'],

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $payments,

      'paginator'  => $this->request->params['paging']['Report']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function api_consolidated_accountability_form_report(){

    $search = '';

    if (isset($this->request->query['search'])) {

      $searchy = $this->request->query['search'];

      $search = "AND (Receipt.inclusiveFrom LIKE '%".$searchy."%' OR Receipt.inclusiveTo LIKE '%".$searchy."%')";

    } 

    $startDate = date('Y').'-01-01';

    $endDate = date('Y-m-d');

    $conditionsDate = "AND Receipt.date >= '$startDate' AND Receipt.date <= '$endDate'";

    if (isset($this->request->query['date'])) {

      $startDate = fdate($this->request->query['date'],'Y').'-01-01';

      $endDate = $this->request->query['date'];

      $conditionsDate = "AND Receipt.date >= '$startDate' AND Receipt.date <= '$endDate'";

    }

    if (isset($this->request->query['startDate']) && isset($this->request->query['endDate'])) {

      $startDate = $this->request->query['startDate'];

      $endDate = $this->request->query['endDate'];

      $conditionsDate = "AND Receipt.date >= '$startDate' AND Receipt.date <= '$endDate'";

    }  

    $curr_user=$this->Session->read('Auth.User.id');

    $conditionsUser = "";
    
    $data = array();

    $tmpData = $this->Receipt->query("

      SELECT

        Receipt.id,

        Receipt.userId,

        Receipt.accountable_id,

        Receipt.accountable_name

      FROM

        receipts as Receipt LEFT JOIN

        users as User ON User.id = Receipt.userId

      WHERE

        Receipt.visible = true $conditionsDate $conditionsUser $search AND

        User.visible = true

      GROUP BY

        Receipt.accountable_id

      ORDER BY

        Receipt.date ASC,Receipt.id


    ");

    $datax = array();

    foreach ($tmpData as $key => $data) {

      $receipt = $data['Receipt'];

      // for beginning balance

      $accountable_id = $receipt['accountable_id'];

      $beginningQty = $this->Receipt->query("

        SELECT

          Receipt.qty,

          Receipt.inclusiveFrom,

          Receipt.inclusiveTo

        FROM 

          receipts as Receipt LEFT JOIN

          users as User ON Receipt.userId = User.id

        WHERE

          Receipt.visible = 1 AND

          Receipt.accountable_id = $accountable_id $conditionsDate $conditionsUser

        ORDER BY

          Receipt.date ASC,Receipt.id ASC

        LIMIT 1

      ");

      $from = $beginningQty[0]['Receipt']['inclusiveFrom'] > 0 ? $beginningQty[0]['Receipt']['inclusiveFrom'] : 0;

      $to = $beginningQty[0]['Receipt']['inclusiveTo'] > 0 ? $beginningQty[0]['Receipt']['inclusiveTo'] : 0;

      $beginningIssued = $this->Receipt->query("

        SELECT

          count(*) as totalIssued,

          MaxCode.or_no,

          MinCode.or_no

        FROM 

          collections as Collection LEFT JOIN

          users as User ON User.id = Collection.user_id LEFT JOIN

          receipts as Receipt ON Receipt.accountable_id = Collection.accountable_id LEFT JOIN

          (
            SELECT

              Collection.accountable_id as id,

              max(Collection.or_no) as or_no

            FROM

              collections as Collection

            WHERE

              Collection.visible = true AND

              Collection.or_no >= $from AND

              Collection.or_no <= $to

            GROUP BY

              Collection.accountable_id

            ORDER BY

              Collection.or_no DESC

          ) as MaxCode on MaxCode.id = Receipt.accountable_id LEFT JOIN

          (
            SELECT

              Collection.accountable_id as id,

              min(Collection.or_no) as or_no

            FROM

              collections as Collection

            WHERE

              Collection.visible = true AND

              Collection.or_no >= $from AND

              Collection.or_no <= $to

            GROUP BY

              Collection.accountable_id

            ORDER BY

              Collection.or_no DESC

          ) as MinCode on MinCode.id = Receipt.accountable_id 

        WHERE

          Collection.visible = true AND

          Collection.date >= '$startDate' AND

          Collection.date <= '$endDate' AND

          Collection.or_no >= $from AND

          Collection.or_no <= $to $conditionsUser

      ");

      if($beginningQty[0]['Receipt']['inclusiveTo'] <= (int)($beginningIssued[0]['MaxCode']['or_no'])){

        $endqty = 0;

      }else{

        $endqty = (int)($beginningQty[0]['Receipt']['qty']) - (int)($beginningIssued[0][0]['totalIssued']);

      }

      // end for beginning

      $sub = $this->Receipt->query("

        SELECT

          Receipt.id,

          Receipt.userId,

          Receipt.accountable_id,

          Receipt.accountable_name

        FROM

          receipts as Receipt LEFT JOIN

          users as User ON User.id = Receipt.userId

        WHERE

          Receipt.visible = true $conditionsDate $conditionsUser AND

          User.visible = true

        ORDER BY

          Receipt.date ASC,Receipt.id ASC

      ");

      unset($sub[0]);

      $datay = array();

      foreach ($sub as $i => $dataSub) {

        $receiptSub = $dataSub['Receipt'];
        
        $accountable_id_sub = $receiptSub['accountable_id'];

        $receipt_id = $receiptSub['id'];

        $beginningQtySub = $this->Receipt->query("

          SELECT

            Receipt.qty,

            Receipt.inclusiveFrom,

            Receipt.inclusiveTo

          FROM 

            receipts as Receipt LEFT JOIN

            users as User ON User.id = Receipt.userId

          WHERE

            Receipt.visible = 1 AND

            Receipt.accountable_id = $accountable_id $conditionsDate $conditionsUser AND

            Receipt.id = $receipt_id

        ");

        $from = @$beginningQtySub[0]['Receipt']['inclusiveFrom'] > 0 ? $beginningQtySub[0]['Receipt']['inclusiveFrom'] : 0;

        $to = @$beginningQtySub[0]['Receipt']['inclusiveTo'] > 0 ? $beginningQtySub[0]['Receipt']['inclusiveTo'] : 0;

        $beginningIssuedSub = $this->Receipt->query("

          SELECT

            count(*) as totalIssued,

            MaxCode.or_no,

            MinCode.or_no

          FROM 

            collections as Collection LEFT JOIN

            users as User ON User.id = Collection.user_id LEFT JOIN

            receipts as Receipt ON Receipt.accountable_id = Collection.accountable_id LEFT JOIN

            (
              SELECT

                Collection.accountable_id as id,

                max(Collection.or_no) as or_no

              FROM

                collections as Collection

              WHERE

                Collection.visible = true AND

                Collection.or_no >= $from AND

                Collection.or_no <= $to

              GROUP BY

                Collection.accountable_id

              ORDER BY

                Collection.or_no DESC

            ) as MaxCode on MaxCode.id = Receipt.accountable_id LEFT JOIN

            (
              SELECT

                Collection.accountable_id as id,

                min(Collection.or_no) as or_no

              FROM

                collections as Collection

              WHERE

                Collection.visible = true AND

                Collection.or_no >= $from AND

                Collection.or_no <= $to

              GROUP BY

                Collection.accountable_id

              ORDER BY

                Collection.or_no DESC

            ) as MinCode on MinCode.id = Receipt.accountable_id

          WHERE

            Collection.visible = true AND

            Collection.date >= '$startDate' AND

            Collection.date <= '$endDate' AND

            Collection.or_no >= $from AND

            Collection.or_no <= $to

            $conditionsUser 

        ");

        if(@$beginningQtySub[0]['Receipt']['inclusiveTo'] <= (int)($beginningIssuedSub[0]['MaxCode']['or_no'])){

          $endqtySub = 0;

        }else{

          $endqtySub = (int)($beginningQtySub[0]['Receipt']['qty']) - (int)($beginningIssuedSub[0][0]['totalIssued']);

        }

        if(@$beginningQtySub[0]['Receipt']['qty'] > 0){

          $datay[] = array(

            'id'            => $receipt['id'],

            'accountable'   => $receipt['accountable_name'],

            'qty'           => @$beginningQtySub[0]['Receipt']['qty'],

            'inclusiveFrom' => @$beginningQtySub[0]['Receipt']['inclusiveFrom'],

            'inclusiveTo'   => @$beginningQtySub[0]['Receipt']['inclusiveTo'],

            'issuedqty'     => $beginningIssuedSub[0][0]['totalIssued'], 

            'issuedFrom'    => $beginningIssuedSub[0]['MinCode']['or_no'], 

            'issuedTo'      => $beginningIssuedSub[0]['MaxCode']['or_no'], 

            'endqty'        => $endqtySub, 

            'endFrom'       => $endqtySub == 0 ? 'ALL ISSUED' : ($beginningIssuedSub[0]['MinCode']['or_no'] > 0 ? ($beginningIssuedSub[0]['MinCode']['or_no'] + 1) : @$beginningQtySub[0]['Receipt']['inclusiveFrom']),  

            'endTo'         => $endqtySub == 0 ? '' : $beginningQtySub[0]['Receipt']['inclusiveTo'],  

          );

        }
        
      }
      
      $datax[] = array(

        'id'            => $receipt['id'],

        'accountable'   => $receipt['accountable_name'],

        'qty'           => @$beginningQty[0]['Receipt']['qty'],

        'inclusiveFrom' => @@$beginningQty[0]['Receipt']['inclusiveFrom'],

        'inclusiveTo'   => @$beginningQty[0]['Receipt']['inclusiveTo'],

        'issuedqty'     => @$beginningIssued[0][0]['totalIssued'], 

        'issuedFrom'    => @$beginningIssued[0]['MinCode']['or_no'],  

        'issuedTo'      => @$beginningIssued[0]['MaxCode']['or_no'], 

        'endqty'        => $endqty, 

        'endFrom'       => $endqty == 0 ? 'ALL ISSUED' : @$beginningIssued[0]['MinCode']['or_no'] + 1,  

        'endTo'         => $endqty == 0 ? '' : @$beginningQty[0]['Receipt']['inclusiveTo'],  

        'sub'           => $datay

      );

    }

    $response = array(

      'response'       => true,

      'data'           => @$datax,

      'message'        => 'Getting data successful.',

     ); 
    
    $this->set(array(

      'response'=>$response,

      '_serialize'=>'response'

    ));

  }

  public function api_accountability_form_report(){

    $search = '';

    if (isset($this->request->query['search'])) {

      $searchy = $this->request->query['search'];

      $search = "AND (Receipt.inclusiveFrom LIKE '%".$searchy."%' OR Receipt.inclusiveTo LIKE '%".$searchy."%')";

    } 

    $startDate = date('Y-m').'-01';

    $endDate = date('Y-m-d');

    $conditionsDate = "AND Receipt.date >= '$startDate' AND Receipt.date <= '$endDate'";

    if (isset($this->request->query['date'])) {

      $startDate = fdate($this->request->query['date'],'Y').'-01-01';

      $endDate = $this->request->query['date'];

      $conditionsDate = "AND Receipt.date >= '$startDate' AND Receipt.date <= '$endDate'";

    }

    if (isset($this->request->query['startDate']) && isset($this->request->query['endDate'])) {

      $startDate = $this->request->query['startDate'];

      $endDate = $this->request->query['endDate'];

      $conditionsDate = "AND Receipt.date >= '$startDate' AND Receipt.date <= '$endDate'";

    }  

    $curr_user = $this->Session->read('Auth.User.id');

    $conditionsUser = "AND User.id = '$curr_user'";

    if (isset($this->request->query['collector_id'])) {

      $collector_id = $this->request->query['collector_id'];

      $conditionsUser = "AND User.id = '$collector_id'";

    } 
    
    $data = array();
    
    $tmpData = $this->Receipt->query("

      SELECT

        Receipt.id,
        
        Receipt.userId,
        
        Receipt.accountable_id,

        Receipt.accountable_name
      
      FROM

        receipts as Receipt LEFT JOIN

        users as User ON User.id = Receipt.userId 

      WHERE

        Receipt.visible = true $conditionsDate $conditionsUser $search AND

        User.visible = true
      
      GROUP BY
      
        Receipt.accountable_id

      ORDER BY
      
        Receipt.date ASC,Receipt.id ASC

    ");

    $datax = array();

    foreach ($tmpData as $key => $data) {

      $receipt = $data['Receipt'];

      // for beginning balance
      $accountable_id = $receipt['accountable_id'];

      $beginningQty = $this->Receipt->query("

        SELECT

          Receipt.qty,

          Receipt.inclusiveFrom,

          Receipt.inclusiveTo

        FROM 

          receipts as Receipt LEFT JOIN

          users as User ON Receipt.userId = User.id 

        WHERE

          Receipt.visible = 1 AND

          Receipt.accountable_id = $accountable_id $conditionsDate $conditionsUser

        ORDER BY

          Receipt.date ASC,

          Receipt.id ASC

        LIMIT 1

      ");

      $from = $beginningQty[0]['Receipt']['inclusiveFrom'] > 0 ? $beginningQty[0]['Receipt']['inclusiveFrom'] : 0;

      $to = $beginningQty[0]['Receipt']['inclusiveTo'] > 0 ? $beginningQty[0]['Receipt']['inclusiveTo'] : 0;

      $beginningIssued = $this->Receipt->query("

        SELECT

          count(*) as totalIssued,

          MaxCode.or_no,

          MinCode.or_no

        FROM 

          collections as Collection LEFT JOIN 

          users as User ON User.id = Collection.user_id LEFT JOIN

          receipts as Receipt ON Collection.accountable_id = Receipt.accountable_id LEFT JOIN 

          (
            SELECT

              Collection.accountable_id as id,

              max(Collection.or_no) as or_no

            FROM

              collections as Collection

            WHERE

              Collection.visible = true AND

              Collection.or_no >= $from AND

              Collection.or_no <= $to

            GROUP BY

              Collection.accountable_id

            ORDER BY

              Collection.or_no DESC

          ) as MaxCode on MaxCode.id = Receipt.accountable_id LEFT JOIN

          (
            SELECT

              Collection.accountable_id as id,

              min(Collection.or_no) as or_no

            FROM

              collections as Collection

            WHERE

              Collection.visible = true AND

              Collection.or_no >= $from AND

              Collection.or_no <= $to

            GROUP BY

              Collection.accountable_id

            ORDER BY

              Collection.or_no DESC

          ) as MinCode on MinCode.id = Receipt.accountable_id

        WHERE

          Collection.visible = true AND

          Collection.date >= '$startDate' AND

          Collection.date <= '$endDate' AND

          Collection.or_no >= $from AND

          Collection.or_no <= $to $conditionsUser

      ");

      if($to <= (int)($beginningIssued[0]['MaxCode']['or_no'])){

        $endqty = 0;

      }else{

        $endqty = (int)($beginningQty[0]['Receipt']['qty']) - (int)($beginningIssued[0][0]['totalIssued']);

      }

      // end for beginning

      $sub = $this->Receipt->query("

        SELECT

          Receipt.id,

          Receipt.userId,

          Receipt.accountable_id

        FROM

          receipts as Receipt LEFT JOIN

          users as User ON User.id = Receipt.userId 

        WHERE

          Receipt.visible = true $conditionsDate $conditionsUser AND

          User.visible = true

        ORDER BY

          Receipt.date ASC,

          Receipt.id ASC

      ");
      
      unset($sub[0]);

      $datay = array();

      foreach ($sub as $i => $dataSub) {

        $receiptSub = $dataSub['Receipt'];

        $accountable_id_sub = $receiptSub['accountable_id'];

        $receipt_id = $receiptSub['id'];

        $beginningQtySub = $this->Receipt->query("

          SELECT

            Receipt.qty,

            Receipt.inclusiveFrom,

            Receipt.inclusiveTo

          FROM 

            receipts as Receipt LEFT JOIN

            users as User ON User.id = Receipt.userId

          WHERE

            Receipt.visible = 1 AND

            Receipt.accountable_id = $accountable_id $conditionsDate $conditionsUser AND

            Receipt.id = $receipt_id

        ");

        $from = @$beginningQtySub[0]['Receipt']['inclusiveFrom'] > 0 ? $beginningQtySub[0]['Receipt']['inclusiveFrom'] : 0;

        $to = @$beginningQtySub[0]['Receipt']['inclusiveTo'] > 0 ? $beginningQtySub[0]['Receipt']['inclusiveTo'] : 0;

        // var_dump($from, $to);

        $beginningIssuedSub = $this->Receipt->query("

          SELECT

            count(*) as totalIssued,

            MaxCode.or_no,

            MinCode.or_no

          FROM 

            collections as Collection LEFT JOIN

            users as User ON User.id = Collection.user_id LEFT JOIN

            receipts as Receipt ON Collection.accountable_id = Receipt.accountable_id LEFT JOIN 

            (
              SELECT

                Collection.accountable_id as id,

                max(Collection.or_no) as or_no

              FROM

                collections as Collection

              WHERE

                Collection.visible = true AND

                Collection.or_no >= $from AND

                Collection.or_no <= $to

              GROUP BY

                Collection.accountable_id

              ORDER BY

                Collection.or_no DESC

            ) as MaxCode on MaxCode.id = Receipt.accountable_id LEFT JOIN

            (
              SELECT

                Collection.accountable_id as id,

                min(Collection.or_no) as or_no

              FROM

                collections as Collection

              WHERE

                Collection.visible = true AND

                Collection.or_no >= $from AND

                Collection.or_no <= $to

              GROUP BY

                Collection.accountable_id

              ORDER BY

                Collection.or_no DESC

            ) as MinCode on MinCode.id = Receipt.accountable_id

          WHERE

            Collection.visible = true AND

            Collection.date >= '$startDate' AND

            Collection.date <= '$endDate' AND

            Collection.or_no >= $from AND

            Collection.or_no <= $to
            
            $conditionsUser

        ");
        if(@$to <= (int)($beginningIssuedSub[0]['MaxCode']['or_no'])){

          $endqtySub = 0;

        }else{

          $endqtySub = (int)($beginningQtySub[0]['Receipt']['qty']) - (int)($beginningIssuedSub[0][0]['totalIssued']);

        }

        if(@$beginningQtySub[0]['Receipt']['qty'] > 0){

          $datay[] = array(

            'id'            => $receipt['id'],

            'accountable'            => $receipt['accountable_name'],

            'qty'           => @$beginningQtySub[0]['Receipt']['qty'],

            'inclusiveFrom' => @$beginningQtySub[0]['Receipt']['inclusiveFrom'],

            'inclusiveTo'   => @$beginningQtySub[0]['Receipt']['inclusiveTo'],

            'issuedqty'     => $beginningIssuedSub[0][0]['totalIssued'], 

            'issuedFrom'    => $beginningIssuedSub[0]['MinCode']['or_no'],  

            'issuedTo'      => $beginningIssuedSub[0]['MaxCode']['or_no'], 

            'endqty'        => $endqtySub, 

            'endFrom'       => $endqtySub == 0 ? 'ALL ISSUED' : ($beginningIssuedSub[0]['MinCode']['or_no'] > 0 ? ($beginningIssuedSub[0]['MinCode']['or_no'] + 1) : @$beginningQtySub[0]['Receipt']['inclusiveFrom']),  

            'endTo'         => $endqtySub == 0 ? '' : $beginningQtySub[0]['Receipt']['inclusiveTo'],  

          );

        }
        
      }

      $datax[] = array(

        'id'            => $receipt['id'],

        'accountable'            => $receipt['accountable_name'],

        'qty'           => @$beginningQty[0]['Receipt']['qty'],

        'inclusiveFrom' => @@$beginningQty[0]['Receipt']['inclusiveFrom'],

        'inclusiveTo'   => @$beginningQty[0]['Receipt']['inclusiveTo'],

        'issuedqty'     => @$beginningIssued[0][0]['totalIssued'], 

        'issuedFrom'    => @$beginningIssued[0]['MinCode']['or_no'],  

        'issuedTo'      => @$beginningIssued[0]['MaxCode']['or_no'], 

        'endqty'        => $endqty, 

        'endFrom'       => $endqty == 0 ? 'ALL ISSUED' : @$beginningIssued[0]['MinCode']['or_no'] + 1, 

        'endTo'         => $endqty == 0 ? '' : @$beginningQty[0]['Receipt']['inclusiveTo'],  

        'sub'           => @$datay

      );

    }

    $response = array(

      'response'       => true,

      'data'           => @$datax,

      'message'        => 'Getting data successful.',

     ); 
    
    $this->set(array(

      'response'=>$response,

      '_serialize'=>'response'

    ));

  }

  public function api_collection_deposit_report(){

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $search = '';

    if (isset($this->request->query['search'])) {

      $searchy = $this->request->query['search'];

      $search = "AND Collection.or_no LIKE '%".$searchy."%'";

    } 

    $conditions['date'] = '';

    $conditionsDate = '';

    if (isset($this->request->query['date'])) {

      $search_date = $this->request->query['date'];

      $conditions['date'] = "AND Collection.date = '$search_date'";

      $conditionsDate = "AND Collection.date = '$search_date'";

    }  

    $conditionsUser = '';

    if (isset($this->request->query['collector_id'])) {

      $collector_id = $this->request->query['collector_id'];

      $conditions['date'] = "AND Collection.user_id = '$collector_id'";

      $conditionsUser = "AND Collection.user_id = '$collector_id'";

    }  

    if (isset($this->request->query['startDate']) && isset($this->request->query['endDate'])) {

      $start = $this->request->query['startDate']; 

      $end = $this->request->query['endDate'];

      $conditions['date'] = "AND Collection.date >= '$start' AND Collection.date <= '$end'";

      $conditionsDate = "AND Collection.date >= '$start' AND Collection.date <= '$end'";

    } 

    $this->paginate = array('Report' => array(

      'limit' => 25,

      'page' => $page,

      'extra' => array('type' => 'collection-deposit-report'),

      'conditions' => $conditions

    ));

    $data = array();

    $this->loadModel('Report');

    $tmpData = $this->paginate('Report');

    $datas = array();

    $total = 0;

    if(!empty($tmpData)){

      foreach ($tmpData as $key => $value) {

        $id = $value['Report']['id'];

        $from = $value['Report']['inclusiveFrom'];
        
        $to = $value['Report']['inclusiveTo'];

        $conditions['from'] = $from;

        $conditions['to'] = $to;

        $totalAmount = $this->CollectionSub->query("

          SELECT

            Receipt.id,

            IFNULL(SUM(Collection.total),0) as amount

          FROM

            collections as Collection LEFT JOIN

            receipts as Receipt ON Receipt.accountable_id = Collection.accountable_id LEFT JOIN

            users as User ON User.id = Collection.user_id

          WHERE

            Receipt.visible = true $conditionsUser $conditionsDate AND

            Collection.visible = true AND

            Receipt.visible = true AND

            Collection.or_no >= $from AND
      
            Collection.or_no <= $to AND

            Receipt.id = $id 
          
        ");

        $minCode = $this->CollectionSub->query("

          SELECT

            Receipt.id,

            Collection.user_id,

            Collection.or_no

          FROM

            collections as Collection LEFT JOIN

            receipts as Receipt ON Receipt.accountable_id = Collection.accountable_id LEFT JOIN

            users as User ON User.id = Collection.user_id

          WHERE

            Collection.visible = true AND

            Collection.or_no >= $from AND
      
            Collection.or_no <= $to AND

            Receipt.id = $id

          ORDER BY

            Collection.or_no ASC

          LIMIT 1
          
          
        ");

        $maxCode = $this->CollectionSub->query("

          SELECT

            Receipt.id,

            Collection.user_id,

            Collection.or_no

          FROM

            collections as Collection LEFT JOIN

            receipts as Receipt ON Receipt.accountable_id = Collection.accountable_id LEFT JOIN

            users as User ON User.id = Collection.user_id 

          WHERE

            Collection.visible = true AND

            Collection.or_no >= $from AND
      
            Collection.or_no <= $to AND

            Receipt.id = $id
          

          ORDER BY

            Collection.or_no DESC

          LIMIT 1
          
          
        ");

        $total += @$totalAmount[0][0]['amount'];

        $datas [] = array(

          'id'        => $value['Report']['id'],

          'name'      => $value['Report']['accountable_name'],

          'from'      => @$minCode[0]['Collection']['or_no'],

          'to'        => @$maxCode[0]['Collection']['or_no'],

          'amount'    => @$totalAmount[0][0]['amount'],

        );

      }

    }

    $response = array(

      'response'       => true,

      'data'           => @$datas,

      'total'          => @$this->Report->getAllCollectionDepositNewTotal($conditions),

      'paginator'      => $this->request->params['paging']['Report'],

      'message'        => 'Getting data successful.',

     ); 
    
    $this->set(array(

      'response' => $response,

      '_serialize' => 'response'

    ));

  }

  public function api_billing_collection_charts() {

    $payments = array();

    for ($i=1; $i <= 12; $i++) { 

      $yearfilter = date('Y');

      if (isset($this->request->query['yearfilter'])) {

        $yearfilter = $this->request->query['yearfilter'];

      }

      if ($i < 10) {
        $startDate = $yearfilter . '-0' . $i . '-01';
    } else {
        $startDate = $yearfilter . '-' . $i . '-01';
    }

    // Calculate the end date of the month
    $endDate = date('Y-m-t', strtotime($startDate));

      $total = $this->Collection->query("

        SELECT

          IFNULL(SUM(CollectionSub.total),0) as total

        FROM

          collections as Collection LEFT JOIN

          collection_subs as CollectionSub ON Collection.id = CollectionSub.collection_id

        WHERE

          Collection.visible = true AND

          CollectionSub.visible = true AND

          Collection.date >= '$startDate' AND

          Collection.date <= '$endDate'

      ");

      $billing = $this->Billing->query("

        SELECT

          SUM(IFNULL(Billing.current_due,0)) + SUM(IFNULL(Billing.penalty,0)) as total

        FROM

          billings as Billing

        WHERE

          Billing.visible = true AND

          Billing.date >= '$startDate' AND

          Billing.date <= '$endDate'

      ");

      $payments[] = array(

        'month'       => fdate($startDate, 'M'),

        'billing'     => @$billing[0][0]['total'],

        'collection'  => @$total[0][0]['total'],

        'ratio'       => getRatio(@$billing[0][0]['total'], @$total[0][0]['total'])

      );
    
    }

    $response = array(

      'ok'         => true,

      'data'       => $payments
    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function api_monthly_consumption_charts() {

    $payments = array();

    for ($i=1; $i <= 12; $i++) { 

      $yearfilter = date('Y');

      if (isset($this->request->query['yearfilter'])) {

        $yearfilter = $this->request->query['yearfilter'];

      }

      if ($i < 10) {
        $startDate = $yearfilter . '-0' . $i . '-01';
    } else {
        $startDate = $yearfilter . '-' . $i . '-01';
    }

    // Calculate the end date of the month
    $endDate = date('Y-m-t', strtotime($startDate));

      $total = $this->Collection->query("

        SELECT

          IFNULL(SUM(Billing.current_consumption),0) as total

        FROM

          billings as Billing

        WHERE

          Billing.visible = true AND

          Billing.date >= '$startDate' AND

          Billing.date <= '$endDate'

      ");

      $consumer = $this->Collection->query("

        SELECT

          count(*) as total

        FROM

          consumers as Consumer LEFT JOIN

          billings as Billing ON Consumer.id = Billing.consumer_id

        WHERE

          Consumer.visible = true AND

          Billing.visible = true AND

          Billing.date >= '$startDate' AND

          Billing.date <= '$endDate'

      ");


      $payments[] = array(

        'month'       => fdate($startDate, 'M'),

        'count'       => @$consumer[0][0]['total'],

        'consumption' => @$total[0][0]['total'],

      );
    
    }

    $response = array(

      'ok'         => true,

      'data'       => $payments
    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function api_monthly_billing_charts() {

    $payments = array();

    for ($i=1; $i <= 12; $i++) { 

      $yearfilter = date('Y');

      if (isset($this->request->query['yearfilter'])) {

        $yearfilter = $this->request->query['yearfilter'];

      }

      if ($i < 10) {
        $startDate = $yearfilter . '-0' . $i . '-01';
    } else {
        $startDate = $yearfilter . '-' . $i . '-01';
    }

    // Calculate the end date of the month
    $endDate = date('Y-m-t', strtotime($startDate));

      $total = $this->Billing->query("

        SELECT

          IFNULL(SUM(Billing.current_due),0) as current_due,

          IFNULL(SUM(Billing.penalty),0) as penalty

        FROM

          billings as Billing

        WHERE

          Billing.visible = true AND

          Billing.date >= '$startDate' AND

          Billing.date <= '$endDate'

      ");

      $payments[] = array(

        'month'       => fdate($startDate, 'M'),

        'billing'     => @$total[0][0]['current_due'],

        'penalty'     => @$total[0][0]['penalty'],

        'total'       => (float)(@$total[0][0]['current_due']) + (float)(@$total[0][0]['penalty']),

      );
    
    }

    $response = array(

      'ok'         => true,

      'data'       => $payments,

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function api_monthly_collection_charts() {

    $payments = array();

    for ($i=1; $i <= 12; $i++) { 

      $yearfilter = date('Y');

      if (isset($this->request->query['yearfilter'])) {

        $yearfilter = $this->request->query['yearfilter'];

      }

      if ($i < 10) {
        $startDate = $yearfilter . '-0' . $i . '-01';
    } else {
        $startDate = $yearfilter . '-' . $i . '-01';
    }

    // Calculate the end date of the month
    $endDate = date('Y-m-t', strtotime($startDate));

      $total = $this->Collection->query("

        SELECT

          IFNULL(SUM(CollectionSub.total),0) as total

        FROM

          collections as Collection LEFT JOIN

          collection_subs as CollectionSub ON Collection.id = CollectionSub.collection_id

        WHERE

          Collection.visible = true AND

          CollectionSub.visible = true AND

          Collection.date >= '$startDate' AND

          Collection.date <= '$endDate'

      ");

      $consumer = $this->Collection->query("

        SELECT

          count(*) as total

        FROM

          consumers as Consumer LEFT JOIN

          collections as Collection ON Consumer.id = Collection.consumer_id LEFT JOIN

          collection_subs as CollectionSub ON Collection.id = CollectionSub.collection_id

        WHERE

          Consumer.visible = true AND

          Collection.visible = true AND

          CollectionSub.visible = true AND

          Collection.date >= '$startDate' AND

          Collection.date <= '$endDate'

      ");


      $payments[] = array(

        'month'       => fdate($startDate, 'M'),

        'count'       => @$consumer[0][0]['total'],

        'collection'  => @$total[0][0]['total'],

      );
    
    }

    $response = array(

      'ok'         => true,

      'data'       => $payments

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function api_daily_list_collections() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->loadModel('Report');

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['user_id'] = '';

    if (isset($this->request->query['user_id'])) {

      $user_id = $this->request->query['user_id'];

      $conditions['user_id'] = "AND Collection.user_id = '$user_id'"; 

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND Collection.date = '$date'"; 

    }else{

      $date = date('Y-m-d');

      $conditions['date'] = "AND Collection.date = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = $this->request->query['startDate']; 

      $end = $this->request->query['endDate'];

      $conditions['date'] = " AND DATE(Collection.date) >= '$start' AND DATE(Collection.date) <= '$end'";

    }

    $this->paginate = array('Report' => array(

      'limit' => 25,

      'page' => $page,

      'extra'  => array(

        'conditions' => $conditions,

        'type' => 'daily-list-collections'

      )

    ));

    $tmpData = $this->paginate('Report');

    $payments = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $payments[] = array(

          'id'             => $datas['Report']['id'],

          'date'           => $datas['Report']['date'],

          'account_no'     => $datas['Report']['code'],

          'cancel_or_id'   => $datas['Report']['cancel_or_id'],

          'or_no'          => is_null(@$datas['Report']['cancel_or_id']) ? $datas['Report']['or_no'].''.@$datas['Report']['or_letter'] : 'CANCELLED OR '.$datas['Report']['or_no'].''.@$datas['Report']['or_letter'],

          'consumer_name'  => $datas['Report']['consumer_name'],

          'total'          => $datas['Report']['newtotal'],

          'billing'        => $datas['Report']['cbilling'],

          'penalty'        => $datas['Report']['cpenalty'],

          'abilling'       => $datas['Report']['abilling'],

          'apenalty'       => $datas['Report']['apenalty'],

          'pbilling'       => $datas['Report']['pbilling'],

          'ppenalty'       => $datas['Report']['ppenalty'],

          'advance'        => $datas['Report']['payment_mode'] == 'ADVANCE' ? $datas['Report']['total'] : 0.00,

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $payments,

      'total'      => Set::extract('0.0.grandTotal',$this->Report->getTotalDailyListCollections($conditions)),

      'paginator'  => $this->request->params['paging']['Report']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function api_daily_collectors_reports() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->loadModel('Report');

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND Collection.date = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = $this->request->query['startDate']; 

      $end = $this->request->query['endDate'];

      $conditions['date'] = " AND DATE(Collection.date) >= '$start' AND DATE(Collection.date) <= '$end'";

    }

    $this->paginate = array('Report' => array(

      'limit' => 25,

      'page' => $page,

      'extra'  => array(

        'conditions' => $conditions,

        'type' => 'daily-collectors-reports'

      )

    ));

    $tmpData = $this->paginate('Report');

    $payments = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $payments[] = array(

          'id'           => $datas['Report']['id'],

          'date'         => $datas['Report']['date'],

          'account_no'   => $datas['Report']['code'],

          'or_no'        => $datas['Report']['or_no'].''.@$datas['Report']['or_letter'],

          'consumer_name'=> $datas['Report']['consumer_name'],

          'total'        => $datas['Report']['total'],

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $payments,

      'total'      => Set::extract('0.0.total',$this->Report->getTotalDailyCollectorsReports($conditions)),

      'paginator'  => $this->request->params['paging']['Report']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function api_daily_collections() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->loadModel('Report');

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND Payment.date = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND Payment.date >= '$start' AND Consumer.date <= '$end'";

    }

    $this->paginate = array('Report' => array(

      'limit' => 25,

      'page' => $page,

      'extra'  => array(

        'conditions' => $conditions,

        'type' => 'daily-collection-report'

      )

    ));

    $tmpData = $this->paginate('Report');

    $payments = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $payments[] = array(

          'id'       => $datas['Report']['id'],

          'or_no'     => $datas['Report']['or_no'],

          'date'     => $datas['Report']['date'],

          'name'     => $datas['Report']['full_name'],

          'particulars' => $datas['Report']['particulars'],

          'total'    => $datas['Report']['total']

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $payments,

      'total'      => Set::extract('0.0.total',$this->Report->getTotalDailyCollection($conditions)),

      'paginator'  => $this->request->params['paging']['Report']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function api_collections() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->loadModel('Report');

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND Payment.date = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND Payment.date >= '$start' AND Consumer.date <= '$end'";

    }

    $this->paginate = array('Report' => array(

      'limit' => 25,

      'page' => $page,

      'extra'  => array(

        'conditions' => $conditions,

        'type' => 'collection-report'

      )

    ));

    $tmpData = $this->paginate('Report');

    $payments = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $payments[] = array(

          'id'       => $datas['Report']['id'],

          'or_no'     => $datas['Report']['or_no'],

          'date'     => $datas['Report']['date'],

          'name'     => $datas['Report']['full_name'],

          'particulars' => $datas['Report']['particulars'],

          'total'    => $datas['Report']['total']

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $payments,

      'total'      => Set::extract('0.0.total',$this->Report->getTotalCollection($conditions)),

      'paginator'  => $this->request->params['paging']['Report']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function api_masterlist_of_accounts() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->loadModel('Report');

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND Payment.date = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND Payment.date >= '$start' AND Consumer.date <= '$end'";

    }

    $this->paginate = array('Report' => array(

      'limit' => 25,

      'page' => $page,

      'extra'  => array(

        'conditions' => $conditions,

        'type' => 'masterlist-report'

      )

    ));

    $tmpData = $this->paginate('Report');

    $payments = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $payments[] = array(

          'id'       => $datas['Report']['id'],

          'or_no'     => $datas['Report']['or_no'],

          'name'     => $datas['Report']['full_name'],

          'date'     => $datas['Report']['date'],

          'particulars' => $datas['Report']['particulars'],

          'total'    => $datas['Report']['total']

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $payments,

      'total'      => Set::extract('0.0.total',$this->Report->getTotalMasterlist($conditions)),

      'paginator'  => $this->request->params['paging']['Report']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function api_consumptions() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->loadModel('Report');

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND Payment.date = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND Payment.date >= '$start' AND Consumer.date <= '$end'";

    }

    $this->paginate = array('Report' => array(

      'limit' => 25,

      'page' => $page,

      'extra'  => array(

        'conditions' => $conditions,

        'type' => 'consumption-report'

      )

    ));

    $tmpData = $this->paginate('Report');

    $payments = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $payments[] = array(

          'id'       => $datas['Report']['id'],

          'or_no'     => $datas['Report']['or_no'],

          'name'     => $datas['Report']['full_name'],

          'date'     => $datas['Report']['date'],

          'particulars' => $datas['Report']['particulars'],

          'total'    => $datas['Report']['total']

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $payments,

      'total'      => Set::extract('0.0.total',$this->Report->getTotalConsumption($conditions)),

      'paginator'  => $this->request->params['paging']['Report']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function api_connection_status() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->loadModel('Report');

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND Payment.date = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND Payment.date >= '$start' AND Consumer.date <= '$end'";

    }

    $this->paginate = array('Report' => array(

      'limit' => 25,

      'page' => $page,

      'extra'  => array(

        'conditions' => $conditions,

        'type' => 'connection-status-report'

      )

    ));

    $tmpData = $this->paginate('Report');

    $payments = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $payments[] = array(

          'id'       => $datas['Report']['id'],

          'or_no'     => $datas['Report']['or_no'],

          'name'     => $datas['Report']['full_name'],

          'date'     => $datas['Report']['date'],

          'particulars' => $datas['Report']['particulars'],

          'total'    => $datas['Report']['total']

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $payments,

      'total'      => Set::extract('0.0.total',$this->Report->getTotalConnection($conditions)),

      'paginator'  => $this->request->params['paging']['Report']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function api_percentage_concessionaires() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->loadModel('Report');

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND Payment.date = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND Payment.date >= '$start' AND Consumer.date <= '$end'";

    }

    $this->paginate = array('Report' => array(

      'limit' => 25,

      'page' => $page,

      'extra'  => array(

        'conditions' => $conditions,

        'type' => 'percentage-concessionaires-report'

      )

    ));

    $tmpData = $this->paginate('Report');

    $payments = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $payments[] = array(

          'id'       => $datas['Report']['id'],

          'or_no'     => $datas['Report']['or_no'],

          'name'     => $datas['Report']['full_name'],

          'date'     => $datas['Report']['date'],

          'particulars' => $datas['Report']['particulars'],

          'total'    => $datas['Report']['total']

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $payments,

      'total'      => Set::extract('0.0.total',$this->Report->getTotalPercentage($conditions)),

      'paginator'  => $this->request->params['paging']['Report']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function api_daily_and_monthly_billings() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->loadModel('Report');

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND Payment.date = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND Payment.date >= '$start' AND Payment.date <= '$end'";

    }

    $this->paginate = array('Report' => array(

      'limit' => 25,

      'page' => $page,

      'extra'  => array(

        'conditions' => $conditions,

        'type' => 'daily-and-monthly-billings-report'

      )

    ));

    $tmpData = $this->paginate('Report');

    $payments = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $payments[] = array(

          'id'       => $datas['Report']['id'],

          'or_no'     => $datas['Report']['or_no'],

          'name'     => $datas['Report']['full_name'],

          'date'     => $datas['Report']['date'],

          'particulars' => $datas['Report']['particulars'],

          'total'    => $datas['Report']['total']

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $payments,

      'total'      => Set::extract('0.0.total',$this->Report->getTotalDailyAndMonthly($conditions)),

      'paginator'  => $this->request->params['paging']['Report']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function api_monthly_penalty_charges() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->loadModel('Report');

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND Payment.date = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND Payment.date >= '$start' AND Consumer.date <= '$end'";

    }

    $this->paginate = array('Report' => array(

      'limit' => 25,

      'page' => $page,

      'extra'  => array(

        'conditions' => $conditions,

        'type' => 'monthly-penalty-charges-report'

      )

    ));

    $tmpData = $this->paginate('Report');

    $payments = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $payments[] = array(

          'id'       => $datas['Report']['id'],

          'or_no'     => $datas['Report']['or_no'],

          'name'     => $datas['Report']['full_name'],

          'date'     => $datas['Report']['date'],

          'particulars' => $datas['Report']['particulars'],

          'total'    => $datas['Report']['total']

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $payments,

      'total'      => Set::extract('0.0.total',$this->Report->getTotalMonthlyPenalty($conditions)),

      'paginator'  => $this->request->params['paging']['Report']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function api_disconnection_orders() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->loadModel('Report');

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND Payment.date = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND Payment.date >= '$start' AND Consumer.date <= '$end'";

    }

    $this->paginate = array('Report' => array(

      'limit' => 25,

      'page' => $page,

      'extra'  => array(

        'conditions' => $conditions,

        'type' => 'disconnection-order-report'

      )

    ));

    $tmpData = $this->paginate('Report');

    $payments = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $payments[] = array(

          'id'       => $datas['Report']['id'],

          'or_no'     => $datas['Report']['or_no'],

          'name'     => $datas['Report']['full_name'],

          'date'     => $datas['Report']['date'],

          'particulars' => $datas['Report']['particulars'],

          'total'    => $datas['Report']['total']

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $payments,

      'total'      => Set::extract('0.0.total',$this->Report->getTotalDisconnectionOrder($conditions)),

      'paginator'  => $this->request->params['paging']['Report']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function api_changed_meter_lists() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->loadModel('Report');

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND Payment.date = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND Payment.date >= '$start' AND Consumer.date <= '$end'";

    }

    $this->paginate = array('Report' => array(

      'limit' => 25,

      'page' => $page,

      'extra'  => array(

        'conditions' => $conditions,

        'type' => 'changed-meter-report'

      )

    ));

    $tmpData = $this->paginate('Report');

    $payments = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $payments[] = array(

          'id'       => $datas['Report']['id'],

          'or_no'     => $datas['Report']['or_no'],

          'date'     => $datas['Report']['date'],

          'name'     => $datas['Report']['full_name'],

          'particulars' => $datas['Report']['particulars'],

          'total'    => $datas['Report']['total']

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $payments,

      'total'      => Set::extract('0.0.total',$this->Report->getTotalChangedMeter($conditions)),

      'paginator'  => $this->request->params['paging']['Report']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function api_gender_and_developments() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->loadModel('Report');

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND Payment.date = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND Payment.date >= '$start' AND Consumer.date <= '$end'";

    }

    $this->paginate = array('Report' => array(

      'limit' => 25,

      'page' => $page,

      'extra'  => array(

        'conditions' => $conditions,

        'type' => 'gender-and-development-report'

      )

    ));

    $tmpData = $this->paginate('Report');

    $payments = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $payments[] = array(

          'id'       => $datas['Report']['id'],

          'or_no'     => $datas['Report']['or_no'],

          'name'     => $datas['Report']['full_name'],

          'date'     => $datas['Report']['date'],

          'particulars' => $datas['Report']['particulars'],

          'total'    => $datas['Report']['total']

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $payments,

      'total'      => Set::extract('0.0.total',$this->Report->getTotalGenderDevelopment($conditions)),

      'paginator'  => $this->request->params['paging']['Report']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function api_other_charges() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->loadModel('Report');

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND Payment.date = '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = date('Y-m-d', strtotime($this->request->query['startDate'])); 

      $end = date('Y-m-d', strtotime($this->request->query['endDate']));

      $conditions['date'] = "AND Payment.date >= '$start' AND Consumer.date <= '$end'";

    }

    $this->paginate = array('Report' => array(

      'limit' => 25,

      'page' => $page,

      'extra'  => array(

        'conditions' => $conditions,

        'type' => 'other-charges-report'

      )

    ));

    $tmpData = $this->paginate('Report');

    $payments = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $payments[] = array(

          'id'       => $datas['Report']['id'],

          'or_no'     => $datas['Report']['or_no'],

          'name'     => $datas['Report']['full_name'],

          'date'     => $datas['Report']['date'],

          'particulars' => $datas['Report']['particulars'],

          'total'    => $datas['Report']['total']

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $payments,

      'total'      => Set::extract('0.0.total',$this->Report->getTotalOtherCharges($conditions)),

      'paginator'  => $this->request->params['paging']['Report']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function api_abstract_reports() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->loadModel('Report');

    $conditions = array();

    $conditions['search'] = '';

    $header = "";

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['user_id'] = '';

    if (isset($this->request->query['user_id'])) {

      $user_id = $this->request->query['user_id'];

      $conditions['user_id'] = "AND Collection.user_id = '$user_id'"; 

    }

    $conditions['date'] = '';

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $conditions['date'] = "AND Collection.date = '$date'"; 

      $header = fdate($date,'F d, Y').' - '.fdate($date,'F d, Y');

    }else{

      $date = date('Y-m-d');

      $conditions['date'] = "AND Collection.date = '$date'"; 

      $header = fdate($date,'F d, Y').' - '.fdate($date,'F d, Y');

    }  

    if (isset($this->request->query['startDate'])) {

      $start = $this->request->query['startDate']; 

      $end = $this->request->query['endDate'];

      $conditions['date'] = " AND DATE(Collection.date) >= '$start' AND DATE(Collection.date) <= '$end'";

      $header = fdate($start,'F d, Y').' - '.fdate($end,'F d, Y');

    }

    $this->paginate = array('Report' => array(

      'limit' => 25,

      'page' => $page,

      'extra'  => array(

        'conditions' => $conditions,

        'type' => 'abstract-report'

      )

    ));

    $tmpData = $this->paginate('Report');

    $payments = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        $payments[] = array(

          'id'             => $datas['Report']['id'],

          'date'           => fdate($datas['Report']['date'],'m/d/Y'),

          'account_no'     => $datas['Report']['code'],

          'or_no'          => is_null(@$datas['Report']['cancel_or_id']) ? $datas['Report']['or_no'].''.@$datas['Report']['or_letter'] : 'CANCELLED OR '.$datas['Report']['or_no'].''.@$datas['Report']['or_letter'],

          'consumer_name'  => $datas['Report']['consumer_name'],

          'total'          => $datas['Report']['newtotal'],

          'billing'        => $datas['Report']['cbilling'],

          'penalty'        => $datas['Report']['cpenalty'],

          'abilling'       => $datas['Report']['abilling'],

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $payments,

      'header'     => $header,

      'total'      => Set::extract('0.0.grandTotal',$this->Report->getTotalAbstract($conditions)),

      'paginator'  => $this->request->params['paging']['Report']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function api_billing_summary_reports() {

    $conditions = array();

    $conditions['search'] = '';

    $header = "";

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $conditions['user_id'] = '';

    if (isset($this->request->query['user_id'])) {

      $user_id = $this->request->query['user_id'];

      $conditions['user_id'] = "AND Collection.user_id = '$user_id'"; 

    }

    $startDate = date('Y-m') . '-01';
    $endDate = date('Y-m-t'); // Automatically gets the last valid day of the current month
    
    $billDate = " AND DATE(Billing.date) >= '$startDate' AND DATE(Billing.date) <= '$endDate'";
    
    if (isset($this->request->query['monthfilter'])) {
        $monthfilter = $this->request->query['monthfilter'];
    
        // Calculate startDate and endDate based on the provided monthfilter
        $startDate = date('Y-m-01', strtotime($monthfilter));
        $endDate = date('Y-m-t', strtotime($monthfilter)); // Automatically calculates the last day of the filtered month
    
        $billDate = " AND DATE(Billing.date) >= '$startDate' AND DATE(Billing.date) <= '$endDate'";
    
        // var_dump($billDate); // Uncomment for debugging purposes
    }
    

    $groupBy = '';

    if (isset($this->request->query['groupBy'])) {

      if ($this->request->query['groupBy'] == 'metered_sales') {

        $groupBy = "metered_sales"; 

      }else if($this->request->query['groupBy'] == 'barangay'){

        $groupBy = "barangay"; 

      }

    } 

    if($groupBy == 'metered_sales'){

      $classification = $this->Classification->find("all", array("

        'conditions' => array(
        
          'Classification.visible' => true

        )

      "));

    }else if($groupBy == 'barangay'){

      $zone = $this->Zone->find("all", array("

        'conditions' => array(
        
          'Zone.visible' => true

        )

      "));

    }

    $tmp_meter_size = Set::extract('{}.MeterSize',$this->MeterSize->find("all", array("

      'conditions' => array(
      
        'MeterSize.visible' => true

      )

    ")));

    $payments = array();

    $total_consumption = 0;

    $total_meter_amount = 0;

    $total_meter_no = 0;

    $total_penalty_amount = 0;

    $total_penalty_no = 0;

    $temp_grand_total = 0;

    $grand_total = 0;

    $totals = array();


    $total_consumptionBarangay = 0;

    $total_meter_amountBarangay = 0;

    $total_meter_noBarangay = 0;

    $total_penalty_amountBarangay = 0;

    $total_penalty_noBarangay = 0;

    $temp_grand_totalBarangay = 0;

    $grand_totalBarangay = 0;

    $totalsBarangay = array();

    if($groupBy == 'metered_sales'){

      foreach ($classification as $key => $datas) {

        $data = array();

        $classificationId = $datas['Classification']['id'];

        foreach ($tmp_meter_size as $key => $value) {

          $meterId = $value['id'];
          
          $consumption =  $this->Billing->query("

            SELECT

              IFNULL(SUM(Billing.current_consumption),0) as total

            FROM

              billings as Billing LEFT JOIN

              consumers as Consumer ON Consumer.id = Billing.consumer_id LEFT JOIN

              meter_sizes as MeterSize ON MeterSize.id = Consumer.meter_size_id LEFT JOIN

              classifications as Classification ON Classification.id = Consumer.classification_id

            WHERE

              Billing.visible = true $billDate AND

              Consumer.visible = true AND

              Classification.id = '$classificationId' AND

              MeterSize.id = '$meterId'

          ");

          $meteredSales =  $this->Collection->query("

            SELECT

              IFNULL(SUM(CollectionSub.total),0) as total,

              count(CollectionSub.total) as m_no

            FROM

              consumers as Consumer LEFT JOIN

              billings as Billing ON Billing.consumer_id = Consumer.id LEFT JOIN

              collection_subs as CollectionSub ON CollectionSub.billing_id = Billing.id LEFT JOIN

              meter_sizes as MeterSize ON MeterSize.id = Consumer.meter_size_id LEFT JOIN

              classifications as Classification ON Classification.id = Consumer.classification_id

            WHERE

              Consumer.visible = true $billDate AND

              Billing.visible = true AND

              Classification.id = '$classificationId' AND

              MeterSize.id = '$meterId'

          ");

          $penalty_charges =  $this->Collection->query("

            SELECT

              IFNULL(SUM(Billing.penalty),0) as total,

              count(Billing.penalty) as p_no

            FROM

              billings as Billing LEFT JOIN

              consumers as Consumer ON Consumer.id = Billing.consumer_id LEFT JOIN

              meter_sizes as MeterSize ON MeterSize.id = Consumer.meter_size_id LEFT JOIN

              classifications as Classification ON Classification.id = Consumer.classification_id

            WHERE

              Billing.visible = true $billDate AND

              Billing.penalty <> 0.00 AND

              Consumer.visible = true AND

              Classification.id = '$classificationId' AND

              MeterSize.id = '$meterId'

          ");
   
          $meterSize = Set::extract('{}.MeterSize',$this->MeterSize->find("all", array("

            'conditions' => array(
            
              'MeterSize.visible' => true,

              'MeterSize.id' => $meterId

            )

          ")));

          $total_consumption += $consumption[0][0]['total'];

          $total_meter_amount += $meteredSales[0][0]['total'];

          $total_meter_no += $meteredSales[0][0]['m_no'];

          $total_penalty_amount += $penalty_charges[0][0]['total'];

          $total_penalty_no += $penalty_charges[0][0]['p_no'];

          $temp_grand_total = $meteredSales[0][0]['total'] + $penalty_charges[0][0]['total'];

          $grand_total += $temp_grand_total;

          $data[] = array(

            'consumption'       => $consumption[0][0]['total'],

            'size'              => $meterSize[$key]['size'],

            'meter_sale'        => $meteredSales[0][0]['total'],

            'm_no'              => $meteredSales[0][0]['m_no'],

            'penalty_charges'   => $penalty_charges[0][0]['total'],

            'p_no'              => $penalty_charges[0][0]['p_no'],

            'per_total'         => $meteredSales[0][0]['total'] + $penalty_charges[0][0]['total']

          );

        }

        $payments[] = array(

          'id'                => $datas['Classification']['id'],

          'classification'    => $datas['Classification']['description'],

          'description'       => $data,

        );

      }

      $totals[] = array(

        'total_consumption'      => $total_consumption,

        'total_meter_amount'    => $total_meter_amount,

        'total_meter_no'        => $total_meter_no,

        'total_penalty_amount'  => $total_penalty_amount,

        'total_penalty_no'      => $total_penalty_no,

        'grand_total'           => $grand_total

      );

    }elseif($groupBy == 'barangay'){

      foreach ($zone as $key => $datas) {

        $data = array();

        $zoneId = $datas['Zone']['id'];
          
        $consumption =  $this->Billing->query("

          SELECT

            IFNULL(SUM(Billing.current_consumption),0) as total

          FROM

            billings as Billing LEFT JOIN

            consumers as Consumer ON Consumer.id = Billing.consumer_id LEFT JOIN

            zones as Zone ON Zone.id = Consumer.zone_id

          WHERE

            Billing.visible = true $billDate AND

            Consumer.visible = true AND

            Zone.id = '$zoneId' 

        ");

        $meteredSales =  $this->Collection->query("

          SELECT

            IFNULL(SUM(CollectionSub.total),0) as total,

            count(CollectionSub.total) as m_no

          FROM

            consumers as Consumer LEFT JOIN

            billings as Billing ON Billing.consumer_id = Consumer.id LEFT JOIN

            collection_subs as CollectionSub ON CollectionSub.billing_id = Billing.id LEFT JOIN

            zones as Zone ON Zone.id = Consumer.zone_id

          WHERE

            Consumer.visible = true $billDate AND

            Billing.visible = true AND

            Zone.id = '$zoneId'

        ");

        $penalty_charges =  $this->Collection->query("

          SELECT

            IFNULL(SUM(Billing.penalty),0) as total,

            count(Billing.penalty) as p_no

          FROM

            billings as Billing LEFT JOIN

            consumers as Consumer ON Consumer.id = Billing.consumer_id LEFT JOIN

            zones as Zone ON Zone.id = Consumer.zone_id

          WHERE

            Billing.visible = true $billDate AND

            Billing.penalty <> 0.00 AND

            Consumer.visible = true AND

            Zone.id = '$zoneId' 

        ");

        $total_consumptionBarangay += $consumption[0][0]['total'];

        $total_meter_amountBarangay += $meteredSales[0][0]['total'];

        $total_meter_noBarangay += $meteredSales[0][0]['m_no'];

        $total_penalty_amountBarangay += $penalty_charges[0][0]['total'];

        $total_penalty_noBarangay += $penalty_charges[0][0]['p_no'];

        $temp_grand_totalBarangay = $meteredSales[0][0]['total'] + $penalty_charges[0][0]['total'];

        $grand_totalBarangay += $temp_grand_totalBarangay;

        $payments[] = array(

          'id'                => $datas['Zone']['id'],

          'classification'    => $datas['Zone']['code'].' - '.$datas['Zone']['description'],

          'consumption'       => $consumption[0][0]['total'],

          'meter_sale'        => $meteredSales[0][0]['total'],

          'm_no'              => $meteredSales[0][0]['m_no'],

          'penalty_charges'   => $penalty_charges[0][0]['total'],

          'p_no'              => $penalty_charges[0][0]['p_no'],

          'per_total'         => $meteredSales[0][0]['total'] + $penalty_charges[0][0]['total']

        );

      }

      $totalsBarangay[] = array(

        'total_consumption'      => $total_consumptionBarangay,

        'total_meter_amount'    => $total_meter_amountBarangay,

        'total_meter_no'        => $total_meter_noBarangay,

        'total_penalty_amount'  => $total_penalty_amountBarangay,

        'total_penalty_no'      => $total_penalty_noBarangay,

        'grand_total'           => $grand_totalBarangay

      );

    }

    $response = array(

      'ok'                => true,

      'data'              => $payments,

      'totals'            => $totals,

      'totalsBarangay'    => $totalsBarangay,

      'header'            => $header,

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function api_summary_service_connection() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->loadModel('Report');

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $today = date('Y-m-d');

    $registrationDate = "AND DATE(Consumer.registration_date) <= '$today'";

    if (isset($this->request->query['date'])) {

      $date = date('Y-m-d', strtotime($this->request->query['date']));

      $registrationDate = "AND Consumer.registration_date <= '$date'"; 

    }  

    if (isset($this->request->query['startDate'])) {

      $start = $this->request->query['startDate']; 

      $end = $this->request->query['endDate'];

      $registrationDate = " AND DATE(Consumer.registration_date) <= '$end'";

    }

    $conditions['groupBy'] = '';

    if (isset($this->request->query['groupBy'])) {

      if ($this->request->query['groupBy'] == 'zone') {

        $conditions['groupBy'] = "zone"; 

      }else if($this->request->query['groupBy'] == 'classification'){

        $conditions['groupBy'] = "classification"; 

      }

    } 

    $this->paginate = array('Report' => array(

      'limit' => 25,

      'page' => $page,

      'extra'  => array(

        'conditions' => $conditions,

        'type' => 'summary-service-connection'

      )

    ));

    $tmpData = $this->paginate('Report');

    $payments = array();

    $totalConcessionaireZone = 0;

    $totalConcessionaireClassification = 0;

    $totalBalanceZone = 0;

    $totalBalanceClassification = 0;

    $countZone = 0;

    $countClassification = 0;

    if(!empty($tmpData)){

      foreach ($tmpData as $datas) {

        if($conditions['groupBy'] == "zone"){

          $countZone++;

          $zoneId = $datas['Report']['id'];

          $number_of_concessionaire = $this->Consumer->query("

            SELECT 

              count(*) as total

            FROM

              consumers as Consumer LEFT JOIN

              billings as Billing ON Billing.consumer_id = Consumer.id

            WHERE 

              Consumer.visible = true $registrationDate AND

              Consumer.zone_id = '$zoneId' AND

              (Billing.paid = 0  OR Billing.paid = 1)

          ");

          $balance = $this->Billing->query("

            SELECT 

              IFNULL(SUM(Billing.current_due),0) as balance

            FROM

              consumers as Consumer LEFT JOIN

              billings as Billing ON Billing.consumer_id = Consumer.id

            WHERE 

              Consumer.visible = true $registrationDate AND

              Consumer.zone_id = '$zoneId' AND

              (Billing.paid = 0  OR Billing.paid = 1)

          ");

          $totalConcessionaireZone += $number_of_concessionaire[0][0]['total'];

          $totalBalanceZone += $balance[0][0]['balance'];

        }elseif($conditions['groupBy'] == "classification"){

          $countClassification++;

          $classificationId = $datas['Report']['id'];

          $number_of_concessionaire = $this->Consumer->query("

            SELECT 

              count(*) as total

            FROM

              consumers as Consumer LEFT JOIN

              billings as Billing ON Billing.consumer_id = Consumer.id

            WHERE 

              Consumer.visible = true $registrationDate AND

              Consumer.classification_id = '$classificationId' AND

              (Billing.paid = 0  OR Billing.paid = 1)

          ");

          $balance = $this->Billing->query("

            SELECT 

              IFNULL(SUM(Billing.current_due),0) as balance

            FROM

              consumers as Consumer LEFT JOIN

              billings as Billing ON Billing.consumer_id = Consumer.id

            WHERE 

              Consumer.visible = true $registrationDate AND

              Consumer.classification_id = '$classificationId' AND

              (Billing.paid = 0  OR Billing.paid = 1)

          ");

          $totalConcessionaireClassification += $number_of_concessionaire[0][0]['total'];

          $totalBalanceClassification += $balance[0][0]['balance'];

        }



        $payments[] = array(

          'id'                               => $datas['Report']['id'],

          'groupBy'                          => $datas['Report']['groupBy'],

          'number_of_concessionaire'         => $number_of_concessionaire[0][0]['total'],

          'balance'                          => $balance[0][0]['balance'],

        );

      }

    }

    $response = array(

      'ok'         => true,

      'data'       => $payments,

      'countZone'  => $countZone,

      'countClassification' => $countClassification,

      'totalConcessionaireClassification' => $totalConcessionaireClassification,

      'totalConcessionaireZone' => $totalConcessionaireZone,

      'totalBalanceClassification' => $totalBalanceClassification,

      'totalBalanceZone' => $totalBalanceZone,

      'paginator'  => $this->request->params['paging']['Report']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function api_summary_service_connection_data() {

    $page = isset($this->request->query['page'])? $this->request->query['page'] : 1;

    $this->loadModel('Report');

    $conditions = array();

    $conditions['search'] = '';

    if (isset($this->request->query['search'])){

      $search = $this->request->query['search'];

      $conditions['search'] = $search;

    }

    $startDate = date('Y-m') . '-01';
$endDate = date('Y-m-t'); // Automatically gets the last day of the current month

$billDate = " AND DATE(Consumer.registration_date) >= '$startDate' AND DATE(Consumer.registration_date) <= '$endDate'";

if (isset($this->request->query['monthfilter'])) {
    $monthfilter = $this->request->query['monthfilter'];

    // Dynamically calculate start and end dates for the given monthfilter
    $startDate = date('Y-m-01', strtotime($monthfilter));
    $endDate = date('Y-m-t', strtotime($monthfilter)); // Correctly calculates the last day of the given month

    $billDate = " AND DATE(Consumer.registration_date) >= '$startDate' AND DATE(Consumer.registration_date) <= '$endDate'";
}


    $this->paginate = array('Report' => array(

      'limit' => 25,

      'page' => $page,

      'extra'  => array(

        'conditions' => $conditions,

        'type' => 'summary-service-connection-data'

      )

    ));

    $classification = $this->Classification->find("all", array(

      'conditions' => array(

        'Classification.visible' => true

      )

    ));

    $tmpData = $this->paginate('Report');

    $payments = array();

    $totalConcessionaire = array();

    $overAllTotal = array();

    $total_perClassification_array = array();

    if(!empty($tmpData)){

      foreach ($tmpData as $index => $datas) {

        $classifications = array();

        $zoneId = $datas['Report']['id'];

        $perZone = array();

        $total_perClassification = array();

        foreach ($classification as $key => $value) {

          $classificationId = $value['Classification']['id'];
      
          $classifications[] = array(

            'classification' => $value['Classification']['description']

          );

          $number_of_concessionaire = $this->Consumer->query("

            SELECT 

              count(*) as total

            FROM

              consumers as Consumer

            WHERE 

              Consumer.visible = true $billDate AND

              Consumer.classification_id = '$classificationId' AND

              Consumer.zone_id = '$zoneId'

          ");

          $total_number_of_concessionaire = $this->Consumer->query("

            SELECT 

              count(*) as total

            FROM

              consumers as Consumer 

            WHERE 

              Consumer.visible = true $billDate AND

              Consumer.classification_id = '$classificationId' 

          ");

          $perZone[] = array(

            'number_of_concessionaire'         => $number_of_concessionaire[0][0]['total']

          );

          $total_perClassification[] = array(

            'total_number_of_concessionaire'         => $total_number_of_concessionaire[0][0]['total']

          );

          $totalConcessionaire[$key] = $number_of_concessionaire[0][0]['total'];

        }

        $overAllTotal[$index] = array_sum($totalConcessionaire);

        $payments[] = array(

          'id'                               => $datas['Report']['id'],

          'zone'                             => $datas['Report']['code'].' - '.$datas['Report']['description'],

          'number_of_concessionaire'         => $perZone,

          'totalConcessionaire'              => array_sum($totalConcessionaire)

        );

      }

      $total_perClassification_array[] = array(

        'total_perClassification'           => $total_perClassification

      );

    }

    $response = array(

      'ok'         => true,

      'data'       => $payments,

      'classifications' => $classifications,

      'overAllTotal'  => array_sum($overAllTotal),

      'total_perClassification' => $total_perClassification_array,

      'paginator'  => $this->request->params['paging']['Report']

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

  public function api_monthly_consumption_pattern() {

    $startDate = date('Y-m') . '-01';
    $endDate = date('Y-m-t'); // Automatically determines the last day of the current month
    
    $billDate = " AND DATE(Billing.date) >= '$startDate' AND DATE(Billing.date) <= '$endDate'";
    
    if (isset($this->request->query['monthfilter'])) {
        $monthfilter = $this->request->query['monthfilter'];
    
        // Calculate startDate and endDate based on the provided monthfilter
        $startDate = date('Y-m-01', strtotime($monthfilter));
        $endDate = date('Y-m-t', strtotime($monthfilter)); // Automatically determines the last day of the given month
    
        $billDate = " AND DATE(Billing.date) >= '$startDate' AND DATE(Billing.date) <= '$endDate'";
    }
    

    $classification = $this->Classification->query("

      SELECT 

        Classification.*

      FROM

        classifications as Classification

      WHERE

        Classification.visible = true

    ");

    $tmp_meter_size = Set::extract('{}.MeterSize',$this->MeterSize->find("all", array("

      'conditions' => array(
      
        'MeterSize.visible' => true

      )

    ")));

    $total_first = 0;

    $total_second = 0;

    $total_third = 0;

    $total_fourth = 0;

    $total_fifth = 0;

    $total_sixth = 0;

    $tmp_grand_total = 0;

    $grand_total = 0;

    $totals = array();

    $meterSize = array();

    $payments = array();

    $counter = 0;

    $counter_array = array();

    foreach ($classification as $key => $datas) {

      $data = array();

      $classification = $datas['Classification']['description'];

      $classificationId = $datas['Classification']['id'];

      foreach ($tmp_meter_size as $key => $value) {

        $meterId = $value['id'];

        $size = $value['size'];

        $consumption =  $this->Billing->query("

          SELECT

            count(*) as no

          FROM

            billings as Billing LEFT JOIN

            consumers as Consumer ON Consumer.id = Billing.consumer_id LEFT JOIN

            meter_sizes as MeterSize ON MeterSize.id = Consumer.meter_size_id LEFT JOIN

            classifications as Classification ON Classification.id = Consumer.classification_id

          WHERE

            Billing.visible = true $billDate AND

            Consumer.visible = true AND

            Classification.id = '$classificationId' AND

            MeterSize.id = '$meterId'

        ");

        $first =  $this->Billing->query("

          SELECT

            count(*) as no

          FROM

            billings as Billing LEFT JOIN

            consumers as Consumer ON Consumer.id = Billing.consumer_id LEFT JOIN

            meter_sizes as MeterSize ON MeterSize.id = Consumer.meter_size_id LEFT JOIN

            classifications as Classification ON Classification.id = Consumer.classification_id

          WHERE

            Billing.visible = true $billDate AND

            Billing.current_consumption >= 0 AND

            Billing.current_consumption <= 10 AND

            Consumer.visible = true AND

            Classification.id = '$classificationId' AND

            MeterSize.id = '$meterId'

        ");

        $second =  $this->Billing->query("

          SELECT

            count(*) as no

          FROM

            billings as Billing LEFT JOIN

            consumers as Consumer ON Consumer.id = Billing.consumer_id LEFT JOIN

            meter_sizes as MeterSize ON MeterSize.id = Consumer.meter_size_id LEFT JOIN

            classifications as Classification ON Classification.id = Consumer.classification_id

          WHERE

            Billing.visible = true $billDate AND

            Billing.current_consumption >= 11 AND

            Billing.current_consumption <= 20 AND

            Consumer.visible = true AND

            Classification.id = '$classificationId' AND

            MeterSize.id = '$meterId'

        ");

        $third =  $this->Billing->query("

          SELECT

            count(*) as no

          FROM

            billings as Billing LEFT JOIN

            consumers as Consumer ON Consumer.id = Billing.consumer_id LEFT JOIN

            meter_sizes as MeterSize ON MeterSize.id = Consumer.meter_size_id LEFT JOIN

            classifications as Classification ON Classification.id = Consumer.classification_id

          WHERE

            Billing.visible = true $billDate AND

            Billing.current_consumption >= 21 AND

            Billing.current_consumption <= 30 AND

            Consumer.visible = true AND

            Classification.id = '$classificationId' AND

            MeterSize.id = '$meterId'

        ");

        $fourth =  $this->Billing->query("

          SELECT

            count(*) as no

          FROM

            billings as Billing LEFT JOIN

            consumers as Consumer ON Consumer.id = Billing.consumer_id LEFT JOIN

            meter_sizes as MeterSize ON MeterSize.id = Consumer.meter_size_id LEFT JOIN

            classifications as Classification ON Classification.id = Consumer.classification_id

          WHERE

            Billing.visible = true $billDate AND

            Billing.current_consumption >= 31 AND

            Billing.current_consumption <= 40 AND

            Consumer.visible = true AND

            Classification.id = '$classificationId' AND

            MeterSize.id = '$meterId'

        ");

        $fifth =  $this->Billing->query("

          SELECT

            count(*) as no

          FROM

            billings as Billing LEFT JOIN

            consumers as Consumer ON Consumer.id = Billing.consumer_id LEFT JOIN

            meter_sizes as MeterSize ON MeterSize.id = Consumer.meter_size_id LEFT JOIN

            classifications as Classification ON Classification.id = Consumer.classification_id

          WHERE

            Billing.visible = true $billDate AND

            Billing.current_consumption >= 41 AND

            Billing.current_consumption <= 50 AND

            Consumer.visible = true AND

            Classification.id = '$classificationId' AND

            MeterSize.id = '$meterId'

        ");

        $sixth =  $this->Billing->query("

          SELECT

            count(*) as no

          FROM

            billings as Billing LEFT JOIN

            consumers as Consumer ON Consumer.id = Billing.consumer_id LEFT JOIN

            meter_sizes as MeterSize ON MeterSize.id = Consumer.meter_size_id LEFT JOIN

            classifications as Classification ON Classification.id = Consumer.classification_id

          WHERE

            Billing.visible = true $billDate AND

            Billing.current_consumption >= 51 AND

            Consumer.visible = true AND

            Classification.id = '$classificationId' AND

            MeterSize.id = '$meterId'

        ");

        $meterSize = Set::extract('{}.MeterSize',$this->MeterSize->find("all", array("

          'conditions' => array(
          
            'MeterSize.visible' => true,

            'MeterSize.id' => $meterId

          )

        ")));

        $total_first  += $first[0][0]['no'];

        $total_second += $second[0][0]['no'];

        $total_third  += $third[0][0]['no'];

        $total_fourth += $fourth[0][0]['no'];

        $total_fifth  += $fifth[0][0]['no'];

        $total_sixth  += $sixth[0][0]['no'];

        $tmp_grand_total = $first[0][0]['no'] + $second[0][0]['no'] + $third[0][0]['no'] + $fourth[0][0]['no'] + $fifth[0][0]['no'] + $sixth[0][0]['no'];

        $grand_total  += $tmp_grand_total;

        $data[] = array(

          'consumption'       => $consumption[0][0]['no'],

          'size'              => $meterSize[$key]['size'],

          'first'             => $first[0][0]['no'],

          'second'            => $second[0][0]['no'],

          'third'             => $third[0][0]['no'],

          'fourth'            => $fourth[0][0]['no'],

          'fifth'             => $fifth[0][0]['no'],

          'sixth'             => $sixth[0][0]['no'],

          'per_total'         => $first[0][0]['no'] + $second[0][0]['no'] + $third[0][0]['no'] + $fourth[0][0]['no'] + $fifth[0][0]['no'] + $sixth[0][0]['no']

        );

        $counter_array[$counter] = ($first[0][0]['no'] + $second[0][0]['no'] + $third[0][0]['no'] + $fourth[0][0]['no'] + $fifth[0][0]['no'] + $sixth[0][0]['no']);

        $counter++;

      }

      $payments[] = array(

        'id'             => $datas['Classification']['id'],

        'classification' => $datas['Classification']['description'],

        'description'    => $data,

      );

    }

    $total_percent = 0;

    for($c = 0 ; $c < $counter; $c++){

      if($counter_array[$c] != 0){

        $total_percent += ($counter_array[$c] / $grand_total) * 100;

      }

    }

    $totals[] = array(

      'total_first'   => $total_first,

      'total_second'  => $total_second,

      'total_third'   => $total_third,

      'total_fourth'  => $total_fourth,

      'total_fifth'   => $total_fifth,

      'total_sixth'   => $total_sixth,

      'grand_total'   => $grand_total,

    );

    $response = array(

      'ok'             => true,

      'data'           => $payments,

      'totals'         => $totals,

      'total_percent'  => $total_percent

    );

    $this->set(array(

      'response'   => @$response,

      '_serialize' => 'response'

    ));

  }

}