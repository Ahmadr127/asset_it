<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $maintenance->maintenance_no }} — Laporan Maintenance</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, Helvetica, sans-serif; color: #1f2937; font-size: 12px; margin: 0; background: #f1f5f9; }
        .page { max-width: 920px; margin: 16px auto; background: #fff; padding: 28px 32px; box-shadow: 0 4px 24px rgba(0,0,0,.08); border-radius: 10px; }
        h1 { font-size: 20px; margin: 0; color: #fff; }
        h2 { font-size: 14px; margin: 20px 0 8px; color: #007774; border-left: 4px solid #007774; padding-left: 10px; }
        h3 { font-size: 12px; margin: 10px 0 4px; color: #25396f; }
        .header { background: #007774; color: #fff; padding: 18px 22px; border-radius: 8px 8px 0 0; margin: -28px -32px 18px; display: flex; align-items: center; gap: 14px; }
        .header .logo { height: 46px; width: auto; }
        * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .header .sub { color: #cfe9e8; font-size: 11px; margin-top: 2px; }
        .muted { color: #6b7280; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; border-radius: 6px; overflow: hidden; }
        th, td { border: 1px solid #e5e7eb; padding: 6px 8px; vertical-align: top; text-align: left; }
        th { background: #007774; color: #fff; font-size: 11px; font-weight: 600; }
        tbody tr:nth-child(even) { background: #f0fdfa; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 6px 24px; }
        .row { display: flex; gap: 8px; align-items: baseline; }
        .row .label { width: 140px; color: #6b7280; font-size: 11px; }
        .row .value { font-weight: 600; color: #111827; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 600; }
        .badge-ok { background: #d1fae5; color: #065f46; }
        .badge-warn { background: #fef3c7; color: #92400e; }
        .badge-bad { background: #fee2e2; color: #991b1b; }
        .sign { margin-top: 40px; display: flex; justify-content: space-between; text-align: center; gap: 12px; }
        .sign div { flex: 1; }
        .sign .line { margin-top: 64px; border-top: 2px solid #007774; padding-top: 6px; font-weight: 600; color: #25396f; }
        .no-print { margin: 12px; text-align: right; }
        .no-print button { background: #007774; color: #fff; border: none; padding: 8px 16px; border-radius: 6px; cursor: pointer; font-weight: 600; }
        .no-print button:hover { background: #006663; }
        @media print { body { background: #fff; margin: 0; } .page { box-shadow: none; border-radius: 0; padding: 0; max-width: none; } .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <div class="page">
        <div class="header">
            <img src="{{ asset('images/logo.png') }}" alt="Logo" class="logo">
            <div>
                <h1>{{ $institution }}</h1>
                <div class="sub">Laporan Preventive Maintenance Perangkat IT</div>
            </div>
        </div>

        <div class="grid">
            <div class="row"><span class="label">Nomor Maintenance</span><span class="value">{{ $maintenance->maintenance_no }}</span></div>
            <div class="row"><span class="label">Tanggal</span><span class="value">{{ $maintenance->maintenance_date->format('d/m/Y') }} {{ $maintenance->check_time }}</span></div>
            <div class="row"><span class="label">Kode Aset</span><span class="value">{{ $maintenance->asset_code_snapshot }}</span></div>
            <div class="row"><span class="label">Jenis</span><span class="value">{{ $maintenance->device_type_snapshot }}</span></div>
            <div class="row"><span class="label">Merek / Model</span><span class="value">{{ $maintenance->brand_model_snapshot ?: '—' }}</span></div>
            <div class="row"><span class="label">Hostname</span><span class="value">{{ $maintenance->hostname_snapshot ?: '—' }}</span></div>
            <div class="row"><span class="label">Pengguna</span><span class="value">{{ $maintenance->pic_name_snapshot ?: '—' }}</span></div>
            <div class="row"><span class="label">NIP</span><span class="value">{{ $maintenance->pic_nip_snapshot ?: '—' }}</span></div>
            <div class="row"><span class="label">Unit Kerja</span><span class="value">{{ $maintenance->organization_unit_snapshot ?: '—' }}</span></div>
            <div class="row"><span class="label">Lokasi</span><span class="value">{{ $maintenance->location_snapshot ?: '—' }}</span></div>
            <div class="row"><span class="label">Teknisi</span><span class="value">{{ $maintenance->technician?->name ?: '—' }}</span></div>
            <div class="row"><span class="label">Hasil Evaluasi</span><span class="value">{{ str_replace('_', ' ', $maintenance->evaluated_status) }}</span></div>
        </div>

        <h2>Hasil Pemeriksaan</h2>
        @forelse($groups as $group)
            @php $rows = $values[$group->code] ?? []; ksort($rows); @endphp
            @if(count($rows))
                <h3>{{ $group->name }}</h3>
                <table>
                    <thead><tr><th style="width:35%">Item</th><th>Nilai</th></tr></thead>
                    <tbody>
                        @foreach($rows as $rowIndex => $row)
                            @if($group->is_repeatable && count($rows) > 1)<tr><td colspan="2" style="background:#e6fffa;font-weight:bold">Baris {{ $rowIndex + 1 }}</td></tr>@endif
                            @foreach($group->fields as $field)
                                @php $value = $row[$field->code] ?? null; @endphp
                                @if($value !== null && $value !== '')
                                    <tr>
                                        <td>{{ $field->label }}</td>
                                        <td>
                                            @if($field->input_type === 'boolean') {{ $value ? 'Ya' : 'Tidak' }}
                                            @elseif(in_array($field->input_type, ['select', 'radio'])) {{ $field->optionList()[$value] ?? $value }}
                                            @else {{ $value }}{{ $field->unit ? ' '.$field->unit : '' }} @endif
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            @endif
        @empty
            <p>Tidak ada data pemeriksaan.</p>
        @endforelse

        <h2>Checklist Perawatan</h2>
        <table>
            <thead><tr><th>Item</th><th style="width:20%">Status</th><th style="width:30%">Catatan</th></tr></thead>
            <tbody>
                @forelse($maintenance->checklistResults as $result)
                    <tr><td>{{ $result->checklist_name }}</td><td>{{ $result->status }}</td><td>{{ $result->notes ?: '—' }}</td></tr>
                @empty
                    <tr><td colspan="3">Tidak ada checklist.</td></tr>
                @endforelse
            </tbody>
        </table>

        <h2>Keterangan & Tindakan</h2>
        <table>
            <tbody>
                <tr><th style="width:25%">Kondisi Fisik</th><td>{{ $maintenance->physical_condition ?: '-' }}</td></tr>
                <tr><th>Kondisi Akhir</th><td>{{ $maintenance->final_condition ?: '-' }}</td></tr>
                @if($maintenance->notes)
                    <tr><th>Keterangan</th><td style="white-space: pre-line">{{ $maintenance->notes }}</td></tr>
                @else
                    <tr><th>Keluhan Pengguna</th><td>{{ $maintenance->user_complaint ?: '-' }}</td></tr>
                    <tr><th>Temuan</th><td>{{ $maintenance->findings ?: '-' }}</td></tr>
                    <tr><th>Akar Masalah</th><td>{{ $maintenance->root_cause ?: '-' }}</td></tr>
                    <tr><th>Tindakan</th><td>{{ $maintenance->actions_taken ?: '-' }}</td></tr>
                    <tr><th>Rekomendasi</th><td>{{ $maintenance->recommendation ?: '-' }}</td></tr>
                    <tr><th>Spare Part</th><td>{{ $maintenance->spare_parts_needed ?: '-' }}</td></tr>
                @endif
                <tr><th>Tindak Lanjut</th><td>{{ $maintenance->follow_up_status ?: '-' }}{{ $maintenance->follow_up_pic ? ' - PIC: '.$maintenance->follow_up_pic : '' }}</td></tr>
                <tr><th>Jadwal Berikutnya</th><td>{{ $maintenance->next_maintenance_date?->format('d/m/Y') ?: '-' }}</td></tr>
            </tbody>
        </table>

        <div class="sign">
            <div>
                <div>Teknisi</div>
                <div class="line">{{ $maintenance->technician?->name ?: '..............................' }}</div>
            </div>
            <div>
                <div>Pengguna / PIC Unit</div>
                <div class="line">{{ $maintenance->pic_name_snapshot ?: '..............................' }}</div>
            </div>
            <div>
                <div>Manager IT</div>
                <div class="line">{{ $managerName ?: '..............................' }}</div>
            </div>
        </div>
    </div>
</body>
</html>