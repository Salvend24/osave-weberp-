<?php
use App\Middleware\CsrfMiddleware;
require __DIR__ . '/../layouts/header.php';
$baseUrl   = $config['base_url'];
$lastTrxId = $_SESSION['last_trx_id'] ?? null;
unset($_SESSION['last_trx_id']);
?>
<script src="<?= $baseUrl ?>/assets/js/pos.js"></script>

<!-- Shift & Action Bar -->
<div class="bg-white rounded-2xl border border-slate-200/80 p-4 mb-5 shadow-xs flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-lg font-extrabold text-slate-900 tracking-tight">Terminal POS Kasir Cepat</h1>
        <p class="text-xs text-slate-500">Harga EDLP terpusat · Auto-Break Karton → Pcs otomatis · Transaksi ACID</p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <?php if ($lastTrxId): ?>
            <a href="<?= $baseUrl ?>/index.php?route=pos_struk&id=<?= (int)$lastTrxId ?>" target="_blank"
               class="inline-flex items-center gap-1.5 bg-amber-400 hover:bg-amber-300 text-slate-950 font-bold text-xs px-3.5 py-2 rounded-xl shadow-xs transition">
                🖨 Cetak Struk Terakhir
            </a>
        <?php endif; ?>

        <?php if ($shift): ?>
            <span class="inline-flex items-center gap-1.5 bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold px-3 py-2 rounded-xl">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                Shift #<?= (int)$shift['id'] ?> BUKA · Modal Rp <?= number_format((float)$shift['kas_awal'], 0, ',', '.') ?>
            </span>
            <form method="POST" action="<?= $baseUrl ?>/index.php?route=shift_close" class="flex items-center gap-1.5"
                  onsubmit="return confirm('Tutup shift kasir (End of Day) sekarang?');">
                <?= CsrfMiddleware::field() ?>
                <input type="number" name="kas_akhir_aktual" required min="0" placeholder="Kas fisik (Rp)"
                       class="border border-slate-300 rounded-xl px-3 py-2 text-xs w-36 bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-rose-500">
                <button type="submit" class="bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold px-3.5 py-2 rounded-xl transition">
                    Tutup Shift (EOD)
                </button>
            </form>
        <?php else: ?>
            <form method="POST" action="<?= $baseUrl ?>/index.php?route=shift_open" class="flex items-center gap-2">
                <?= CsrfMiddleware::field() ?>
                <input type="number" name="kas_awal" value="500000" required min="0"
                       class="border border-slate-300 rounded-xl px-3 py-2 text-xs w-36 bg-slate-50 focus:bg-white" placeholder="Modal kas awal">
                <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-4 py-2 rounded-xl shadow-xs transition">
                    + Buka Shift Kasir
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php if (!$shift): ?>
    <div class="bg-amber-50 border border-amber-300 text-amber-900 rounded-2xl p-4 text-xs font-medium mb-5 flex items-center gap-3">
        <span class="text-lg">🔒</span>
        <div><strong>Shift Kasir Belum Dibuka:</strong> Kasir wajib membuka shift (input modal kas awal laci) sebelum memproses pembayaran.</div>
    </div>
<?php endif; ?>

