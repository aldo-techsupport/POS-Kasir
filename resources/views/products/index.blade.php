<x-layouts.app title="Produk">

    {{-- Modal Edit Produk --}}
    <div
        x-data="{
            open: false,
            product: {},
            preview: null,
            open(p) {
                this.product = { ...p };
                this.preview = p.image_url ?? null;
                this.open = true;
            },
            handleFile(e) {
                const file = e.target.files[0];
                if (!file) return;
                const reader = new FileReader();
                reader.onload = ev => this.preview = ev.target.result;
                reader.readAsDataURL(file);
            }
        }"
        @keydown.escape.window="open = false"
    >
        {{-- Backdrop --}}
        <div
            x-show="open"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="open = false"
            class="fixed inset-0 bg-black/40 z-40"
            style="display:none"
        ></div>

        {{-- Panel Modal --}}
        <div
            x-show="open"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            style="display:none"
        >
            <div class="card w-full max-w-md p-6" @click.stop>
                <div class="mb-5 flex items-center justify-between">
                    <h2 class="font-semibold text-slate-900">Edit Produk</h2>
                    <button @click="open = false" class="text-slate-400 hover:text-slate-600 transition">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form
                    method="POST"
                    :action="'/products/' + product.id"
                    enctype="multipart/form-data"
                    class="space-y-4"
                >
                    @csrf
                    @method('PUT')

                    {{-- Preview Foto --}}
                    <div>
                        <label class="label">Foto Produk</label>
                        <div class="relative">
                            <label for="edit-product-image"
                                   class="flex cursor-pointer flex-col items-center justify-center rounded-lg border-2 border-dashed border-slate-300 bg-slate-50 p-4 transition hover:border-brand-400 hover:bg-brand-50">
                                <template x-if="!preview">
                                    <div class="flex flex-col items-center gap-1 text-slate-400">
                                        <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                                        </svg>
                                        <span class="text-xs">Klik untuk pilih foto baru</span>
                                    </div>
                                </template>
                                <template x-if="preview">
                                    <div class="flex flex-col items-center gap-2">
                                        <img :src="preview" class="h-24 w-24 rounded-lg object-cover shadow-sm">
                                        <span class="text-xs text-brand-600">Klik untuk ganti foto</span>
                                    </div>
                                </template>
                            </label>
                            <input id="edit-product-image"
                                   name="image"
                                   type="file"
                                   accept="image/*"
                                   class="sr-only"
                                   @change="handleFile($event)">
                        </div>
                    </div>

                    <div>
                        <label class="label">Nama Produk</label>
                        <input name="name" class="input" required x-model="product.name">
                    </div>
                    <div>
                        <label class="label">SKU (opsional)</label>
                        <input name="sku" class="input" x-model="product.sku" placeholder="Digunakan untuk scan barcode">
                    </div>
                    <div>
                        <label class="label">Harga (Rp)</label>
                        <input name="price" type="number" min="0" step="1000" class="input" required x-model="product.price">
                    </div>

                    <div class="flex gap-3 pt-1">
                        <button type="button" @click="open = false" class="btn-ghost flex-1">Batal</button>
                        <button type="submit" class="btn-primary flex-1">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Page Header --}}
        <div class="mb-6 flex items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Produk</h1>
                <p class="mt-1 text-sm text-slate-500">Master data produk toko</p>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            {{-- Daftar Produk --}}
            <div class="lg:col-span-2">
                @if($products->isEmpty())
                    <div class="card flex items-center justify-center p-10 text-sm text-slate-400">Belum ada produk.</div>
                @else
                    <div class="card overflow-hidden">
                        <table class="w-full text-sm">
                            <thead class="bg-slate-50 text-left text-slate-500">
                                <tr>
                                    <th class="px-4 py-3 font-medium w-12">Foto</th>
                                    <th class="px-4 py-3 font-medium">Produk</th>
                                    <th class="px-4 py-3 font-medium">SKU</th>
                                    <th class="px-4 py-3 font-medium">Harga</th>
                                    <th class="px-4 py-3 font-medium">Total Stok</th>
                                    <th class="px-4 py-3"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($products as $product)
                                    @php
                                        $totalStock = $product->stocks->sum('quantity');
                                        $imageUrl   = $product->image ? Storage::url($product->image) : null;
                                    @endphp
                                    <tr>
                                        <td class="px-4 py-3">
                                            @if($imageUrl)
                                                <img src="{{ $imageUrl }}"
                                                     alt="{{ $product->name }}"
                                                     class="h-10 w-10 rounded-lg object-cover border border-slate-200">
                                            @else
                                                <div class="h-10 w-10 rounded-lg bg-slate-100 flex items-center justify-center">
                                                    <svg class="h-5 w-5 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                                                    </svg>
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 font-medium text-slate-900">{{ $product->name }}</td>
                                        <td class="px-4 py-3 text-slate-500">{{ $product->sku ?? '—' }}</td>
                                        <td class="px-4 py-3 text-slate-700">{{ \App\Helpers\PosHelper::formatRupiah($product->price) }}</td>
                                        <td class="px-4 py-3 text-slate-700">{{ $totalStock }}</td>
                                        <td class="px-4 py-3">
                                            <div class="flex items-center justify-end gap-2">
                                                {{-- Tombol Edit --}}
                                                <button
                                                    type="button"
                                                    @click="open({
                                                        id: '{{ $product->id }}',
                                                        name: @js($product->name),
                                                        sku: @js($product->sku ?? ''),
                                                        price: {{ $product->price }},
                                                        image_url: @js($imageUrl)
                                                    })"
                                                    class="text-slate-400 hover:text-brand-600 transition"
                                                    title="Edit"
                                                >
                                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
                                                    </svg>
                                                </button>
                                                {{-- Tombol Hapus --}}
                                                <form method="POST" action="{{ route('products.destroy', $product->id) }}" onsubmit="return confirm('Hapus produk ini?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-slate-400 hover:text-red-600 transition" title="Hapus">
                                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                        </svg>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- Form Tambah Produk --}}
            <div
                x-data="{
                    preview: null,
                    handleFile(e) {
                        const file = e.target.files[0];
                        if (!file) { this.preview = null; return; }
                        const reader = new FileReader();
                        reader.onload = ev => this.preview = ev.target.result;
                        reader.readAsDataURL(file);
                    }
                }"
                class="card h-fit p-5"
            >
                <h2 class="mb-4 font-semibold text-slate-900">Tambah Produk</h2>
                <form method="POST" action="{{ route('products.store') }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf

                    <div>
                        <label class="label">Foto Produk (opsional)</label>
                        <div class="relative">
                            <label for="product-image"
                                   class="flex cursor-pointer flex-col items-center justify-center rounded-lg border-2 border-dashed border-slate-300 bg-slate-50 p-4 transition hover:border-brand-400 hover:bg-brand-50"
                                   :class="preview ? 'border-brand-400 bg-brand-50' : ''">
                                <template x-if="!preview">
                                    <div class="flex flex-col items-center gap-1 text-slate-400">
                                        <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                                        </svg>
                                        <span class="text-xs">Klik untuk pilih foto</span>
                                        <span class="text-xs text-slate-300">JPG, PNG, WEBP — maks 2 MB</span>
                                    </div>
                                </template>
                                <template x-if="preview">
                                    <div class="flex flex-col items-center gap-2">
                                        <img :src="preview" class="h-24 w-24 rounded-lg object-cover shadow-sm">
                                        <span class="text-xs text-brand-600">Foto dipilih — klik untuk ganti</span>
                                    </div>
                                </template>
                            </label>
                            <input id="product-image"
                                   name="image"
                                   type="file"
                                   accept="image/*"
                                   class="sr-only"
                                   @change="handleFile($event)">
                        </div>
                    </div>

                    <div>
                        <label class="label">Nama Produk</label>
                        <input name="name" class="input" required value="{{ old('name') }}">
                    </div>
                    <div>
                        <label class="label">SKU (opsional)</label>
                        <input name="sku" class="input" value="{{ old('sku') }}" placeholder="Digunakan untuk scan barcode">
                    </div>
                    <div>
                        <label class="label">Harga (Rp)</label>
                        <input name="price" type="number" min="0" step="1000" class="input" required value="{{ old('price') }}">
                    </div>
                    <button type="submit" class="btn-primary w-full">Simpan</button>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
