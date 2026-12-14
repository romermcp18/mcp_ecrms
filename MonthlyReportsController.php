<?php

App::uses('CakeEmail', 'Network/Email');

class MonthlyReportsController extends AppController
{
    public $layout = null;
    public $uses = array('BillingGeneration', 'ClientContract', 'ClientManagement');

    public function beforeFilter()
    {
        parent::beforeFilter();
        $this->RequestHandler->ext = 'json';
    }

    /**
     * Shared query + shaping logic used by index(), print(), and export()
     * so filters (month/client/search) stay consistent across all three.
     */
private function _buildData()
{
    $conditions = array(
        'BillingGeneration.visible'       => true,
        'BillingGeneration.verified'      => 4,
        'BillingGeneration.verified_state' => 6, // only fully-Verified/Collected rows
        'BillingGeneration.payment_status' => 1, // matches Summary Collection's filter
    );

    if (!empty($this->request->query['month'])) {
        $conditions['MONTH(BillingGeneration.date_of_payment)'] = (int)$this->request->query['month'];
    }

    if (!empty($this->request->query['client_id'])) {
        $conditions['ClientManagement.id'] = (int)$this->request->query['client_id'];
    }

    if (!empty($this->request->query['search'])) {
        $search = $this->request->query['search'];
        $conditions['OR'] = array(
            'ClientManagement.client_name LIKE'     => '%' . $search . '%',
            'BillingGeneration.invoice_number LIKE' => '%' . $search . '%',
        );
    }
        // $rows = $this->BillingGeneration->find('all', array(
        //     'conditions' => $conditions,
        //     'joins' => array(
        //         array(
        //             'table' => 'client_contracts', 'alias' => 'ClientContract', 'type' => 'INNER',
        //             'conditions' => array('BillingGeneration.contract_id = ClientContract.id'),
        //         ),
        //         array(
        //             'table' => 'client_managements', 'alias' => 'ClientManagement', 'type' => 'INNER',
        //             'conditions' => array('ClientContract.client_id = ClientManagement.id'),
        //         ),
        //     ),
        //     'fields' => array('BillingGeneration.*', 'ClientManagement.client_name'),
        //     'order' => array('BillingGeneration.date_of_payment' => 'ASC'),
        // ));

        $rows = $this->BillingGeneration->find('all', array(
            'conditions' => $conditions,
            'joins' => array(
                array(
                    'table' => 'client_contracts', 'alias' => 'ClientContract', 'type' => 'INNER',
                    'conditions' => array('BillingGeneration.contract_id = ClientContract.id'),
                ),
                array(
                    'table' => 'client_managements', 'alias' => 'ClientManagement', 'type' => 'INNER',
                    'conditions' => array('ClientContract.client_id = ClientManagement.id'),
                ),
            ),
            'fields' => array(
                'BillingGeneration.*',
                'ClientManagement.client_name',
                'ClientContract.service_type', // ← added
            ),
            'order' => array('BillingGeneration.date_of_payment' => 'ASC'),
        ));

        $data = array();
        $totals = array(
            'billing_amount'         => 0,
            'total_amount_received'  => 0,
            'withholding_tax_1'      => 0,
            'withholding_tax_2'      => 0,
        );

        foreach ($rows as $r) {
            $billing  = (float)$r['BillingGeneration']['billing_amount'];
            $received = (float)$r['BillingGeneration']['amount_received'];
            $tax      = (float)$r['BillingGeneration']['tax'];

            $serviceType = strtoupper($r['ClientContract']['service_type']);
            $period      = $this->_formatPeriod($r['BillingGeneration']);

                        // ⚠️ PLACEHOLDER — I don't know your actual EWT rates/columns.
            // Replace with real fields/rates once confirmed (see note below).
            $tax1 = round($billing * 0.02, 2);
            $tax2 = round($billing * 0.02, 2);

            $monthCovered = $period !== '' ? $serviceType . ' (' . $period . ')' : $serviceType;

            $data[] = array(
                'client_name'            => $r['ClientManagement']['client_name'],
                'invoice_number'         => $r['BillingGeneration']['invoice_number'],
                'month_covered'          => $monthCovered, // ← now includes service type
                'billing_amount'         => $billing,
                'total_amount_received'  => $received,
                'withholding_tax_1'      => $tax1,
                'withholding_tax_2'      => $tax2,
                'withholding_tax'        => $tax,
                'deposited_date'         => fdate($r['BillingGeneration']['date_of_payment'], 'm/d/Y'),
                'status'                 => 'PAID',
            );

            $totals['billing_amount']        += $billing;
            $totals['total_amount_received'] += $received;
                        $totals['withholding_tax_1']     += $tax1;
            $totals['withholding_tax_2']     += $tax2;
        }

        return array('data' => $data, 'totals' => $totals);
    }

