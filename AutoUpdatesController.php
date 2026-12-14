<?php

class AutoUpdatesController extends AppController {

  public $layout = null;

  public $uses = array(
    'AutoUpdateLog',
    'ClientManagement',
    'AutoUpdateHistory',
  );

  public function beforeFilter() {
    parent::beforeFilter();
    $this->RequestHandler->ext = 'json';
  }

  /**
   * Serves the checkbox monitoring grid: a list of weeks (for the
   * W1..W5 column headers) and a list of clients (from
   * client_managements), each with a map of { 'YYYY-MM-DD': 0|1 }
   * for is_done and a map of { 'YYYY-MM-DD': 'text' } for remarks,
   * for the requested month.
   *
   * GET /auto_updates?month=9&year=2026
   */
  public function index() {

    $month = isset($this->request->query['month']) ? (int) $this->request->query['month'] : (int) date('n');
    $year  = isset($this->request->query['year'])  ? (int) $this->request->query['year']  : (int) date('Y');

    $weeks = $this->buildCalendarWeeks($month, $year);

    $clientRows = $this->ClientManagement->find('all', array(
      'recursive'  => -1,
      'conditions' => array('ClientManagement.visible' => true, 'ClientManagement.contract_type' => 'RETAINER'),
      'order'      => array('ClientManagement.client_name' => 'ASC')
    ));

    $logs = $this->AutoUpdateLog->find('all', array(
      'conditions' => array(
        'MONTH(AutoUpdateLog.update_date)' => $month,
        'YEAR(AutoUpdateLog.update_date)'  => $year
      )
    ));

    $logMap = array();
    $remarksMap = array();

    foreach ($logs as $log) {

      $clientId = $log['AutoUpdateLog']['client_id'];
      $date     = $log['AutoUpdateLog']['update_date'];

      $logMap[$clientId][$date] = (int) $log['AutoUpdateLog']['is_done'];

      if (!empty($log['AutoUpdateLog']['remarks'])) {
        $remarksMap[$clientId][$date] = $log['AutoUpdateLog']['remarks'];
      }

    }

    $clients = array();

    foreach ($clientRows as $row) {

      $clientId = $row['ClientManagement']['id'];

      $clients[] = array(
        'id'            => $clientId,
        'client_name'   => $row['ClientManagement']['client_name'],
        'active_status' => (int) $row['ClientManagement']['active_status'],
        'logs'          => isset($logMap[$clientId]) ? $logMap[$clientId] : new stdClass(),
        'remarks'       => isset($remarksMap[$clientId]) ? $remarksMap[$clientId] : new stdClass()
      );

    }

    $response = array(
      'ok'      => true,
      'weeks'   => $weeks,
      'clients' => $clients
    );

    $this->set(array(
      'response'   => $response,
      '_serialize' => 'response'
    ));

  }

