# 01 — Task Pembelajaran Sistem Lama (`pm-it`)

> Status: **SELESAI DIPELAJARI (analisis statis + restore dump ke DB uji)**
> Tanggal: 2026-12-06
> Sumber lama: `D:\Pemrograman\kerjaan\asset-it\pm-it`
> Tujuan baru: `D:\Pemrograman\kerjaan\asset-it\starterpack-laravel` (Laravel 12 + PostgreSQL)

Dokumen ini mencatat **apa saja yang dipelajari**, **dari file mana**, dan **temuan penting**
sebelum rewrite. Rencana pengerjaan ada di `02-RENCANA-REWRITE.md`, keputusan yang menunggu
jawaban ada di `03-KEPUTUSAN-FITUR.md`.

---

## 1. Ringkasan stack lama vs baru

| Aspek | `pm-it` (lama) | `starterpack-laravel` (target) |
|---|---|---|
| Bahasa/Framework | Node.js 22 + Express 5 | PHP 8.3 + Laravel 12.69 |
| Database | PostgreSQL (`db_pmit` di `.env`, dump asli bernama `pm_asset`) | PostgreSQL (`db_asset_it`, `.env` saat ini salah tulis `db_asseta_it`) |
| View | EJS + Bootstrap 5 + Chart.js | Blade + Tailwind CSS v4 + Alpine.js + Chart.js |
| Auth/RBAC | Session Express + tabel `roles/permissions/role_permissions` | Laravel Auth + `roles/permissions/role_permission` (sudah ada) |
| Audit | `audit_logs` + `services/audit.js` | `activity_logs` + `Auditable` trait + `ActivityLogService` (sudah ada) |
| Migrasi | Runner JS sendiri (`database/migrate.js`) | Artisan migration |
| Upload | Multer, folder `storage/uploads` | Laravel Storage + validasi |
| Export | ExcelJS, PDFKit, CSV manual | Perlu library PHP (PhpSpreadsheet / DomPDF) — **belum dipasang** |

---

## 2. Checklist task pembelajaran (semua selesai)

### T1 — Entry point, konfigurasi & arsitektur aplikasi lama
**File yang dipelajari**
- `pm-it/README.md`
- `pm-it/package.json`
- `pm-it/.env`, `pm-it/.env.example`
- `pm-it/src/app.js`, `pm-it/src/server.js`
- `pm-it/src/config/index.js`, `pm-it/src/config/db.js`, `pm-it/src/config/permissions.js`, `pm-it/src/config/menu.js`
- `pm-it/docs/ARSITEKTUR.md`

**Temuan**
- Express 5, sesi PostgreSQL (`connect-pg-simple`), Helmet/CSP, CSRF, rate limit login, idle timeout.
- Semua route dilindungi `requireLogin`; otorisasi per endpoint dengan `can('permission.code')`.
- Menu sidebar digerakkan `config/menu.js` + permission; pola ini bisa dipindah ke `config/menu.php` (sudah ada di starterpack).
- Stack lama mendukung MySQL & PostgreSQL. Target baru cukup PostgreSQL.
- `docs/ARSITEKTUR.md` sudah memuat ERD dan aturan bisnis — sumber utama desain.

### T2 — Struktur database, relasi, constraint, dan seed
**File yang dipelajari**
- `pm-it/database/migrations/sql/pgsql/2026_01_01_000001_create_core_schema.sql` (633 baris)
- `pm-it/database/migrations/2026_01_01_00000{1..12}_*.js`
- `pm-it/database/migrations/sql/pgsql/2026_01_01_00001{1,2}_*.sql`
- `pm-it/database/migrations/helpers.js`
- `pm-it/database/seeders/*.js` (Permission, Role, Admin, Setting, HardwareThreshold, MaintenanceInterval, TaskDefinition, Demo)
- `pm-it/database/migrate.js`, `pm-it/database/seed.js`, `pm-it/database/demo.js`
- `pm-it/db_pmit.sql` (dump PostgreSQL custom format, DB asli `pm_asset`)

