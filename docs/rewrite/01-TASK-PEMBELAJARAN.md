# 01 â€” Task Pembelajaran Sistem Lama (`pm-it`)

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
| Export | ExcelJS, PDFKit, CSV manual | Perlu library PHP (PhpSpreadsheet / DomPDF) â€” **belum dipasang** |

---

## 2. Checklist task pembelajaran (semua selesai)

### T1 â€” Entry point, konfigurasi & arsitektur aplikasi lama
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
- `docs/ARSITEKTUR.md` sudah memuat ERD dan aturan bisnis â€” sumber utama desain.

### T2 â€” Struktur database, relasi, constraint, dan seed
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
- `departments 1â€”N work_units`; `work_units Nâ€”1 locations`; `employees Nâ€”1 work_units/locations`.
- `users Nâ€”1 roles`; `users 0/1â€”1 employees`; `users Nâ€”1 role` untuk login tim IT.
- `assets Nâ€”1 locations`; `assets Nâ€”1 employees/departments/work_units` (snapshot pengguna saat ini).
- `assets 1â€”N asset_assignments` (PENGGUNA_UTAMA / PIC_UNIT, append-only + `is_current`).
- `assets 1â€”N asset_movements` (jejak pindah pengguna/unit/lokasi/status).
- `assets 1â€”N storage_devices`; `maintenance_records 1â€”N maintenance_storage_readings` â†’ `storage_devices`.
- `maintenance_schedules 0/1â€”1 maintenance_records`; `assets 1â€”N maintenance_schedules`.
- `maintenance_records 1â€”N maintenance_tasks` â†’ `task_definitions`.
- `maintenance_records 1â€”1 maintenance_battery_readings`.
- `maintenance_records 1â€”N maintenance_attachments`.
- `maintenance_records 1â€”N follow_up_actions`; `user_complaints 1â€”N follow_up_actions`.
- `follow_up_actions 1â€”N repair_records`; `assets 1â€”N repair_records`.
- `spare_parts 1â€”N spare_part_movements` â†’ asset/maintenance record.
- `hardware_thresholds` tidak punya FK; dipilih berdasarkan parameter + jenis/antarmuka/merek/pola model.

**Aturan data penting**
- `NULL = tidak diperiksa / tidak berlaku / tidak tersedia`; tidak boleh diganti `0`.
- Riwayat maintenance menyimpan **snapshot** identitas aset/pengguna/unit/lokasi.
- Soft delete (`deleted_at`) pada aset, karyawan, user, maintenance, jadwal, lampiran, follow-up, perbaikan, spare part.
- Nomor maintenance `PM-YYYYMM-0001` dari `number_sequences` di dalam transaksi.
- Data dump asli yang diuji: 6 aset, 1 maintenance, 1 user, 1 jadwal, 0 karyawan/unit/lokasi.
  Artinya **data produksi lokal nyaris kosong**; migrasi data bukan beban besar.

### T3 â€” Auth, RBAC, akun, role, audit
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
- Role default: `ADMIN`, `MANAGER_IT`, `IT_STAFF`. Permission granular Â±33 kode.
- Admin: CRUD akun, reset password, unlock, kelola permission role (matriks), audit log.
- Role Administrator selalu penuh.
- **Implementasi baru (D15):** kredensial tidak lagi disimpan di tabel `users` PM. Login diverifikasi ke `db_user.users`
  (lihat Â§6.6); menu `/users` menjadi pemberian akses aplikasi (pilih user `db_user` + role + status).

### T4 â€” Master aset (PC) â€” CRUD lokal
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

### T5 â€” Jalur aset eksternal (integrasi `assets_rs` / `db_user`)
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
- **REVISI KEPUTUSAN:** integrasi API aset & sistem user **DIBawa** ke rewrite (lihat `03-KEPUTUSAN-FITUR.md` D11â€“D13). Detail teknis ada di Â§6.

