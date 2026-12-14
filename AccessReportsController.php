<?php
App::uses('AppController', 'Controller');

/**
 * AccessReportsController
 *   GET /api/access_reports?type=...               index (JSON, paginated)
 *   GET /api/access_reports/users?type=...         requesters for the user filter
 *   GET /api/access_reports/export?type=...        Excel
 *   GET /api/access_reports/print_report?type=...  PDF (ConductPDF)
 */
class AccessReportsController extends AppController {

    public $layout = null;
    public $uses = array('AccessReport', 'GeneratedReport');

    private $types = array('technical_access', 'technical_request', 'technical_system_access', 'support_access', 'google_access', 'technical_access_history');

    private function _json($data, $status = 200) {
        $this->autoRender = false;
        $this->response->statusCode($status);
        $this->response->type('json');
        $this->response->body(json_encode($data));
        return $this->response;
    }

    /** Returns the report type from ?type=, or null when invalid. */
    private function _type() {
        $type = isset($this->request->query['type']) ? $this->request->query['type'] : null;
        $typeAliases = array(
            'admin-access' => 'google_access',
            'technical-access' => 'technical_access',
            'technical-request' => 'technical_request',
        );
        if (is_string($type) && isset($typeAliases[$type])) {
            return $typeAliases[$type];
        }
        if (in_array($type, $this->types, true)) {
            return $type;
        }

        $savedReport = $this->_generatedReport();
        if (!empty($savedReport['GeneratedReport']['report_key'])) {
            $reportKey = $savedReport['GeneratedReport']['report_key'];
            return isset($typeAliases[$reportKey]) ? $typeAliases[$reportKey] : null;
        }
        return null;
    }

    private function _generatedReport() {
        $reference = isset($this->request->query['generated_report_reference'])
            && is_scalar($this->request->query['generated_report_reference'])
            ? (string)$this->request->query['generated_report_reference'] : '';
        if (!preg_match('/^[A-Z]{2}-[0-9]{5,}$/', $reference)) {
            return null;
        }
        return $this->GeneratedReport->find('first', array(
            'conditions' => array(
                'GeneratedReport.reference_no' => $reference,
                'GeneratedReport.user_id' => (int)$this->Session->read('Auth.User.id'),
                'GeneratedReport.visible' => 1,
            ),
            'fields' => array('GeneratedReport.report_key', 'GeneratedReport.filters_json'),
            'recursive' => -1,
        ));
    }

    private function _loggedIn() {
        return (int)$this->Session->read('Auth.User.id') > 0;
    }

    public function index() {
        if (!$this->_loggedIn()) {
            return $this->_json(array('ok' => false, 'msg' => 'You must be logged in.'), 401);
        }
        $type = $this->_type();
        if (!$type) {
            return $this->_json(array('ok' => false, 'msg' => 'Invalid report type.'), 400);
        }

        $q      = $this->request->query;
        $result = $this->AccessReport->getReport($type, $q, true);

        return $this->_json(array(
            'ok'    => true,
            'data'  => $result['rows'],
            'total' => $result['total'],
        ));
    }

    public function users() {
        if (!$this->_loggedIn()) {
            return $this->_json(array('ok' => false, 'msg' => 'You must be logged in.'), 401);
        }
        $type = $this->_type();
        if (!$type) {
            return $this->_json(array('ok' => false, 'msg' => 'Invalid report type.'), 400);
        }
        return $this->_json(array('ok' => true, 'data' => $this->AccessReport->getRequesters($type)));
    }

