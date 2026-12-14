<?php
use App\Middleware\CsrfMiddleware;
$baseUrl = $config['base_url'];
$flashError = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_error']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — O!Save Web ERP</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/app.css">
</head>
<body class="min-h-screen bg-slate-950 text-slate-800 flex items-center justify-center p-4 relative overflow-hidden">
<!-- Ambient Gradient Glow -->
<div class="pointer-events-none absolute -top-32 -left-32 w-96 h-96 rounded-full bg-emerald-500/20 blur-3xl"></div>
<div class="pointer-events-none absolute -bottom-32 -right-32 w-96 h-96 rounded-full bg-amber-400/15 blur-3xl"></div>

<div class="relative max-w-5xl w-full grid lg:grid-cols-12 bg-white rounded-3xl shadow-2xl overflow-hidden border border-slate-800/40">
    <!-- Left: Login Form -->
    <div class="lg:col-span-6 p-8 sm:p-10 flex flex-col justify-between bg-white">
        <div>
            <div class="flex items-center gap-3 mb-8">
                <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-700 flex items-center justify-center text-white font-extrabold text-lg shadow-lg shadow-emerald-600/30">
                    O!
                </div>
                <div>
                    <h1 class="text-xl font-extrabold text-slate-900 tracking-tight leading-none">O!Save Web ERP</h1>
                    <p class="text-xs text-slate-500 mt-1">Hard Discount Retail Suite · webERP Core Bridge</p>
                </div>
            </div>

            <div class="mb-6">
                <h2 class="text-2xl font-extrabold text-slate-900">Selamat datang kembali</h2>
                <p class="text-sm text-slate-500 mt-1">Masuk menggunakan akun peran Anda atau pilih akun demo di samping.</p>
            </div>

            <?php if ($flashError): ?>
                <div class="mb-5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium">
                    <?= htmlspecialchars($flashError) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?= $baseUrl ?>/index.php?route=login" class="space-y-4">
                <?= CsrfMiddleware::field() ?>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">Username</label>
                    <input id="inp-user" type="text" name="username" required placeholder="misal: kasir_rl01"
                           class="w-full border border-slate-300 rounded-xl px-4 py-3 text-sm bg-slate-50 focus:bg-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 focus:outline-none transition">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">Kata Sandi</label>
                    <input id="inp-pass" type="password" name="password" required placeholder="••••••••"
                           class="w-full border border-slate-300 rounded-xl px-4 py-3 text-sm bg-slate-50 focus:bg-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 focus:outline-none transition">
                </div>
                <button type="submit"
                        class="w-full bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-bold py-3.5 rounded-xl text-sm shadow-lg shadow-emerald-600/25 transition">
                    Masuk ke Dashboard →
                </button>
            </form>
        </div>

        <div class="mt-8 pt-5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
            <span>Password demo: <code class="bg-slate-100 px-2 py-0.5 rounded-md font-bold text-slate-800">osave123</code></span>
            <a href="<?= htmlspecialchars($config['weberp_core_url']) ?>" target="_blank"
               class="text-emerald-700 font-bold hover:underline">Buka webERP Core ↗</a>
        </div>
    </div>

    <!-- Right: Interactive 7-Role RBAC Demo Panel -->
    <div class="lg:col-span-6 p-8 sm:p-10 bg-gradient-to-br from-slate-900 via-slate-900 to-emerald-950 text-white flex flex-col justify-between">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/15 border border-emerald-400/25 text-emerald-300 text-[11px] font-bold mb-4">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                Simulasi 7 Peran RBAC & Isolasi Cabang
            </div>
            <h3 class="text-lg font-bold text-white">Pilih Peran Demo (1-Klik Isi Otomatis)</h3>
            <p class="text-xs text-slate-400 mt-1 mb-5">
                PIN Override Store Manager (Rawalumbu): <span class="text-amber-300 font-mono font-bold bg-amber-400/10 px-2 py-0.5 rounded">123456</span>
            </p>

            <div class="grid sm:grid-cols-2 gap-2.5">
                <?php foreach ($demoUsers as $du): ?>
                <button type="button"
                        onclick="document.getElementById('inp-user').value='<?= htmlspecialchars($du['username']) ?>'; document.getElementById('inp-pass').value='osave123'; document.getElementById('inp-user').focus();"
                        class="group text-left bg-white/5 hover:bg-emerald-500/20 border border-white/10 hover:border-emerald-400/40 rounded-2xl p-3 transition">
                    <div class="flex items-center justify-between gap-1">
                        <span class="font-bold text-xs text-white group-hover:text-emerald-300 truncate"><?= htmlspecialchars($du['nama_peran']) ?></span>
                        <span class="text-[10px] font-mono bg-slate-950/80 text-amber-300 px-1.5 py-0.5 rounded shrink-0"><?= htmlspecialchars($du['kode_cabang']) ?></span>
                    </div>
                    <div class="text-[11px] text-slate-400 mt-1 font-mono truncate"><?= htmlspecialchars($du['username']) ?></div>
                    <div class="text-[10px] text-emerald-400/80 mt-0.5"><?= htmlspecialchars($du['cakupan']) ?></div>
                </button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="mt-6 pt-4 border-t border-white/10 text-[11px] text-slate-400 flex items-center justify-between">
            <span>Arsitektur Modular Monolith · PDO ACID</span>
            <span class="text-emerald-400 font-semibold">MySQL 8.4 + PHP 8.3</span>
        </div>
    </div>
</div>
</body>
</html>