### T6 â€” Pengguna PC, karyawan, unit kerja, lokasi
**File yang dipelajari**
- `pm-it/src/routes/users.js` (jalur `db_user`, terbaru)
- `pm-it/src/routes/employees.js` (jalur karyawan/PC lama)
- `pm-it/src/routes/org.js`
- `pm-it/src/services/users.js`, `assignments.js`
- `pm-it/src/views/users/*.ejs`, `employees/*.ejs`, `org/index.ejs`, `data-settings/index.ejs`
- `pm-it/src/routes/data-settings.js`

**CRUD/behavior**
- Dua konsep yang berbeda:
  1. **Akun login tim IT** (`users` + role) â€” hanya IT.
  2. **Pengguna PC / PIC** (`db_user.users`, tanpa akun login di PM-IT) â€” pemakai perangkat.
- `/employees`: CRUD karyawan (NIK, nama, jabatan, unit, lokasi, ruangan, email, atasan, status), penugasan perangkat.
- `/org`: CRUD departemen, unit kerja, lokasi (tab), PIC unit.
- `/users` versi baru: CRUD user `db_user` (nama, NIP, username, email, unit, password) â€” **DIBawa** ke rewrite sebagai menu *Pengguna & Unit*.
- Pengaturan Data: unit kerja, lokasi, format kode aset.

### T7 â€” Preventive maintenance (form + simpan + evaluasi)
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
- Simpan **satu transaksi**: record + storage + baterai + checklist + lampiran + sinkron jadwal + tindak lanjut + audit. Gagal â†’ rollback + hapus file.
- Saat Selesai: update status aset (hanya record selesai terbaru), tutup jadwal terbuka, buat jadwal berikutnya, persingkat interval untuk PERHATIAN/KRITIS, buat follow-up otomatis.
- Approval Manager IT (`approval_mode`: SEMUA / KRITIS / TIDAK).
- Evaluasi: threshold paling spesifik (model > merek > antarmuka > jenis > umum); status akhir = level terburuk; SMART tidak tersedia bukan otomatis baik; deteksi penurunan signifikan.
- **Batasan lama: field pemeriksaan di-hardcode untuk PC/laptop.** Halaman `perangkat-lain` (printer/UPS/scanner) masih placeholder "menunggu persetujuan".

### T8 â€” Jadwal, tindak lanjut, perbaikan, keluhan
**File yang dipelajari**
- `pm-it/src/routes/schedules.js`, `followups.js`, `complaints.js`, `self.js`, `scan.js`
- `pm-it/src/views/schedules/index.ejs`, `followups/index.ejs`, `complaints/index.ejs`, `scan/*.ejs`
- `pm-it/src/services/notifications.js`, `assignments.js`
- `pm-it/public/js/scan.js`

**CRUD/behavior**
- Jadwal: tab mendatang/jatuh tempo/terlambat/selesai; buat/ubah/hapus; assign teknisi massal; generate otomatis dari aset; sinkron dengan maintenance.
- Tindak lanjut: CRUD (judul, deskripsi, prioritas, status, PIC, target, resolusi), filter, auto-generate dari maintenance, review.
- Perbaikan (`repair_records`): catat perbaikan/penggantian/upgrade, biaya, vendor, komponen, spare part.
- Keluhan pengguna & portal self-service: **sudah retire** (permission dihapus) â€” tidak perlu dibawa.
- Scan QR: cari aset via kode/QR, lihat detail, pindah pengguna/unit/lokasi.

### T9 â€” Laporan & ekspor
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

### T10 â€” Spare part
**File yang dipelajari**
- `pm-it/database/migrations/sql/pgsql/2026_01_01_000011_create_spare_parts.sql`
- `pm-it/src/routes/spareparts.js`
- `pm-it/src/views/spareparts/index.ejs`, `show.ejs`, `_modals.ejs`

**CRUD/behavior**
- Master barang (nama, kategori, satuan, stok, stok minimum, catatan).
- Mutasi MASUK / KELUAR / KOREKSI; stok tidak boleh minus; `stock_after` dicatat.
- Pemakaian dapat dikaitkan ke aset & record maintenance; riwayat tidak dapat diubah.

