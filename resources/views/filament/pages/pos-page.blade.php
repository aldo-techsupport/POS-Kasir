<x-filament-panels::page>
    @php
        $data = $this->getViewData();
        $user = $data['user'];
        $noBranch = $data['noBranch'] ?? false;
        $products = $data['products'] ?? collect();
    @endphp

    {{-- Aktifkan mode clean (sembunyikan sidebar/topbar) hanya di halaman ini --}}
    <div
        x-data
        x-init="document.body.classList.add('pos-clean')"
        x-on:livewire:navigating.window="document.body.classList.remove('pos-clean')"
        wire:ignore
    ></div>

    {{-- Tombol kembali ke dashboard --}}
    <a href="{{ url('/') }}" class="pos-back-btn" wire:navigate aria-label="Kembali ke Dashboard">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
        </svg>
    </a>

    @if($noBranch)
        <div class="pos-warn">
            Anda belum ditugaskan ke cabang manapun. Hubungi admin toko.
        </div>
    @else
        <div
            class="pos-wrap"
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
            {{-- Header: Nama Cabang + Alamat (tengah) --}}
            <div class="pos-head">
                <h1 class="pos-head-branch">{{ $user->branch?->name ?? $user->store?->name ?? config('app.name') }}</h1>
                <p class="pos-head-addr">{{ $user->branch?->address ?? $user->store?->address ?? '' }}</p>
            </div>

            {{-- Header stats --}}
            <div class="pos-stats">
                <div class="pos-card pos-stat">
                    <span class="pos-stat-label">Kasir</span>
                    <span class="pos-stat-name">{{ $user->name }}</span>
                </div>
                <div class="pos-card pos-stat pos-stat--center">
                    <span class="pos-stat-label">Banyak Item</span>
                    <span class="pos-stat-big" x-text="totalQty"></span>
                </div>
                <div class="pos-card pos-stat pos-stat--wide">
                    <span class="pos-stat-label">Total</span>
                    <span class="pos-stat-total" x-text="formatRupiah(total)"></span>
                </div>
            </div>

            {{-- Selected item detail --}}
            <div class="pos-card pos-selected">
                <div class="pos-thumb">
                    <template x-if="selected && selected.image">
                        <img :src="selected.image" :alt="selected.name">
                    </template>
                    <template x-if="!selected || !selected.image">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25z" />
                        </svg>
                    </template>
                </div>
                <div class="pos-selected-info">
                    <p class="pos-selected-name" x-text="selected ? selected.name : 'Belum ada item dipilih'"></p>
                    <p class="pos-selected-meta" x-text="selected ? ('SKU: ' + (selected.sku || '—') + ' · Stok: ' + selected.stock) : 'Scan SKU atau klik baris di tabel untuk lihat detail'"></p>
                    <p class="pos-selected-price" x-show="selected" x-text="selected ? formatRupiah(selected.price) + ' / unit' : ''"></p>
                </div>
                <div class="pos-selected-total" x-show="selected && selectedLine">
                    <span class="pos-stat-label">Total Barang Ini</span>
                    <span class="pos-selected-linetotal" x-text="selectedLine ? formatRupiah(selectedLine.product.price * selectedLine.qty) : ''"></span>
                    <span class="pos-selected-linecalc" x-text="selectedLine ? (selectedLine.qty + ' × ' + formatRupiah(selectedLine.product.price)) : ''"></span>
                </div>
            </div>

            {{-- SKU input + pencarian --}}
            <div class="pos-search">
                <div class="pos-search-field">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <input
                        x-ref="skuInput"
                        x-model="query"
                        @input="onInput()"
                        @keydown.enter.prevent="onEnter()"
                        @keydown.arrow-down.prevent="moveHighlight(1)"
                        @keydown.arrow-up.prevent="moveHighlight(-1)"
                        @keydown.escape="query = ''; highlight = -1"
                        type="text"
                        placeholder="Ketik nama / kode SKU..."
                        autocomplete="off"
                    >
                    <div class="pos-suggest" x-show="suggestions.length > 0 && query.trim() !== ''" @click.outside="query = ''; highlight = -1" style="display:none">
                        <template x-for="(p, i) in suggestions" :key="p.id">
                            <button type="button"
                                @click="addToCart(p); query = ''; highlight = -1; $refs.skuInput.focus()"
                                @mouseenter="highlight = i"
                                :class="highlight === i ? 'is-active' : ''"
                                :disabled="p.stock <= 0">
                                <div class="pos-suggest-info">
                                    <p x-text="p.name"></p>
                                    <span x-text="(p.sku || '—') + ' · Stok: ' + p.stock"></span>
                                </div>
                                <span class="pos-suggest-price" x-text="formatRupiah(p.price)"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Notif --}}
            <div class="pos-notif" :class="notifOk ? 'is-ok' : 'is-err'" x-show="notif" x-transition x-text="notif" style="display:none"></div>

            {{-- Cart + payment --}}
            <div class="pos-main">
                <div class="pos-card pos-table-wrap">
                    <table class="pos-table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Item</th>
                                <th class="ta-r">Harga</th>
                                <th class="ta-c">Banyak</th>
                                <th class="ta-r">Total</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(line, idx) in cart" :key="line.product.id">
                                <tr @click="selected = line.product" :class="selected && selected.id === line.product.id ? 'is-sel' : ''">
                                    <td class="pos-mono" x-text="line.product.sku || '—'"></td>
                                    <td class="pos-bold" x-text="line.product.name"></td>
                                    <td class="ta-r" x-text="formatRupiah(line.product.price)"></td>
                                    <td>
                                        <div class="pos-qty" @click.stop>
                                            <button @click="changeQty(line.product.id, -1)">−</button>
                                            <input type="number" min="1" :max="line.product.stock" :value="line.qty" @change="setQty(line.product.id, $event.target.value)" @click.stop>
                                            <button @click="changeQty(line.product.id, 1)">+</button>
                                        </div>
                                    </td>
                                    <td class="ta-r pos-bold" x-text="formatRupiah(line.product.price * line.qty)"></td>
                                    <td class="ta-c">
                                        <button class="pos-del" @click.stop="removeLine(line.product.id)">🗑</button>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="cart.length === 0">
                                <td colspan="6" class="pos-empty">Keranjang kosong. Scan atau ketik kode SKU untuk menambah item.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="pos-pay">
                    <div class="pos-card pos-pay-box">
                        <label class="pos-label">Bayar</label>
                        <input type="number" min="0" x-model="paid" class="pos-pay-input" placeholder="0">
                        <div class="pos-pay-row" x-show="paidNum > 0">
                            <span>Kembalian</span>
                            <span :class="change < 0 ? 'is-neg' : 'is-pos'" x-text="formatRupiah(change)"></span>
                        </div>
                        <div class="pos-alert is-err" x-show="result && !result.ok" x-text="result?.error" style="display:none"></div>
                        <div class="pos-alert is-ok" x-show="result && result.ok" x-text="result ? 'Berhasil! Invoice ' + result.invoice + '. Kembali ' + formatRupiah(result.change) : ''" style="display:none"></div>
                        <button class="pos-btn-primary" @click="askCheckout()" :disabled="cart.length === 0 || paidNum < total || pending">
                            <span x-text="pending ? 'Memproses...' : 'Bayar (F10)'"></span>
                        </button>
                        <button class="pos-btn-ghost" @click="resetCart" :disabled="cart.length === 0">Faktur Baru</button>
                    </div>
                </div>
            </div>

            {{-- Confirm modal --}}
            <div class="pos-modal" x-show="confirmOpen" x-transition.opacity
                @keydown.window.enter.prevent="confirmCheckout()"
                @keydown.window.escape.prevent="cancelCheckout()" style="display:none">
                <div class="pos-modal-box" @click.outside="cancelCheckout()">
                    <h3>Konfirmasi Pembayaran</h3>
                    <div class="pos-modal-detail">
                        <div class="pos-pay-row"><span>Total</span><span class="is-neg" x-text="formatRupiah(total)"></span></div>
                        <div class="pos-pay-row"><span>Bayar</span><span x-text="formatRupiah(paidNum)"></span></div>
                        <div class="pos-pay-row pos-pay-row--top"><span>Kembalian</span><span class="is-pos" x-text="formatRupiah(change)"></span></div>
                    </div>
                    <div class="pos-modal-actions">
                        <button class="pos-btn-ghost" @click="cancelCheckout()">Batal (Esc)</button>
                        <button class="pos-btn-primary" @click="confirmCheckout()" :disabled="pending">
                            <span x-text="pending ? 'Memproses...' : 'Ya, Bayar (Enter)'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        @assets
            <script src="{{ asset('js/pos.js') }}"></script>
        @endassets
    @endif

    <style>
        .pos-warn{border:1px solid #fcd34d;background:#fffbeb;color:#b45309;padding:16px 20px;border-radius:10px;font-size:14px}
        .pos-wrap{font-size:14px;color:#1e293b}
        .pos-head{text-align:center;margin-bottom:16px}
        .pos-head-branch{font-size:26px;font-weight:800;color:#0f172a;margin:0}
        .pos-head-addr{font-size:14px;color:#64748b;margin:4px 0 0}
        .pos-card{background:#fff;border:1px solid #e2e8f0;border-radius:12px;box-shadow:0 1px 2px rgba(0,0,0,.04)}
        .pos-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:16px}
        .pos-stat{padding:16px 20px;display:flex;flex-direction:column;justify-content:center}
        .pos-stat--wide{grid-column:span 2}
        .pos-stat--center{align-items:center}
        .pos-stat--wide{align-items:flex-end;text-align:right}
        .pos-stat-label{font-size:11px;text-transform:uppercase;letter-spacing:.05em;color:#94a3b8;font-weight:500}
        .pos-stat-total{font-size:34px;font-weight:700;color:#dc2626;line-height:1.1}
        .pos-stat-big{font-size:30px;font-weight:700;color:#0f172a}
        .pos-stat-name{font-size:14px;font-weight:600;color:#0f172a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .pos-stat-sub{font-size:12px;color:#64748b}
        .pos-selected{display:flex;align-items:center;gap:16px;padding:12px;margin-bottom:12px}
        .pos-thumb{height:80px;width:80px;flex:0 0 auto;border-radius:8px;overflow:hidden;background:#f1f5f9;display:flex;align-items:center;justify-content:center}
        .pos-thumb img{height:100%;width:100%;object-fit:cover}
        .pos-thumb svg{height:32px;width:32px;color:#cbd5e1}
        .pos-selected-info{flex:1;min-width:0}
        .pos-selected-name{font-size:16px;font-weight:600;color:#0f172a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .pos-selected-meta{font-size:12px;color:#94a3b8}
        .pos-selected-price{margin-top:2px;font-size:14px;font-weight:600;color:#2563eb}
        .pos-selected-total{text-align:right;flex:0 0 auto;border-left:1px solid #f1f5f9;padding-left:16px}
        .pos-selected-linetotal{font-size:20px;font-weight:700;color:#0f172a;display:block}
        .pos-selected-linecalc{font-size:12px;color:#94a3b8;display:block}
        .pos-search{display:flex;gap:8px;margin-bottom:12px;max-width:50%}
        .pos-search-field{position:relative;flex:1}
        .pos-search-field>svg{position:absolute;left:12px;top:50%;transform:translateY(-50%);height:18px;width:18px;color:#94a3b8}
        .pos-search-field>input{display:block;width:100%;padding:9px 12px 9px 38px;border:1px solid #cbd5e1;border-radius:8px;font-size:14px;outline:none}
        .pos-search-field>input:focus{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.15)}
        .pos-suggest{position:absolute;z-index:20;margin-top:4px;width:100%;max-height:256px;overflow-y:auto;border:1px solid #e2e8f0;background:#fff;border-radius:8px;box-shadow:0 10px 20px rgba(0,0,0,.1)}
        .pos-suggest button{display:flex;width:100%;align-items:center;gap:12px;padding:8px 12px;text-align:left;background:none;border:none;cursor:pointer}
        .pos-suggest button:hover{background:#f8fafc}
        .pos-suggest button:disabled{opacity:.4;cursor:not-allowed}
        .pos-suggest-info{flex:1;min-width:0}
        .pos-suggest-info p{font-size:14px;font-weight:500;color:#0f172a;margin:0}
        .pos-suggest-info span{font-size:12px;color:#94a3b8}
        .pos-suggest-price{font-size:14px;font-weight:600;color:#2563eb}
        .pos-suggest button.is-active{background:#eff6ff}
        .pos-notif{margin-bottom:12px;border-radius:8px;padding:8px 16px;font-size:14px}
        .pos-notif.is-ok{background:#ecfdf5;color:#047857;border:1px solid #a7f3d0}
        .pos-notif.is-err{background:#fef2f2;color:#dc2626;border:1px solid #fecaca}
        .pos-main{display:grid;grid-template-columns:repeat(4,1fr);gap:16px}
        .pos-table-wrap{grid-column:span 3;overflow:hidden}
        .pos-table{width:100%;border-collapse:collapse;font-size:14px}
        .pos-table thead{background:#f1f5f9;color:#475569}
        .pos-table th{padding:10px 12px;font-weight:500;text-align:left}
        .pos-table td{padding:10px 12px;border-top:1px solid #f1f5f9}
        .pos-table tbody tr{cursor:pointer}
        .pos-table tbody tr:hover{background:#f8fafc}
        .pos-table tbody tr.is-sel{background:#eff6ff}
        .ta-r{text-align:right}.ta-c{text-align:center}
        .pos-mono{font-family:monospace;font-size:12px;color:#64748b}
        .pos-bold{font-weight:600;color:#0f172a}
        .pos-qty{display:flex;align-items:center;justify-content:center;gap:4px}
        .pos-qty button{width:24px;height:24px;border:1px solid #e2e8f0;border-radius:6px;background:#fff;cursor:pointer;font-size:14px;line-height:1}
        .pos-qty button:hover{background:#f1f5f9}
        .pos-qty input{width:48px;border:1px solid #e2e8f0;border-radius:6px;padding:4px;text-align:center;font-size:14px}
        .pos-del{background:none;border:none;cursor:pointer;opacity:.5;font-size:14px}
        .pos-del:hover{opacity:1}
        .pos-empty{text-align:center;color:#94a3b8;padding:64px 12px!important}
        .pos-pay{grid-column:span 1}
        .pos-pay-box{padding:16px;display:flex;flex-direction:column;gap:12px}
        .pos-label{font-size:14px;font-weight:500;color:#334155}
        .pos-pay-input{width:100%;border:1px solid #cbd5e1;border-radius:8px;padding:9px 12px;text-align:right;font-size:18px;font-weight:600;outline:none}
        .pos-pay-input:focus{border-color:#2563eb}
        .pos-pay-row{display:flex;justify-content:space-between;font-size:14px;color:#64748b}
        .pos-pay-row--top{border-top:1px solid #e2e8f0;padding-top:8px}
        .is-neg{color:#dc2626;font-weight:700}.is-pos{color:#059669;font-weight:700}
        .pos-alert{border-radius:8px;padding:8px 12px;font-size:14px}
        .pos-alert.is-err{background:#fef2f2;color:#b91c1c}
        .pos-alert.is-ok{background:#ecfdf5;color:#047857}
        .pos-btn-primary{width:100%;padding:12px;border-radius:8px;background:#2563eb;color:#fff;font-weight:600;font-size:15px;border:none;cursor:pointer}
        .pos-btn-primary:hover{background:#1d4ed8}
        .pos-btn-primary:disabled{opacity:.5;cursor:not-allowed}
        .pos-btn-ghost{width:100%;padding:9px;border-radius:8px;border:1px solid #cbd5e1;background:#fff;color:#334155;font-weight:500;font-size:14px;cursor:pointer}
        .pos-btn-ghost:hover{background:#f8fafc}
        .pos-btn-ghost:disabled{opacity:.5;cursor:not-allowed}
        .pos-modal{position:fixed;inset:0;z-index:50;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(15,23,42,.5)}
        .pos-modal-box{background:#fff;border-radius:12px;box-shadow:0 20px 40px rgba(0,0,0,.2);padding:24px;width:100%;max-width:360px}
        .pos-modal-box h3{font-size:18px;font-weight:700;color:#0f172a;margin:0 0 16px}
        .pos-modal-detail{background:#f8fafc;border-radius:8px;padding:16px;display:flex;flex-direction:column;gap:8px}
        .pos-modal-actions{margin-top:20px;display:flex;justify-content:flex-end;gap:12px}
        .pos-modal-actions .pos-btn-ghost,.pos-modal-actions .pos-btn-primary{width:auto;padding:9px 16px}
        @media(max-width:1024px){.pos-stats,.pos-main{grid-template-columns:1fr}.pos-stat--wide,.pos-table-wrap,.pos-pay{grid-column:span 1}.pos-search{max-width:100%}}
    </style>
</x-filament-panels::page>
