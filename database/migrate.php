<?php
declare(strict_types=1);

/**
 * O!Save Web ERP — Lightweight SQL Migration Runner
 *
 * Cara pakai:
 *   php database/migrate.php
 *
 * Aturan penamaan file di folder database/migrations/:
 *   YYYYMMDD_NN_osave_deskripsi.sql  -> dijalankan ke database osave_weberp_id
 *   YYYYMMDD_NN_core_deskripsi.sql   -> dijalankan ke database osave_core (webERP Core)
 *
 * File yang sudah pernah dijalankan akan dicatat di tabel `schema_migrations`
 * sehingga tidak akan dijalankan ulang (aman & sangat ringan).
 */

require_once __DIR__ . '/../custom-osave/config/database.php';

echo "=== O!Save Web ERP Migration Runner ===\n";

// Pastikan tabel pencatat riwayat migration tersedia di osave_weberp_id
$dbOsave->exec("
    CREATE TABLE IF NOT EXISTS `schema_migrations` (
        `filename` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
        `target_db` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
        `applied_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`filename`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

$appliedRows = $dbOsave->query("SELECT filename FROM schema_migrations")->fetchAll(PDO::FETCH_COLUMN);
$appliedSet  = array_flip($appliedRows);

$migrationDir = __DIR__ . '/migrations';
$files = glob($migrationDir . '/*.sql') ?: [];
sort($files, SORT_STRING);

if (empty($files)) {
    echo "Tidak ada file migration di database/migrations/.\n";
    exit(0);
}

$ranCount     = 0;
$skippedCount = 0;

foreach ($files as $filePath) {
    $filename = basename($filePath);

    if (isset($appliedSet[$filename])) {
        echo "[SKIP] {$filename} (sudah pernah dijalankan)\n";
        $skippedCount++;
        continue;
    }

    $isCore   = (bool)preg_match('/_core_/i', $filename);
    $targetDb = $isCore ? $coreDbName : $osaveDbName;
    $pdo      = $isCore ? $dbCore : $dbOsave;

    if (!$pdo instanceof PDO) {
        echo "[ERROR] {$filename} membutuhkan koneksi ke database '{$targetDb}', tapi koneksi gagal!\n";
        exit(1);
    }

    $sqlContent = file_get_contents($filePath);
    if ($sqlContent === false || trim($sqlContent) === '') {
        echo "[SKIP] {$filename} (file kosong)\n";
        continue;
    }

    // Pisahkan multi-statement SQL sederhana berdasarkan titik koma di akhir baris
    $lines = preg_split('/\R/', $sqlContent) ?: [];
    $cleanLines = [];
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '--')) {
            continue;
        }
        $cleanLines[] = $line;
    }
    $cleanSql = implode("\n", $cleanLines);
    $statements = array_filter(
        array_map('trim', explode(';', $cleanSql)),
        static fn(string $s): bool => $s !== ''
    );

    try {
        foreach ($statements as $stmtSql) {
            $pdo->exec($stmtSql);
        }

        $ins = $dbOsave->prepare("INSERT INTO schema_migrations (filename, target_db) VALUES (:f, :db)");
        $ins->execute([':f' => $filename, ':db' => $targetDb]);

        echo "[OK]   {$filename} -> {$targetDb}\n";
        $ranCount++;
    } catch (Throwable $e) {
        echo "[FAIL] {$filename} -> {$targetDb}: " . $e->getMessage() . "\n";
        exit(1);
    }
}

echo "---------------------------------------\n";
echo "Selesai! Baru dijalankan: {$ranCount} | Dilewati: {$skippedCount}\n";