### T11 â€” Administrasi sistem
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
- Fitur Agent hardware sudah dihapus (tabel dibiarkan) â€” **tidak dibawa**.

### T12 â€” Starterpack Laravel (target)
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
- DB `db_asset_it` sudah dibuat tetapi **kosong**; `.env` salah nama (`db_asseta_it`) â†’ perlu diperbaiki.

---

## 3. Inventaris CRUD lama â†’ target (ringkas)

| Modul lama | Route lama | CRUD | Target Laravel |
|---|---|---|---|
| Auth | `/login`, `/password` | login, logout, ganti password | `AuthController` (sudah ada) + ganti password |
| Dashboard | `/` | read statistik | `DashboardController` (perlu diperluas) |
| Aset | `/assets` | list, create, update, delete, import, export, foto, storage, assign/release, label | `AssetController` (API-backed) + `AssetStorageController`, `AssetAssignmentController` |
| Inventaris API | `/inventory` | list, CRUD via API, handover | **Digabung** ke `/assets` (`InventoryService`) |
| Pengguna PC | `/employees` | list, create, update, delete, detail, ekspor | `DirectoryUserController` â†’ `db_user` |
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
5. **Dua jalur aset** (`/assets` lokal vs `/inventory` API) membingungkan. Rewrite menyatukannya: `/assets` API-backed, profil PM lokal ditautkan `external_id`.
6. **Integrasi `assets_rs` & `db_user` DIBawa** (revisi keputusan). `external_id` + snapshot API dipertahankan; `employees` lokal diganti `db_user.users`.
7. **Keluhan pengguna/portal self-service sudah retire** â€” jangan dibawa.
8. **Agent hardware sudah dihapus** â€” jangan dibawa.
9. **Dashboard & laporan bergantung pada unit/departemen.** Target perlu memutuskan pemetaan ke `organization_units` starterpack.
10. **Dump lama `db_pmit.sql`** berisi database `pm_asset` (bukan `db_pmit`), isinya demo kecil (6 aset, 1 maintenance). Migrasi data bisa dilakukan opsional.
11. **Nama database di `.env` starterpack salah** (`db_asseta_it`); database yang ada bernama `db_asset_it`.
12. **Belum ada library PDF/Excel di starterpack.** Perlu tambah `phpoffice/phpspreadsheet` dan `barryvdh/laravel-dompdf` (atau `dompdf/dompdf`) saat fase laporan.

---

## 5. File sumber yang tidak perlu dipelajari lebih lanjut

- `pm-it/agent/*` â€” fitur agent sudah dihapus.
- `pm-it/src/services/{agent,network,tls}.js` â€” integrasi agent/TLS; tidak dibawa.
- `pm-it/src/routes/{self,complaints,agentApi}.js` â€” portal retire.
- `pm-it/src/views/{self,complaints,admin/agent}/*` â€” tidak dibawa.
- `pm-it/scripts/*.bat` â€” utilitas Windows lama.

> Catatan: `src/services/{assetsApi,inventory,users}.js`, `src/routes/{inventory,users}.js`, dan
> `src/views/{inventory,users}/*` **dipelajari dan diport** (lihat Â§6).

---

## 6. Detail integrasi `assets_rs` & `db_user` (hasil porting)

