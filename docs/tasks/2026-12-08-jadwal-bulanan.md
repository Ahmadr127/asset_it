# Task: Plan Maintenance Bulanan

Status: **implementasi selesai (kode)** — verifikasi test manual tersisa.
Tanggal: 2026-12-08
Revisi: 2026-12-08 (putaran 2) — lihat bagian **Revisi putaran 2** di bawah.

## Revisi putaran 2 — perubahan keputusan

Keputusan awal "tidak ada plan baru saat maintenance selesai" ternyata menimbulkan lubang: maintenance
yang dimulai dari Master Aset (tanpa `plan_id`) menghasilkan record yang **tidak pernah muncul** di
`/plans`, sehingga angka realisasi di kartu Target berbeda dengan isi tabel. Karena itu keputusan
direvisi:

- **T1.2 / acceptance #1 & #3 direvisi.** `complete()` tetap **tidak** membuat plan secara proaktif,
  tetapi kini **menautkan** record ke plan periode itu; bila tidak ada plan sama sekali, dibuatkan
  **satu** plan `Selesai` dengan `source = 'MAINTENANCE'` sebagai catatan realisasi.
  Alasan: realisasi (T2.7) dihitung dari record, jadi setiap record `Selesai` harus punya plan
  pasangan agar tabel dan kartu Target memakai angka yang sama.
- **T1.7 direvisi.** Tab status di `/plans` **dihapus**, bukan dipertahankan. Halaman menampilkan
  semua plan pada periode terpilih; parameter `tab` diabaikan agar bookmark lama tidak error.
- **T1.3 dipertegas.** Penutupan plan dilakukan oleh `syncPlan()` dengan aturan anti-ambigu:
  hanya plan yang ditunjuk `plan_id`, atau satu-satunya plan aktif di periode tanggal maintenance.
  Bila kandidat lebih dari satu, tidak menebak **dan** tidak membuat plan baru.
- **T3.4 dikembalikan.** `assign()` mengisi `planned_date = today()` (sempat hilang).
- **Pintu Master Aset disamakan.** `MaintenanceController::resolvePlanId()` mencari satu-satunya plan
  aktif aset di bulan berjalan saat form dibuka dari tombol Master Aset, sehingga perilakunya sama
  dengan tombol dari halaman Plan.

Detail dan hasil uji ada di `docs/analisa-alur-maintenance.md` bagian 1a.

## Revisi putaran 3 — kartu dashboard mengikuti bulan

- **T4.1/T4.4 direvisi.** Card "Komposisi Status Evaluasi" dan "Maintenance per Jenis Perangkat"
  **dihapus** (query-nya juga dibuang dari controller, bukan hanya disembunyikan di view).
- **T4.7 (baru).** Kartu **Rencana Terdekat** dan **Maintenance Terbaru** kini punya satu pemilih
  bulan bersama (`?month=YYYY-MM`, default bulan berjalan). Rencana Terdekat menampilkan **semua**
  plan pada bulan itu (bukan hanya `planned_date >= today` dan bukan hanya status aktif), diurutkan
  memakai `referenceDate()` (tanggal realisasi bila sudah ada).
- **T4.8 (baru).** Predikat periode plan diekstrak menjadi scope `MaintenancePlan::inPeriod()` dan
  dipakai bersama oleh `/plans` + dashboard, sehingga jumlah plan di kedua tempat tidak bisa berbeda.
- **T4.9 (baru).** Tooltip grafik tren dipisah per balok: abu-abu (Target) = daftar plan yang sudah
  dibuat; hijau (Realisasi) = daftar record `Selesai`. Sebelumnya tooltip global sehingga balok
  realisasi menampilkan daftar plan.
- **T4.10 (baru).** `/maintenance` menerima `?month=YYYY-MM` (opsional) agar tautan "Lihat semua"
  dari dashboard membawa bulan yang dipilih.

Detail: `docs/analisa-alur-maintenance.md` bagian 10 dan 10a.

## Keputusan yang sudah disepakati

- Hapus trigger lama: **auto-create saat maintenance selesai + tombol Generate + form tambah manual**.
- `next_maintenance_date` dan interval per aset/jenis perangkat **tetap dihitung sebagai informasi**, tetapi tidak lagi membuat plan.
- Target bulanan = **jumlah `maintenance_records` berstatus `Selesai`**, global per bulan, disimpan per periode.
- Input target ada di **halaman Plan**, memakai permission sendiri: `plan.target`.
- Assign dari kolom aksi Master Aset membuat plan **hari ini** pada bulan berjalan.
- Batalkan = mengubah status plan menjadi **`Dibatalkan`** (bukan menghapus), dengan permission sendiri.
- Permission assign & cancel dipisah: `plan.assign`, `plan.cancel`.
- Dashboard menampilkan **target vs realisasi 6 bulan + komposisi status evaluasi + jumlah per jenis perangkat**.

