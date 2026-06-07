<?php

namespace App\Filament\Widgets;

use App\Models\Store;
use App\Models\User;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SuperadminStatsWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        return auth()->user()?->role === 'SUPERADMIN';
    }

    protected function getStats(): array
    {
        return [
            Stat::make('Total Toko', Store::count())
                ->description('Terdaftar di sistem')
                ->icon(Heroicon::OutlinedBuildingStorefront)
                ->color('primary'),
            Stat::make('Admin Toko', User::where('role', 'ADMIN')->count())
                ->description('Admin aktif')
                ->icon(Heroicon::OutlinedUserCircle)
                ->color('info'),
            Stat::make('Total Kasir', User::where('role', 'KASIR')->count())
                ->description('Kasir aktif')
                ->icon(Heroicon::OutlinedUsers)
                ->color('success'),
        ];
    }
}
