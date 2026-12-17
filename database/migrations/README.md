# Panduan Database Migration Tim O!Save Web ERP

Agar perubahan database tidak bentrok (*merge conflict*) saat kerja bareng di GitHub, **jangan menimpa** file `osave_core.sql` atau `osave_weberp_id.sql` lagi.

## 1. Cara Menjalankan Update Database Setelah `git pull`
Buka terminal di root project (`osave-weberp`), lalu jalankan:
```bash
php database/migrate.php
```
Script ini **sangat ringan** — hanya menjalankan file `.sql` baru di folder `database/migrations/` yang belum pernah dijalankan di laptopmu (tidak menimpa/menjalankan ulang dump besar `osave_core.sql`).

## 2. Cara Membuat Perubahan Database Baru
Buat file baru di `database/migrations/` dengan format nama:
- Untuk database **`osave_weberp_id`**: `YYYYMMDD_NN_osave_deskripsi_singkat.sql`
- Untuk database **`osave_core`** (webERP Core): `YYYYMMDD_NN_core_deskripsi_singkat.sql`

Contoh:
- `20261218_01_osave_tambah_kolom_diskon.sql`
- `20261218_02_core_tambah_customer_baru.sql`

Tips:
- Gunakan `CREATE TABLE IF NOT EXISTS`, `CREATE OR REPLACE VIEW`, atau `INSERT IGNORE` agar aman jika dijalankan ulang.
- Setelah buat file, tes dulu dengan `php database/migrate.php`, lalu commit & push ke GitHub!