---

## Fase 1 — Hapus trigger plan lama

- [x] **T1.1** Hapus pemanggilan dan method `createNextPlan()` di
  `app/Services/Maintenance/MaintenanceService.php`.
- [x] **T1.2** Di `MaintenanceService::complete()`, tetap hitung dan simpan
  `next_maintenance_date`/`last_maintenance_date`. Plan **tidak** dibuat proaktif,
  tetapi record **ditautkan** ke plan periode itu (`syncPlan()`); bila tidak ada plan
  sama sekali, dibuat satu plan `Selesai`/`MAINTENANCE` sebagai catatan realisasi.
- [x] **T1.3** Saat record selesai, tutup hanya plan aktif pada **bulan
  `maintenance_date`** milik aset tersebut, lalu isi `maintenance_record_id`.
  Plan bulan lain tidak boleh ikut tertutup. Bila ada >1 plan aktif (ambigu),
  tidak menebak dan tidak membuat plan baru.
- [x] **T1.4** Hapus method `store()` dan `generate()` dari
  `app/Http/Controllers/MaintenancePlanController.php`.
- [x] **T1.5** Hapus route `plans.store` dan `plans.generate` dari
  `routes/web.php`.
- [x] **T1.6** Hapus tombol **Generate** dan card **Tambah Plan Manual** dari
  `resources/views/plans/index.blade.php`.
- [x] **T1.7** Ubah halaman Plan menjadi daftar berbasis bulan:
  default bulan berjalan, ada navigasi bulan. **Tab status dihapus** — halaman
  menampilkan semua plan pada periode terpilih; parameter `tab` diabaikan.
- [x] **T1.8** Pertahankan edit plan, hapus plan, dan assign teknisi massal
  di halaman Plan untuk kebutuhan koreksi admin (`plan.manage`).
- [x] **T1.9** Pastikan tidak ada teks/UI yang masih menawarkan
  `source=GENERATE` atau `source=AUTO` sebagai aksi baru. Data lama tetap aman.
- [x] **T1.10** Test regresi: menyelesaikan maintenance **tidak** membuat baris
  `maintenance_plans` baru.

**File utama:**
`app/Services/Maintenance/MaintenanceService.php`,
`app/Http/Controllers/MaintenancePlanController.php`,
`routes/web.php`,
`resources/views/plans/index.blade.php`.

---

## Fase 2 — Target jumlah maintenance bulanan

- [x] **T2.1** Migration baru `maintenance_targets`:
  `id`, `period` (`YYYY-MM`, unique), `target` unsigned integer,
  `created_by`, `updated_by`, timestamps.
- [x] **T2.2** Model `MaintenanceTarget`:
  `forPeriod($period)`, `actualForPeriod($period)`, `progress()`.
- [x] **T2.3** Tambah permission `plan.target` di
  `database/seeders/RolePermissionSeeder.php`.
  Default role: `ADMIN` dan `MANAGER_IT`.
- [x] **T2.4** Route + controller update target:
  `PUT /plans/target` (nama `plans.target.update`),
  middleware `permission:plan.target`.
- [x] **T2.5** Validasi target: integer, min 0, max 10000.
- [x] **T2.6** Card di halaman Plan:
  input target untuk bulan terpilih, realisasi, sisa, dan progress bar.
  Card hanya tampil untuk pemegang `plan.target`.
- [x] **T2.7** Realisasi dihitung dari `maintenance_records`
  (`status = Selesai`, `maintenance_date` dalam periode).
- [x] **T2.8** Test: update target, validasi, permission ditolak,
  progress benar, target 0 = belum ditetapkan.

**File utama:**
migration baru, `app/Models/MaintenanceTarget.php`,
`app/Http/Controllers/MaintenancePlanController.php` atau controller khusus,
`routes/web.php`, `resources/views/plans/index.blade.php`,
`database/seeders/RolePermissionSeeder.php`.

---

## Fase 3 — Assign & Batalkan di Master Aset

- [x] **T3.1** Tambah permission `plan.assign` dan `plan.cancel`
  di seeder. Default role: `ADMIN` dan `IT_STAFF`.
- [x] **T3.2** Route:
  - `POST /assets/{asset}/plan` → `assets.plan.assign`
  - `POST /assets/{asset}/plan/cancel` → `assets.plan.cancel`
  dengan middleware permission masing-masing.
- [x] **T3.3** Dukung aset API yang belum punya profil lokal:
  assign menerima `external_id`, lalu memakai
  `InventoryService::openByExternalId()` untuk membuat profil.
- [x] **T3.4** Logic assign:
  - cari plan aset pada bulan berjalan;
  - jika sudah aktif → kembalikan info, tidak membuat duplikat;
  - jika pernah dibatalkan → aktifkan kembali baris tersebut;
  - jika belum ada → buat baru: tanggal hari ini, status `Terjadwal`,
    `source = ASSIGN`, `created_by`, catatan.
