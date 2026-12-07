<?php

namespace Database\Seeders;

use App\Models\DeviceType;
use App\Models\FieldDefinition;
use App\Models\FieldGroup;
use App\Models\HardwareThreshold;
use App\Models\MaintenanceChecklistDefinition;
use Illuminate\Database\Seeder;

/**
 * Template field, checklist, dan threshold awal.
 *
 * Bagian PC/Laptop mengikuti pm-it lama (`src/views/maintenance/form.ejs`,
 * `TaskDefinitionSeeder`, `HardwareThresholdSeeder`):
 *  - CPU: suhu, kondisi beban, alat ukur, sensor tidak terbaca.
 *  - Storage: multi-baris SSD/HDD dengan SMART + health + suhu.
 *  - Baterai: hanya untuk perangkat ber-baterai (laptop).
 *  - Checklist memakai kode & nama yang sama dengan `task_definitions` lama
 *    (`FAN_CLEAN`, `CHARGER` hanya laptop, dst.).
 *
 * Seeder ini idempoten. Field/checklist/threshold lama yang sudah digantikan
 * dihapus lewat daftar eksplisit (`obsolete*`) agar tidak ada duplikat, tetapi
 * penambahan buatan admin tidak ikut terhapus.
 */
class PmTemplateSeeder extends Seeder
{
    /** Field lama yang digantikan pada template PC/Laptop. */
    private const OBSOLETE_FIELDS = [
        'cpu' => ['cpu_load_percent', 'measurement_tool', 'cpu_notes'],
        'storage' => ['temperature_c', 'health_percent', 'used_percent', 'measurement_tool'],
        'battery' => ['full_capacity_mwh'],
    ];

    /** Checklist lama (kode huruf kecil) yang digantikan kode legacy. */
    private const OBSOLETE_PC_CHECKLISTS = [
        'bersihkan_interior', 'cek_fan', 'thermal_paste', 'cek_kabel',
        'keyboard_mouse', 'update_os', 'antivirus', 'backup',
    ];

    /** Threshold lama yang digantikan (kode lama `storage_temp_c`). */
    private const OBSOLETE_THRESHOLDS = ['storage_temp_c'];

