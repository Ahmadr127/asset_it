# Task: Jadwal Maintenance Bulanan

Status: **perencanaan** — belum ada perubahan kode.
Tanggal: 2026-12-08

## Keputusan yang sudah disepakati

- Hapus trigger lama: **auto-create saat maintenance selesai + tombol Generate + form tambah manual**.
- `next_maintenance_date` dan interval per aset/jenis perangkat **tetap dihitung sebagai informasi**, tetapi tidak lagi membuat jadwal.
- Target bulanan = **jumlah `maintenance_records` berstatus `Selesai`**, global per bulan, disimpan per periode.
- Input target ada di **halaman Jadwal**, memakai permission sendiri: `schedule.target`.
- Assign dari kolom aksi Master Aset membuat jadwal **hari ini** pada bulan berjalan.
- Batalkan = mengubah status jadwal menjadi **`Dibatalkan`** (bukan menghapus), dengan permission sendiri.
- Permission assign & cancel dipisah: `schedule.assign`, `schedule.cancel`.
- Dashboard menampilkan **target vs realisasi 6 bulan + komposisi status evaluasi + jumlah per jenis perangkat**.

---

## Fase 1 — Hapus trigger jadwal lama

- [ ] **T1.1** Hapus pemanggilan dan method `createNextSchedule()` di
  `app/Services/Maintenance/MaintenanceService.php`.
- [ ] **T1.2** Di `MaintenanceService::complete()`, tetap hitung dan simpan
  `next_maintenance_date`/`last_maintenance_date`, tetapi jangan membuat jadwal baru.
- [ ] **T1.3** Saat record selesai, tutup hanya jadwal aktif pada **bulan
  `maintenance_date`** milik aset tersebut, lalu isi `maintenance_record_id`.
  Jadwal bulan lain tidak boleh ikut tertutup.
- [ ] **T1.4** Hapus method `store()` dan `generate()` dari
  `app/Http/Controllers/MaintenanceScheduleController.php`.
- [ ] **T1.5** Hapus route `schedules.store` dan `schedules.generate` dari
  `routes/web.php`.
- [ ] **T1.6** Hapus tombol **Generate** dan card **Tambah Jadwal Manual** dari
  `resources/views/schedules/index.blade.php`.
- [ ] **T1.7** Ubah halaman Jadwal menjadi daftar berbasis bulan:
  default bulan berjalan, ada navigasi bulan, tab status tetap ada tetapi
  dibatasi pada bulan terpilih.
- [ ] **T1.8** Pertahankan edit jadwal, hapus jadwal, dan assign teknisi massal
  di halaman Jadwal untuk kebutuhan koreksi admin (`schedule.manage`).
- [ ] **T1.9** Pastikan tidak ada teks/UI yang masih menawarkan
  `source=GENERATE` atau `source=AUTO` sebagai aksi baru. Data lama tetap aman.
- [ ] **T1.10** Test regresi: menyelesaikan maintenance **tidak** membuat baris
  `maintenance_schedules` baru.

**File utama:**
`app/Services/Maintenance/MaintenanceService.php`,
`app/Http/Controllers/MaintenanceScheduleController.php`,
`routes/web.php`,
`resources/views/schedules/index.blade.php`.

---

## Fase 2 — Target jumlah maintenance bulanan

- [ ] **T2.1** Migration baru `maintenance_targets`:
  `id`, `period` (`YYYY-MM`, unique), `target` unsigned integer,
  `created_by`, `updated_by`, timestamps.
- [ ] **T2.2** Model `MaintenanceTarget`:
  `forPeriod($period)`, `actualForPeriod($period)`, `progress()`.
- [ ] **T2.3** Tambah permission `schedule.target` di
  `database/seeders/RolePermissionSeeder.php`.
  Default role: `ADMIN` dan `MANAGER_IT`.
- [ ] **T2.4** Route + controller update target:
  `PUT /schedules/target` (nama `schedules.target.update`),
  middleware `permission:schedule.target`.
- [ ] **T2.5** Validasi target: integer, min 0, max 10000.
- [ ] **T2.6** Card di halaman Jadwal:
  input target untuk bulan terpilih, realisasi, sisa, dan progress bar.
  Card hanya tampil untuk pemegang `schedule.target`.
- [ ] **T2.7** Realisasi dihitung dari `maintenance_records`
  (`status = Selesai`, `maintenance_date` dalam periode).
- [ ] **T2.8** Test: update target, validasi, permission ditolak,
  progress benar, target 0 = belum ditetapkan.

**File utama:**
migration baru, `app/Models/MaintenanceTarget.php`,
`app/Http/Controllers/MaintenanceScheduleController.php` atau controller khusus,
`routes/web.php`, `resources/views/schedules/index.blade.php`,
`database/seeders/RolePermissionSeeder.php`.

---

## Fase 3 — Assign & Batalkan di Master Aset

- [ ] **T3.1** Tambah permission `schedule.assign` dan `schedule.cancel`
  di seeder. Default role: `ADMIN` dan `IT_STAFF`.
- [ ] **T3.2** Route:
  - `POST /assets/{asset}/schedule` → `assets.schedule.assign`
  - `POST /assets/{asset}/schedule/cancel` → `assets.schedule.cancel`
  dengan middleware permission masing-masing.
- [ ] **T3.3** Dukung aset API yang belum punya profil lokal:
  assign menerima `external_id`, lalu memakai
  `InventoryService::openByExternalId()` untuk membuat profil.