    public function export() {
        $this->autoRender = false;
        if (!$this->_loggedIn()) {
            throw new ForbiddenException('You must be logged in.');
        }
        $type = $this->_type();
        if (!$type) {
            throw new NotFoundException('Invalid report type');
        }

        $result = $this->AccessReport->getReport($type, $this->request->query, false);
        $title  = $this->AccessReport->reportConfig[$type]['title'];

        $subtitle = '';
        if ($type === 'google_access') {
            $title = 'ADMIN ACCESS REPORT';
            $accessType = isset($q['access_type']) && is_scalar($q['access_type']) ? trim((string)$q['access_type']) : '';
            $subtitle = $accessType !== '' ? strtoupper(str_replace('_', ' ', $accessType)) : 'ALL ACCESS TYPES';
        }

        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="' . $type . '_' . date('Ymd_His') . '.xls"');
        header('Pragma: no-cache');
        header('Expires: 0');

        if ($type === 'technical_access_history') {
            echo '<table border="1">';
            echo '<tr><th colspan="7" style="font-size:16px;">' . h($title) . '</th></tr>';
            echo '<tr><th>#</th><th>AUTHOR</th><th>ACCESS TYPE</th><th>CLIENT / SYSTEM</th><th>URL</th><th>DESCRIPTION</th><th>DATE</th></tr>';
            $i = 1;
            foreach ($result['rows'] as $r) {
                echo '<tr>'
                    . '<td>' . $i++ . '</td>'
                    . '<td>' . h($r['author_name'] ? $r['author_name'] : '-') . '</td>'
                    . '<td>' . h($r['access_type']) . '</td>'
                    . '<td>' . h($r['client_name']) . '</td>'
                    . '<td>' . h($r['url'] ? $r['url'] : '-') . '</td>'
                    . '<td>' . h($r['description']) . '</td>'
                    . '<td>' . ($r['created'] ? date('m/d/Y h:i A', strtotime($r['created'])) : '-') . '</td>'
                    . '</tr>';
            }
            echo '</table>';
            exit;
        }

        if ($type === 'google_access') {
            echo '<table border="1">';
            echo '<tr><th colspan="6" style="font-size:16px;">' . h($title) . '</th></tr>';
            echo '<tr><th>#</th><th>LABEL</th><th>URL</th><th>EMAIL / USERNAME</th><th>STATUS</th><th>DATE CREATED</th></tr>';
            $i = 1;
            foreach ($result['rows'] as $r) {
                echo '<tr>'
                    . '<td>' . $i++ . '</td>'
                    . '<td>' . h($r['label'] ? $r['label'] : '-') . '</td>'
                    . '<td>' . h($r['full_url'] !== '' ? $r['full_url'] : '-') . '</td>'
                    . '<td>' . h($r['username']) . '</td>'
                    . '<td>' . h($r['status']) . '</td>'
                    . '<td>' . ($r['created'] ? date('m/d/Y h:i A', strtotime($r['created'])) : '-') . '</td>'
                    . '</tr>';
            }
            echo '</table>';
            exit;
        }

        echo '<table border="1">';
        echo '<tr><th colspan="10" style="font-size:16px;">' . h($title) . '</th></tr>';
        echo $this->_headerRow();
        $i = 1;
        foreach ($result['rows'] as $r) {
            echo $this->_dataRow($i++, $r);
        }
        echo '</table>';
        exit;
    }

    // public function print_report() {
    //     $this->autoRender = false;
    //     if (!$this->_loggedIn()) {
    //         throw new ForbiddenException('You must be logged in.');
    //     }
    //     $type = $this->_type();
    //     if (!$type) {
    //         throw new NotFoundException('Invalid report type');
    //     }

    //     $q      = $this->request->query;
    //     $result = $this->AccessReport->getReport($type, $q, false);
    //     $title  = $this->AccessReport->reportConfig[$type]['title'];

    //     // human-readable filter summary
    //     $f = array();
    //     if (!empty($q['user_id'])) {
    //         foreach ($this->AccessReport->getRequesters($type) as $u) {
    //             if ((int)$u['id'] === (int)$q['user_id']) { $f[] = 'Technical ' . $u['username']; }
    //         }
    //     }
    //     if (!empty($q['status']))      { $f[] = 'Status: ' . $q['status']; }
    //     if (!empty($q['action']))      { $f[] = 'Action: ' . str_replace('_', ' ', $q['action']); }
    //     if (!empty($q['access_type'])) { $f[] = 'Access Type: ' . (isset(AccessReport::$typeLabels[$q['access_type']]) ? AccessReport::$typeLabels[$q['access_type']] : $q['access_type']); }
    //     if (!empty($q['date'])) {
    //         $f[] = 'Date Requested: ' . date('m/d/Y', strtotime($q['date']));
    //     }
    //     if (!empty($q['search'])) { $f[] = 'Search: ' . $q['search']; }