  /**
   * Serves the Dashboard tab data for a given year: an overall
   * monthly bar-chart series, client-count summary (active/inactive
   * from client_managements.active_status), and a per-client
   * monthly percentage breakdown (checked days / working days).
   *
   * GET /auto_updates/dashboard?year=2026
   */
  public function api_dashboard() {

    $year = isset($this->request->query['year']) ? (int) $this->request->query['year'] : (int) date('Y');

    $clientRows = $this->ClientManagement->find('all', array(
      'recursive'  => -1,
      'conditions' => array('ClientManagement.visible' => true, 'ClientManagement.contract_type' => 'RETAINER'),
      'order'      => array('ClientManagement.client_name' => 'ASC')
    ));

    $logs = $this->AutoUpdateLog->find('all', array(
      'conditions' => array(
        'YEAR(AutoUpdateLog.update_date)' => $year,
        'AutoUpdateLog.is_done'           => 1
      )
    ));

    // doneMap[clientId][month] = count of checked (working) days
    $doneMap = array();

    foreach ($logs as $log) {

      $clientId = $log['AutoUpdateLog']['client_id'];
      $month    = (int) date('n', strtotime($log['AutoUpdateLog']['update_date']));

      if (!isset($doneMap[$clientId])) {
        $doneMap[$clientId] = array_fill(1, 12, 0);
      }

      $doneMap[$clientId][$month]++;

    }

    $workingDaysByMonth = array();
    for ($m = 1; $m <= 12; $m++) {
      $workingDaysByMonth[$m] = $this->countWorkingDays($m, $year);
    }

    $monthLabels = array(
      'January','February','March','April','May','June',
      'July','August','September','October','November','December'
    );

    $clients = array();
    $activeCount = 0;
    $inactiveCount = 0;

    foreach ($clientRows as $row) {

      $clientId     = $row['ClientManagement']['id'];
      $activeStatus = (int) $row['ClientManagement']['active_status'];

      if ($activeStatus) {
        $activeCount++;
      } else {
        $inactiveCount++;
      }

      $monthly = array();

      for ($m = 1; $m <= 12; $m++) {

        $workingDays = $workingDaysByMonth[$m];
        $done = isset($doneMap[$clientId][$m]) ? $doneMap[$clientId][$m] : 0;
        $percent = $workingDays > 0 ? (int) round(($done / $workingDays) * 100) : 0;

        $monthly[] = array(
          'month'   => $m,
          'label'   => $monthLabels[$m - 1],
          'percent' => $percent
        );

      }

      $clients[] = array(
        'id'            => $clientId,
        'client_name'   => $row['ClientManagement']['client_name'],
        'active_status' => $activeStatus,
        'monthly'       => $monthly
      );

    }

    // Overall bar chart: total checked days / total possible
    // (working days x number of clients) for each month.
    $totalClients = count($clientRows);
    $overallMonthly = array();

    for ($m = 1; $m <= 12; $m++) {

      $workingDays = $workingDaysByMonth[$m];
      $possible = $workingDays * $totalClients;

      $doneTotal = 0;
      foreach ($doneMap as $clientId => $months) {
        $doneTotal += isset($months[$m]) ? $months[$m] : 0;
      }

      $percent = $possible > 0 ? (int) round(($doneTotal / $possible) * 100) : 0;

      $overallMonthly[] = array(
        'month'   => $m,
        'label'   => $monthLabels[$m - 1],
        'percent' => $percent
      );

    }

    $response = array(
      'ok'      => true,
      'year'    => $year,
      'summary' => array(
        'total_clients' => $totalClients,
        'active'        => $activeCount,
        'inactive'      => $inactiveCount
      ),
      'overall_monthly' => $overallMonthly,
      'clients'         => $clients
    );

    $this->set(array(
      'response'   => $response,
      '_serialize' => 'response'
    ));

  }

  /**
   * Builds a sequential array of weeks for the given month, each an
   * array of { date: 'YYYY-MM-DD', day: 'M' } entries. This drives
   * both the W1..W5 colspans and the day-letter row in the grid.
   */
  private function buildCalendarWeeks($month, $year) {

    $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);

    $weeksByIso = array();

    for ($d = 1; $d <= $daysInMonth; $d++) {

      $date = sprintf('%04d-%02d-%02d', $year, $month, $d);
      $isoWeek = (int) date('W', strtotime($date));

      $weeksByIso[$isoWeek][] = array(
        'date' => $date,
        'day'  => substr(date('D', strtotime($date)), 0, 1) // M/T/W/T/F/S/S
      );

    }

