<?php
class DocumentManagementsController extends AppController
{
    public $layout = null;
    public $uses = array('ClientManagement', 'ClientDocument');

    private static $types = array('RETAINER', 'PROJECT-BASED');

    public function beforeFilter()
    {
        parent::beforeFilter();
        $this->RequestHandler->ext = 'json';
    }

    private function _respond($response)
    {
        $this->set(array('response' => $response, '_serialize' => 'response'));
    }

    private function _type($q)
    {
        $type = isset($q['type']) ? strtoupper($q['type']) : 'RETAINER';
        return in_array($type, self::$types) ? $type : 'RETAINER';
    }

    // shared by index() and print_report()
    private function _conditions($q)
    {
        $c = array(
            'ClientManagement.visible' => 1,
            'ClientManagement.contract_type' => $this->_type($q),
        );
        if (isset($q['status'])) {
            if ($q['status'] === 'active')        $c['ClientManagement.active_status'] = 1;
            elseif ($q['status'] === 'inactive')  $c['ClientManagement.active_status'] = 0;
        }
        if (!empty($q['tab'])) {
            $c['ClientManagement.business_type'] = $q['tab'];
        }
        if (!empty($q['docs']) && in_array($q['docs'], array('with', 'without'))) {
            $c[] = 'ClientManagement.id ' . ($q['docs'] === 'with' ? 'IN' : 'NOT IN')
                . ' (SELECT client_id FROM client_documents WHERE visible = 1)';
        }
        if (!empty($q['search'])) {
            $s = '%' . $q['search'] . '%';
            $c['OR'] = array(
                'ClientManagement.client_name LIKE'  => $s,
                'ClientManagement.abbreviation LIKE' => $s,
            );
        }
        return $c;
    }

    // client rows -> output rows with document counts
    private function _rows($rows)
    {
        $ids = array();
        foreach ($rows as $r) $ids[] = $r['ClientManagement']['id'];

        $counts = array();
        if ($ids) {
            $c = $this->ClientDocument->find('all', array(
                'fields' => array('ClientDocument.client_id', 'COUNT(*) AS total'),
                'conditions' => array('ClientDocument.client_id' => $ids, 'ClientDocument.visible' => 1),
                'group' => array('ClientDocument.client_id'),
                'recursive' => -1,
            ));
            foreach ($c as $x) $counts[$x['ClientDocument']['client_id']] = (int) $x[0]['total'];
        }

        $data = array();
        foreach ($rows as $r) {
            $m = $r['ClientManagement'];
            $data[] = array(
                'id' => (int) $m['id'],
                'client_name' => $m['client_name'],
                'abbreviation' => $m['abbreviation'],
                'business_type' => $m['business_type'],
                'status' => $m['active_status'] ? 'Active' : 'Inactive',
                'doc_count' => isset($counts[$m['id']]) ? $counts[$m['id']] : 0,
            );
        }
        return $data;
    }

    public function index()
    {
        $q     = $this->request->query;
        $page  = isset($q['page']) ? max(1, (int) $q['page']) : 1;
        $limit = 25;
        $conditions = $this->_conditions($q);

        // plain find() + manual paging (ClientManagement overrides paginate() with custom SQL)
        $count = $this->ClientManagement->find('count', array('conditions' => $conditions));
        $rows  = $this->ClientManagement->find('all', array(
            'conditions' => $conditions,
            'fields' => array('id', 'client_name', 'abbreviation', 'business_type', 'active_status'),
            'order' => array('ClientManagement.client_name' => 'ASC'),
            'limit' => $limit,
            'page' => $page,
            'recursive' => -1,
        ));

        $pageCount = (int) ceil($count / $limit);
        $this->_respond(array(
            'ok' => true,
            'data' => $this->_rows($rows),
            'paginator' => array(
                'page' => $page, 'current' => count($rows), 'count' => $count,
                'prevPage' => $page > 1, 'nextPage' => $page < $pageCount,
                'pageCount' => $pageCount, 'limit' => $limit,
            ),
        ));
    }

