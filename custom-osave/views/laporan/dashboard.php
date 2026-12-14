<?php
require __DIR__ . '/../layouts/header.php';
$baseUrl = $config['base_url'];

$sumPendapatan = 0.0;
$sumHpp        = 0.0;
$sumBeban      = 0.0;
$sumLaba       = 0.0;
foreach ($pnlSummary as $row) {
    $sumPendapatan += (float)$row['total_pendapatan'];
    $sumHpp        += (float)$row['total_hpp'];
    $sumBeban      += (float)$row['total_beban'];
    $sumLaba       += (float)$row['laba_bersih'];
}
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

<!-- Hero Header -->
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Ringkasan Eksekutif & Operasional</h1>
        <p class="text-xs text-slate-500 mt-0.5">Data real-time dari buku besar <code>osave_weberp_id</code> yang tersinkron ke <code>osave_core</code></p>
    </div>
    <div class="flex items-center gap-2">
        <span class="inline-flex items-center gap-2 text-xs font-bold px-3.5 py-2 rounded-xl border <?= $coreOnline ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-rose-50 text-rose-800 border-rose-200' ?>">
            <span class="w-2 h-2 rounded-full <?= $coreOnline ? 'bg-emerald-500 animate-pulse' : 'bg-rose-500' ?>"></span>
            webERP Core: <?= $coreOnline ? 'TERHUBUNG' : 'OFFLINE' ?>
        </span>
    </div>
</div>

<!-- 4 KPI Stat Cards -->
<div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-semibold text-slate-500">Total Pendapatan</span>
            <span class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-sm">↗</span>
        </div>
        <div class="text-xl font-extrabold text-slate-900">Rp <?= number_format($sumPendapatan, 0, ',', '.') ?></div>
        <div class="text-[11px] text-emerald-600 font-semibold mt-1">Penjualan Ritel & B2B</div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-semibold text-slate-500">Harga Pokok (HPP)</span>
            <span class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold text-sm">≡</span>
        </div>
        <div class="text-xl font-extrabold text-slate-900">Rp <?= number_format($sumHpp, 0, ',', '.') ?></div>
        <div class="text-[11px] text-slate-500 font-medium mt-1">Snapshot HPP saat transaksi</div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-semibold text-slate-500">Beban Retur & Waste</span>
            <span class="w-8 h-8 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center font-bold text-sm">↘</span>
        </div>
        <div class="text-xl font-extrabold text-rose-600">Rp <?= number_format($sumBeban, 0, ',', '.') ?></div>
        <div class="text-[11px] text-slate-500 font-medium mt-1">Unconditional Return & Shrinkage</div>
    </div>

    <div class="bg-gradient-to-br from-slate-900 to-emerald-950 text-white rounded-2xl p-5 shadow-md">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-semibold text-emerald-200">Laba Bersih</span>
            <span class="w-8 h-8 rounded-xl bg-emerald-500/20 text-emerald-300 flex items-center justify-center font-bold text-sm">★</span>
        </div>
        <div class="text-xl font-extrabold text-white">Rp <?= number_format($sumLaba, 0, ',', '.') ?></div>
        <div class="text-[11px] text-emerald-300 font-semibold mt-1">Akumulasi seluruh cabang aktif</div>
    </div>
</div>

<!-- Chart + Branch Cards -->
<div class="grid lg:grid-cols-12 gap-5 mb-6">
    <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="font-bold text-sm text-slate-900">Perbandingan Kinerja Laba Rugi per Cabang</h2>
                <p class="text-[11px] text-slate-500">Pendapatan vs HPP vs Laba Bersih (Rp)</p>
            </div>
        </div>
        <div class="h-60">
            <canvas id="pnlChart"></canvas>
        </div>
    </div>

    <div class="lg:col-span-5 space-y-3">
        <?php foreach ($pnlSummary as $row): ?>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-xs hover:border-emerald-300 transition">
            <div class="flex items-center justify-between mb-2">
                <span class="font-bold text-sm text-slate-900"><?= htmlspecialchars($row['nama_cabang']) ?></span>
                <span class="text-[11px] font-mono font-bold bg-slate-100 text-slate-700 px-2 py-0.5 rounded-md"><?= htmlspecialchars($row['kode_cabang']) ?></span>
            </div>
            <div class="grid grid-cols-3 gap-2 text-xs pt-2 border-t border-slate-100">
                <div>
                    <div class="text-[10px] text-slate-400 uppercase font-semibold">Omzet</div>
                    <div class="font-bold text-emerald-700">Rp <?= number_format((float)$row['total_pendapatan'], 0, ',', '.') ?></div>
                </div>
                <div>
                    <div class="text-[10px] text-slate-400 uppercase font-semibold">Beban</div>
                    <div class="font-bold text-rose-600">Rp <?= number_format((float)$row['total_beban'], 0, ',', '.') ?></div>
                </div>
                <div>
                    <div class="text-[10px] text-slate-400 uppercase font-semibold">Laba</div>
                    <div class="font-extrabold text-slate-900">Rp <?= number_format((float)$row['laba_bersih'], 0, ',', '.') ?></div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Tables Row -->
