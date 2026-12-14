<?php

Router::connect('/', array(

	'controller' => 'main',

	'action' => 'index',

));

Router::connect(
    '/submit-concern',
    array('controller' => 'public_client_concerns', 'action' => 'index')
);

Router::connect('/login', array(

	'controller' => 'main',

	'action' => 'login',

));

Router::connect('/logout', array(

	'controller' => 'main',

	'action' => 'logout'

));

Router::connect('/install', array(

	'controller' => 'main',

	'action' => 'install'

));

Router::connect('/reset', array(

	'controller' => 'main',

	'action' => 'reset'

));

Router::connect('/test', array(

	'controller' => 'loans',

	'action' => 'test'

));

Router::connect('/api/member/checkcode', array(

	'controller' => 'members',

	'action' => 'checkcode'

));

Router::connect('/api/saving/checkcode', array(

	'controller' => 'savings',

	'action' => 'checkcode'

));

Router::connect('/api/mas-saving/checkcode', array(

	'controller' => 'mas-savings',

	'action' => 'checkcode'

));


Router::connect('/backup', array(

	'controller' => 'backups',

	'action' => 'export'

));

Router::connect('/settings/api_billing_cycle', array(
    'controller' => 'billing_cycles',
    'action' => 'index'
));

// Single generic encrypted route — hides the controller/action
Router::connect(
    '/r/:token',
    array('controller' => 'billing_confirmations', 'action' => 'download'),
    array('pass' => array('token'))
);
Router::connect(
    '/c/:id',
    array('controller' => 'billing_collectibles', 'action' => 'download'),
    array('pass' => array('id'))
);

Router::connect(
    '/api/monthly_reports/printReport',
    array('controller' => 'monthly_reports', 'action' => 'printReport', '[method]' => 'GET')
);
Router::connect(
    '/api/monthly_reports/export',
    array('controller' => 'monthly_reports', 'action' => 'export', '[method]' => 'GET')
);

foreach (array('get_dashboard', 'get_grid') as $action) {
    Router::connect('/api/retainer_monitorings/' . $action, array(
        'controller' => 'retainer_monitorings',
        'action' => $action,
        '[method]' => 'GET'
    ));
}
foreach (array('update_week', 'sync_now') as $action) {
    Router::connect('/api/retainer_monitorings/' . $action, array(
        'controller' => 'retainer_monitorings',
        'action' => $action,
        '[method]' => 'POST'
    ));
}

 
Router::connect(
    '/api/projectbased_monitorings/get_dashboard',
    array('controller' => 'projectbased_monitorings', 'action' => 'get_dashboard', '[method]' => 'GET')
);
Router::connect(
    '/api/projectbased_monitorings/get_workplan',
    array('controller' => 'projectbased_monitorings', 'action' => 'get_workplan', '[method]' => 'GET')
);
Router::connect(
    '/api/projectbased_monitorings/save_workplan',
    array('controller' => 'projectbased_monitorings', 'action' => 'save_workplan', '[method]' => 'POST')
);
Router::connect(
    '/api/projectbased_monitorings/delete_workplan',
    array('controller' => 'projectbased_monitorings', 'action' => 'delete_workplan', '[method]' => 'POST')
);
Router::connect(
    '/api/projectbased_monitorings/get_terms',
    array('controller' => 'projectbased_monitorings', 'action' => 'get_terms', '[method]' => 'GET')
);
Router::connect(
    '/api/projectbased_monitorings/save_terms',
    array('controller' => 'projectbased_monitorings', 'action' => 'save_terms', '[method]' => 'POST')
);

Router::connect('/api/projectbased_monitorings/get_tor',      array('controller' => 'projectbased_monitorings', 'action' => 'get_tor'));
Router::connect('/api/projectbased_monitorings/upload_tor',   array('controller' => 'projectbased_monitorings', 'action' => 'upload_tor'));
Router::connect('/api/projectbased_monitorings/download_tor', array('controller' => 'projectbased_monitorings', 'action' => 'download_tor'));
Router::connect('/api/projectbased_monitorings/delete_tor',   array('controller' => 'projectbased_monitorings', 'action' => 'delete_tor'));