    public function view($id = null)
    {
        $c = $this->ClientManagement->find('first', array(
            'conditions' => array('ClientManagement.id' => (int) $id, 'ClientManagement.visible' => 1),
            'fields' => array('id', 'reference_number', 'client_name', 'abbreviation', 'business_type',
                'contract_type', 'active_status'),
            'recursive' => -1,
        ));
        if (!$c) {
            return $this->_respond(array('ok' => false, 'msg' => 'Client not found.'));
        }

        $client = $c['ClientManagement'];
        $client['is_active'] = (bool) $client['active_status'];
        $client['status'] = $client['is_active'] ? 'Active' : 'Inactive';

        $docs = $this->ClientDocument->find('all', array(
            'conditions' => array('ClientDocument.client_id' => (int) $id, 'ClientDocument.visible' => 1),
            'order' => array('ClientDocument.id' => 'DESC'),
            'recursive' => -1,
        ));
        $out = array();
        foreach ($docs as $d) {
            $x = $d['ClientDocument'];
            $out[] = array(
                'id' => (int) $x['id'],
                'title' => $x['title'],
                'file_name' => $x['file_name'],
                'file_size' => (int) $x['file_size'],
                'uploaded_by_name' => $x['uploaded_by_name'],
                'created' => $x['created'] ? date('m/d/Y h:i A', strtotime($x['created'])) : '',
            );
        }

        $this->_respond(array('ok' => true, 'client' => $client, 'docs' => $out));
    }

    // public function print_report()
    // {
    //     $q    = $this->request->query;
    //     $type = $this->_type($q);
    //     $tab  = !empty($q['tab']) ? strtoupper($q['tab']) : 'ALL';

    //     $rows = $this->ClientManagement->find('all', array(
    //         'conditions' => $this->_conditions($q),
    //         'fields' => array('id', 'client_name', 'abbreviation', 'business_type', 'active_status'),
    //         'order' => array('ClientManagement.client_name' => 'ASC'),
    //         'recursive' => -1,
    //     ));
    //     $data = $this->_rows($rows);

    //     $statusLabel = 'ALL';
    //     if (isset($q['status']) && $q['status'] === 'active')   $statusLabel = 'ACTIVE';
    //     if (isset($q['status']) && $q['status'] === 'inactive') $statusLabel = 'INACTIVE';
    //     $docsLabel = 'ALL';
    //     if (!empty($q['docs']) && $q['docs'] === 'with')    $docsLabel = 'WITH DOCUMENTS';
    //     if (!empty($q['docs']) && $q['docs'] === 'without') $docsLabel = 'NO DOCUMENTS';

    //     require("wordwrap.php");   // same line and path as your other print controllers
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
    //     $pdf->Cell(305, 5, 'Tel: +63 (045) 985-6909 | 0917-128-1476', 0, 0, 'L');
    //     $pdf->Ln(15);
    //     $pdf->SetDrawColor(102, 152, 57);
    //     $pdf->Rect(10, $pdf->GetY(), 190, 0);
    //     $pdf->Ln(5);
    //     $pdf->SetFont("Times", 'B', 15);
    //     $pdf->Cell(0, 5, 'Document Management - ' . ($type === 'RETAINER' ? 'Retainers' : 'Project Based'), 0, 0, 'C');
    //     $pdf->Ln();
    //     $pdf->Ln(3);
    //     $pdf->SetFont("Times", 'B', 12);
    //     $pdf->Cell(0, 5, $tab, 0, 0, 'C');
    //     $pdf->Ln();
    //     $pdf->SetFont("Times", 'I', 9);
    //     $pdf->Cell(0, 5, 'Status: ' . $statusLabel . '   |   Documents: ' . $docsLabel, 0, 0, 'C');
    //     $pdf->Ln();
    //     $pdf->Ln(3);

    //     $pdf->SetFont("Arial", '', 7);
    //     $pdf->SetFillColor(102, 152, 57);
    //     $pdf->Cell(10, 5, '#', 1, 0, 'C', 1);
    //     $pdf->Cell(80, 5, 'CLIENT NAME', 1, 0, 'C', 1);
    //     $pdf->Cell(30, 5, 'ABBREVIATION', 1, 0, 'C', 1);
    //     $pdf->Cell(30, 5, 'BUSINESS TYPE', 1, 0, 'C', 1);
    //     $pdf->Cell(20, 5, 'STATUS', 1, 0, 'C', 1);
    //     $pdf->Cell(20, 5, 'DOCUMENTS', 1, 0, 'C', 1);
    //     $pdf->Ln();
    //     $pdf->SetFont("Arial", '', 6);
    //     $pdf->SetWidths(array(10, 80, 30, 30, 20, 20));
    //     $pdf->SetAligns(array('C', 'C', 'C', 'C', 'C', 'C'));