    public function run(): void
    {
        $types = [
            ['code' => 'desktop-pc', 'name' => 'Desktop PC', 'category' => 'pc', 'icon' => 'bi-pc-display', 'has_battery' => false, 'maintenance_interval_days' => 90, 'interval_type' => 'Triwulanan', 'sort_order' => 1],
            ['code' => 'laptop', 'name' => 'Laptop', 'category' => 'pc', 'icon' => 'bi-laptop', 'has_battery' => true, 'maintenance_interval_days' => 90, 'interval_type' => 'Triwulanan', 'sort_order' => 2],
            ['code' => 'workstation', 'name' => 'Workstation', 'category' => 'pc', 'icon' => 'bi-pc-display-horizontal', 'has_battery' => false, 'maintenance_interval_days' => 60, 'interval_type' => 'Bulanan', 'sort_order' => 3],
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

        foreach (self::OBSOLETE_FIELDS[$group->code] ?? [] as $code) {
            $group->fields()->where('code', $code)->delete();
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
        $this->pcMaintenanceTemplates();
        $this->printerMaintenanceTemplates();
        $this->upsMaintenanceTemplates();
        $this->scannerMaintenanceTemplates();
    }

    /**
     * PC / Laptop / Workstation â€” paritas `maintenance/form.ejs` pm-it lama.
     */
    private function pcMaintenanceTemplates(): void
    {
        $this->group([
            'scope' => 'maintenance', 'category' => 'pc', 'code' => 'cpu',
            'name' => 'Pemeriksaan CPU', 'icon' => 'bi-cpu', 'max_rows' => 1, 'sort_order' => 10,
        ], [
            ['code' => 'cpu_temp_c', 'label' => 'Suhu CPU', 'input_type' => 'temperature', 'unit' => 'Â°C', 'min' => -10, 'max' => 130, 'is_evaluable' => true, 'threshold_code' => 'cpu_temp_c', 'evaluation_parameter' => 'cpu_temp_c', 'help_text' => 'Isi hasil pengukuran; kosongkan bila sensor tidak terbaca.'],
            ['code' => 'cpu_load_condition', 'label' => 'Kondisi Beban', 'input_type' => 'select', 'options' => ['Idle', 'Normal', 'Beban Tinggi', 'Tidak Diketahui']],
            ['code' => 'cpu_reading_tool', 'label' => 'Alat Ukur', 'input_type' => 'text', 'help_text' => 'Contoh: HWMonitor, Core Temp'],
            ['code' => 'cpu_unavailable', 'label' => 'Sensor Tidak Dapat Dibaca', 'input_type' => 'boolean', 'help_text' => 'Nilai suhu disimpan kosong, bukan 0.'],
        ]);

        $this->group([
            'scope' => 'maintenance', 'category' => 'pc', 'code' => 'storage',
            'name' => 'Media Penyimpanan (SSD / HDD)', 'icon' => 'bi-device-hdd', 'is_repeatable' => true,
            'min_rows' => 0, 'max_rows' => 4, 'sort_order' => 20,
        ], [
            ['code' => 'storage_type', 'label' => 'Tipe', 'input_type' => 'select', 'options' => ['SSD', 'HDD']],
            ['code' => 'interface', 'label' => 'Antarmuka', 'input_type' => 'select', 'options' => ['SATA', 'NVMe', 'SAS', 'USB', 'Lainnya']],
            ['code' => 'brand', 'label' => 'Merek', 'input_type' => 'text'],
            ['code' => 'model', 'label' => 'Model', 'input_type' => 'text'],
            ['code' => 'serial_number', 'label' => 'Serial Number', 'input_type' => 'text'],
            ['code' => 'capacity_gb', 'label' => 'Kapasitas', 'input_type' => 'number', 'unit' => 'GB', 'min' => 1, 'max' => 1000000],
            ['code' => 'storage_temperature_c', 'label' => 'Suhu', 'input_type' => 'temperature', 'unit' => 'Â°C', 'min' => -10, 'max' => 130, 'is_evaluable' => true, 'threshold_code' => 'storage_temperature_c', 'evaluation_parameter' => 'storage_temperature_c'],
            ['code' => 'storage_health_percent', 'label' => 'Health', 'input_type' => 'percent', 'unit' => '%', 'min' => 0, 'max' => 100, 'is_evaluable' => true, 'threshold_code' => 'storage_health_percent', 'evaluation_parameter' => 'storage_health_percent'],
            ['code' => 'storage_used_percent', 'label' => 'Ruang Terpakai', 'input_type' => 'percent', 'unit' => '%', 'min' => 0, 'max' => 100, 'is_evaluable' => true, 'threshold_code' => 'storage_used_percent', 'evaluation_parameter' => 'storage_used_percent'],
            ['code' => 'smart_status', 'label' => 'Status SMART', 'input_type' => 'radio', 'options' => ['Baik', 'Peringatan', 'Kritis']],
            ['code' => 'storage_reading_tool', 'label' => 'Alat Ukur', 'input_type' => 'text', 'help_text' => 'Contoh: CrystalDiskInfo'],
        ]);

        $this->group([
            'scope' => 'maintenance', 'category' => 'pc', 'code' => 'battery',
            'name' => 'Baterai Laptop', 'icon' => 'bi-battery-half', 'max_rows' => 1, 'sort_order' => 30,
            'condition' => ['asset_field' => 'has_battery', 'equals' => true],
        ], [
            ['code' => 'battery_health_percent', 'label' => 'Battery Health', 'input_type' => 'percent', 'unit' => '%', 'min' => 0, 'max' => 150, 'is_evaluable' => true, 'threshold_code' => 'battery_health_percent', 'evaluation_parameter' => 'battery_health_percent'],
            ['code' => 'design_capacity_mwh', 'label' => 'Design Capacity', 'input_type' => 'number', 'unit' => 'mWh', 'min' => 1],
            ['code' => 'full_charge_capacity_mwh', 'label' => 'Full Charge Capacity', 'input_type' => 'number', 'unit' => 'mWh', 'min' => 0],
            ['code' => 'cycle_count', 'label' => 'Cycle Count', 'input_type' => 'number', 'min' => 0],
            ['code' => 'battery_status', 'label' => 'Status Baterai', 'input_type' => 'select', 'options' => ['Baik', 'Menurun', 'Perlu Penggantian', 'Tidak Terdeteksi', 'Tidak Dapat Dibaca']],
            ['code' => 'battery_notes', 'label' => 'Catatan Baterai', 'input_type' => 'textarea'],
        ]);
    }

    private function printerMaintenanceTemplates(): void
    {
        $this->group([
            'scope' => 'maintenance', 'category' => 'printer', 'code' => 'printer',
            'name' => 'Pemeriksaan Printer', 'icon' => 'bi-printer', 'max_rows' => 1, 'sort_order' => 10,
        ], [
            ['code' => 'print_count', 'label' => 'Total Cetak', 'input_type' => 'number', 'unit' => 'lembar', 'min' => 0],
            ['code' => 'toner_level_percent', 'label' => 'Level Toner / Tinta', 'input_type' => 'percent', 'unit' => '%', 'min' => 0, 'max' => 100, 'is_evaluable' => true, 'threshold_code' => 'toner_level_percent', 'evaluation_parameter' => 'toner_level_percent'],
            ['code' => 'drum_life_percent', 'label' => 'Sisa Umur Drum', 'input_type' => 'percent', 'unit' => '%', 'min' => 0, 'max' => 100, 'is_evaluable' => true, 'threshold_code' => 'drum_life_percent', 'evaluation_parameter' => 'drum_life_percent'],
            ['code' => 'fuser_temperature_c', 'label' => 'Suhu Fuser', 'input_type' => 'temperature', 'unit' => 'Â°C', 'min' => 0, 'max' => 300],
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
    }

    private function upsMaintenanceTemplates(): void
    {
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
    }

    private function scannerMaintenanceTemplates(): void
    {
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

    /**
     * Checklist perawatan fisik â€” kode & nama mengikuti `task_definitions` pm-it.
     * `SEMUA`/`DESKTOP` direpresentasikan lewat kategori `pc`, sedangkan
     * `LAPTOP` memakai `device_type_id` laptop.
     */
    private function checklists(): void
    {
        $laptop = DeviceType::where('code', 'laptop')->first();

        $common = [
            ['FAN_CLEAN', 'Cleaning fan'],
            ['HEATSINK_CLEAN', 'Cleaning heatsink'],
            ['THERMAL_PASTE', 'Penggantian thermal paste'],
            ['DUST_INTERNAL', 'Pembersihan debu internal'],
            ['KEYBOARD_CASING', 'Pembersihan keyboard dan casing'],
            ['CABLE_CHECK', 'Pemeriksaan kabel power dan data'],
            ['USB_PORT', 'Pemeriksaan port USB'],
            ['AIRFLOW', 'Pemeriksaan kipas dan airflow'],
            ['PHYSICAL', 'Pemeriksaan kondisi fisik'],
            ['PERIPHERAL', 'Pemeriksaan fungsi printer/peripheral (jika relevan)'],
        ];

        foreach ($common as $index => [$code, $name]) {
            MaintenanceChecklistDefinition::updateOrCreate(
                ['category' => 'pc', 'code' => $code],
                ['name' => $name, 'device_type_id' => null, 'sort_order' => ($index + 1) * 10, 'is_active' => true]
            );
        }

        MaintenanceChecklistDefinition::updateOrCreate(
            ['device_type_id' => $laptop?->id, 'code' => 'CHARGER'],
            ['category' => null, 'name' => 'Pemeriksaan adaptor dan charger laptop', 'sort_order' => 110, 'is_active' => true]
        );

        MaintenanceChecklistDefinition::where('category', 'pc')
            ->whereIn('code', self::OBSOLETE_PC_CHECKLISTS)
            ->delete();

        // Template non-PC tetap dipertahankan seperti sebelumnya.
        $others = [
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

        foreach ($others as $category => $list) {
            foreach ($list as $index => [$code, $name]) {
                MaintenanceChecklistDefinition::updateOrCreate(
                    ['category' => $category, 'code' => $code],
                    ['name' => $name, 'device_type_id' => null, 'sort_order' => ($index + 1) * 10, 'is_active' => true]
                );
            }
        }
    }

    /**
     * Threshold awal â€” nilai contoh dari `HardwareThresholdSeeder` pm-it lama.
     * Wajib ditinjau admin sesuai datasheet produsen.
     */
    private function thresholds(): void
    {
        $laptop = DeviceType::where('code', 'laptop')->first();

        $thresholds = [
            // PC â€” umum
            ['threshold_code' => 'cpu_temp_c', 'category' => 'pc', 'device_type_id' => null, 'warning_value' => 85, 'critical_value' => 95, 'direction' => 'ABOVE', 'reference' => 'Umum; sesuaikan Tjmax prosesor'],
            ['threshold_code' => 'cpu_load_percent', 'category' => 'pc', 'device_type_id' => null, 'warning_value' => 80, 'critical_value' => 95, 'direction' => 'ABOVE', 'reference' => 'Beban CPU tinggi'],
            ['threshold_code' => 'storage_used_percent', 'category' => 'pc', 'device_type_id' => null, 'warning_value' => 85, 'critical_value' => 95, 'direction' => 'ABOVE', 'reference' => 'Kapasitas hampir penuh'],
            // PC â€” storage dipisah per tipe media seperti sistem lama
            // (`SSD_TEMP`/`HDD_TEMP`, `SSD_HEALTH`/`HDD_HEALTH`).
            ['threshold_code' => 'storage_temperature_c', 'category' => 'pc', 'device_type_id' => null, 'storage_type' => 'SSD', 'warning_value' => 60, 'critical_value' => 70, 'direction' => 'ABOVE', 'reference' => 'SSD SATA umumnya 0â€“70Â°C'],
            ['threshold_code' => 'storage_temperature_c', 'category' => 'pc', 'device_type_id' => null, 'storage_type' => 'HDD', 'warning_value' => 50, 'critical_value' => 55, 'direction' => 'ABOVE', 'reference' => 'HDD umumnya 0/5â€“60Â°C'],
            ['threshold_code' => 'storage_health_percent', 'category' => 'pc', 'device_type_id' => null, 'storage_type' => 'SSD', 'warning_value' => 90, 'critical_value' => 70, 'direction' => 'BELOW', 'reference' => '>90 baik; 70â€“90 pantau; <70 evaluasi penggantian'],
            ['threshold_code' => 'storage_health_percent', 'category' => 'pc', 'device_type_id' => null, 'storage_type' => 'HDD', 'warning_value' => 90, 'critical_value' => 70, 'direction' => 'BELOW', 'reference' => '>90 baik; 70â€“90 pantau; <70 evaluasi penggantian'],
            ['threshold_code' => 'battery_health_percent', 'category' => 'pc', 'device_type_id' => null, 'storage_type' => null, 'warning_value' => 80, 'critical_value' => 60, 'direction' => 'BELOW', 'reference' => 'Full charge Ã· design capacity'],
            // Printer
            ['threshold_code' => 'toner_level_percent', 'category' => 'printer', 'device_type_id' => null, 'warning_value' => 20, 'critical_value' => 10, 'direction' => 'BELOW', 'reference' => 'Toner hampir habis'],
            ['threshold_code' => 'drum_life_percent', 'category' => 'printer', 'device_type_id' => null, 'warning_value' => 20, 'critical_value' => 10, 'direction' => 'BELOW', 'reference' => 'Umur drum hampir habis'],
            // UPS
            ['threshold_code' => 'ups_load_percent', 'category' => 'ups', 'device_type_id' => null, 'warning_value' => 80, 'critical_value' => 95, 'direction' => 'ABOVE', 'reference' => 'Beban UPS terlalu tinggi'],
            ['threshold_code' => 'ups_battery_capacity_percent', 'category' => 'ups', 'device_type_id' => null, 'warning_value' => 60, 'critical_value' => 40, 'direction' => 'BELOW', 'reference' => 'Kapasitas baterai UPS menurun'],
            // Scanner
            ['threshold_code' => 'roller_life_percent', 'category' => 'scanner', 'device_type_id' => null, 'warning_value' => 20, 'critical_value' => 10, 'direction' => 'BELOW', 'reference' => 'Umur roller hampir habis'],
        ];

        // Laptop berjalan lebih panas â€” aturan lebih spesifik menang.
        if ($laptop) {
            $thresholds[] = [
                'threshold_code' => 'cpu_temp_c', 'category' => null, 'device_type_id' => $laptop->id,
                'warning_value' => 90, 'critical_value' => 98, 'direction' => 'ABOVE',
                'reference' => 'Laptop umumnya berjalan lebih panas; cek spesifikasi produsen',
            ];
        }

        foreach ($thresholds as $threshold) {
            $threshold += ['storage_type' => null];

            HardwareThreshold::updateOrCreate(
                [
                    'threshold_code' => $threshold['threshold_code'],
                    'category' => $threshold['category'],
                    'device_type_id' => $threshold['device_type_id'],
                    'storage_type' => $threshold['storage_type'],
                ],
                $threshold + ['is_active' => true]
            );
        }

        HardwareThreshold::where('category', 'pc')
            ->whereIn('threshold_code', self::OBSOLETE_THRESHOLDS)
            ->delete();
    }
}