**Tabel yang ada (inti + pendukung)**
`roles`, `permissions`, `role_permissions`, `users`, `departments`, `work_units`,
`locations`, `employees`, `assets`, `asset_assignments`, `asset_movements`,
`storage_devices`, `maintenance_intervals`, `hardware_thresholds`, `app_settings`,
`task_definitions`, `number_sequences`, `maintenance_schedules`, `maintenance_records`,
`maintenance_storage_readings`, `maintenance_battery_readings`, `maintenance_tasks`,
`maintenance_attachments`, `repair_records`, `follow_up_actions`, `user_complaints`,
`spare_parts`, `spare_part_movements`, `audit_logs`, `sessions`,
`schema_migrations`, `demo_registry`, `agent_tokens`, `agent_readings`.

**Relasi utama**
- `departments 1—N work_units`; `work_units N—1 locations`; `employees N—1 work_units/locations`.
- `users N—1 roles`; `users 0/1—1 employees`; `users N—1 role` untuk login tim IT.
- `assets N—1 locations`; `assets N—1 employees/departments/work_units` (snapshot pengguna saat ini).
- `assets 1—N asset_assignments` (PENGGUNA_UTAMA / PIC_UNIT, append-only + `is_current`).
- `assets 1—N asset_movements` (jejak pindah pengguna/unit/lokasi/status).
- `assets 1—N storage_devices`; `maintenance_records 1—N maintenance_storage_readings` → `storage_devices`.
- `maintenance_schedules 0/1—1 maintenance_records`; `assets 1—N maintenance_schedules`.
- `maintenance_records 1—N maintenance_tasks` → `task_definitions`.
- `maintenance_records 1—1 maintenance_battery_readings`.
- `maintenance_records 1—N maintenance_attachments`.
- `maintenance_records 1—N follow_up_actions`; `user_complaints 1—N follow_up_actions`.
- `follow_up_actions 1—N repair_records`; `assets 1—N repair_records`.
- `spare_parts 1—N spare_part_movements` → asset/maintenance record.
- `hardware_thresholds` tidak punya FK; dipilih berdasarkan parameter + jenis/antarmuka/merek/pola model.

**Aturan data penting**
- `NULL = tidak diperiksa / tidak berlaku / tidak tersedia`; tidak boleh diganti `0`.
- Riwayat maintenance menyimpan **snapshot** identitas aset/pengguna/unit/lokasi.
- Soft delete (`deleted_at`) pada aset, karyawan, user, maintenance, jadwal, lampiran, follow-up, perbaikan, spare part.
- Nomor maintenance `PM-YYYYMM-0001` dari `number_sequences` di dalam transaksi.
- Data dump asli yang diuji: 6 aset, 1 maintenance, 1 user, 1 jadwal, 0 karyawan/unit/lokasi.
  Artinya **data produksi lokal nyaris kosong**; migrasi data bukan beban besar.

### T3 — Auth, RBAC, akun, role, audit
**File yang dipelajari**
- `pm-it/src/routes/auth.js`
- `pm-it/src/middleware/auth.js`, `security.js`, `respond.js`
- `pm-it/src/routes/admin.js`
- `pm-it/src/services/users.js`, `audit.js`
- `pm-it/src/views/auth/login.ejs`, `auth/password.ejs`
- `pm-it/src/views/admin/users.ejs`, `admin/roles.ejs`, `admin/audit.ejs`
- `pm-it/src/config/permissions.js`

**CRUD/behavior**
- Login username + password bcrypt, lockout `failed_attempts`/`locked_until`, `must_change_password`, ganti password.
- Role default: `ADMIN`, `MANAGER_IT`, `IT_STAFF`. Permission granular ±33 kode.
- Admin: CRUD akun, reset password, unlock, kelola permission role (matriks), audit log.
- Role Administrator selalu penuh.

