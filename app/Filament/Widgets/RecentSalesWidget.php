<?php

namespace App\Filament\Widgets;

use App\Models\Sale;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;

class RecentSalesWidget extends BaseWidget
{
    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = 'full';

    protected static ?string $heading = 'Penjualan Terbaru';

    public static function canView(): bool
    {
        return in_array(auth()->user()?->role, ['ADMIN', 'KASIR']);
    }

    public function table(Table $table): Table
    {
        $user = auth()->user();

        return $table
            ->query(function () use ($user): Builder {
                $query = Sale::query()->with(['branch', 'cashier'])->latest();

                if ($user->role === 'ADMIN') {
                    $query->whereHas('branch', fn($q) => $q->where('store_id', $user->store_id));
                } elseif ($user->role === 'KASIR') {
                    $query->where('branch_id', $user->branch_id)
                          ->where('cashier_id', $user->id);
                }

                return $query->limit(10);
            })
            ->columns([
                Tables\Columns\TextColumn::make('invoice')
                    ->label('Invoice'),
                Tables\Columns\TextColumn::make('branch.name')
                    ->label('Cabang'),
                Tables\Columns\TextColumn::make('cashier.name')
                    ->label('Kasir'),
                Tables\Columns\TextColumn::make('total')
                    ->label('Total')
                    ->money('IDR'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Tanggal')
                    ->dateTime('d M Y H:i'),
            ]);
    }
}
