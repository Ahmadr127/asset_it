# 02 — Rencana Rewrite `pm-it` → Laravel Starterpack

> Status: **RENCANA — menunggu keputusan fitur penting**
> Target: `D:\Pemrograman\kerjaan\asset-it\starterpack-laravel`
> Sumber: `D:\Pemrograman\kerjaan\asset-it\pm-it`
> Prinsip: **rewrite bersih** (bukan port baris-per-baris), perilaku bisnis tetap, integrasi API aset/sistem-user tidak dibawa.

---

## 1. Tujuan

1. Menyatukan seluruh fungsi PM-IT ke Laravel 12 + PostgreSQL dalam satu aplikasi.
2. Menambah **maintenance dengan input dinamis per jenis perangkat** (PC, laptop, printer, UPS, scanner, dll.).
3. Mempertahankan fitur penting lama: master aset, pengguna PC, jadwal, tindak lanjut, spare part, laporan, RBAC, audit, upload, backup.
4. Menghilangkan duplikasi: satu jalur master aset lokal, satu sumber role/permission (starterpack), satu sistem audit (`activity_logs`).

## 2. Prinsip arsitektur

- **Controller tipis → Service/FormRequest → Model.** Logika transaksi maintenance ada di `app/Services/Maintenance/`.
- **Blade + Tailwind + Alpine** mengikuti starterpack. Tidak memakai Bootstrap.
- **Metadata-driven maintenance**: definisi field disimpan di database, form dirender dari definisi; admin bisa menambah field tanpa ubah kode.
- **Snapshot tetap disimpan** pada record maintenance agar riwayat tidak berubah saat aset berpindah.
- **NULL = tidak diperiksa/tidak berlaku.** Jangan pernah mengganti dengan 0.
- **Satu transaksi** untuk simpan maintenance (record + values + checklist + lampiran + jadwal + follow-up + audit).
- **Policy + middleware permission** di setiap endpoint; menu dari `config/menu.php`.

---

## 3. Desain database target

### 3.1 Tabel yang dipakai ulang dari starterpack

| Tabel | Keterangan |
|---|---|
| `users` | akun login tim IT. Tambah kolom: `is_active`, `must_change_password`, `last_login_at`, `failed_attempts`, `locked_until`, `password_changed_at` |
| `roles`, `permissions`, `role_permission` | RBAC. Seed role `ADMIN`, `MANAGER_IT`, `IT_STAFF` |
| `organization_types`, `organization_units` | Hierarki organisasi. Dipakai untuk departemen & unit kerja |
| `activity_logs` | audit trail (ganti `audit_logs`) |
| `sessions`, `cache`, `jobs` | bawaan Laravel |

### 3.2 Tabel master baru

| Tabel | Kolom penting | Relasi |
|---|---|---|
| `locations` | name, building, floor, room, is_active, deleted_at | — |
| `employees` | nik, full_name, position, organization_unit_id, location_id, room, phone_ext, email, supervisor_name, status, notes, deleted_at | `organization_units`, `locations` |
| `device_types` | code, name, icon, has_battery, maintenance_interval_days, is_active, sort_order | — |
| `assets` | asset_code, inventory_number, hostname, device_type_id, brand, model, serial_number, processor, ram_gb, storage_summary, gpu, operating_system, ip_address, mac_address, location_id, purchase_date, warranty_status, warranty_until, physical_condition, asset_status, attributes JSONB, photo_path, notes, current_employee_id, current_organization_unit_id, current_location_id, current_health_status, last_maintenance_date, next_maintenance_date, maintenance_interval_days, created_by, updated_by, deleted_at | `device_types`, `locations`, `employees`, `organization_units` |
| `asset_assignments` | asset_id, employee_id, assignment_role, organization_unit_id, location_id, room, snapshots, start_date, end_date, status, is_current, reason, notes, deleted_at | `assets`, `employees` |
| `asset_movements` | asset_id, movement_type, from_value, to_value, moved_at, reason, moved_by | `assets` |
| `storage_devices` | asset_id, storage_type, interface, brand, model, serial_number, capacity_gb, is_active, installed_at, removed_at, notes | `assets` |

