<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Middleware\BranchScopeMiddleware;
use App\Middleware\RbacMiddleware;
use App\Repositories\StokRepository;
use App\Repositories\TransaksiRepository;
use App\Services\CheckoutService;

class PosController
{
    public function __construct(
        private StokRepository $stokRepo,
        private TransaksiRepository $trxRepo,
        private CheckoutService $checkoutService,
        private array $config
    ) {}

    public function index(): void
    {
        AuthMiddleware::requireLogin($this->config['base_url']);
        RbacMiddleware::requirePermission(['transaksi_pos', 'buat_faktur_jual'], $this->config['base_url']);

        $user     = AuthMiddleware::user();
        $branchId = BranchScopeMiddleware::activeBranchId();
        $shift    = $this->trxRepo->getOpenShift($branchId, $user['id']);
        $products = $this->stokRepo->getProductsWithBranchStock($branchId);
        $recentTrx = $this->trxRepo->getRecentTransactions($branchId, 10);

        $pageTitle = 'POS Kasir Cepat & Auto-Break UoM';
        $config    = $this->config;
        require __DIR__ . '/../../views/pos/index.php';
    }

    public function checkout(): void
    {
        AuthMiddleware::requireLogin($this->config['base_url']);
        RbacMiddleware::requirePermission(['transaksi_pos', 'buat_faktur_jual'], $this->config['base_url']);

        $user     = AuthMiddleware::user();
        $branchId = BranchScopeMiddleware::activeBranchId();

        try {
            $shift = $this->trxRepo->getOpenShift($branchId, $user['id']);
            if (!$shift) {
                throw new \RuntimeException('Shift kasir belum dibuka! Silakan buka shift terlebih dahulu.');
            }

            $cartJson = (string)($_POST['cart_json'] ?? '[]');
            $cartItems = json_decode($cartJson, true);
            if (!is_array($cartItems) || empty($cartItems)) {
                throw new \InvalidArgumentException('Keranjang belanja kosong.');
            }

            $metodeBayar   = (string)($_POST['metode_bayar'] ?? 'TUNAI');
            $isB2b         = !empty($_POST['is_faktur_b2b']);
            $namaPelanggan = trim((string)($_POST['nama_pelanggan'] ?? ''));
            $npwpPelanggan = trim((string)($_POST['npwp_pelanggan'] ?? ''));

            $res = $this->checkoutService->processCheckout(
                $branchId,
                (int)$shift['id'],
                $user['id'],
                $cartItems,
                $metodeBayar,
                $isB2b,
                $namaPelanggan,
                $npwpPelanggan
            );

            $msg = "Transaksi {$res['no_struk']} berhasil! Total: Rp " . number_format($res['total'], 0, ',', '.');
            if (!empty($res['auto_breaks'])) {
                $parts = array_map(fn($ab) => "{$ab['nama_produk']} ({$ab['karton_dipecah']} karton → " . ($ab['karton_dipecah'] * $ab['isi_per_karton']) . " pcs)", $res['auto_breaks']);
                $msg .= ' | Auto-Break UoM aktif: ' . implode(', ', $parts);
            }
            if (!empty($res['no_faktur'])) {
                $msg .= " | Faktur B2B: {$res['no_faktur']}";
            }
            $_SESSION['flash_success'] = $msg;
            $_SESSION['last_trx_id']   = $res['id_transaksi'];
        } catch (\Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        header('Location: ' . $this->config['base_url'] . '/index.php?route=pos');
        exit;
    }

    public function receipt(): void
    {
        AuthMiddleware::requireLogin($this->config['base_url']);
        $trxId = (int)($_GET['id'] ?? 0);
        $trx   = $this->trxRepo->getTransactionWithDetails($trxId);
        if (!$trx) {
            http_response_code(404);
            echo 'Struk transaksi tidak ditemukan.';
            exit;
        }
        BranchScopeMiddleware::assertBranchAccess((int)$trx['id_cabang']);
        $config = $this->config;
        require __DIR__ . '/../../views/pos/struk.php';
    }
}
