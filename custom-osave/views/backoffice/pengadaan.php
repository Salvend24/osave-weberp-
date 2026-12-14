<?php
use App\Middleware\CsrfMiddleware;
use App\Middleware\RbacMiddleware;
require __DIR__ . '/../layouts/header.php';
$baseUrl = $config['base_url'];
?>
<div class="mb-5">
    <h1 class="text-xl font-extrabold text-slate-900 tracking-tight">Pengadaan (PO), Blind Receiving & 3-Way Matching</h1>
    <p class="text-xs text-slate-500 mt-0.5">Kontrol Segregation of Duties antar departemen untuk mencegah kecurangan faktur & penerimaan barang</p>
</div>

<!-- Visual 5-Step Workflow Banner -->
<div class="bg-white rounded-2xl border border-slate-200/80 p-4 mb-5 shadow-xs">
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 text-[11px]">
        <div class="flex items-center gap-2 p-2 rounded-xl bg-emerald-50 text-emerald-900 font-semibold">
            <span class="w-6 h-6 rounded-full bg-emerald-600 text-white flex items-center justify-center font-bold shrink-0">1</span>
            <span>Procurement Buat PO</span>
        </div>
        <div class="flex items-center gap-2 p-2 rounded-xl bg-slate-50 text-slate-700 font-semibold">
            <span class="w-6 h-6 rounded-full bg-slate-800 text-white flex items-center justify-center font-bold shrink-0">2</span>
            <span>Approve Owner (&gt;10jt)</span>
        </div>
        <div class="flex items-center gap-2 p-2 rounded-xl bg-amber-50 text-amber-900 font-semibold">
            <span class="w-6 h-6 rounded-full bg-amber-500 text-white flex items-center justify-center font-bold shrink-0">3</span>
            <span>Blind Receiving DC</span>
        </div>
        <div class="flex items-center gap-2 p-2 rounded-xl bg-blue-50 text-blue-900 font-semibold">
            <span class="w-6 h-6 rounded-full bg-blue-600 text-white flex items-center justify-center font-bold shrink-0">4</span>
            <span>Finance 3-Way Match</span>
        </div>
        <div class="flex items-center gap-2 p-2 rounded-xl bg-emerald-50 text-emerald-900 font-semibold">
            <span class="w-6 h-6 rounded-full bg-emerald-700 text-white flex items-center justify-center font-bold shrink-0">5</span>
            <span>Bayar AP (PAID)</span>
        </div>
    </div>
</div>

