<x-layouts.app title="Pengeluaran">

    <div class="mb-6 flex items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Pengeluaran</h1>
            <p class="mt-1 text-sm text-slate-500">Catat modal, gaji, dan biaya operasional</p>
        </div>
        <span class="text-sm text-slate-500">
            Total: <span class="font-semibold text-slate-900">{{ \App\Helpers\PosHelper::formatRupiah($total) }}</span>
        </span>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Daftar Pengeluaran --}}
        <div class="lg:col-span-2">
            @if($expenses->isEmpty())
                <div class="card flex items-center justify-center p-10 text-sm text-slate-400">Belum ada catatan pengeluaran.</div>
            @else
                <div class="card overflow-hidden">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-left text-slate-500">
                            <tr>
                                <th class="px-4 py-3 font-medium">Tanggal</th>
                                <th class="px-4 py-3 font-medium">Kategori</th>
                                <th class="px-4 py-3 font-medium">Cabang</th>
                                <th class="px-4 py-3 font-medium">Catatan</th>
                                <th class="px-4 py-3 text-right font-medium">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($expenses as $expense)
                                <tr>
                                    <td class="px-4 py-3 text-slate-500">{{ \App\Helpers\PosHelper::formatDate($expense->created_at) }}</td>
                                    <td class="px-4 py-3">
                                        <span class="badge bg-slate-100 text-slate-600">{{ $expense->category }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-slate-600">{{ $expense->branch->name }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $expense->note ?? '—' }}</td>
                                    <td class="px-4 py-3 text-right font-medium text-slate-900">{{ \App\Helpers\PosHelper::formatRupiah($expense->amount) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Form Tambah Pengeluaran --}}
        <div class="card h-fit p-5">
            <h2 class="mb-4 font-semibold text-slate-900">Tambah Pengeluaran</h2>
            @if($branches->isEmpty())
                <p class="text-sm text-amber-700">Buat cabang terlebih dahulu.</p>
            @else
                <form method="POST" action="{{ route('expenses.store') }}" class="space-y-3">
                    @csrf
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
                    <div>
                        <label class="label">Kategori</label>
                        <select name="category" class="input" required>
                            @foreach(['Modal', 'Gaji', 'Operasional', 'Lainnya'] as $cat)
                                <option value="{{ $cat }}" {{ old('category') == $cat ? 'selected' : '' }}>{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label">Jumlah (Rp)</label>
                        <input name="amount" type="number" min="1" step="1000" class="input" required value="{{ old('amount') }}">
                    </div>
                    <div>
                        <label class="label">Catatan</label>
                        <input name="note" class="input" value="{{ old('note') }}">
                    </div>
                    <button type="submit" class="btn-primary w-full">Simpan</button>
                </form>
            @endif
        </div>
    </div>
</x-layouts.app>
