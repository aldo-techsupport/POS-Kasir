document.addEventListener('alpine:init', () => {
    Alpine.data('priceCheck', (allProducts) => ({
        products: allProducts,
        query: '',
        selected: null,
        highlight: -1,
        notif: '',
        _autoFocusHandler: null,

        init() {
            // Ketik di mana saja → fokus ke input pencarian
            this._autoFocusHandler = (e) => {
                const tag = document.activeElement?.tagName;
                if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;
                if (e.ctrlKey || e.metaKey || e.altKey) return;
                if (e.key && e.key.length === 1) {
                    this.$refs.skuInput?.focus();
                }
            };
            document.addEventListener('keydown', this._autoFocusHandler);
            this.$nextTick(() => this.$refs.skuInput?.focus());
        },
        destroy() {
            if (this._autoFocusHandler) document.removeEventListener('keydown', this._autoFocusHandler);
        },

        get suggestions() {
            const q = this.query.trim().toLowerCase();
            if (!q) return [];
            const exact = this.products.find(p => (p.sku ?? '').toLowerCase() === q);
            if (exact) return [exact];
            return this.products.filter(p =>
                p.name.toLowerCase().includes(q) ||
                (p.sku ?? '').toLowerCase().includes(q)
            ).slice(0, 8);
        },
        formatRupiah(n) { return 'Rp ' + new Intl.NumberFormat('id-ID').format(n); },
        flash(msg) {
            this.notif = msg;
            clearTimeout(this._notifT);
            this._notifT = setTimeout(() => { this.notif = ''; }, 2500);
        },
        onInput() {
            this.highlight = -1;
            const q = this.query.trim();
            if (!q) return;
            // Auto-pilih bila SKU cocok persis (untuk scanner)
            const exact = this.products.find(p => (p.sku ?? '').toLowerCase() === q.toLowerCase());
            if (exact) {
                clearTimeout(this._inputT);
                this._inputT = setTimeout(() => {
                    if (this.query.trim().toLowerCase() === q.toLowerCase()) this.pick(exact);
                }, 80);
            }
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
            if (this.highlight >= 0 && this.suggestions[this.highlight]) {
                this.pick(this.suggestions[this.highlight]);
                return;
            }
            const q = this.query.trim();
            if (!q) return;
            const product = this.products.find(p => (p.sku ?? '').toLowerCase() === q.toLowerCase());
            if (product) { this.pick(product); return; }
            const sug = this.suggestions;
            if (sug.length >= 1) { this.pick(sug[0]); return; }
            this.flash('Barang "' + q + '" tidak ditemukan.');
        },
        pick(p) {
            this.selected = p;
            this.query = '';
            this.highlight = -1;
            this.$refs.skuInput?.focus();
        },
        reset() {
            this.selected = null;
            this.query = '';
            this.highlight = -1;
            this.$refs.skuInput?.focus();
        },
    }));
});