### T4 — Master aset (PC) — CRUD lokal
**File yang dipelajari**
- `pm-it/src/routes/assets.js`
- `pm-it/src/services/assets.js`, `quickAsset.js`, `assignments.js`
- `pm-it/src/views/assets/index.ejs`, `form.ejs`, `show.ejs`, `import.ejs`, `labels.ejs`
- `pm-it/public/js/asset-form.js`, `list-tools.js`
- Migrasi `2026_01_01_000006_add_ssd_presence.js`, `000012_integration_profiles.js`

**CRUD/behavior**
- List dengan pencarian, filter (jenis, status, kesehatan, unit, lokasi, due), sorting, pagination.
- Create/update: data inventaris, foto, lokasi, garansi, kondisi, status, punya baterai, interval khusus.
- Kode aset otomatis bila kosong; hostname default = kode aset.
- CRUD storage terpasang; assignment/release pengguna & PIC unit (riwayat append-only).
- Impor Excel/CSV + template, ekspor CSV/XLSX, label QR, halaman detail 10 tab.
- Soft delete.

### T5 — Jalur aset eksternal (integrasi `assets_rs` / `db_user`)
**File yang dipelajari**
- `pm-it/src/routes/inventory.js`
- `pm-it/src/services/inventory.js`, `assetsApi.js`
- `pm-it/src/views/inventory/*.ejs`
- `pm-it/docs/TASK-INTEGRASI.md`
- `pm-it/.env` (ASSETS_API_*, DB_USER_*)

**Temuan**
- Ada dua jalur aset: `/assets` (profil PM lokal) dan `/inventory` (master aset via API `assets_rs`).
- `/inventory` dipertahankan sebagai alias redirect ke `/assets`; jika API aktif, `/assets` menampilkan gabungan aset API + profil PM lokal.
- Integrasi memakai `external_id` + kolom snapshot (`asset_name`, `unit_*`, `pic_*`, `location_label`, `condition_label`).
- **Sesuai instruksi pengguna: integrasi API aset & sistem user TIDAK dibawa ke rewrite.**

### T6 — Pengguna PC, karyawan, unit kerja, lokasi
**File yang dipelajari**
- `pm-it/src/routes/users.js` (jalur `db_user`, terbaru)
- `pm-it/src/routes/employees.js` (jalur karyawan/PC lama)
- `pm-it/src/routes/org.js`
- `pm-it/src/services/users.js`, `assignments.js`
- `pm-it/src/views/users/*.ejs`, `employees/*.ejs`, `org/index.ejs`, `data-settings/index.ejs`
- `pm-it/src/routes/data-settings.js`

**CRUD/behavior**
- Dua konsep yang berbeda:
  1. **Akun login tim IT** (`users` + role) — hanya IT.
  2. **Pengguna PC / karyawan** (`employees`, tanpa akun) — pemakai perangkat.
- `/employees`: CRUD karyawan (NIK, nama, jabatan, unit, lokasi, ruangan, email, atasan, status), penugasan perangkat.
- `/org`: CRUD departemen, unit kerja, lokasi (tab), PIC unit.
- `/users` versi baru: CRUD user `db_user` (nama, NIP, username, email, unit, password) — **tidak dibawa**.
- Pengaturan Data: unit kerja, lokasi, format kode aset.

### T7 — Preventive maintenance (form + simpan + evaluasi)
**File yang dipelajari**
- `pm-it/src/routes/maintenance.js`
- `pm-it/src/services/maintenance.js` (405 baris)
- `pm-it/src/services/evaluation.js` (248 baris)
- `pm-it/src/views/maintenance/form.ejs`, `show.ejs`, `index.ejs`, `_storage.ejs`
- `pm-it/public/js/maintenance-form.js`
- `pm-it/database/seeders/TaskDefinitionSeeder.js`, `HardwareThresholdSeeder.js`, `SettingSeeder.js`
- Migrasi `000005_single_documentation.js`, `000006_add_ssd_presence.js`

