<?php

namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Resources\ProductResource;
use App\Models\Branch;
use App\Models\Stock;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['store_id'] = auth()->user()->store_id;
        return $data;
    }

    protected function afterCreate(): void
    {
        $user = auth()->user();
        $branches = Branch::where('store_id', $user->store_id)->pluck('id');

        $stockRows = $branches->map(fn($bid) => [
            'id'         => Str::ulid()->toBase32(),
            'product_id' => $this->record->id,
            'branch_id'  => $bid,
            'quantity'   => 0,
        ])->toArray();

        if (!empty($stockRows)) {
            Stock::insert($stockRows);
        }
    }
}