    //     if (!empty($data)) {
    //         foreach ($data as $k => $d) {
    //             $pdf->Row2(array(
    //                 $k + 1,
    //                 strtoupper($d['client_name']),
    //                 strtoupper($d['abbreviation']),
    //                 strtoupper($d['business_type']),
    //                 strtoupper($d['status']),
    //                 $d['doc_count'],
    //             ));
    //         }
    //     } else {
    //         $pdf->Cell(0, 5, 'No data available.', 1, 1, 'C');
    //     }

    //     $pdf->Ln(5);
    //     $pdf->SetFont("Times", 'I', 8);
    //     $pdf->Cell(0, 5, 'Total clients: ' . count($data), 0, 0, 'L');

    //     $pdf->output();
    //     exit();
    // }

    public function print_report()
    {
        $q    = $this->request->query;
        $type = $this->_type($q);
        $tab  = !empty($q['tab']) ? strtoupper($q['tab']) : 'ALL';

        $rows = $this->ClientManagement->find('all', array(
            'conditions' => $this->_conditions($q),
            'fields' => array('id', 'client_name', 'abbreviation', 'business_type', 'active_status'),
            'order' => array('ClientManagement.client_name' => 'ASC'),
            'recursive' => -1,
        ));
        $data = $this->_rows($rows);

        $statusLabel = 'ALL';
        if (isset($q['status']) && $q['status'] === 'active')   $statusLabel = 'ACTIVE';
        if (isset($q['status']) && $q['status'] === 'inactive') $statusLabel = 'INACTIVE';
        $docsLabel = 'ALL';
        if (!empty($q['docs']) && $q['docs'] === 'with')    $docsLabel = 'WITH DOCUMENTS';
        if (!empty($q['docs']) && $q['docs'] === 'without') $docsLabel = 'NO DOCUMENTS';

        $title = 'Document Management - ' . ($type === 'RETAINER' ? 'Retainers' : 'Project Based');

        require("wordwrap.php");
        $pdf = new ConductPDF('L', 'mm', array(215.9, 330.2));
        $pdf->letterhead   = true;      // letterhead header/footer on every page
        $pdf->footerSystem = true;
        $pdf->SetMargins(13, 10, 13);
        $pdf->AliasNbPages();

        // columns scaled to the printable width (215.9 - 26 = 189.9mm)
        $heads  = array('#', 'CLIENT NAME', 'ABBREVIATION', 'BUSINESS TYPE', 'STATUS', 'DOCUMENTS');
        $widths = $pdf->fitWidths(array(10, 80, 30, 30, 20, 20));

        // runs on EVERY page right after the letterhead
        $pdf->bodyHeaderFn = function ($pdf) use ($title, $tab, $statusLabel, $docsLabel, $heads, $widths) {
            $pdf->SetFont("Times", 'B', 14);
            $pdf->Cell(0, 6, $title, 0, 1, 'C');
            $pdf->SetFont("Times", 'B', 12);
            $pdf->Cell(0, 5, $tab, 0, 1, 'C');
            $pdf->SetFont("Times", 'I', 12);
            $pdf->Cell(0, 5, 'Status: ' . $statusLabel . '   |   Documents: ' . $docsLabel, 0, 1, 'C');
            $pdf->Ln(3);

            $pdf->SetFont("Times", '', 12);
            $pdf->SetDrawColor(102, 152, 57);
            $pdf->SetFillColor(217, 234, 211);
            foreach ($heads as $i => $h) {
                $pdf->Cell($widths[$i], 5, $h, 1, 0, 'C', 1);
            }
            $pdf->Ln();
        };

        $pdf->AddPage('L');   // Header() + bodyHeaderFn fire here

        $pdf->SetFont("Times", '', 12);
        $pdf->rowLineHeight = 6;
        $pdf->SetWidths($widths);
        $pdf->SetAligns(array('C', 'C', 'C', 'C', 'C', 'C'));

        if (!empty($data)) {
            foreach ($data as $k => $d) {
                $pdf->Row2(array(
                    $k + 1,
                    strtoupper($d['client_name']),
                    strtoupper($d['abbreviation']),
                    strtoupper($d['business_type']),
                    strtoupper($d['status']),
                    $d['doc_count'],
                ));
            }
        } else {
            $pdf->Cell(0, 5, 'No data available.', 1, 1, 'C');
        }

        $pdf->Ln(5);
        $pdf->SetFont("Times", 'I', 12);
        $pdf->Cell(0, 6, 'Total clients: ' . count($data), 0, 0, 'L');

        $pdf->NameStamp($this->printedByName(), $this->printedByPosition());
        $pdf->output();
        exit();
    }

}