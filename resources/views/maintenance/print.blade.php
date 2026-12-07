<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $maintenance->maintenance_no }} — Laporan Maintenance</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; color: #111; font-size: 12px; margin: 24px; }
        h1 { font-size: 16px; margin: 0; }
        h2 { font-size: 13px; margin: 18px 0 6px; border-bottom: 1px solid #333; padding-bottom: 3px; }
        .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 10px; margin-bottom: 14px; }
        .muted { color: #666; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #bbb; padding: 4px 6px; vertical-align: top; text-align: left; }
        th { background: #f1f1f1; font-size: 11px; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 4px 18px; }
        .row { display: flex; gap: 6px; }
        .row .label { width: 130px; color: #555; }
        .row .value { font-weight: bold; }
        .sign { margin-top: 36px; display: flex; justify-content: space-between; text-align: center; }
        .sign div { width: 30%; }
        .sign .line { margin-top: 56px; border-top: 1px solid #333; padding-top: 4px; }
        @media print { body { margin: 12mm; } .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom:12px;text-align:right">
        <button onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <div class="header">
        <h1>{{ $institution }}</h1>
        <div class="muted">Laporan Preventive Maintenance Perangkat IT</div>
    </div>

    <div class="grid">
        <div class="row"><span class="label">Nomor Maintenance</span><span class="value">{{ $maintenance->maintenance_no }}</span></div>
        <div class="row"><span class="label">Tanggal</span><span class="value">{{ $maintenance->maintenance_date->format('d/m/Y') }} {{ $maintenance->check_time }}</span></div>
        <div class="row"><span class="label">Kode Aset</span><span class="value">{{ $maintenance->asset_code_snapshot }}</span></div>
        <div class="row"><span class="label">Jenis</span><span class="value">{{ $maintenance->device_type_snapshot }}</span></div>
        <div class="row"><span class="label">Merek / Model</span><span class="value">{{ $maintenance->brand_model_snapshot ?: '—' }}</span></div>
        <div class="row"><span class="label">Hostname</span><span class="value">{{ $maintenance->hostname_snapshot ?: '—' }}</span></div>
        <div class="row"><span class="label">Pengguna</span><span class="value">{{ $maintenance->pic_name_snapshot ?: '—' }}</span></div>
        <div class="row"><span class="label">NIK</span><span class="value">{{ $maintenance->pic_nip_snapshot ?: '—' }}</span></div>
        <div class="row"><span class="label">Unit Kerja</span><span class="value">{{ $maintenance->organization_unit_snapshot ?: '—' }}</span></div>
        <div class="row"><span class="label">Lokasi</span><span class="value">{{ $maintenance->location_snapshot ?: '—' }}</span></div>
        <div class="row"><span class="label">Teknisi</span><span class="value">{{ $maintenance->technician?->name ?: '—' }}</span></div>
        <div class="row"><span class="label">Hasil Evaluasi</span><span class="value">{{ str_replace('_', ' ', $maintenance->evaluated_status) }}</span></div>
    </div>

    <h2>Hasil Pemeriksaan</h2>
    @forelse($groups as $group)
        @php $rows = $values[$group->code] ?? []; ksort($rows); @endphp
        @if(count($rows))
            <h3 style="font-size:12px;margin:8px 0 4px">{{ $group->name }}</h3>
            <table>
                <thead><tr><th style="width:35%">Item</th><th>Nilai</th></tr></thead>
                <tbody>
                    @foreach($rows as $rowIndex => $row)
                        @if($group->is_repeatable && count($rows) > 1)<tr><td colspan="2" style="background:#fafafa;font-weight:bold">Baris {{ $rowIndex + 1 }}</td></tr>@endif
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
            <div class="line">{{ $maintenance->approver?->name ?: '..............................' }}</div>
        </div>
    </div>
</body>
</html>
