<x-layouts.app title="Riwayat Penjualan">
    @php $user = auth()->user(); @endphp

    <div
        x-data="salesApp({{ json_encode([
            'store'   => $user->store?->name ?? config('app.name'),
            'address' => $user->branch?->address ?? $user->store?->address ?? '',
            'branch'  => $user->branch?->name ?? '—',
            'cashier' => $user->name,
        ]) }})"
    >
        <div class="mb-6 flex items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Riwayat Penjualan</h1>
                <p class="mt-1 text-sm text-slate-500">Transaksi yang Anda proses</p>
            </div>
        </div>

        @if(isset($noBranch) && $noBranch)
            <div class="card flex items-center justify-center p-10 text-sm text-slate-400">
                Anda belum ditugaskan ke cabang.
            </div>
        @elseif($sales->isEmpty())
            <div class="card flex items-center justify-center p-10 text-sm text-slate-400">
                Belum ada transaksi.
            </div>
        @else
            <div class="card overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-slate-500">
                        <tr>
                            <th class="px-4 py-3 font-medium">Invoice</th>
                            <th class="px-4 py-3 font-medium">Waktu</th>
                            <th class="px-4 py-3 font-medium">Item</th>
                            <th class="px-4 py-3 text-right font-medium">Bayar</th>
                            <th class="px-4 py-3 text-right font-medium">Kembali</th>
                            <th class="px-4 py-3 text-right font-medium">Total</th>
                            <th class="px-4 py-3 text-center font-medium w-20">Struk</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($sales as $sale)
                            @php
                                $saleData = [
                                    'invoice' => $sale->invoice,
                                    'date'    => \App\Helpers\PosHelper::formatDate($sale->created_at),
                                    'total'   => (int) $sale->total,
                                    'paid'    => (int) $sale->paid,
                                    'change'  => (int) $sale->change,
                                    'items'   => $sale->items->map(fn($it) => [
                                        'name'     => $it->name,
                                        'price'    => (int) $it->price,
                                        'qty'      => (int) $it->qty,
                                        'subtotal' => (int) $it->subtotal,
                                    ])->values(),
                                ];
                            @endphp
                            <tr>
                                <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ $sale->invoice }}</td>
                                <td class="px-4 py-3 text-slate-500">{{ \App\Helpers\PosHelper::formatDate($sale->created_at) }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $sale->items->sum('qty') }} pcs</td>
                                <td class="px-4 py-3 text-right text-slate-600">{{ \App\Helpers\PosHelper::formatRupiah($sale->paid) }}</td>
                                <td class="px-4 py-3 text-right text-slate-600">{{ \App\Helpers\PosHelper::formatRupiah($sale->change) }}</td>
                                <td class="px-4 py-3 text-right font-medium text-slate-900">{{ \App\Helpers\PosHelper::formatRupiah($sale->total) }}</td>
                                <td class="px-4 py-3 text-center">
                                    <button
                                        @click="printReceipt({{ json_encode($saleData) }})"
                                        class="inline-flex items-center justify-center rounded-lg border border-slate-200 p-2 text-slate-500 hover:bg-slate-50 hover:text-brand-600 transition"
                                        title="Cetak ulang struk"
                                    >
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5zm-3 0h.008v.008H15V10.5z" />
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <script>
    function salesApp(storeInfo) {
        return {
            storeInfo: storeInfo,

            printReceipt(sale) {
                const fmt = (n) => 'Rp ' + new Intl.NumberFormat('id-ID').format(n);
                const esc = (s) => String(s ?? '').replace(/[&<>]/g, c => (
                    { '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c]
                ));

                const rows = sale.items.map(it => `
                    <tr>
                        <td colspan="3" class="name">${esc(it.name)}</td>
                    </tr>
                    <tr>
                        <td class="qty">${it.qty} x ${fmt(it.price)}</td>
                        <td></td>
                        <td class="amt">${fmt(it.subtotal)}</td>
                    </tr>
                `).join('');

                const html = `
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Struk ${esc(sale.invoice)}</title>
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
    <div class="center">
        <div class="store">${esc(this.storeInfo.store)}</div>
        ${this.storeInfo.address ? `<div class="muted">${esc(this.storeInfo.address)}</div>` : ''}
        <div class="muted">Cabang: ${esc(this.storeInfo.branch)}</div>
    </div>
    <div class="divider"></div>
    <div class="muted">
        <div class="row"><span>No</span><span>${esc(sale.invoice)}</span></div>
        <div class="row"><span>Tanggal</span><span>${esc(sale.date)}</span></div>
        <div class="row"><span>Kasir</span><span>${esc(this.storeInfo.cashier)}</span></div>
    </div>
    <div class="divider"></div>
    <table>${rows}</table>
    <div class="divider"></div>
    <div class="row total"><span>TOTAL</span><span>${fmt(sale.total)}</span></div>
    <div class="row"><span>Bayar</span><span>${fmt(sale.paid)}</span></div>
    <div class="row"><span>Kembali</span><span>${fmt(sale.change)}</span></div>
    <div class="divider"></div>
    <div class="footer">
        Terima kasih atas kunjungan Anda<br>
        Barang yang sudah dibeli tidak dapat dikembalikan
    </div>
    <script>
        window.onload = function () {
            window.focus();
            window.print();
            setTimeout(function () { window.close(); }, 300);
        };
    <\/script>
</body>
</html>`;

                const w = window.open('', '_blank', 'width=380,height=600');
                if (!w) {
                    alert('Pop-up cetak diblokir browser. Izinkan pop-up untuk cetak struk.');
                    return;
                }
                w.document.open();
                w.document.write(html);
                w.document.close();
            }
        };
    }
    </script>
</x-layouts.app>
