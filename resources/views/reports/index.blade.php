<x-layouts.app title="Laporan">

    <div class="mb-6 flex items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Laporan</h1>
            <p class="mt-1 text-sm text-slate-500">Rekap penjualan dan laba rugi per cabang</p>
        </div>
    </div>

    {{-- Stat Cards --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card p-5">
            <p class="text-sm text-slate-500">Total Penjualan</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ \App\Helpers\PosHelper::formatRupiah($revenueTotal) }}</p>
            <p class="mt-1 text-xs text-slate-400">{{ $totals->count ?? 0 }} transaksi</p>
        </div>
        <div class="card p-5">
            <p class="text-sm text-slate-500">Total Pengeluaran</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ \App\Helpers\PosHelper::formatRupiah($expenseTotal) }}</p>
        </div>
        <div class="card p-5">
            <p class="text-sm text-slate-500">Laba Kotor</p>
            <p class="mt-2 text-2xl font-bold {{ $profit >= 0 ? 'text-emerald-600' : 'text-red-600' }}">{{ \App\Helpers\PosHelper::formatRupiah($profit) }}</p>
        </div>
        <div class="card p-5">
            <p class="text-sm text-slate-500">Jumlah Cabang</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $branches->count() }}</p>
        </div>
    </div>

    {{-- Rekap Per Cabang --}}
    <h2 class="mb-3 mt-8 font-semibold text-slate-900">Rekap per Cabang</h2>
    <div class="card mb-8 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-500">
                <tr>
                    <th class="px-4 py-3 font-medium">Cabang</th>
                    <th class="px-4 py-3 font-medium">Transaksi</th>
                    <th class="px-4 py-3 text-right font-medium">Penjualan</th>
                    <th class="px-4 py-3 text-right font-medium">Pengeluaran</th>
                    <th class="px-4 py-3 text-right font-medium">Laba</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($branches as $branch)
                    @php
                        $s    = $salesByBranch->get($branch->id);
                        $sTotal = (int) ($s?->total_sum ?? 0);
                        $sCount = (int) ($s?->count ?? 0);
                        $exp  = (int) ($expensesByBranch->get($branch->id)?->amount_sum ?? 0);
                    @endphp
                    <tr>
                        <td class="px-4 py-3 font-medium text-slate-900">{{ $branch->name }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $sCount }}</td>
                        <td class="px-4 py-3 text-right text-slate-700">{{ \App\Helpers\PosHelper::formatRupiah($sTotal) }}</td>
                        <td class="px-4 py-3 text-right text-slate-700">{{ \App\Helpers\PosHelper::formatRupiah($exp) }}</td>
                        <td class="px-4 py-3 text-right font-medium text-slate-900">{{ \App\Helpers\PosHelper::formatRupiah($sTotal - $exp) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Transaksi Terbaru --}}
    <h2 class="mb-3 font-semibold text-slate-900">Transaksi Terbaru</h2>
    @if($recent->isEmpty())
        <div class="card flex items-center justify-center p-10 text-sm text-slate-400">Belum ada transaksi.</div>
    @else
        <div class="card overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-slate-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">Invoice</th>
                        <th class="px-4 py-3 font-medium">Waktu</th>
                        <th class="px-4 py-3 font-medium">Cabang</th>
                        <th class="px-4 py-3 font-medium">Kasir</th>
                        <th class="px-4 py-3 font-medium">Item</th>
                        <th class="px-4 py-3 text-right font-medium">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($recent as $sale)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ $sale->invoice }}</td>
                            <td class="px-4 py-3 text-slate-500">{{ \App\Helpers\PosHelper::formatDate($sale->created_at) }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $sale->branch->name }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $sale->cashier->name }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $sale->items->count() }} item</td>
                            <td class="px-4 py-3 text-right font-medium text-slate-900">{{ \App\Helpers\PosHelper::formatRupiah($sale->total) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layouts.app>