### 6.1 Konfigurasi
| Env | Fungsi | Default |
|---|---|---|
| `DB_USER_ENABLED` | Toggle modul pengguna | `1` |
| `DB_USER_HOST` / `DB_USER_PORT` / `DB_USER_NAME` / `DB_USER_USER` / `DB_USER_PASSWORD` | Koneksi PostgreSQL `db_user` | `127.0.0.1` / `5432` / `db_user` / `postgres` / kosong |
| `DB_USER_CONNECTION_LIMIT` | Batas pool (dipakai di sisi lama) | `5` |
| `DB_USER_AUTH` | Login aplikasi memakai kredensial `db_user.users` | `true` |
| `DB_USER_DEFAULT_ROLE` | Role untuk akun db_user yang belum punya profil akses | `IT_STAFF` |
| `DB_USER_AUTO_PROVISION` | Buat profil akses otomatis saat login pertama | `false` |
| `PM_ADMIN_PASSWORD` | Password admin lokal (hanya fallback bila `db_user` mati) | `rsazra` |
| `ASSETS_API_URL` | Base URL API aset | `http://127.0.0.1:8081/api` |
| `ASSETS_API_USERNAME` | Username akun API | `admin` |
| `ASSETS_API_PASSWORD` | Password akun API | `rsazra` |
| `ASSETS_API_TIMEOUT` | Timeout (ms) | `10000` |
| `ASSETS_WEB_URL` | Link ke UI assets_rs | `http://127.0.0.1:8081` |
| `ASSETS_API_WRITES` | Izinkan create/update/delete ke API | `true` |
| `ASSETS_API_SYNC_USERS` | Sinkronisasi otomatis user setelah CRUD db_user | `false` |

Koneksi Laravel: `config/database.php` â†’ `connections.db_user` (driver `pgsql`).
Klien API: `config/services.php` â†’ `assets_api.{url,username,password,timeout,web_url,writes_enabled,sync_users}`.
Autentikasi: `config/services.php` â†’ `db_user.{enabled,auth,default_role,auto_provision}`.

### 6.2 Kelas baru
| File | Peran |
|---|---|
| `app/Services/Integration/AssetsApiClient.php` | HTTP client Basic Auth, mapping error 4xx/5xx â†’ `AssetsApiException`, multipart lampiran, unduh lampiran |
| `app/Services/Integration/AssetsApiException.php` | Exception dengan `status`, `payload`, `errors[]` |
| `app/Services/Integration/DbUserService.php` | CRUD `db_user.users` + `units`, unik username/email/NIP, bcrypt, `findForLogin()`, `verifyPassword()`, `changePassword()`, `unlinkedUsers()`, `syncAssetsUsers()` |
| `app/Services/Integration/DirectoryAuthenticator.php` | Autentikasi dari `db_user`: `attempt()`, `resolveProfile()`, `provision()`, `changePassword()`, `verifyCurrentPassword()`, fallback hash lokal |
| `app/Services/Integration/InventoryService.php` | Gabung master API + profil PM lokal: `list`, `exportRows`, `searchMaster`, `create`, `update`, `delete`, `ensureProfile`, `refresh`, `handovers`, `handoverOptions`, `createHandover`, `handoverAttachment` |
| `app/Http/Controllers/DirectoryUserController.php` | Menu *Pengguna & Unit* (index/create/store/show/edit/update/destroy/sync) |
| `app/Http/Controllers/HandoverController.php` | Serah terima aset: riwayat, form, simpan ke API, unduh lampiran (proxy kredensial) |

### 6.3 Endpoint API yang diport
`GET /assets`, `GET /assets/{id}`, `POST /assets`, `PUT /assets/{id}`, `DELETE /assets/{id}`,
`GET /master/options`, `GET /handover-options`, `GET /assets/{id}/handovers`, `GET /handovers`,
`POST /assets/{id}/handovers`, `GET /handovers/{id}/attachment`, `GET /users`, `GET /units`, `POST /sync/users`.

