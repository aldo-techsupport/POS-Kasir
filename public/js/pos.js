document.addEventListener('alpine:init', () => {
    Alpine.data('posApp', (allProducts, checkoutUrl, csrfToken, storeInfo) => ({
        products: allProducts,
        storeInfo: storeInfo,
        query: '',
        cart: [],
        selected: null,
        paid: '',
        pending: false,
        confirmOpen: false,
        result: null,
        notif: '',
        notifOk: false,
        highlight: -1,
        _inputT: null,
        _autoFocusHandler: null,

        init() {
            this._autoFocusHandler = (e) => {
                const tag = document.activeElement?.tagName;
                if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;
                if (e.ctrlKey || e.metaKey || e.altKey) return;
                if (this.confirmOpen) return;
                if (e.key && e.key.length === 1) {
                    this.$refs.skuInput?.focus();
                }
            };
            document.addEventListener('keydown', this._autoFocusHandler);
        },
        destroy() {
            if (this._autoFocusHandler) document.removeEventListener('keydown', this._autoFocusHandler);
        },

        get suggestions() {
            const q = this.query.trim().toLowerCase();
            if (!q) return [];
            const exact = this.products.find(p => (p.sku ?? '').toLowerCase() === q);
            if (exact) return [];
            return this.products.filter(p =>
                p.name.toLowerCase().includes(q) ||
                (p.sku ?? '').toLowerCase().includes(q)
            ).slice(0, 8);
        },
        get total() { return this.cart.reduce((s, l) => s + l.product.price * l.qty, 0); },
        get selectedLine() {
            if (!this.selected) return null;
            return this.cart.find(l => l.product.id === this.selected.id) ?? null;
        },
        get totalQty() { return this.cart.reduce((s, l) => s + l.qty, 0); },
        get paidNum() { return parseInt(this.paid || '0', 10) || 0; },
        get change() { return this.paidNum - this.total; },
        formatRupiah(n) { return 'Rp ' + new Intl.NumberFormat('id-ID').format(n); },
        flash(msg, ok) {
            this.notif = msg; this.notifOk = ok;
            clearTimeout(this._notifT);
            this._notifT = setTimeout(() => { this.notif = ''; }, 2500);
        },
        onInput() {
            this.highlight = -1;
            clearTimeout(this._inputT);
            const q = this.query.trim();
            if (!q) return;
            const exact = this.products.find(p => (p.sku ?? '').toLowerCase() === q.toLowerCase());
            if (!exact) return;
            const isPrefixOfOther = this.products.some(p => p.id !== exact.id && (p.sku ?? '').toLowerCase().startsWith(q.toLowerCase()));
            const delay = isPrefixOfOther ? 350 : 60;
            this._inputT = setTimeout(() => {
                if (this.query.trim().toLowerCase() !== q.toLowerCase()) return;
                if (exact.stock <= 0) { this.flash('"' + exact.name + '" stok habis.', false); return; }
                this.addToCart(exact); this.query = ''; this.$refs.skuInput?.focus();
            }, delay);
        },
        moveHighlight(dir) {
            const len = this.suggestions.length;
            if (len === 0) return;
            let next = this.highlight + dir;
            if (next < 0) next = len - 1;
            if (next >= len) next = 0;
            this.highlight = next;
        },
        onEnter() {
            // Jika ada item yang sedang disorot, pilih item itu
            if (this.highlight >= 0 && this.suggestions[this.highlight]) {
                const p = this.suggestions[this.highlight];
                if (p.stock <= 0) { this.flash('"' + p.name + '" stok habis.', false); return; }
                this.addToCart(p); this.query = ''; this.highlight = -1; this.$refs.skuInput?.focus();
                return;
            }
            this.addBySku();
        },
        addBySku() {
            clearTimeout(this._inputT);
            const q = this.query.trim();
            if (!q) return;
            const product = this.products.find(p => (p.sku ?? '').toLowerCase() === q.toLowerCase());
            if (!product) {
                const sug = this.suggestions;
                if (sug.length === 1) { this.addToCart(sug[0]); this.query = ''; this.highlight = -1; return; }
                this.flash('SKU "' + q + '" tidak ditemukan.', false); return;
            }
            if (product.stock <= 0) { this.flash('"' + product.name + '" stok habis.', false); return; }
            this.addToCart(product); this.query = ''; this.highlight = -1; this.$refs.skuInput?.focus();
        },
        addToCart(p) {
            this.result = null;
            const found = this.cart.find(l => l.product.id === p.id);
            if (found) { if (found.qty < p.stock) found.qty++; }
            else { if (p.stock <= 0) return; this.cart.push({ product: p, qty: 1 }); }
            this.selected = p;
            this.flash('✓ "' + p.name + '" ditambahkan.', true);
        },
        changeQty(id, delta) {
            this.cart = this.cart.map(l => {
                if (l.product.id !== id) return l;
                const next = l.qty + delta;
                if (next > l.product.stock) return l;
                return { ...l, qty: next };
            }).filter(l => l.qty > 0);
        },
        setQty(id, val) {
            const line = this.cart.find(l => l.product.id === id);
            if (!line) return;
            let q = parseInt(val) || 1;
            q = Math.max(1, Math.min(q, line.product.stock));
            line.qty = q;
        },
        removeLine(id) { this.cart = this.cart.filter(l => l.product.id !== id); },
        resetCart() { this.cart = []; this.paid = ''; this.result = null; this.selected = null; this.$refs.skuInput?.focus(); },
        askCheckout() {
            if (this.cart.length === 0 || this.paidNum < this.total || this.pending) return;
            this.result = null; this.confirmOpen = true;
        },
        cancelCheckout() {
            if (!this.confirmOpen || this.pending) return;
            this.confirmOpen = false; this.$refs.skuInput?.focus();
        },
        confirmCheckout() {
            if (!this.confirmOpen || this.pending) return;
            this.checkout();
        },
        async checkout() {
            if (this.cart.length === 0 || this.paidNum < this.total) return;
            this.pending = true; this.result = null;
            const snapshot = {
                items: this.cart.map(l => ({ name: l.product.name, sku: l.product.sku, price: l.product.price, qty: l.qty, subtotal: l.product.price * l.qty })),
                total: this.total, paid: this.paidNum, change: this.change, qty: this.totalQty,
            };
            try {
                const items = this.cart.map(l => ({ id: l.product.id, qty: l.qty }));
                const res = await fetch(checkoutUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                    body: JSON.stringify({ items, paid: this.paidNum }),
                });
                const data = await res.json();
                this.result = data;
                if (data.ok) {
                    this.cart.forEach(l => { const prod = this.products.find(p => p.id === l.product.id); if (prod) prod.stock -= l.qty; });
                    this.confirmOpen = false; this.cart = []; this.paid = ''; this.selected = null;
                    this.printReceipt({ ...snapshot, invoice: data.invoice, change: data.change ?? snapshot.change });
                    this.$refs.skuInput?.focus();
                }
            } catch (e) {
                this.result = { ok: false, error: 'Terjadi kesalahan koneksi.' };
            } finally { this.pending = false; }
        },
        printReceipt(sale) {
            const fmt = (n) => 'Rp ' + new Intl.NumberFormat('id-ID').format(n);
            const esc = (s) => String(s ?? '').replace(/[&<>]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c]));
            const now = new Date();
            const tanggal = now.toLocaleString('id-ID', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });
            const rows = sale.items.map(it => '<tr><td colspan="3" class="name">' + esc(it.name) + '</td></tr><tr><td class="qty">' + it.qty + ' x ' + fmt(it.price) + '</td><td></td><td class="amt">' + fmt(it.subtotal) + '</td></tr>').join('');
            const addressRow = this.storeInfo.address ? '<div class="muted">' + esc(this.storeInfo.address) + '</div>' : '';
            const css = '*{margin:0;padding:0;box-sizing:border-box}body{font-family:"Courier New",monospace;font-size:12px;color:#000;width:72mm;padding:4mm}.center{text-align:center}.store{font-size:14px;font-weight:bold}.muted{font-size:11px}.divider{border-top:1px dashed #000;margin:6px 0}table{width:100%;border-collapse:collapse}td{font-size:12px;vertical-align:top}td.name{font-weight:bold;padding-top:3px}td.qty{padding-left:4px}td.amt{text-align:right;white-space:nowrap}.row{display:flex;justify-content:space-between}.row.total{font-weight:bold;font-size:13px}.footer{margin-top:8px;text-align:center;font-size:11px}@media print{@page{margin:0}}';
            const closeScript = '<' + '/script>';
            const html = '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Struk ' + esc(sale.invoice) + '</title><style>' + css + '</style></head><body>'
                + '<div class="center"><div class="store">' + esc(this.storeInfo.store) + '</div>' + addressRow + '<div class="muted">Cabang: ' + esc(this.storeInfo.branch) + '</div></div>'
                + '<div class="divider"></div>'
                + '<div class="muted"><div class="row"><span>No</span><span>' + esc(sale.invoice) + '</span></div><div class="row"><span>Tanggal</span><span>' + esc(tanggal) + '</span></div><div class="row"><span>Kasir</span><span>' + esc(this.storeInfo.cashier) + '</span></div></div>'
                + '<div class="divider"></div><table>' + rows + '</table><div class="divider"></div>'
                + '<div class="row total"><span>TOTAL</span><span>' + fmt(sale.total) + '</span></div>'
                + '<div class="row"><span>Bayar</span><span>' + fmt(sale.paid) + '</span></div>'
                + '<div class="row"><span>Kembali</span><span>' + fmt(sale.change) + '</span></div>'
                + '<div class="divider"></div><div class="footer">Terima kasih atas kunjungan Anda<br>Barang yang sudah dibeli tidak dapat dikembalikan</div>'
                + '<script>window.onload=function(){window.focus();window.print();setTimeout(function(){window.close();},300)};' + closeScript + '</body></html>';
            const w = window.open('', '_blank', 'width=380,height=600');
            if (!w) { this.flash('Pop-up cetak diblokir browser.', false); return; }
            w.document.open(); w.document.write(html); w.document.close();
        }
    }));
});
