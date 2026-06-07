<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Struk {{ $sale->invoice }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Courier New', monospace; font-size: 12px; color: #000; width: 72mm; padding: 4mm; }
        .center { text-align: center; }
        .store { font-size: 14px; font-weight: bold; }
        .muted { font-size: 11px; }
        .divider { border-top: 1px dashed #000; margin: 6px 0; }
        table { width: 100%; border-collapse: collapse; }
        td { font-size: 12px; vertical-align: top; }
        td.name { font-weight: bold; padding-top: 3px; }
        td.qty { padding-left: 4px; }
        td.amt { text-align: right; white-space: nowrap; }
        .row { display: flex; justify-content: space-between; }
        .row.total { font-weight: bold; font-size: 13px; }
        .footer { margin-top: 8px; text-align: center; font-size: 11px; }
        @media print { @page { margin: 0; } }
    </style>
</head>
<body>
    @php
        $store  = $sale->branch?->store?->name ?? config('app.name');
        $addr   = $sale->branch?->address ?? $sale->branch?->store?->address ?? '';
        $branch = $sale->branch?->name ?? '—';
        $cashier = $sale->cashier?->name ?? '—';
    @endphp
    <div class="center">
        <div class="store">{{ $store }}</div>
        @if($addr)<div class="muted">{{ $addr }}</div>@endif
        <div class="muted">Cabang: {{ $branch }}</div>
    </div>
    <div class="divider"></div>
    <div class="muted">
        <div class="row"><span>No</span><span>{{ $sale->invoice }}</span></div>
        <div class="row"><span>Tanggal</span><span>{{ $sale->created_at->format('d/m/Y H:i') }}</span></div>
        <div class="row"><span>Kasir</span><span>{{ $cashier }}</span></div>
    </div>
    <div class="divider"></div>
    <table>
        @foreach($sale->items as $item)
            <tr><td colspan="3" class="name">{{ $item->name }}</td></tr>
            <tr>
                <td class="qty">{{ $item->qty }} x Rp {{ number_format($item->price, 0, ',', '.') }}</td>
                <td></td>
                <td class="amt">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
            </tr>
        @endforeach
    </table>
    <div class="divider"></div>
    <div class="row total"><span>TOTAL</span><span>Rp {{ number_format($sale->total, 0, ',', '.') }}</span></div>
    <div class="row"><span>Bayar</span><span>Rp {{ number_format($sale->paid, 0, ',', '.') }}</span></div>
    <div class="row"><span>Kembali</span><span>Rp {{ number_format($sale->change, 0, ',', '.') }}</span></div>
    <div class="divider"></div>
    <div class="footer">
        Terima kasih atas kunjungan Anda<br>
        Barang yang sudah dibeli tidak dapat dikembalikan
    </div>
    <script>
        window.onload = function () {
            window.focus();
            window.print();
        };
    </script>
</body>
</html>