<div class="grid lg:grid-cols-2 gap-5">
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="font-bold text-sm text-slate-900">Transaksi POS Terbaru</h2>
            <a href="<?= $baseUrl ?>/index.php?route=pos" class="text-xs text-emerald-700 font-bold hover:underline">Buka Kasir →</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-slate-50/80 text-slate-500 uppercase text-[10px] tracking-wider">
                    <tr>
                        <th class="text-left px-4 py-3">No Struk</th>
                        <th class="text-left px-4 py-3">Cabang</th>
                        <th class="text-left px-4 py-3">Metode</th>
                        <th class="text-right px-4 py-3">Total</th>
                        <th class="text-center px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($recentTrx)): ?>
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada transaksi POS.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($recentTrx as $t): ?>
                    <tr class="hover:bg-slate-50/60">
                        <td class="px-4 py-3 font-mono font-semibold text-slate-800"><?= htmlspecialchars($t['no_struk']) ?></td>
                        <td class="px-4 py-3"><?= htmlspecialchars($t['kode_cabang']) ?></td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700"><?= htmlspecialchars($t['metode_bayar']) ?></span>
                            <?= $t['is_faktur_b2b'] ? '<span class="ml-1 px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-700">B2B</span>' : '' ?>
                        </td>
                        <td class="px-4 py-3 text-right font-bold text-slate-900">Rp <?= number_format((float)$t['total'], 0, ',', '.') ?></td>
                        <td class="px-4 py-3 text-center">
                            <a href="<?= $baseUrl ?>/index.php?route=pos_struk&id=<?= (int)$t['id'] ?>" target="_blank"
                               class="inline-flex items-center px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 font-bold text-[11px]">Struk</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="font-bold text-sm text-slate-900">Peringatan Stok Minimum (Auto-Replenishment)</h2>
            <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full <?= count($alerts) > 0 ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' ?>">
                <?= count($alerts) ?> item
            </span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-slate-50/80 text-slate-500 uppercase text-[10px] tracking-wider">
                    <tr>
                        <th class="text-left px-4 py-3">Cabang</th>
                        <th class="text-left px-4 py-3">Produk</th>
                        <th class="text-right px-4 py-3">Setara Pcs</th>
                        <th class="text-right px-4 py-3">Min Pcs</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($alerts)): ?>
                        <tr><td colspan="4" class="px-4 py-8 text-center text-emerald-600 font-medium">✓ Seluruh stok cabang berada di atas batas minimum.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($alerts as $a): ?>
                    <tr class="bg-amber-50/40 hover:bg-amber-50/80">
                        <td class="px-4 py-3 font-bold text-slate-800"><?= htmlspecialchars($a['kode_cabang']) ?></td>
                        <td class="px-4 py-3"><?= htmlspecialchars($a['nama_produk']) ?></td>
                        <td class="px-4 py-3 text-right font-extrabold text-rose-600"><?= (int)$a['total_setara_pcs'] ?> pcs</td>
                        <td class="px-4 py-3 text-right text-slate-600"><?= (int)$a['stok_min_pcs'] ?> pcs</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const data = <?= json_encode($pnlSummary, JSON_UNESCAPED_UNICODE) ?>;
    const ctx = document.getElementById('pnlChart');
    if (!ctx || !data.length) return;
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: data.map(r => r.kode_cabang),
            datasets: [
                { label: 'Pendapatan', data: data.map(r => Number(r.total_pendapatan)), backgroundColor: '#10b981', borderRadius: 6 },
                { label: 'HPP', data: data.map(r => Number(r.total_hpp)), backgroundColor: '#3b82f6', borderRadius: 6 },
                { label: 'Laba Bersih', data: data.map(r => Number(r.laba_bersih)), backgroundColor: '#0f172a', borderRadius: 6 },
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } },
            scales: {
                y: { beginAtZero: true, grid: { color: '#f1f5f9' } },
                x: { grid: { display: false } }
            }
        }
    });
});
</script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
