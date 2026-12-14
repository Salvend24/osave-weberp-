<?php
require __DIR__ . '/../layouts/header.php';
?>
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-extrabold text-slate-900 tracking-tight">Laporan Laba Rugi (P&L), Jurnal Umum & Audit Log</h1>
        <p class="text-xs text-slate-500 mt-0.5">Buku besar otomatis (immutable) terhubung ke <code>jurnal_umum</code> dan <code>osave_core.gltrans</code></p>
    </div>
    <button onclick="window.print()" class="no-print bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow-xs transition">
        🖨 Cetak / Simpan PDF
    </button>
</div>

<!-- P&L per Cabang -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden mb-5">
    <div class="px-5 py-4 border-b border-slate-100 font-bold text-sm text-slate-900">Laporan Laba Rugi (P&L) per Cabang</div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs">
            <thead class="bg-slate-50/80 text-slate-500 uppercase text-[10px] tracking-wider">
                <tr>
                    <th class="text-left px-4 py-3">Kode</th>
                    <th class="text-left px-4 py-3">Nama Cabang</th>
                    <th class="text-right px-4 py-3">Total Pendapatan</th>
                    <th class="text-right px-4 py-3">Total HPP</th>
                    <th class="text-right px-4 py-3">Total Beban (Retur/Waste)</th>
                    <th class="text-right px-4 py-3">Laba Bersih</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($pnlSummary as $row): ?>
                <tr class="hover:bg-slate-50/60">
                    <td class="px-4 py-3 font-mono font-bold"><?= htmlspecialchars($row['kode_cabang']) ?></td>
                    <td class="px-4 py-3 font-semibold text-slate-800"><?= htmlspecialchars($row['nama_cabang']) ?></td>
                    <td class="px-4 py-3 text-right text-emerald-700 font-bold">Rp <?= number_format((float)$row['total_pendapatan'], 0, ',', '.') ?></td>
                    <td class="px-4 py-3 text-right">Rp <?= number_format((float)$row['total_hpp'], 0, ',', '.') ?></td>
                    <td class="px-4 py-3 text-right text-rose-600 font-semibold">Rp <?= number_format((float)$row['total_beban'], 0, ',', '.') ?></td>
                    <td class="px-4 py-3 text-right font-extrabold text-slate-900">Rp <?= number_format((float)$row['laba_bersih'], 0, ',', '.') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Jurnal Umum -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden mb-5">
    <div class="px-5 py-4 border-b border-slate-100 font-bold text-sm text-slate-900">Jurnal Umum Otomatis (40 Entri Terbaru)</div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs">
            <thead class="bg-slate-50/80 text-slate-500 uppercase text-[10px] tracking-wider">
                <tr>
                    <th class="text-left px-4 py-3">Waktu</th>
                    <th class="text-left px-4 py-3">Cabang</th>
                    <th class="text-left px-4 py-3">Ref</th>
                    <th class="text-left px-4 py-3">Akun</th>
                    <th class="text-left px-4 py-3">Keterangan</th>
                    <th class="text-right px-4 py-3">Debit</th>
                    <th class="text-right px-4 py-3">Kredit</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($journals)): ?>
                    <tr><td colspan="7" class="px-4 py-8 text-center text-slate-400">Belum ada entri jurnal.</td></tr>
                <?php endif; ?>
                <?php foreach ($journals as $j): ?>
                <tr class="hover:bg-slate-50/60">
                    <td class="px-4 py-3 font-mono text-[11px] text-slate-500"><?= htmlspecialchars($j['tgl_posting']) ?></td>
                    <td class="px-4 py-3 font-semibold"><?= htmlspecialchars($j['kode_cabang']) ?></td>
                    <td class="px-4 py-3"><span class="bg-slate-100 px-2 py-0.5 rounded-full text-[10px] font-bold"><?= htmlspecialchars($j['jenis_ref']) ?></span></td>
                    <td class="px-4 py-3 font-bold text-slate-800"><?= htmlspecialchars($j['kode_akun'] . ' - ' . $j['nama_akun']) ?></td>
                    <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars((string)$j['keterangan']) ?></td>
                    <td class="px-4 py-3 text-right font-mono font-semibold text-emerald-700"><?= (float)$j['debit'] > 0 ? 'Rp ' . number_format((float)$j['debit'], 0, ',', '.') : '-' ?></td>
                    <td class="px-4 py-3 text-right font-mono font-semibold text-slate-700"><?= (float)$j['kredit'] > 0 ? 'Rp ' . number_format((float)$j['kredit'], 0, ',', '.') : '-' ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Audit Log -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100 font-bold text-sm text-slate-900">Audit Trail Permanen (Log Aktivitas Sensitif)</div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs">
            <thead class="bg-slate-50/80 text-slate-500 uppercase text-[10px] tracking-wider">
                <tr>
                    <th class="text-left px-4 py-3">Waktu</th>
                    <th class="text-left px-4 py-3">Pengguna</th>
                    <th class="text-left px-4 py-3">Cabang</th>
                    <th class="text-left px-4 py-3">Jenis Aksi</th>
                    <th class="text-left px-4 py-3">Detail (JSON)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($auditLogs)): ?>
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada catatan audit.</td></tr>
                <?php endif; ?>
                <?php foreach ($auditLogs as $al): ?>
                <tr class="hover:bg-slate-50/60">
                    <td class="px-4 py-3 font-mono text-[11px] text-slate-500"><?= htmlspecialchars($al['dibuat_pada']) ?></td>
                    <td class="px-4 py-3 font-semibold"><?= htmlspecialchars((string)($al['username'] ?? 'system')) ?></td>
                    <td class="px-4 py-3"><?= htmlspecialchars((string)($al['kode_cabang'] ?? '-')) ?></td>
                    <td class="px-4 py-3 font-bold text-slate-900"><?= htmlspecialchars($al['jenis_aksi']) ?></td>
                    <td class="px-4 py-3 font-mono text-[11px] text-slate-500 max-w-md truncate"><?= htmlspecialchars((string)($al['data_json'] ?? '-')) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