foreach (array(
  'get_dashboard', 'get_client_data', 'get_grid', 'get_deployments',
  'get_clients', 'get_report_clients', 'save_client', 'update_client', 'delete_client',
  'save_deployment', 'save_summary',
  'save_log', 'delete_log',
  'save_payroll', 'delete_payroll',
  'save_grid_cell'
) as $action) {
  Router::connect('/api/daily_monitorings/' . $action, array('controller' => 'daily_monitorings', 'action' => $action));
}
Router::connect(
    '/api/daily_monitorings/get_updates',
    array('controller' => 'daily_monitorings', 'action' => 'get_updates', '[method]' => 'GET')
);
Router::connect(
    '/api/daily_monitorings/print_report',
    array('controller' => 'daily_monitorings', 'action' => 'print_report', '[method]' => 'GET')
);
Router::connect(
    '/api/daily_monitorings/save_update',
    array('controller' => 'daily_monitorings', 'action' => 'save_update', '[method]' => 'POST')
);
Router::connect(
    '/api/daily_monitorings/update_update',
    array('controller' => 'daily_monitorings', 'action' => 'update_update', '[method]' => 'POST')
);
Router::connect(
    '/api/daily_monitorings/delete_update',
    array('controller' => 'daily_monitorings', 'action' => 'delete_update', '[method]' => 'POST')
);

Router::connect(
    '/api/daily_monitorings/download_update_attachment/:id',
    array('controller' => 'daily_monitorings', 'action' => 'download_update_attachment', '[method]' => 'GET'),
    array('pass' => array('id'), 'id' => '[0-9]+')
);
Router::mapResources('daily_monitorings');

Router::connect(
    '/api/company_accesses/change_password/:id',
    array('controller' => 'company_accesses', 'action' => 'change_password', '[method]' => 'POST'),
    array('pass' => array('id'), 'id' => '[0-9]+')
);
Router::connect(
    '/api/company_accesses/reveal/:id',
    array('controller' => 'company_accesses', 'action' => 'reveal', '[method]' => 'POST'),
    array('pass' => array('id'), 'id' => '[0-9]+')
);

Router::connect(
    '/api/company_accesses/print_report',
    array('controller' => 'company_accesses', 'action' => 'print_report', '[method]' => 'GET')
);

Router::connect(
    '/api/marketing_monitorings/print_report',
    array('controller' => 'marketing_monitorings', 'action' => 'print_report', '[method]' => 'GET')
);

Router::connect(
    '/api/company_accesses/password_status/:id',
    array('controller' => 'company_accesses', 'action' => 'password_status', '[method]' => 'GET'),
    array('pass' => array('id'), 'id' => '[0-9]+')
);

Router::connect(
    '/api/company_accesses/print_token',
    array('controller' => 'company_accesses', 'action' => 'print_token', '[method]' => 'POST')
);

Router::connect(
    '/api/manual_updates/print_report',
    array('controller' => 'manual_updates', 'action' => 'print_report', '[method]' => 'GET')
);

Router::connect(
    '/api/auto_updates/print_report',
    array('controller' => 'auto_updates', 'action' => 'print_report', '[method]' => 'GET')
);

Router::connect(
    '/api/client_documents/download/:id',
    array('controller' => 'client_documents', 'action' => 'download', '[method]' => 'GET'),
    array('pass' => array('id'), 'id' => '[0-9]+')
);

Router::connect(
    '/api/document_managements/print_report',
    array('controller' => 'document_managements', 'action' => 'print_report', '[method]' => 'GET')
);

Router::connect(
    '/api/access_reports/categories',
    array('controller' => 'access_reports', 'action' => 'categories', '[method]' => 'GET')
);

Router::connect(
    '/api/access_reports/export',
    array('controller' => 'access_reports', 'action' => 'export', '[method]' => 'GET')
);

Router::connect(
    '/api/access_reports/users',
    array('controller' => 'access_reports', 'action' => 'users', '[method]' => 'GET')
);

Router::connect(
    '/api/access_reports/export',
    array('controller' => 'access_reports', 'action' => 'export', '[method]' => 'GET')
);
Router::connect(
    '/api/access_reports/print_report',
    array('controller' => 'access_reports', 'action' => 'print_report', '[method]' => 'GET')
);

