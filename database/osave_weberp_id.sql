-- MySQL dump 10.13  Distrib 8.4.3, for Win64 (x86_64)
--
-- Host: localhost    Database: osave_weberp_id
-- ------------------------------------------------------
-- Server version	8.4.3

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `absensi_staf`
--

DROP TABLE IF EXISTS `absensi_staf`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `absensi_staf` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_cabang` int unsigned NOT NULL,
  `id_pengguna` int unsigned NOT NULL,
  `tanggal` date NOT NULL,
  `jam_masuk` datetime DEFAULT NULL,
  `jam_keluar` datetime DEFAULT NULL,
  `status` enum('HADIR','IZIN','SAKIT','ALPA') NOT NULL DEFAULT 'HADIR',
  `catatan` varchar(255) DEFAULT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_absen_user_tgl` (`id_pengguna`,`tanggal`),
  KEY `fk_absen_cabang` (`id_cabang`),
  CONSTRAINT `fk_absen_cabang` FOREIGN KEY (`id_cabang`) REFERENCES `cabang` (`id`),
  CONSTRAINT `fk_absen_user` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `absensi_staf`
--

LOCK TABLES `absensi_staf` WRITE;
/*!40000 ALTER TABLE `absensi_staf` DISABLE KEYS */;
/*!40000 ALTER TABLE `absensi_staf` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cabang`
--

DROP TABLE IF EXISTS `cabang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cabang` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `kode_cabang` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Pemetaan ke locations.loccode di webERP',
  `nama_cabang` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipe` enum('DC','TOKO') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'TOKO',
  `alamat` text COLLATE utf8mb4_unicode_ci,
  `aktif` tinyint(1) NOT NULL DEFAULT '1',
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diperbarui_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cabang_kode` (`kode_cabang`),
  KEY `idx_cabang_tipe` (`tipe`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cabang`
--

LOCK TABLES `cabang` WRITE;
/*!40000 ALTER TABLE `cabang` DISABLE KEYS */;
INSERT INTO `cabang` VALUES (1,'DC-BKS','Gudang Pusat (DC) Bekasi','DC','Kawasan Industri Narogong, Bekasi',1,'2026-12-14 05:48:27','2026-12-14 05:48:27'),(2,'STR-001','O!Save Cabang Rawalumbu','TOKO','Jl. Raya Pengasinan, Rawalumbu, Bekasi',1,'2026-12-14 05:48:27','2026-12-14 05:48:27'),(3,'STR-002','O!Save Cabang Kemang Pratama','TOKO','Jl. Kemang Pratama Raya, Bekasi',1,'2026-12-14 05:48:27','2026-12-14 05:48:27');
/*!40000 ALTER TABLE `cabang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `daftar_akun`
--

DROP TABLE IF EXISTS `daftar_akun`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `daftar_akun` (
  `kode_akun` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_akun` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipe_akun` enum('ASET','LIABILITAS','EKUITAS','PENDAPATAN','HPP','BEBAN') COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`kode_akun`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `daftar_akun`
--

LOCK TABLES `daftar_akun` WRITE;
/*!40000 ALTER TABLE `daftar_akun` DISABLE KEYS */;
INSERT INTO `daftar_akun` VALUES ('1101','Kas Toko (POS)','ASET'),('1102','Kas Bank Pusat','ASET'),('1201','Persediaan Barang Dagang','ASET'),('1301','PPN Masukan','ASET'),('2101','Utang Usaha (AP)','LIABILITAS'),('2201','PPN Keluaran','LIABILITAS'),('4101','Pendapatan Penjualan Ritel','PENDAPATAN'),('4102','Pendapatan Penjualan B2B','PENDAPATAN'),('4201','Beban Retur Penjualan','BEBAN'),('5101','Harga Pokok Penjualan (HPP)','HPP'),('5201','Beban Barang Rusak (Waste)','BEBAN'),('5301','Beban Gaji Operasional Toko','BEBAN');
/*!40000 ALTER TABLE `daftar_akun` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `detail_penerimaan_barang`
--

DROP TABLE IF EXISTS `detail_penerimaan_barang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `detail_penerimaan_barang` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_penerimaan` int unsigned NOT NULL,
  `id_produk` int unsigned NOT NULL,
  `jml_aktual_karton` int unsigned NOT NULL COMMENT 'Hasil hitung fisik aktual tanpa melihat Qty PO',
  `no_batch` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tgl_kadaluarsa` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_detail_penerimaan` (`id_penerimaan`),
  KEY `fk_detail_terima_produk` (`id_produk`),
  CONSTRAINT `fk_detail_terima_header` FOREIGN KEY (`id_penerimaan`) REFERENCES `penerimaan_barang` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_detail_terima_produk` FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `detail_penerimaan_barang`
--

LOCK TABLES `detail_penerimaan_barang` WRITE;
/*!40000 ALTER TABLE `detail_penerimaan_barang` DISABLE KEYS */;
/*!40000 ALTER TABLE `detail_penerimaan_barang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `detail_pesanan_pembelian`
--

DROP TABLE IF EXISTS `detail_pesanan_pembelian`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `detail_pesanan_pembelian` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_po` int unsigned NOT NULL,
  `id_produk` int unsigned NOT NULL,
  `jml_pesan_karton` int unsigned NOT NULL,
  `harga_beli_karton` decimal(15,2) NOT NULL,
  `subtotal` decimal(15,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_detail_po` (`id_po`),
  KEY `fk_detail_po_produk` (`id_produk`),
  CONSTRAINT `fk_detail_po_header` FOREIGN KEY (`id_po`) REFERENCES `pesanan_pembelian` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_detail_po_produk` FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `detail_pesanan_pembelian`
--

LOCK TABLES `detail_pesanan_pembelian` WRITE;
/*!40000 ALTER TABLE `detail_pesanan_pembelian` DISABLE KEYS */;
/*!40000 ALTER TABLE `detail_pesanan_pembelian` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `detail_transaksi_pos`
--

DROP TABLE IF EXISTS `detail_transaksi_pos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `detail_transaksi_pos` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_transaksi` int unsigned NOT NULL,
  `id_produk` int unsigned NOT NULL,
  `jml_pcs` int unsigned NOT NULL,
  `harga` decimal(15,2) NOT NULL COMMENT 'Harga EDLP saat terjual',
  `hpp_saat_jual` decimal(15,2) NOT NULL COMMENT 'Snapshot HPP saat terjual untuk akurasi Laba Rugi',
  `subtotal` decimal(15,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_detail_pos_trx` (`id_transaksi`),
  KEY `idx_detail_pos_produk` (`id_produk`),
  CONSTRAINT `fk_detail_pos_produk` FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id`),
  CONSTRAINT `fk_detail_pos_trx` FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi_pos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `detail_transaksi_pos`
--

LOCK TABLES `detail_transaksi_pos` WRITE;
/*!40000 ALTER TABLE `detail_transaksi_pos` DISABLE KEYS */;
/*!40000 ALTER TABLE `detail_transaksi_pos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `detail_transfer_stok`
--

DROP TABLE IF EXISTS `detail_transfer_stok`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `detail_transfer_stok` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_transfer` int unsigned NOT NULL,
  `id_produk` int unsigned NOT NULL,
  `jml_karton_kirim` int unsigned NOT NULL,
  `jml_karton_terima` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_detail_transfer` (`id_transfer`),
  KEY `fk_detail_tf_produk` (`id_produk`),
  CONSTRAINT `fk_detail_tf_header` FOREIGN KEY (`id_transfer`) REFERENCES `transfer_stok` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_detail_tf_produk` FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `detail_transfer_stok`
--

LOCK TABLES `detail_transfer_stok` WRITE;
/*!40000 ALTER TABLE `detail_transfer_stok` DISABLE KEYS */;
/*!40000 ALTER TABLE `detail_transfer_stok` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `faktur_pembelian`
--

DROP TABLE IF EXISTS `faktur_pembelian`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `faktur_pembelian` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_po` int unsigned NOT NULL,
  `id_penerimaan` int unsigned NOT NULL,
  `no_faktur_pemasok` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nilai_tagihan` decimal(15,2) NOT NULL,
  `ppn_masukan` decimal(15,2) NOT NULL DEFAULT '0.00',
  `status_cocok` enum('MENUNGGU','COCOK','DITAHAN_SELISIH','TERPOSTING','LUNAS') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'MENUNGGU',
  `catatan_selisih` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tgl_faktur` date NOT NULL,
  `jatuh_tempo` date NOT NULL,
  `diverifikasi_oleh` int unsigned DEFAULT NULL COMMENT 'Staf Finance (3-Way Matching)',
  `tgl_bayar` datetime DEFAULT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_faktur_pemasok_no` (`no_faktur_pemasok`),
  KEY `idx_faktur_beli_status_tempo` (`status_cocok`,`jatuh_tempo`),
  KEY `fk_faktur_beli_po` (`id_po`),
  KEY `fk_faktur_beli_terima` (`id_penerimaan`),
  KEY `fk_faktur_beli_verifikator` (`diverifikasi_oleh`),
  CONSTRAINT `fk_faktur_beli_po` FOREIGN KEY (`id_po`) REFERENCES `pesanan_pembelian` (`id`),
  CONSTRAINT `fk_faktur_beli_terima` FOREIGN KEY (`id_penerimaan`) REFERENCES `penerimaan_barang` (`id`),
  CONSTRAINT `fk_faktur_beli_verifikator` FOREIGN KEY (`diverifikasi_oleh`) REFERENCES `pengguna` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `faktur_pembelian`
--

LOCK TABLES `faktur_pembelian` WRITE;
/*!40000 ALTER TABLE `faktur_pembelian` DISABLE KEYS */;
/*!40000 ALTER TABLE `faktur_pembelian` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `faktur_penjualan`
--

DROP TABLE IF EXISTS `faktur_penjualan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `faktur_penjualan` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `no_faktur` varchar(35) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_cabang` int unsigned NOT NULL,
  `id_transaksi` int unsigned DEFAULT NULL,
  `nama_pelanggan` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Nama Warung / Kafe / Pelanggan Grosir B2B',
  `npwp_pelanggan` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subtotal` decimal(15,2) NOT NULL,
  `ppn_keluaran` decimal(15,2) NOT NULL DEFAULT '0.00',
  `total_akhir` decimal(15,2) NOT NULL,
  `status_bayar` enum('BELUM_BAYAR','SEBAGIAN','LUNAS','DIKREDITKAN') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'LUNAS',
  `jatuh_tempo` date DEFAULT NULL,
  `dibuat_oleh` int unsigned NOT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_faktur_jual_nomor` (`no_faktur`),
  KEY `idx_faktur_jual_cabang_status` (`id_cabang`,`status_bayar`),
  KEY `fk_faktur_jual_trx` (`id_transaksi`),
  KEY `fk_faktur_jual_pembuat` (`dibuat_oleh`),
  CONSTRAINT `fk_faktur_jual_cabang` FOREIGN KEY (`id_cabang`) REFERENCES `cabang` (`id`),
  CONSTRAINT `fk_faktur_jual_pembuat` FOREIGN KEY (`dibuat_oleh`) REFERENCES `pengguna` (`id`),
  CONSTRAINT `fk_faktur_jual_trx` FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi_pos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `faktur_penjualan`
--

LOCK TABLES `faktur_penjualan` WRITE;
/*!40000 ALTER TABLE `faktur_penjualan` DISABLE KEYS */;
/*!40000 ALTER TABLE `faktur_penjualan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jurnal_umum`
--

DROP TABLE IF EXISTS `jurnal_umum`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jurnal_umum` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_cabang` int unsigned NOT NULL,
  `jenis_ref` enum('PENJUALAN_POS','RETUR_BARANG','FAKTUR_PEMBELIAN','PEMBAYARAN_UTANG','BARANG_RUSAK','PENYESUAIAN','PENGGAJIAN') COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_ref` int unsigned NOT NULL,
  `kode_akun` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `debit` decimal(15,2) NOT NULL DEFAULT '0.00',
  `kredit` decimal(15,2) NOT NULL DEFAULT '0.00',
  `tgl_posting` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Permanen (Immutable): koreksi wajib pakai jurnal pembalik',
  PRIMARY KEY (`id`),
  KEY `idx_jurnal_cabang_tgl` (`id_cabang`,`tgl_posting`),
  KEY `idx_jurnal_akun_tgl` (`kode_akun`,`tgl_posting`),
  KEY `idx_jurnal_ref` (`jenis_ref`,`id_ref`),
  CONSTRAINT `fk_jurnal_akun` FOREIGN KEY (`kode_akun`) REFERENCES `daftar_akun` (`kode_akun`),
  CONSTRAINT `fk_jurnal_cabang` FOREIGN KEY (`id_cabang`) REFERENCES `cabang` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jurnal_umum`
--

LOCK TABLES `jurnal_umum` WRITE;
/*!40000 ALTER TABLE `jurnal_umum` DISABLE KEYS */;
/*!40000 ALTER TABLE `jurnal_umum` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `log_audit`
--

DROP TABLE IF EXISTS `log_audit`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `log_audit` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_pengguna` int unsigned DEFAULT NULL,
  `id_cabang` int unsigned DEFAULT NULL,
  `jenis_aksi` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Contoh: PIN_GAGAL, RETUR_DISETUJUI, VOID_TRANSAKSI, UBAH_HARGA',
  `nama_tabel` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `id_entitas` int unsigned DEFAULT NULL,
  `data_json` json DEFAULT NULL COMMENT 'Snapshot data sebelum & sesudah',
  `alamat_ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_cabang_waktu` (`id_cabang`,`dibuat_pada`),
  KEY `idx_audit_aksi` (`jenis_aksi`),
  KEY `fk_audit_pengguna` (`id_pengguna`),
  CONSTRAINT `fk_audit_cabang` FOREIGN KEY (`id_cabang`) REFERENCES `cabang` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_audit_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `log_audit`
--

LOCK TABLES `log_audit` WRITE;
/*!40000 ALTER TABLE `log_audit` DISABLE KEYS */;
INSERT INTO `log_audit` VALUES (1,1,1,'LOGIN_BERHASIL','pengguna',1,'{\"peran\": \"Super Admin / IT\", \"username\": \"admin_it\"}','::1','2026-12-14 10:15:28');
/*!40000 ALTER TABLE `log_audit` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pemasok`
--

DROP TABLE IF EXISTS `pemasok`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pemasok` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `kode` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_pemasok` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `narahubung` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telepon` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tempo_hari` smallint unsigned NOT NULL DEFAULT '14' COMMENT 'Termin pembayaran (TOP) dalam hari',
  `aktif` tinyint(1) NOT NULL DEFAULT '1',
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pemasok_kode` (`kode`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pemasok`
--

LOCK TABLES `pemasok` WRITE;
/*!40000 ALTER TABLE `pemasok` DISABLE KEYS */;
INSERT INTO `pemasok` VALUES (1,'SUP-001','PT Sumber Pangan Nusantara','Hendra Wijaya','0812-8800-1122',14,1,'2026-12-14 05:48:27'),(2,'SUP-002','CV Grosir Sembako Makmur','Lestari Putri','0813-7700-3344',30,1,'2026-12-14 05:48:27');
/*!40000 ALTER TABLE `pemasok` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `penerimaan_barang`
--

DROP TABLE IF EXISTS `penerimaan_barang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `penerimaan_barang` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `no_terima` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_po` int unsigned NOT NULL,
  `diterima_oleh` int unsigned NOT NULL COMMENT 'Staf Gudang DC (Mode Blind Receiving)',
  `tgl_terima` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `catatan` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_penerimaan_nomor` (`no_terima`),
  KEY `idx_penerimaan_po` (`id_po`),
  KEY `fk_penerimaan_petugas` (`diterima_oleh`),
  CONSTRAINT `fk_penerimaan_petugas` FOREIGN KEY (`diterima_oleh`) REFERENCES `pengguna` (`id`),
  CONSTRAINT `fk_penerimaan_po` FOREIGN KEY (`id_po`) REFERENCES `pesanan_pembelian` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `penerimaan_barang`
--

LOCK TABLES `penerimaan_barang` WRITE;
/*!40000 ALTER TABLE `penerimaan_barang` DISABLE KEYS */;
/*!40000 ALTER TABLE `penerimaan_barang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `penggajian_operasional`
--

DROP TABLE IF EXISTS `penggajian_operasional`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `penggajian_operasional` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_cabang` int unsigned NOT NULL,
  `periode` varchar(20) NOT NULL,
  `jumlah_staf` int unsigned NOT NULL DEFAULT '0',
  `total_hari_hadir` int unsigned NOT NULL DEFAULT '0',
  `tarif_harian` decimal(15,2) NOT NULL DEFAULT '150000.00',
  `total_beban_gaji` decimal(15,2) NOT NULL DEFAULT '0.00',
  `dibuat_oleh` int unsigned NOT NULL,
  `status` enum('DRAF','TERPOSTING') NOT NULL DEFAULT 'TERPOSTING',
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_gaji_cabang` (`id_cabang`),
  KEY `fk_gaji_user` (`dibuat_oleh`),
  CONSTRAINT `fk_gaji_cabang` FOREIGN KEY (`id_cabang`) REFERENCES `cabang` (`id`),
  CONSTRAINT `fk_gaji_user` FOREIGN KEY (`dibuat_oleh`) REFERENCES `pengguna` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `penggajian_operasional`
--

LOCK TABLES `penggajian_operasional` WRITE;
/*!40000 ALTER TABLE `penggajian_operasional` DISABLE KEYS */;
/*!40000 ALTER TABLE `penggajian_operasional` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pengguna`
--

DROP TABLE IF EXISTS `pengguna`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pengguna` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_cabang` int unsigned NOT NULL,
  `id_peran` int unsigned NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_lengkap` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `hash_password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Hash Bcrypt/Argon2id',
  `pin_manajer` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Hash PIN khusus Store Manager untuk otorisasi Retur/Void',
  `aktif` tinyint(1) NOT NULL DEFAULT '1',
  `login_terakhir` datetime DEFAULT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diperbarui_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pengguna_username` (`username`),
  KEY `idx_pengguna_cabang_peran` (`id_cabang`,`id_peran`),
  KEY `fk_pengguna_peran` (`id_peran`),
  CONSTRAINT `fk_pengguna_cabang` FOREIGN KEY (`id_cabang`) REFERENCES `cabang` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_pengguna_peran` FOREIGN KEY (`id_peran`) REFERENCES `peran` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pengguna`
--

LOCK TABLES `pengguna` WRITE;
/*!40000 ALTER TABLE `pengguna` DISABLE KEYS */;
INSERT INTO `pengguna` VALUES (1,1,1,'admin_it','Mohammad Satrio Putra','$2y$10$0VQX7/TAdaGRQOGetjKp1OC1zK64gumv0rXj6xsdE7oK5tbgnifCC',NULL,1,'2026-12-14 17:15:28','2026-12-14 05:48:27','2026-12-14 10:15:28'),(2,1,2,'proc_pusat','Rina Procurement','$2y$10$0VQX7/TAdaGRQOGetjKp1OC1zK64gumv0rXj6xsdE7oK5tbgnifCC',NULL,1,NULL,'2026-12-14 05:48:27','2026-12-14 10:14:25'),(3,1,3,'gudang_dc','Budi Warehouse DC','$2y$10$0VQX7/TAdaGRQOGetjKp1OC1zK64gumv0rXj6xsdE7oK5tbgnifCC',NULL,1,NULL,'2026-12-14 05:48:27','2026-12-14 10:14:25'),(4,1,4,'finance_hq','Siti Finance','$2y$10$0VQX7/TAdaGRQOGetjKp1OC1zK64gumv0rXj6xsdE7oK5tbgnifCC',NULL,1,NULL,'2026-12-14 05:48:27','2026-12-14 07:22:44'),(5,2,5,'mgr_rawalumbu','Andi Store Manager','$2y$10$0VQX7/TAdaGRQOGetjKp1OC1zK64gumv0rXj6xsdE7oK5tbgnifCC','$2y$10$kRXzg111Ew8SCCS2qSXC/.Fj4szCubqxxySoNoKTG.DY6t..d19Du',1,NULL,'2026-12-14 05:48:27','2026-12-14 10:14:25'),(6,2,6,'kasir_rl01','Dewi Kasir Rawalumbu','$2y$10$0VQX7/TAdaGRQOGetjKp1OC1zK64gumv0rXj6xsdE7oK5tbgnifCC',NULL,1,NULL,'2026-12-14 05:48:27','2026-12-14 10:14:25'),(7,1,7,'owner_osave','Direktur Utama','$2y$10$0VQX7/TAdaGRQOGetjKp1OC1zK64gumv0rXj6xsdE7oK5tbgnifCC',NULL,1,NULL,'2026-12-14 05:48:27','2026-12-14 10:14:25');
/*!40000 ALTER TABLE `pengguna` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `peran`
--

DROP TABLE IF EXISTS `peran`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `peran` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `nama_peran` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cakupan` enum('SEMUA_CABANG','KHUSUS_DC','CABANG_SENDIRI') COLLATE utf8mb4_unicode_ci NOT NULL,
  `deskripsi` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hak_akses` json NOT NULL COMMENT 'Daftar hak akses granular RBAC',
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_peran_nama` (`nama_peran`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `peran`
--

LOCK TABLES `peran` WRITE;
/*!40000 ALTER TABLE `peran` DISABLE KEYS */;
INSERT INTO `peran` VALUES (1,'Super Admin / IT','SEMUA_CABANG','Kelola pengguna, peran, sistem & baca Log Audit','[\"kelola_pengguna\", \"kelola_peran\", \"lihat_log_audit\"]','2026-12-14 05:48:27'),(2,'Procurement (Pusat)','KHUSUS_DC','Kelola master pemasok, produk & buat PO','[\"kelola_pemasok\", \"kelola_produk\", \"buat_po\"]','2026-12-14 05:48:27'),(3,'Warehouse / DC Staff','KHUSUS_DC','Blind Receiving, Transfer Stok & Opname DC','[\"blind_receiving\", \"buat_transfer\", \"opname_dc\"]','2026-12-14 05:48:27'),(4,'Finance & Accounting','SEMUA_CABANG','3-Way Matching, Faktur Pembelian/Penjualan & GL','[\"verifikasi_3way\", \"bayar_utang\", \"lihat_jurnal\", \"kelola_faktur_jual\"]','2026-12-14 05:48:27'),(5,'Store Manager','CABANG_SENDIRI','Terima stok DC, Opname cabang & PIN Retur/Void','[\"terima_transfer\", \"opname_toko\", \"setujui_retur_pin\", \"buat_faktur_jual\"]','2026-12-14 05:48:27'),(6,'Kasir / Store Staff','CABANG_SENDIRI','Operasional POS, Shift End of Day & retur kecil','[\"transaksi_pos\", \"kelola_shift_sendiri\", \"retur_kecil\"]','2026-12-14 05:48:27'),(7,'Owner / Direksi','SEMUA_CABANG','Dashboard eksekutif, Laporan P&L & Approval PO','[\"lihat_dashboard_eksekutif\", \"setujui_po_besar\", \"lihat_jurnal\"]','2026-12-14 05:48:27');
/*!40000 ALTER TABLE `peran` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pesanan_pembelian`
--

DROP TABLE IF EXISTS `pesanan_pembelian`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pesanan_pembelian` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `no_po` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_pemasok` int unsigned NOT NULL,
  `id_cabang_tujuan` int unsigned NOT NULL COMMENT 'Biasanya Gudang Pusat (DC)',
  `dibuat_oleh` int unsigned NOT NULL,
  `disetujui_oleh` int unsigned DEFAULT NULL COMMENT 'Wajib diisi Owner/Direksi jika nilai PO melewati batas',
  `status` enum('DRAF','MENUNGGU_PERSETUJUAN','DISETUJUI','DITERIMA_SEBAGIAN','DITERIMA','DIBATALKAN') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'DRAF',
  `total_nilai` decimal(15,2) NOT NULL DEFAULT '0.00',
  `tgl_pesan` date NOT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diperbarui_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_po_nomor` (`no_po`),
  KEY `idx_po_pemasok_status` (`id_pemasok`,`status`),
  KEY `idx_po_tanggal` (`tgl_pesan`),
  KEY `fk_po_cabang` (`id_cabang_tujuan`),
  KEY `fk_po_pembuat` (`dibuat_oleh`),
  KEY `fk_po_penyetuju` (`disetujui_oleh`),
  CONSTRAINT `fk_po_cabang` FOREIGN KEY (`id_cabang_tujuan`) REFERENCES `cabang` (`id`),
  CONSTRAINT `fk_po_pemasok` FOREIGN KEY (`id_pemasok`) REFERENCES `pemasok` (`id`),
  CONSTRAINT `fk_po_pembuat` FOREIGN KEY (`dibuat_oleh`) REFERENCES `pengguna` (`id`),
  CONSTRAINT `fk_po_penyetuju` FOREIGN KEY (`disetujui_oleh`) REFERENCES `pengguna` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pesanan_pembelian`
--

LOCK TABLES `pesanan_pembelian` WRITE;
/*!40000 ALTER TABLE `pesanan_pembelian` DISABLE KEYS */;
/*!40000 ALTER TABLE `pesanan_pembelian` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `produk`
--

DROP TABLE IF EXISTS `produk`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `produk` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `sku` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Pemetaan ke stockmaster.stockid di webERP',
  `barcode` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_produk` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kategori` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `harga_edlp` decimal(15,2) NOT NULL COMMENT 'Harga Everyday Low Price per PCS',
  `hpp_rata_rata` decimal(15,2) NOT NULL DEFAULT '0.00' COMMENT 'HPP rata-rata bergerak per PCS',
  `stok_min_pcs` int unsigned NOT NULL DEFAULT '24' COMMENT 'Batas minimum usulan Auto-Replenishment',
  `aktif` tinyint(1) NOT NULL DEFAULT '1',
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diperbarui_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_produk_sku` (`sku`),
  UNIQUE KEY `uq_produk_barcode` (`barcode`),
  KEY `idx_produk_kategori` (`kategori`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `produk`
--

LOCK TABLES `produk` WRITE;
/*!40000 ALTER TABLE `produk` DISABLE KEYS */;
INSERT INTO `produk` VALUES (1,'OSV-MYK-001','8991002100011','Minyak Goreng Pouch 2L','Sembako',33500.00,30500.00,24,1,'2026-12-14 05:48:27','2026-12-14 05:48:27'),(2,'OSV-BRS-002','8991002100028','Beras Premium 5Kg','Sembako',69000.00,64000.00,20,1,'2026-12-14 05:48:27','2026-12-14 05:48:27'),(3,'OSV-MIE-003','8991002100035','Mie Instan Goreng 85g','Makanan',2900.00,2550.00,80,1,'2026-12-14 05:48:27','2026-12-14 05:48:27'),(4,'OSV-GLA-004','8991002100042','Gula Pasir Putih 1Kg','Sembako',16500.00,15000.00,30,1,'2026-12-14 05:48:27','2026-12-14 05:48:27');
/*!40000 ALTER TABLE `produk` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `retur_barang`
--

DROP TABLE IF EXISTS `retur_barang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `retur_barang` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `no_retur` varchar(35) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_cabang` int unsigned NOT NULL,
  `id_produk` int unsigned NOT NULL,
  `id_kasir` int unsigned NOT NULL,
  `disetujui_oleh` int unsigned DEFAULT NULL COMMENT 'Store Manager (wajib jika nominal > batas kasir)',
  `jml_pcs` int unsigned NOT NULL,
  `nilai_refund` decimal(15,2) NOT NULL,
  `kondisi` enum('LAYAK_JUAL','RUSAK_WASTE') COLLATE utf8mb4_unicode_ci NOT NULL,
  `alasan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_retur_nomor` (`no_retur`),
  KEY `idx_retur_cabang_waktu` (`id_cabang`,`dibuat_pada`),
  KEY `fk_retur_produk` (`id_produk`),
  KEY `fk_retur_kasir` (`id_kasir`),
  KEY `fk_retur_penyetuju` (`disetujui_oleh`),
  CONSTRAINT `fk_retur_cabang` FOREIGN KEY (`id_cabang`) REFERENCES `cabang` (`id`),
  CONSTRAINT `fk_retur_kasir` FOREIGN KEY (`id_kasir`) REFERENCES `pengguna` (`id`),
  CONSTRAINT `fk_retur_penyetuju` FOREIGN KEY (`disetujui_oleh`) REFERENCES `pengguna` (`id`),
  CONSTRAINT `fk_retur_produk` FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `retur_barang`
--

LOCK TABLES `retur_barang` WRITE;
/*!40000 ALTER TABLE `retur_barang` DISABLE KEYS */;
/*!40000 ALTER TABLE `retur_barang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `satuan_produk`
--

DROP TABLE IF EXISTS `satuan_produk`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `satuan_produk` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_produk` int unsigned NOT NULL,
  `nama_satuan` enum('PCS','KARTON','PALET') COLLATE utf8mb4_unicode_ci NOT NULL,
  `isi_per_satuan` int unsigned NOT NULL COMMENT 'Contoh: 1 KARTON = 12 PCS, 1 PALET = 480 PCS',
  `barcode_satuan` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_satuan_produk` (`id_produk`,`nama_satuan`),
  CONSTRAINT `fk_satuan_produk` FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `satuan_produk`
--

LOCK TABLES `satuan_produk` WRITE;
/*!40000 ALTER TABLE `satuan_produk` DISABLE KEYS */;
INSERT INTO `satuan_produk` VALUES (1,1,'PCS',1,NULL),(2,1,'KARTON',6,NULL),(3,1,'PALET',240,NULL),(4,2,'PCS',1,NULL),(5,2,'KARTON',4,NULL),(6,2,'PALET',120,NULL),(7,3,'PCS',1,NULL),(8,3,'KARTON',40,NULL),(9,3,'PALET',1600,NULL),(10,4,'PCS',1,NULL),(11,4,'KARTON',20,NULL),(12,4,'PALET',800,NULL);
/*!40000 ALTER TABLE `satuan_produk` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `shift_kasir`
--

DROP TABLE IF EXISTS `shift_kasir`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `shift_kasir` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_cabang` int unsigned NOT NULL,
  `id_kasir` int unsigned NOT NULL,
  `waktu_buka` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `waktu_tutup` datetime DEFAULT NULL,
  `kas_awal` decimal(15,2) NOT NULL DEFAULT '0.00',
  `kas_akhir_sistem` decimal(15,2) DEFAULT NULL,
  `kas_akhir_aktual` decimal(15,2) DEFAULT NULL,
  `status` enum('BUKA','TUTUP') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'BUKA',
  PRIMARY KEY (`id`),
  KEY `idx_shift_cabang_status` (`id_cabang`,`status`),
  KEY `fk_shift_kasir` (`id_kasir`),
  CONSTRAINT `fk_shift_cabang` FOREIGN KEY (`id_cabang`) REFERENCES `cabang` (`id`),
  CONSTRAINT `fk_shift_kasir` FOREIGN KEY (`id_kasir`) REFERENCES `pengguna` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `shift_kasir`
--

LOCK TABLES `shift_kasir` WRITE;
/*!40000 ALTER TABLE `shift_kasir` DISABLE KEYS */;
/*!40000 ALTER TABLE `shift_kasir` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stok_cabang`
--

DROP TABLE IF EXISTS `stok_cabang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stok_cabang` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_cabang` int unsigned NOT NULL,
  `id_produk` int unsigned NOT NULL,
  `jml_karton` int NOT NULL DEFAULT '0' COMMENT 'Stok utuh dalam karton (display/gudang)',
  `jml_pcs` int NOT NULL DEFAULT '0' COMMENT 'Stok eceran siap jual di rak/kasir',
  `tgl_kadaluarsa` date DEFAULT NULL COMMENT 'Acuan pelacakan FEFO (First Expired, First Out)',
  `diperbarui_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_stok_cabang_produk` (`id_cabang`,`id_produk`),
  KEY `idx_stok_kadaluarsa` (`id_cabang`,`tgl_kadaluarsa`),
  KEY `fk_stok_produk` (`id_produk`),
  CONSTRAINT `fk_stok_cabang` FOREIGN KEY (`id_cabang`) REFERENCES `cabang` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_stok_produk` FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stok_cabang`
--

LOCK TABLES `stok_cabang` WRITE;
/*!40000 ALTER TABLE `stok_cabang` DISABLE KEYS */;
INSERT INTO `stok_cabang` VALUES (1,1,1,120,0,'2027-06-30','2026-12-14 10:14:25'),(2,1,2,80,0,'2027-04-15','2026-12-14 10:14:25'),(3,1,3,200,0,'2027-08-20','2026-12-14 10:14:25'),(4,1,4,90,0,'2027-12-31','2026-12-14 10:14:25'),(5,2,1,10,18,'2027-06-30','2026-12-14 10:14:25'),(6,2,2,5,12,'2027-04-15','2026-12-14 10:14:25'),(7,2,3,8,45,'2027-08-20','2026-12-14 10:14:25'),(8,2,4,4,15,'2027-12-31','2026-12-14 10:14:25');
/*!40000 ALTER TABLE `stok_cabang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `transaksi_pos`
--

DROP TABLE IF EXISTS `transaksi_pos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `transaksi_pos` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_cabang` int unsigned NOT NULL,
  `id_shift` int unsigned NOT NULL,
  `id_kasir` int unsigned NOT NULL,
  `no_struk` varchar(35) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total` decimal(15,2) NOT NULL,
  `metode_bayar` enum('TUNAI','QRIS','DEBIT') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'TUNAI',
  `is_faktur_b2b` tinyint(1) NOT NULL DEFAULT '0',
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pos_no_struk` (`no_struk`),
  KEY `idx_pos_cabang_waktu` (`id_cabang`,`dibuat_pada`),
  KEY `fk_pos_shift` (`id_shift`),
  KEY `fk_pos_kasir` (`id_kasir`),
  CONSTRAINT `fk_pos_cabang` FOREIGN KEY (`id_cabang`) REFERENCES `cabang` (`id`),
  CONSTRAINT `fk_pos_kasir` FOREIGN KEY (`id_kasir`) REFERENCES `pengguna` (`id`),
  CONSTRAINT `fk_pos_shift` FOREIGN KEY (`id_shift`) REFERENCES `shift_kasir` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transaksi_pos`
--

LOCK TABLES `transaksi_pos` WRITE;
/*!40000 ALTER TABLE `transaksi_pos` DISABLE KEYS */;
/*!40000 ALTER TABLE `transaksi_pos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `transfer_stok`
--

DROP TABLE IF EXISTS `transfer_stok`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `transfer_stok` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `no_transfer` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dari_cabang` int unsigned NOT NULL COMMENT 'Gudang Pusat (DC)',
  `ke_cabang` int unsigned NOT NULL COMMENT 'Cabang Toko Tujuan',
  `dibuat_oleh` int unsigned NOT NULL,
  `diterima_oleh` int unsigned DEFAULT NULL COMMENT 'Store Manager Cabang Tujuan',
  `status` enum('DIMINTA','DALAM_PENGIRIMAN','DITERIMA','DIBATALKAN') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'DIMINTA',
  `tgl_kirim` datetime DEFAULT NULL,
  `tgl_terima` datetime DEFAULT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_transfer_nomor` (`no_transfer`),
  KEY `idx_transfer_tujuan_status` (`ke_cabang`,`status`),
  KEY `fk_transfer_dari` (`dari_cabang`),
  KEY `fk_transfer_pembuat` (`dibuat_oleh`),
  KEY `fk_transfer_penerima` (`diterima_oleh`),
  CONSTRAINT `fk_transfer_dari` FOREIGN KEY (`dari_cabang`) REFERENCES `cabang` (`id`),
  CONSTRAINT `fk_transfer_ke` FOREIGN KEY (`ke_cabang`) REFERENCES `cabang` (`id`),
  CONSTRAINT `fk_transfer_pembuat` FOREIGN KEY (`dibuat_oleh`) REFERENCES `pengguna` (`id`),
  CONSTRAINT `fk_transfer_penerima` FOREIGN KEY (`diterima_oleh`) REFERENCES `pengguna` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transfer_stok`
--

LOCK TABLES `transfer_stok` WRITE;
/*!40000 ALTER TABLE `transfer_stok` DISABLE KEYS */;
/*!40000 ALTER TABLE `transfer_stok` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Temporary view structure for view `v_peringatan_stok_minimum`
--

DROP TABLE IF EXISTS `v_peringatan_stok_minimum`;
/*!50001 DROP VIEW IF EXISTS `v_peringatan_stok_minimum`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_peringatan_stok_minimum` AS SELECT 
 1 AS `kode_cabang`,
 1 AS `nama_cabang`,
 1 AS `sku`,
 1 AS `nama_produk`,
 1 AS `jml_karton`,
 1 AS `jml_pcs`,
 1 AS `total_setara_pcs`,
 1 AS `stok_min_pcs`,
 1 AS `tgl_kadaluarsa`*/;
