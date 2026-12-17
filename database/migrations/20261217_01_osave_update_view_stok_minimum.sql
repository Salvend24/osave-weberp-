-- Migration 01 (Target: osave_weberp_id)
-- Perbaiki view v_peringatan_stok_minimum agar menghitung total setara pcs (karton + eceran)

CREATE OR REPLACE VIEW `v_peringatan_stok_minimum` AS
SELECT
    `c`.`kode_cabang` AS `kode_cabang`,
    `c`.`nama_cabang` AS `nama_cabang`,
    `p`.`sku` AS `sku`,
    `p`.`nama_produk` AS `nama_produk`,
    `sc`.`jml_karton` AS `jml_karton`,
    `sc`.`jml_pcs` AS `jml_pcs`,
    (`sc`.`jml_pcs` + (`sc`.`jml_karton` * COALESCE(`sp`.`isi_per_satuan`, 1))) AS `total_setara_pcs`,
    `p`.`stok_min_pcs` AS `stok_min_pcs`,
    `sc`.`tgl_kadaluarsa` AS `tgl_kadaluarsa`
FROM `stok_cabang` `sc`
JOIN `cabang` `c` ON `c`.`id` = `sc`.`id_cabang`
JOIN `produk` `p` ON `p`.`id` = `sc`.`id_produk`
LEFT JOIN `satuan_produk` `sp` ON `sp`.`id_produk` = `p`.`id` AND `sp`.`nama_satuan` = 'KARTON'
WHERE `c`.`tipe` = 'TOKO'
  AND (`sc`.`jml_pcs` + (`sc`.`jml_karton` * COALESCE(`sp`.`isi_per_satuan`, 1))) < `p`.`stok_min_pcs`;
