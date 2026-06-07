<x-layouts.app title="Manajemen Toko">

    <div class="mb-6 flex items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Manajemen Toko</h1>
            <p class="mt-1 text-sm text-slate-500">Buat toko baru beserta admin pengelolanya</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Daftar Toko --}}
        <div class="lg:col-span-2">
            @if($stores->isEmpty())
                <div class="card flex items-center justify-center p-10 text-sm text-slate-400">
                    Belum ada toko. Buat toko pertama di samping.
                </div>
            @else
                <div class="card overflow-hidden">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-left text-slate-500">
                            <tr>
                                <th class="px-4 py-3 font-medium">Toko</th>
                                <th class="px-4 py-3 font-medium">Admin</th>
                                <th class="px-4 py-3 font-medium">Cabang</th>
                                <th class="px-4 py-3 font-medium">Dibuat</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($stores as $store)
                                <tr>
                                    <td class="px-4 py-3">
                                        <p class="font-medium text-slate-900">{{ $store->name }}</p>
                                        @if($store->address)
                                            <p class="text-xs text-slate-400">{{ $store->address }}</p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-slate-600">{{ $store->users->first()?->email ?? '—' }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $store->branches_count }} cabang · {{ $store->products_count }} produk</td>
                                    <td class="px-4 py-3 text-slate-500">{{ \App\Helpers\PosHelper::formatDate($store->created_at) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Form Tambah Toko --}}
        <div class="card h-fit p-5">
            <h2 class="mb-4 font-semibold text-slate-900">Tambah Toko</h2>
            <form method="POST" action="{{ route('stores.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="label">Nama Toko</label>
                    <input name="name" class="input" required value="{{ old('name') }}">
                </div>
                <div>
                    <label class="label">Alamat</label>
                    <input name="address" class="input" value="{{ old('address') }}">
                </div>
                <hr class="my-2 border-slate-100">
                <p class="text-sm font-medium text-slate-600">Admin Toko</p>
                <div>
                    <label class="label">Nama Admin</label>
                    <input name="adminName" class="input" required value="{{ old('adminName') }}">
                </div>
                <div>
                    <label class="label">Email Admin</label>
                    <input name="adminEmail" type="email" class="input" required value="{{ old('adminEmail') }}">
                </div>
                <div>
                    <label class="label">Kata Sandi (min 6)</label>
                    <input name="adminPassword" type="password" minlength="6" class="input" required>
                </div>
                <button type="submit" class="btn-primary w-full">Simpan Toko</button>
            </form>
        </div>
    </div>
</x-layouts.app>
