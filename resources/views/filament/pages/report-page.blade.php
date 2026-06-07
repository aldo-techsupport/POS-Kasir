<x-filament-panels::page>
    @php
        $data = $this->getViewData();
        extract($data);
    @endphp

    <div class="rpt">
        {{-- Filter Bar --}}
        <div class="rpt-card rpt-filter">
            <h3 class="rpt-title">Filter Laporan</h3>
            <div class="rpt-filter-row">
                <div class="rpt-field">
                    <label>Dari Tanggal</label>
                    <input type="date" wire:model.live="dateFrom">
                </div>
                <div class="rpt-field">
                    <label>Sampai Tanggal</label>
                    <input type="date" wire:model.live="dateTo">
                </div>
                <div class="rpt-field">
                    <label>Cabang</label>
                    <select wire:model.live="branchFilter">
                        <option value="">Semua Cabang</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="rpt-btn" wire:click="resetFilter">Reset</button>
            </div>
            @if($dateFrom || $dateTo)
                <p class="rpt-filter-note">
                    Menampilkan data:
                    {{ $dateFrom ? \Carbon\Carbon::parse($dateFrom)->format('d M Y') : 'awal' }}
                    —
                    {{ $dateTo ? \Carbon\Carbon::parse($dateTo)->format('d M Y') : 'sekarang' }}
                    @if($branchFilter)
                        · Cabang: {{ $branches->firstWhere('id', $branchFilter)?->name }}
                    @endif
                </p>
            @endif
        </div>

        {{-- Summary Cards --}}
        <div class="rpt-cards">
            <div class="rpt-card rpt-summary">
                <p class="rpt-summary-label">Total Pendapatan</p>
                <p class="rpt-summary-val">Rp {{ number_format($revenueTotal, 0, ',', '.') }}</p>
                <p class="rpt-summary-sub">{{ $totals->count ?? 0 }} transaksi</p>
            </div>
            <div class="rpt-card rpt-summary">
                <p class="rpt-summary-label">Total Pengeluaran</p>
                <p class="rpt-summary-val">Rp {{ number_format($expenseTotal, 0, ',', '.') }}</p>
            </div>
            <div class="rpt-card rpt-summary">
                <p class="rpt-summary-label">Keuntungan Bersih</p>
                <p class="rpt-summary-val {{ $profit >= 0 ? 'is-pos' : 'is-neg' }}">Rp {{ number_format($profit, 0, ',', '.') }}</p>
            </div>
        </div>

        {{-- Per-Branch Table --}}
        <div class="rpt-card rpt-section">
            <div class="rpt-section-head"><h3>Ringkasan Per Cabang</h3></div>
            <div class="rpt-table-wrap">
                <table class="rpt-table">
                    <thead>
                        <tr>
                            <th>Cabang</th>
                            <th class="ta-r">Pendapatan</th>
                            <th class="ta-r">Transaksi</th>
                            <th class="ta-r">Pengeluaran</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($branches as $branch)
                            @if(!$branchFilter || $branchFilter === $branch->id)
                                @php
                                    $sale    = $salesByBranch[$branch->id] ?? null;
                                    $expense = $expensesByBranch[$branch->id] ?? null;
                                @endphp
                                <tr>
                                    <td class="rpt-bold">{{ $branch->name }}</td>
                                    <td class="ta-r">Rp {{ number_format((int)($sale->total_sum ?? 0), 0, ',', '.') }}</td>
                                    <td class="ta-r">{{ $sale->count ?? 0 }}</td>
                                    <td class="ta-r">Rp {{ number_format((int)($expense->amount_sum ?? 0), 0, ',', '.') }}</td>
                                </tr>
                            @endif
                        @endforeach
                        @if($branches->isEmpty())
                            <tr><td colspan="4" class="rpt-empty">Belum ada cabang.</td></tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Recent Sales --}}
        <div class="rpt-card rpt-section">
            <div class="rpt-section-head"><h3>20 Penjualan Terbaru</h3></div>
            <div class="rpt-table-wrap">
                <table class="rpt-table">
                    <thead>
                        <tr>
                            <th>Invoice</th>
                            <th>Cabang</th>
                            <th>Kasir</th>
                            <th class="ta-r">Total</th>
                            <th>Tanggal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recent as $sale)
                            <tr>
                                <td class="rpt-mono">{{ $sale->invoice }}</td>
                                <td>{{ $sale->branch?->name ?? '—' }}</td>
                                <td>{{ $sale->cashier?->name ?? '—' }}</td>
                                <td class="ta-r">Rp {{ number_format($sale->total, 0, ',', '.') }}</td>
                                <td class="rpt-muted">{{ $sale->created_at->format('d M Y H:i') }}</td>
                            </tr>
                        @endforeach
                        @if($recent->isEmpty())
                            <tr><td colspan="5" class="rpt-empty">Belum ada transaksi pada periode ini.</td></tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <style>
        .rpt{font-size:14px;color:#1e293b;display:flex;flex-direction:column;gap:24px}
        .rpt-card{background:#fff;border:1px solid #e2e8f0;border-radius:12px;box-shadow:0 1px 2px rgba(0,0,0,.04)}
        .rpt-filter{padding:20px}
        .rpt-title{font-size:14px;font-weight:600;color:#334155;margin:0 0 16px}
        .rpt-filter-row{display:flex;flex-wrap:wrap;gap:16px;align-items:flex-end}
        .rpt-field{display:flex;flex-direction:column;gap:4px}
        .rpt-field label{font-size:12px;font-weight:500;color:#64748b}
        .rpt-field input,.rpt-field select{border:1px solid #cbd5e1;border-radius:8px;padding:8px 12px;font-size:14px;color:#1e293b;background:#fff;outline:none}
        .rpt-field input:focus,.rpt-field select:focus{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.15)}
        .rpt-btn{border:1px solid #cbd5e1;background:#fff;color:#334155;border-radius:8px;padding:8px 16px;font-size:14px;font-weight:500;cursor:pointer}
        .rpt-btn:hover{background:#f8fafc}
        .rpt-filter-note{margin-top:12px;font-size:12px;color:#94a3b8}
        .rpt-cards{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}
        .rpt-summary{padding:20px}
        .rpt-summary-label{font-size:14px;font-weight:500;color:#64748b;margin:0}
        .rpt-summary-val{margin:4px 0 0;font-size:24px;font-weight:700;color:#0f172a}
        .rpt-summary-val.is-pos{color:#059669}.rpt-summary-val.is-neg{color:#dc2626}
        .rpt-summary-sub{margin:4px 0 0;font-size:12px;color:#94a3b8}
        .rpt-section-head{border-bottom:1px solid #e2e8f0;padding:16px 20px}
        .rpt-section-head h3{font-size:15px;font-weight:600;color:#0f172a;margin:0}
        .rpt-table-wrap{overflow-x:auto}
        .rpt-table{width:100%;border-collapse:collapse;font-size:14px;text-align:left}
        .rpt-table thead{background:#f8fafc}
        .rpt-table th{padding:12px 20px;font-weight:500;color:#64748b}
        .rpt-table td{padding:12px 20px;border-top:1px solid #f1f5f9;color:#334155}
        .rpt-table tbody tr:hover{background:#f8fafc}
        .ta-r{text-align:right}
        .rpt-bold{font-weight:600;color:#0f172a}
        .rpt-mono{font-family:monospace;font-size:12px}
        .rpt-muted{color:#94a3b8}
        .rpt-empty{text-align:center;color:#94a3b8;padding:20px!important}
        @media(max-width:1024px){.rpt-cards{grid-template-columns:1fr}}
    </style>
</x-filament-panels::page>
