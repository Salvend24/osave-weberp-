<?php
// custom-osave/config/database.php
// Mendukung Railway Environment Variables (MYSQLHOST, MYSQLPORT, MYSQLUSER, MYSQLPASSWORD)
// sekaligus fallback otomatis ke Laragon lokal (127.0.0.1:3306 / root / kosong).

function buatKoneksiPDO(string $dbName): PDO {
    $host = getenv('MYSQLHOST') ?: getenv('DB_HOST') ?: '127.0.0.1';
    $port = getenv('MYSQLPORT') ?: getenv('DB_PORT') ?: '3306';
    $user = getenv('MYSQLUSER') ?: getenv('DB_USER') ?: 'root';
    $pass = getenv('MYSQLPASSWORD');
    if ($pass === false) {
        $pass = getenv('DB_PASS');
        if ($pass === false) {
            $pass = '';
        }
    }

    $dsn = "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4";
    return new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false, // Anti SQL Injection
    ]);
}

$osaveDbName = getenv('DB_OSAVE_NAME') ?: 'osave_weberp_id';
$coreDbName  = getenv('DB_CORE_NAME')  ?: 'osave_core';

// Koneksi 1: Database Kustom O!Save (Bahasa Indonesia)
$dbOsave = buatKoneksiPDO($osaveDbName);

// Koneksi 2: Database Core webERP Asli (Backoffice & GL)
$dbCore = null;
try {
    $dbCore = buatKoneksiPDO($coreDbName);
} catch (PDOException $e) {
    $dbCoreError = $e->getMessage();
}
