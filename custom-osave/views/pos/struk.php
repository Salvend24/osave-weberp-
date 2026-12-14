<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Struk <?= htmlspecialchars($trx['no_struk']) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print { .no-print { display: none; } }
    </style>
</head>
<body class="bg-slate-100 p-6 flex flex-col items-center">
    <div class="no-print mb-4 flex gap-2">
        <button onclick="window.print()" class="bg-emerald-700 text-white px-4 py-2 rounded-lg text-xs font-bold">
            Cetak Struk / Simpan PDF
        </button>
        <button onclick="window.close()" class="bg-slate-300 text-slate-800 px-4 py-2 rounded-lg text-xs font-semibold">
            Tutup
        </button>
    </div>

    <div class="bg-white border border-slate-300 shadow p-5 <?= $trx['is_faktur_b2b'] ? 'w-full max-w-xl' : 'w-80 font-mono' ?> text-xs">
        <div class="text-center border-b border-dashed border-slate-400 pb-3 mb-3">
            <div class="font-extrabold text-base">O!SAVE HARD DISCOUNT</div>
            <div><?= htmlspecialchars($trx['nama_cabang']) ?> (<?= htmlspecialchars($trx['kode_cabang']) ?>)</div>
            <div class="text-[11px] text-slate-600"><?= htmlspecialchars((string)$trx['alamat_cabang']) ?></div>
            <?php if ($trx['is_faktur_b2b']): ?>
                <div class="mt-2 font-bold text-sm text-emerald-800">SALES INVOICE B2B · <?= htmlspecialchars((string)$trx['no_faktur']) ?></div>
            <?php endif; ?>
        </div>

        <div class="space-y-0.5 mb-3 text-[11px]">
            <div>No Struk : <strong><?= htmlspecialchars($trx['no_struk']) ?></strong></div>
            <div>Tanggal  : <?= htmlspecialchars($trx['dibuat_pada']) ?></div>
            <div>Kasir    : <?= htmlspecialchars($trx['kasir_nama']) ?></div>
            <div>Metode   : <?= htmlspecialchars($trx['metode_bayar']) ?></div>
            <?php if ($trx['is_faktur_b2b']): ?>
                <div>Pelanggan: <strong><?= htmlspecialchars((string)$trx['nama_pelanggan']) ?></strong>
                    <?= $trx['npwp_pelanggan'] ? '(NPWP: ' . htmlspecialchars($trx['npwp_pelanggan']) . ')' : '' ?>
                </div>
            <?php endif; ?>
        </div>

        <table class="w-full border-t border-b border-dashed border-slate-400 py-2 mb-3">
            <thead>
                <tr class="text-left">
                    <th class="py-1">Item</th>
                    <th class="py-1 text-right">Qty</th>
                    <th class="py-1 text-right">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php $subTotal = 0; foreach ($trx['items'] as $it): $subTotal += (float)$it['subtotal']; ?>
                <tr>
                    <td class="py-1">
                        <?= htmlspecialchars($it['nama_produk']) ?><br>
                        <span class="text-[10px] text-slate-500">@ Rp <?= number_format((float)$it['harga'], 0, ',', '.') ?></span>
                    </td>
                    <td class="py-1 text-right"><?= (int)$it['jml_pcs'] ?></td>
                    <td class="py-1 text-right">Rp <?= number_format((float)$it['subtotal'], 0, ',', '.') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="space-y-1 text-right">
            <?php if ($trx['is_faktur_b2b']): ?>
                <div>Subtotal: Rp <?= number_format($subTotal, 0, ',', '.') ?></div>
                <div>PPN Keluaran (11%): Rp <?= number_format((float)$trx['ppn_keluaran'], 0, ',', '.') ?></div>
            <?php endif; ?>
            <div class="text-sm font-extrabold">TOTAL: Rp <?= number_format((float)$trx['total'], 0, ',', '.') ?></div>
        </div>

        <div class="text-center border-t border-dashed border-slate-400 pt-3 mt-4 text-[10px] text-slate-600">
            Terima kasih telah berbelanja di O!Save!<br>
            Jaminan Harga Rendah Setiap Hari (EDLP) & Retur Tanpa Syarat.
        </div>
    </div>
</body>
</html>
