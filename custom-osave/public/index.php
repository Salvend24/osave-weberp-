<?php
declare(strict_types=1);

// Front Controller — O!Save Web ERP (Modular Monolith)
$config = require __DIR__ . '/../config/app.php';
date_default_timezone_set($config['timezone']);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Autoloader PSR-4 ringan untuk namespace App\ -> src/
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = __DIR__ . '/../src/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

require_once __DIR__ . '/../config/database.php';

use App\Middleware\CsrfMiddleware;
use App\Repositories\JurnalRepository;
use App\Repositories\PengadaanRepository;
use App\Repositories\StokRepository;
use App\Repositories\TransaksiRepository;
use App\Services\AuditLogService;
use App\Services\CheckoutService;
use App\Services\JournalBridgeService;
use App\Services\ReplenishmentService;
use App\Services\ReturnService;
use App\Services\ThreeWayMatchService;
use App\Controllers\AuthController;
use App\Controllers\GudangController;
use App\Controllers\HrController;
use App\Controllers\LaporanController;
use App\Controllers\PengadaanController;
use App\Controllers\PosController;
use App\Controllers\ReturController;

// Wajib verifikasi CSRF pada seluruh aksi POST
CsrfMiddleware::verifyOrFail();

// Dependency Wiring
$stokRepo      = new StokRepository($dbOsave, $dbCore);
$trxRepo       = new TransaksiRepository($dbOsave);
$pengadaanRepo = new PengadaanRepository($dbOsave);
$jurnalRepo    = new JurnalRepository($dbOsave);

$auditService     = new AuditLogService($dbOsave, $dbCore);
$journalService   = new JournalBridgeService($jurnalRepo, $dbCore);
$checkoutService  = new CheckoutService($dbOsave, $stokRepo, $trxRepo, $journalService, $auditService, (float)$config['ppn_rate'], $dbCore);
$returnService    = new ReturnService($dbOsave, $stokRepo, $journalService, $auditService, (float)$config['retur_limit_kasir']);
$threeWayService  = new ThreeWayMatchService($dbOsave, $stokRepo, $journalService, $auditService, (float)$config['po_approval_limit'], $dbCore);
$replenishService = new ReplenishmentService($dbOsave, $stokRepo, $auditService, $journalService);

$authCtrl      = new AuthController($dbOsave, $trxRepo, $auditService, $config);
$posCtrl       = new PosController($stokRepo, $trxRepo, $checkoutService, $config);
$returCtrl     = new ReturController($stokRepo, $trxRepo, $returnService, $config);
$pengadaanCtrl = new PengadaanController($pengadaanRepo, $threeWayService, $config);
$gudangCtrl    = new GudangController($dbOsave, $stokRepo, $replenishService, $config);
$hrCtrl        = new HrController($dbOsave, $journalService, $auditService, $config);
$laporanCtrl   = new LaporanController($dbOsave, $dbCore, $jurnalRepo, $stokRepo, $trxRepo, $config);

$route  = (string)($_GET['route'] ?? (!empty($_SESSION['user']) ? 'dashboard' : 'login'));
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

match ($route) {
    'login'             => $method === 'POST' ? $authCtrl->login() : $authCtrl->showLogin(),
    'logout'            => $authCtrl->logout(),
    'shift_open'        => $method === 'POST' ? $authCtrl->openShift() : $posCtrl->index(),
    'shift_close'       => $method === 'POST' ? $authCtrl->closeShift() : $posCtrl->index(),

    'dashboard'         => $laporanCtrl->dashboard(),

    'pos'               => $posCtrl->index(),
    'pos_checkout'      => $method === 'POST' ? $posCtrl->checkout() : $posCtrl->index(),
    'pos_struk'         => $posCtrl->receipt(),

    'retur'             => $returCtrl->index(),
    'retur_store'       => $method === 'POST' ? $returCtrl->store() : $returCtrl->index(),

    'pengadaan'         => $pengadaanCtrl->index(),
    'po_create'         => $method === 'POST' ? $pengadaanCtrl->createPo() : $pengadaanCtrl->index(),
    'po_approve'        => $method === 'POST' ? $pengadaanCtrl->approvePo() : $pengadaanCtrl->index(),
    'blind_receive'     => $method === 'POST' ? $pengadaanCtrl->blindReceive() : $pengadaanCtrl->index(),
    'invoice_verify'    => $method === 'POST' ? $pengadaanCtrl->verifyInvoice() : $pengadaanCtrl->index(),
    'invoice_pay'       => $method === 'POST' ? $pengadaanCtrl->payInvoice() : $pengadaanCtrl->index(),

    'gudang'            => $gudangCtrl->index(),
    'transfer_create'   => $method === 'POST' ? $gudangCtrl->createTransfer() : $gudangCtrl->index(),
    'transfer_receive'  => $method === 'POST' ? $gudangCtrl->receiveTransfer() : $gudangCtrl->index(),
    'stock_opname'      => $method === 'POST' ? $gudangCtrl->stockOpname() : $gudangCtrl->index(),

    'hr'                => $hrCtrl->index(),
    'hr_clock_in'       => $method === 'POST' ? $hrCtrl->clockIn() : $hrCtrl->index(),
    'hr_clock_out'      => $method === 'POST' ? $hrCtrl->clockOut() : $hrCtrl->index(),
    'hr_post_payroll'   => $method === 'POST' ? $hrCtrl->postPayroll() : $hrCtrl->index(),

    'laporan'           => $laporanCtrl->index(),

    default             => $laporanCtrl->dashboard(),
};
