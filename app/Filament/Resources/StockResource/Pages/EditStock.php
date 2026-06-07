<?php

namespace App\Filament\Resources\StockResource\Pages;

use App\Filament\Resources\StockResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditStock extends EditRecord
{
    protected static string $resource = StockResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $add = (int) ($data['add_stock'] ?? 0);
        unset($data['add_stock']);

        if ($add > 0) {
            $data['quantity'] = (int) ($data['quantity'] ?? 0) + $add;
        }

        return $data;
    }
}