### 6.3a Fitur serah terima (handover) â€” hasil porting
| Bagian | Implementasi baru |
|---|---|
| Menu | Tab **Serah Terima** pada detail aset + halaman riwayat penuh `assets/{asset}/handovers` |
| Form | `assets/{asset}/handovers/create` â€” PIC baru (cari dari `db_user`), tanggal, lokasi, kondisi, status, catatan, lampiran PDF/JPG/PNG â‰¤5 MB |
| Simpan | `POST assets/{asset}/handovers` â†’ `InventoryService::createHandover()` â†’ `POST /assets/{id}/handovers` (multipart bila ada lampiran), lalu snapshot PIC lokal disegarkan |
| Riwayat | `GET /assets/{id}/handovers` per halaman; kolom tanggal, nomor dokumen, dari, kepada, lokasi, catatan, lampiran |
| Lampiran | `GET handovers/{id}/attachment` â€” proxy ke `GET /handovers/{id}/attachment`, kredensial Basic tidak pernah sampai ke browser |
| Audit | `activity_logs` event `handover` pada subjek aset |
| Guard | Aset tanpa `external_id` (profil lokal saja) ditolak dengan pesan jelas; penulisan mengikuti `ASSETS_API_WRITES` |

### 6.4 Pemetaan field API â†’ profil lokal
| API | Kolom `assets` |
|---|---|
| `id` | `external_id` |
| `nama_fixed_asset` | `asset_name` |
| `kode_manual` / `kode` / `asset_number` | `asset_code` (unik, fallback `RS-{id}`) |
| `tipe` | `asset_type` (teks mentah API) |
| `lokasi` | `location_label` |
| `status` / `kondisi` | `asset_status` / `condition_label` + `physical_condition` |
| `pic_user_id`, `pic_user.nama_lengkap`, `pic_user.nip`, `pic_user.unit` | `pic_user_id`, `pic_name`, `pic_nip`, `unit_name` |
| `nilai_awal`, `efektif_mulai`, `taksiran_umur`, `deskripsi`, `harus_dicek_fisik` | kolom senama |
| `updated_at` | `source_updated_at` |
| **seluruh respons API** (termasuk `kode`, `po`, `umur`, `handover_terakhir`, `asset_type_id`, `location_id`, `status_id`, `condition_id`) | `api_payload` (jsonb, snapshot mentah) |

**Penting â€” `device_type_id` TIDAK dipetakan dari API.** Master `assets_rs` tidak memiliki field
"jenis perangkat PM"; yang ada hanya `tipe` (kategori aset RS, mis. `F/A PERALATAN UMUM DAN KANTOR`)
dan `asset_type_id`. Versi awal rewrite sempat menebak jenis dari `tipe`/`nama_asset`
(`laptop`/`printer`/`ups`/...); tebakan ini **dihapus** karena menghasilkan profil yang salah
(mis. kursi kantor menjadi "Perangkat Lain"). Profil baru selalu dibuat dengan `device_type_id = NULL`
dan diisi manual admin bila aset memang di-maintenance.

### 6.4a Pemilihan jenis perangkat pada maintenance (D18)
Karena master tidak punya jenis, pemilihan dilakukan **eksplisit** di alur maintenance:

```
/maintenance/create
  â”œâ”€ tanpa aset            â†’ halaman cari aset (API `searchMaster` + profil PM lokal)
  â”œâ”€ ?asset_id / ?external_id, profil belum punya jenis
  â”‚                        â†’ langkah "Tentukan Jenis Perangkat" (select kosong, required)
  â””â”€ ?device_type_id=...   â†’ form penuh (field dinamis + checklist + threshold jenis tsb)
```

- `MaintenanceController::create()` menerima `device_type_id`, memanggil `applyChosenDeviceType()`
  yang hanya mengisi objek aset di memori (belum menulis DB) agar grup field/checklist benar dirender.
- `MaintenanceService::create()/update()` memanggil `syncDeviceType()` yang menulis
  `assets.device_type_id` + `assets.has_battery` (mengikuti `device_types.has_battery`).
- `validated()` mewajibkan `device_type_id` (`required|exists:device_types,id`) â€” tidak ada default.
- Jika jenis berubah pada record yang sudah ada, `valueSets()` dan `checklistResults()` lama dihapus
  dan snapshot (`device_type_snapshot`, dsb.) diperbarui agar tidak ada sisa data template lama.
- `MaintenanceService::complete()` me-*reset* relasi `asset` sebelum memuat ulang, supaya evaluasi
  threshold memakai jenis yang baru dipilih pada transaksi yang sama.