// Router::connect(
//     '/api/technical_access_requests/access_options',
//     array('controller' => 'technical_access_requests', 'action' => 'access_options', '[method]' => 'GET')
// );
// Router::connect(
//     '/api/technical_access_requests/decide/:id',
//     array('controller' => 'technical_access_requests', 'action' => 'decide', '[method]' => 'POST'),
//     array('pass' => array('id'), 'id' => '[0-9]+')
// );

// api resources

Router::connect(
    '/api/call_logs/export',
    array('controller' => 'call_logs', 'action' => 'export', '[method]' => 'GET')
);
Router::connect(
    '/api/daily_reports/defaults',
    array('controller' => 'daily_reports', 'action' => 'defaults', '[method]' => 'GET')
);
Router::connect(
    '/api/call_log_reports/defaults',
    array('controller' => 'call_log_reports', 'action' => 'defaults', '[method]' => 'GET')
);
Router::connect(
    '/api/call_log_reports/export',
    array('controller' => 'call_log_reports', 'action' => 'export', '[method]' => 'GET')
);
Router::connect(
    '/api/call_log_reports/review/:id',
    array('controller' => 'call_log_reports', 'action' => 'review', '[method]' => 'POST'),
    array('pass' => array('id'), 'id' => '[0-9]+')
);
Router::connect(
    '/api/call_log_reports/attachments/:id',
    array('controller' => 'call_log_reports', 'action' => 'attachments', '[method]' => 'POST'),
    array('pass' => array('id'), 'id' => '[0-9]+')
);
Router::connect(
    '/api/call_log_reports/remove_attachment/:id',
    array('controller' => 'call_log_reports', 'action' => 'remove_attachment', '[method]' => 'POST'),
    array('pass' => array('id'), 'id' => '[0-9]+')
);
Router::connect(
    '/api/call_log_reports/download_attachment/:id',
    array('controller' => 'call_log_reports', 'action' => 'download_attachment', '[method]' => 'GET'),
    array('pass' => array('id'), 'id' => '[0-9]+')
);
Router::connect(
    '/api/daily_reports/submissions',
    array('controller' => 'daily_reports', 'action' => 'submissions', '[method]' => 'GET')
);
Router::connect(
    '/api/daily_reports/signature/:id',
    array('controller' => 'daily_reports', 'action' => 'signature', '[method]' => 'GET'),
    array('pass' => array('id'), 'id' => '[0-9]+')
);
Router::connect(
    '/api/daily_reports/review/:id',
    array('controller' => 'daily_reports', 'action' => 'review', '[method]' => 'POST'),
    array('pass' => array('id'), 'id' => '[0-9]+')
);
Router::connect(
    '/api/client_concerns/decide/:id',
    array('controller' => 'client_concerns', 'action' => 'decide', '[method]' => 'POST'),
    array('pass' => array('id'), 'id' => '[0-9]+')
);
Router::connect(
    '/api/client_concerns/attachment/:id',
    array('controller' => 'client_concerns', 'action' => 'attachment', '[method]' => 'GET'),
    array('pass' => array('id'), 'id' => '[0-9]+')
);
Router::connect(
    '/api/daily_reports/attachments/:id',
    array('controller' => 'daily_reports', 'action' => 'attachments', '[method]' => 'POST'),
    array('pass' => array('id'), 'id' => '[0-9]+')
);
Router::connect(
    '/api/daily_reports/remove_attachment/:id',
    array('controller' => 'daily_reports', 'action' => 'remove_attachment', '[method]' => 'POST'),
    array('pass' => array('id'), 'id' => '[0-9]+')
);
Router::connect(
    '/api/daily_reports/download_attachment/:id',
    array('controller' => 'daily_reports', 'action' => 'download_attachment', '[method]' => 'GET'),
    array('pass' => array('id'), 'id' => '[0-9]+')
);

