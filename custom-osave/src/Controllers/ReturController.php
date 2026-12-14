<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Middleware\BranchScopeMiddleware;
use App\Middleware\RbacMiddleware;
use App\Repositories\StokRepository;
use App\Repositories\TransaksiRepository;
use App\Services\ReturnService;

class ReturController
{
    public function __construct(
        private StokRepository $stokRepo,
        private TransaksiRepository $trxRepo,
        private ReturnService $returnService,
        private array $config
    ) {}

    public function index(): void
    {
        AuthMiddleware::requireLogin($this->config['base_url']);
        RbacMiddleware::requirePermission(['retur_kecil', 'setujui_retur_pin'], $this->config['base_url']);

        $branchId = BranchScopeMiddleware::activeBranchId();
        $products = $this->stokRepo->getProductsWithBranchStock($branchId);
        $returns  = $this->trxRepo->getRecentReturns($branchId, 20);

        $pageTitle = 'Retur Tanpa Struk (Unconditional Return)';
        $config    = $this->config;
        require __DIR__ . '/../../views/pos/retur.php';
    }

    public function store(): void
    {
        AuthMiddleware::requireLogin($this->config['base_url']);
        RbacMiddleware::requirePermission(['retur_kecil', 'setujui_retur_pin'], $this->config['base_url']);

        $user     = AuthMiddleware::user();
        $branchId = BranchScopeMiddleware::activeBranchId();

        try {
            $productId  = (int)($_POST['id_produk'] ?? 0);
            $qtyPcs     = (int)($_POST['jml_pcs'] ?? 0);
            $kondisi    = (string)($_POST['kondisi'] ?? 'LAYAK_JUAL');
            $alasan     = trim((string)($_POST['alasan'] ?? ''));
            $pinManajer = isset($_POST['pin_manajer']) ? (string)$_POST['pin_manajer'] : null;

            $res = $this->returnService->processUnconditionalReturn(
                $branchId,
                $user['id'],
                $productId,
                $qtyPcs,
                $kondisi,
                $alasan,
                $pinManajer
            );

            $pinInfo = $res['pin_verified'] ? ' (Otorisasi PIN Store Manager VALID)' : ' (Dalam batas kasir)';
            $_SESSION['flash_success'] = "Retur {$res['no_retur']} berhasil diproses! Refund: Rp " .
                number_format($res['nilai_refund'], 0, ',', '.') . " | Kondisi: {$res['kondisi']}{$pinInfo}";
        } catch (\Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        header('Location: ' . $this->config['base_url'] . '/index.php?route=retur');
        exit;
    }
}