    //     $fmt = function ($d) { return $d ? date('m/d/Y h:i A', strtotime($d)) : '-'; };

    //     require("wordwrap.php");
    //     $pdf = new ConductPDF();
    //     $pdf->SetMargins(10, 10, 10);
    //     $pdf->footerBool = true;
    //     $pdf->footerSystem = true;
    //     $pdf->AliasNbPages();
    //     $pdf->AddPage("P", "A4", 0);
    //     $pdf->SetFont("Times", 'B', 12);
    //     $pdf->Ln(5);
    //     $pdf->Image($this->serverUrl() . '/assets/img/MCP.png', 10, 10, 25, 25);
    //     $pdf->SetX(35);
    //     $pdf->Cell(305, 5, 'MY CREATIVE PANDA INC', 0, 0, 'L');
    //     $pdf->Ln();
    //     $pdf->SetX(35);
    //     $pdf->SetFont("Times", '', 10);
    //     $pdf->Cell(305, 5, '2nd floor Amari Building, Blk. 3 Brgy. San Nicolas, McArthur Highway, Tarlac City', 0, 0, 'L');
    //     $pdf->Ln();
    //     $pdf->SetX(35);
    //     $pdf->SetFont("Times", '', 10);
    //     $pdf->Cell(305, 5, 'Tel: +63 (045) 985-6909 | 0917-128-1476', 0, 0, 'L');
    //     $pdf->Ln(15);
    //     $pdf->SetDrawColor(102, 152, 57);
    //     $pdf->Rect(10, $pdf->GetY(), 190, 0);
    //     $pdf->Ln(5);
    //     $pdf->SetFont("Times", 'B', 15);
    //     $pdf->Cell(0, 5, $title, 0, 0, 'C');
    //     $pdf->Ln();

    //     // filter summary + date generated
    //     $pdf->Ln(3);
    //     $pdf->SetFont("Arial", '', 7);
    //     $pdf->Cell(0, 4, ($f ? implode('  |  ', $f) . '  |  ' : '') . 'Generated: ' . date('m/d/Y h:i A'), 0, 0, 'C');
    //     $pdf->Ln();

    //     // ---- Technical access history: single table, newest first ----
    //     if ($type === 'technical_access_history') {
    //         $hw = array(8, 22, 24, 36, 36, 44, 20);   // = 190
    //         $hh = array('#', 'AUTHOR', 'ACCESS TYPE', 'CLIENT / SYSTEM', 'URL', 'DESCRIPTION', 'DATE');

    //         $pdf->SetFont("Arial", '', 6);
    //         $pdf->SetFillColor(102, 152, 57);
    //         $pdf->Ln();
    //         foreach ($hh as $i => $h) {
    //             $pdf->Cell($hw[$i], 5, $h, 1, 0, 'C', 1);
    //         }
    //         $pdf->Ln();
    //         $pdf->SetFont("Arial", '', 6);
    //         $pdf->SetWidths($hw);
    //         $pdf->SetAligns(array('C', 'C', 'C', 'C', 'C', 'L', 'C'));

    //         if (!empty($result['rows'])) {
    //             foreach ($result['rows'] as $key => $r) {
    //                 $pdf->Row2(array(
    //                     $key + 1,
    //                     $r['author_name'] ? strtoupper($r['author_name']) : '-',
    //                     strtoupper($r['access_type']),
    //                     strtoupper($r['client_name']),
    //                     $r['url'] ? strtoupper($r['url']) : '-',
    //                     $r['description'],
    //                     $fmt($r['created']),
    //                 ));
    //             }
    //         } else {
    //             $pdf->Cell(0, 5, 'No data available.', 1, 1, 'C');
    //         }