<div x-data='posApp(<?= json_encode($products, JSON_UNESCAPED_UNICODE) ?>, <?= (float)$config['ppn_rate'] ?>)'
     class="grid lg:grid-cols-12 gap-5">

    <!-- Left: Barcode Scanner + Category Pills + Product Grid -->
    <div class="lg:col-span-7 space-y-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-xs space-y-3">
            <div class="flex gap-2">
                <div class="relative flex-1">
                    <input type="text" x-model="barcodeInput" @keydown.enter.prevent="scanBarcode()"
                           placeholder="Scan barcode, ketik SKU, atau cari nama produk..."
                           class="w-full border border-slate-300 rounded-xl pl-4 pr-3 py-2.5 text-sm bg-slate-50 focus:bg-white focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                </div>
                <button type="button" @click="scanBarcode()"
                        class="bg-slate-900 hover:bg-slate-800 text-white px-5 py-2.5 rounded-xl text-xs font-bold transition">
                    Scan / Enter
                </button>
            </div>

            <!-- Category Filter Pills -->
            <div class="flex flex-wrap items-center gap-1.5">
                <template x-for="cat in categories" :key="cat">
                    <button type="button" @click="activeCategory = cat"
                            :class="activeCategory === cat ? 'bg-emerald-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                            class="px-3 py-1 rounded-full text-[11px] font-bold transition" x-text="cat"></button>
                </template>
            </div>

            <p x-show="scanError" x-text="scanError" class="text-xs text-rose-600 font-semibold"></p>
        </div>

        <div class="grid sm:grid-cols-2 gap-3.5">
            <template x-for="p in filteredProducts" :key="p.id">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-xs hover:shadow-md hover:border-emerald-400 transition flex flex-col justify-between group">
                    <div>
                        <div class="flex items-center justify-between text-[10px] mb-2">
                            <span class="font-mono font-bold px-2 py-0.5 rounded-md bg-slate-100 text-slate-600" x-text="p.sku"></span>
                            <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold" x-text="p.kategori || 'Umum'"></span>
                        </div>
                        <h3 class="font-bold text-slate-900 text-sm leading-snug" x-text="p.nama_produk"></h3>
                        <div class="text-[11px] text-slate-400 font-mono mt-0.5" x-text="'Barcode: ' + p.barcode"></div>
                        <div class="mt-2.5 flex items-baseline gap-1">
                            <span class="text-emerald-700 font-extrabold text-lg" x-text="formatRp(p.harga_edlp)"></span>
                            <span class="text-[10px] font-semibold text-slate-400">/ pcs EDLP</span>
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                        <div class="text-[11px] text-slate-600 leading-tight">
                            <div>Rak: <strong class="text-slate-900" x-text="p.jml_pcs + ' pcs'"></strong></div>
                            <div class="text-[10px] text-slate-400" x-text="'Karton: ' + p.jml_karton + ' (isi ' + p.isi_per_karton + ')'"></div>
                        </div>
                        <button type="button" @click="addProduct(p)"
                                class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-3.5 py-2 rounded-xl shadow-xs transition">
                            + Tambah
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <!-- Right: Modern Cart & Payment Terminal -->
    <div class="lg:col-span-5">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm sticky top-20">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h2 class="font-extrabold text-slate-900 text-base">Keranjang Belanja</h2>
                    <p class="text-[11px] text-slate-500" x-text="totalItems + ' item dipilih'"></p>
                </div>
                <button type="button" x-show="cart.length > 0" @click="clearCart()"
                        class="text-[11px] font-bold text-rose-600 hover:underline">Kosongkan</button>
            </div>

            <div class="divide-y divide-slate-100 max-h-64 overflow-y-auto my-3">
                <template x-if="cart.length === 0">
                    <div class="py-10 text-center">
                        <div class="text-2xl mb-1">🛒</div>
                        <p class="text-xs text-slate-400">Scan barcode atau klik produk untuk mulai transaksi.</p>
                    </div>
                </template>
                <template x-for="(item, idx) in cart" :key="item.id_produk">
                    <div class="py-3 flex items-center justify-between gap-2 text-xs">
                        <div class="flex-1 min-w-0">
                            <div class="font-bold text-slate-900 truncate" x-text="item.nama_produk"></div>
                            <div class="text-[11px] text-slate-500" x-text="formatRp(item.harga) + ' × ' + item.qty"></div>
                            <div x-show="item.qty > item.jml_pcs_rak"
                                 class="mt-1 inline-flex items-center gap-1 text-[10px] font-bold bg-amber-100 text-amber-800 px-2 py-0.5 rounded-full">
                                ⚡ Auto-Break Karton → Pcs
                            </div>
                        </div>
                        <div class="flex items-center gap-1 bg-slate-100 rounded-xl p-1">
                            <button type="button" @click="updateQty(idx, -1)" class="w-6 h-6 rounded-lg bg-white shadow-xs hover:bg-slate-200 font-bold">-</button>
                            <span class="w-7 text-center font-extrabold text-slate-900" x-text="item.qty"></span>
                            <button type="button" @click="updateQty(idx, 1)" class="w-6 h-6 rounded-lg bg-white shadow-xs hover:bg-slate-200 font-bold">+</button>
                        </div>
                        <div class="w-24 text-right font-extrabold text-slate-900" x-text="formatRp(item.harga * item.qty)"></div>
                    </div>
                </template>
            </div>

            <form method="POST" action="<?= $baseUrl ?>/index.php?route=pos_checkout" class="space-y-3 border-t border-slate-100 pt-4">
                <?= CsrfMiddleware::field() ?>
                <input type="hidden" name="cart_json" :value="cartJson">

                <div class="grid grid-cols-3 gap-2 text-xs">
                    <label class="cursor-pointer border rounded-xl p-2.5 text-center transition"
                           :class="metodeBayar==='TUNAI' ? 'border-emerald-600 bg-emerald-50 text-emerald-800 font-bold' : 'border-slate-200 hover:bg-slate-50'">
                        <input type="radio" name="metode_bayar" value="TUNAI" x-model="metodeBayar" class="hidden"> 💵 Tunai
                    </label>
                    <label class="cursor-pointer border rounded-xl p-2.5 text-center transition"
                           :class="metodeBayar==='QRIS' ? 'border-emerald-600 bg-emerald-50 text-emerald-800 font-bold' : 'border-slate-200 hover:bg-slate-50'">
                        <input type="radio" name="metode_bayar" value="QRIS" x-model="metodeBayar" class="hidden"> 📱 QRIS
                    </label>
                    <label class="cursor-pointer border rounded-xl p-2.5 text-center transition"
                           :class="metodeBayar==='DEBIT' ? 'border-emerald-600 bg-emerald-50 text-emerald-800 font-bold' : 'border-slate-200 hover:bg-slate-50'">
                        <input type="radio" name="metode_bayar" value="DEBIT" x-model="metodeBayar" class="hidden"> 💳 Debit
                    </label>
                </div>

                <label class="flex items-center gap-2 text-xs text-slate-700 bg-slate-50 px-3 py-2 rounded-xl border border-slate-200/80 cursor-pointer">
                    <input type="checkbox" name="is_faktur_b2b" value="1" x-model="isB2b" class="rounded text-emerald-600">
                    <span>Terbitkan <strong>Sales Invoice B2B / Grosir</strong> (+ PPN 11%)</span>
                </label>

                <div x-show="isB2b" class="space-y-2 bg-blue-50/60 p-3 rounded-xl border border-blue-200">
                    <input type="text" name="nama_pelanggan" x-model="namaPelanggan" placeholder="Nama Pelanggan / Perusahaan B2B"
                           class="w-full border border-blue-200 bg-white rounded-lg px-3 py-2 text-xs">
                    <input type="text" name="npwp_pelanggan" x-model="npwpPelanggan" placeholder="NPWP Pelanggan (opsional)"
                           class="w-full border border-blue-200 bg-white rounded-lg px-3 py-2 text-xs">
                </div>

                <div class="bg-slate-950 text-white rounded-2xl p-4 space-y-1.5 text-xs">
                    <div class="flex justify-between text-slate-400">
                        <span>Subtotal</span>
                        <span x-text="formatRp(subtotal)"></span>
                    </div>
                    <div x-show="isB2b" class="flex justify-between text-amber-300">
                        <span>PPN Keluaran (11%)</span>
                        <span x-text="formatRp(ppn)"></span>
                    </div>
                    <div class="flex justify-between items-baseline text-lg font-extrabold pt-2 border-t border-slate-800">
                        <span class="text-xs uppercase tracking-wider text-slate-400">Total Bayar</span>
                        <span class="text-emerald-400" x-text="formatRp(grandTotal)"></span>
                    </div>
                </div>

                <button type="submit" :disabled="cart.length === 0 || <?= $shift ? 'false' : 'true' ?>"
                        class="w-full bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 disabled:from-slate-300 disabled:to-slate-300 disabled:cursor-not-allowed text-white font-bold py-3.5 rounded-xl text-sm shadow-lg shadow-emerald-600/20 transition">
                    Bayar & Simpan Transaksi (ACID)
                </button>
            </form>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
