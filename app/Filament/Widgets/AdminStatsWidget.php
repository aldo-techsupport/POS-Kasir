<?php

namespace App\Filament\Widgets;

use App\Models\Branch;
use App\Models\Sale;
use App\Models\Stock;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AdminStatsWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        return auth()->user()?->role === 'ADMIN';
    }

    protected function getStats(): array
    {
        $user    = auth()->user();
        $storeId = $user->store_id;
        $today   = now()->startOfDay();

        $salesToday = Sale::whereHas('branch', fn($q) => $q->where('store_id', $storeId))
            ->where('created_at', '>=', $today)
            ->selectRaw('SUM(total) as total_sum, COUNT(*) as count')
            ->first();

        $totalSales = Sale::whereHas('branch', fn($q) => $q->where('store_id', $storeId))
            ->sum('total');

        $branches = Branch::where('store_id', $storeId)->count();

        $lowStock = Stock::whereHas('branch', fn($q) => $q->where('store_id', $storeId))
            ->where('quantity', '<', 10)
            ->count();

        return [
            Stat::make('Penjualan Hari Ini', 'Rp ' . number_format((int)($salesToday->total_sum ?? 0), 0, ',', '.'))
                ->description((int)($salesToday->count ?? 0) . ' transaksi hari ini')
                ->icon(Heroicon::OutlinedCurrencyDollar)
                ->color('success'),
            Stat::make('Total Penjualan', 'Rp ' . number_format((int)$totalSales, 0, ',', '.'))
                ->description('Semua waktu')
                ->icon(Heroicon::OutlinedChartBar)
                ->color('primary'),
            Stat::make('Jumlah Cabang', $branches)
                ->icon(Heroicon::OutlinedBuildingOffice2)
                ->color('info'),
            Stat::make('Stok Rendah', $lowStock)
                ->description('Produk dengan stok < 10')
                ->icon(Heroicon::OutlinedExclamationTriangle)
                ->color($lowStock > 0 ? 'warning' : 'success'),
        ];
    }
}
