<?php
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\RbacMiddleware;
require __DIR__ . '/../layouts/header.php';
$baseUrl = $config['base_url'];
$user    = AuthMiddleware::user();
?>
<div class="mb-5">
    <h1 class="text-xl font-extrabold text-slate-900 tracking-tight">Manajemen Gudang (DC), Transfer Stok & FEFO</h1>
    <p class="text-xs text-slate-500 mt-0.5">Distribusi stok antar lokasi (DC → Cabang) dan pemantauan tanggal kedaluwarsa (First Expired, First Out)</p>
</div>

<div class="grid lg:grid-cols-12 gap-5 mb-6">
    <?php if (RbacMiddleware::hasPermission('buat_transfer')): ?>
    <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
        <h2 class="font-bold text-sm text-emerald-800 mb-3">Kirim Transfer Stok (DC → Cabang)</h2>
        <form method="POST" action="<?= $baseUrl ?>/index.php?route=transfer_create" class="space-y-3 text-xs">
            <?= CsrfMiddleware::field() ?>
            <div>
                <label class="block font-bold text-slate-600 mb-1">Cabang Tujuan</label>
                <select name="ke_cabang" required class="w-full border border-slate-300 rounded-xl px-3 py-2.5 bg-slate-50">
                    <?php foreach ($stores as $st): ?>
                        <option value="<?= (int)$st['id'] ?>"><?= htmlspecialchars($st['kode_cabang'] . ' - ' . $st['nama_cabang']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1">Produk (Stok Tersedia di DC)</label>
                <select name="id_produk" required class="w-full border border-slate-300 rounded-xl px-3 py-2.5 bg-slate-50">
                    <?php foreach ($products as $p): ?>
                        <option value="<?= (int)$p['id'] ?>"><?= htmlspecialchars($p['sku'] . ' - ' . $p['nama_produk']) ?> (DC: <?= (int)$p['jml_karton'] ?> karton)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1">Jumlah Kirim (Karton)</label>
                <input type="number" name="jml_karton" value="5" min="1" required class="w-full border border-slate-300 rounded-xl px-3 py-2 bg-slate-50">
            </div>
            <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 rounded-xl transition">Kirim Surat Jalan Transfer</button>
        </form>
    </div>
    <?php endif; ?>

    <div class="<?= RbacMiddleware::hasPermission('buat_transfer') ? 'lg:col-span-7' : 'lg:col-span-12' ?> bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 font-bold text-sm text-slate-900">Daftar Transfer Stok (In-Transit & Diterima)</div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-slate-50/80 text-slate-500 uppercase text-[10px] tracking-wider">
                    <tr>
                        <th class="text-left px-4 py-3">No Transfer</th>
                        <th class="text-left px-4 py-3">Rute</th>
                        <th class="text-left px-4 py-3">Item</th>
                        <th class="text-left px-4 py-3">Status</th>
                        <th class="text-center px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($transfers)): ?>
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada transfer stok.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($transfers as $t): ?>
                    <tr class="hover:bg-slate-50/60">
                        <td class="px-4 py-3 font-mono font-bold"><?= htmlspecialchars($t['no_transfer']) ?></td>
                        <td class="px-4 py-3"><?= htmlspecialchars($t['asal_nama'] . ' → ' . $t['tujuan_nama']) ?></td>
                        <td class="px-4 py-3">
                            <?php foreach ($t['items'] as $it): ?>
                                <div><?= htmlspecialchars($it['nama_produk']) ?> (<strong><?= (int)$it['jml_karton_kirim'] ?> ktn</strong>)</div>
                            <?php endforeach; ?>
                        </td>
                        <td class="px-4 py-3"><span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100"><?= htmlspecialchars($t['status']) ?></span></td>
                        <td class="px-4 py-3 text-center">
                            <?php if ($t['status'] === 'DALAM_PENGIRIMAN' && RbacMiddleware::hasPermission('terima_transfer') && (int)$t['ke_cabang'] === (int)$user['id_cabang']): ?>
                            <form method="POST" action="<?= $baseUrl ?>/index.php?route=transfer_receive" class="inline">
                                <?= CsrfMiddleware::field() ?>
                                <input type="hidden" name="id_transfer" value="<?= (int)$t['id'] ?>">
                                <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1 rounded-lg font-bold">Konfirmasi Terima</button>
                            </form>
                            <?php else: ?>
                                <span class="text-slate-400">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Stock Opname Cabang / DC -->
<?php if (RbacMiddleware::hasAnyPermission(['opname_dc', 'opname_toko'])): ?>
<div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs mb-6">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
        <div>
            <h2 class="font-bold text-sm text-amber-800">Stock Opname Fisik — <?= htmlspecialchars($user['kode_cabang'] . ' · ' . $user['nama_cabang']) ?></h2>
            <p class="text-[11px] text-slate-500">Sesuaikan stok sistem dengan hasil hitung fisik rak/gudang. Selisih otomatis tercatat ke Jurnal Penyesuaian (5201/1201), Audit Log, dan webERP Core.</p>
        </div>
    </div>
    <form method="POST" action="<?= $baseUrl ?>/index.php?route=stock_opname" class="grid md:grid-cols-12 gap-3 text-xs items-end">
        <?= CsrfMiddleware::field() ?>
        <div class="md:col-span-4">
            <label class="block font-bold text-slate-600 mb-1">Produk di Lokasi Ini</label>
            <select name="id_produk" required class="w-full border border-slate-300 rounded-xl px-3 py-2.5 bg-slate-50">
                <?php foreach ($opnameProducts as $op): ?>
                    <option value="<?= (int)$op['id'] ?>"><?= htmlspecialchars($op['sku'] . ' - ' . $op['nama_produk']) ?> (Sistem: <?= (int)$op['jml_karton'] ?> ktn, <?= (int)$op['jml_pcs'] ?> pcs)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="md:col-span-2">
            <label class="block font-bold text-slate-600 mb-1">Fisik Karton</label>
            <input type="number" name="aktual_karton" value="0" min="0" required class="w-full border border-slate-300 rounded-xl px-3 py-2 bg-slate-50">
        </div>
        <div class="md:col-span-2">
            <label class="block font-bold text-slate-600 mb-1">Fisik Eceran (Pcs)</label>
            <input type="number" name="aktual_pcs" value="0" min="0" required class="w-full border border-slate-300 rounded-xl px-3 py-2 bg-slate-50">
        </div>
        <div class="md:col-span-2">
            <label class="block font-bold text-slate-600 mb-1">Catatan</label>
            <input type="text" name="catatan" placeholder="Misal: Opname harian" class="w-full border border-slate-300 rounded-xl px-3 py-2 bg-slate-50">
        </div>
        <div class="md:col-span-2">
            <button type="submit" class="w-full bg-amber-600 hover:bg-amber-700 text-white font-bold py-2.5 rounded-xl transition">Simpan Opname</button>
        </div>
    </form>
</div>
<?php endif; ?>

<!-- Stok Multi-Cabang FEFO -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100 font-bold text-sm text-slate-900">Persediaan Stok Multi-Cabang (Urutan FEFO — Kedaluwarsa Terdekat)</div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs">
            <thead class="bg-slate-50/80 text-slate-500 uppercase text-[10px] tracking-wider">
                <tr>
                    <th class="text-left px-4 py-3">Cabang</th>
                    <th class="text-left px-4 py-3">SKU / Produk</th>
                    <th class="text-right px-4 py-3">Karton</th>
                    <th class="text-right px-4 py-3">Eceran (Pcs)</th>
                    <th class="text-right px-4 py-3">Setara Pcs</th>
                    <th class="text-left px-4 py-3">Kedaluwarsa (FEFO)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($stocks as $st): ?>
                <tr class="hover:bg-slate-50/60">
                    <td class="px-4 py-3 font-bold text-slate-800"><?= htmlspecialchars($st['kode_cabang'] . ' - ' . $st['nama_cabang']) ?></td>
                    <td class="px-4 py-3"><?= htmlspecialchars($st['sku'] . ' · ' . $st['nama_produk']) ?></td>
                    <td class="px-4 py-3 text-right font-semibold"><?= (int)$st['jml_karton'] ?></td>
                    <td class="px-4 py-3 text-right font-semibold"><?= (int)$st['jml_pcs'] ?></td>
                    <td class="px-4 py-3 text-right font-extrabold text-emerald-700"><?= (int)$st['total_setara_pcs'] ?> pcs</td>
                    <td class="px-4 py-3 font-mono"><?= htmlspecialchars((string)($st['tgl_kadaluarsa'] ?? '-')) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