    //         $pdf->output();
    //         exit();
    //     }

    //     // ---- Google access report: single table, no per-user grouping ----
    //     if ($type === 'google_access') {
    //         $gw = array(8, 35, 60, 45, 15, 27);   // = 190
    //         $gh = array('#', 'LABEL', 'URL', 'EMAIL / USERNAME', 'STATUS', 'DATE CREATED');

    //         $pdf->SetFont("Arial", '', 6);
    //         $pdf->SetFillColor(102, 152, 57);
    //         $pdf->Ln();
    //         foreach ($gh as $i => $h) {
    //             $pdf->Cell($gw[$i], 5, $h, 1, 0, 'C', 1);
    //         }
    //         $pdf->Ln();
    //         $pdf->SetFont("Arial", '', 6);
    //         $pdf->SetWidths($gw);
    //         $pdf->SetAligns(array('C', 'C', 'C', 'C', 'C', 'C'));

    //         if (!empty($result['rows'])) {
    //             foreach ($result['rows'] as $key => $r) {
    //                 $pdf->Row2(array(
    //                     $key + 1,
    //                     $r['label'] ? strtoupper($r['label']) : '-',
    //                     $r['full_url'] !== '' ? strtoupper($r['full_url']) : '-',
    //                     $r['username'],
    //                     strtoupper($r['status']),
    //                     $fmt($r['created']),
    //                 ));
    //             }
    //         } else {
    //             $pdf->Cell(0, 5, 'No data available.', 1, 1, 'C');
    //         }

    //         $pdf->output();
    //         exit();
    //     }

    //     $widths = array(5, 18, 20, 32, 30, 24, 16, 15, 14, 16);   // = 190
    //     // header labels: long titles are split over two lines
    //     $heads  = array(
    //         array('#'), array('REQUESTER'), array('ACCESS', 'TYPE'), array('CLIENT /', 'SYSTEM'), array('URL'),
    //         array('REASON'), array('DATE', 'REQUESTED'), array('STATUS'), array('REVIEWED', 'BY'), array('DATE', 'REVIEWED')
    //     );
    //     $aligns = array('C', 'C', 'C', 'C', 'C', 'L', 'C', 'C', 'C', 'C');

    //     // one table per user (a single table when a user is filtered)
    //     $groups = array();
    //     foreach ($result['rows'] as $r) {
    //         $name = $r['requester_name'] ? $r['requester_name'] : '(UNKNOWN USER)';
    //         $groups[$name][] = $r;
    //     }
    //     ksort($groups);

    //     $drawHeader = function () use ($pdf, $widths, $heads, $aligns) {
    //         $pdf->SetFont("Arial", '', 6);
    //         $pdf->SetFillColor(102, 152, 57);
    //         $hh = 8;                                  // two-line header height
    //         $x  = $pdf->GetX();
    //         $y  = $pdf->GetY();
    //         foreach ($heads as $i => $lines) {
    //             $pdf->Rect($x, $y, $widths[$i], $hh, 'DF');
    //             $offset = count($lines) === 1 ? 2 : 0;   // centre single-line labels vertically
    //             foreach ($lines as $n => $line) {
    //                 $pdf->SetXY($x, $y + $offset + ($n * 4));
    //                 $pdf->Cell($widths[$i], 4, $line, 0, 0, 'C');
    //             }
    //             $x += $widths[$i];
    //         }
    //         $pdf->SetXY(10, $y + $hh);
    //         $pdf->SetFont("Arial", '', 6);
    //         $pdf->SetWidths($widths);
    //         $pdf->SetAligns($aligns);
    //     };

    //     if (!empty($groups)) {
    //         $first = true;
    //         foreach ($groups as $name => $rows) {
    //             if (!$first && $pdf->GetY() > 235) {
    //                 $pdf->AddPage("P", "A4", 0);
    //             }
    //             $pdf->Ln($first ? 5 : 8);
    //             $pdf->SetFont("Times", 'B', 10);
    //             $pdf->Cell(0, 5, 'TECHNICAL ' . strtoupper($name) . '  (' . count($rows) . ')', 0, 0, 'L');
    //             $pdf->Ln();
    //             $drawHeader();

