<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StockResource\Pages;
use App\Models\Branch;
use App\Models\Product;
use App\Models\Stock;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class StockResource extends Resource
{
    protected static ?string $model = Stock::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static ?string $navigationLabel = 'Stok';

    protected static ?string $modelLabel = 'Stok';

    protected static ?string $pluralModelLabel = 'Stok';

    protected static ?int $navigationSort = 4;

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->role === 'ADMIN';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('branch', fn($q) => $q->where('store_id', auth()->user()->store_id))
            ->with(['product', 'branch']);
    }

    public static function form(Schema $schema): Schema
    {
        $user = auth()->user();

        return $schema
            ->components([
                Section::make('Update Stok')
                    ->schema([
                        Select::make('product_id')
                            ->label('Produk')
                            ->options(
                                Product::where('store_id', $user->store_id)->pluck('name', 'id')
                            )
                            ->required()
                            ->searchable()
                            ->disabledOn('edit'),
                        Select::make('branch_id')
                            ->label('Cabang')
                            ->options(
                                Branch::where('store_id', $user->store_id)->pluck('name', 'id')
                            )
                            ->required()
                            ->searchable()
                            ->disabledOn('edit'),
                        TextInput::make('quantity')
                            ->label('Stok Saat Ini')
                            ->numeric()
                            ->readOnly()
                            ->helperText('Stok sekarang. Edit langsung untuk koreksi, atau gunakan "Tambah Stok".'),
                        TextInput::make('add_stock')
                            ->label('Tambah Stok')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->helperText('Isi jumlah yang ingin ditambahkan. Akan dijumlahkan ke stok saat ini.'),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('product.name')
                    ->label('Produk')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('branch.name')
                    ->label('Cabang')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('quantity')
                    ->label('Stok')
                    ->sortable()
                    ->badge()
                    ->color(fn (int $state): string => match (true) {
                        $state === 0 => 'danger',
                        $state < 10  => 'warning',
                        default      => 'success',
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('branch_id')
                    ->label('Cabang')
                    ->options(
                        fn () => Branch::where('store_id', auth()->user()->store_id)->pluck('name', 'id')
                    ),
                Tables\Filters\Filter::make('low_stock')
                    ->label('Stok Rendah (< 10)')
                    ->query(fn (Builder $query) => $query->where('quantity', '<', 10)),
            ])
            ->actions([
                \Filament\Actions\EditAction::make()->label('Update Stok'),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStocks::route('/'),
            'edit'  => Pages\EditStock::route('/{record}/edit'),
        ];
    }
}