    private function _monthLabel()
    {
        return !empty($this->request->query['month'])
            ? date('F', mktime(0, 0, 0, (int)$this->request->query['month'], 1)) . ' BREAKDOWN'
            : 'ALL MONTHS BREAKDOWN';
    }

    // GET /api/monthly_reports — 004-448/449
    public function index()
    {
        $result = $this->_buildData();

        $this->set(array(
            'response' => array(
                'ok'     => true,
                'data'   => $result['data'],
                'totals' => $result['totals'],
            ),
            '_serialize' => 'response',
        ));
    }

    // GET /api/monthly_reports/print — 004-451
    // GET /api/monthly_reports/print — 004-451
    public function api_print()
    {
        $result = $this->_buildData();

        require_once("wordwrap.php");

        $pdf = new ConductPDF('L', 'mm', array(215.9, 330.2));
        $pdf->letterhead = true;
        $pdf->footerSystem = true;
        $pdf->SetMargins(13, 10, 13);
        $pdf->AliasNbPages();

        $widths = $pdf->fitWidths(array(72, 35, 70, 35, 40, 32, 22));
        list($colClients, $colInvoice, $colMonth, $colBilling, $colReceived, $colDeposited, $colStatus) = $widths;
        $cols = array(
            array('Clients', $colClients), array('Invoice No.', $colInvoice), array('Month Covered', $colMonth),
            array('Billing Amount', $colBilling), array('Total Amt Received', $colReceived),
            array('Deposited Date', $colDeposited), array('Status', $colStatus),
        );
        $title = strtoupper($this->_monthLabel());

        $pdf->bodyHeaderFn = function ($pdf) use ($title, $cols) {
            $pdf->SetFont("Times", 'B', 14);
            $pdf->Cell(0, 6, $title, 0, 1, 'C');
            $pdf->Ln(3);
            $pdf->SetFillColor(217, 234, 211);
            $pdf->SetTextColor(0, 0, 0);
            $pdf->SetFont("Times", 'B', 12);
            foreach ($cols as $column) {
                $pdf->Cell($column[1], 8, $column[0], 1, 0, 'C', true);
            }
            $pdf->Ln();
        };
        $pdf->AddPage('L');

        $pdf->SetDrawColor(0, 0, 0);
        $pdf->SetFont("Times", '', 12);
        $pdf->rowLineHeight = 6;
        $pdf->SetWidths($widths);
        $pdf->SetAligns(array('L', 'C', 'C', 'R', 'R', 'C', 'C'));
        if (!empty($result['data'])) {
            foreach ($result['data'] as $row) {
                $pdf->Row2(array(
                    strtoupper($row['client_name']),
                    $row['invoice_number'],
                    $row['month_covered'],
                    number_format($row['billing_amount'], 2),
                    number_format($row['total_amount_received'], 2),
                    $row['deposited_date'],
                    $row['status'],
                ));
            }
        } else {
            $pdf->Cell(array_sum($widths), 5, 'No data available.', 1, 1, 'C');
        }

        $pdf->SetFillColor(168, 197, 134); // light green — adjust RGB to match your exact brand green
        $pdf->SetTextColor(0, 0, 0);       // black text on the green
        $pdf->SetFont("Times", 'B', 12);
        $pdf->Cell($colClients + $colInvoice + $colMonth, 7, 'TOTAL AMOUNT', 1, 0, 'R', true);
        $pdf->Cell($colBilling, 7, number_format($result['totals']['billing_amount'], 2), 1, 0, 'R', true);
        $pdf->Cell($colReceived, 7, number_format($result['totals']['total_amount_received'], 2), 1, 0, 'R', true);
        $pdf->Cell($colDeposited + $colStatus, 7, '', 1, 0, 'C', true);
        $pdf->Ln();

        $pdf->SetFillColor(255, 249, 196); // pale yellow, matching the sheet
        $pdf->Cell(array_sum($widths) - $colReceived, 7, 'TOTAL INCOME', 0, 0, 'R', true);
        $pdf->Cell($colReceived, 7, number_format($result['totals']['total_amount_received'], 2), 0, 1, 'R', true);

        $pdf->NameStamp($this->printedByName(), $this->printedByPosition());
        $pdf->Output('monthly_client_billing.pdf', 'I');
        exit;
    }

