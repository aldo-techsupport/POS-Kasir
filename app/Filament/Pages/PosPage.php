<?php

namespace App\Filament\Pages;

use App\Models\Product;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;

class PosPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected string $view = 'filament.pages.pos-page';

    protected static ?string $navigationLabel = 'Kasir (POS)';

    protected static ?string $title = 'Kasir';

    protected static ?int $navigationSort = 1;

    public function getHeading(): string
    {
        return '';
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->role === 'KASIR';
    }

    public function getViewData(): array
    {
        $user = auth()->user();

        if (!$user->branch_id) {
            return ['products' => collect(), 'noBranch' => true, 'user' => $user];
        }

        $products = Product::where('store_id', $user->store_id)
            ->orderBy('name')
            ->with(['stocks' => fn($q) => $q->where('branch_id', $user->branch_id)])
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
