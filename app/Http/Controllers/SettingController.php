<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public const DEFAULTS = [
        'institution_name' => ['Nama Instansi', 'Nama instansi pada header laporan'],
        'due_soon_days' => ['Ambang Jatuh Tempo (hari)', 'Jumlah hari sebelum jadwal dianggap mendekati jatuh tempo'],
        'approval_mode' => ['Mode Approval', 'SEMUA / KRITIS / TIDAK'],
        'auto_follow_up' => ['Auto Tindak Lanjut', '1 = aktif, 0 = nonaktif'],
        'significant_drop_percent' => ['Ambang Penurunan Signifikan (%)', 'Selisih nilai antar maintenance yang dianggap penurunan'],
        'interval_warning_days' => ['Interval Kondisi Perhatian (hari)', 'Jadwal berikutnya bila kondisi Perhatian'],
        'interval_critical_days' => ['Interval Kondisi Kritis (hari)', 'Jadwal berikutnya bila kondisi Kritis'],
    ];

    public function index()
    {
        $settings = AppSetting::orderBy('setting_key')->get()->keyBy('setting_key');

        return view('settings.index', [
            'settings' => $settings,
            'defaults' => self::DEFAULTS,
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable', 'string', 'max:1000'],
        ]);

        foreach (self::DEFAULTS as $key => $meta) {
            if (array_key_exists($key, $data['settings'])) {
                AppSetting::set($key, $data['settings'][$key], $meta[1]);
            }
        }

        return back()->with('success', 'Pengaturan berhasil disimpan.');
    }
}
