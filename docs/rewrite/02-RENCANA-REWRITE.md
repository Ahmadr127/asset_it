# 02 â€” Rencana Rewrite `pm-it` â†’ Laravel Starterpack

> Status: **DIIMPLEMENTASIKAN (fase core + integrasi)** â€” revisi integrasi `assets_rs` & `db_user`
> Target: `D:\Pemrograman\kerjaan\asset-it\starterpack-laravel`
> Sumber: `D:\Pemrograman\kerjaan\asset-it\pm-it`
> Prinsip: **rewrite bersih** (bukan port baris-per-baris), perilaku bisnis tetap, **master aset dari API `assets_rs` dan pengguna dari `db_user`**.

---

## 1. Tujuan

1. Menyatukan seluruh fungsi PM-IT ke Laravel 12 + PostgreSQL dalam satu aplikasi.
2. Menambah **maintenance dengan input dinamis per jenis perangkat** (PC, laptop, printer, UPS, scanner, dll.).
3. Mempertahankan fitur penting lama: master aset, pengguna PC, jadwal, tindak lanjut, laporan, RBAC, audit, upload, backup.
4. Menghilangkan duplikasi: satu jalur master aset (**API `assets_rs`**), satu sumber pengguna (**`db_user`**), satu sumber role/permission (starterpack), satu sistem audit (`activity_logs`).
5. Menghubungkan kembali integrasi legacy: `assets_rs` (master aset, PIC, lokasi, serah terima) dan `db_user` (users & units).

## 2. Prinsip arsitektur