**Paritas template PC/Laptop dengan pm-it lama:**

| Aspek | Legacy | Rewrite |
|---|---|---|
| Grup field | CPU, Storage (SSD/HDD multi-baris), Baterai (laptop) | sama (`cpu`, `storage` repeatable, `battery` dengan kondisi `has_battery`) |
| Checklist | `task_definitions` (`FAN_CLEAN`, `HEATSINK_CLEAN`, `THERMAL_PASTE`, `DUST_INTERNAL`, `KEYBOARD_CASING`, `CABLE_CHECK`, `USB_PORT`, `AIRFLOW`, `PHYSICAL`, `PERIPHERAL`, `CHARGER` laptop) | kode & nama sama, `category=pc`, `CHARGER` terikat `device_type_id=laptop` |
| Threshold CPU | `CPU_TEMP` 85/95; laptop 90/98 | `cpu_temp_c` kategori `pc` 85/95 + override `device_type_id=laptop` 90/98 |
| Threshold storage | `SSD_TEMP`/`HDD_TEMP`, `SSD_HEALTH`/`HDD_HEALTH` | `storage_temperature_c` & `storage_health_percent` dengan kolom `storage_type` (SSD/HDD) |
| Threshold baterai | `BATTERY_HEALTH` 80/60 | `battery_health_percent` 80/60 (`BELOW`) |
| Interval | Desktop/Laptop 90 (Triwulanan), Workstation 60 (Bulanan), Lainnya 180 (Semesteran) | sama pada `device_types` |

### 6.5 Perubahan skema
- `assets`: tambah `external_id` (unik), `asset_name`, `asset_type`, `asset_number`, `po`, `vendor`, `nilai_awal`, `efektif_mulai`, `taksiran_umur`, `deskripsi`, `harus_dicek_fisik`, `pic_user_id`, `pic_name`, `pic_nip`, `unit_name`, `location_label`, `condition_label`, `source_updated_at`, `api_payload` (jsonb); hapus `current_employee_id`.
- `assets.device_type_id` â†’ **nullable** (migrasi `2026_12_07_000002`), karena API tidak menyediakan jenis perangkat.
- `hardware_thresholds.storage_type` â†’ kolom baru (migrasi `2026_12_07_000003`) untuk memisahkan ambang SSD/HDD seperti `SSD_TEMP`/`HDD_TEMP` pada pm-it lama.
- `users`: tambah `db_user_id` (unik, nullable) sebagai tautan ke `db_user.users`. Tabel `users` lokal **bukan** sumber kredensial; hanya menyimpan role, status aktif, dan penanda keamanan.
- Tabel `employees` **dihapus**.
- `asset_assignments`: `employee_id` â†’ `pic_user_id` + `pic_name_snapshot`, `pic_nip_snapshot`.
- `maintenance_records`: `employee_name_snapshot`/`employee_nik_snapshot` â†’ `pic_name_snapshot`/`pic_nip_snapshot`.

### 6.6 Autentikasi dari `db_user` (D15)
```
Login (username/email + password)
   â†’ DirectoryAuthenticator::attempt()
        â”œâ†’ DbUserService::findForLogin()      (db_user.users, case-insensitive)
        â”œâ†’ DbUserService::verifyPassword()    (Hash::check terhadap hash db_user)
        â”œâ†’ resolveProfile()                   (users lokal via db_user_id / adopsi username-email lama)
        â””â†’ cek is_active, isLocked, lalu salin hash + identitas ke profil lokal
```
- Sumber kebenaran kredensial = `db_user.users.password`. Hash lokal hanya **salinan** agar login tetap bisa diverifikasi bila `db_user` tidak dapat dihubungi (fallback `Hash::check`).
- Akun `db_user` tanpa profil akses lokal **ditolak** ("belum memiliki akses"), kecuali `DB_USER_AUTO_PROVISION=true`.
- Menu *Users* (`/users`) kini berarti **memberi/mencabut akses aplikasi**: pilih pengguna `db_user` + role + status aktif. Username/email/password tidak lagi diedit di sini.
- Ganti password di `/profile` menulis ke `db_user` lalu menyegarkan salinan hash lokal.
- Lockout (`failed_attempts`, `locked_until`) tetap di profil lokal; penghitung gagal hanya bertambah bila user `db_user` ditemukan.
- Tabel `users` tetap dipakai untuk relasi internal (teknisi maintenance, PIC tindak lanjut, approver, audit, unit organisasi).
- Akun `admin` di-seed tertaut ke `db_user` #1 dengan password `rsazra` (mengikuti sistem lama); `PM_ADMIN_PASSWORD` hanya untuk kondisi `db_user` mati.