> `attributes JSONB` menampung spesifikasi khas jenis perangkat (mis. printer: teknologi, ppm, duplex; UPS: kapasitas VA; scanner: tipe). Bisa diisi lewat form aset dinamis di fase lanjutan.

### 3.3 Tabel maintenance dinamis (inti permintaan)

| Tabel | Kolom penting | Keterangan |
|---|---|---|
| `maintenance_field_groups` | device_type_id, code, name, icon, is_repeatable, min_rows, max_rows, sort_order, is_active | Grup field per jenis, mis. `cpu`, `storage`, `battery`, `printer_consumable` |
| `maintenance_field_definitions` | group_id, code, label, input_type, unit, options JSONB, min, max, step, required_on_complete, help_text, is_evaluable, evaluation_parameter, threshold_code, depends_on JSONB, sort_order, is_active | Definisi input dinamis |
| `maintenance_value_sets` | maintenance_record_id, group_id, row_index, label, ref_type, ref_id | Satu baris per grup repeatable (mis. SSD #1, Toner #2) |
| `maintenance_field_values` | value_set_id, field_definition_id, field_code, value_number, value_text, value_boolean, value_date, value_json, evaluated_level | Nilai typed, tidak ambigu |
| `maintenance_checklist_definitions` | device_type_id nullable, code, name, sort_order, is_active | Checklist perawatan per jenis (pengganti `task_definitions`) |
| `maintenance_checklist_results` | maintenance_record_id, checklist_definition_id, checklist_code, checklist_name, status, notes, sort_order | Hasil checklist |
| `hardware_thresholds` | threshold_code, device_type_id nullable, interface nullable, brand nullable, model_pattern nullable, warning_value, critical_value, direction, reference, notes, is_active | Dipilih paling spesifik; `threshold_code` = kode field evaluable |

**`input_type` yang didukung:** `number`, `text`, `textarea`, `select`, `radio`, `boolean`, `date`, `time`, `percent`, `temperature`, `currency`.
**Dependency:** `depends_on` JSONB (`{"field":"has_battery","equals":true}`) untuk menyembunyikan/mewajibkan field (mis. baterai hanya laptop).
**Repeatable:** grup storage/toner bisa punya banyak baris; form Alpine menambah/menghapus baris.

### 3.4 Tabel maintenance transaksional

| Tabel | Kolom penting |
|---|---|
| `maintenance_records` | maintenance_no, asset_id, schedule_id, maintenance_date, check_time, technician_user_id, status, semua snapshot aset/pengguna/unit/lokasi, physical_condition, final_condition, user_complaint, findings, root_cause, actions_taken, recommendation, spare_parts_needed, follow_up_status, follow_up_pic, follow_up_target_date, next_maintenance_date, evaluated_status, evaluation_data JSONB, evaluated_at, approval_status, approved_by, approved_at, approval_notes, completed_at, created_by, updated_by, deleted_at |
| `maintenance_schedules` | asset_id, scheduled_date, technician_user_id, interval_type, status, source, maintenance_record_id, notes, created_by, deleted_at |
| `maintenance_attachments` | maintenance_record_id, category, original_name, stored_path, mime_type, size_bytes, sha256, uploaded_by, deleted_at |
| `follow_up_actions` | asset_id, maintenance_record_id, complaint_id nullable, title, description, priority, status, pic_user_id, pic_name, target_date, completed_at, resolution, is_auto_generated, reviewed_by, reviewed_at, created_by, deleted_at |
| `repair_records` | asset_id, maintenance_record_id, follow_up_id, repair_date, repair_type, component, old_part, new_part, new_part_serial, cost, vendor, technician_user_id, description, created_by, deleted_at |
| `spare_parts` | name, category, unit, stock, min_stock, notes, deleted_at |
| `spare_part_movements` | spare_part_id, movement_type, qty, stock_after, asset_id, maintenance_record_id, note, created_by |
| `app_settings` | setting_key, setting_value, description |
| `number_sequences` | seq_key, last_number |

### 3.5 ERD ringkas

```mermaid
erDiagram
  users }o--|| roles : role
  roles ||--o{ role_permission : ""
  permissions ||--o{ role_permission : ""
  organization_types ||--o{ organization_units : ""
  organization_units ||--o{ employees : ""
  organization_units ||--o{ assets : current_unit
  locations ||--o{ assets : ""
  locations ||--o{ employees : ""
  device_types ||--o{ assets : ""
  assets ||--o{ asset_assignments : ""
  employees ||--o{ asset_assignments : ""
  assets ||--o{ asset_movements : ""
  assets ||--o{ storage_devices : ""
  device_types ||--o{ maintenance_field_groups : ""
  maintenance_field_groups ||--o{ maintenance_field_definitions : ""
  assets ||--o{ maintenance_schedules : ""
  assets ||--o{ maintenance_records : ""
  maintenance_schedules |o--o| maintenance_records : ""
  maintenance_records ||--o{ maintenance_value_sets : ""
  maintenance_field_groups ||--o{ maintenance_value_sets : ""
  maintenance_value_sets ||--o{ maintenance_field_values : ""
  maintenance_field_definitions ||--o{ maintenance_field_values : ""
  maintenance_records ||--o{ maintenance_checklist_results : ""
  maintenance_checklist_definitions ||--o{ maintenance_checklist_results : ""
  maintenance_records ||--o{ maintenance_attachments : ""
  maintenance_records ||--o{ follow_up_actions : ""
  assets ||--o{ follow_up_actions : ""
  follow_up_actions ||--o{ repair_records : ""
  assets ||--o{ repair_records : ""
  spare_parts ||--o{ spare_part_movements : ""
  maintenance_records ||--o{ spare_part_movements : ""
```

### 3.6 Mapping tabel lama → baru

| Lama | Baru | Catatan |
|---|---|---|
| `roles/permissions/role_permissions` | `roles/permissions/role_permission` | gunakan milik starterpack |
| `users` | `users` | + kolom keamanan |
| `departments`, `work_units` | `organization_types`, `organization_units` | hierarki / type |
| `locations` | `locations` | tetap |
| `employees` | `employees` | `department_id/work_unit_id` → `organization_unit_id` |
| `assets` | `assets` | `device_type` enum → `device_type_id`; kolom integrasi dihapus |
| `asset_assignments` | `asset_assignments` | `department/work_unit` → `organization_unit_id` |
| `asset_movements` | `asset_movements` | tetap |
| `storage_devices` | `storage_devices` | tetap |
| `task_definitions` | `maintenance_checklist_definitions` | + device_type_id |
| `maintenance_intervals` | kolom di `device_types` | interval per jenis |
| `maintenance_records` | `maintenance_records` | kolom CPU/storage/battery dihapus → values |
| `maintenance_storage_readings` | `maintenance_value_sets` + values | grup repeatable `storage` |
| `maintenance_battery_readings` | `maintenance_value_sets` + values | grup `battery` (jika ada) |
| `maintenance_tasks` | `maintenance_checklist_results` | tetap konsepnya |
| `maintenance_attachments` | `maintenance_attachments` | tetap |
| `hardware_thresholds` | `hardware_thresholds` | `parameter` → `threshold_code` + device_type_id |
| `follow_up_actions` | `follow_up_actions` | tetap |
| `repair_records` | `repair_records` | tetap |
| `spare_parts`, `spare_part_movements` | sama | tetap |
| `app_settings`, `number_sequences` | sama | tetap |
| `audit_logs` | `activity_logs` | gunakan starterpack |
| `user_complaints`, `self`, `agent_*`, `demo_registry` | — | tidak dibawa |

---

## 4. Form maintenance dinamis — cara kerja

1. User memilih **jenis perangkat** (saat buat aset) atau **aset** (saat buat maintenance).
2. Server memuat `device_types` → `maintenance_field_groups` → `maintenance_field_definitions` (aktif, urut).
3. Blade merender grup:
   - non-repeatable → satu set input;
   - repeatable → Alpine `x-for` + tombol tambah/hapus baris, minimal/maksimal dari definisi.
4. Setiap input memakai `name="values[<group_code>][<row_index>][<field_code>]"`.
5. `MaintenanceRequest` + `DynamicFieldValidator`:
   - validasi tipe (number/date/select), min/max, required_on_complete;
   - dependency: field hanya wajib bila field induk bernilai tertentu;
   - NULL diperbolehkan untuk "tidak diperiksa"; checkbox "tidak tersedia" per field bila perlu.
6. Simpan ke `maintenance_value_sets` + `maintenance_field_values`.
7. `MaintenanceEvaluationService` membaca field dengan `is_evaluable=1`, mencari `hardware_thresholds` paling spesifik, menilai, lalu menghitung status terburuk.
8. Checklist dinamis per jenis (bukan hardcode) disimpan di `maintenance_checklist_results`.
9. Jika Selesai → update aset, jadwal berikutnya, follow-up otomatis, approval.
10. Cetak/PDF & laporan membaca definisi + nilai sehingga kolomnya mengikuti jenis perangkat.

### Seed template awal (dapat diubah admin)
| Jenis | Grup | Contoh field |
|---|---|---|
| Desktop PC / Laptop / Workstation | `cpu` | suhu CPU, beban, alat ukur |
| | `storage` (repeatable) | tipe, antarmuka, merek, model, serial, kapasitas, suhu, health, used %, SMART |
| | `battery` (Laptop / has_battery) | health %, design/full capacity, cycle count, status |
| | `physical` | checklist fan, heatsink, thermal paste, debu, keyboard/casing, kabel, USB, airflow |
| Printer | `printer` | total print count, level toner/ink, drum life, fuser temp, paper jam count, test print |
| | `printer_consumable` (repeatable) | jenis consumable, level %, tanggal ganti |
| | `physical` | bersihkan head/roller, cek paper path, kalibrasi, test print |
| UPS | `ups` | beban %, tegangan input/output, kapasitas baterai, runtime, umur baterai |
| | `physical` | test battery, cek konektor, bersihkan debu, cek alarm |
| Scanner | `scanner` | scan count, lamp hours, roller life, kaca |
| | `physical` | bersihkan kaca/roller, kalibrasi, test scan |

> Field pastinya akan dikonfirmasi di `03-KEPUTUSAN-FITUR.md`.

---

## 5. Rencana pengerjaan (task list)

### FASE 0 — Perbaikan fondasi & konfigurasi
- [ ] Perbaiki `.env`: `DB_DATABASE=db_asset_it` (sekarang `db_asseta_it`).
- [ ] Set `APP_NAME`, `APP_LOCALE=id`, `APP_TIMEZONE=Asia/Jakarta`, `APP_URL`.
- [ ] Tambah library: `phpoffice/phpspreadsheet`, `barryvdh/laravel-dompdf` (fase laporan), `intervention/image` bila perlu.
- [ ] Pastikan `npm install`/`npm run build` dan `php artisan migrate` berjalan.
- [ ] Buat seeder admin awal + role/permission PM-IT.
- [ ] Rapikan `config/menu.php` untuk modul PM-IT.

### FASE 1 — Auth, RBAC, audit, pengaturan
- [ ] Migrasi kolom keamanan `users` (`is_active`, `must_change_password`, lockout, last login).
- [ ] Ganti password + paksa ganti password.
- [ ] Middleware `active` (tolak user nonaktif).
- [ ] Seed permission lengkap (lihat §7) + role ADMIN/MANAGER_IT/IT_STAFF.
- [ ] Halaman role matrix (sudah ada) disesuaikan.
- [ ] Halaman audit log memakai `activity_logs` (sudah ada) + filter entity/user/tanggal.
- [ ] `app_settings` + halaman pengaturan sistem.
- [ ] Ganti nama tampilan, logo, menu.

### FASE 2 — Master data organisasi & pengguna PC
- [ ] Migrasi `locations`, `employees` (relasi ke `organization_units`).
- [ ] Seeder organization type: Departemen, Unit Kerja.
- [ ] CRUD lokasi (nama, gedung, lantai, ruangan, aktif).
- [ ] CRUD pengguna PC/karyawan (NIK, nama, jabatan, unit, lokasi, ruangan, email, atasan, status, catatan).
- [ ] Detail karyawan + perangkat yang dipakai.
- [ ] CRUD departemen/unit memakai `organization_units` starterpack (type + parent).
- [ ] Ekspor karyawan CSV/XLSX.

### FASE 3 — Master aset & jenis perangkat
- [ ] Migrasi `device_types`, `assets.id device_type_id`, `attributes JSONB`.
- [ ] Seeder jenis: Desktop PC, Laptop, Workstation, Printer, UPS, Scanner, Lainnya.
- [ ] CRUD aset: list/filter/sort/pagination, create/update/delete, foto, QR label.
- [ ] CRUD storage terpasang.
- [ ] Assignment/release pengguna + PIC unit (riwayat append-only).
- [ ] Impor Excel/CSV + template; ekspor CSV/XLSX.
- [ ] Halaman detail aset (identitas, pengguna, storage, riwayat maintenance, jadwal, follow-up, perbaikan, grafik tren).
- [ ] Form aset menampilkan field tambahan sesuai jenis (dari `attributes`).

### FASE 4 — Maintenance dinamis (inti)
- [ ] Migrasi seluruh tabel maintenance dinamis (§3.3) + transaksional (§3.4).
- [ ] Seeder template PC/laptop/printer/UPS/scanner + checklist + threshold + settings.
- [ ] Admin UI **Template Maintenance**:
  - [ ] CRUD grup per jenis (repeatable, min/max, urutan).
  - [ ] CRUD field per grup (tipe, opsi, satuan, wajib, evaluable, threshold, dependency).
  - [ ] CRUD checklist per jenis.
- [ ] Halaman form maintenance:
  - [ ] Pilih aset (searchable) atau daftarkan aset baru.
  - [ ] Render grup & field dinamis (Alpine repeatable).
  - [ ] Auto-fill snapshot aset/pengguna.
  - [ ] Checklist dinamis 3 status + catatan.
  - [ ] Kondisi fisik, kondisi akhir, temuan, tindak lanjut, dokumentasi.
  - [ ] Tombol Draft / Selesai / Selesai & Cetak + validasi.
- [ ] Service simpan transaksi + rollback file.
- [ ] Evaluasi dinamis (threshold paling spesifik, level terburuk, deteksi penurunan signifikan).
- [ ] Auto: update aset, tutup/buat jadwal, persingkat interval, follow-up, approval.
- [ ] Halaman daftar & detail maintenance + print/PDF.
- [ ] Hapus lampiran berizin.
- [ ] Approval Manager IT.

### FASE 5 — Jadwal, tindak lanjut, perbaikan, scan
- [ ] CRUD jadwal + tab mendatang/jatuh tempo/terlambat/selesai.
- [ ] Assign teknisi massal; generate jadwal dari aset.
- [ ] Sinkronisasi jadwal ↔ maintenance.
- [ ] CRUD follow-up + filter prioritas/status/PIC/terlambat.
- [ ] Catat perbaikan dari follow-up/maintenance.
- [ ] Scan QR: cari aset, detail, pindah pengguna/unit/lokasi.
- [ ] Notifikasi/toast & badge sidebar (jatuh tempo, follow-up terbuka).

### FASE 6 — Spare part
- [ ] CRUD spare part + stok minimum.
- [ ] Mutasi MASUK/KELUAR/KOREKSI + `stock_after`, larangan stok minus.
- [ ] Pemakaian dikaitkan ke aset/maintenance.
- [ ] Riwayat mutasi (read-only).

### FASE 7 — Laporan & dashboard
- [ ] `ReportService` 7 laporan (hasil, ringkasan, per aset, perbaikan, storage, terlambat, penggunaan per unit).
- [ ] Filter lengkap (tanggal, unit, lokasi, jenis, teknisi, status, kondisi).
- [ ] Ekspor PDF (header instansi, tanda tangan), Excel, CSV.
- [ ] Dashboard: total aset per jenis, sudah/belum maintenance, jatuh tempo/terlambat, kondisi baik/perhatian/kritis, grafik bulanan, daftar butuh tindakan.
- [ ] Filter dashboard.

### FASE 8 — Upload, backup, migrasi data, pengujian
- [ ] Upload aman (validasi MIME/magic bytes, ukuran, nama acak, disk privat, route berizin).
- [ ] Backup/restore PostgreSQL via UI/CLI (opsional; bisa pakai `pg_dump`).
- [ ] Migrasi data lama (opsional, dari `pm_asset_old`/dump):
  - [ ] users/roles → users/roles.
  - [ ] employees/departments/work_units/locations.
  - [ ] assets + storage + assignments.
  - [ ] maintenance records + storage + battery + tasks + attachments.
  - [ ] schedules, follow-ups, repairs, spare parts.
  - [ ] mapping field PC lama → definisi dinamis.
- [ ] Feature test: auth, permission, CRUD aset, form maintenance dinamis, evaluasi, transaksi rollback, jadwal, follow-up, laporan.
- [ ] Update dokumentasi & panduan instalasi.
- [ ] Hapus/arsipkan route & view lama yang tidak dipakai.

---

## 6. Struktur file target (ringkas)

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── AuthController.php, DashboardController.php
│   │   ├── EmployeeController.php, LocationController.php
│   │   ├── AssetController.php, AssetStorageController.php, AssetAssignmentController.php
│   │   ├── DeviceTypeController.php
│   │   ├── MaintenanceController.php, MaintenanceTemplateController.php
│   │   ├── MaintenanceScheduleController.php, FollowUpController.php, RepairController.php
│   │   ├── SparePartController.php, ReportController.php, ScanController.php
│   │   └── Admin/{UserController,RoleController,SettingController,ThresholdController,AuditController}.php
│   ├── Middleware/CheckPermission.php, EnsureUserIsActive.php
│   ├── Requests/{Asset,Employee,Maintenance,MaintenanceTemplate,Schedule,FollowUp,SparePart}/*.php
│   └── Services/ (starterpack) + ...
├── Models/
│   ├── User, Role, Permission, OrganizationType, OrganizationUnit, ActivityLog (starter)
│   ├── Location, Employee, DeviceType, Asset, AssetAssignment, AssetMovement, StorageDevice
│   ├── MaintenanceFieldGroup, MaintenanceFieldDefinition, MaintenanceValueSet, MaintenanceFieldValue
│   ├── MaintenanceChecklistDefinition, MaintenanceChecklistResult
│   ├── MaintenanceRecord, MaintenanceSchedule, MaintenanceAttachment, HardwareThreshold
│   ├── FollowUpAction, RepairRecord, SparePart, SparePartMovement, AppSetting, NumberSequence
├── Services/
│   ├── Maintenance/{MaintenanceService, DynamicFieldService, EvaluationService, ScheduleService, AttachmentService}.php
│   ├── Asset/{AssetService, ImportExportService, QrService}.php
│   └── Report/{ReportService, ExcelExporter, PdfExporter}.php
resources/views/
├── layouts/app.blade.php (starter, disesuaikan)
├── dashboard.blade.php
├── employees/, locations/, assets/, device-types/
├── maintenance/{index,create,edit,show,print,_field-group,_field}.blade.php
├── maintenance-templates/
├── schedules/, follow-ups/, repairs/, spare-parts/, reports/, scan/
└── admin/{settings,thresholds,audit,users,roles}/
database/migrations/, database/seeders/
```

---

## 7. Matriks permission target (default)

| Permission | Admin | Manager IT | Staff IT |
|---|:-:|:-:|:-:|
| `view_dashboard` | ✔ | ✔ | ✔ |
| `asset.view` / `asset.create` / `asset.update` | ✔ | view | ✔ |
| `asset.delete` / `asset.import` | ✔ | – | – |
| `asset.export` | ✔ | ✔ | ✔ |
| `employee.view` / `employee.manage` | ✔ | view | ✔ |
| `master.view` / `master.manage` | ✔ | view | view |
| `maintenance.view` | ✔ | ✔ | ✔ |
| `maintenance.create` / `maintenance.update` | ✔ | – | ✔ |
| `maintenance.edit_completed` / `maintenance.delete` | ✔ | – | – |
| `maintenance.approve` | ✔ | ✔ | – |
| `attachment.upload` | ✔ | – | ✔ |
| `schedule.view` / `schedule.manage` | ✔ | ✔ | ✔ |
| `followup.view` / `followup.manage` | ✔ | ✔ | ✔ |
| `sparepart.view` / `sparepart.manage` | ✔ | ✔ | ✔ |
| `report.view` / `report.export` | ✔ | ✔ | ✔ |
| `threshold.manage` / `settings.manage` | ✔ | – | – |
| `user.manage` / `role.manage` | ✔ | – | – |
| `audit.view` | ✔ | ✔ | – |
| `backup.manage` | ✔ | – | – |
| `maintenance_template.manage` | ✔ | – | – |
| `view_activity_logs` (starter) | ✔ | ✔ | – |

---

## 8. Kriteria penerimaan

1. `php artisan migrate --seed` + `npm run build` berhasil di DB `db_asset_it`.
2. Login, role, permission, menu, audit berjalan; 3 role default sesuai matriks.
3. CRUD aset, jenis perangkat, lokasi, karyawan, storage, assignment berjalan.
4. Form maintenance **berubah otomatis** berdasarkan jenis perangkat:
   - PC/laptop menampilkan CPU/storage/baterai/checklist PC;
   - printer menampilkan field printer;
   - UPS/scanner menampilkan field masing-masing.
5. Admin dapat menambah/mengubah field maintenance tanpa deploy kode.
6. Simpan Selesai membuat nomor, evaluasi, jadwal berikutnya, follow-up, approval, audit dalam satu transaksi.
7. Laporan 7 jenis + ekspor PDF/XLSX/CSV berjalan.
8. Semua endpoint terlindungi permission; upload hanya bisa diakses user berizin.
9. Data lama (jika dimigrasi) tetap utuh dan tampil di UI baru.
10. Test otomatis lulus.

---

## 9. Risiko & mitigasi

| Risiko | Mitigasi |
|---|---|
| Desain EAV terlalu kompleks / query lambat | index `(value_set_id, field_code)`, `(maintenance_record_id)`, `(field_definition_id)`; cache definisi; hindari query N+1 |
| Data lama tidak cocok dengan model baru | migrasi bertahap + script mapping field PC lama → definisi; validasi jumlah baris |
| Field dinamis membingungkan user | template awal yang rapi, help text, dependency, preview form |
| Laporan dinamis sulit | laporan inti memakai kolom umum + detail dinamis per record; ekspor mengikuti definisi |
| PDF/Excel belum ada | tambah library di Fase 0/7 |
| Waktu pengerjaan besar | kerjakan per fase, verifikasi tiap fase |

---

## 10. Urutan eksekusi yang disarankan

1. Fase 0 + 1 (fondasi, auth, RBAC, settings) — 1 sesi.
2. Fase 2 + 3 (master data, aset) — 1–2 sesi.
3. Fase 4 (maintenance dinamis) — 2 sesi.
4. Fase 5 + 6 (jadwal, follow-up, spare part) — 1 sesi.
5. Fase 7 (laporan, dashboard) — 1 sesi.
6. Fase 8 (migrasi data, testing, dokumentasi) — 1 sesi.

> **Catatan:** keputusan pada `03-KEPUTUSAN-FITUR.md` harus dijawab sebelum Fase 2–4 dimulai, karena memengaruhi skema dan UI.
