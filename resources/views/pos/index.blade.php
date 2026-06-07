<x-layouts.app title="Kasir">
    @php $user = auth()->user(); @endphp

    {{-- html5-qrcode CDN --}}
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>

    @if(isset($noBranch) && $noBranch)
        <div class="card p-6 text-sm text-amber-700 bg-amber-50 border-amber-200">
            Anda belum ditugaskan ke cabang manapun. Hubungi admin toko.
        </div>
    @else
        <div
            x-data="posApp(
                {{ json_encode($products) }},
                '{{ route('pos.checkout') }}',
                '{{ csrf_token() }}',
                {{ json_encode([
                    'store'   => $user->store?->name ?? config('app.name'),
                    'address' => $user->branch?->address ?? $user->store?->address ?? '',
                    'branch'  => $user->branch?->name ?? '—',
                    'cashier' => $user->name,
                ]) }}
            )"
            x-init="$nextTick(() => $refs.skuInput?.focus())"
            @keydown.window.f10.prevent="askCheckout()"
        >
            {{-- ═══ Header: Total + Jumlah + Cabang ═══ --}}
            <div class="mb-4 grid gap-4 lg:grid-cols-4">
                <div class="card lg:col-span-2 flex flex-col justify-center px-6 py-4">
                    <span class="text-xs font-medium uppercase tracking-wide text-slate-400">Total</span>
                    <span class="text-4xl font-bold text-red-600 leading-tight" x-text="formatRupiah(total)"></span>
                </div>
                <div class="card flex flex-col items-center justify-center px-6 py-4">
                    <span class="text-xs font-medium uppercase tracking-wide text-slate-400">Banyak Item</span>
                    <span class="text-3xl font-bold text-slate-900" x-text="totalQty"></span>
                </div>
                <div class="card flex flex-col justify-center px-6 py-4">
                    <span class="text-xs font-medium uppercase tracking-wide text-slate-400">Kasir / Cabang</span>
                    <span class="text-sm font-semibold text-slate-900 truncate">{{ $user->name }}</span>
                    <span class="text-xs text-slate-500 truncate">{{ $user->branch?->name ?? '—' }}</span>
                </div>
            </div>

            {{-- ═══ Deskripsi barang terpilih (dipindah ke atas) ═══ --}}
            <div class="mb-3 card flex items-center gap-4 p-3">
                <div class="h-20 w-20 shrink-0 rounded-lg overflow-hidden bg-slate-100">
                    <template x-if="selected && selected.image">
                        <img :src="selected.image" :alt="selected.name" class="h-full w-full object-cover">
                    </template>
                    <template x-if="!selected || !selected.image">
                        <div class="flex h-full w-full items-center justify-center">
                            <svg class="h-8 w-8 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                            </svg>
                        </div>
                    </template>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-base font-semibold text-slate-900 truncate" x-text="selected ? selected.name : 'Belum ada item dipilih'"></p>
                    <p class="text-xs text-slate-400" x-text="selected ? ('SKU: ' + (selected.sku || '—') + ' · Stok: ' + selected.stock) : 'Scan SKU atau klik baris di tabel untuk lihat detail'"></p>
                    <p x-show="selected" class="mt-0.5 text-sm font-semibold text-brand-600" x-text="selected ? formatRupiah(selected.price) + ' / unit' : ''"></p>
                </div>
                {{-- Total harga barang ini di keranjang --}}
                <div x-show="selected && selectedLine" class="text-right shrink-0 border-l border-slate-100 pl-4">
                    <span class="block text-xs uppercase tracking-wide text-slate-400">Total Barang Ini</span>
                    <span class="text-xl font-bold text-slate-900" x-text="selectedLine ? formatRupiah(selectedLine.product.price * selectedLine.qty) : ''"></span>
                    <span class="block text-xs text-slate-400" x-text="selectedLine ? (selectedLine.qty + ' × ' + formatRupiah(selectedLine.product.price)) : ''"></span>
                </div>
            </div>

            {{-- ═══ Input SKU + Scan (setengah lebar) ═══ --}}
            <div class="mb-3 flex gap-2 lg:w-1/2">
                <div class="relative flex-1">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 h-[18px] w-[18px] text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <input
                        x-ref="skuInput"
                        x-model="query"
                        @input="onInput()"
                        @keydown.enter.prevent="addBySku()"
                        @keydown.escape="query = ''"
                        type="text"
                        placeholder="Scan / ketik kode SKU — otomatis masuk saat cocok..."
                        class="input pl-10"
                        autocomplete="off"
                    >
                    {{-- Dropdown saran ketika ketik nama --}}
                    <div
                        x-show="suggestions.length > 0 && query.trim() !== ''"
                        @click.outside="query = ''"
                        class="absolute z-20 mt-1 w-full max-h-64 overflow-y-auto rounded-lg border border-slate-200 bg-white shadow-lg"
                        style="display:none"
                    >
                        <template x-for="p in suggestions" :key="p.id">
                            <button
                                type="button"
                                @click="addToCart(p); query = ''; $refs.skuInput.focus()"
                                :disabled="p.stock <= 0"
                                class="flex w-full items-center gap-3 px-3 py-2 text-left hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed"
                            >
                                <div class="h-8 w-8 shrink-0 rounded overflow-hidden bg-slate-100">
                                    <template x-if="p.image"><img :src="p.image" class="h-full w-full object-cover"></template>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-slate-900 truncate" x-text="p.name"></p>
                                    <p class="text-xs text-slate-400" x-text="(p.sku || '—') + ' · Stok: ' + p.stock"></p>
                                </div>
                                <span class="text-sm font-semibold text-brand-600" x-text="formatRupiah(p.price)"></span>
                            </button>
                        </template>
                    </div>
                </div>
                <button
                    @click="toggleScanner()"
                    :class="scannerOpen ? 'bg-amber-500 hover:bg-amber-600 text-white' : 'bg-slate-700 hover:bg-slate-800 text-white'"
                    class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium transition"
                    title="Scan Barcode / QR"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 6.75h.75v.75h-.75v-.75zM6.75 16.5h.75v.75h-.75v-.75zM16.5 6.75h.75v.75h-.75v-.75zM13.5 13.5h.75v.75h-.75v-.75zM13.5 19.5h.75v.75h-.75v-.75zM19.5 13.5h.75v.75h-.75v-.75zM19.5 19.5h.75v.75h-.75v-.75zM16.5 16.5h.75v.75h-.75v-.75z" />
                    </svg>
                    <span x-text="scannerOpen ? 'Tutup' : 'Scan'"></span>
                </button>
            </div>

            {{-- Notif SKU --}}
            <div x-show="notif" x-transition
                 class="mb-3 rounded-lg px-4 py-2 text-sm"
                 :class="notifOk ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-red-50 text-red-600 border border-red-200'"
                 x-text="notif" style="display:none"></div>

            {{-- Area Scanner --}}
            <div x-show="scannerOpen" x-transition class="mb-3 card overflow-hidden">
                <div class="flex items-center justify-between px-4 py-3 bg-slate-800">
                    <span class="text-sm font-medium text-white flex items-center gap-2">
                        <span class="relative flex h-2.5 w-2.5">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
                        </span>
                        Kamera aktif — arahkan ke barcode / QR produk
                    </span>
                    <button @click="toggleScanner()" class="text-slate-400 hover:text-white transition">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <div id="qr-reader" class="w-full" style="min-height: 250px;"></div>
            </div>

            {{-- ═══ Main: Tabel Keranjang (kiri) + Foto & Aksi (kanan) ═══ --}}
            <div class="grid gap-4 lg:grid-cols-4">
                {{-- Tabel Keranjang --}}
                <div class="lg:col-span-3">
                    <div class="card overflow-hidden">
                        <table class="w-full text-sm">
                            <thead class="bg-slate-100 text-left text-slate-600">
                                <tr>
                                    <th class="px-3 py-2.5 font-medium">Kode</th>
                                    <th class="px-3 py-2.5 font-medium">Item</th>
                                    <th class="px-3 py-2.5 font-medium text-right">Harga</th>
                                    <th class="px-3 py-2.5 font-medium text-center w-32">Banyak</th>
                                    <th class="px-3 py-2.5 font-medium text-right">Total</th>
                                    <th class="px-3 py-2.5 w-10"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="(line, idx) in cart" :key="line.product.id">
                                    <tr
                                        @click="selected = line.product"
                                        :class="selected && selected.id === line.product.id ? 'bg-brand-50' : 'hover:bg-slate-50'"
                                        class="cursor-pointer transition"
                                    >
                                        <td class="px-3 py-2.5 font-mono text-xs text-slate-500" x-text="line.product.sku || '—'"></td>
                                        <td class="px-3 py-2.5 font-medium text-slate-900" x-text="line.product.name"></td>
                                        <td class="px-3 py-2.5 text-right text-slate-700" x-text="formatRupiah(line.product.price)"></td>
                                        <td class="px-3 py-2.5">
                                            <div class="flex items-center justify-center gap-1" @click.stop>
                                                <button @click="changeQty(line.product.id, -1)"
                                                        class="rounded border border-slate-200 p-1 hover:bg-slate-100">
                                                    <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4" />
                                                    </svg>
                                                </button>
                                                <input
                                                    type="number"
                                                    min="1"
                                                    :max="line.product.stock"
                                                    :value="line.qty"
                                                    @change="setQty(line.product.id, $event.target.value)"
                                                    @click.stop
                                                    class="w-12 rounded border border-slate-200 py-1 text-center text-sm focus:border-brand-500 focus:outline-none"
                                                >
                                                <button @click="changeQty(line.product.id, 1)"
                                                        class="rounded border border-slate-200 p-1 hover:bg-slate-100">
                                                    <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                                                    </svg>
                                                </button>
                                            </div>
                                        </td>
                                        <td class="px-3 py-2.5 text-right font-semibold text-slate-900" x-text="formatRupiah(line.product.price * line.qty)"></td>
                                        <td class="px-3 py-2.5 text-center">
                                            <button @click.stop="removeLine(line.product.id)" class="text-slate-300 hover:text-red-600">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="cart.length === 0">
                                    <td colspan="6" class="px-3 py-16 text-center text-sm text-slate-400">
                                        Keranjang kosong. Scan atau ketik kode SKU untuk menambah item.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Panel Kanan: Pembayaran --}}
                <div class="lg:col-span-1 space-y-4">
                    {{-- Pembayaran --}}
                    <div class="card p-4 space-y-3">
                        <div>
                            <label class="label">Bayar</label>
                            <input type="number" min="0" x-model="paid" class="input text-right text-lg font-semibold" placeholder="0">
                        </div>
                        <div x-show="paidNum > 0" class="flex justify-between text-sm">
                            <span class="text-slate-500">Kembalian</span>
                            <span :class="change < 0 ? 'text-red-600 font-bold' : 'text-emerald-600 font-bold'"
                                  x-text="formatRupiah(change)"></span>
                        </div>

                        <div x-show="result && !result.ok" class="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700" x-text="result?.error"></div>
                        <div x-show="result && result.ok" class="rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-700"
                             x-text="result ? 'Berhasil! Invoice ' + result.invoice + '. Kembali ' + formatRupiah(result.change) : ''"></div>

                        <button
                            @click="askCheckout()"
                            :disabled="cart.length === 0 || paidNum < total || pending"
                            class="btn-primary w-full py-3 text-base"
                        >
                            <span x-text="pending ? 'Memproses...' : 'Bayar (F10)'"></span>
                        </button>
                        <button
                            @click="resetCart"
                            :disabled="cart.length === 0"
                            class="btn-ghost w-full"
                        >
                            Faktur Baru
                        </button>
                    </div>
                </div>
            </div>

            {{-- ═══ Modal Konfirmasi Pembayaran ═══ --}}
            <div
                x-show="confirmOpen"
                x-transition.opacity
                @keydown.window.enter.prevent="confirmCheckout()"
                @keydown.window.escape.prevent="cancelCheckout()"
                class="fixed inset-0 z-50 flex items-center justify-center p-4"
                style="display:none;background:rgba(15,23,42,.5)"
            >
                <div class="card p-6" style="width:100%;max-width:340px" @click.outside="cancelCheckout()">
                    <div class="mb-4 flex items-center gap-3">
                        <div class="flex h-11 w-11 items-center justify-center rounded-full bg-brand-50">
                            <svg class="h-6 w-6 text-brand-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-slate-900">Konfirmasi Pembayaran</h3>
                            <p class="text-xs text-slate-400">Periksa kembali sebelum mencetak struk</p>
                        </div>
                    </div>

                    <div class="space-y-2 rounded-lg bg-slate-50 p-4 text-sm">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Banyak Item</span>
                            <span class="font-semibold text-slate-900" x-text="totalQty"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Total</span>
                            <span class="font-bold text-red-600" x-text="formatRupiah(total)"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Bayar</span>
                            <span class="font-semibold text-slate-900" x-text="formatRupiah(paidNum)"></span>
                        </div>
                        <div class="flex justify-between border-t border-slate-200 pt-2">
                            <span class="text-slate-500">Kembalian</span>
                            <span class="font-bold text-emerald-600" x-text="formatRupiah(change)"></span>
                        </div>
                    </div>

                    <div class="mt-5 flex justify-center gap-3">
                        <button
                            @click="cancelCheckout()"
                            class="btn-ghost px-5 py-2 text-sm"
                        >
                            Batal <span class="text-xs text-slate-400">(Esc)</span>
                        </button>
                        <button
                            @click="confirmCheckout()"
                            :disabled="pending"
                            class="btn-primary px-5 py-2 text-sm"
                        >
                            <span x-text="pending ? 'Memproses...' : 'Ya, Bayar'"></span>
                            <span class="text-xs text-white/70" x-show="!pending">(Enter)</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <script>
        function posApp(allProducts, checkoutUrl, csrfToken, storeInfo) {
            return {
                products: allProducts,
                storeInfo: storeInfo,
                query: '',
                cart: [],
                selected: null,   // produk yang fotonya ditampilkan di kanan
                paid: '',
                pending: false,
                confirmOpen: false,
                result: null,
                notif: '',
                notifOk: false,
                scannerOpen: false,
                _scanner: null,
                _scanCooldown: false,
                _inputT: null,

                get suggestions() {
                    const q = this.query.trim().toLowerCase();
                    if (!q) return [];
                    // Jangan tampilkan dropdown kalau persis match SKU (langsung enter saja)
                    const exact = this.products.find(p => (p.sku ?? '').toLowerCase() === q);
                    if (exact) return [];
                    return this.products.filter(p =>
                        p.name.toLowerCase().includes(q) ||
                        (p.sku ?? '').toLowerCase().includes(q)
                    ).slice(0, 8);
                },

                get total() {
                    return this.cart.reduce((s, l) => s + l.product.price * l.qty, 0);
                },

                get selectedLine() {
                    if (!this.selected) return null;
                    return this.cart.find(l => l.product.id === this.selected.id) ?? null;
                },

                get totalQty() {
                    return this.cart.reduce((s, l) => s + l.qty, 0);
                },

                get paidNum() {
                    return parseInt(this.paid || '0', 10) || 0;
                },

                get change() {
                    return this.paidNum - this.total;
                },

                formatRupiah(n) {
                    return 'Rp ' + new Intl.NumberFormat('id-ID').format(n);
                },

                flash(msg, ok) {
                    this.notif = msg;
                    this.notifOk = ok;
                    clearTimeout(this._notifT);
                    this._notifT = setTimeout(() => { this.notif = ''; }, 2500);
                },

                // ── Auto-add saat SKU cocok (tanpa perlu Enter) ─────────────
                onInput() {
                    clearTimeout(this._inputT);
                    const q = this.query.trim();
                    if (!q) return;

                    // Cek apakah sudah persis cocok dengan sebuah SKU
                    const exact = this.products.find(p =>
                        (p.sku ?? '').toLowerCase() === q.toLowerCase()
                    );
                    if (!exact) return;

                    // Debounce kecil: kalau SKU ini prefix dari SKU lain,
                    // beri jeda agar user/scanner sempat melengkapi kode dulu.
                    const isPrefixOfOther = this.products.some(p =>
                        p.id !== exact.id &&
                        (p.sku ?? '').toLowerCase().startsWith(q.toLowerCase())
                    );
                    const delay = isPrefixOfOther ? 350 : 60;

                    this._inputT = setTimeout(() => {
                        // Pastikan query belum berubah (masih cocok) saat timer jalan
                        if (this.query.trim().toLowerCase() !== q.toLowerCase()) return;
                        if (exact.stock <= 0) {
                            this.flash(`"${exact.name}" stok habis.`, false);
                            return;
                        }
                        this.addToCart(exact);
                        this.query = '';
                        this.$refs.skuInput?.focus();
                    }, delay);
                },

                // ── Tambah via SKU (Enter) ──────────────────────────────────
                addBySku() {
                    clearTimeout(this._inputT);
                    const q = this.query.trim();
                    if (!q) return;

                    const product = this.products.find(p =>
                        (p.sku ?? '').toLowerCase() === q.toLowerCase()
                    );

                    if (!product) {
                        // Kalau cuma satu hasil pencarian nama, tambahkan itu
                        const sug = this.suggestions;
                        if (sug.length === 1) {
                            this.addToCart(sug[0]);
                            this.query = '';
                            return;
                        }
                        this.flash(`SKU "${q}" tidak ditemukan.`, false);
                        return;
                    }

                    if (product.stock <= 0) {
                        this.flash(`"${product.name}" stok habis.`, false);
                        return;
                    }

                    this.addToCart(product);
                    this.query = '';
                    this.$refs.skuInput?.focus();
                },

                addToCart(p) {
                    this.result = null;
                    const found = this.cart.find(l => l.product.id === p.id);
                    if (found) {
                        if (found.qty < p.stock) found.qty++;
                    } else {
                        if (p.stock <= 0) return;
                        this.cart.push({ product: p, qty: 1 });
                    }
                    this.selected = p; // tampilkan fotonya di kanan
                    this.flash(`✓ "${p.name}" ditambahkan.`, true);
                },

                changeQty(id, delta) {
                    this.cart = this.cart
                        .map(l => {
                            if (l.product.id !== id) return l;
                            const next = l.qty + delta;
                            if (next > l.product.stock) return l;
                            return { ...l, qty: next };
                        })
                        .filter(l => l.qty > 0);
                },

                setQty(id, val) {
                    const line = this.cart.find(l => l.product.id === id);
                    if (!line) return;
                    let q = parseInt(val) || 1;
                    q = Math.max(1, Math.min(q, line.product.stock));
                    line.qty = q;
                },

                removeLine(id) {
                    this.cart = this.cart.filter(l => l.product.id !== id);
                },

                resetCart() {
                    this.cart = [];
                    this.paid = '';
                    this.result = null;
                    this.selected = null;
                    this.$refs.skuInput?.focus();
                },

                // ── QR / Barcode Scanner ────────────────────────────────────
                toggleScanner() {
                    if (this.scannerOpen) {
                        this.stopScanner();
                        this.scannerOpen = false;
                    } else {
                        this.scannerOpen = true;
                        this.$nextTick(() => this.startScanner());
                    }
                },

                startScanner() {
                    if (typeof Html5Qrcode === 'undefined') {
                        this.flash('Library scanner tidak tersedia.', false);
                        return;
                    }
                    this._scanner = new Html5Qrcode('qr-reader');
                    const config = {
                        fps: 10,
                        qrbox: { width: 250, height: 150 },
                        aspectRatio: 1.5,
                        formatsToSupport: [
                            Html5QrcodeSupportedFormats.QR_CODE,
                            Html5QrcodeSupportedFormats.CODE_128,
                            Html5QrcodeSupportedFormats.CODE_39,
                            Html5QrcodeSupportedFormats.EAN_13,
                            Html5QrcodeSupportedFormats.EAN_8,
                            Html5QrcodeSupportedFormats.UPC_A,
                        ],
                    };
                    this._scanner.start(
                        { facingMode: 'environment' },
                        config,
                        (decodedText) => this.onScanSuccess(decodedText),
                        () => {}
                    ).catch(err => this.flash('Tidak bisa akses kamera: ' + err, false));
                },

                stopScanner() {
                    if (this._scanner) {
                        this._scanner.stop().catch(() => {});
                        this._scanner = null;
                    }
                },

                onScanSuccess(decodedText) {
                    if (this._scanCooldown) return;
                    this._scanCooldown = true;
                    setTimeout(() => { this._scanCooldown = false; }, 1200);

                    const sku = decodedText.trim();
                    const product = this.products.find(p =>
                        (p.sku ?? '').toLowerCase() === sku.toLowerCase()
                    );

                    if (!product) { this.flash(`SKU "${sku}" tidak ditemukan.`, false); return; }
                    if (product.stock <= 0) { this.flash(`"${product.name}" stok habis.`, false); return; }

                    this.addToCart(product);
                },

                // ── Checkout: buka konfirmasi ───────────────────────────────
                askCheckout() {
                    if (this.cart.length === 0 || this.paidNum < this.total || this.pending) return;
                    this.result = null;
                    this.confirmOpen = true;
                },

                cancelCheckout() {
                    if (!this.confirmOpen || this.pending) return;
                    this.confirmOpen = false;
                    this.$refs.skuInput?.focus();
                },

                // Dipanggil saat tekan Enter / klik "Ya, Bayar"
                confirmCheckout() {
                    if (!this.confirmOpen || this.pending) return;
                    this.checkout();
                },

                // ── Checkout: proses ke server ──────────────────────────────
                async checkout() {
                    if (this.cart.length === 0 || this.paidNum < this.total) return;
                    this.pending = true;
                    this.result = null;

                    // Simpan data untuk struk sebelum keranjang dikosongkan
                    const snapshot = {
                        items: this.cart.map(l => ({
                            name: l.product.name,
                            sku: l.product.sku,
                            price: l.product.price,
                            qty: l.qty,
                            subtotal: l.product.price * l.qty,
                        })),
                        total: this.total,
                        paid: this.paidNum,
                        change: this.change,
                        qty: this.totalQty,
                    };

                    try {
                        const items = this.cart.map(l => ({ id: l.product.id, qty: l.qty }));
                        const res = await fetch(checkoutUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({ items, paid: this.paidNum }),
                        });
                        const data = await res.json();
                        this.result = data;
                        if (data.ok) {
                            // Kurangi stok lokal supaya akurat untuk transaksi berikutnya
                            this.cart.forEach(l => {
                                const prod = this.products.find(p => p.id === l.product.id);
                                if (prod) prod.stock -= l.qty;
                            });
                            this.confirmOpen = false;
                            this.cart = [];
                            this.paid = '';
                            this.selected = null;

                            // Langsung trigger cetak struk
                            this.printReceipt({
                                ...snapshot,
                                invoice: data.invoice,
                                change: data.change ?? snapshot.change,
                            });

                            this.$refs.skuInput?.focus();
                        }
                    } catch (e) {
                        this.result = { ok: false, error: 'Terjadi kesalahan koneksi.' };
                    } finally {
                        this.pending = false;
                    }
                },

                // ── Cetak Struk ─────────────────────────────────────────────
                printReceipt(sale) {
                    const fmt = (n) => 'Rp ' + new Intl.NumberFormat('id-ID').format(n);
                    const esc = (s) => String(s ?? '').replace(/[&<>]/g, c => (
                        { '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c]
                    ));
                    const now = new Date();
                    const tanggal = now.toLocaleString('id-ID', {
                        day: '2-digit', month: '2-digit', year: 'numeric',
                        hour: '2-digit', minute: '2-digit',
                    });

                    const rows = sale.items.map(it => `
                        <tr>
                            <td colspan="3" class="name">${esc(it.name)}</td>
                        </tr>
                        <tr>
                            <td class="qty">${it.qty} x ${fmt(it.price)}</td>
                            <td></td>
                            <td class="amt">${fmt(it.subtotal)}</td>
                        </tr>
                    `).join('');

                    const html = `
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Struk ${esc(sale.invoice)}</title>
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'Courier New', monospace; font-size: 12px; color: #000; width: 72mm; padding: 4mm; }
    .center { text-align: center; }
    .store { font-size: 14px; font-weight: bold; }
    .muted { font-size: 11px; }
    .divider { border-top: 1px dashed #000; margin: 6px 0; }
    table { width: 100%; border-collapse: collapse; }
    td { font-size: 12px; vertical-align: top; }
    td.name { font-weight: bold; padding-top: 3px; }
    td.qty { padding-left: 4px; }
    td.amt { text-align: right; white-space: nowrap; }
    .row { display: flex; justify-content: space-between; }
    .row.total { font-weight: bold; font-size: 13px; }
    .footer { margin-top: 8px; text-align: center; font-size: 11px; }
    @media print { @page { margin: 0; } }
</style>
</head>
<body>
    <div class="center">
        <div class="store">${esc(sale.store || this.storeInfo.store)}</div>
        ${this.storeInfo.address ? `<div class="muted">${esc(this.storeInfo.address)}</div>` : ''}
        <div class="muted">Cabang: ${esc(this.storeInfo.branch)}</div>
    </div>
    <div class="divider"></div>
    <div class="muted">
        <div class="row"><span>No</span><span>${esc(sale.invoice)}</span></div>
        <div class="row"><span>Tanggal</span><span>${esc(tanggal)}</span></div>
        <div class="row"><span>Kasir</span><span>${esc(this.storeInfo.cashier)}</span></div>
    </div>
    <div class="divider"></div>
    <table>${rows}</table>
    <div class="divider"></div>
    <div class="row total"><span>TOTAL</span><span>${fmt(sale.total)}</span></div>
    <div class="row"><span>Bayar</span><span>${fmt(sale.paid)}</span></div>
    <div class="row"><span>Kembali</span><span>${fmt(sale.change)}</span></div>
    <div class="divider"></div>
    <div class="footer">
        Terima kasih atas kunjungan Anda<br>
        Barang yang sudah dibeli tidak dapat dikembalikan
    </div>
    <script>
        window.onload = function () {
            window.focus();
            window.print();
            setTimeout(function () { window.close(); }, 300);
        };
    <\/script>
</body>
</html>`;

                    const w = window.open('', '_blank', 'width=380,height=600');
                    if (!w) {
                        this.flash('Pop-up cetak diblokir browser. Izinkan pop-up untuk cetak struk.', false);
                        return;
                    }
                    w.document.open();
                    w.document.write(html);
                    w.document.close();
                }
            };
        }
        </script>
    @endif
</x-layouts.app>