<div class="grid lg:grid-cols-3 gap-5 mb-6">
    <?php if (RbacMiddleware::hasPermission('buat_po')): ?>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
        <h2 class="font-bold text-sm text-emerald-800 mb-3">1. Buat Purchase Order (Procurement)</h2>
        <form method="POST" action="<?= $baseUrl ?>/index.php?route=po_create" class="space-y-3 text-xs">
            <?= CsrfMiddleware::field() ?>
            <div>
                <label class="block font-bold text-slate-600 mb-1">Pemasok</label>
                <select name="id_pemasok" required class="w-full border border-slate-300 rounded-xl px-3 py-2.5 bg-slate-50 focus:bg-white">
                    <?php foreach ($suppliers as $s): ?>
                        <option value="<?= (int)$s['id'] ?>"><?= htmlspecialchars($s['kode'] . ' - ' . $s['nama_pemasok']) ?> (TOP <?= (int)$s['tempo_hari'] ?> hr)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1">Produk</label>
                <select name="id_produk" required class="w-full border border-slate-300 rounded-xl px-3 py-2.5 bg-slate-50 focus:bg-white">
                    <?php foreach ($products as $p): ?>
                        <option value="<?= (int)$p['id'] ?>"><?= htmlspecialchars($p['sku'] . ' - ' . $p['nama_produk']) ?> (Est. Rp <?= number_format((float)$p['estimasi_harga_karton'], 0, ',', '.') ?>/ktn)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Qty (Karton)</label>
                    <input type="number" name="jml_pesan_karton" value="20" min="1" required class="w-full border border-slate-300 rounded-xl px-3 py-2 bg-slate-50">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Harga / Karton</label>
                    <input type="number" name="harga_beli_karton" value="183000" min="1" required class="w-full border border-slate-300 rounded-xl px-3 py-2 bg-slate-50">
                </div>
            </div>
            <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 rounded-xl shadow-xs transition">Terbitkan PO</button>
        </form>
    </div>
    <?php endif; ?>

    <?php if (RbacMiddleware::hasPermission('blind_receiving')): ?>
    <div class="bg-white rounded-2xl border-2 border-amber-300 p-5 shadow-xs">
        <h2 class="font-bold text-sm text-amber-900 mb-1">2. Blind Receiving (Warehouse DC)</h2>
        <p class="text-[11px] text-amber-800 mb-3">Qty pesanan & harga beli sengaja <strong>disembunyikan</strong>. Hitung fisik aktual sebelum input!</p>
        <?php if (empty($approvedPos)): ?>
            <p class="text-xs text-slate-400 py-6 text-center">Tidak ada PO berstatus DISETUJUI yang menunggu penerimaan.</p>
        <?php else: ?>
            <?php foreach ($approvedPos as $apo): ?>
            <form method="POST" action="<?= $baseUrl ?>/index.php?route=blind_receive" class="space-y-2.5 text-xs border-t border-amber-200 pt-3 mt-3 first:border-0 first:pt-0 first:mt-0">
                <?= CsrfMiddleware::field() ?>
                <input type="hidden" name="id_po" value="<?= (int)$apo['id'] ?>">
                <div class="font-bold text-slate-900"><?= htmlspecialchars($apo['no_po']) ?> · <?= htmlspecialchars($apo['nama_pemasok']) ?></div>
                <?php foreach ($apo['items_blind'] as $ib): ?>
                    <div class="bg-amber-50/70 p-2.5 rounded-xl border border-amber-200 space-y-1.5">
                        <div class="font-semibold text-slate-800"><?= htmlspecialchars($ib['sku'] . ' - ' . $ib['nama_produk']) ?></div>
                        <input type="hidden" name="id_produk[]" value="<?= (int)$ib['id_produk'] ?>">
                        <div class="grid grid-cols-3 gap-1.5">
                            <input type="number" name="jml_aktual_karton[]" min="1" required placeholder="Qty Fisik" class="border border-slate-300 bg-white rounded-lg px-2 py-1.5">
                            <input type="text" name="no_batch[]" placeholder="No Batch" class="border border-slate-300 bg-white rounded-lg px-2 py-1.5">
                            <input type="date" name="tgl_kadaluarsa[]" value="<?= date('Y-m-d', strtotime('+12 months')) ?>" class="border border-slate-300 bg-white rounded-lg px-2 py-1.5">
                        </div>
                    </div>
                <?php endforeach; ?>
                <button type="submit" class="w-full bg-amber-500 hover:bg-amber-600 text-white font-bold py-2.5 rounded-xl transition">Simpan Goods Receipt (Blind)</button>
            </form>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if (RbacMiddleware::hasPermission('verifikasi_3way')): ?>
    <div class="bg-white rounded-2xl border border-blue-200 p-5 shadow-xs">
        <h2 class="font-bold text-sm text-blue-900 mb-3">3. Verifikasi 3-Way Matching (Finance)</h2>
        <?php if (empty($goodsReceipts)): ?>
            <p class="text-xs text-slate-400 py-6 text-center">Belum ada dokumen Goods Receipt (GRN).</p>
        <?php else: ?>
        <form method="POST" action="<?= $baseUrl ?>/index.php?route=invoice_verify" class="space-y-3 text-xs">
            <?= CsrfMiddleware::field() ?>
            <div>
                <label class="block font-bold text-slate-600 mb-1">Pilih PO & GRN</label>
                <select name="id_penerimaan" required onchange="document.getElementById('match-po-id').value=this.options[this.selectedIndex].dataset.po;"
                        class="w-full border border-slate-300 rounded-xl px-3 py-2.5 bg-slate-50">
                    <?php foreach ($goodsReceipts as $gr): ?>
                        <option value="<?= (int)$gr['id'] ?>" data-po="<?= (int)$gr['id_po'] ?>">
                            <?= htmlspecialchars($gr['no_terima'] . ' / ' . $gr['no_po'] . ' - ' . $gr['nama_pemasok']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <input type="hidden" id="match-po-id" name="id_po" value="<?= (int)$goodsReceipts[0]['id_po'] ?>">
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1">No Faktur Pemasok</label>
                <input type="text" name="no_faktur_pemasok" required placeholder="INV-SUP-2026-001" class="w-full border border-slate-300 rounded-xl px-3 py-2 bg-slate-50">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Tagihan DPP (Rp)</label>
                    <input type="number" name="nilai_tagihan" required min="1" class="w-full border border-slate-300 rounded-xl px-3 py-2 bg-slate-50">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">PPN Masukan (Rp)</label>
                    <input type="number" name="ppn_masukan" value="0" min="0" class="w-full border border-slate-300 rounded-xl px-3 py-2 bg-slate-50">
                </div>
            </div>
            <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2.5 rounded-xl transition">Jalankan 3-Way Matching</button>
        </form>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<!-- Daftar PO -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden mb-5">
    <div class="px-5 py-4 border-b border-slate-100 font-bold text-sm text-slate-900">Daftar Purchase Order (PO)</div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs">
            <thead class="bg-slate-50/80 text-slate-500 uppercase text-[10px] tracking-wider">
                <tr>
                    <th class="text-left px-4 py-3">No PO</th>
                    <th class="text-left px-4 py-3">Pemasok</th>
                    <th class="text-right px-4 py-3">Total Nilai</th>
                    <th class="text-left px-4 py-3">Status</th>
                    <th class="text-center px-4 py-3">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($purchaseOrders)): ?>
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada PO.</td></tr>
                <?php endif; ?>
                <?php foreach ($purchaseOrders as $po): ?>
                <tr class="hover:bg-slate-50/60">
                    <td class="px-4 py-3 font-mono font-bold text-slate-900"><?= htmlspecialchars($po['no_po']) ?></td>
                    <td class="px-4 py-3"><?= htmlspecialchars($po['nama_pemasok']) ?></td>
                    <td class="px-4 py-3 text-right font-bold">
                        <?= RbacMiddleware::hasPermission('blind_receiving') && !RbacMiddleware::hasPermission('buat_po')
                            ? '<span class="text-amber-700 italic">[Tersembunyi - Blind Mode]</span>'
                            : 'Rp ' . number_format((float)$po['total_nilai'], 0, ',', '.') ?>
                    </td>
                    <td class="px-4 py-3"><span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700"><?= htmlspecialchars($po['status']) ?></span></td>
                    <td class="px-4 py-3 text-center">
                        <?php if ($po['status'] === 'MENUNGGU_PERSETUJUAN' && RbacMiddleware::hasPermission('setujui_po_besar')): ?>
                        <form method="POST" action="<?= $baseUrl ?>/index.php?route=po_approve" class="inline">
                            <?= CsrfMiddleware::field() ?>
                            <input type="hidden" name="id_po" value="<?= (int)$po['id'] ?>">
                            <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1 rounded-lg font-bold">Approve Owner</button>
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