    // GET /api/monthly_reports/export — 004-450
    // public function export()
    // {
    //     $result = $this->_buildData();

    //     header("Content-Type: application/vnd.ms-excel");
    //     // header("Content-Disposition: attachment; filename=monthly_client_billing.xls");
    //     // header("Content-Type: application/vnd.ms-excel");
    //     $filename = "F01M_" . str_replace(' BREAKDOWN', '', strtoupper($this->_monthLabel())) . " MCP INC - RELIEF SALES (MONTHLY).xls";
    //     header('Content-Disposition: attachment; filename="' . $filename . '"');

    //     echo "<table border='1'>";
    //     echo "<tr><td colspan='7'><b>MY CREATIVE PANDA INC.</b></td></tr>";
    //     echo "<tr><td colspan='7'>2nd Floor, Amari Building, Blk. 3 Brgy. San Nicolas, McArthur Highway, Tarlac City</td></tr>";
    //     echo "<tr><td colspan='7'>VAT Reg. TIN: 009-927-023-000</td></tr>";
    //     echo "<tr><td colspan='7'></td></tr>";
    //     echo "<tr><td colspan='7'><b>" . strtoupper($this->_monthLabel()) . "</b></td></tr>";

    //     // Header row — green fill, matching the PDF and spreadsheet style
    //     echo "<tr style='background-color:#a8c586; color:#000; font-weight:bold;'>";
    //     echo "<th>Clients</th>";
    //     echo "<th>Invoice No.</th>";
    //     echo "<th>Month Covered</th>";
    //     echo "<th>Billing Amount</th>";
    //     echo "<th>Total Amt Received</th>";
    //     echo "<th>Deposited Date</th>";
    //     echo "<th>Status</th>";
    //     echo "</tr>";

    //     foreach ($result['data'] as $row) {
    //         echo "<tr>";
    //         echo "<td>" . htmlspecialchars($row['client_name']) . "</td>";
    //         echo "<td>" . htmlspecialchars($row['invoice_number']) . "</td>";
    //         echo "<td>" . htmlspecialchars($row['month_covered']) . "</td>";
    //         echo "<td>" . number_format($row['billing_amount'], 2) . "</td>";
    //         echo "<td>" . number_format($row['total_amount_received'], 2) . "</td>";
    //         echo "<td>" . htmlspecialchars($row['deposited_date']) . "</td>";
    //         echo "<td>" . htmlspecialchars($row['status']) . "</td>";
    //         echo "</tr>";
    //     }

    //     // TOTAL AMOUNT row — green fill, matching the PDF's totals row
    //     echo "<tr style='background-color:#a8c586; font-weight:bold;'>";
    //     echo "<td colspan='3' style='text-align:right;'>TOTAL AMOUNT</td>";
    //     echo "<td>" . number_format($result['totals']['billing_amount'], 2) . "</td>";
    //     echo "<td>" . number_format($result['totals']['total_amount_received'], 2) . "</td>";
    //     echo "<td colspan='2'></td>";
    //     echo "</tr>";

    //     // TOTAL INCOME row — pale yellow, matching the PDF
    //     echo "<tr style='background-color:#fff9c4; font-weight:bold;'>";
    //     echo "<td colspan='6' style='text-align:right;'>TOTAL INCOME</td>";
    //     echo "<td>P " . number_format($result['totals']['total_amount_received'], 2) . "</td>";
    //     echo "</tr>";

    //     echo "</table>";
    //     exit;
    // }

