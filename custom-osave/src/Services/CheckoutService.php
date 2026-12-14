<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\StokRepository;
use App\Repositories\TransaksiRepository;
use PDO;

/**
 * Proses Checkout POS secara atomik (ACID):
 * - Lock stok cabang (SELECT ... FOR UPDATE)
 * - Auto-Break Karton -> Pcs jika stok eceran tidak cukup
 * - Snapshot HPP saat jual
 * - Opsional penerbitan Faktur Penjualan B2B (+ PPN Keluaran)
 * - Posting Jurnal Otomatis (Kas, Pendapatan, HPP, Persediaan)
 */
class CheckoutService
{
    public function __construct(
        private PDO $db,
        private StokRepository $stokRepo,
        private TransaksiRepository $trxRepo,
        private JournalBridgeService $journalService,
        private AuditLogService $auditService,
        private float $ppnRate = 0.11
    ) {}

    /**
     * @param array<int, array{id_produk:int, qty:int}> $cartItems
     */
    public function processCheckout(
        int $branchId,
        int $shiftId,
        int $kasirId,
        array $cartItems,
        string $metodeBayar,
        bool $isB2b = false,
        string $namaPelanggan = '',
        string $npwpPelanggan = ''
    ): array {
        if (empty($cartItems)) {
            throw new \InvalidArgumentException('Keranjang belanja masih kosong.');
        }

        $allowedMethods = ['TUNAI', 'QRIS', 'DEBIT'];
        if (!in_array($metodeBayar, $allowedMethods, true)) {
            throw new \InvalidArgumentException('Metode pembayaran tidak valid.');
        }

        $this->db->beginTransaction();
        try {
            $subtotalBelanja = 0.0;
            $totalHpp        = 0.0;
            $autoBreaks      = [];
            $preparedDetails = [];

            foreach ($cartItems as $item) {
                $productId = (int)($item['id_produk'] ?? 0);
                $qtyPcs    = (int)($item['qty'] ?? 0);
                if ($productId <= 0 || $qtyPcs <= 0) {
                    continue;
                }

                $stock = $this->stokRepo->lockBranchStock($branchId, $productId);
                if (!$stock) {
                    throw new \RuntimeException("Stok produk ID {$productId} belum tersedia di cabang ini.");
                }

                $jmlKarton     = (int)$stock['jml_karton'];
                $jmlPcs        = (int)$stock['jml_pcs'];
                $isiPerKarton  = max(1, (int)$stock['isi_per_karton']);
                $kartonDipecah = 0;

                // AUTO-BREAK UoM: Pecah karton ke pcs secara otomatis jika stok eceran kurang
                while ($jmlPcs < $qtyPcs && $jmlKarton > 0) {
                    $jmlKarton--;
                    $jmlPcs += $isiPerKarton;
                    $kartonDipecah++;
                }

                if ($jmlPcs < $qtyPcs) {
                    throw new \RuntimeException(
                        "Stok tidak mencukupi untuk {$stock['nama_produk']} (Tersedia: {$jmlPcs} pcs, Diminta: {$qtyPcs} pcs)."
                    );
                }

                $jmlPcs -= $qtyPcs;
                $this->stokRepo->updateStock($branchId, $productId, $jmlKarton, $jmlPcs);

                if ($kartonDipecah > 0) {
                    $autoBreaks[] = [
                        'sku'            => $stock['sku'],
                        'nama_produk'    => $stock['nama_produk'],
                        'karton_dipecah' => $kartonDipecah,
                        'isi_per_karton' => $isiPerKarton,
                    ];
                }

                $hargaEdlp   = (float)$stock['harga_edlp'];
                $hppSaatJual = (float)$stock['hpp_rata_rata'];
                $lineSub     = round($hargaEdlp * $qtyPcs, 2);

                $subtotalBelanja += $lineSub;
                $totalHpp        += round($hppSaatJual * $qtyPcs, 2);

                $preparedDetails[] = [
                    ':id_produk'     => $productId,
                    ':jml_pcs'       => $qtyPcs,
                    ':harga'         => $hargaEdlp,
                    ':hpp_saat_jual' => $hppSaatJual,
                    ':subtotal'      => $lineSub,
                ];
            }

            if (empty($preparedDetails)) {
                throw new \InvalidArgumentException('Tidak ada item valid di keranjang.');
            }

            $ppnKeluaran = $isB2b ? round($subtotalBelanja * $this->ppnRate, 2) : 0.0;
            $totalAkhir  = round($subtotalBelanja + $ppnKeluaran, 2);
            $noStruk     = 'STR-' . $branchId . '-' . date('YmdHis') . '-' . random_int(10, 99);

            $trxId = $this->trxRepo->insertPosTransaction([
                'id_cabang'     => $branchId,
                'id_shift'      => $shiftId,
                'id_kasir'      => $kasirId,
                'no_struk'      => $noStruk,
                'total'         => $totalAkhir,
                'metode_bayar'  => $metodeBayar,
                'is_faktur_b2b' => $isB2b ? 1 : 0,
            ]);

            foreach ($preparedDetails as $det) {
                $det[':id_transaksi'] = $trxId;
                $this->trxRepo->insertPosDetail($det);
            }

            $noFaktur = null;
            if ($isB2b) {
                $noFaktur = 'INV-B2B-' . date('Ymd') . '-' . str_pad((string)$trxId, 4, '0', STR_PAD_LEFT);
                $this->trxRepo->insertSalesInvoice([
                    ':no_faktur'      => $noFaktur,
                    ':id_cabang'      => $branchId,
                    ':id_transaksi'   => $trxId,
                    ':nama_pelanggan' => $namaPelanggan !== '' ? $namaPelanggan : 'Pelanggan Grosir B2B',
                    ':npwp_pelanggan' => $npwpPelanggan !== '' ? $npwpPelanggan : null,
                    ':subtotal'       => $subtotalBelanja,
                    ':ppn_keluaran'   => $ppnKeluaran,
                    ':total_akhir'    => $totalAkhir,
                    ':status_bayar'   => 'LUNAS',
                    ':jatuh_tempo'    => date('Y-m-d'),
                    ':dibuat_oleh'    => $kasirId,
                ]);
            }

            // Posting Jurnal Otomatis (Kas, Pendapatan, PPN Keluaran jika B2B, HPP, Persediaan)
            $akunKas = ($metodeBayar === 'TUNAI') ? '1101' : '1102';
            $akunRev = $isB2b ? '4102' : '4101';

            $journalLines = [
                [
                    'kode_akun'  => $akunKas,
                    'debit'      => $totalAkhir,
                    'kredit'     => 0.0,
                    'keterangan' => "Penerimaan POS {$noStruk} ({$metodeBayar})",
                ],
                [
                    'kode_akun'  => $akunRev,
                    'debit'      => 0.0,
                    'kredit'     => $subtotalBelanja,
                    'keterangan' => "Penjualan {$noStruk}",
                ],
            ];

            if ($ppnKeluaran > 0) {
                $journalLines[] = [
                    'kode_akun'  => '2201',
                    'debit'      => 0.0,
                    'kredit'     => $ppnKeluaran,
                    'keterangan' => "PPN Keluaran Faktur {$noFaktur}",
                ];
            }

            if ($totalHpp > 0) {
                $journalLines[] = [
                    'kode_akun'  => '5101',
                    'debit'      => $totalHpp,
                    'kredit'     => 0.0,
                    'keterangan' => "HPP Penjualan {$noStruk}",
                ];
                $journalLines[] = [
                    'kode_akun'  => '1201',
                    'debit'      => 0.0,
                    'kredit'     => $totalHpp,
                    'keterangan' => "Pengurangan Persediaan {$noStruk}",
                ];
            }

            $this->journalService->postBalanced($branchId, 'PENJUALAN_POS', $trxId, $journalLines);

            $this->auditService->log($kasirId, $branchId, 'CHECKOUT_POS', 'transaksi_pos', $trxId, [
                'no_struk'    => $noStruk,
                'total'       => $totalAkhir,
                'metode'      => $metodeBayar,
                'auto_breaks' => $autoBreaks,
                'no_faktur'   => $noFaktur,
            ]);

            $this->db->commit();

            return [
                'id_transaksi' => $trxId,
                'no_struk'     => $noStruk,
                'no_faktur'    => $noFaktur,
                'total'        => $totalAkhir,
                'auto_breaks'  => $autoBreaks,
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
