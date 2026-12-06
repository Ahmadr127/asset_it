<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use App\Models\Asset;
use App\Models\DeviceType;
use App\Models\Location;
use App\Models\MaintenanceSchedule;
use App\Models\OrganizationType;
use App\Models\OrganizationUnit;
use Illuminate\Database\Seeder;

class PmDemoSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['setting_key' => 'institution_name', 'setting_value' => 'RS Contoh Sejahtera', 'description' => 'Nama instansi pada laporan'],
            ['setting_key' => 'due_soon_days', 'setting_value' => '14', 'description' => 'Jumlah hari sebelum jatuh tempo dianggap mendekati'],
            ['setting_key' => 'approval_mode', 'setting_value' => 'KRITIS', 'description' => 'SEMUA | KRITIS | TIDAK'],
            ['setting_key' => 'auto_follow_up', 'setting_value' => '1', 'description' => 'Buat tindak lanjut otomatis saat kondisi Perhatian/Kritis'],
            ['setting_key' => 'significant_drop_percent', 'setting_value' => '15', 'description' => 'Ambang penurunan signifikan antar maintenance'],
            ['setting_key' => 'interval_warning_days', 'setting_value' => '75', 'description' => 'Interval diperpendek bila kondisi Perhatian'],
            ['setting_key' => 'interval_critical_days', 'setting_value' => '45', 'description' => 'Interval diperpendek bila kondisi Kritis'],
        ];

        foreach ($settings as $setting) {
            AppSetting::updateOrCreate(['setting_key' => $setting['setting_key']], $setting);
        }

        // Seeder ini idempoten (semua updateOrCreate) sehingga aman dijalankan
        // berulang; tidak ada early-return agar aset demo baru ikut dibuat.

        $departemenType = OrganizationType::updateOrCreate(
            ['name' => 'departemen'],
            ['display_name' => 'Departemen', 'level' => 1, 'description' => 'Departemen organisasi']
        );
        $unitType = OrganizationType::updateOrCreate(
            ['name' => 'unit-kerja'],
            ['display_name' => 'Unit Kerja', 'level' => 2, 'description' => 'Unit kerja di bawah departemen']
        );

        $it = OrganizationUnit::updateOrCreate(
            ['code' => 'DEP-IT'],
            ['name' => 'Teknologi Informasi', 'type_id' => $departemenType->id, 'is_active' => true]
        );

        $units = [
            ['code' => 'UNIT-IT-SUP', 'name' => 'IT Support', 'parent_id' => $it->id],
            ['code' => 'UNIT-IT-INFRA', 'name' => 'Infrastruktur IT', 'parent_id' => $it->id],
            ['code' => 'UNIT-KEU', 'name' => 'Keuangan', 'parent_id' => null],
            ['code' => 'UNIT-UMUM', 'name' => 'Umum', 'parent_id' => null],
        ];

        foreach ($units as $unit) {
            OrganizationUnit::updateOrCreate(
                ['code' => $unit['code']],
                ['name' => $unit['name'], 'type_id' => $unitType->id, 'parent_id' => $unit['parent_id'], 'is_active' => true]
            );
        }

        $locations = [
            ['name' => 'Gedung A', 'building' => 'A', 'floor' => '1', 'room' => 'Ruang IT'],
            ['name' => 'Gedung A', 'building' => 'A', 'floor' => '2', 'room' => 'Ruang Keuangan'],
            ['name' => 'Gedung B', 'building' => 'B', 'floor' => '1', 'room' => 'Ruang Umum'],
        ];

        foreach ($locations as $location) {
            Location::updateOrCreate(
                ['name' => $location['name'], 'building' => $location['building'], 'floor' => $location['floor'], 'room' => $location['room']],
                $location + ['is_active' => true]
            );
        }

        $location = Location::first();
        $unit = OrganizationUnit::where('code', 'UNIT-IT-SUP')->first();

        // PIC kini merujuk ke db_user.users (lintas database); snapshot nama/NIP/unit disimpan pada aset.
        $picName = 'Budi Santoso';
        $picNip = '198701012010011001';
        $unitName = $unit?->name;

        $desktop = DeviceType::where('code', 'desktop-pc')->first();
        $laptop = DeviceType::where('code', 'laptop')->first();
        $printerType = DeviceType::where('code', 'printer')->first();
        $upsType = DeviceType::where('code', 'ups')->first();

        $assets = [
            [
                'asset_code' => 'PC-IT-001',
                'asset_name' => 'PC Staf IT Support',
                'hostname' => 'PC-IT-001',
                'device_type_id' => $desktop->id,
                'brand' => 'Lenovo',
                'model' => 'ThinkCentre M720',
                'processor' => 'Intel Core i5-9400',
                'ram_gb' => 16,
                'storage_summary' => 'SSD 512 GB',
                'operating_system' => 'Windows 11 Pro',
                'location_id' => $location?->id,
                'pic_name' => $picName, 'pic_nip' => $picNip, 'unit_name' => $unitName,
                'current_organization_unit_id' => $unit?->id,
                'current_location_id' => $location?->id,
                'asset_status' => 'Aktif',
                'physical_condition' => 'Baik',
                'warranty_status' => 'Aktif',
                'next_maintenance_date' => now()->addDays(20)->toDateString(),
            ],
            [
                'asset_code' => 'LPT-IT-001',
                'asset_name' => 'Laptop Staf IT Support',
                'hostname' => 'LPT-IT-001',
                'device_type_id' => $laptop?->id,
                'has_battery' => true,
                'brand' => 'Lenovo',
                'model' => 'ThinkPad E14 Gen 4',
                'processor' => 'Intel Core i5-1235U',
                'ram_gb' => 16,
                'storage_summary' => 'SSD NVMe 512 GB',
                'operating_system' => 'Windows 11 Pro',
                'location_id' => $location?->id,
                'pic_name' => $picName, 'pic_nip' => $picNip, 'unit_name' => $unitName,
                'current_organization_unit_id' => $unit?->id,
                'current_location_id' => $location?->id,
                'asset_status' => 'Aktif',
                'physical_condition' => 'Baik',
                'warranty_status' => 'Aktif',
                'next_maintenance_date' => now()->addDays(30)->toDateString(),
            ],
            [
                'asset_code' => 'PRN-A-001',
                'asset_name' => 'Printer Epson L3110 Ruang IT',
                'device_type_id' => $printerType->id,
                'brand' => 'Epson',
                'model' => 'L3110',
                'serial_number' => 'EPS-L3110-001',
                'location_id' => $location?->id,
                'current_organization_unit_id' => $unit?->id,
                'current_location_id' => $location?->id,
                'asset_status' => 'Aktif',
                'physical_condition' => 'Baik',
                'next_maintenance_date' => now()->addDays(45)->toDateString(),
            ],
            [
                'asset_code' => 'UPS-B-001',
                'asset_name' => 'UPS APC Back-UPS 1200VA',
                'device_type_id' => $upsType->id,
                'brand' => 'APC',
                'model' => 'Back-UPS 1200VA',
                'serial_number' => 'APC-1200-001',
                'location_id' => $location?->id,
                'current_organization_unit_id' => $unit?->id,
                'current_location_id' => $location?->id,
                'asset_status' => 'Aktif',
                'physical_condition' => 'Baik',
                'next_maintenance_date' => now()->addDays(60)->toDateString(),
            ],
        ];

        foreach ($assets as $asset) {
            $created = Asset::updateOrCreate(['asset_code' => $asset['asset_code']], $asset);
            MaintenanceSchedule::updateOrCreate(
                ['asset_id' => $created->id, 'scheduled_date' => $created->next_maintenance_date, 'status' => 'Terjadwal'],
                ['interval_type' => 'Triwulanan', 'source' => 'GENERATE']
            );
        }
    }
}
