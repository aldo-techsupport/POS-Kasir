<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AccountResource\Pages;
use App\Models\Branch;
use App\Models\Store;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;

class AccountResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $navigationLabel = 'Kelola Akun';

    protected static ?string $modelLabel = 'Akun';

    protected static ?string $pluralModelLabel = 'Semua Akun';

    protected static string|\UnitEnum|null $navigationGroup = 'Manajemen Toko';

    protected static ?int $navigationSort = 3;

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->role === 'SUPERADMIN';
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->role === 'SUPERADMIN';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data Akun')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(User::class, 'email', ignoreRecord: true),
                        TextInput::make('password')
                            ->label('Password')
                            ->password()
                            ->revealable()
                            ->dehydrateStateUsing(fn ($state) => Hash::make($state))
                            ->dehydrated(fn ($state) => filled($state))
                            ->required(fn (string $context): bool => $context === 'create')
                            ->minLength(6),
                        Select::make('role')
                            ->label('Role')
                            ->options([
                                'SUPERADMIN' => 'Superadmin',
                                'ADMIN'      => 'Admin',
                                'KASIR'      => 'Kasir',
                                'CEKHARGA'   => 'Cek Harga',
                            ])
                            ->required()
                            ->live()
                            ->default('KASIR'),
                        Select::make('store_id')
                            ->label('Toko')
                            ->options(Store::pluck('name', 'id'))
                            ->searchable()
                            ->nullable()
                            ->live()
                            ->visible(fn ($get) => in_array($get('role'), ['ADMIN', 'KASIR', 'CEKHARGA'])),
                        Select::make('branch_id')
                            ->label('Cabang')
                            ->options(fn ($get) =>
                                $get('store_id')
                                    ? Branch::where('store_id', $get('store_id'))->pluck('name', 'id')
                                    : []
                            )
                            ->searchable()
                            ->nullable()
                            ->visible(fn ($get) => in_array($get('role'), ['KASIR', 'CEKHARGA'])),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->searchable(),
                Tables\Columns\TextColumn::make('role')
                    ->label('Role')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'SUPERADMIN' => 'danger',
                        'ADMIN'      => 'warning',
                        'KASIR'      => 'success',
                        'CEKHARGA'   => 'info',
                        default      => 'gray',
                    }),
                Tables\Columns\TextColumn::make('store.name')
                    ->label('Toko')
                    ->placeholder('—')
                    ->sortable(),
                Tables\Columns\TextColumn::make('branch.name')
                    ->label('Cabang')
                    ->placeholder('—')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('role')
                    ->label('Role')
                    ->options([
                        'SUPERADMIN' => 'Superadmin',
                        'ADMIN'      => 'Admin',
                        'KASIR'      => 'Kasir',
                    ]),
                SelectFilter::make('store_id')
                    ->label('Toko')
                    ->options(Store::pluck('name', 'id'))
                    ->searchable(),
            ])
            ->actions([
                \Filament\Actions\EditAction::make(),
                \Filament\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                \Filament\Actions\BulkActionGroup::make([
                    \Filament\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListAccounts::route('/'),
            'create' => Pages\CreateAccount::route('/create'),
            'edit'   => Pages\EditAccount::route('/{record}/edit'),
        ];
    }
}