**CRUD/behavior**
- Nomor otomatis per bulan; auto-fill aset/pengguna/unit/lokasi (read-only) + snapshot.
- Data pemeriksaan PC: suhu CPU, beban, alat ukur; multi SSD & HDD (kapasitas, suhu, health, used %, SMART, alat); baterai laptop (health, design/full capacity, cycle count, status); checklist perawatan fisik 3 status; kondisi fisik; kondisi akhir; temuan/tindakan/rekomendasi/spare part; tindak lanjut; jadwal berikutnya; dokumentasi.
- Aksi: Draft / Selesai / Selesai & Cetak; validasi ketat saat Selesai; konfirmasi bila perlu tindak lanjut.
- Simpan **satu transaksi**: record + storage + baterai + checklist + lampiran + sinkron jadwal + tindak lanjut + audit. Gagal → rollback + hapus file.
- Saat Selesai: update status aset (hanya record selesai terbaru), tutup jadwal terbuka, buat jadwal berikutnya, persingkat interval untuk PERHATIAN/KRITIS, buat follow-up otomatis.
- Approval Manager IT (`approval_mode`: SEMUA / KRITIS / TIDAK).
- Evaluasi: threshold paling spesifik (model > merek > antarmuka > jenis > umum); status akhir = level terburuk; SMART tidak tersedia bukan otomatis baik; deteksi penurunan signifikan.
- **Batasan lama: field pemeriksaan di-hardcode untuk PC/laptop.** Halaman `perangkat-lain` (printer/UPS/scanner) masih placeholder "menunggu persetujuan".

### T8 — Jadwal, tindak lanjut, perbaikan, keluhan
**File yang dipelajari**
- `pm-it/src/routes/schedules.js`, `followups.js`, `complaints.js`, `self.js`, `scan.js`
- `pm-it/src/views/schedules/index.ejs`, `followups/index.ejs`, `complaints/index.ejs`, `scan/*.ejs`
- `pm-it/src/services/notifications.js`, `assignments.js`
- `pm-it/public/js/scan.js`

**CRUD/behavior**
- Jadwal: tab mendatang/jatuh tempo/terlambat/selesai; buat/ubah/hapus; assign teknisi massal; generate otomatis dari aset; sinkron dengan maintenance.
- Tindak lanjut: CRUD (judul, deskripsi, prioritas, status, PIC, target, resolusi), filter, auto-generate dari maintenance, review.
- Perbaikan (`repair_records`): catat perbaikan/penggantian/upgrade, biaya, vendor, komponen, spare part.
- Keluhan pengguna & portal self-service: **sudah retire** (permission dihapus) — tidak perlu dibawa.
- Scan QR: cari aset via kode/QR, lihat detail, pindah pengguna/unit/lokasi.

### T9 — Laporan & ekspor
**File yang dipelajari**
- `pm-it/src/services/reports.js`
- `pm-it/src/services/exporter.js`, `printing.js`
- `pm-it/src/routes/reports.js`
- `pm-it/src/views/reports/index.ejs`, `maintenance/show.ejs`
- `pm-it/docs/ARSITEKTUR.md` bagian laporan

**7 jenis laporan**
1. Tabel Hasil Maintenance
2. Ringkasan Kondisi Perangkat
3. Riwayat Maintenance per Aset
4. Daftar Perangkat Perlu Perbaikan
5. Perangkat Membutuhkan Penggantian Storage
6. Daftar Maintenance Terlambat
7. Penggunaan PC per Unit Kerja

**Output**: PDF (header instansi, filter, ringkasan, tabel, tanda tangan), Excel (sheet + styling), CSV; laporan per maintenance (cetak).

