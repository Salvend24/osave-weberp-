<?php
require_once __DIR__ . '/config/database.php';

echo "<h3>Tes Integrasi webERP Core + Modul Kustom O!Save</h3>";

// 1. Cek data produk & stok dari database kustom O!Save
$stmt = $dbOsave->query("SELECT sku, nama_produk, harga_edlp FROM produk");
$produk = $stmt->fetchAll();

echo "<p><strong>Koneksi osave_weberp_id: BERHASIL</strong> (" . count($produk) . " produk ditemukan)</p>";
echo "<ul>";
foreach ($produk as $p) {
    echo "<li>{$p['sku']} - {$p['nama_produk']} (Rp " . number_format($p['harga_edlp'], 0, ',', '.') . ")</li>";
}
echo "</ul>";

// 2. Cek tabel lokasi bawaan webERP asli
if ($dbCore instanceof PDO) {
    $stmtCore = $dbCore->query("SELECT loccode, locationname FROM locations LIMIT 5");
    $lokasi = $stmtCore->fetchAll();

    echo "<p><strong>Koneksi osave_core (webERP Asli): BERHASIL</strong> (" . count($lokasi) . " lokasi ditemukan)</p>";
    echo "<ul>";
    foreach ($lokasi as $l) {
        echo "<li>{$l['loccode']} - {$l['locationname']}</li>";
    }
    echo "</ul>";
} else {
    echo "<p><strong>Koneksi osave_core (webERP Asli): BELUM TERSEDIA</strong> — Jalankan Langkah 2 & 3 (ekstrak webERP ke <code>weberp-core/</code> dan selesaikan Installer Wizard dengan nama database <code>osave_core</code>).</p>";
    if (!empty($dbCoreError)) {
        echo "<p><small>Detail: " . htmlspecialchars($dbCoreError) . "</small></p>";
    }
}
