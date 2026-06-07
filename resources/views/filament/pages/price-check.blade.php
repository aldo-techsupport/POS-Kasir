<x-filament-panels::page>
    @php
        $data = $this->getViewData();
        $user = $data['user'];
        $products = $data['products'] ?? collect();
    @endphp

    {{-- Mode clean (sembunyikan sidebar/topbar) --}}
    <div
        x-data
        x-init="document.body.classList.add('pos-clean')"
        x-on:livewire:navigating.window="document.body.classList.remove('pos-clean')"
        wire:ignore
    ></div>

    {{-- Tombol logout --}}
    <form method="POST" action="{{ route('filament.admin.auth.logout') }}" class="pc-logout-form">
        @csrf
        <button type="submit" class="pos-back-btn" aria-label="Keluar">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
            </svg>
        </button>
    </form>

    <div class="pc" x-data="priceCheck({{ json_encode($products) }})">
        {{-- Header: cabang + alamat --}}
        <div class="pc-head">
            <h1 class="pc-store">{{ $user->branch?->name ?? $user->store?->name ?? config('app.name') }}</h1>
            <p class="pc-addr">{{ $user->branch?->address ?? $user->store?->address ?? '' }}</p>
        </div>

        {{-- Search --}}
        <div class="pc-search">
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
                @keydown.escape="query=''; highlight=-1"
                type="text"
                placeholder="Tembak barcode atau ketik nama / kode barang..."
                autocomplete="off"
            >
            <div class="pc-suggest" x-show="suggestions.length > 0 && query.trim() !== ''" @click.outside="query=''; highlight=-1" style="display:none">
                <template x-for="(p, i) in suggestions" :key="p.id">
                    <button type="button" @click="pick(p)" @mouseenter="highlight = i" :class="highlight === i ? 'is-active' : ''">
                        <div class="pc-suggest-info">
                            <p x-text="p.name"></p>
                            <span x-text="(p.sku || '—')"></span>
                        </div>
                        <span class="pc-suggest-price" x-text="formatRupiah(p.price)"></span>
                    </button>
                </template>
            </div>
        </div>

        <p class="pc-notif" x-show="notif" x-transition x-text="notif" style="display:none"></p>

        {{-- Hasil --}}
        <div class="pc-result" x-show="selected" x-transition style="display:none">
            <div class="pc-result-thumb">
                <template x-if="selected && selected.image"><img :src="selected.image" :alt="selected.name"></template>
                <template x-if="!selected || !selected.image">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5z" />
                    </svg>
                </template>
            </div>
            <p class="pc-result-name" x-text="selected ? selected.name : ''"></p>
            <p class="pc-result-sku" x-text="selected ? ('SKU: ' + (selected.sku || '—')) : ''"></p>
            <p class="pc-result-price" x-text="selected ? formatRupiah(selected.price) : ''"></p>
            <button class="pc-result-reset" @click="reset()">Cek Barang Lain</button>
        </div>

        <div class="pc-placeholder" x-show="!selected">
            <p>Tembak barcode atau ketik kode barang untuk melihat harga.</p>
        </div>
    </div>

    @assets
        <script src="{{ asset('js/pricecheck.js') }}"></script>
    @endassets

    <style>
        .pc-logout-form{position:fixed;left:20px;bottom:20px;z-index:60;margin:0}
        .pc{max-width:720px;margin:0 auto;padding-top:8px;color:#1e293b}
        .pc-head{text-align:center;margin-bottom:24px}
        .pc-store{font-size:28px;font-weight:800;color:#0f172a;margin:0}
        .pc-addr{font-size:14px;color:#64748b;margin:4px 0 0}
        .pc-search{position:relative;margin-bottom:16px}
        .pc-search>svg{position:absolute;left:16px;top:50%;transform:translateY(-50%);height:22px;width:22px;color:#94a3b8}
        .pc-search>input{width:100%;padding:16px 16px 16px 48px;border:2px solid #cbd5e1;border-radius:12px;font-size:18px;outline:none}
        .pc-search>input:focus{border-color:#2563eb;box-shadow:0 0 0 4px rgba(37,99,235,.12)}
        .pc-suggest{position:absolute;z-index:20;margin-top:6px;width:100%;max-height:320px;overflow-y:auto;border:1px solid #e2e8f0;background:#fff;border-radius:12px;box-shadow:0 12px 24px rgba(0,0,0,.12)}
        .pc-suggest button{display:flex;width:100%;align-items:center;gap:12px;padding:12px 16px;text-align:left;background:none;border:none;cursor:pointer}
        .pc-suggest button:hover,.pc-suggest button.is-active{background:#eff6ff}
        .pc-suggest-info{flex:1;min-width:0}
        .pc-suggest-info p{font-size:15px;font-weight:600;color:#0f172a;margin:0}
        .pc-suggest-info span{font-size:13px;color:#94a3b8}
        .pc-suggest-price{font-size:15px;font-weight:700;color:#2563eb}
        .pc-notif{text-align:center;color:#dc2626;font-size:14px;margin:0 0 16px}
        .pc-result{background:#fff;border:1px solid #e2e8f0;border-radius:16px;box-shadow:0 4px 16px rgba(0,0,0,.06);padding:32px;text-align:center}
        .pc-result-thumb{height:140px;width:140px;margin:0 auto 16px;border-radius:12px;overflow:hidden;background:#f1f5f9;display:flex;align-items:center;justify-content:center}
        .pc-result-thumb img{height:100%;width:100%;object-fit:cover}
        .pc-result-thumb svg{height:56px;width:56px;color:#cbd5e1}
        .pc-result-name{font-size:24px;font-weight:700;color:#0f172a;margin:0}
        .pc-result-sku{font-size:14px;color:#94a3b8;margin:4px 0 0}
        .pc-result-price{font-size:48px;font-weight:800;color:#16a34a;margin:16px 0 0;line-height:1}
        .pc-result-reset{margin-top:24px;padding:10px 24px;border-radius:9999px;border:1px solid #cbd5e1;background:#fff;color:#334155;font-size:14px;font-weight:600;cursor:pointer}
        .pc-result-reset:hover{background:#f8fafc}
        .pc-placeholder{text-align:center;color:#94a3b8;padding:48px 16px;font-size:15px}
    </style>
</x-filament-panels::page>
