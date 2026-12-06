<?php

namespace App\Http\Controllers;

use App\Models\DeviceType;
use Illuminate\Http\Request;

class DeviceTypeController extends Controller
{
    public const CATEGORIES = [
        'pc' => 'PC / Laptop',
        'printer' => 'Printer',
        'ups' => 'UPS',
        'scanner' => 'Scanner',
        'monitor' => 'Monitor',
        'network' => 'Jaringan',
        'other' => 'Lainnya',
    ];

    public function index()
    {
        $types = DeviceType::withCount(['assets', 'fieldGroups'])
            ->orderBy('sort_order')->orderBy('name')->get();

        return view('device-types.index', compact('types'));
    }

    public function create()
    {
        return view('device-types.create', ['categories' => self::CATEGORIES]);
    }

    public function store(Request $request)
    {
        DeviceType::create($this->validated($request));

        return redirect()->route('device-types.index')->with('success', 'Jenis perangkat berhasil ditambahkan.');
    }

    public function edit(DeviceType $deviceType)
    {
        return view('device-types.edit', ['deviceType' => $deviceType, 'categories' => self::CATEGORIES]);
    }

    public function update(Request $request, DeviceType $deviceType)
    {
        $deviceType->update($this->validated($request));

        return redirect()->route('device-types.index')->with('success', 'Jenis perangkat berhasil diperbarui.');
    }

    public function destroy(DeviceType $deviceType)
    {
        if ($deviceType->assets()->exists()) {
            return back()->with('error', 'Jenis perangkat tidak dapat dihapus karena masih dipakai aset.');
        }

        $deviceType->delete();

        return redirect()->route('device-types.index')->with('success', 'Jenis perangkat berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'alpha_dash', 'unique:device_types,code'.($request->route('device_type') ? ','.$request->route('device_type')->id : '')],
            'name' => ['required', 'string', 'max:80'],
            'category' => ['required', 'in:'.implode(',', array_keys(self::CATEGORIES))],
            'icon' => ['nullable', 'string', 'max:60'],
            'has_battery' => ['nullable', 'boolean'],
            'maintenance_interval_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'interval_type' => ['required', 'in:Mingguan,Bulanan,Triwulanan,Semesteran,Tahunan,Kustom'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['has_battery'] = $request->boolean('has_battery');
        $data['is_active'] = $request->boolean('is_active', true);
        $data['sort_order'] = $request->integer('sort_order');

        return $data;
    }
}
