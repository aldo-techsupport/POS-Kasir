<x-layouts.app title="Dashboard">

    @if($role === 'SUPERADMIN')
        <div class="mb-6 flex items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Dashboard Superadmin</h1>
                <p class="mt-1 text-sm text-slate-500">Ringkasan seluruh platform</p>
            </div>
        </div>
        <div class="grid gap-4 sm:grid-cols-3">
            <div class="card p-5">
                <p class="text-sm text-slate-500">Total Toko</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ $data['stores'] }}</p>
            </div>
            <div class="card p-5">
                <p class="text-sm text-slate-500">Total Admin</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ $data['admins'] }}</p>
            </div>
            <div class="card p-5">
                <p class="text-sm text-slate-500">Total Kasir</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ $data['kasirs'] }}</p>
            </div>
        </div>
        <div class="mt-6">
            <a href="{{ route('stores.index') }}" class="btn-primary">Kelola Toko</a>
        </div>

    @elseif($role === 'ADMIN')
        <div class="mb-6 flex items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Dashboard — {{ auth()->user()->store?->name ?? 'Toko' }}</h1>
                <p class="mt-1 text-sm text-slate-500">Ringkasan operasional toko Anda</p>
            </div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="card p-5">
                <p class="text-sm text-slate-500">Penjualan Hari Ini</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ \App\Helpers\PosHelper::formatRupiah($data['salesToday']) }}</p>
                <p class="mt-1 text-xs text-slate-400">{{ $data['salesTodayCount'] }} transaksi</p>
            </div>
            <div class="card p-5">
                <p class="text-sm text-slate-500">Total Penjualan</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ \App\Helpers\PosHelper::formatRupiah($data['totalSales']) }}</p>
            </div>
            <div class="card p-5">
                <p class="text-sm text-slate-500">Jumlah Cabang</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ $data['branches'] }}</p>
            </div>
            <div class="card p-5">
                <p class="text-sm text-slate-500">Stok Menipis</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ $data['lowStock'] }}</p>
                <p class="mt-1 text-xs text-slate-400">produk &lt; 10 unit</p>
            </div>
        </div>
        <div class="mt-6 flex gap-3">
            <a href="{{ route('products.index') }}" class="btn-primary">Kelola Produk</a>
            <a href="{{ route('reports.index') }}" class="btn-ghost">Lihat Laporan</a>
        </div>

    @else {{-- KASIR --}}
        <div class="mb-6 flex items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Dashboard Kasir</h1>
                <p class="mt-1 text-sm text-slate-500">{{ auth()->user()->branch?->name ?? '' }}</p>
            </div>
        </div>

        @if(!$data['branchId'])
            <div class="card p-6 text-sm text-amber-700 bg-amber-50 border-amber-200">
                Anda belum ditugaskan ke cabang manapun. Hubungi admin toko.
            </div>
        @else
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="card p-5">
                    <p class="text-sm text-slate-500">Penjualan Saya Hari Ini</p>
                    <p class="mt-2 text-2xl font-bold text-slate-900">{{ \App\Helpers\PosHelper::formatRupiah($data['salesToday'] ?? 0) }}</p>
                </div>
                <div class="card p-5">
                    <p class="text-sm text-slate-500">Transaksi Hari Ini</p>
                    <p class="mt-2 text-2xl font-bold text-slate-900">{{ $data['salesTodayCount'] ?? 0 }}</p>
                </div>
            </div>
            <div class="mt-6">
                <a href="{{ route('pos.index') }}" class="btn-primary">Mulai Transaksi</a>
            </div>
        @endif
    @endif
</x-layouts.app>