<!-- Daftar Faktur Pembelian -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100 font-bold text-sm text-slate-900">Faktur Pembelian (AP) & Status 3-Way Matching</div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs">
            <thead class="bg-slate-50/80 text-slate-500 uppercase text-[10px] tracking-wider">
                <tr>
                    <th class="text-left px-4 py-3">No Faktur</th>
                    <th class="text-left px-4 py-3">PO / GRN</th>
                    <th class="text-right px-4 py-3">Tagihan + PPN</th>
                    <th class="text-left px-4 py-3">Status 3-Way</th>
                    <th class="text-left px-4 py-3">Catatan Validasi</th>
                    <th class="text-center px-4 py-3">Pembayaran</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($invoices)): ?>
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada faktur pembelian.</td></tr>
                <?php endif; ?>
                <?php foreach ($invoices as $inv): ?>
                <tr class="hover:bg-slate-50/60">
                    <td class="px-4 py-3 font-mono font-bold"><?= htmlspecialchars($inv['no_faktur_pemasok']) ?></td>
                    <td class="px-4 py-3"><?= htmlspecialchars($inv['no_po'] . ' / ' . $inv['no_terima']) ?></td>
                    <td class="px-4 py-3 text-right font-bold">Rp <?= number_format((float)$inv['nilai_tagihan'] + (float)$inv['ppn_masukan'], 0, ',', '.') ?></td>
                    <td class="px-4 py-3">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold <?= $inv['status_cocok'] === 'DITAHAN_SELISIH' ? 'bg-rose-100 text-rose-800' : ($inv['status_cocok'] === 'LUNAS' ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800') ?>">
                            <?= htmlspecialchars($inv['status_cocok']) ?>
                        </span>
                    </td>
                    <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars((string)$inv['catatan_selisih']) ?></td>
                    <td class="px-4 py-3 text-center">
                        <?php if ($inv['status_cocok'] === 'TERPOSTING' && RbacMiddleware::hasPermission('bayar_utang')): ?>
                        <form method="POST" action="<?= $baseUrl ?>/index.php?route=invoice_pay" class="inline">
                            <?= CsrfMiddleware::field() ?>
                            <input type="hidden" name="id_faktur" value="<?= (int)$inv['id'] ?>">
                            <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1 rounded-lg font-bold">Bayar (PAID)</button>
                        </form>
                        <?php elseif ($inv['status_cocok'] === 'DITAHAN_SELISIH'): ?>
                            <span class="text-rose-600 font-extrabold">🔒 HOLD</span>
                        <?php else: ?>
                            <span class="text-slate-400"><?= htmlspecialchars($inv['status_cocok']) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
