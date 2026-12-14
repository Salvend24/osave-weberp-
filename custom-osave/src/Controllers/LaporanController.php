<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Middleware\BranchScopeMiddleware;
use App\Middleware\RbacMiddleware;
use App\Repositories\JurnalRepository;
use App\Repositories\StokRepository;
use App\Repositories\TransaksiRepository;
use PDO;

class LaporanController
{
    public function __construct(
        private PDO $db,
        private ?PDO $dbCore,
        private JurnalRepository $jurnalRepo,
        private StokRepository $stokRepo,
        private TransaksiRepository $trxRepo,
        private array $config
    ) {}

    public function dashboard(): void
    {
        AuthMiddleware::requireLogin($this->config['base_url']);

        $branchFilter = BranchScopeMiddleware::resolveBranchFilter();
        $pnlSummary   = $this->jurnalRepo->getBranchPnlSummary($branchFilter);
        $alerts       = $this->stokRepo->getReplenishmentAlerts();
        $recentTrx    = $this->trxRepo->getRecentTransactions($branchFilter, 8);
        $coreOnline   = $this->dbCore instanceof PDO;

        $pageTitle = 'Dashboard Utama — O!Save Web ERP';
        $config    = $this->config;
        require __DIR__ . '/../../views/laporan/dashboard.php';
    }

    public function index(): void
    {
        AuthMiddleware::requireLogin($this->config['base_url']);
        RbacMiddleware::requirePermission([
            'lihat_dashboard_eksekutif', 'lihat_jurnal', 'lihat_log_audit'
        ], $this->config['base_url']);

        $branchFilter = BranchScopeMiddleware::resolveBranchFilter();
        $pnlSummary   = $this->jurnalRepo->getBranchPnlSummary($branchFilter);
        $journals     = $this->jurnalRepo->getRecentJournals($branchFilter, 40);
        $auditLogs    = $this->jurnalRepo->getAuditLogs($branchFilter, 50);
        $fefoStocks   = $this->stokRepo->getAllBranchStocks($branchFilter);

        $pageTitle = 'Laporan Laba Rugi (P&L), Jurnal Umum & Audit Log';
        $config    = $this->config;
        require __DIR__ . '/../../views/laporan/index.php';
    }
}
