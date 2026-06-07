<x-layouts.app title="Cabang">
    <div class="mb-6 flex items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Cabang</h1>
            <p class="mt-1 text-sm text-slate-500">Kelola cabang toko Anda</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Daftar Cabang --}}
        <div class="lg:col-span-2">
            @if($branches->isEmpty())
                <div class="card flex items-center justify-center p-10 text-sm text-slate-400">Belum ada cabang.</div>
            @else
                <div class="card overflow-hidden">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-left text-slate-500">
                            <tr>
                                <th class="px-4 py-3 font-medium">Nama Cabang</th>
                                <th class="px-4 py-3 font-medium">Alamat</th>
                                <th class="px-4 py-3 font-medium">Kasir</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($branches as $branch)
                                <tr>
                                    <td class="px-4 py-3 font-medium text-slate-900">{{ $branch->name }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $branch->address ?? '—' }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $branch->users_count }} orang</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Form Tambah Cabang --}}
        <div class="card h-fit p-5">
            <h2 class="mb-4 font-semibold text-slate-900">Tambah Cabang</h2>
            <form method="POST" action="{{ route('branches.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="label">Nama Cabang</label>
                    <input name="name" class="input" required value="{{ old('name') }}">
                </div>
                <div>
                    <label class="label">Alamat</label>
                    <input name="address" class="input" value="{{ old('address') }}">
                </div>
                <button type="submit" class="btn-primary w-full">Simpan</button>
            </form>
        </div>
    </div>
</x-layouts.app>
