<?php

class RetainerMonitoringsController extends AppController
{

    public $layout = null;

    public $uses = array(
        'ClientManagement',
        'RetainerSetting',
        'RetainerActivityWeekly',
        'RetainerHealthStatus',
        'UserLog',
    );

    public function beforeFilter()
    {
        parent::beforeFilter();
        $this->RequestHandler->ext = 'json';
    }

    /**
     * ── HTML shell actions ──────────────────────────────────────────
     * dashboard() and monitoring() render the .ctp views (Angular
     * bootstraps inside them). Everything else in this controller is
     * JSON, same as ClientManagementsController, so these two opt out
     * of the beforeFilter's json default.
     */

    // public function dashboard($type = 'auto')
    // {
    //     $this->RequestHandler->ext = null;
    //     $this->autoRender = true;
    //     $this->layout = 'default';

    //     $type = in_array($type, array('auto', 'manual')) ? $type : 'auto';
    //     $this->set('type', $type);
    // }

    public function index($type = 'auto')
    {
        $this->RequestHandler->ext = null;
        $this->autoRender = true;
        $this->layout = 'default';

        $type = in_array($type, array('auto', 'manual')) ? $type : 'auto';
        $this->set('type', $type);
    }

    public function monitoring($type = 'auto')
    {
        $this->RequestHandler->ext = null;
        $this->autoRender = true;
        $this->layout = 'default';

        $type = in_array($type, array('auto', 'manual')) ? $type : 'auto';
        $this->set('type', $type);
    }

    /**
     * ── JSON data actions ───────────────────────────────────────────
     */

    /**
     * GET /retainer_monitorings/get_dashboard.json?type=auto&year=2026&month=9
     * Summary counts + per-client monthly % for the dashboard cards/chart.
     */
    public function get_dashboard()
    {
        $type  = isset($this->request->query['type']) ? $this->request->query['type'] : 'auto';
        $year  = isset($this->request->query['year']) ? (int)$this->request->query['year'] : date('Y');
        $month = isset($this->request->query['month']) ? (int)$this->request->query['month'] : date('n');

        $type = in_array($type, array('auto', 'manual')) ? $type : 'auto';

        $sql  = $this->RetainerHealthStatus->getDashboardSummary($type, $year, $month);
        $rows = $this->RetainerHealthStatus->query($sql);

        $clients = array();
        $summary = array(
            'clients'      => 0,
            'active'       => 0,
            'neutral'      => 0,
            'low_activity' => 0,
            'inactive'     => 0,
        );

        foreach ($rows as $row) {
            $data   = isset($row['ClientManagement']) ? $row['ClientManagement'] : $row[0];
            $status = isset($row['RetainerHealthStatus']) ? $row['RetainerHealthStatus'] : $row[1];

            $statusKey = !empty($status['status']) ? $status['status'] : 'inactive';

            $clients[] = array(
                'id'           => (int)$data['client_management_id'],
                'name'         => h($data['client_name']),
                'activity_pct' => isset($status['activity_pct']) ? (float)$status['activity_pct'] : 0.00,
                'status'       => $statusKey,
            );

            $summary['clients']++;
            if (isset($summary[$statusKey])) {
                $summary[$statusKey]++;
            }
        }

        $response = array(
            'ok'      => true,
            'summary' => $summary,
            'clients' => $clients,
        );

        $this->set(array(
            'response'    => $response,
            '_serialize'  => 'response',
        ));
    }

