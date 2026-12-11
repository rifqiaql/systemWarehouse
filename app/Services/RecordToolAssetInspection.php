<?php

namespace App\Services;

use App\Models\ToolAsset;
use App\Models\ToolAssetInspection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordToolAssetInspection
{
    public function handle(ToolAsset $toolAsset, int $inspectorId, array $data): ToolAssetInspection
    {
        return DB::transaction(function () use ($toolAsset, $inspectorId, $data): ToolAssetInspection {
            $asset = ToolAsset::query()->lockForUpdate()->findOrFail($toolAsset->getKey());

            if ($asset->ownership_type !== 'owned'
                || ! $asset->current_warehouse_id
                || ! in_array($asset->current_status, ['available', 'maintenance'], true)) {
                throw ValidationException::withMessages([
                    'inspection' => 'Pemeriksaan gudang hanya dapat dicatat untuk aset milik perusahaan yang berada di gudang.',
                ]);
            }

            $newStatus = $data['new_status'] ?? null;
            if (! in_array($newStatus, ['available', 'maintenance', 'scrapped'], true)) {
                throw ValidationException::withMessages([
                    'new_status' => 'Pilih status hasil pemeriksaan yang valid.',
                ]);
            }

            $findings = trim((string) ($data['findings'] ?? ''));
            if ($findings === '') {
                throw ValidationException::withMessages([
                    'findings' => 'Catatan hasil pemeriksaan wajib diisi.',
                ]);
            }

            $inspection = ToolAssetInspection::query()->create([
                'tool_asset_id' => $asset->id,
                'warehouse_id' => $asset->current_warehouse_id,
                'inspector_user_id' => $inspectorId,
                'inspection_date' => $data['inspection_date'],
                'previous_status' => $asset->current_status,
                'new_status' => $newStatus,
                'previous_condition_note' => $asset->condition_note,
                'findings' => $findings,
            ]);

            $asset->update([
                'current_status' => $newStatus,
                'condition_note' => $newStatus === 'available' ? null : $findings,
            ]);

            return $inspection;
        });
    }
}
