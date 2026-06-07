<?php

namespace App\Filament\Widgets;

use App\Models\Sale;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class KasirStatsWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        return auth()->user()?->role === 'KASIR';
    }

    protected function getStats(): array
    {
        $user     = auth()->user();
        $branchId = $user->branch_id;
        $today    = now()->startOfDay();

        if (!$branchId) {
            return [
                Stat::make('Status', 'Belum ditugaskan ke cabang')
                    ->icon(Heroicon::OutlinedExclamationCircle)
                    ->color('danger'),
            ];
        }

        $salesToday = Sale::where('branch_id', $branchId)
            ->where('cashier_id', $user->id)
            ->where('created_at', '>=', $today)
            ->selectRaw('SUM(total) as total_sum, COUNT(*) as count')
            ->first();

        return [
            Stat::make('Penjualan Hari Ini', 'Rp ' . number_format((int)($salesToday->total_sum ?? 0), 0, ',', '.'))
                ->description((int)($salesToday->count ?? 0) . ' transaksi')
                ->icon(Heroicon::OutlinedCurrencyDollar)
                ->color('success'),
            Stat::make('Jumlah Transaksi', (int)($salesToday->count ?? 0))
                ->description('Hari ini')
                ->icon(Heroicon::OutlinedShoppingCart)
                ->color('primary'),
        ];
    }
}