Router::connect(
    '/api/projectbased_monitorings/print_report',
    array('controller' => 'projectbased_monitorings', 'action' => 'print_report', '[method]' => 'GET')
);
Router::connect(
    '/api/projectbased_monitorings/export_report',
    array('controller' => 'projectbased_monitorings', 'action' => 'export_report', '[method]' => 'GET')
);
Router::connect(
    '/api/marketing_monitorings/activity',
    array('controller' => 'marketing_monitorings', 'action' => 'activity', '[method]' => 'GET')
);
Router::connect(
    '/api/marketing_monitorings/get_files/:id',
    array('controller' => 'marketing_monitorings', 'action' => 'get_files', '[method]' => 'GET'),
    array('pass' => array('id'), 'id' => '[0-9]+')
);
Router::connect(
    '/api/marketing_monitorings/upload_files',
    array('controller' => 'marketing_monitorings', 'action' => 'upload_files', '[method]' => 'POST')
);
Router::connect(
    '/api/marketing_monitorings/delete_file',
    array('controller' => 'marketing_monitorings', 'action' => 'delete_file', '[method]' => 'POST')
);
Router::connect(
    '/api/marketing_monitorings/download_file/:id',
    array('controller' => 'marketing_monitorings', 'action' => 'download_file', '[method]' => 'GET'),
    array('pass' => array('id'), 'id' => '[0-9]+')
);

Router::connect(
    '/api/projectbased_monitorings/save_project_info',
    array('controller' => 'projectbased_monitorings', 'action' => 'save_project_info', '[method]' => 'POST')
);

$resources = array(

	// front desk

	'customer_logs',
	'call_logs',
	'call_log_reports',
	'call_log_purposes',
	'daily_reports',
	'client_concerns',

	// concessionaires

	'concessionaires',

	// sms

	'sms',

	'manual_updates',

	'auto_updates',

	'technical_access_managements',

	'admin_access_managements',

	// billing

	'billings',

	'billing_subs',

	// collections

	// 'collections',

	'accounts_receivables',

	'promo_and_discounts',

	'signatories',

	// managements

	// 'contract_managements',

	'business_types',

	'client_managements',

	'company_accesses',

	'notes',

	'client_categorizations',

	'contact_directories',

	'courier_directories',

	'billing_generations',

	'billing_processings',

	'billing_confirmations',

	'billing_collectibles',

	'sales_invoices',

	'summary_collections',

	'invoices',

	'billing_summaries',

	'financial_histories',

	'revenue_summaries',

	'cash_and_flows',

	'profit_and_losses',

	'audit_trails',

	'FDERs',

	'monthly_reports',

	// settings

	'billing_cycles',

	'invoice_generation_rules',

	'automated_invoice_systems',

	'IDARs',

	// water rates

	'water_rates',

	// payments

	'payments',

	'collection_accounts_receivables',

	'collection_detailed_accounts_receivables',

	'bill_adjustments',

	'collections_managements',

	'collection_manage_collections',

	// readings

	'readings',

	// reports

	'reports',

	// settings

	'settings',

	'zones',

	'locations',

	'classifications',

	'meter_sizes',

	'chart_of_accounts',

	'charge_types',

	'holidays',

	'meter_readers',

	'devices',

	'manage_meters',

	'permissions',

	'user_logs',

	'users',

	'roles',

	'user_permissions',

	'receipts',

	// others

	'select',

	'bill_number_bill_adjustments',

	'acc_number_bill_adjustments',

	'detect_penalty',

	'detect_duplicate_readings',

	'adjust_billed_dates',

	'cancel_or',

	'change_or',

	'service_requests',

	'maintenance_orders',

	'accomplished_maintenance_orders',

	'notice_disconnections',

	'payment_collections',

	'outstanding_balances',

	'retainer_monitorings',

	'projectbased_monitorings',

	'daily_monitorings',

	'marketing_monitorings',

	'marketing_monitoring_regions',

	'document_managements',

	'client_documents',

	'technical_access_requests',

	'access_reports',

	'generated_reports'
	

);

Router::connect(
    '/api/generated_reports/options',
    array('controller' => 'generated_reports', 'action' => 'options', '[method]' => 'GET')
);

Router::mapResources($resources, array('prefix' => 'api'));

// PDF tracking pixel / serve — no auth, accessible from client email
Router::connect(
    '/track/pdf/:token',
    array('controller' => 'billing_generations', 'action' => 'track_pdf', '[method]' => 'GET'),
    array('pass' => array('token'))
);

Router::parseExtensions('json');

Router::parseExtensions('pdf');



CakePlugin::routes();

require CAKE . 'Config' . DS . 'routes.php';
