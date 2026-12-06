<?php

namespace Database\Seeders;

use App\Models\DeviceType;
use App\Models\FieldDefinition;
use App\Models\FieldGroup;
use App\Models\HardwareThreshold;
use App\Models\MaintenanceChecklistDefinition;
use Illuminate\Database\Seeder;

class PmTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['code' => 'desktop-pc', 'name' => 'Desktop PC', 'category' => 'pc', 'icon' => 'bi-pc-display', 'has_battery' => false, 'maintenance_interval_days' => 90, 'interval_type' => 'Triwulanan', 'sort_order' => 1],
            ['code' => 'laptop', 'name' => 'Laptop', 'category' => 'pc', 'icon' => 'bi-laptop', 'has_battery' => true, 'maintenance_interval_days' => 90, 'interval_type' => 'Triwulanan', 'sort_order' => 2],
            ['code' => 'workstation', 'name' => 'Workstation', 'category' => 'pc', 'icon' => 'bi-pc-display-horizontal', 'has_battery' => false, 'maintenance_interval_days' => 90, 'interval_type' => 'Triwulanan', 'sort_order' => 3],
            ['code' => 'printer', 'name' => 'Printer', 'category' => 'printer', 'icon' => 'bi-printer', 'has_battery' => false, 'maintenance_interval_days' => 90, 'interval_type' => 'Triwulanan', 'sort_order' => 4],
            ['code' => 'ups', 'name' => 'UPS', 'category' => 'ups', 'icon' => 'bi-battery-charging', 'has_battery' => true, 'maintenance_interval_days' => 180, 'interval_type' => 'Semesteran', 'sort_order' => 5],
            ['code' => 'scanner', 'name' => 'Scanner', 'category' => 'scanner', 'icon' => 'bi-file-earmark-image', 'has_battery' => false, 'maintenance_interval_days' => 180, 'interval_type' => 'Semesteran', 'sort_order' => 6],
            ['code' => 'other', 'name' => 'Perangkat Lain', 'category' => 'other', 'icon' => 'bi-hdd-stack', 'has_battery' => false, 'maintenance_interval_days' => 180, 'interval_type' => 'Semesteran', 'sort_order' => 99],
        ];

        foreach ($types as $type) {
            DeviceType::updateOrCreate(['code' => $type['code']], $type + ['is_active' => true]);
        }

        $this->assetTemplates();
        $this->maintenanceTemplates();
        $this->checklists();
        $this->thresholds();
    }

    private function group(array $attributes, array $fields): FieldGroup
    {
        $group = FieldGroup::updateOrCreate(
            [
                'scope' => $attributes['scope'],
                'code' => $attributes['code'],
                'category' => $attributes['category'] ?? null,
            ],
            $attributes + ['is_active' => true]
        );

        foreach (array_values($fields) as $index => $field) {
            FieldDefinition::updateOrCreate(
                ['group_id' => $group->id, 'code' => $field['code']],
                $field + ['sort_order' => ($index + 1) * 10, 'is_active' => true]
            );
        }

        return $group;
    }

    private function assetTemplates(): void
    {
        $this->group([
            'scope' => 'asset', 'category' => 'pc', 'code' => 'pc_specs',
            'name' => 'Spesifikasi PC', 'icon' => 'bi-cpu', 'max_rows' => 1, 'sort_order' => 10,
        ], [
            ['code' => 'os_edition', 'label' => 'Edisi OS', 'input_type' => 'text', 'help_text' => 'Contoh: Windows 11 Pro 23H2'],
            ['code' => 'office_version', 'label' => 'Versi Office', 'input_type' => 'text'],
            ['code' => 'antivirus', 'label' => 'Antivirus', 'input_type' => 'text'],
            ['code' => 'ups_attached', 'label' => 'Menggunakan UPS', 'input_type' => 'boolean'],
        ]);

        $this->group([
            'scope' => 'asset', 'category' => 'printer', 'code' => 'printer_specs',
            'name' => 'Spesifikasi Printer', 'icon' => 'bi-printer', 'max_rows' => 1, 'sort_order' => 10,
        ], [
            ['code' => 'printer_technology', 'label' => 'Teknologi', 'input_type' => 'select', 'options' => ['Laser', 'Inkjet', 'Dot Matrix', 'Thermal']],
            ['code' => 'color_support', 'label' => 'Mendukung Warna', 'input_type' => 'boolean'],
            ['code' => 'ppm', 'label' => 'Kecepatan Cetak', 'input_type' => 'number', 'unit' => 'ppm', 'min' => 0],
            ['code' => 'duplex', 'label' => 'Duplex Otomatis', 'input_type' => 'boolean'],
            ['code' => 'connectivity', 'label' => 'Konektivitas', 'input_type' => 'select', 'options' => ['USB', 'LAN', 'WiFi', 'USB + LAN', 'USB + WiFi', 'LAN + WiFi']],
            ['code' => 'max_paper_size', 'label' => 'Ukuran Kertas Maksimal', 'input_type' => 'select', 'options' => ['A4', 'A3', 'F4', 'Letter']],
        ]);

        $this->group([
            'scope' => 'asset', 'category' => 'ups', 'code' => 'ups_specs',
            'name' => 'Spesifikasi UPS', 'icon' => 'bi-battery-charging', 'max_rows' => 1, 'sort_order' => 10,
        ], [
            ['code' => 'capacity_va', 'label' => 'Kapasitas', 'input_type' => 'number', 'unit' => 'VA', 'min' => 0],
            ['code' => 'capacity_watt', 'label' => 'Daya', 'input_type' => 'number', 'unit' => 'W', 'min' => 0],
            ['code' => 'battery_count', 'label' => 'Jumlah Baterai', 'input_type' => 'number', 'min' => 0],
            ['code' => 'battery_type', 'label' => 'Tipe Baterai', 'input_type' => 'text', 'help_text' => 'Contoh: 12V 9Ah'],
            ['code' => 'outlet_count', 'label' => 'Jumlah Stop Kontak', 'input_type' => 'number', 'min' => 0],
        ]);

        $this->group([
            'scope' => 'asset', 'category' => 'scanner', 'code' => 'scanner_specs',
            'name' => 'Spesifikasi Scanner', 'icon' => 'bi-file-earmark-image', 'max_rows' => 1, 'sort_order' => 10,
        ], [
            ['code' => 'scanner_type', 'label' => 'Tipe Scanner', 'input_type' => 'select', 'options' => ['Flatbed', 'ADF', 'Flatbed + ADF', 'Handheld']],
            ['code' => 'adf', 'label' => 'Memiliki ADF', 'input_type' => 'boolean'],
            ['code' => 'scan_speed_ppm', 'label' => 'Kecepatan Scan', 'input_type' => 'number', 'unit' => 'ppm', 'min' => 0],
            ['code' => 'max_resolution_dpi', 'label' => 'Resolusi Maksimal', 'input_type' => 'number', 'unit' => 'dpi', 'min' => 0],
        ]);

        $this->group([
            'scope' => 'asset', 'category' => 'other', 'code' => 'other_specs',
            'name' => 'Spesifikasi Tambahan', 'icon' => 'bi-hdd-stack', 'max_rows' => 1, 'sort_order' => 10,
        ], [
            ['code' => 'specification', 'label' => 'Spesifikasi', 'input_type' => 'textarea'],
        ]);
    }

    private function maintenanceTemplates(): void
    {
        // PC / Laptop / Workstation
        $this->group([
            'scope' => 'maintenance', 'category' => 'pc', 'code' => 'cpu',
            'name' => 'Pemeriksaan CPU', 'icon' => 'bi-cpu', 'max_rows' => 1, 'sort_order' => 10,
        ], [
            ['code' => 'cpu_temp_c', 'label' => 'Suhu CPU', 'input_type' => 'temperature', 'unit' => '°C', 'min' => 0, 'max' => 150, 'is_evaluable' => true, 'threshold_code' => 'cpu_temp_c', 'evaluation_parameter' => 'cpu_temp_c'],
            ['code' => 'cpu_load_percent', 'label' => 'Beban CPU', 'input_type' => 'percent', 'unit' => '%', 'min' => 0, 'max' => 100, 'is_evaluable' => true, 'threshold_code' => 'cpu_load_percent', 'evaluation_parameter' => 'cpu_load_percent'],
            ['code' => 'measurement_tool', 'label' => 'Alat Ukur', 'input_type' => 'text', 'help_text' => 'Contoh: HWMonitor, Core Temp'],
            ['code' => 'cpu_notes', 'label' => 'Catatan CPU', 'input_type' => 'textarea'],
        ]);

        $this->group([
            'scope' => 'maintenance', 'category' => 'pc', 'code' => 'storage',
            'name' => 'Media Penyimpanan', 'icon' => 'bi-device-hdd', 'is_repeatable' => true,
            'min_rows' => 0, 'max_rows' => 4, 'sort_order' => 20,
        ], [
            ['code' => 'storage_type', 'label' => 'Tipe', 'input_type' => 'select', 'options' => ['SSD', 'HDD', 'NVMe']],
            ['code' => 'interface', 'label' => 'Antarmuka', 'input_type' => 'select', 'options' => ['SATA', 'NVMe', 'M.2 SATA', 'IDE', 'USB']],
            ['code' => 'brand', 'label' => 'Merek', 'input_type' => 'text'],
            ['code' => 'model', 'label' => 'Model', 'input_type' => 'text'],
            ['code' => 'capacity_gb', 'label' => 'Kapasitas', 'input_type' => 'number', 'unit' => 'GB', 'min' => 0],
            ['code' => 'temperature_c', 'label' => 'Suhu', 'input_type' => 'temperature', 'unit' => '°C', 'min' => 0, 'max' => 120, 'is_evaluable' => true, 'threshold_code' => 'storage_temp_c', 'evaluation_parameter' => 'storage_temp_c'],
            ['code' => 'health_percent', 'label' => 'Health', 'input_type' => 'percent', 'unit' => '%', 'min' => 0, 'max' => 100, 'is_evaluable' => true, 'threshold_code' => 'storage_health_percent', 'evaluation_parameter' => 'storage_health_percent'],
            ['code' => 'used_percent', 'label' => 'Terpakai', 'input_type' => 'percent', 'unit' => '%', 'min' => 0, 'max' => 100, 'is_evaluable' => true, 'threshold_code' => 'storage_used_percent', 'evaluation_parameter' => 'storage_used_percent'],
            ['code' => 'smart_status', 'label' => 'Status SMART', 'input_type' => 'select', 'options' => ['Baik', 'Perhatian', 'Kritis', 'Tidak Tersedia']],
            ['code' => 'measurement_tool', 'label' => 'Alat Ukur', 'input_type' => 'text'],
        ]);

        $this->group([
            'scope' => 'maintenance', 'category' => 'pc', 'code' => 'battery',
            'name' => 'Baterai Laptop', 'icon' => 'bi-battery-half', 'max_rows' => 1, 'sort_order' => 30,
            'condition' => ['asset_field' => 'has_battery', 'equals' => true],
        ], [
            ['code' => 'battery_health_percent', 'label' => 'Battery Health', 'input_type' => 'percent', 'unit' => '%', 'min' => 0, 'max' => 100, 'is_evaluable' => true, 'threshold_code' => 'battery_health_percent', 'evaluation_parameter' => 'battery_health_percent'],
            ['code' => 'design_capacity_mwh', 'label' => 'Design Capacity', 'input_type' => 'number', 'unit' => 'mWh', 'min' => 0],
            ['code' => 'full_capacity_mwh', 'label' => 'Full Charge Capacity', 'input_type' => 'number', 'unit' => 'mWh', 'min' => 0],
            ['code' => 'cycle_count', 'label' => 'Cycle Count', 'input_type' => 'number', 'min' => 0],
            ['code' => 'battery_status', 'label' => 'Status Baterai', 'input_type' => 'select', 'options' => ['Baik', 'Perhatian', 'Kritis', 'Perlu Penggantian']],
        ]);

        // Printer
        $this->group([
            'scope' => 'maintenance', 'category' => 'printer', 'code' => 'printer',
            'name' => 'Pemeriksaan Printer', 'icon' => 'bi-printer', 'max_rows' => 1, 'sort_order' => 10,
        ], [
            ['code' => 'print_count', 'label' => 'Total Cetak', 'input_type' => 'number', 'unit' => 'lembar', 'min' => 0],
            ['code' => 'toner_level_percent', 'label' => 'Level Toner / Tinta', 'input_type' => 'percent', 'unit' => '%', 'min' => 0, 'max' => 100, 'is_evaluable' => true, 'threshold_code' => 'toner_level_percent', 'evaluation_parameter' => 'toner_level_percent'],
            ['code' => 'drum_life_percent', 'label' => 'Sisa Umur Drum', 'input_type' => 'percent', 'unit' => '%', 'min' => 0, 'max' => 100, 'is_evaluable' => true, 'threshold_code' => 'drum_life_percent', 'evaluation_parameter' => 'drum_life_percent'],
            ['code' => 'fuser_temperature_c', 'label' => 'Suhu Fuser', 'input_type' => 'temperature', 'unit' => '°C', 'min' => 0, 'max' => 300],
            ['code' => 'paper_jam_count', 'label' => 'Jumlah Paper Jam', 'input_type' => 'number', 'min' => 0],
            ['code' => 'test_print', 'label' => 'Hasil Test Print', 'input_type' => 'select', 'options' => ['Baik', 'Perhatian', 'Kritis', 'Gagal']],
        ]);

        $this->group([
            'scope' => 'maintenance', 'category' => 'printer', 'code' => 'printer_consumable',
            'name' => 'Consumable Printer', 'icon' => 'bi-droplet', 'is_repeatable' => true,
            'min_rows' => 0, 'max_rows' => 4, 'sort_order' => 20,
        ], [
            ['code' => 'consumable_type', 'label' => 'Jenis', 'input_type' => 'select', 'options' => ['Toner', 'Ink', 'Drum', 'Ribbon', 'Waste Toner']],
            ['code' => 'level_percent', 'label' => 'Level', 'input_type' => 'percent', 'unit' => '%', 'min' => 0, 'max' => 100, 'is_evaluable' => true, 'threshold_code' => 'toner_level_percent', 'evaluation_parameter' => 'toner_level_percent'],
            ['code' => 'replaced_at', 'label' => 'Tanggal Ganti Terakhir', 'input_type' => 'date'],
            ['code' => 'notes', 'label' => 'Catatan', 'input_type' => 'text'],
        ]);

        // UPS
        $this->group([
            'scope' => 'maintenance', 'category' => 'ups', 'code' => 'ups',
            'name' => 'Pemeriksaan UPS', 'icon' => 'bi-battery-charging', 'max_rows' => 1, 'sort_order' => 10,
        ], [
            ['code' => 'load_percent', 'label' => 'Beban UPS', 'input_type' => 'percent', 'unit' => '%', 'min' => 0, 'max' => 150, 'is_evaluable' => true, 'threshold_code' => 'ups_load_percent', 'evaluation_parameter' => 'ups_load_percent'],
            ['code' => 'input_voltage', 'label' => 'Tegangan Input', 'input_type' => 'number', 'unit' => 'V', 'min' => 0],
            ['code' => 'output_voltage', 'label' => 'Tegangan Output', 'input_type' => 'number', 'unit' => 'V', 'min' => 0],
            ['code' => 'battery_capacity_percent', 'label' => 'Kapasitas Baterai', 'input_type' => 'percent', 'unit' => '%', 'min' => 0, 'max' => 100, 'is_evaluable' => true, 'threshold_code' => 'ups_battery_capacity_percent', 'evaluation_parameter' => 'ups_battery_capacity_percent'],
            ['code' => 'runtime_minutes', 'label' => 'Runtime Baterai', 'input_type' => 'number', 'unit' => 'menit', 'min' => 0],
            ['code' => 'battery_age_months', 'label' => 'Umur Baterai', 'input_type' => 'number', 'unit' => 'bulan', 'min' => 0],
            ['code' => 'test_battery', 'label' => 'Hasil Test Baterai', 'input_type' => 'select', 'options' => ['Baik', 'Perhatian', 'Kritis', 'Gagal']],
        ]);

        // Scanner
        $this->group([
            'scope' => 'maintenance', 'category' => 'scanner', 'code' => 'scanner',
            'name' => 'Pemeriksaan Scanner', 'icon' => 'bi-file-earmark-image', 'max_rows' => 1, 'sort_order' => 10,
        ], [
            ['code' => 'scan_count', 'label' => 'Total Scan', 'input_type' => 'number', 'unit' => 'lembar', 'min' => 0],
            ['code' => 'lamp_hours', 'label' => 'Jam Pemakaian Lampu', 'input_type' => 'number', 'unit' => 'jam', 'min' => 0],
            ['code' => 'roller_life_percent', 'label' => 'Sisa Umur Roller', 'input_type' => 'percent', 'unit' => '%', 'min' => 0, 'max' => 100, 'is_evaluable' => true, 'threshold_code' => 'roller_life_percent', 'evaluation_parameter' => 'roller_life_percent'],
            ['code' => 'glass_condition', 'label' => 'Kondisi Kaca', 'input_type' => 'select', 'options' => ['Bersih', 'Berdebu', 'Baret', 'Pecah']],
            ['code' => 'test_scan', 'label' => 'Hasil Test Scan', 'input_type' => 'select', 'options' => ['Baik', 'Perhatian', 'Kritis', 'Gagal']],
        ]);
    }

    private function checklists(): void
    {
        $items = [
            'pc' => [
                ['bersihkan_interior', 'Bersihkan debu bagian dalam casing'],
                ['cek_fan', 'Periksa dan bersihkan fan / heatsink'],
                ['thermal_paste', 'Periksa kondisi thermal paste'],
                ['cek_kabel', 'Periksa kabel power dan data'],
                ['keyboard_mouse', 'Bersihkan keyboard dan mouse'],
                ['update_os', 'Periksa update sistem operasi'],
                ['antivirus', 'Periksa status antivirus'],
                ['backup', 'Pastikan backup data berjalan'],
            ],
            'printer' => [
                ['bersihkan_head', 'Bersihkan print head / roller'],
                ['paper_path', 'Periksa jalur kertas dan paper jam'],
                ['kalibrasi', 'Lakukan kalibrasi printer'],
                ['test_print', 'Lakukan test print'],
                ['cek_toner', 'Periksa level toner / tinta'],
            ],
            'ups' => [
                ['test_battery', 'Lakukan test baterai UPS'],
                ['cek_konektor', 'Periksa konektor dan kabel'],
                ['bersihkan_debu', 'Bersihkan debu pada ventilasi'],
                ['cek_alarm', 'Periksa alarm dan indikator'],
            ],
            'scanner' => [
                ['bersihkan_kaca', 'Bersihkan kaca scanner'],
                ['bersihkan_roller', 'Bersihkan roller ADF'],
                ['kalibrasi', 'Lakukan kalibrasi scanner'],
                ['test_scan', 'Lakukan test scan'],
            ],
            'other' => [
                ['inspeksi_visual', 'Inspeksi visual kondisi perangkat'],
                ['bersihkan', 'Bersihkan perangkat'],
                ['test_fungsi', 'Test fungsi utama perangkat'],
            ],
        ];

        foreach ($items as $category => $list) {
            foreach ($list as $index => $item) {
                MaintenanceChecklistDefinition::updateOrCreate(
                    ['category' => $category, 'code' => $item[0]],
                    ['name' => $item[1], 'sort_order' => ($index + 1) * 10, 'is_active' => true]
                );
            }
        }
    }

    private function thresholds(): void
    {
        $thresholds = [
            // PC
            ['threshold_code' => 'cpu_temp_c', 'category' => 'pc', 'warning_value' => 75, 'critical_value' => 90, 'direction' => 'ABOVE', 'reference' => 'Suhu CPU normal < 75°C'],
            ['threshold_code' => 'cpu_load_percent', 'category' => 'pc', 'warning_value' => 80, 'critical_value' => 95, 'direction' => 'ABOVE', 'reference' => 'Beban CPU tinggi'],
            ['threshold_code' => 'storage_temp_c', 'category' => 'pc', 'warning_value' => 55, 'critical_value' => 65, 'direction' => 'ABOVE', 'reference' => 'Suhu storage normal < 55°C'],
            ['threshold_code' => 'storage_health_percent', 'category' => 'pc', 'warning_value' => 60, 'critical_value' => 30, 'direction' => 'BELOW', 'reference' => 'Health storage menurun'],
            ['threshold_code' => 'storage_used_percent', 'category' => 'pc', 'warning_value' => 85, 'critical_value' => 95, 'direction' => 'ABOVE', 'reference' => 'Kapasitas hampir penuh'],
            ['threshold_code' => 'battery_health_percent', 'category' => 'pc', 'warning_value' => 70, 'critical_value' => 50, 'direction' => 'BELOW', 'reference' => 'Kesehatan baterai menurun'],
            // Printer
            ['threshold_code' => 'toner_level_percent', 'category' => 'printer', 'warning_value' => 20, 'critical_value' => 10, 'direction' => 'BELOW', 'reference' => 'Toner hampir habis'],
            ['threshold_code' => 'drum_life_percent', 'category' => 'printer', 'warning_value' => 20, 'critical_value' => 10, 'direction' => 'BELOW', 'reference' => 'Umur drum hampir habis'],
            // UPS
            ['threshold_code' => 'ups_load_percent', 'category' => 'ups', 'warning_value' => 80, 'critical_value' => 95, 'direction' => 'ABOVE', 'reference' => 'Beban UPS terlalu tinggi'],
            ['threshold_code' => 'ups_battery_capacity_percent', 'category' => 'ups', 'warning_value' => 60, 'critical_value' => 40, 'direction' => 'BELOW', 'reference' => 'Kapasitas baterai UPS menurun'],
            // Scanner
            ['threshold_code' => 'roller_life_percent', 'category' => 'scanner', 'warning_value' => 20, 'critical_value' => 10, 'direction' => 'BELOW', 'reference' => 'Umur roller hampir habis'],
        ];

        foreach ($thresholds as $threshold) {
            HardwareThreshold::updateOrCreate(
                ['threshold_code' => $threshold['threshold_code'], 'category' => $threshold['category'], 'device_type_id' => null],
                $threshold + ['is_active' => true]
            );
        }
    }
}
