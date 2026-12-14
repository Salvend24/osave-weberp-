<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Middleware\RbacMiddleware;
use App\Repositories\PengadaanRepository;
use App\Services\ThreeWayMatchService;

class PengadaanController
{
    public function __construct(
        private PengadaanRepository $pengadaanRepo,
        private ThreeWayMatchService $matchService,
        private array $config
    ) {}

    public function index(): void
    {
        AuthMiddleware::requireLogin($this->config['base_url']);
        RbacMiddleware::requirePermission([
            'buat_po', 'setujui_po_besar', 'blind_receiving', 'verifikasi_3way', 'bayar_utang'
        ], $this->config['base_url']);

        $suppliers     = $this->pengadaanRepo->getSuppliers();
        $products      = $this->pengadaanRepo->getProductsForPo();
        $purchaseOrders = $this->pengadaanRepo->getPurchaseOrders();
        $approvedPos   = $this->pengadaanRepo->getApprovedPOsForReceiving();
        $goodsReceipts = $this->pengadaanRepo->getGoodsReceipts();
        $invoices      = $this->pengadaanRepo->getPurchaseInvoices();

        $pageTitle = 'Pengadaan (PO), Blind Receiving & 3-Way Matching';
        $config    = $this->config;
        require __DIR__ . '/../../views/backoffice/pengadaan.php';
    }

    public function createPo(): void
    {
        AuthMiddleware::requireLogin($this->config['base_url']);
        RbacMiddleware::requirePermission('buat_po', $this->config['base_url']);

        $user = AuthMiddleware::user();
        try {
            $supplierId = (int)($_POST['id_pemasok'] ?? 0);
            $productId  = (int)($_POST['id_produk'] ?? 0);
            $qtyKarton  = (int)($_POST['jml_pesan_karton'] ?? 0);
            $hargaKarton = (float)($_POST['harga_beli_karton'] ?? 0);

            $res = $this->matchService->createPurchaseOrder($supplierId, 1, $user['id'], [[
                'id_produk'         => $productId,
                'jml_pesan_karton'  => $qtyKarton,
                'harga_beli_karton' => $hargaKarton,
            ]]);
            $_SESSION['flash_success'] = "PO {$res['no_po']} dibuat (Total Rp " .
                number_format($res['total'], 0, ',', '.') . ") dengan status: {$res['status']}.";
        } catch (\Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }
        header('Location: ' . $this->config['base_url'] . '/index.php?route=pengadaan');
        exit;
    }

    public function approvePo(): void
    {
        AuthMiddleware::requireLogin($this->config['base_url']);
        RbacMiddleware::requirePermission('setujui_po_besar', $this->config['base_url']);

        $user = AuthMiddleware::user();
        try {
            $poId = (int)($_POST['id_po'] ?? 0);
            $this->matchService->approvePurchaseOrder($poId, $user['id']);
            $_SESSION['flash_success'] = "PO #{$poId} telah DISETUJUI oleh Owner / Direksi.";
        } catch (\Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }
        header('Location: ' . $this->config['base_url'] . '/index.php?route=pengadaan');
        exit;
    }

    public function blindReceive(): void
    {
        AuthMiddleware::requireLogin($this->config['base_url']);
        RbacMiddleware::requirePermission('blind_receiving', $this->config['base_url']);

        $user = AuthMiddleware::user();
        try {
            $poId    = (int)($_POST['id_po'] ?? 0);
            $catatan = trim((string)($_POST['catatan'] ?? ''));
            $pids    = $_POST['id_produk'] ?? [];
            $qtys    = $_POST['jml_aktual_karton'] ?? [];
            $batches = $_POST['no_batch'] ?? [];
            $exps    = $_POST['tgl_kadaluarsa'] ?? [];

            $items = [];
            for ($i = 0; $i < count($pids); $i++) {
                $items[] = [
                    'id_produk'         => (int)$pids[$i],
                    'jml_aktual_karton' => (int)($qtys[$i] ?? 0),
                    'no_batch'          => $batches[$i] ?? '',
                    'tgl_kadaluarsa'    => $exps[$i] ?? '',
                ];
            }

            $res = $this->matchService->recordBlindReceiving($poId, $user['id'], $items, $catatan);
            $_SESSION['flash_success'] = "Blind Receiving {$res['no_terima']} berhasil disimpan & stok DC bertambah.";
        } catch (\Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }
        header('Location: ' . $this->config['base_url'] . '/index.php?route=pengadaan');
        exit;
    }

    public function verifyInvoice(): void
    {
        AuthMiddleware::requireLogin($this->config['base_url']);
        RbacMiddleware::requirePermission('verifikasi_3way', $this->config['base_url']);

        $user = AuthMiddleware::user();
        try {
            $poId     = (int)($_POST['id_po'] ?? 0);
            $grId     = (int)($_POST['id_penerimaan'] ?? 0);
            $noFaktur = trim((string)($_POST['no_faktur_pemasok'] ?? ''));
            $nilai    = (float)($_POST['nilai_tagihan'] ?? 0);
            $ppn      = (float)($_POST['ppn_masukan'] ?? 0);

            $res = $this->matchService->verifyAndPostPurchaseInvoice(
                $poId, $grId, $noFaktur, $nilai, $ppn, $user['id']
            );
            if ($res['status'] === 'TERPOSTING') {
                $_SESSION['flash_success'] = "3-Way Matching COCOK! Faktur {$noFaktur} diposting & Jurnal Utang Usaha (AP) tercatat.";
            } else {
                $_SESSION['flash_error'] = "3-Way Matching GAGAL (HOLD / DITAHAN_SELISIH): {$res['catatan']}";
            }
        } catch (\Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }
        header('Location: ' . $this->config['base_url'] . '/index.php?route=pengadaan');
        exit;
    }

    public function payInvoice(): void
    {
        AuthMiddleware::requireLogin($this->config['base_url']);
        RbacMiddleware::requirePermission('bayar_utang', $this->config['base_url']);

        $user = AuthMiddleware::user();
        try {
            $fakturId = (int)($_POST['id_faktur'] ?? 0);
            $this->matchService->payPurchaseInvoice($fakturId, $user['id']);
            $_SESSION['flash_success'] = "Faktur pembelian #{$fakturId} berhasil dibayar (LUNAS) & jurnal pelunasan tercatat.";
        } catch (\Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }
        header('Location: ' . $this->config['base_url'] . '/index.php?route=pengadaan');
        exit;
    }
}