    /**
     * GET /retainer_monitorings/get_grid.json?type=manual&year=2026
     * Flat weekly rows for the Monitoring tab grid.
     */
    public function get_grid()
    {
        $type = isset($this->request->query['type']) ? $this->request->query['type'] : 'auto';
        $year = isset($this->request->query['year']) ? (int)$this->request->query['year'] : date('Y');

        $type = in_array($type, array('auto', 'manual')) ? $type : 'auto';

        $sql  = $this->RetainerActivityWeekly->getGrid(array('type' => $type, 'year' => $year));
        $rows = $this->RetainerActivityWeekly->query($sql);

        $data = array();
        foreach ($rows as $row) {
            $client = isset($row['ClientManagement']) ? $row['ClientManagement'] : (isset($row[0]) ? $row[0] : $row);
            $weekly = isset($row['RetainerActivityWeekly']) ? $row['RetainerActivityWeekly'] : $client;
            $data[] = array(
                'client_management_id' => isset($client['client_management_id']) ? (int)$client['client_management_id'] : (isset($client['id']) ? (int)$client['id'] : null),
                'client_name' => isset($client['client_name']) ? $client['client_name'] : '',
                'year' => isset($weekly['year']) ? (int)$weekly['year'] : null,
                'month' => isset($weekly['month']) ? (int)$weekly['month'] : null,
                'week_no' => isset($weekly['week_no']) ? (int)$weekly['week_no'] : null,
                'is_active' => isset($weekly['is_active']) ? (int)$weekly['is_active'] : 0,
                'source' => isset($weekly['source']) ? $weekly['source'] : null,
                'modified' => isset($weekly['modified']) ? $weekly['modified'] : null,
            );
        }

        $response = array(
            'ok'   => true,
            'data' => $data,
        );

        $this->set(array(
            'response'   => $response,
            '_serialize' => 'response',
        ));
    }

    /**
     * POST /retainer_monitorings/update_week.json
     * Manual grid click-to-toggle. Recomputes the cached health status
     * for that client/month right after, so the dashboard % never goes stale.
     */
    public function update_week()
    {
        $data = $this->request->data;

        $clientManagementId = isset($data['client_management_id']) ? (int)$data['client_management_id'] : 0;
        $year                = isset($data['year']) ? (int)$data['year'] : date('Y');
        $month               = isset($data['month']) ? (int)$data['month'] : date('n');
        $weekNo              = isset($data['week_no']) ? (int)$data['week_no'] : 0;
        $userId              = isset($this->Session) ? $this->Session->read('Auth.User.id') : null;

        if (!$clientManagementId || !$weekNo) {
            $response = array(
                'ok'  => false,
                'msg' => 'Missing client or week.',
            );
            $this->set(array('response' => $response, '_serialize' => 'response'));
            return;
        }

        $newValue = $this->RetainerActivityWeekly->toggleWeek(
            $clientManagementId,
            $year,
            $month,
            $weekNo,
            $userId
        );

        if ($newValue === false) {
            $response = array(
                'ok'  => false,
                'msg' => 'Week could not be updated.',
            );
        } else {
            $status = $this->RetainerHealthStatus->recompute($clientManagementId, $year, $month);

            $this->UserLog->addLogs(
                'Client #' . $clientManagementId,
                'Toggle Week',
                null,
                null,
                null,
                'Retainer Monitoring'
            );

            $response = array(
                'ok'           => true,
                'is_active'    => $newValue,
                'activity_pct' => $status['activity_pct'],
                'status'       => $status['status'],
            );
        }

        $this->set(array(
            'response'   => $response,
            '_serialize' => 'response',
        ));
    }

    /**
     * POST /retainer_monitoring/sync_now.json?type=auto
     * Manual trigger for the Auto pipeline (in addition to the cron shell).
     * Actual polling logic lives in RetainerAutoSyncShell — this just
     * shells out to the same sync routine on demand.
     */
    public function sync_now()
    {
        App::uses('RetainerAutoSyncShell', 'Console/Command');

        $shell = new RetainerAutoSyncShell();
        $result = $shell->runSyncForAllClients();

        $this->UserLog->addLogs(
            'Retainer Auto Sync',
            'Manual Trigger',
            null,
            null,
            null,
            'Retainer Monitoring'
        );

        $response = array(
            'ok'          => true,
            'synced'      => $result,
            'lastSyncedAt' => date('Y-m-d H:i:s'),
        );

        $this->set(array(
            'response'   => $response,
            '_serialize' => 'response',
        ));
    }
}