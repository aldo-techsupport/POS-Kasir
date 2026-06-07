<?php

namespace App\Filament\Pages;

use App\Models\Product;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;

class PriceCheckPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedMagnifyingGlass;

    protected string $view = 'filament.pages.price-check';

    protected static ?string $navigationLabel = 'Cek Harga';

    protected static ?string $title = 'Cek Harga Barang';

    protected static ?int $navigationSort = 1;

    public static function shouldRegisterNavigation(): bool
    {
        return in_array(auth()->user()?->role, ['CEKHARGA', 'ADMIN']);
    }

    public static function canAccess(): bool
    {
        return in_array(auth()->user()?->role, ['CEKHARGA', 'ADMIN']);
    }

    public function getViewData(): array
    {
        $user = auth()->user();

        $products = Product::where('store_id', $user->store_id)
            ->orderBy('name')
            ->with(['stocks' => fn($q) => $user->branch_id ? $q->where('branch_id', $user->branch_id) : $q])
            ->get()
            ->map(fn($p) => [
                'id'    => $p->id,
                'name'  => $p->name,
                'sku'   => $p->sku,
                'price' => $p->price,
                'stock' => $p->stocks->first()?->quantity ?? 0,
                'image' => $p->image ? Storage::url($p->image) : null,
            ]);

        return compact('products', 'user');
    }
}