- **Controller tipis â†’ Service/FormRequest â†’ Model.** Logika transaksi maintenance ada di `app/Services/Maintenance/`.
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
| `locations` | name, building, floor, room, is_active, deleted_at | â€” |
| `device_types` | code, name, icon, has_battery, maintenance_interval_days, is_active, sort_order | â€” |
| `assets` | **`external_id` (unik, tautan API)**, asset_code, inventory_number, **asset_name, asset_type, asset_number, po, vendor, nilai_awal, efektif_mulai, taksiran_umur, deskripsi, harus_dicek_fisik**, hostname, **device_type_id (nullable)**, brand, model, serial_number, processor, ram_gb, storage_summary, gpu, operating_system, ip_address, mac_address, location_id, purchase_date, warranty_status, warranty_until, physical_condition, asset_status, attributes JSONB, **api_payload JSONB (snapshot mentah API)**, photo_path, notes, **pic_user_id, pic_name, pic_nip, unit_name, location_label, condition_label, source_updated_at**, current_organization_unit_id, current_location_id, current_health_status, last_maintenance_date, next_maintenance_date, maintenance_interval_days, created_by, updated_by, deleted_at | `device_types`, `locations`, `organization_units` |
| `asset_assignments` | asset_id, **pic_user_id** (â†’ `db_user.users`), assignment_role, organization_unit_id, location_id, room, **pic_name_snapshot, pic_nip_snapshot**, organization_unit_snapshot, location_snapshot, start_date, end_date, status, is_current, reason, notes, deleted_at | `assets` |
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
  organization_units ||--o{ assets : current_unit
  locations ||--o{ assets : ""
  device_types ||--o{ assets : ""
  assets ||--o{ asset_assignments : ""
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

### 3.6 Mapping tabel lama â†’ baru

| Lama | Baru | Catatan |
|---|---|---|
| `roles/permissions/role_permissions` | `roles/permissions/role_permission` | gunakan milik starterpack |
| `users` | `users` | + kolom keamanan |
| `departments`, `work_units` | `organization_types`, `organization_units` | hierarki / type |
| `locations` | `locations` | tetap |
| `employees` | â€” | **tidak dibuat**; diganti `db_user.users` (lintas database) |
| `assets` | `assets` | `device_type` enum â†’ `device_type_id` (**nullable**, D16); + kolom tautan & snapshot API (`external_id`, `pic_*`, `api_payload`, dll.) |
| `asset_assignments` | `asset_assignments` | `department/work_unit` â†’ `organization_unit_id` |
| `asset_movements` | `asset_movements` | tetap |
| `storage_devices` | `storage_devices` | tetap |
| `task_definitions` | `maintenance_checklist_definitions` | + device_type_id |
| `maintenance_intervals` | kolom di `device_types` | interval per jenis |
| `maintenance_records` | `maintenance_records` | kolom CPU/storage/battery dihapus â†’ values |
| `maintenance_storage_readings` | `maintenance_value_sets` + values | grup repeatable `storage` |
| `maintenance_battery_readings` | `maintenance_value_sets` + values | grup `battery` (jika ada) |
| `maintenance_tasks` | `maintenance_checklist_results` | tetap konsepnya |
| `maintenance_attachments` | `maintenance_attachments` | tetap |
| `hardware_thresholds` | `hardware_thresholds` | `parameter` â†’ `threshold_code` + device_type_id |
| `follow_up_actions` | `follow_up_actions` | tetap |
| `repair_records` | `repair_records` | tetap |
| `spare_parts`, `spare_part_movements` | sama | tetap |
| `app_settings`, `number_sequences` | sama | tetap |
| `audit_logs` | `activity_logs` | gunakan starterpack |
| `user_complaints`, `self`, `agent_*`, `demo_registry` | â€” | tidak dibawa |

---

## 4. Form maintenance dinamis â€” cara kerja

1. User memilih **jenis perangkat** (saat buat aset) atau **aset** (saat buat maintenance).
2. Server memuat `device_types` â†’ `maintenance_field_groups` â†’ `maintenance_field_definitions` (aktif, urut).
3. Blade merender grup:
   - non-repeatable â†’ satu set input;
   - repeatable â†’ Alpine `x-for` + tombol tambah/hapus baris, minimal/maksimal dari definisi.
4. Setiap input memakai `name="values[<group_code>][<row_index>][<field_code>]"`.
5. `MaintenanceRequest` + `DynamicFieldValidator`:
   - validasi tipe (number/date/select), min/max, required_on_complete;
   - dependency: field hanya wajib bila field induk bernilai tertentu;
   - NULL diperbolehkan untuk "tidak diperiksa"; checkbox "tidak tersedia" per field bila perlu.
6. Simpan ke `maintenance_value_sets` + `maintenance_field_values`.
7. `MaintenanceEvaluationService` membaca field dengan `is_evaluable=1`, mencari `hardware_thresholds` paling spesifik, menilai, lalu menghitung status terburuk.
8. Checklist dinamis per jenis (bukan hardcode) disimpan di `maintenance_checklist_results`.
9. Jika Selesai â†’ update aset, jadwal berikutnya, follow-up otomatis, approval.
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

### FASE 0 â€” Perbaikan fondasi & konfigurasi
- [ ] Perbaiki `.env`: `DB_DATABASE=db_asset_it` (sekarang `db_asseta_it`).
- [ ] Set `APP_NAME`, `APP_LOCALE=id`, `APP_TIMEZONE=Asia/Jakarta`, `APP_URL`.
- [ ] Tambah library: `phpoffice/phpspreadsheet`, `barryvdh/laravel-dompdf` (fase laporan), `intervention/image` bila perlu.
- [ ] Pastikan `npm install`/`npm run build` dan `php artisan migrate` berjalan.
- [ ] Buat seeder admin awal + role/permission PM-IT.
- [ ] Rapikan `config/menu.php` untuk modul PM-IT.

### FASE 1 â€” Auth, RBAC, audit, pengaturan
- [ ] Migrasi kolom keamanan `users` (`is_active`, `must_change_password`, lockout, last login).
- [ ] Ganti password + paksa ganti password.
- [ ] Middleware `active` (tolak user nonaktif).
- [ ] Seed permission lengkap (lihat Â§7) + role ADMIN/MANAGER_IT/IT_STAFF.
- [ ] Halaman role matrix (sudah ada) disesuaikan.
- [ ] Halaman audit log memakai `activity_logs` (sudah ada) + filter entity/user/tanggal.
- [ ] `app_settings` + halaman pengaturan sistem.
- [ ] Ganti nama tampilan, logo, menu.

### FASE 2 â€” Master data organisasi & pengguna
- [x] Migrasi `locations`.
- [x] Seeder organization type: Departemen, Unit Kerja.
- [x] CRUD lokasi (nama, gedung, lantai, ruangan, aktif).
- [x] **Menu *Pengguna & Unit*** membaca/menulis `db_user.users` + `db_user.units`
      (`nama_lengkap`, `nip`, `username`, `email`, `unit_id`, `password`, `password_confirmation`).
- [x] Sinkronisasi user ke `assets_rs` (`POST /sync/users`) setelah perubahan.
- [x] CRUD departemen/unit memakai `organization_units` starterpack (type + parent).
- [ ] Ekspor karyawan CSV/XLSX (fase laporan).

### FASE 3 â€” Master aset & jenis perangkat
- [x] Migrasi `device_types`, `assets` (+ `external_id`, kolom snapshot API, `attributes JSONB`, `api_payload JSONB`).
- [x] Seeder jenis: Desktop PC, Laptop, Workstation, Printer, UPS, Scanner, Lainnya.
- [x] **Daftar aset dari API `assets_rs`** (`GET /assets`) + fallback profil lokal.
- [x] Create/update/delete aset **via API** (`POST/PUT/DELETE /assets`), profil PM otomatis (`ensureProfile`).
- [x] CRUD storage terpasang.
- [x] Assignment/release PIC (riwayat append-only, `pic_user_id` dari `db_user`).
- [x] **Serah terima (handover) via API `assets_rs`**: riwayat, form, simpan, unduh lampiran (proxy token).
- [x] Halaman detail aset (identitas API, pengguna, storage, riwayat maintenance, jadwal, follow-up, perbaikan).
- [x] Form aset dinamis (field master API + field PM lokal + field dinamis per jenis).
- [x] **Paritas `/assets` dengan legacy (D17)**: filter `q`/`asset_type_id`/`status_id`/`condition_id`/
      `location_id`/`unit_id`/`pic_user_id`/`pic_status`/`date_from`/`date_to`, `per_page` default 25,
      kolom tabel legacy (tanpa Nilai Awal & Profil PM), detail field master lengkap.
- [x] **`device_type_id` nullable (D16)** â€” tidak ditebak dari API, diisi manual admin.
- [x] Ekspor `GET /assets/export.csv` mengikuti filter + audit `export`.
- [ ] Impor Excel/CSV + template; ekspor XLSX (fase laporan).

### FASE 4 â€” Maintenance dinamis (inti)
- [ ] Migrasi seluruh tabel maintenance dinamis (Â§3.3) + transaksional (Â§3.4).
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

### FASE 5 â€” Jadwal, tindak lanjut, perbaikan
- [x] CRUD jadwal + tab mendatang/jatuh tempo/terlambat/selesai.
- [x] Assign teknisi massal; generate jadwal dari aset.
- [x] Sinkronisasi jadwal â†” maintenance.
- [x] CRUD follow-up + filter prioritas/status/PIC/terlambat.
- [x] Catat perbaikan dari follow-up/maintenance.
- [x] Notifikasi/toast & badge sidebar (jatuh tempo, follow-up terbuka).
- [x] **Scan QR tidak dibuat** (D7).

### FASE 6 â€” Spare part
- [x] **Tidak dibuat** (D7). Pemakaian spare part tetap dicatat sebagai teks pada maintenance
      (`spare_parts_needed`) dan perbaikan (`component`, `old_part`, `new_part`).

### FASE 7 â€” Laporan & dashboard
- [ ] `ReportService` 7 laporan (hasil, ringkasan, per aset, perbaikan, storage, terlambat, penggunaan per unit).
- [ ] Filter lengkap (tanggal, unit, lokasi, jenis, teknisi, status, kondisi).
- [ ] Ekspor PDF (header instansi, tanda tangan), Excel, CSV.
- [ ] Dashboard: total aset per jenis, sudah/belum maintenance, jatuh tempo/terlambat, kondisi baik/perhatian/kritis, grafik bulanan, daftar butuh tindakan.
- [ ] Filter dashboard.

### FASE 8 â€” Upload, backup, migrasi data, pengujian
- [ ] Upload aman (validasi MIME/magic bytes, ukuran, nama acak, disk privat, route berizin).
- [ ] Backup/restore PostgreSQL via UI/CLI (opsional; bisa pakai `pg_dump`).
- [ ] Migrasi data lama (opsional, dari `pm_asset_old`/dump):
  - [ ] users/roles â†’ users/roles.
  - [ ] employees/departments/work_units/locations.
  - [ ] assets + storage + assignments.
  - [ ] maintenance records + storage + battery + tasks + attachments.
  - [ ] schedules, follow-ups, repairs, spare parts.
  - [ ] mapping field PC lama â†’ definisi dinamis.
- [ ] Feature test: auth, permission, CRUD aset, form maintenance dinamis, evaluasi, transaksi rollback, jadwal, follow-up, laporan.
- [ ] Update dokumentasi & panduan instalasi.
- [ ] Hapus/arsipkan route & view lama yang tidak dipakai.

---

## 6. Struktur file target (ringkas)

```
app/
â”œâ”€â”€ Http/
â”‚   â”œâ”€â”€ Controllers/
â”‚   â”‚   â”œâ”€â”€ AuthController.php, DashboardController.php
â”‚   â”‚   â”œâ”€â”€ DirectoryUserController.php (db_user), LocationController.php
â”‚   â”‚   â”œâ”€â”€ AssetController.php (API-backed), AssetStorageController.php, AssetAssignmentController.php
â”‚   â”‚   â”œâ”€â”€ DeviceTypeController.php
â”‚   â”‚   â”œâ”€â”€ MaintenanceController.php, MaintenanceTemplateController.php
â”‚   â”‚   â”œâ”€â”€ MaintenanceScheduleController.php, FollowUpController.php, RepairController.php
â”‚   â”‚   â”œâ”€â”€ SettingController.php
â”‚   â”‚   â””â”€â”€ Admin/{UserController,RoleController,AuditController}.php
â”‚   â”œâ”€â”€ Middleware/CheckPermission.php, EnsureUserIsActive.php
â”‚   â””â”€â”€ Services/ (starterpack) + ...
â”œâ”€â”€ Models/
â”‚   â”œâ”€â”€ User, Role, Permission, OrganizationType, OrganizationUnit, ActivityLog (starter)
â”‚   â”œâ”€â”€ Location, DeviceType, Asset, AssetAssignment, AssetMovement, StorageDevice
â”‚   â”œâ”€â”€ MaintenanceFieldGroup, MaintenanceFieldDefinition, MaintenanceValueSet, MaintenanceFieldValue
â”‚   â”œâ”€â”€ MaintenanceChecklistDefinition, MaintenanceChecklistResult
â”‚   â”œâ”€â”€ MaintenanceRecord, MaintenanceSchedule, MaintenanceAttachment, HardwareThreshold
â”‚   â”œâ”€â”€ FollowUpAction, RepairRecord, AppSetting, NumberSequence
â”œâ”€â”€ Services/
â”‚   â”œâ”€â”€ Integration/{AssetsApiClient, AssetsApiException, DbUserService, DirectoryAuthenticator, InventoryService}.php
â”‚   â”œâ”€â”€ Maintenance/{MaintenanceService, DynamicFieldService, EvaluationService}.php
â”‚   â””â”€â”€ Report/{ReportService, ExcelExporter, PdfExporter}.php (fase 7)
resources/views/
â”œâ”€â”€ layouts/app.blade.php (starter, disesuaikan)
â”œâ”€â”€ dashboard.blade.php
â”œâ”€â”€ directory-users/, locations/, assets/, device-types/, handovers/, users/
â”œâ”€â”€ maintenance/{index,create,edit,show,print,_form}.blade.php
â”œâ”€â”€ maintenance-templates/
â”œâ”€â”€ schedules/, follow-ups/, repairs/
â””â”€â”€ settings/, activity-logs/
database/migrations/, database/seeders/
```

---

## 7. Matriks permission target (default)

| Permission | Admin | Manager IT | Staff IT |
|---|:-:|:-:|:-:|
| `view_dashboard` | âœ” | âœ” | âœ” |
| `asset.view` / `asset.create` / `asset.update` | âœ” | view | âœ” |
| `asset.delete` / `asset.import` | âœ” | â€“ | â€“ |
| `asset.export` | âœ” | âœ” | âœ” |
| `employee.view` / `employee.manage` | âœ” | view | âœ” |
| `directory_user.manage` (db_user) | âœ” | â€“ | â€“ |
| `master.view` / `master.manage` | âœ” | view | view |
| `maintenance.view` | âœ” | âœ” | âœ” |
| `maintenance.create` / `maintenance.update` | âœ” | â€“ | âœ” |
| `maintenance.edit_completed` / `maintenance.delete` | âœ” | â€“ | â€“ |
| `maintenance.approve` | âœ” | âœ” | â€“ |
| `attachment.upload` | âœ” | â€“ | âœ” |
| `schedule.view` / `schedule.manage` | âœ” | âœ” | âœ” |
| `followup.view` / `followup.manage` | âœ” | âœ” | âœ” |
| `sparepart.view` / `sparepart.manage` | âœ” | âœ” | âœ” |
| `report.view` / `report.export` | âœ” | âœ” | âœ” |
| `threshold.manage` / `settings.manage` | âœ” | â€“ | â€“ |
| `user.manage` / `role.manage` | âœ” | â€“ | â€“ |
| `audit.view` | âœ” | âœ” | â€“ |
| `backup.manage` | âœ” | â€“ | â€“ |
| `maintenance_template.manage` | âœ” | â€“ | â€“ |
| `view_activity_logs` (starter) | âœ” | âœ” | â€“ |

---

## 8. Kriteria penerimaan

1. `php artisan migrate --seed` + `npm run build` berhasil di DB `db_asset_it`.
2. Login memakai kredensial `db_user` berjalan; role, permission, menu, audit berjalan; 3 role default sesuai matriks.
3. CRUD aset (via API `assets_rs`), jenis perangkat, lokasi, pengguna (`db_user`), storage, assignment berjalan.
4. Form maintenance **berubah otomatis** berdasarkan jenis perangkat:
   - PC/laptop menampilkan CPU/storage/baterai/checklist PC;
   - printer menampilkan field printer;
   - UPS/scanner menampilkan field masing-masing.
5. Admin dapat menambah/mengubah field maintenance tanpa deploy kode.
6. Simpan Selesai membuat nomor, evaluasi, jadwal berikutnya, follow-up, approval, audit dalam satu transaksi.
7. Laporan 7 jenis + ekspor PDF/XLSX/CSV berjalan.
8. Semua endpoint terlindungi permission; upload hanya bisa diakses user berizin.
9. **Aset master selalu berasal dari `assets_rs`**; profil PM lokal tidak menduplikasi identitas master.
10. **Pengguna/PIC berasal dari `db_user`**; tidak ada tabel `employees` lokal.
11. **`/assets` paritas dengan pm-it lama**: filter `q`/`asset_type_id`/`status_id`/`condition_id`/
    `location_id`/`unit_id`/`pic_user_id`/`pic_status`/`date_from`/`date_to`, `per_page` default 25,
    ekspor CSV mengikuti filter, detail menampilkan seluruh field master termasuk `po`, `umur`,
    `handover_terakhir`, `harus_dicek_fisik`.
12. **Jenis perangkat PM opsional**: profil dari API dibuat dengan `device_type_id = NULL`
    (tidak ditebak), diisi manual lewat form aset.
13. Test otomatis lulus.

---

## 11. Integrasi `assets_rs` & `db_user` (revisi)

### 11.1 Alur master aset
```
Browser â†’ AssetController â†’ InventoryService â”€â”¬â†’ AssetsApiClient â†’ assets_rs (GET/POST/PUT/DELETE /assets)
                                             â””â†’ tabel `assets` (profil PM: hostname, spesifikasi, kesehatan, jadwal)
```
- `GET /assets` (list) memakai parameter API legacy: `q`, `asset_type_id`, `status_id`, `condition_id`,
  `location_id`, `pic_user_id`, `unit_id`, `date_from`, `date_to`, `pic_status`, `page`, `per_page`
  (`per_page` default 25, min 5, maks 100).
- Setiap baris API dipetakan ke objek tampilan (`viewRow`) dan digabung dengan profil PM lokal
  (kesehatan, jadwal berikutnya) bila profilnya sudah ada. **Profil tidak dibuat otomatis saat list** â€”
  hanya dibaca, agar 3.826 aset tidak menghasilkan ribuan baris lokal.
- Snapshot mentah API disimpan di `assets.api_payload` (jsonb) saat profil dibuat/disegarkan, sehingga
  field yang tidak punya kolom sendiri (`kode`, `umur`, `handover_terakhir`, `asset_type_id`, dll.)
  tetap dapat ditampilkan tanpa memanggil API berulang.
- Halaman detail memanggil `GET /assets/{id}` untuk menyegarkan snapshot (`refresh`).
- Create/update/delete: panggil API dulu, baru sinkron profil lokal. Jika API gagal, tidak ada perubahan lokal.
- **Jenis perangkat PM tidak ditebak dari API**: `device_type_id` nullable di master, tetapi **wajib
  dipilih eksplisit** di form maintenance. Bila profil belum punya jenis, `/maintenance/create`
  menampilkan langkah "Tentukan Jenis Perangkat" (select kosong, tanpa default); pilihan disimpan ke
  profil lokal (`assets.device_type_id` + `has_battery`) saat maintenance disimpan. Field/checklist/
  threshold dinamis dirender berdasarkan jenis tersebut.
- Ekspor `GET /assets/export.csv` menarik seluruh halaman (maks 100Ã—100) dengan filter yang sama.

### 11.2 Alur pengguna/PIC
```
Browser â†’ DirectoryUserController â†’ DbUserService â†’ PostgreSQL `db_user` (users, units)
                                              â””â†’ AssetsApiClient->syncUsers() (best effort)
```
- Field form: `nama_lengkap`, `nip`, `username`, `email`, `unit_id`, `password`, `password_confirmation`.
- Validasi unik: `username`, `email`, `nip` (kecuali dirinya saat update).
- Password di-hash bcrypt; saat update boleh kosong (tidak diubah).
- Hapus user ditolak bila masih menjadi PIC aset (cek lokal + `GET /assets?pic_user_id=`).
- Aset & penugasan menyimpan snapshot PIC agar riwayat tidak berubah saat user dihapus/diubah.

### 11.2a Alur serah terima (handover)
```
Browser â†’ HandoverController â†’ InventoryService â”€â”¬â†’ AssetsApiClient â†’ POST /assets/{id}/handovers
                                                â”‚                    GET  /assets/{id}/handovers
                                                â”‚                    GET  /handover-options
                                                â””â†’ refresh snapshot PIC profil lokal
Browser â†’ GET /handovers/{id}/attachment â†’ AssetsApiClient (Basic Auth) â†’ stream ke browser
```
- Form: `to_user_id` (wajib, dari `db_user`), `handover_date` (wajib), `location_id`, `condition_id`,
  `status_id`, `notes`, `attachment` (PDF/JPG/PNG â‰¤5 MB).
- Lampiran dikirim sebagai multipart; tanpa lampiran dikirim sebagai JSON (sama seperti pm-it lama).
- Riwayat dibaca per halaman dari API; nomor dokumen diambil dari `data.document_number`.
- Unduhan lampiran selalu lewat server agar kredensial API tidak terekspos.
- Aset tanpa `external_id` (profil lokal/demo) tidak dapat membuat serah terima.
- Setiap serah terima dicatat ke `activity_logs` (event `handover`).

### 11.3 Ketahanan (resilience)
| Kondisi | Perilaku |
|---|---|
| `ASSETS_API_USERNAME` / `ASSETS_API_PASSWORD` kosong | Daftar memakai profil lokal, banner peringatan |
| API timeout / 5xx | Fallback profil lokal + banner error, bukan HTTP 500 |
| `db_user` tidak tersedia | Halaman *Pengguna & Unit* menampilkan pesan konfigurasi; dropdown PIC kosong; login memakai salinan hash lokal |
| Lampiran serah terima gagal diambil | HTTP 404/502 dengan pesan API, halaman lain tetap normal |
| `POST /sync/users` gagal | CRUD tetap sukses, pesan peringatan ditampilkan |
| User `db_user` valid tapi belum diberi akses | Login ditolak dengan pesan "belum memiliki akses ke aplikasi ini" |

### 11.5 Alur autentikasi (kredensial `db_user`)
```
Browser â†’ POST /login (login, password)
   â†’ DirectoryAuthenticator::attempt()
        â”œâ†’ DbUserService::findForLogin()   â†’ db_user.users (username/email, case-insensitive)
        â”œâ†’ DbUserService::verifyPassword() â†’ Hash::check(hash db_user)
        â”œâ†’ resolveProfile()                â†’ users lokal (db_user_id / adopsi akun lama)
        â”‚     â””â†’ bila belum ada & DB_USER_AUTO_PROVISION=true â†’ provision(role default)
        â”œâ†’ cek is_active + isLocked (profil lokal)
        â””â†’ salin identitas + hash ke profil lokal, reset failed_attempts, catat last_login_at
```
- `/users` = **manajemen akses**, bukan manajemen kredensial: pilih user `db_user`, tetapkan role, aktif/nonaktif.
- `/profile` ganti password â†’ `DbUserService::changePassword()` (tulis ke `db_user`) + salinan hash lokal.
- Bila `db_user` mati, login jatuh ke `fallbackAttempt()` memakai salinan hash terakhir di `users`.
- Seeder `DatabaseSeeder` menautkan `admin` ke `db_user` #1 (password `rsazra`).

### 11.4 Pengujian
- Diuji otomatis: `GET /master/options`, `GET /assets`, koneksi `db_user`, login `admin`/`rsazra`,
  penolakan password salah, penolakan akun tanpa akses, pemberian akses via `/users`, seluruh halaman web (200).
- Diuji manual (smoke GET, sesi login nyata):
  - filter `/assets`: tanpa filter 3.826 baris; `q=KIEV` 17; `asset_type_id=5` 1.655; `status_id=8` 1;
    `condition_id=1` 605; `location_id=48` 4; `pic_status=unlinked` 1.215; `date_from`/`date_to` 901;
  - `per_page=25` â†’ 25 baris, `per_page=50` â†’ 50 baris;
  - detail aset, form edit, form create, riwayat serah terima â†’ HTTP 200;
  - `GET /assets/export.csv?status_id=8` â†’ CSV 1 baris data + header, audit `export` tercatat;
  - aset hasil `ensureProfile` baru memiliki `device_type_id = NULL` dan `api_payload` lengkap.
  - maintenance: `/maintenance/create` (picker) 200; `?asset_id=4` menampilkan langkah
    "Tentukan Jenis Perangkat" tanpa preselect; `?asset_id=4&device_type_id=2` menampilkan grup
    CPU + Storage + Baterai + checklist legacy (termasuk `CHARGER`); `?asset_id=1&device_type_id=1`
    menampilkan CPU + Storage tanpa grup baterai; `/maintenance/1/edit` menampilkan select jenis.
  - simpan + selesaikan record Laptop: `device_type_snapshot=Laptop`, `assets.device_type_id` terisi,
    `has_battery=1`, evaluasi `cpu_temp_c` 92 â†’ PERHATIAN (ambang laptop 90/98),
    `storage_health_percent` SSD 65 â†’ KRITIS (ambang 90/70), HDD 95 â†’ BAIK,
    `battery_health_percent` 55 â†’ KRITIS, `next_maintenance_date` = tanggal + interval.
- **Tidak** diuji otomatis: `POST`/`PUT`/`DELETE` ke API produksi (sesuai instruksi D13).

---

## 12. Risiko & mitigasi

| Risiko | Mitigasi |
|---|---|
| Desain EAV terlalu kompleks / query lambat | index `(value_set_id, field_code)`, `(maintenance_record_id)`, `(field_definition_id)`; cache definisi; hindari query N+1 |
| Data lama tidak cocok dengan model baru | migrasi bertahap + script mapping field PC lama â†’ definisi; validasi jumlah baris |
| Field dinamis membingungkan user | template awal yang rapi, help text, dependency, preview form |
| Laporan dinamis sulit | laporan inti memakai kolom umum + detail dinamis per record; ekspor mengikuti definisi |
| PDF/Excel belum ada | tambah library di Fase 0/7 |
| Waktu pengerjaan besar | kerjakan per fase, verifikasi tiap fase |
| API `assets_rs` mati saat operasional | fallback profil lokal + banner; CRUD master dinonaktifkan bila token kosong |
| `db_user` tidak dapat diakses | pesan konfigurasi eksplisit; PIC memakai snapshot terakhir; login memakai salinan hash lokal |
| Kredensial terpusat di `db_user` | perubahan password hanya di satu tempat; salinan hash lokal disegarkan setiap login sukses |
| Perbedaan struktur `db_user` di server lain | query dipusatkan di `DbUserService`; sesuaikan nama tabel/kolom di satu tempat |
| Data master berubah di API saat PM berjalan | snapshot disimpan di record maintenance; refresh hanya di halaman detail |

---

## 13. Urutan eksekusi (aktual)

1. Fase 0 + 1 (fondasi, auth, RBAC, settings) â€” selesai.
2. Fase 2 + 3 (master data, aset API-backed, pengguna `db_user`) â€” selesai.
3. Fase 4 (maintenance dinamis) â€” selesai.
4. Fase 5 (jadwal, follow-up, perbaikan) â€” selesai.
5. Fase 6 (spare part) â€” tidak dibuat (D7).
6. Fase 7 (laporan, dashboard lanjutan) â€” berikutnya.
7. Fase 8 (backup, pengujian, dokumentasi) â€” sebagian.
8. Revisi paritas `/assets` + jenis perangkat opsional (D16, D17) â€” selesai:
   - migrasi `device_type_id` nullable + `api_payload` (jsonb);
   - tebakan jenis perangkat dihapus, profil lama dibersihkan;
   - filter legacy lengkap + `per_page` 25;
   - detail aset menampilkan seluruh field master (termasuk `umur`, `po`, `handover_terakhir`);
   - kolom tabel **Nilai Awal** & **Profil PM** dihapus;
   - ekspor CSV `/assets/export.csv` + audit `export`.
9. Sisa pekerjaan teknis: rapikan `pint` pada file lama starterpack, perbaiki
   `tests/Feature/ExampleTest.php` (kini `/` redirect ke `/login`), lanjut Fase 7.

> **Catatan:** keputusan ada di `03-KEPUTUSAN-FITUR.md`; integrasi `assets_rs` & `db_user` mengikuti D11â€“D17.
