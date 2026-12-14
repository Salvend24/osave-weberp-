<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

class PengadaanRepository
{
    public function __construct(private PDO $db) {}

    public function getSuppliers(): array
    {
        return $this->db->query("SELECT * FROM pemasok WHERE aktif = 1 ORDER BY nama_pemasok ASC")->fetchAll();
    }

    public function getProductsForPo(): array
    {
        return $this->db->query("
            SELECT p.id, p.sku, p.nama_produk, p.hpp_rata_rata,
                   COALESCE(sp.isi_per_satuan, 1) AS isi_per_karton,
                   (p.hpp_rata_rata * COALESCE(sp.isi_per_satuan, 1)) AS estimasi_harga_karton
            FROM produk p
            LEFT JOIN satuan_produk sp ON sp.id_produk = p.id AND sp.nama_satuan = 'KARTON'
            WHERE p.aktif = 1
            ORDER BY p.nama_produk ASC
        ")->fetchAll();
    }

    public function getPurchaseOrders(): array
    {
        $rows = $this->db->query("
            SELECT po.*, s.nama_pemasok, s.tempo_hari, c.nama_cabang AS tujuan_nama,
                   u1.nama_lengkap AS pembuat_nama, u2.nama_lengkap AS penyetuju_nama
            FROM pesanan_pembelian po
            JOIN pemasok s ON s.id = po.id_pemasok
            JOIN cabang c ON c.id = po.id_cabang_tujuan
            JOIN pengguna u1 ON u1.id = po.dibuat_oleh
            LEFT JOIN pengguna u2 ON u2.id = po.disetujui_oleh
            ORDER BY po.id DESC LIMIT 30
        ")->fetchAll();

        $stmtDet = $this->db->prepare("
            SELECT d.*, p.sku, p.nama_produk
            FROM detail_pesanan_pembelian d
            JOIN produk p ON p.id = d.id_produk
            WHERE d.id_po = :po
        ");
        foreach ($rows as &$r) {
            $stmtDet->execute([':po' => $r['id']]);
            $r['items'] = $stmtDet->fetchAll();
        }
        return $rows;
    }

    public function getApprovedPOsForReceiving(): array
    {
        $rows = $this->db->query("
            SELECT po.id, po.no_po, po.tgl_pesan, po.status, s.nama_pemasok
            FROM pesanan_pembelian po
            JOIN pemasok s ON s.id = po.id_pemasok
            WHERE po.status IN ('DISETUJUI', 'DITERIMA_SEBAGIAN')
            ORDER BY po.id DESC
        ")->fetchAll();

        // BLIND RECEIVING: Sengaja TIDAK mengembalikan kolom jml_pesan_karton atau harga_beli_karton!
        $stmtDet = $this->db->prepare("
            SELECT d.id_produk, p.sku, p.nama_produk
            FROM detail_pesanan_pembelian d
            JOIN produk p ON p.id = d.id_produk
            WHERE d.id_po = :po
        ");
        foreach ($rows as &$r) {
            $stmtDet->execute([':po' => $r['id']]);
            $r['items_blind'] = $stmtDet->fetchAll();
        }
        return $rows;
    }

    public function getGoodsReceipts(): array
    {
        $rows = $this->db->query("
            SELECT gr.*, po.no_po, po.total_nilai AS po_total, s.nama_pemasok, s.tempo_hari,
                   u.nama_lengkap AS penerima_nama
            FROM penerimaan_barang gr
            JOIN pesanan_pembelian po ON po.id = gr.id_po
            JOIN pemasok s ON s.id = po.id_pemasok
            JOIN pengguna u ON u.id = gr.diterima_oleh
            ORDER BY gr.id DESC LIMIT 30
        ")->fetchAll();

        $stmtDet = $this->db->prepare("
            SELECT d.*, p.sku, p.nama_produk
            FROM detail_penerimaan_barang d
            JOIN produk p ON p.id = d.id_produk
            WHERE d.id_penerimaan = :gr
        ");
        foreach ($rows as &$r) {
            $stmtDet->execute([':gr' => $r['id']]);
            $r['items'] = $stmtDet->fetchAll();
        }
        return $rows;
    }

    public function getPurchaseInvoices(): array
    {
        return $this->db->query("
            SELECT fp.*, po.no_po, po.total_nilai AS nilai_po, gr.no_terima,
                   s.nama_pemasok, u.nama_lengkap AS verifikator_nama
            FROM faktur_pembelian fp
            JOIN pesanan_pembelian po ON po.id = fp.id_po
            JOIN penerimaan_barang gr ON gr.id = fp.id_penerimaan
            JOIN pemasok s ON s.id = po.id_pemasok
            LEFT JOIN pengguna u ON u.id = fp.diverifikasi_oleh
            ORDER BY fp.id DESC LIMIT 30
        ")->fetchAll();
    }
}
