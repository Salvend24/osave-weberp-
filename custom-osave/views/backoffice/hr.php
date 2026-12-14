<?php
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
require __DIR__ . '/../layouts/header.php';
$baseUrl = $config['base_url'];
$user    = AuthMiddleware::user();
?>
<div class="mb-5">
    <h1 class="text-xl font-extrabold text-slate-900 tracking-tight">HR & Operasional Toko Ringan</h1>
    <p class="text-xs text-slate-500 mt-0.5">Absensi staf toko (Check-In/Check-Out), monitoring shift kasir EOD, dan posting beban gaji operasional ke Jurnal Umum</p>
</div>

<div class="grid lg:grid-cols-12 gap-5 mb-6">
    <!-- Kartu Absensi Harian User Aktif -->
    <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-bold text-sm text-slate-900">Absensi Saya Hari Ini</h2>
                <span class="text-[11px] font-mono font-bold bg-slate-100 text-slate-700 px-2.5 py-0.5 rounded-full"><?= date('d M Y') ?></span>
            </div>

            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 mb-4 space-y-1.5 text-xs">
                <div class="flex justify-between">
                    <span class="text-slate-500">Nama Staf</span>
                    <strong class="text-slate-900"><?= htmlspecialchars($user['nama_lengkap']) ?></strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Jam Masuk (Check-In)</span>
                    <strong class="font-mono text-emerald-700"><?= !empty($myAttendance['jam_masuk']) ? date('H:i:s', strtotime($myAttendance['jam_masuk'])) : 'Belum absen' ?></strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Jam Pulang (Check-Out)</span>
                    <strong class="font-mono text-blue-700"><?= !empty($myAttendance['jam_keluar']) ? date('H:i:s', strtotime($myAttendance['jam_keluar'])) : '-' ?></strong>
                </div>
            </div>
        </div>

        <div class="space-y-2.5">
            <?php if (!$myAttendance): ?>
            <form method="POST" action="<?= $baseUrl ?>/index.php?route=hr_clock_in" class="space-y-2.5">
                <?= CsrfMiddleware::field() ?>
                <input type="text" name="catatan" placeholder="Catatan shift (misal: Shift Pagi)"
                       class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs bg-slate-50 focus:bg-white">
                <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 rounded-xl text-xs shadow-xs transition">
                    ✓ Absen Masuk (Check-In)
                </button>
            </form>
            <?php elseif (empty($myAttendance['jam_keluar'])): ?>
            <form method="POST" action="<?= $baseUrl ?>/index.php?route=hr_clock_out">
                <?= CsrfMiddleware::field() ?>
                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2.5 rounded-xl text-xs shadow-xs transition">
                    ⏱ Absen Pulang (Check-Out)
                </button>
            </form>
            <?php else: ?>
                <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold text-center">
                    ✓ Absensi hari ini sudah lengkap (Masuk & Pulang tercatat).
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Form Rekap & Posting Beban Gaji Operasional ke Akuntansi -->
    <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
        <div class="flex items-center justify-between mb-3">
            <div>
                <h2 class="font-bold text-sm text-slate-900">Rekap & Posting Beban Gaji Operasional ke Jurnal</h2>
                <p class="text-[11px] text-slate-500">Menghitung total hari hadir cabang → posting otomatis Debit <code>5301</code> (Beban Gaji) & Kredit <code>1102</code> (Kas Bank) + mirror ke <code>osave_core.gltrans</code></p>
            </div>
        </div>

        <?php if ($canPostPayroll): ?>
        <form method="POST" action="<?= $baseUrl ?>/index.php?route=hr_post_payroll" class="grid sm:grid-cols-3 gap-3 text-xs mt-4">
            <?= CsrfMiddleware::field() ?>
            <div>
                <label class="block font-bold text-slate-600 mb-1">Cabang</label>
                <select name="id_cabang" required class="w-full border border-slate-300 rounded-xl px-3 py-2.5 bg-slate-50">
                    <?php foreach ($branches as $b): ?>
                        <option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars($b['kode_cabang'] . ' - ' . $b['nama_cabang']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1">Periode (YYYY-MM)</label>
                <input type="month" name="periode" value="<?= date('Y-m') ?>" required class="w-full border border-slate-300 rounded-xl px-3 py-2 bg-slate-50">
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1">Tarif Harian / Staf (Rp)</label>
                <input type="number" name="tarif_harian" value="150000" min="1000" required class="w-full border border-slate-300 rounded-xl px-3 py-2 bg-slate-50">
            </div>
            <div class="sm:col-span-3 pt-1">
                <button type="submit" class="bg-slate-900 hover:bg-slate-800 text-white font-bold px-5 py-2.5 rounded-xl text-xs shadow-xs transition">
                    Posting Beban Gaji ke Jurnal & Laba Rugi Cabang
                </button>
            </div>
        </form>
        <?php else: ?>
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-500 mt-3">
                Fitur posting beban gaji ke akuntansi hanya dapat dijalankan oleh <strong>Store Manager</strong>, <strong>Finance</strong>, atau <strong>Owner</strong>.
            </div>
        <?php endif; ?>

        <!-- Riwayat Posting Gaji -->
        <?php if (!empty($payrolls)): ?>
        <div class="mt-5 pt-4 border-t border-slate-100 overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="text-slate-400 uppercase text-[10px]">
                    <tr>
                        <th class="text-left py-2">Periode</th>
                        <th class="text-left py-2">Cabang</th>
                        <th class="text-right py-2">Hari Hadir</th>
                        <th class="text-right py-2">Total Beban Gaji</th>
                        <th class="text-left py-2 pl-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($payrolls as $pay): ?>
                    <tr>
                        <td class="py-2 font-mono font-bold"><?= htmlspecialchars($pay['periode']) ?></td>
                        <td class="py-2"><?= htmlspecialchars($pay['kode_cabang']) ?></td>
                        <td class="py-2 text-right"><?= (int)$pay['total_hari_hadir'] ?> hr (<?= (int)$pay['jumlah_staf'] ?> staf)</td>
                        <td class="py-2 text-right font-bold text-rose-600">Rp <?= number_format((float)$pay['total_beban_gaji'], 0, ',', '.') ?></td>
                        <td class="py-2 pl-3"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800"><?= htmlspecialchars($pay['status']) ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Tabel Riwayat Absensi & Shift Kasir -->
<div class="grid lg:grid-cols-2 gap-5">
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 font-bold text-sm text-slate-900">Log Kehadiran Staf Toko</div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-slate-50/80 text-slate-500 uppercase text-[10px] tracking-wider">
                    <tr>
                        <th class="text-left px-4 py-3">Tanggal</th>
                        <th class="text-left px-4 py-3">Staf / Peran</th>
                        <th class="text-left px-4 py-3">Cabang</th>
                        <th class="text-left px-4 py-3">Masuk - Pulang</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($attendances)): ?>
                        <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">Belum ada data absensi.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($attendances as $a): ?>
                    <tr class="hover:bg-slate-50/60">
                        <td class="px-4 py-3 font-mono"><?= htmlspecialchars($a['tanggal']) ?></td>
                        <td class="px-4 py-3">
                            <div class="font-bold text-slate-800"><?= htmlspecialchars($a['nama_lengkap']) ?></div>
                            <div class="text-[10px] text-slate-400"><?= htmlspecialchars($a['nama_peran']) ?></div>
                        </td>
                        <td class="px-4 py-3 font-semibold"><?= htmlspecialchars($a['kode_cabang']) ?></td>
                        <td class="px-4 py-3 font-mono text-[11px]">
                            <?= !empty($a['jam_masuk']) ? date('H:i', strtotime($a['jam_masuk'])) : '-' ?> —
                            <?= !empty($a['jam_keluar']) ? date('H:i', strtotime($a['jam_keluar'])) : '<span class="text-emerald-600 font-bold">Aktif</span>' ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 font-bold text-sm text-slate-900">Rekap Shift Kasir (End of Day)</div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-slate-50/80 text-slate-500 uppercase text-[10px] tracking-wider">
                    <tr>
                        <th class="text-left px-4 py-3">Kasir</th>
                        <th class="text-left px-4 py-3">Cabang</th>
                        <th class="text-right px-4 py-3">Kas Awal</th>
                        <th class="text-left px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($shifts)): ?>
                        <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">Belum ada shift kasir.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($shifts as $s): ?>
                    <tr class="hover:bg-slate-50/60">
                        <td class="px-4 py-3 font-bold text-slate-800"><?= htmlspecialchars($s['kasir_nama']) ?></td>
                        <td class="px-4 py-3"><?= htmlspecialchars($s['kode_cabang']) ?></td>
                        <td class="px-4 py-3 text-right font-mono">Rp <?= number_format((float)$s['kas_awal'], 0, ',', '.') ?></td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $s['status'] === 'BUKA' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700' ?>">
                                <?= htmlspecialchars($s['status']) ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