### T10 — Spare part
**File yang dipelajari**
- `pm-it/database/migrations/sql/pgsql/2026_01_01_000011_create_spare_parts.sql`
- `pm-it/src/routes/spareparts.js`
- `pm-it/src/views/spareparts/index.ejs`, `show.ejs`, `_modals.ejs`

**CRUD/behavior**
- Master barang (nama, kategori, satuan, stok, stok minimum, catatan).
- Mutasi MASUK / KELUAR / KOREKSI; stok tidak boleh minus; `stock_after` dicatat.
- Pemakaian dapat dikaitkan ke aset & record maintenance; riwayat tidak dapat diubah.

### T11 — Administrasi sistem
**File yang dipelajari**
- `pm-it/src/routes/admin.js`, `backup.js`, `files.js`
- `pm-it/src/services/settings.js`, `backup.js`, `uploads.js`, `audit.js`
- `pm-it/src/views/admin/thresholds.ejs`, `settings.ejs`, `backup.ejs`, `agent.ejs`
- `pm-it/scripts/backup.js`, `restore.js`, `reset-admin.js`
- `pm-it/public/js/app.js`, `ui.js`

**CRUD/behavior**
- Threshold hardware per parameter + konteks + arah; interval per jenis perangkat; checklist `task_definitions`.
- Pengaturan sistem (due soon, smart unavailable, ambang signifikan, approval mode, interval perhatian/kritis, auto follow-up, batas suhu, password policy, nama instansi, public URL).
- Akun/role/permission, audit log, backup/restore (pg_dump/psql), upload aman (magic bytes, nama acak, akses via route berizin), demo data load/remove.
- Fitur Agent hardware sudah dihapus (tabel dibiarkan) — **tidak dibawa**.

### T12 — Starterpack Laravel (target)
**File yang dipelajari**
- `starterpack-laravel/composer.json`, `package.json`, `.env`
- `starterpack-laravel/routes/web.php`
- `starterpack-laravel/app/Models/{User,Role,Permission,OrganizationType,OrganizationUnit,ActivityLog}.php`
- `starterpack-laravel/app/Http/Controllers/*.php`
- `starterpack-laravel/app/Http/Middleware/CheckPermission.php`
- `starterpack-laravel/app/Http/Services/UserService.php`, `OrganizationUnitService.php`
- `starterpack-laravel/app/Services/ActivityLogService.php`, `app/Traits/Auditable.php`
- `starterpack-laravel/app/Providers/AppServiceProvider.php`
- `starterpack-laravel/database/migrations/*.php`, `database/seeders/*.php`
- `starterpack-laravel/resources/views/layouts/app.blade.php`, `components/*`, `config/menu.php`
- `starterpack-laravel/resources/css/app.css`, `vite.config.js`

**Yang sudah tersedia**
- Laravel 12, Tailwind v4, Alpine, Chart.js lokal, layout sidebar responsif.
- Auth login/register/logout, profil.
- RBAC: `roles`, `permissions`, `role_permission`, middleware `permission:...`, UI role matrix.
- Users CRUD + role + organization unit + NIK/username.
- Organization types & units (hierarki parent/child, head, members).
- Activity logs + Auditable trait (create/update/delete).
- Toast, komponen tabel/form/searchable select/chart, pagination.
- DB `db_asset_it` sudah dibuat tetapi **kosong**; `.env` salah nama (`db_asseta_it`) → perlu diperbaiki.

---

## 3. Inventaris CRUD lama → target (ringkas)

