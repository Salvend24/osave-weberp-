<?php
use App\Middleware\AuthMiddleware;
use App\Middleware\RbacMiddleware;

$user    = AuthMiddleware::user();
$baseUrl = $config['base_url'];
$route   = (string)($_GET['route'] ?? 'dashboard');
$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError   = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$initials = 'OS';
if ($user && !empty($user['nama_lengkap'])) {
    $parts = preg_split('/\s+/', trim($user['nama_lengkap']));
    $initials = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'O!Save Web ERP') ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/app.css">
</head>
<body class="bg-slate-50 text-slate-800 antialiased" x-data="{ sidebarOpen: false }">

<div class="min-h-screen flex">
    <!-- Mobile Sidebar Overlay -->
    <div x-show="sidebarOpen" @click="sidebarOpen = false" x-transition.opacity
         class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-30 lg:hidden no-print"></div>

    <!-- Left Sidebar -->
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
           class="fixed lg:sticky top-0 left-0 z-40 h-screen w-64 shrink-0 bg-slate-950 text-slate-300 flex flex-col transition-transform duration-200 border-r border-slate-800/80 no-print">
        <!-- Brand -->
        <div class="h-16 px-5 flex items-center justify-between border-b border-slate-800/80">
            <a href="<?= $baseUrl ?>/index.php?route=dashboard" class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-emerald-400 to-teal-600 flex items-center justify-center text-slate-950 font-extrabold text-sm shadow-lg shadow-emerald-500/20">
                    O!
                </div>
                <div>
                    <div class="text-white font-extrabold text-sm tracking-tight leading-none">O!Save ERP</div>
                    <div class="text-[10px] text-emerald-400 font-semibold tracking-wider uppercase mt-0.5">Hard Discount</div>
                </div>
            </a>
            <button @click="sidebarOpen = false" class="lg:hidden text-slate-400 hover:text-white">✕</button>
        </div>

        <!-- Active Branch Pill -->
        <?php if ($user): ?>
        <div class="px-4 pt-4 pb-2">
            <div class="rounded-xl bg-slate-900 border border-slate-800 px-3 py-2.5">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] uppercase tracking-wider text-slate-400 font-semibold">Lokasi Aktif</span>
                    <span class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-400">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                        <?= htmlspecialchars($user['kode_cabang']) ?>
                    </span>
                </div>
                <div class="text-xs font-semibold text-white truncate mt-0.5"><?= htmlspecialchars($user['nama_cabang']) ?></div>
            </div>
        </div>

        <!-- Navigation -->
        <nav class="flex-1 overflow-y-auto px-3 py-3 space-y-5 text-sm">
            <div>
                <div class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-500">Utama</div>
                <div class="space-y-1">
                    <a href="<?= $baseUrl ?>/index.php?route=dashboard"
                       class="flex items-center gap-3 px-3 py-2 rounded-xl transition <?= $route === 'dashboard' ? 'bg-emerald-500/15 text-emerald-400 font-semibold border border-emerald-500/20' : 'hover:bg-slate-900 hover:text-white' ?>">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        <span>Dashboard</span>
                    </a>
                    <a href="<?= $baseUrl ?>/index.php?route=hr"
                       class="flex items-center gap-3 px-3 py-2 rounded-xl transition <?= $route === 'hr' ? 'bg-emerald-500/15 text-emerald-400 font-semibold border border-emerald-500/20' : 'hover:bg-slate-900 hover:text-white' ?>">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>HR & Absensi Toko</span>
                    </a>
                </div>
            </div>

            <?php if (RbacMiddleware::hasAnyPermission(['transaksi_pos', 'buat_faktur_jual', 'retur_kecil', 'setujui_retur_pin'])): ?>
            <div>
                <div class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-500">Operasional Toko</div>
                <div class="space-y-1">
                    <?php if (RbacMiddleware::hasAnyPermission(['transaksi_pos', 'buat_faktur_jual'])): ?>
                    <a href="<?= $baseUrl ?>/index.php?route=pos"
                       class="flex items-center gap-3 px-3 py-2 rounded-xl transition <?= $route === 'pos' ? 'bg-emerald-500/15 text-emerald-400 font-semibold border border-emerald-500/20' : 'hover:bg-slate-900 hover:text-white' ?>">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        <span>POS Kasir Cepat</span>
                    </a>
                    <?php endif; ?>

                    <?php if (RbacMiddleware::hasAnyPermission(['retur_kecil', 'setujui_retur_pin'])): ?>
                    <a href="<?= $baseUrl ?>/index.php?route=retur"
                       class="flex items-center gap-3 px-3 py-2 rounded-xl transition <?= $route === 'retur' ? 'bg-emerald-500/15 text-emerald-400 font-semibold border border-emerald-500/20' : 'hover:bg-slate-900 hover:text-white' ?>">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
                        <span>Retur Tanpa Struk</span>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if (RbacMiddleware::hasAnyPermission(['buat_po', 'setujui_po_besar', 'blind_receiving', 'verifikasi_3way', 'bayar_utang', 'buat_transfer', 'terima_transfer', 'opname_dc', 'opname_toko', 'lihat_dashboard_eksekutif'])): ?>
            <div>
                <div class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-500">Rantai Pasok & DC</div>
                <div class="space-y-1">
                    <?php if (RbacMiddleware::hasAnyPermission(['buat_po', 'setujui_po_besar', 'blind_receiving', 'verifikasi_3way', 'bayar_utang'])): ?>
                    <a href="<?= $baseUrl ?>/index.php?route=pengadaan"
                       class="flex items-center gap-3 px-3 py-2 rounded-xl transition <?= $route === 'pengadaan' ? 'bg-emerald-500/15 text-emerald-400 font-semibold border border-emerald-500/20' : 'hover:bg-slate-900 hover:text-white' ?>">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span>Pengadaan & 3-Way</span>
                    </a>
                    <?php endif; ?>

                    <?php if (RbacMiddleware::hasAnyPermission(['buat_transfer', 'terima_transfer', 'opname_dc', 'opname_toko', 'lihat_dashboard_eksekutif'])): ?>
                    <a href="<?= $baseUrl ?>/index.php?route=gudang"
                       class="flex items-center gap-3 px-3 py-2 rounded-xl transition <?= $route === 'gudang' ? 'bg-emerald-500/15 text-emerald-400 font-semibold border border-emerald-500/20' : 'hover:bg-slate-900 hover:text-white' ?>">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                        <span>Gudang & Transfer</span>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if (RbacMiddleware::hasAnyPermission(['lihat_dashboard_eksekutif', 'lihat_jurnal', 'lihat_log_audit'])): ?>
            <div>
                <div class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-500">Keuangan & Audit</div>
                <a href="<?= $baseUrl ?>/index.php?route=laporan"
                   class="flex items-center gap-3 px-3 py-2 rounded-xl transition <?= $route === 'laporan' ? 'bg-emerald-500/15 text-emerald-400 font-semibold border border-emerald-500/20' : 'hover:bg-slate-900 hover:text-white' ?>">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    <span>Laporan P&L & Audit</span>
                </a>
            </div>
            <?php endif; ?>

            <div class="pt-2 border-t border-slate-800/80">
                <a href="<?= htmlspecialchars($config['weberp_core_url']) ?>" target="_blank"
                   class="flex items-center justify-between px-3 py-2.5 rounded-xl bg-amber-400/10 border border-amber-400/20 text-amber-300 hover:bg-amber-400/20 transition text-xs font-semibold">
                    <span>Panel webERP Core</span>
                    <span>↗</span>
                </a>
            </div>
        </nav>

        <!-- User Profile Footer -->
        <div class="p-3 border-t border-slate-800/80">
            <div class="flex items-center gap-2.5 px-2 py-1.5">
                <div class="w-8 h-8 rounded-full bg-emerald-500/20 border border-emerald-500/30 text-emerald-300 font-bold text-xs flex items-center justify-center shrink-0">
                    <?= htmlspecialchars($initials) ?>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-xs font-semibold text-white truncate"><?= htmlspecialchars($user['nama_lengkap']) ?></div>
                    <div class="text-[10px] text-slate-400 truncate"><?= htmlspecialchars($user['nama_peran']) ?></div>
                </div>
                <a href="<?= $baseUrl ?>/index.php?route=logout" title="Keluar"
                   class="p-1.5 rounded-lg text-slate-400 hover:text-rose-400 hover:bg-rose-500/10 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                </a>
            </div>
        </div>
        <?php endif; ?>
    </aside>

    <!-- Main Content Column -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Sticky Topbar -->
        <header class="sticky top-0 z-20 h-16 bg-white/85 backdrop-blur-md border-b border-slate-200/80 px-4 lg:px-8 flex items-center justify-between gap-4 no-print">
            <div class="flex items-center gap-3 min-w-0">
                <button @click="sidebarOpen = true" class="lg:hidden p-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100">☰</button>
                <div class="min-w-0">
                    <div class="text-sm font-bold text-slate-900 truncate"><?= htmlspecialchars($pageTitle ?? 'O!Save Web ERP') ?></div>
                    <?php if ($user): ?>
                    <div class="text-[11px] text-slate-500 truncate">
                        Cakupan RBAC: <span class="font-semibold text-slate-700"><?= htmlspecialchars($user['cakupan']) ?></span> · <?= date('d M Y, H:i') ?> WIB
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <span class="hidden sm:inline-flex items-center gap-1.5 text-[11px] font-semibold px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    ACID + webERP Bridge
                </span>
            </div>
        </header>

        <main class="flex-1 p-4 lg:p-8 max-w-7xl w-full mx-auto">
            <?php if ($flashSuccess): ?>
                <div class="mb-5 flex items-start gap-3 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm shadow-xs no-print">
                    <span class="w-6 h-6 rounded-full bg-emerald-500 text-white flex items-center justify-center text-xs font-bold shrink-0">✓</span>
                    <div><strong class="font-semibold">Berhasil:</strong> <?= htmlspecialchars($flashSuccess) ?></div>
                </div>
            <?php endif; ?>
            <?php if ($flashError): ?>
                <div class="mb-5 flex items-start gap-3 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-sm shadow-xs no-print">
                    <span class="w-6 h-6 rounded-full bg-rose-500 text-white flex items-center justify-center text-xs font-bold shrink-0">!</span>
                    <div><strong class="font-semibold">Perhatian:</strong> <?= htmlspecialchars($flashError) ?></div>
                </div>
            <?php endif; ?>