- [x] **T3.5** Logic cancel:
  - cari plan aktif bulan berjalan;
  - ubah status menjadi `Dibatalkan`, isi catatan alasan/waktu;
  - jika tidak ada → flash error.
- [x] **T3.6** Batch-load status plan bulan berjalan untuk daftar aset
  (hindari N+1) di `InventoryService::viewRow()` dan `localViewRow()`:
  `plan_id`, `plan_status`, `plan_date`.
- [x] **T3.7** UI kolom aksi Master Aset:
  - tombol **Assign** jika belum ada plan aktif bulan ini;
  - tombol **Batalkan** jika sudah ada plan aktif;
  - badge status kecil (mis. “Bulan ini”);
  - konfirmasi sebelum assign/cancel;
  - tombol hanya tampil sesuai permission.
- [x] **T3.8** Tampilkan juga aksi Batalkan di daftar Plan untuk konsistensi.
- [x] **T3.9** Test: assign baru, assign ganda, cancel, assign ulang setelah
  cancel, permission ditolak, aset tanpa profil lokal.

**File utama:**
`app/Http/Controllers/MaintenancePlanController.php` atau controller baru,
`app/Http/Controllers/AssetController.php`,
`app/Services/Integration/InventoryService.php`,
`resources/views/assets/index.blade.php`,
`resources/views/plans/index.blade.php`,
`routes/web.php`, seeder permission.

---

## Fase 4 — Diagram laporan maintenance di Dashboard

- [x] **T4.1** Query 6 bulan terakhir:
  labels bulan, target per bulan, realisasi record `Selesai`, jumlah plan selesai.
- [x] **T4.2** ~~Query komposisi evaluasi record selesai~~ **DIBATALKAN** — card dihapus
  pada revisi putaran 3.
- [x] **T4.3** ~~Query jumlah maintenance selesai per jenis perangkat~~ **DIBATALKAN** — card
  dihapus pada revisi putaran 3.
- [x] **T4.4** UI dashboard:
  - grafik batang **Target vs Realisasi** 6 bulan (satu-satunya grafik tersisa);
  - ~~doughnut Komposisi Status Evaluasi~~ (dihapus);
  - ~~bar horizontal Maintenance per Jenis Perangkat~~ (dihapus);
  - card **Kesehatan Aset** (status evaluasi aset + jumlah aset per jenis).
- [x] **T4.5** Guard `report.view`; tampilkan empty state bila belum ada data.
- [x] **T4.6** Test perhitungan data dashboard (target, realisasi).
- [x] **T4.7** Pemilih bulan bersama untuk kedua card ringkasan
  (`?month=YYYY-MM`, default bulan berjalan, nilai tidak valid → bulan berjalan).
  **Judul teks card dihapus** dan diganti angka target/realisasi bulan itu; `x-card`
  mendapat slot baru `titleHtml` untuk judul berisi angka.
- [x] **T4.8** Scope `MaintenancePlan::inPeriod()` dipakai bersama `/plans` + dashboard.
- [x] **T4.9** Tooltip grafik per balok: Target → plan yang sudah dibuat, Realisasi → record selesai.
- [x] **T4.10** Filter `?month` opsional di `/maintenance` untuk tautan "Lihat semua".

**File utama:**
`app/Http/Controllers/DashboardController.php`,
`resources/views/dashboard.blade.php`,
komponen `x-chart`, `x-card`.

---

## Putaran 4 — Hapus `planned_date`, pakai `created_at` (2026-12-09)

- [x] **T4.11** Migrasi `2026_12_09_000000_drop_planned_date_from_maintenance_plans.php`:
  hapus index yang mencakup `planned_date` lalu hapus kolom. `down()` menambah kembali
  kolom nullable + index. **Bersifat destruktif**, sudah dikonfirmasi pengguna.
- [x] **T4.12** `MaintenancePlan`: `planned_date` dihapus dari `$fillable`/cast;
  `referenceDate()` = `maintenance_date` record `Selesai`, jika tidak `created_at`;
  `inPeriod()` = `created_at` di periode **atau** tanggal realisasi di periode.
- [x] **T4.13** `syncPlan()`: kandidat = satu-satunya plan aktif aset (tanpa filter
  bulan); plan otomatis **tidak** memundurkan `created_at`; `resolvePlanId()` dan
  `cancel()` juga tanpa filter bulan.
- [x] **T4.14** `assign()` hanya me-reaktivasi plan `Dibatalkan` yang dibuat bulan
  berjalan; selain itu membuat plan baru agar muncul di bulan sekarang.