| Modul lama | Route lama | CRUD | Target Laravel |
|---|---|---|---|
| Auth | `/login`, `/password` | login, logout, ganti password | `AuthController` (sudah ada) + ganti password |
| Dashboard | `/` | read statistik | `DashboardController` (perlu diperluas) |
| Aset | `/assets` | list, create, update, delete, import, export, foto, storage, assign/release, label | `AssetController`, `AssetStorageController`, `AssetAssignmentController` |
| Inventaris API | `/inventory` | list, CRUD via API, handover | **tidak dibawa** |
| Pengguna PC | `/employees` | list, create, update, delete, detail, ekspor | `EmployeeController` |
| Organisasi | `/org`, `/pengaturan` | CRUD departemen/unit/lokasi | `OrganizationUnitController` (starter) + `LocationController` |
| Maintenance | `/maintenance` | list, form, create, update, delete, approve, print, ekspor | `MaintenanceController`, service transaksi, form dinamis |
| Jadwal | `/schedules` | list, create, update, delete, bulk assign, generate | `MaintenanceScheduleController` |
| Tindak lanjut | `/follow-ups` | list, create, update | `FollowUpController` |
| Perbaikan | `/follow-ups/repairs` | create | `RepairController` |
| Spare part | `/spare-parts` | CRUD + mutasi | `SparePartController` |
| Laporan | `/reports` | read + ekspor PDF/XLSX/CSV | `ReportController` + `ReportService` |
| Scan QR | `/scan`, `/s/:id` | read + pindah | `AssetScanController` |
| Admin | `/admin/*` | user, role, threshold, interval, task, settings, audit, backup | controller masing-masing |
| File | `/files/:id` | stream berizin | `AttachmentController` |

---

## 4. Temuan penting yang memengaruhi rewrite

1. **Field maintenance PC masih hardcoded** di service/DB/view. Permintaan baru: input dinamis per jenis perangkat (PC, printer, UPS, scanner, dll.). Ini kebutuhan utama rewrite.
2. **Jenis perangkat masih enum** (`Desktop PC`, `Laptop`, `Workstation`, `Lainnya`) dan dipakai di banyak tempat (interval, threshold, checklist, form). Perlu master `device_types`.
3. **`task_definitions.applies_to` hanya SEMUA/LAPTOP/DESKTOP.** Perlu jadi `device_type_id` nullable + grup.
4. **Tabel maintenance PC-spesifik**: `maintenance_storage_readings`, `maintenance_battery_readings`, kolom `cpu_temp_c`, `ssd_presence`, `hdd_presence`. Untuk multi-jenis, perlu model field dinamis.
5. **Dua jalur aset** (`/assets` lokal vs `/inventory` API) membingungkan. Rewrite hanya satu jalur lokal.
6. **Integrasi `assets_rs` & `db_user` tidak diperlukan** (instruksi pengguna). Hapus `external_id`, snapshot API, `assetsApi`, `inventory` API dari target.
7. **Keluhan pengguna/portal self-service sudah retire** — jangan dibawa.
8. **Agent hardware sudah dihapus** — jangan dibawa.
9. **Dashboard & laporan bergantung pada unit/departemen.** Target perlu memutuskan pemetaan ke `organization_units` starterpack.
10. **Dump lama `db_pmit.sql`** berisi database `pm_asset` (bukan `db_pmit`), isinya demo kecil (6 aset, 1 maintenance). Migrasi data bisa dilakukan opsional.
11. **Nama database di `.env` starterpack salah** (`db_asseta_it`); database yang ada bernama `db_asset_it`.
12. **Belum ada library PDF/Excel di starterpack.** Perlu tambah `phpoffice/phpspreadsheet` dan `barryvdh/laravel-dompdf` (atau `dompdf/dompdf`) saat fase laporan.

---

## 5. File sumber yang tidak perlu dipelajari lebih lanjut

- `pm-it/agent/*` — fitur agent sudah dihapus.
- `pm-it/src/services/{agent,assetsApi,inventory,network,tls}.js` — integrasi API/TLS; tidak dibawa.
- `pm-it/src/routes/{inventory,self,complaints,agentApi}.js` — API/portal retire.
- `pm-it/src/views/{inventory,self,complaints,admin/agent}/*` — tidak dibawa.
- `pm-it/scripts/*.bat` — utilitas Windows lama.
