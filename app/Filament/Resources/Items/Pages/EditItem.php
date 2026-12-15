<?php

namespace App\Filament\Resources\Items\Pages;

use App\Filament\Resources\Items\ItemResource;
use App\Models\Item;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EditItem extends EditRecord
{
    protected static string $resource = ItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->visible(fn (Item $record): bool => ! $record->hasOperationalRecords()),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var Item $item */
        $item = $this->record;
        if ($item->item_code !== ($data['item_code'] ?? $item->item_code) && $item->hasOperationalRecords()) {
            throw ValidationException::withMessages([
                'item_code' => 'Kode SP tidak dapat diubah setelah item digunakan dalam stok atau transaksi.',
            ]);
        }
        if ($item->type !== ($data['type'] ?? $item->type) && $item->hasOperationalRecords()) {
            throw ValidationException::withMessages([
                'type' => 'Tipe item tidak dapat diubah setelah item digunakan dalam stok atau transaksi.',
            ]);
        }

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data): Model {
            $item = Item::query()->lockForUpdate()->findOrFail($record->getKey());
            if ($item->item_code !== ($data['item_code'] ?? $item->item_code) && $item->hasOperationalRecords()) {
                throw ValidationException::withMessages([
                    'item_code' => 'Kode SP tidak dapat diubah setelah item digunakan dalam stok atau transaksi.',
                ]);
            }
            if ($item->type !== ($data['type'] ?? $item->type) && $item->hasOperationalRecords()) {
                throw ValidationException::withMessages([
                    'type' => 'Tipe item tidak dapat diubah setelah item digunakan dalam stok atau transaksi.',
                ]);
            }

            $item->update($data);

            return $item;
        });
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