### 6.7 Paritas halaman `/assets` dengan pm-it lama

**Filter GET (nama parameter sama persis dengan legacy):**

| Parameter | Sumber opsi | Catatan |
|---|---|---|
| `q` | â€” | kode, nama aset, PIC, lokasi, serial |
| `asset_type_id` | `/master/options` â†’ `types` | |
| `status_id` | `/master/options` â†’ `statuses` | |
| `condition_id` | `/master/options` â†’ `conditions` | |
| `location_id` | `/master/options` â†’ `locations` | |
| `unit_id` | `db_user.units` | |
| `pic_user_id` | `db_user.users` | |
| `pic_status` | `linked` / `unlinked` | PIC terhubung user vs teks lama |
| `date_from`, `date_to` | â€” | rentang `efektif_mulai` |
| `page`, `per_page` | â€” | `per_page` default **25**, min 5, maks 100 |

Alias lama tetap diterima: `search` â†’ `q`, `api_location_id` â†’ `location_id`.

**Kolom tabel** (mengikuti legacy, tanpa Nilai Awal & Profil PM sesuai permintaan pengguna):
`No`, `Kode`, `Nama Aset`, `Tipe`, `Lokasi`, `Status`, `Kondisi`, `PIC`, `Efektif Mulai`, `Aksi`.

**Ekspor:** `GET /assets/export.csv` (permission `asset.export`) mengambil **seluruh** baris yang cocok
filter (maks 100 halaman Ã— 100 baris), kolom sama dengan legacy
(`Kode, Nama Aset, Tipe, Lokasi, Status, Kondisi, PIC, Unit PIC, Nilai Awal, Efektif Mulai,
Taksiran Umur, Serial Number, Merek, Vendor`), dan mencatat audit `fixed_asset`/`export`.

**Field detail aset** (paritas `inventory/show.ejs`): `kode_manual`, `kode`, `asset_number`, `po`,
`serial_number`, `tipe`, `brand`, `vendor`, `lokasi`, `status`, `kondisi`, `nilai_awal`,
`efektif_mulai`, `taksiran_umur`, `umur`, `harus_dicek_fisik`, `deskripsi`, PIC + unit/NIP,
`handover_terakhir`, tautan "Buka di assets_rs" dan "Petakan PIC di assets_rs".

### 6.8 Catatan kualitas (status saat ini)
- `npm run build` dan `php artisan view:cache` **lulus**.
- File yang diubah pada sesi ini **lulus** `pint`.
- `vendor/bin/pint --test` masih menandai ~9 file lama warisan starterpack
  (`app/Models/Role.php`, `app/Models/Permission.php`, `app/Services/ActivityLogService.php`,
  `app/Services/Maintenance/DynamicFieldService.php`, `app/Services/Maintenance/EvaluationService.php`,
  `app/Traits/Auditable.php`, dan 3 migrasi lama). Belum dirapikan karena di luar lingkup perubahan.
- `php artisan test` gagal pada `tests/Feature/ExampleTest.php` bawaan karena `/` sekarang
  **redirect ke `/login`** (bukan 200). Perlu diperbarui menjadi `assertRedirect('/login')`.