SET character_set_client = @saved_cs_client;

--
-- Temporary view structure for view `v_ringkasan_laba_rugi_cabang`
--

DROP TABLE IF EXISTS `v_ringkasan_laba_rugi_cabang`;
/*!50001 DROP VIEW IF EXISTS `v_ringkasan_laba_rugi_cabang`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_ringkasan_laba_rugi_cabang` AS SELECT 
 1 AS `kode_cabang`,
 1 AS `nama_cabang`,
 1 AS `total_pendapatan`,
 1 AS `total_hpp`,
 1 AS `total_beban`,
 1 AS `laba_bersih`*/;
SET character_set_client = @saved_cs_client;

--
-- Dumping routines for database 'osave_weberp_id'
--

--
-- Final view structure for view `v_peringatan_stok_minimum`
--

/*!50001 DROP VIEW IF EXISTS `v_peringatan_stok_minimum`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_unicode_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_peringatan_stok_minimum` AS select `c`.`kode_cabang` AS `kode_cabang`,`c`.`nama_cabang` AS `nama_cabang`,`p`.`sku` AS `sku`,`p`.`nama_produk` AS `nama_produk`,`sc`.`jml_karton` AS `jml_karton`,`sc`.`jml_pcs` AS `jml_pcs`,(`sc`.`jml_pcs` + (`sc`.`jml_karton` * coalesce(`sp`.`isi_per_satuan`,1))) AS `total_setara_pcs`,`p`.`stok_min_pcs` AS `stok_min_pcs`,`sc`.`tgl_kadaluarsa` AS `tgl_kadaluarsa` from (((`stok_cabang` `sc` join `cabang` `c` on((`c`.`id` = `sc`.`id_cabang`))) join `produk` `p` on((`p`.`id` = `sc`.`id_produk`))) left join `satuan_produk` `sp` on(((`sp`.`id_produk` = `p`.`id`) and (`sp`.`nama_satuan` = 'KARTON')))) where ((`c`.`tipe` = 'TOKO') and ((`sc`.`jml_pcs` + (`sc`.`jml_karton` * coalesce(`sp`.`isi_per_satuan`,1))) < `p`.`stok_min_pcs`)) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_ringkasan_laba_rugi_cabang`
--

/*!50001 DROP VIEW IF EXISTS `v_ringkasan_laba_rugi_cabang`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_unicode_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_ringkasan_laba_rugi_cabang` AS select `c`.`kode_cabang` AS `kode_cabang`,`c`.`nama_cabang` AS `nama_cabang`,sum((case when (`da`.`tipe_akun` = 'PENDAPATAN') then (`ju`.`kredit` - `ju`.`debit`) else 0 end)) AS `total_pendapatan`,sum((case when (`da`.`tipe_akun` = 'HPP') then (`ju`.`debit` - `ju`.`kredit`) else 0 end)) AS `total_hpp`,sum((case when (`da`.`tipe_akun` = 'BEBAN') then (`ju`.`debit` - `ju`.`kredit`) else 0 end)) AS `total_beban`,((sum((case when (`da`.`tipe_akun` = 'PENDAPATAN') then (`ju`.`kredit` - `ju`.`debit`) else 0 end)) - sum((case when (`da`.`tipe_akun` = 'HPP') then (`ju`.`debit` - `ju`.`kredit`) else 0 end))) - sum((case when (`da`.`tipe_akun` = 'BEBAN') then (`ju`.`debit` - `ju`.`kredit`) else 0 end))) AS `laba_bersih` from ((`jurnal_umum` `ju` join `cabang` `c` on((`c`.`id` = `ju`.`id_cabang`))) join `daftar_akun` `da` on((`da`.`kode_akun` = `ju`.`kode_akun`))) group by `c`.`id`,`c`.`kode_cabang`,`c`.`nama_cabang` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-14 18:37:30