    return array_values($weeksByIso);

  }

  /**
   * Counts Mon-Fri days in the given month/year (no holiday calendar).
   */
  private function countWorkingDays($month, $year) {

    $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);
    $count = 0;

    for ($d = 1; $d <= $daysInMonth; $d++) {

      $dow = (int) date('N', mktime(0, 0, 0, $month, $d, $year)); // 1=Mon ... 7=Sun

      if ($dow < 6) {
        $count++;
      }

    }

    return $count;

  }

  /**
   * Saves a single checkbox toggle: one client_management row, one
   * date, done or not, plus an optional remarks string.
   *
   * POST /auto_updates/toggle  { client_id, date, is_done, remarks }
   */
  // public function api_toggle() {

  //   $clientId = @$this->request->data['client_id'];
  //   $date     = @$this->request->data['date'];
  //   $isDone   = (int) @$this->request->data['is_done'];
  //   $remarks  = isset($this->request->data['remarks']) ? trim($this->request->data['remarks']) : null;

  //   if (empty($clientId) || empty($date)) {

  //     $response = array(
  //       'ok'  => false,
  //       'msg' => 'client_id and date are required.'
  //     );

  //     $this->set(array(
  //       'response'   => $response,
  //       '_serialize' => 'response'
  //     ));
  //     return;

  //   }

  //   $existing = $this->AutoUpdateLog->find('first', array(
  //     'conditions' => array(
  //       'AutoUpdateLog.client_id'   => $clientId,
  //       'AutoUpdateLog.update_date' => $date
  //     )
  //   ));

  //   if (!empty($existing)) {

  //     $existing['AutoUpdateLog']['is_done'] = $isDone;
  //     $existing['AutoUpdateLog']['remarks'] = $remarks;
  //     $saved = $this->AutoUpdateLog->save($existing);

  //   } else {

  //     $this->AutoUpdateLog->create();
  //     $saved = $this->AutoUpdateLog->save(array(
  //       'client_id'   => $clientId,
  //       'update_date' => $date,
  //       'is_done'     => $isDone,
  //       'remarks'     => $remarks,
  //       'user_id'     => $this->Session->read('Auth.User.id')
  //     ));

  //   }

  //   // NEW: log only when the check mark actually changed
  //   if ($saved && $previousDone !== $isDone) {
  //     $this->AutoUpdateHistory->create();
  //     $this->AutoUpdateHistory->save(array(
  //       'client_id'   => $clientId,
  //       'update_date' => $date,
  //       'change_type' => $isDone ? 'MARK AS DONE' : 'REMOVE MARK',
  //       'remarks'     => $remarks,
  //       'user_id'     => $this->Session->read('Auth.User.id')
  //     ));
  //   }    

  //   $response = array(
  //     'ok'  => (bool) $saved,
  //     'msg' => $saved ? 'Saved.' : 'Could not save this update.'
  //   );

  //   $this->set(array(
  //     'response'   => $response,
  //     '_serialize' => 'response'
  //   ));

  // }

    public function api_toggle() {

    $clientId = @$this->request->data['client_id'];
    $date     = @$this->request->data['date'];
    $isDone   = (int) @$this->request->data['is_done'];
    $remarks  = isset($this->request->data['remarks']) ? trim($this->request->data['remarks']) : null;

    if (empty($clientId) || empty($date)) {

      $response = array(
        'ok'  => false,
        'msg' => 'client_id and date are required.'
      );

      $this->set(array(
        'response'   => $response,
        '_serialize' => 'response'
      ));
      return;

    }

    $existing = $this->AutoUpdateLog->find('first', array(
      'conditions' => array(
        'AutoUpdateLog.client_id'   => $clientId,
        'AutoUpdateLog.update_date' => $date
      )
    ));

    // MUST be here: before the if/else, outside any block
    $previousDone = !empty($existing) ? (int) $existing['AutoUpdateLog']['is_done'] : 0;

    if (!empty($existing)) {

      $existing['AutoUpdateLog']['is_done'] = $isDone;
      $existing['AutoUpdateLog']['remarks'] = $remarks;
      $saved = $this->AutoUpdateLog->save($existing);

    } else {

      $this->AutoUpdateLog->create();
      $saved = $this->AutoUpdateLog->save(array(
        'client_id'   => $clientId,
        'update_date' => $date,
        'is_done'     => $isDone,
        'remarks'     => $remarks,
        'user_id'     => $this->Session->read('Auth.User.id')
      ));

    }

    // Log only when the check mark actually changed
    if ($saved && $previousDone !== $isDone) {
      $this->AutoUpdateHistory->create();
      $this->AutoUpdateHistory->save(array(
        'client_id'   => $clientId,
        'update_date' => $date,
        'change_type' => $isDone ? 'MARK AS DONE' : 'REMOVE MARK',
        'remarks'     => $remarks,
        'user_id'     => $this->Session->read('Auth.User.id')
      ));
    }

    $response = array(
      'ok'  => (bool) $saved,
      'msg' => $saved ? 'Saved.' : 'Could not save this update.'
    );

    $this->set(array(
      'response'   => $response,
      '_serialize' => 'response'
    ));

  }

  /**
   * GET /auto_updates/print_report?month=9&year=2026&search=...
   * PDF of the monitoring grid (all clients, not just one page) plus a remarks list.
   */
  // public function print_report() {

  //   $month  = isset($this->request->query['month']) ? (int) $this->request->query['month'] : (int) date('n');
  //   $year   = isset($this->request->query['year'])  ? (int) $this->request->query['year']  : (int) date('Y');
  //   $search = isset($this->request->query['search']) ? trim($this->request->query['search']) : '';

  //   $monthLabel = strtoupper(date('F', mktime(0, 0, 0, $month, 1, $year)));

  //   $weeks = $this->buildCalendarWeeks($month, $year);
  //   $dates = array();
  //   foreach ($weeks as $w) {
  //     foreach ($w as $d) $dates[] = $d;
  //   }

  //   $conditions = array('ClientManagement.visible' => true, 'ClientManagement.contract_type' => 'RETAINER');
  //   if ($search !== '') {
  //     $conditions['ClientManagement.client_name LIKE'] = '%' . $search . '%';
  //   }
  //   $clientRows = $this->ClientManagement->find('all', array(
  //     'recursive'  => -1,
  //     'conditions' => $conditions,
  //     'order'      => array('ClientManagement.client_name' => 'ASC')
  //   ));

  //   $logs = $this->AutoUpdateLog->find('all', array(
  //     'conditions' => array(
  //       'MONTH(AutoUpdateLog.update_date)' => $month,
  //       'YEAR(AutoUpdateLog.update_date)'  => $year
  //     )
  //   ));

  //   $done = array();
  //   $remarks = array();   // [clientId][date] => text
  //   foreach ($logs as $log) {
  //     $cid = $log['AutoUpdateLog']['client_id'];
  //     $dt  = $log['AutoUpdateLog']['update_date'];
  //     $done[$cid][$dt] = (int) $log['AutoUpdateLog']['is_done'];
  //     if (!empty($log['AutoUpdateLog']['remarks'])) {
  //       $remarks[$cid][$dt] = $log['AutoUpdateLog']['remarks'];
  //     }
  //   }

  //   // Keep the calendar within the landscape folio letterhead's printable width.
  //   $nameW = 55;
  //   $n     = max(1, count($dates));

  //   require("wordwrap.php");   // same line and path as your other print controllers
  //   $pdf = new ConductPDF();
  //   $pdf->letterhead = true;
  //   $pdf->footerSystem = true;
  //   $pdf->SetMargins(13, 10, 13);
  //   $pdf->AliasNbPages();
  //   $dayW = min(8, floor((max($pdf->folio) - 2 * $pdf->letterMargin - $nameW) / $n));

  //   // 3-row header: client name | W1..Wn groups | day numbers | day letters
  //   $drawHeader = function () use ($pdf, $weeks, $dates, $nameW, $dayW) {
  //     $pdf->SetFont("Times", 'B', 12);
  //     $pdf->SetFillColor(217, 234, 211);
  //     $x = $pdf->GetX();
  //     $y = $pdf->GetY();

  //     $pdf->Rect($x, $y, $nameW, 18, 'DF');
  //     $pdf->SetXY($x, $y + 6);
  //     $pdf->Cell($nameW, 6, 'CLIENT NAME', 0, 0, 'C');

  //     $cx = $x + $nameW;
  //     foreach ($weeks as $i => $w) {
  //       $ww = count($w) * $dayW;
  //       $pdf->SetXY($cx, $y);
  //       $pdf->Cell($ww, 6, 'W' . ($i + 1), 1, 0, 'C', 1);
  //       $cx += $ww;
  //     }

  //     $cx = $x + $nameW;
  //     foreach ($dates as $d) {
  //       $pdf->SetXY($cx, $y + 6);
  //       $pdf->Cell($dayW, 6, (int) substr($d['date'], 8, 2), 1, 0, 'C', 1);
  //       $pdf->SetXY($cx, $y + 12);
  //       $pdf->Cell($dayW, 6, $d['day'], 1, 0, 'C', 1);
  //       $cx += $dayW;
  //     }
  //     $pdf->SetXY($x, $y + 18);
  //   };

  //   $pdf->bodyHeaderFn = function ($pdf) use ($monthLabel, $year, $drawHeader) {
  //     $pdf->SetFont("Times", 'B', 14);
  //     $pdf->Cell(0, 6, 'AUTO UPDATE MONITORING', 0, 1, 'C');
  //     $pdf->Ln(2);
  //     $pdf->SetFont("Times", 'B', 14);
  //     $pdf->Cell(0, 6, $monthLabel . ' ' . $year, 0, 1, 'C');
  //     $pdf->Ln(3);
  //     $drawHeader();
  //   };

  //   $pdf->AddPage("L");
  //   $pdf->SetFont("Times", '', 12);
  //   $pdf->SetFillColor(230, 230, 230);   // weekend shading

  //   if (!empty($clientRows)) {
  //     foreach ($clientRows as $row) {

  //       if ($pdf->GetY() + 8 > $pdf->pageBreakAt()) {
  //         $pdf->AddPage("L");
  //         $pdf->SetFont("Times", '', 12);
  //         $pdf->SetFillColor(230, 230, 230);
  //       }

  //       $cid = $row['ClientManagement']['id'];
  //       $pdf->Cell($nameW, 8, substr(strtoupper($row['ClientManagement']['client_name']), 0, 40), 1, 0, 'L');
  //       foreach ($dates as $d) {
  //         $mark    = !empty($done[$cid][$d['date']]) ? 'X' : '';
  //         $weekend = ($d['day'] === 'S') ? 1 : 0;   // S = Saturday or Sunday
  //         $pdf->Cell($dayW, 8, $mark, 1, 0, 'C', $weekend);
  //       }
  //       $pdf->Ln();
  //     }
  //   } else {
  //     $pdf->Cell(0, 5, 'No data available.', 1, 1, 'C');
  //   }

  //   $pdf->Ln(3);
  //   $pdf->SetFont("Times", 'I', 12);
  //   $pdf->Cell(0, 6, 'X = update done. Shaded columns are Saturdays and Sundays.', 0, 1, 'L');

  //   // remarks list (only entries that have remarks)
  //   $remarkLines = array();
  //   foreach ($clientRows as $row) {
  //     $cid = $row['ClientManagement']['id'];
  //     if (empty($remarks[$cid])) continue;
  //     ksort($remarks[$cid]);
  //     foreach ($remarks[$cid] as $dt => $text) {
  //       $remarkLines[] = array(
  //         strtoupper($row['ClientManagement']['client_name']),
  //         date('m/d/Y', strtotime($dt)),
  //         $text
  //       );
  //     }
  //   }

  //   if (!empty($remarkLines)) {
  //     $pdf->Ln(3);
  //     $pdf->SetFont("Times", 'B', 12);
  //     $pdf->Cell(0, 6, 'REMARKS', 0, 1, 'L');
  //     $pdf->SetFont("Times", 'B', 12);
  //     $pdf->SetFillColor(217, 234, 211);
  //     $remarkWidths = $pdf->fitWidths(array(70, 25, 182));
  //     $pdf->Cell($remarkWidths[0], 7, 'CLIENT NAME', 1, 0, 'C', 1);
  //     $pdf->Cell($remarkWidths[1], 7, 'DATE', 1, 0, 'C', 1);
  //     $pdf->Cell($remarkWidths[2], 7, 'REMARKS', 1, 0, 'C', 1);
  //     $pdf->Ln();
  //     $pdf->SetFont("Times", '', 12);
  //     $pdf->rowLineHeight = 6;
  //     $pdf->SetWidths($remarkWidths);
  //     $pdf->SetAligns(array('L', 'C', 'L'));
  //     foreach ($remarkLines as $line) {
  //       $pdf->Row2($line);
  //     }
  //   }

  //   $pdf->NameStamp($this->printedByName(), $this->printedByPosition());
  //   $pdf->output();
  //   exit();
  // }

  public function print_report() {

    $query = $this->request->query;
    foreach (array('month', 'year', 'generated_report_reference', 'preview_reference') as $field) {
      if (isset($query[$field]) && !is_scalar($query[$field])) {
        $this->response->statusCode(400);
        $this->autoRender = false;
        echo 'Invalid report filter.';
        return;
      }
    }
    $month  = isset($query['month']) ? (int) $query['month'] : (int) date('n');
    $year   = isset($query['year'])  ? (int) $query['year']  : (int) date('Y');
    if ($month < 1 || $month > 12 || $year < 1900 || $year > 9999) {
      $this->response->statusCode(400);
      $this->autoRender = false;
      echo 'Invalid report date.';
      return;
    }
    $reference = '';
    foreach (array('generated_report_reference', 'preview_reference') as $referenceField) {
      if (isset($query[$referenceField])
        && preg_match('/^[A-Z]{2}-[0-9]{5,}$/', (string)$query[$referenceField])) {
        $reference = (string)$query[$referenceField];
        break;
      }
    }
    $search = isset($this->request->query['search']) ? trim($this->request->query['search']) : '';

    $monthLabel = strtoupper(date('F', mktime(0, 0, 0, $month, 1, $year)));

    $weeks = $this->buildCalendarWeeks($month, $year);
    $dates = array();
    foreach ($weeks as $w) {
      foreach ($w as $d) $dates[] = $d;
    }

    $conditions = array('ClientManagement.visible' => true, 'ClientManagement.contract_type' => 'RETAINER');
    if ($search !== '') {
      $conditions['ClientManagement.client_name LIKE'] = '%' . $search . '%';
    }
    $clientRows = $this->ClientManagement->find('all', array(
      'recursive'  => -1,
      'conditions' => $conditions,
      'order'      => array('ClientManagement.client_name' => 'ASC')
    ));

    $logs = $this->AutoUpdateLog->find('all', array(
      'conditions' => array(
        'MONTH(AutoUpdateLog.update_date)' => $month,
        'YEAR(AutoUpdateLog.update_date)'  => $year
      )
    ));

    $done = array();
    foreach ($logs as $log) {
      $cid = $log['AutoUpdateLog']['client_id'];
      $dt  = $log['AutoUpdateLog']['update_date'];
      $done[$cid][$dt] = (int) $log['AutoUpdateLog']['is_done'];
    }

    // Keep the calendar within the landscape folio letterhead's printable width.
    $nameW = 55;
    $rowH  = 10;    // taller rows so a name can sit on two lines
    $lineH = 4.5;   // height of each name line
    $n     = max(1, count($dates));

    require("wordwrap.php");   // same line and path as your other print controllers
    $pdf = new ConductPDF();
    $pdf->letterhead = true;
    $pdf->footerSystem = true;
    $pdf->SetMargins(13, 10, 13);
    $pdf->AliasNbPages();
    $dayW = min(8, floor((max($pdf->folio) - 2 * $pdf->letterMargin - $nameW) / $n));

    // Split a name into at most 2 lines that fit $maxW (second line is trimmed if still too long)
    $wrapName = function ($pdf, $text, $maxW) {
      if ($pdf->GetStringWidth($text) <= $maxW) return array($text);

      $words = explode(' ', $text);
      $l1 = '';
      $i  = 0;
      for ($c = count($words); $i < $c; $i++) {
        $try = ($l1 === '') ? $words[$i] : $l1 . ' ' . $words[$i];
        if ($l1 !== '' && $pdf->GetStringWidth($try) > $maxW) break;
        $l1 = $try;
      }
      $l2 = trim(implode(' ', array_slice($words, $i)));

      while ($l1 !== '' && $pdf->GetStringWidth($l1) > $maxW) $l1 = substr($l1, 0, -1);
      while ($l2 !== '' && $pdf->GetStringWidth($l2) > $maxW) $l2 = substr($l2, 0, -1);

      return ($l2 === '') ? array($l1) : array($l1, $l2);
    };

    // 3-row header: client name | W1..Wn groups | day numbers | day letters
    $drawHeader = function () use ($pdf, $weeks, $dates, $nameW, $dayW) {
      $pdf->SetFont("Times", 'B', 12);
      $pdf->SetFillColor(217, 234, 211);
      $x = $pdf->GetX();
      $y = $pdf->GetY();

      $pdf->Rect($x, $y, $nameW, 18, 'DF');
      $pdf->SetXY($x, $y + 6);
      $pdf->Cell($nameW, 6, 'CLIENT NAME', 0, 0, 'C');

      $cx = $x + $nameW;
      foreach ($weeks as $i => $w) {
        $ww = count($w) * $dayW;
        $pdf->SetXY($cx, $y);
        $pdf->Cell($ww, 6, 'W' . ($i + 1), 1, 0, 'C', 1);
        $cx += $ww;
      }

      $cx = $x + $nameW;
      foreach ($dates as $d) {
        $pdf->SetXY($cx, $y + 6);
        $pdf->Cell($dayW, 6, (int) substr($d['date'], 8, 2), 1, 0, 'C', 1);
        $pdf->SetXY($cx, $y + 12);
        $pdf->Cell($dayW, 6, $d['day'], 1, 0, 'C', 1);
        $cx += $dayW;
      }
      $pdf->SetXY($x, $y + 18);
    };

  $pdf->bodyHeaderFn = function ($pdf) use ($monthLabel, $year, $drawHeader, $reference) {
    if ($reference !== '') {
      $x = $pdf->GetX();
      $y = $pdf->GetY();
      $refW = 70;
      $pdf->SetFont("Times", 'B', 8);
      $pdf->SetXY($pdf->GetPageWidth() - 13 - $refW, 12);
      $pdf->Cell($refW, 5, 'REF NO: ' . $reference, 0, 0, 'R');
      $pdf->SetXY($x, $y);   // restore position so the title lands where it did before
    }
    $pdf->SetFont("Times", 'B', 14);
    $pdf->Cell(0, 6, 'AUTO UPDATE MONITORING', 0, 1, 'C');
    $pdf->Ln(2);
    $pdf->SetFont("Times", 'B', 14);
    $pdf->Cell(0, 6, $monthLabel . ' ' . $year, 0, 1, 'C');
    $pdf->Ln(3);
    $drawHeader();
  };

    $pdf->AddPage("L");
    $pdf->SetFont("Times", '', 11);
    $pdf->SetFillColor(230, 230, 230);   // weekend shading

    if (!empty($clientRows)) {
      foreach ($clientRows as $row) {

        if ($pdf->GetY() + $rowH > $pdf->pageBreakAt()) {
          $pdf->AddPage("L");
          $pdf->SetFont("Times", '', 11);
          $pdf->SetFillColor(230, 230, 230);
        }

        $cid  = $row['ClientManagement']['id'];
        $name = strtoupper($row['ClientManagement']['client_name']);

        // client name cell: bordered box, text wrapped to max 2 lines, vertically centered
        $pdf->SetFont("Times", '', 11);
        $lines = $wrapName($pdf, $name, $nameW - 2);
        $x = $pdf->GetX();
        $y = $pdf->GetY();
        $pdf->Rect($x, $y, $nameW, $rowH);
        $ty = $y + ($rowH - count($lines) * $lineH) / 2;
        foreach ($lines as $i => $line) {
          $pdf->SetXY($x + 1, $ty + $i * $lineH);
          $pdf->Cell($nameW - 2, $lineH, $line, 0, 0, 'L');
        }

        // day cells
        $pdf->SetFont("Times", '', 12);
        $pdf->SetXY($x + $nameW, $y);
        foreach ($dates as $d) {
          $mark    = !empty($done[$cid][$d['date']]) ? 'X' : '';
          $weekend = ($d['day'] === 'S') ? 1 : 0;   // S = Saturday or Sunday
          $pdf->Cell($dayW, $rowH, $mark, 1, 0, 'C', $weekend);
        }
        $pdf->Ln($rowH);
      }
    } else {
      $pdf->Cell(0, 5, 'No data available.', 1, 1, 'C');
    }

    $pdf->Ln(3);
    $pdf->SetFont("Times", 'I', 12);
    $pdf->Cell(0, 6, 'X = update done. Shaded columns are Saturdays and Sundays.', 0, 1, 'L');

    $pdf->NameStamp($this->printedByName(), $this->printedByPosition());
    $pdf->output();
    exit();
  }

  /**
   * GET /auto_updates/history?search=&change=&date_from=&date_to=&page=1&limit=25
   */
  public function api_history() {

    $q        = $this->request->query;
    $search   = isset($q['search'])    ? trim($q['search'])    : '';
    $change   = isset($q['change'])    ? trim($q['change'])    : '';
    $dateFrom = isset($q['date_from']) ? trim($q['date_from']) : '';
    $dateTo   = isset($q['date_to'])   ? trim($q['date_to'])   : '';
    $page     = isset($q['page'])      ? max(1, (int) $q['page'])  : 1;
    $limit    = isset($q['limit'])     ? max(1, (int) $q['limit']) : 25;

    $userName = 'CONCAT(User.first_name, " ", User.last_name)';  // <-- adjust to your users table columns

    $conditions = array();

    if ($search !== '') {
      $like = '%' . $search . '%';
      $conditions['OR'] = array(
        'ClientManagement.client_name LIKE'   => $like,
        'AutoUpdateHistory.remarks LIKE'      => $like,
        $userName . ' LIKE'                   => $like
      );
    }
    if ($change !== '') {
      $conditions['AutoUpdateHistory.change_type'] = $change;
    }
    if ($dateFrom !== '') {
      $conditions['DATE(AutoUpdateHistory.created) >='] = $dateFrom;
    }
    if ($dateTo !== '') {
      $conditions['DATE(AutoUpdateHistory.created) <='] = $dateTo;
    }

    $joins = array(
      array(
        'table'      => 'client_managements',
        'alias'      => 'ClientManagement',
        'type'       => 'LEFT',
        'conditions' => array('ClientManagement.id = AutoUpdateHistory.client_id')
      ),
      array(
        'table'      => 'users',
        'alias'      => 'User',
        'type'       => 'LEFT',
        'conditions' => array('User.id = AutoUpdateHistory.user_id')
      ),
    );

    $total = $this->AutoUpdateHistory->find('count', array(
      'recursive'  => -1,
      'joins'      => $joins,
      'conditions' => $conditions
    ));

    $rows = $this->AutoUpdateHistory->find('all', array(
      'recursive'  => -1,
      'joins'      => $joins,
      'conditions' => $conditions,
      'fields'     => array(
        'AutoUpdateHistory.*',
        'ClientManagement.client_name',
        $userName . ' AS User__name'
      ),
      'order'      => array('AutoUpdateHistory.created' => 'DESC', 'AutoUpdateHistory.id' => 'DESC'),
      'limit'      => $limit,
      'page'       => $page
    ));

    $history = array();
    foreach ($rows as $r) {
      $history[] = array(
        'id'          => $r['AutoUpdateHistory']['id'],
        'client_name' => $r['ClientManagement']['client_name'],
        'update_date' => $r['AutoUpdateHistory']['update_date'],
        'change_type' => $r['AutoUpdateHistory']['change_type'],
        'remarks'     => $r['AutoUpdateHistory']['remarks'],
        'user_name'   => $r['User']['name'],
        'created'     => date('m/d/Y h:i A', strtotime($r['AutoUpdateHistory']['created']))
      );
    }

    $response = array(
      'ok'      => true,
      'history' => $history,
      'total'   => $total,
      'page'    => $page,
      'limit'   => $limit
    );

    $this->set(array(
      'response'   => $response,
      '_serialize' => 'response'
    ));
  }  

}