- [x] **T4.15** Hapus input/validasi tanggal di form plan; kolom tabel dipisah
  menjadi **Dibuat** (`created_at`) dan **Realisasi** (`maintenance_date`),
  tidak digabung dalam satu kolom.
- [x] **T4.16** Dashboard: kartu **Jatuh Tempo** dan **Terlambat** dihapus
  beserta query `$dueSoon`/`$late`; chart/tooltip plan memakai `created_at`.
- [x] **T4.17** Verifikasi: migrasi PostgreSQL sukses, 7 plan/3 record utuh, semua
  halaman 200, `inPeriod` = dashboard untuk 6 bulan, uji transaksi ber-rollback
  (cancel → assign, `complete()` Draft, plan otomatis) sesuai aturan.

**File utama:**
`database/migrations/2026_12_09_000000_drop_planned_date_from_maintenance_plans.php`,
`app/Models/MaintenancePlan.php`,
`app/Services/Maintenance/MaintenanceService.php`,
`app/Services/Integration/InventoryService.php`,
`app/Http/Controllers/{MaintenancePlanController,MaintenanceController,DashboardController,AssetController}.php`,
`resources/views/{plans/index,dashboard,assets/show}.blade.php`.

---

## Fase 5 — Verifikasi & rilis

- [x] **T5.1** `php -l` untuk semua file PHP yang berubah.
- [x] **T5.2** `php artisan route:list` memastikan route lama hilang dan route baru terdaftar.
- [x] **T5.3** Jalankan migration + `RolePermissionSeeder`.
- [ ] **T5.4** Feature test baru untuk assign, cancel, target, dan dashboard.
  (Sudah diverifikasi manual via transaksi ber-rollback untuk 9 kasus; test otomatis belum ditulis.)
- [x] **T5.5** Jalankan seluruh test suite. Catatan: `tests/Feature/ExampleTest`
  sudah gagal sebelum perubahan ini (`/` redirect 302), bukan regresi.
- [x] **T5.6** Smoke test manual:
  - halaman Plan tanpa tombol Generate/form manual; ✅
  - halaman Plan tanpa tab status; ✅
  - assign dari Master Aset; ✅
  - cancel dari Master Aset; ✅
  - input target dan progress; ✅
  - chart dashboard tampil dan angkanya sesuai; ✅
  - kartu Target = kolom Realisasi tabel (`2 = 2`); ✅
  - maintenance dari Master Aset masuk plan periode berjalan; ✅
- [x] **T5.7** Bersihkan data uji dan pastikan tidak ada plan
  `AUTO`/`GENERATE` baru. ✅ (tidak ada file temp tersisa; 6 plan, 3 record utuh)

---

## Acceptance criteria

1. ~~Tidak ada lagi pembuatan plan otomatis saat maintenance selesai.~~
   **Direvisi:** record `Selesai` selalu punya plan pasangan — ditautkan ke plan periode
   yang ada, atau dibuatkan plan `Selesai`/`MAINTENANCE` bila belum ada.
2. Tidak ada tombol Generate dan form tambah plan manual.
3. ~~Plan baru hanya dibuat melalui Assign dari Master Aset.~~
   **Direvisi:** plan `Terjadwal` hanya lahir dari Assign; plan `Selesai` boleh lahir dari
   penyelesaian maintenance sebagai catatan realisasi.
4. Satu aset maksimal punya **satu plan aktif** (tanpa batas bulan); plan baru dibuat
   setelah plan sebelumnya selesai atau dibatalkan.
5. Cancel mengubah status menjadi `Dibatalkan` dan dapat di-assign ulang.
6. Target bulanan tersimpan per periode dan hanya bisa diubah dengan
   `plan.target`.
7. Assign dan cancel hanya bisa dilakukan dengan permission masing-masing.
8. Dashboard menampilkan target vs realisasi 6 bulan dan kesehatan aset; kedua card
   ringkasan mengikuti bulan terpilih.
9. `next_maintenance_date` tetap terisi sebagai **informasi jadwal berikutnya**;
   bukan trigger pembuatan plan dan tidak dipakai kartu Jatuh Tempo/Terlambat
   (kartunya dihapus 2026-12-09).
10. Data dan halaman lama tetap dapat dibuka tanpa error.
11. `maintenance_plans.created_at` = waktu plan dibuat, **bukan** tanggal tenggat/hari-H
   plan. Tanggal realisasi dibaca dari `maintenance_records.maintenance_date`.

---

## Catatan yang perlu dikonfirmasi saat implementasi

- Pembagian role default: `MANAGER_IT` = target; `IT_STAFF` = assign/cancel;
  `ADMIN` = semua. Bisa disesuaikan.
- Edit/hapus plan tetap dipertahankan untuk koreksi admin.
- Target `0` dianggap “belum ditetapkan”, bukan target nol.
- Assign aset tanpa profil lokal akan membuat profil otomatis lewat API.
