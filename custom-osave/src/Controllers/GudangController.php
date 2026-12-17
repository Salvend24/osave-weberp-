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

        $stores         = $this->db->query("SELECT * FROM cabang WHERE tipe = 'TOKO' AND aktif = 1")->fetchAll();
        $products       = $this->stokRepo->getProductsWithBranchStock(1); // Stok DC
        $activeBranchId = BranchScopeMiddleware::activeBranchId();
        $opnameProducts = $this->stokRepo->getProductsWithBranchStock($activeBranchId);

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

    public function stockOpname(): void
    {
        AuthMiddleware::requireLogin($this->config['base_url']);
        RbacMiddleware::requirePermission(['opname_dc', 'opname_toko'], $this->config['base_url']);

        $user     = AuthMiddleware::user();
        $branchId = BranchScopeMiddleware::activeBranchId();
        try {
            $productId    = (int)($_POST['id_produk'] ?? 0);
            $aktualKarton = (int)($_POST['aktual_karton'] ?? 0);
            $aktualPcs    = (int)($_POST['aktual_pcs'] ?? 0);
            $catatan      = trim((string)($_POST['catatan'] ?? 'Stock Opname berkala'));

            $res = $this->replenishService->recordStockOpname(
                $branchId,
                $user['id'],
                $productId,
                $aktualKarton,
                $aktualPcs,
                $catatan
            );
            $selisih = $res['selisih_pcs'];
            if ($selisih === 0) {
                $_SESSION['flash_success'] = "Stock Opname {$res['nama_produk']} COCOK (selisih 0 pcs).";
            } else {
                $tanda = $selisih > 0 ? "+{$selisih}" : (string)$selisih;
                $_SESSION['flash_success'] = "Stock Opname {$res['nama_produk']} tersimpan! Selisih {$tanda} pcs (Rp " .
                    number_format($res['nilai_selisih'], 0, ',', '.') . ") telah disesuaikan & dijurnal ke Buku Besar + webERP Core.";
            }
        } catch (\Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }
        header('Location: ' . $this->config['base_url'] . '/index.php?route=gudang');
        exit;
    }
}