- [ ] **T3.4** Logic assign:
  - cari jadwal aset pada bulan berjalan;
  - jika sudah aktif → kembalikan info, tidak membuat duplikat;
  - jika pernah dibatalkan → aktifkan kembali baris tersebut;
  - jika belum ada → buat baru: tanggal hari ini, status `Terjadwal`,
    `source = ASSIGN`, `created_by`, catatan.
- [ ] **T3.5** Logic cancel:
  - cari jadwal aktif bulan berjalan;
  - ubah status menjadi `Dibatalkan`, isi catatan alasan/waktu;
  - jika tidak ada → flash error.
- [ ] **T3.6** Batch-load status jadwal bulan berjalan untuk daftar aset
  (hindari N+1) di `InventoryService::viewRow()` dan `localViewRow()`:
  `schedule_id`, `schedule_status`, `schedule_date`.
- [ ] **T3.7** UI kolom aksi Master Aset:
  - tombol **Assign** jika belum ada jadwal aktif bulan ini;
  - tombol **Batalkan** jika sudah ada jadwal aktif;
  - badge status kecil (mis. “Bulan ini”);
  - konfirmasi sebelum assign/cancel;
  - tombol hanya tampil sesuai permission.
- [ ] **T3.8** Tampilkan juga aksi Batalkan di daftar Jadwal untuk konsistensi.
- [ ] **T3.9** Test: assign baru, assign ganda, cancel, assign ulang setelah
  cancel, permission ditolak, aset tanpa profil lokal.

**File utama:**
`app/Http/Controllers/MaintenanceScheduleController.php` atau controller baru,
`app/Http/Controllers/AssetController.php`,
`app/Services/Integration/InventoryService.php`,
`resources/views/assets/index.blade.php`,
`resources/views/schedules/index.blade.php`,
`routes/web.php`, seeder permission.

---

## Fase 4 — Diagram laporan maintenance di Dashboard

- [ ] **T4.1** Query 6 bulan terakhir:
  labels bulan, target per bulan, realisasi record `Selesai`, jumlah jadwal selesai.
- [ ] **T4.2** Query komposisi evaluasi record selesai:
  `BAIK`, `PERHATIAN`, `KRITIS`, `BELUM_DIEVALUASI`.
- [ ] **T4.3** Query jumlah maintenance selesai per jenis perangkat.
- [ ] **T4.4** UI dashboard:
  - grafik batang **Target vs Realisasi** 6 bulan + garis realisasi;
  - doughnut **Komposisi Status Evaluasi**;
  - bar horizontal **Maintenance per Jenis Perangkat**;
  - angka ringkas target/realisasi bulan berjalan.
- [ ] **T4.5** Guard `report.view`; tampilkan empty state bila belum ada data.
- [ ] **T4.6** Test perhitungan data dashboard (target, realisasi, komposisi).

**File utama:**
`app/Http/Controllers/DashboardController.php`,
`resources/views/dashboard.blade.php`,
komponen `x-chart`.

---

## Fase 5 — Verifikasi & rilis

- [ ] **T5.1** `php -l` untuk semua file PHP yang berubah.
- [ ] **T5.2** `php artisan route:list` memastikan route lama hilang dan route baru terdaftar.
- [ ] **T5.3** Jalankan migration + `RolePermissionSeeder`.
- [ ] **T5.4** Feature test baru untuk assign, cancel, target, dan dashboard.
- [ ] **T5.5** Jalankan seluruh test suite. Catatan: `tests/Feature/ExampleTest`
  sudah gagal sebelum perubahan ini (`/` redirect 302), bukan regresi.
- [ ] **T5.6** Smoke test manual:
  - halaman Jadwal tanpa tombol Generate/form manual;
  - assign dari Master Aset;
  - cancel dari Master Aset;
  - input target dan progress;
  - chart dashboard tampil dan angkanya sesuai.
- [ ] **T5.7** Bersihkan data uji dan pastikan tidak ada jadwal
  `AUTO`/`GENERATE` baru.

---

## Acceptance criteria

1. Tidak ada lagi pembuatan jadwal otomatis saat maintenance selesai.
2. Tidak ada tombol Generate dan form tambah jadwal manual.
3. Jadwal baru hanya dibuat melalui Assign dari Master Aset.
4. Satu aset maksimal punya satu jadwal aktif per bulan.
5. Cancel mengubah status menjadi `Dibatalkan` dan dapat di-assign ulang.
6. Target bulanan tersimpan per periode dan hanya bisa diubah dengan
   `schedule.target`.
7. Assign dan cancel hanya bisa dilakukan dengan permission masing-masing.
8. Dashboard menampilkan target vs realisasi 6 bulan, komposisi evaluasi,
   dan jumlah per jenis perangkat.
9. `next_maintenance_date` tetap terisi sebagai informasi, bukan trigger jadwal.
10. Data dan halaman lama tetap dapat dibuka tanpa error.

---

## Catatan yang perlu dikonfirmasi saat implementasi

- Pembagian role default: `MANAGER_IT` = target; `IT_STAFF` = assign/cancel;
  `ADMIN` = semua. Bisa disesuaikan.
- Edit/hapus jadwal tetap dipertahankan untuk koreksi admin.
- Target `0` dianggap “belum ditetapkan”, bukan target nol.
- Assign aset tanpa profil lokal akan membuat profil otomatis lewat API.
