<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Middleware\BranchScopeMiddleware;
use App\Middleware\RbacMiddleware;
use App\Repositories\StokRepository;
use App\Services\ReplenishmentService;
use PDO;

class GudangController
{
    public function __construct(
        private PDO $db,
        private StokRepository $stokRepo,
        private ReplenishmentService $replenishService,
        private array $config
    ) {}

    public function index(): void
    {
        AuthMiddleware::requireLogin($this->config['base_url']);
        RbacMiddleware::requirePermission([
            'buat_transfer', 'terima_transfer', 'opname_dc', 'opname_toko', 'lihat_dashboard_eksekutif'
        ], $this->config['base_url']);

        $branchFilter = BranchScopeMiddleware::resolveBranchFilter();
        $stocks       = $this->stokRepo->getAllBranchStocks($branchFilter);
        $alerts       = $this->stokRepo->getReplenishmentAlerts();
        $transfers    = $this->stokRepo->getTransfers($branchFilter);

        $stores   = $this->db->query("SELECT * FROM cabang WHERE tipe = 'TOKO' AND aktif = 1")->fetchAll();
        $products = $this->stokRepo->getProductsWithBranchStock(1); // Stok DC

        $pageTitle = 'Manajemen Gudang (DC), Auto-Replenishment & Transfer Stok';
        $config    = $this->config;
        require __DIR__ . '/../../views/backoffice/gudang.php';
    }

    public function createTransfer(): void
    {
        AuthMiddleware::requireLogin($this->config['base_url']);
        RbacMiddleware::requirePermission('buat_transfer', $this->config['base_url']);

        $user = AuthMiddleware::user();
        try {
            $targetBranch = (int)($_POST['ke_cabang'] ?? 0);
            $productId    = (int)($_POST['id_produk'] ?? 0);
            $qtyKarton    = (int)($_POST['jml_karton'] ?? 0);

            $res = $this->replenishService->createTransferFromDc(1, $targetBranch, $user['id'], $productId, $qtyKarton);
            $_SESSION['flash_success'] = "Transfer Stok {$res['no_transfer']} dikirim dari DC ke cabang tujuan (status: DALAM_PENGIRIMAN).";
        } catch (\Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }
        header('Location: ' . $this->config['base_url'] . '/index.php?route=gudang');
        exit;
    }

    public function receiveTransfer(): void
    {
        AuthMiddleware::requireLogin($this->config['base_url']);
        RbacMiddleware::requirePermission('terima_transfer', $this->config['base_url']);

        $user     = AuthMiddleware::user();
        $branchId = BranchScopeMiddleware::activeBranchId();
        try {
            $transferId = (int)($_POST['id_transfer'] ?? 0);
            $this->replenishService->confirmReceiveTransfer($transferId, $user['id'], $branchId);
            $_SESSION['flash_success'] = "Transfer Stok #{$transferId} telah DITERIMA dan stok cabang otomatis bertambah.";
        } catch (\Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }
        header('Location: ' . $this->config['base_url'] . '/index.php?route=gudang');
        exit;
    }
}