    //             foreach ($rows as $key => $r) {
    //                 $pdf->Row2(array(
    //                     $key + 1,
    //                     strtoupper($r['requester_name']),
    //                     strtoupper($r['access_type_label']),
    //                     strtoupper($r['target_name']),
    //                     $r['requested_url'] !== '' ? strtoupper($r['requested_url']) : '-',
    //                     $r['reason'],
    //                     $fmt($r['created']),
    //                     $r['status'],
    //                     $r['reviewer_name'] ? strtoupper($r['reviewer_name']) : '-',
    //                     $fmt($r['reviewed_at']),
    //                 ));
    //             }
    //             $first = false;
    //         }
    //     } else {
    //         $pdf->Ln(5);
    //         $drawHeader();
    //         $pdf->Cell(0, 5, 'No data available.', 1, 1, 'C');
    //     }

    //     $pdf->output();

    //     exit();
    // }

    public function print_report() {
        $this->autoRender = false;
        if (!$this->_loggedIn()) {
            throw new ForbiddenException('You must be logged in.');
        }
        $type = $this->_type();
        if (!$type) {
            throw new NotFoundException('Invalid report type');
        }

        $q      = $this->request->query;
        $savedReport = $this->_generatedReport();
        if (!empty($savedReport['GeneratedReport']['filters_json'])) {
            $savedFilters = json_decode($savedReport['GeneratedReport']['filters_json'], true);
            if (is_array($savedFilters)) {
                $q = array_merge($savedFilters, $q);
            }
        }
        $generatedReportReference = '';
        foreach (array('generated_report_reference', 'preview_reference') as $referenceField) {
            if (isset($q[$referenceField])
                && is_scalar($q[$referenceField])
                && preg_match('/^[A-Z]{2}-[0-9]{5,}$/', (string)$q[$referenceField])) {
                $generatedReportReference = (string)$q[$referenceField];
                break;
            }
        }
        $result = $this->AccessReport->getReport($type, $q, false);
        $title  = $this->AccessReport->reportConfig[$type]['title'];

        $subtitle = '';
        if ($type === 'google_access') {
            $title = 'ADMIN ACCESS REPORT';
            $accessType = isset($q['access_type']) && is_scalar($q['access_type']) ? trim((string)$q['access_type']) : '';
            $subtitle = $accessType !== '' ? strtoupper(str_replace('_', ' ', $accessType)) : 'ALL ACCESS TYPES';
        }

        $fmt = function ($d) { return $d ? date('m/d/Y h:i A', strtotime($d)) : '-'; };

        require("wordwrap.php");
        $pdf = new ConductPDF('L', 'mm', array(215.9, 330.2));
        $pdf->letterhead   = true;
        $pdf->footerSystem = true;
        $pdf->SetMargins(13, 10, 13);
        $marginL = 13;
        $pdf->AliasNbPages();

        // $cur = the table currently being printed (null = nothing yet).
        // Its group title and column headings are redrawn on every new page.
        $cur = null;

        $drawTable = function ($pdf) use (&$cur) {
            if ($cur === null) { return; }

            if ($cur['title'] !== null) {
                $pdf->SetFont("Times", 'B', 12);
                $pdf->SetTextColor(0, 0, 0);
                $pdf->Cell(0, 5, $cur['title'], 0, 1, 'L');
            }

            $multi = false;
            foreach ($cur['heads'] as $lines) { if (count($lines) > 1) { $multi = true; } }
            $hh = $multi ? 12 : 7;

            $pdf->SetFont("Times", '', 12);
            // $pdf->SetDrawColor(102, 152, 57);
            $pdf->SetFillColor(217, 234, 211);
            $x = $pdf->GetX();
            $y = $pdf->GetY();
            foreach ($cur['heads'] as $i => $lines) {
                $pdf->Rect($x, $y, $cur['widths'][$i], $hh, 'DF');
                $offset = ($multi && count($lines) === 1) ? 3 : 0.5;
                foreach ($lines as $n => $line) {
                    $pdf->SetXY($x, $y + $offset + ($n * 6));
                    $pdf->Cell($cur['widths'][$i], 6, $line, 0, 0, 'C');
                }
                $x += $cur['widths'][$i];
            }
            // $pdf->SetXY($pdf->GetX() < 0 ? 13 : 13, $y + $hh);
            $pdf->SetXY(13, $y + $hh);

            $pdf->SetFont("Times", '', 12);
            $pdf->SetDrawColor(0, 0, 0);
            $pdf->SetWidths($cur['widths']);
            $pdf->SetAligns($cur['aligns']);
        };

        // runs on EVERY page right after the letterhead
        $pdf->bodyHeaderFn = function ($pdf) use ($title, $subtitle, $drawTable, $generatedReportReference, $marginL) {
            if ($generatedReportReference !== '') {
                $referenceWidth = 70;
                $pdf->SetFont("Times", 'B', 8);
                $pdf->SetXY($pdf->GetPageWidth() - 13 - $referenceWidth, 12);
                $pdf->Cell($referenceWidth, 5, 'REF NO: ' . $generatedReportReference, 0, 0, 'R');
            }
            $pdf->SetXY($marginL, $pdf->headerBottom);
            $pdf->SetFont("Times", 'B', 14);
            $pdf->Cell(0, 6, $title, 0, 1, 'C');
            if ($subtitle !== '') {
                $pdf->SetFont("Times", 'B', 12);
                $pdf->Cell(0, 6, $subtitle, 0, 1, 'C');
            }
            $pdf->Ln(3);
            $drawTable($pdf);
        };

        $pdf->AddPage('L');   // Header() + bodyHeaderFn fire here (no table yet)
        $pdf->SetFont("Times", '', 12);
        $pdf->rowLineHeight = 6;

        // ---- Technical access history: single table, newest first ----
        if ($type === 'technical_access_history') {
            $cur = array(
                'title'  => null,
                'heads'  => array(array('#'), array('AUTHOR'), array('ACCESS TYPE'), array('CLIENT / SYSTEM'), array('URL'), array('DESCRIPTION'), array('DATE')),
                'widths' => $pdf->fitWidths(array(8, 22, 24, 36, 36, 44, 20)),
                'aligns' => array('C', 'C', 'C', 'C', 'C', 'L', 'C'),
            );
            $drawTable($pdf);

            if (!empty($result['rows'])) {
                foreach ($result['rows'] as $key => $r) {
                    $pdf->Row2(array(
                        $key + 1,
                        $r['author_name'] ? strtoupper($r['author_name']) : '-',
                        strtoupper($r['access_type']),
                        strtoupper($r['client_name']),
                        $r['url'] ? strtoupper($r['url']) : '-',
                        $r['description'],
                        $fmt($r['created']),
                    ));
                }
            } else {
                $pdf->Cell(0, 6, 'No data available.', 1, 1, 'C');
            }

            $pdf->NameStamp($this->printedByName(), $this->printedByPosition());
            $pdf->output();
            exit();
        }

        // ---- Google access report: single table ----
        if ($type === 'google_access') {
            $cur = array(
                'title'  => null,
                'heads'  => array(array('#'), array('LABEL'), array('URL'), array('EMAIL / USERNAME'), array('STATUS'), array('DATE CREATED')),
                'widths' => $pdf->fitWidths(array(8, 35, 60, 45, 15, 27)),
                'aligns' => array('C', 'C', 'C', 'C', 'C', 'C'),
            );
            $drawTable($pdf);

            if (!empty($result['rows'])) {
                foreach ($result['rows'] as $key => $r) {
                    $pdf->Row2(array(
                        $key + 1,
                        $r['label'] ? strtoupper($r['label']) : '-',
                        $r['full_url'] !== '' ? strtoupper($r['full_url']) : '-',
                        $r['username'],
                        strtoupper($r['status']),
                        $fmt($r['created']),
                    ));
                }
            } else {
                $pdf->Cell(0, 6, 'No data available.', 1, 1, 'C');
            }

            $pdf->NameStamp($this->printedByName(), $this->printedByPosition());
            $pdf->output();
            exit();
        }

        // ---- Access requests: one table per user ----
        $widths = $pdf->fitWidths(array(5, 18, 20, 32, 30, 24, 16, 15, 14, 16));
        $heads  = array(
            array('#'), array('REQUESTER'), array('ACCESS', 'TYPE'), array('CLIENT /', 'SYSTEM'), array('URL'),
            array('REASON'), array('DATE', 'REQUESTED'), array('STATUS'), array('REVIEWED', 'BY'), array('DATE', 'REVIEWED')
        );
        $aligns = array('C', 'C', 'C', 'C', 'C', 'L', 'C', 'C', 'C', 'C');

        $groups = array();
        foreach ($result['rows'] as $r) {
            $name = $r['requester_name'] ? $r['requester_name'] : '(UNKNOWN USER)';
            $groups[$name][] = $r;
        }
        ksort($groups);

        if (!empty($groups)) {
            $first = true;
            foreach ($groups as $name => $rows) {
                // set the active table BEFORE any page break so the new page's header matches it
                $cur = array(
                    'title'  => 'TECHNICAL ' . strtoupper($name) . '  (' . count($rows) . ')',
                    'heads'  => $heads,
                    'widths' => $widths,
                    'aligns' => $aligns,
                );

                if (!$first && $pdf->GetY() > $pdf->pageBreakAt() - 40) {
                    $pdf->AddPage('L');          // header draws this group's title + headings
                } else {
                    $pdf->Ln($first ? 2 : 8);
                    $drawTable($pdf);
                }

                foreach ($rows as $key => $r) {
                    $pdf->Row2(array(
                        $key + 1,
                        strtoupper($r['requester_name']),
                        strtoupper($r['access_type_label']),
                        strtoupper($r['target_name']),
                        $r['requested_url'] !== '' ? strtoupper($r['requested_url']) : '-',
                        $r['reason'],
                        $fmt($r['created']),
                        $r['status'],
                        $r['reviewer_name'] ? strtoupper($r['reviewer_name']) : '-',
                        $fmt($r['reviewed_at']),
                    ));
                }
                $first = false;
            }
        } else {
            $cur = array('title' => null, 'heads' => $heads, 'widths' => $widths, 'aligns' => $aligns);
            $pdf->Ln(2);
            $drawTable($pdf);
            $pdf->Cell(0, 5, 'No data available.', 1, 1, 'C');
        }

        $pdf->NameStamp($this->printedByName(), $this->printedByPosition());
        $pdf->output();
        exit();
    }

    private function _headerRow() {
        return '<tr><th>#</th><th>REQUESTER</th><th>ACCESS TYPE</th><th>CLIENT / SYSTEM</th><th>URL</th>'
             . '<th>REASON</th><th>DATE REQUESTED</th><th>STATUS</th><th>REVIEWED BY</th><th>DATE REVIEWED</th></tr>';
    }

    private function _dataRow($i, $r) {
        $fmt = function ($d) { return $d ? date('m/d/Y h:i A', strtotime($d)) : '-'; };
        return '<tr>'
            . '<td>' . $i . '</td>'
            . '<td>' . h($r['requester_name']) . '</td>'
            . '<td>' . h($r['access_type_label']) . '</td>'
            . '<td>' . h($r['target_name']) . '</td>'
            . '<td>' . h($r['requested_url'] !== '' ? $r['requested_url'] : '-') . '</td>'
            . '<td>' . h($r['reason']) . '</td>'
            . '<td>' . $fmt($r['created']) . '</td>'
            . '<td>' . h($r['status']) . '</td>'
            . '<td>' . h($r['reviewer_name'] ? $r['reviewer_name'] : '-') . '</td>'
            . '<td>' . $fmt($r['reviewed_at']) . '</td>'
            . '</tr>';
    }
}