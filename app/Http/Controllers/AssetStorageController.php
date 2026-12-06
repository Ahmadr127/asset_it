<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\StorageDevice;
use Illuminate\Http\Request;

class AssetStorageController extends Controller
{
    public function store(Request $request, Asset $asset)
    {
        $asset->storageDevices()->create($this->validated($request));

        return back()->with('success', 'Media penyimpanan berhasil ditambahkan.');
    }

    public function update(Request $request, Asset $asset, StorageDevice $storage)
    {
        abort_unless($storage->asset_id === $asset->id, 404);

        $storage->update($this->validated($request));

        return back()->with('success', 'Media penyimpanan berhasil diperbarui.');
    }

    public function destroy(Asset $asset, StorageDevice $storage)
    {
        abort_unless($storage->asset_id === $asset->id, 404);

        $storage->update([
            'is_active' => false,
            'removed_at' => now()->toDateString(),
        ]);

        return back()->with('success', 'Media penyimpanan ditandai sudah dilepas.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'storage_type' => ['required', 'in:SSD,HDD,NVMe'],
            'interface' => ['nullable', 'string', 'max:20'],
            'brand' => ['nullable', 'string', 'max:80'],
            'model' => ['nullable', 'string', 'max:120'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'capacity_gb' => ['nullable', 'numeric', 'min:0'],
            'installed_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]) + ['is_active' => true];
    }
}