    // GET /api/monthly_reports/export — 004-450
    public function export()
    {
        $result = $this->_buildData();

        header("Content-Type: application/vnd.ms-excel");
        $filename = "F01M_" . str_replace(' BREAKDOWN', '', strtoupper($this->_monthLabel())) . " MCP INC - RELIEF SALES (MONTHLY).xls";
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        echo "<table border='1' style=\"border-collapse:collapse; font-family:'Times New Roman', Times, serif; font-size:11pt;\">";

        // Column widths — matches the spreadsheet layout (Clients, Invoice No., Month Covered,
        // Billing Amount, Total Amount Received, Checked/Cash Deposited Date, Progress/Status)
        echo "<colgroup>";
        echo "<col style='width:230px;'>";  // Clients
        echo "<col style='width:90px;'>";   // Invoice No.
        echo "<col style='width:380px;'>";  // Month Covered
        echo "<col style='width:110px;'>";  // Billing Amount
        echo "<col style='width:120px;'>";  // Total Amount Received
        echo "<col style='width:110px;'>";  // Checked/Cash Deposited Date
        echo "<col style='width:110px;'>";  // Progress/Status
        echo "</colgroup>";

        echo "<tr><td colspan='7' style='font-size:14pt; font-weight:bold;'>MY CREATIVE PANDA INC.</td></tr>";
        echo "<tr><td colspan='7'>2nd Floor, Amari Building, Blk. 3 Brgy. San Nicolas, McArthur Highway, Tarlac City</td></tr>";
        echo "<tr><td colspan='7'>VAT Reg. TIN: 009-927-023-000</td></tr>";
        echo "<tr><td colspan='7'></td></tr>";
        echo "<tr><td colspan='7' style='font-size:12pt; font-weight:bold;'>" . strtoupper($this->_monthLabel()) . "</td></tr>";

        // Header row — green fill, matching the PDF and spreadsheet style
        echo "<tr>";
        echo "<th style='background-color:#a8c586; color:#000; font-weight:bold;'>Clients</th>";
        echo "<th style='background-color:#a8c586; color:#000; font-weight:bold;'>Invoice No.</th>";
        echo "<th style='background-color:#a8c586; color:#000; font-weight:bold;'>Month Covered</th>";
        echo "<th style='background-color:#a8c586; color:#000; font-weight:bold;'>Billing Amount</th>";
        echo "<th style='background-color:#a8c586; color:#000; font-weight:bold;'>Total Amount Received</th>";
        echo "<th style='background-color:#a8c586; color:#000; font-weight:bold;'>Checked/ Cash Deposited Date</th>";
        echo "<th style='background-color:#a8c586; color:#000; font-weight:bold;'>Progress / Status</th>";
        echo "</tr>";

        foreach ($result['data'] as $row) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['client_name']) . "</td>";
            echo "<td>" . htmlspecialchars($row['invoice_number']) . "</td>";
            echo "<td>" . htmlspecialchars($row['month_covered']) . "</td>";
            echo "<td>" . number_format($row['billing_amount'], 2) . "</td>";
            echo "<td>" . number_format($row['total_amount_received'], 2) . "</td>";
            echo "<td>" . htmlspecialchars($row['deposited_date']) . "</td>";
            echo "<td>" . htmlspecialchars($row['status']) . "</td>";
            echo "</tr>";
        }

        // TOTAL AMOUNT row — green fill, matching the PDF's totals row
        echo "<tr>";
        echo "<td colspan='3' style='background-color:#a8c586; font-weight:bold; text-align:right;'>Total Amount</td>";
        echo "<td style='background-color:#a8c586; font-weight:bold;'>P " . number_format($result['totals']['billing_amount'], 2) . "</td>";
        echo "<td style='background-color:#a8c586; font-weight:bold;'>P " . number_format($result['totals']['total_amount_received'], 2) . "</td>";
        echo "<td colspan='2' style='background-color:#a8c586;'></td>";
        echo "</tr>";

        // TOTAL INCOME row — pale yellow, matching the PDF
        echo "<tr>";
        echo "<td colspan='6' style='background-color:#fff9c4; font-weight:bold; text-align:right;'>TOTAL INCOME</td>";
        echo "<td style='background-color:#fff9c4; font-weight:bold;'>P " . number_format($result['totals']['total_amount_received'], 2) . "</td>";
        echo "</tr>";

        echo "</table>";
        exit;
    }

    private function _formatPeriod($billingGeneration)
    {
        $period = $billingGeneration['contract_period'];
        if (empty($period)) {
            return '';
        }

        // Extract year from date_issued (fallback to 'from' if needed) since
        // contract_period alone (e.g. "3rd Quarter") doesn't carry a year.
        $year = !empty($billingGeneration['date_issued'])
            ? date('Y', strtotime($billingGeneration['date_issued']))
            : (!empty($billingGeneration['from']) ? date('Y', strtotime($billingGeneration['from'])) : '');

        $map = array(
            '1st Quarter' => '1ST QTR',
            '2nd Quarter' => '2ND QTR',
            '3rd Quarter' => '3RD QTR',
            '4th Quarter' => '4TH QTR',
        );

        if (isset($map[$period])) {
            return $map[$period] . ($year ? ' ' . $year : '');
        }

        // ANNUAL / SEMI-ANNUAL / TERMS / custom periods — just uppercase as-is
        return strtoupper($period);
    }
}