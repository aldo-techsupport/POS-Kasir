<x-layouts.app title="Karyawan">
    <div class="mb-6 flex items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Karyawan / Kasir</h1>
            <p class="mt-1 text-sm text-slate-500">Kelola akun kasir cabang</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Daftar Kasir --}}
        <div class="lg:col-span-2">
            @if($kasirs->isEmpty())
                <div class="card flex items-center justify-center p-10 text-sm text-slate-400">Belum ada kasir.</div>
            @else
                <div class="card overflow-hidden">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-left text-slate-500">
                            <tr>
                                <th class="px-4 py-3 font-medium">Nama</th>
                                <th class="px-4 py-3 font-medium">Email</th>
                                <th class="px-4 py-3 font-medium">Cabang</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($kasirs as $kasir)
                                <tr>
                                    <td class="px-4 py-3 font-medium text-slate-900">{{ $kasir->name }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $kasir->email }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $kasir->branch?->name ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Form Tambah Kasir --}}
        <div class="card h-fit p-5">
            <h2 class="mb-4 font-semibold text-slate-900">Tambah Kasir</h2>
            @if($branches->isEmpty())
                <p class="text-sm text-amber-700">Buat cabang terlebih dahulu.</p>
            @else
                <form method="POST" action="{{ route('staff.store') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="label">Nama</label>
                        <input name="name" class="input" required value="{{ old('name') }}">
                    </div>
                    <div>
                        <label class="label">Email</label>
                        <input name="email" type="email" class="input" required value="{{ old('email') }}">
                    </div>
                    <div>
                        <label class="label">Kata Sandi (min 6)</label>
                        <input name="password" type="password" minlength="6" class="input" required>
                    </div>
                    <div>
                        <label class="label">Cabang</label>
                        <select name="branch_id" class="input" required>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}" {{ old('branch_id') == $branch->id ? 'selected' : '' }}>
                                    {{ $branch->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn-primary w-full">Simpan</button>
                </form>
            @endif
        </div>
    </div>
</x-layouts.app>
