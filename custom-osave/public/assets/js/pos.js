// custom-osave/public/assets/js/pos.js
function posApp(products, ppnRate) {
    return {
        products: products,
        ppnRate: ppnRate,
        barcodeInput: '',
        activeCategory: 'SEMUA',
        cart: [],
        metodeBayar: 'TUNAI',
        isB2b: false,
        namaPelanggan: '',
        npwpPelanggan: '',
        scanError: '',

        get categories() {
            const set = new Set(this.products.map(p => p.kategori || 'Umum'));
            return ['SEMUA', ...Array.from(set)];
        },

        get filteredProducts() {
            const q = this.barcodeInput.trim().toLowerCase();
            return this.products.filter(p => {
                const matchCat = this.activeCategory === 'SEMUA' || (p.kategori || 'Umum') === this.activeCategory;
                if (!matchCat) return false;
                if (!q) return true;
                return (p.nama_produk && p.nama_produk.toLowerCase().includes(q)) ||
                       (p.sku && p.sku.toLowerCase().includes(q)) ||
                       (p.barcode && p.barcode.toLowerCase().includes(q));
            });
        },

        addProduct(prod) {
            this.scanError = '';
            const totalStok = (parseInt(prod.jml_karton) * parseInt(prod.isi_per_karton)) + parseInt(prod.jml_pcs);
            const existing = this.cart.find(c => c.id_produk === prod.id);
            const nextQty = existing ? existing.qty + 1 : 1;
            if (nextQty > totalStok) {
                this.scanError = `Stok habis untuk ${prod.nama_produk} (Maks ${totalStok} pcs).`;
                return;
            }
            if (existing) {
                existing.qty = nextQty;
            } else {
                this.cart.push({
                    id_produk: prod.id,
                    sku: prod.sku,
                    nama_produk: prod.nama_produk,
                    harga: parseFloat(prod.harga_edlp),
                    jml_pcs_rak: parseInt(prod.jml_pcs),
                    jml_karton: parseInt(prod.jml_karton),
                    isi_per_karton: parseInt(prod.isi_per_karton),
                    qty: 1
                });
            }
        },

        scanBarcode() {
            const q = this.barcodeInput.trim().toLowerCase();
            if (!q) return;
            const found = this.products.find(p =>
                (p.barcode && p.barcode.toLowerCase() === q) ||
                (p.sku && p.sku.toLowerCase() === q)
            );
            if (!found) {
                this.scanError = `Barcode / SKU "${this.barcodeInput}" tidak ditemukan.`;
            } else {
                this.addProduct(found);
                this.barcodeInput = '';
            }
        },

        updateQty(index, delta) {
            const item = this.cart[index];
            const prod = this.products.find(p => p.id === item.id_produk);
            const maxStok = (parseInt(prod.jml_karton) * parseInt(prod.isi_per_karton)) + parseInt(prod.jml_pcs);
            const next = item.qty + delta;
            if (next <= 0) {
                this.cart.splice(index, 1);
            } else if (next <= maxStok) {
                item.qty = next;
            }
        },

        clearCart() {
            this.cart = [];
            this.scanError = '';
        },

        get totalItems() {
            return this.cart.reduce((sum, i) => sum + i.qty, 0);
        },

        get subtotal() {
            return this.cart.reduce((sum, i) => sum + (i.harga * i.qty), 0);
        },

        get ppn() {
            return this.isB2b ? Math.round(this.subtotal * this.ppnRate) : 0;
        },

        get grandTotal() {
            return this.subtotal + this.ppn;
        },

        get cartJson() {
            return JSON.stringify(this.cart.map(i => ({ id_produk: i.id_produk, qty: i.qty })));
        },

        formatRp(n) {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(n));
        }
    };
}
