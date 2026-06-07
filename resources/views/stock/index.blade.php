<x-layouts.app title="Stok">
    <div class="mb-6 flex items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Stok</h1>
            <p class="mt-1 text-sm text-slate-500">Atur jumlah stok per cabang</p>
        </div>
    </div>

    @if($branches->isEmpty())
        <div class="card flex items-center justify-center p-10 text-sm text-slate-400">
            Buat cabang terlebih dahulu di menu Cabang.
        </div>
    @else
        {{-- Tab Cabang --}}
        <div class="mb-4 flex flex-wrap gap-2">
            @foreach($branches as $branch)
                <a href="{{ route('stock.index', ['branch' => $branch->id]) }}"
                   class="rounded-lg px-3 py-1.5 text-sm font-medium {{ $branch->id === $activeBranchId ? 'bg-brand-600 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' }}">
                    {{ $branch->name }}
                </a>
            @endforeach
        </div>

        @if($products->isEmpty())
            <div class="card flex items-center justify-center p-10 text-sm text-slate-400">Belum ada produk.</div>
        @else
            <div class="card overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-slate-500">
                        <tr>
                            <th class="px-4 py-3 font-medium">Produk</th>
                            <th class="px-4 py-3 font-medium">Stok Saat Ini</th>
                            <th class="px-4 py-3 font-medium">Ubah</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($products as $product)
                            @php $qty = $product->stocks->first()?->quantity ?? 0; @endphp
                            <tr>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $product->name }}</td>
                                <td class="px-4 py-3">
                                    <span class="badge {{ $qty < 10 ? 'bg-red-50 text-red-600' : 'bg-emerald-50 text-emerald-600' }}">
                                        {{ $qty }} unit
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <form method="POST" action="{{ route('stock.update') }}" class="flex items-center gap-2">
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                                        <input type="hidden" name="branch_id" value="{{ $activeBranchId }}">
                                        <input type="number" name="quantity" min="0" value="{{ $qty }}" class="input w-24">
                                        <button type="submit" class="btn-ghost">Simpan</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @endif
</x-layouts.app>
