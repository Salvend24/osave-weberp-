<?php
use App\Middleware\CsrfMiddleware;
require __DIR__ . '/../layouts/header.php';
$baseUrl    = $config['base_url'];
$limitKasir = (float)$config['retur_limit_kasir'];
?>
<div class="mb-5">
    <h1 class="text-xl font-extrabold text-slate-900 tracking-tight">Retur Tanpa Struk (Unconditional Return)</h1>
    <p class="text-xs text-slate-500 mt-0.5">
        Pengembalian barang tanpa syarat · Nominal di atas <strong>Rp <?= number_format($limitKasir, 0, ',', '.') ?></strong> wajib <strong>PIN Override Store Manager</strong> cabang ini (Demo PIN: <code class="bg-amber-100 text-amber-900 px-1.5 py-0.5 rounded font-bold">123456</code>).
    </p>
</div>

<div class="grid lg:grid-cols-12 gap-5"
     x-data='{
        products: <?= json_encode($products, JSON_UNESCAPED_UNICODE) ?>,
        selectedId: <?= !empty($products) ? (int)$products[0]['id'] : 0 ?>,
        qty: 1,
        limit: <?= $limitKasir ?>,
        get selectedProd() { return this.products.find(p => p.id == this.selectedId) || { harga_edlp: 0 }; },
        get refundTotal() { return parseFloat(this.selectedProd.harga_edlp || 0) * Math.max(1, parseInt(this.qty || 1)); },
        get needsPin() { return this.refundTotal > this.limit; }
     }'>

    <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
        <h2 class="font-bold text-sm text-slate-900 mb-4">Form Proses Retur Pelanggan</h2>

        <form method="POST" action="<?= $baseUrl ?>/index.php?route=retur_store" class="space-y-4">
            <?= CsrfMiddleware::field() ?>

            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1.5">Produk yang Dikembalikan</label>
                <select name="id_produk" x-model="selectedId" required class="w-full border border-slate-300 rounded-xl px-3 py-2.5 text-sm bg-slate-50 focus:bg-white">
                    <?php foreach ($products as $p): ?>
                        <option value="<?= (int)$p['id'] ?>">
                            <?= htmlspecialchars($p['sku'] . ' - ' . $p['nama_produk']) ?> (Rp <?= number_format((float)$p['harga_edlp'], 0, ',', '.') ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Jumlah (Pcs)</label>
                    <input type="number" name="jml_pcs" x-model="qty" min="1" required class="w-full border border-slate-300 rounded-xl px-3 py-2.5 text-sm bg-slate-50 focus:bg-white">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Kondisi Fisik</label>
                    <select name="kondisi" required class="w-full border border-slate-300 rounded-xl px-3 py-2.5 text-sm bg-slate-50 focus:bg-white">
                        <option value="LAYAK_JUAL">LAYAK_JUAL (Kembali Stok)</option>
                        <option value="RUSAK_WASTE">RUSAK_WASTE (Catat Waste)</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1.5">Alasan Retur</label>
                <input type="text" name="alasan" placeholder="Contoh: Kemasan penyok / berubah pikiran"
                       class="w-full border border-slate-300 rounded-xl px-3 py-2.5 text-sm bg-slate-50 focus:bg-white">
            </div>

            <div class="p-4 rounded-2xl bg-slate-950 text-white flex items-center justify-between">
                <span class="text-xs text-slate-400 font-semibold">Estimasi Refund Tunai</span>
                <strong class="text-amber-400 text-lg font-extrabold" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(refundTotal)"></strong>
            </div>

            <div x-show="needsPin" x-transition class="p-4 rounded-2xl bg-amber-50 border-2 border-amber-400 space-y-2">
                <div class="text-xs font-extrabold text-amber-950 flex items-center gap-1.5">
                    <span>🔒</span> Otorisasi PIN Store Manager Diperlukan
                </div>
                <p class="text-[11px] text-amber-800">Nominal refund melampaui batas kasir (Rp <?= number_format($limitKasir, 0, ',', '.') ?>).</p>
                <input type="password" name="pin_manajer" :required="needsPin" placeholder="Masukkan PIN Store Manager cabang ini"
                       class="w-full border border-amber-400 bg-white rounded-xl px-3.5 py-2.5 text-sm font-mono tracking-widest">
            </div>

            <button type="submit" class="w-full bg-rose-600 hover:bg-rose-700 text-white font-bold py-3 rounded-xl text-sm shadow-md shadow-rose-600/20 transition">
                Proses Refund & Catat Jurnal Otomatis
            </button>
        </form>
    </div>

    <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 font-bold text-sm text-slate-900">Riwayat Retur Cabang</div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-slate-50/80 text-slate-500 uppercase text-[10px] tracking-wider">
                    <tr>
                        <th class="text-left px-4 py-3">No Retur</th>
                        <th class="text-left px-4 py-3">Produk</th>
                        <th class="text-right px-4 py-3">Qty</th>
                        <th class="text-right px-4 py-3">Refund</th>
                        <th class="text-left px-4 py-3">Kondisi</th>
                        <th class="text-left px-4 py-3">Otorisasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($returns)): ?>
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada data retur.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($returns as $r): ?>
                    <tr class="hover:bg-slate-50/60">
                        <td class="px-4 py-3 font-mono font-semibold"><?= htmlspecialchars($r['no_retur']) ?></td>
                        <td class="px-4 py-3"><?= htmlspecialchars($r['nama_produk']) ?></td>
                        <td class="px-4 py-3 text-right font-semibold"><?= (int)$r['jml_pcs'] ?></td>
                        <td class="px-4 py-3 text-right font-bold text-rose-600">Rp <?= number_format((float)$r['nilai_refund'], 0, ',', '.') ?></td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $r['kondisi'] === 'LAYAK_JUAL' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' ?>">
                                <?= htmlspecialchars($r['kondisi']) ?>
                            </span>
                        </td>
                        <td class="px-4 py-3"><?= $r['penyetuju_nama'] ? '<span class="font-semibold text-amber-800">🔑 ' . htmlspecialchars($r['penyetuju_nama']) . '</span>' : '<span class="text-slate-400">Batas Kasir</span>' ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
