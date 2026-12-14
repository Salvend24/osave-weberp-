<?php
// custom-osave/config/app.php
// Otomatis mendeteksi base_url baik di Laragon (/osave-weberp/custom-osave/public)
// maupun di Cloud/Railway (/custom-osave/public).

$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/custom-osave/public/index.php')), '/');
$rootPrefix = preg_replace('#/custom-osave/public$#', '', $scriptDir);

return [
    'app_name'           => 'O!Save Web ERP',
    'timezone'           => getenv('APP_TIMEZONE') ?: 'Asia/Jakarta',
    'retur_limit_kasir'  => (float)(getenv('RETUR_LIMIT_KASIR') ?: 50000.00),
    'po_approval_limit'  => (float)(getenv('PO_APPROVAL_LIMIT') ?: 10000000.00),
    'ppn_rate'           => 0.11,
    'weberp_core_url'    => $rootPrefix . '/weberp-core/',
    'base_url'           => $scriptDir,
];
