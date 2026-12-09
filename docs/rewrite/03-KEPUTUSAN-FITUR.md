# 03 â€” Keputusan Fitur Penting (SUDAH DIJAWAB)

> Diperbarui: 2026-12-06 (revisi integrasi `db_user` + `assets_rs`)
> Status: **TERKUNCI** â€” implementasi mengikuti jawaban di bawah.

---

## D1 â€” Cakupan sesi ini
**Jawaban: A. Core dulu.**
- Fondasi, auth/RBAC, master data, master aset, maintenance dinamis, jadwal, follow-up.
- Laporan, dashboard lanjutan, backup, dan modul lain menyusul pada fase berikutnya.

## D2 â€” UI
**Jawaban: A. Blade + Tailwind + Alpine** (mengikuti starterpack).

## D3 â€” Data lama
**Jawaban: A. Fresh start.**
- Tidak ada migrasi data lama.
- Seeder contoh disediakan dan dapat dihapus.

## D4 â€” Input maintenance dinamis
**Jawaban: A. Metadata-driven penuh.**
- Grup, field, checklist, dan threshold disimpan di database.
- Admin dapat menambah/mengubah field lewat UI tanpa deploy.

## D5 â€” Jenis perangkat
**Jawaban: A. PC/Laptop/Workstation + Printer + UPS + Scanner.**
- Field awal mengikuti usulan di `02-RENCANA-REWRITE.md` Â§4.
- Semua field dapat diubah admin.

## D6 â€” Model user & organisasi
**Jawaban: A. Pisahkan akun IT & pengguna PC.**
- `users` = akun login tim IT (tabel lokal).
- `db_user.users` = **pengguna PC / PIC** (sumber kebenaran, lintas database).
- `organization_units` (starterpack) = unit kerja internal PM.
- `locations` tetap terpisah.

## D7 â€” Fitur lanjutan
**Jawaban: semua dipertahankan KECUALI:**
- **Tanpa scan QR.**
- **Tanpa stok spare part.**
- Tetap: approval Manager IT, auto follow-up, jadwal otomatis, laporan + ekspor, audit log, backup/restore.

## D8 â€” Role
**Jawaban: A. Tiga role PM-IT:** Administrator, Manager IT, Staff IT.

## D9 â€” Atribut aset
**Jawaban: B. Field dinamis penuh untuk master aset juga.**
- Definisi field aset per jenis disimpan di database (scope `asset`).
- Form aset dirender dinamis seperti form maintenance.
- Nilai disimpan terpisah dari nilai maintenance.

## D10 â€” Format nomor
**Jawaban: A. Format lama.**
- Maintenance: `PM-YYYYMM-0001`.
- Kode aset otomatis bila kosong (mengikuti kode dari API bila tersedia).

## D11 â€” Integrasi master aset `assets_rs` (REVISI)
**Jawaban: `/assets` jadi API-backed.**
- Master aset (identitas, PIC, lokasi, status, kondisi, nilai, serah terima) **berasal dari API `assets_rs`**.
- Menu `/assets` menampilkan daftar dari API; create/update/delete **memanggil API**.
- Tabel lokal `assets` **hanya menyimpan profil PM** (hostname, spesifikasi, kesehatan, jadwal, follow-up) yang ditautkan lewat `external_id`.
- Profil PM dibuat otomatis (`ensureProfile`) saat aset dipakai/dibuka; snapshot API disegarkan tiap halaman detail dibuka.
- Bila API tidak dapat dihubungi, halaman menampilkan peringatan dan fallback ke profil lokal (tidak error 500).
- Field master yang dipakai mengikuti API: `nama_fixed_asset`, `kode`, `kode_manual`, `asset_number`, `po`, `serial_number`, `brand`, `vendor`, `asset_type_id`, `location_id`, `status_id`, `condition_id`, `nilai_awal`, `efektif_mulai`, `taksiran_umur`, `deskripsi`, `harus_dicek_fisik`.

## D12 â€” Integrasi pengguna `db_user` (REVISI)
**Jawaban: `employees` diganti `db_user`.**
- Tabel lokal `employees` **dihapus**; pengguna PC/PIC dibaca & ditulis langsung ke `db_user.users` (+ `db_user.units`).
- Field form mengikuti sistem lama: `nama_lengkap`, `nip`, `username`, `email`, `unit_id`, `password`, `password_confirmation`.
- Setelah create/update/delete, replika user di `assets_rs` disegarkan via `POST /sync/users` (best effort; kegagalan tidak membatalkan CRUD).
- Penugasan aset (`asset_assignments`) menyimpan `pic_user_id` + snapshot `pic_name_snapshot`, `pic_nip_snapshot`, `organization_unit_snapshot`.
- `assets` menyimpan snapshot PIC: `pic_user_id`, `pic_name`, `pic_nip`, `unit_name`, `location_label`, `condition_label`.
- Bila `db_user` tidak tersedia, halaman menampilkan pesan konfigurasi (bukan 500).

## D13 â€” Batas pengujian API
**Jawaban: hanya GET yang diuji otomatis.**
- `POST`/`PUT`/`DELETE` ke `assets_rs` hanya **diimplementasikan**; pengujian ke server produksi dilakukan admin.
- `ASSETS_API_URL=https://assets.rsazra.co.id/api`, token & timeout dari `.env`.
- Penulisan bisa dimatikan sementara lewat `ASSETS_API_WRITES=false`; sinkronisasi otomatis user
  setelah CRUD `db_user` default **nonaktif** (`ASSETS_API_SYNC_USERS=false`), aksi manual tetap tersedia.

## D14 — Serah terima aset (handover) — **DIHAPUS 2026-12-09**
**Keputusan: fitur dihapus seluruhnya dari `asset_it`.**
- Alasan: alur serah terima sudah ditangani penuh di aplikasi `assets_rs`; menduplikasinya
  di sini menambah permukaan yang harus dijaga tanpa memberi nilai tambah.
- Yang dihapus: `HandoverController`, view `handovers/index` + `handovers/create`, route
  `assets.handovers.*` & `handovers.attachment`, method `handovers()`, `handoverOptions()`,
  `createHandover()`, `handoverAttachment()`, `refreshByExternalId()` di `InventoryService`,
  method API terkait + helper `multipart()` di `AssetsApiClient`, tab **Serah Terima**,
  tombol **Serah Terima**/**Buat Serah Terima**, dan panel **Serah Terima Terakhir** di detail aset.
- `handover_terakhir` tidak lagi dipetakan ke payload aset.
- Untuk serah terima, pengguna diarahkan ke `assets_rs` lewat tombol "Buka di assets_rs".

## D15 â€” Login sepenuhnya dari `db_user`
**Jawaban: kredensial mengikuti `db_user.users` (sistem-user).**
- Login memakai `username` **atau** `email` + password yang tersimpan di `db_user.users`.
- Akun `admin` / `rsazra` dari sistem lama langsung berfungsi (di-seed tertaut ke `db_user` #1).
- Tabel `users` lokal **bukan** sumber password: hanya role, status aktif, lockout, dan `db_user_id`.
- User `db_user` yang belum diberi akses ditolak; admin memberi akses lewat menu **Users** (`/users`).
- Ganti password di `/profile` menulis ke `db_user`, lalu menyalin hash ke profil lokal.
- Salinan hash lokal dipakai sebagai fallback bila `db_user` tidak dapat dihubungi.
- Opsi env: `DB_USER_AUTH=true`, `DB_USER_DEFAULT_ROLE=IT_STAFF`, `DB_USER_AUTO_PROVISION=false`.

## D16 â€” Jenis perangkat PM **tidak** diisi otomatis (REVISI)
**Jawaban pengguna: "default jenisnya kosongkan, karena dari asset memang tidak ada jenis."**
- Master `assets_rs` **tidak** memiliki field jenis perangkat PM. Yang ada hanya `tipe`
  (kategori aset RS, mis. `F/A PERALATAN UMUM DAN KANTOR`) dan `asset_type_id`.
- Karena itu `device_type_id` pada profil lokal **nullable** dan **tidak ditebak** dari `tipe`/`nama_asset`.
- Profil yang dibuat otomatis dari API selalu `device_type_id = NULL`; admin mengisi manual di form aset.
- Form aset menampilkan opsi "â€” Belum ditentukan â€”"; daftar/detail menampilkan "belum diisi".
- Konsekuensi: field dinamis, checklist, dan threshold yang terikat jenis/kategori baru muncul
  setelah admin mengisi jenis. Grup dengan `device_type_id = NULL` dan `category = NULL` tetap berlaku umum.
- Profil lama hasil tebakan (20 baris saat migrasi) dibersihkan menjadi `NULL`.

## D17 â€” Paritas GET/filter `/assets` dengan pm-it lama
**Jawaban pengguna: "get data dan filter api harus sama dengan sistem lama."**
- Nama parameter filter mengikuti legacy: `q`, `asset_type_id`, `status_id`, `condition_id`,
  `location_id`, `unit_id`, `pic_user_id`, `pic_status`, `date_from`, `date_to`, `page`, `per_page`.
- `per_page` default **25** (legacy), min 5, maks 100.
- Kolom tabel mengikuti legacy; **Nilai Awal** dan **Profil PM** dihapus atas permintaan pengguna.
- Ekspor `GET /assets/export.csv` mengikuti filter aktif + audit `export`.
- Field master yang tidak punya kolom sendiri disimpan di snapshot `api_payload` (jsonb) agar detail
  aset menampilkan `kode`, `po`, `umur`, `handover_terakhir`, `harus_dicek_fisik`, dll. seperti legacy.

## D18 â€” Pemilihan jenis perangkat dilakukan di form maintenance (REVISI D16)
**Jawaban pengguna: "seharusnya kolom jenis perangkat disimpan di lokal, tidak ada default value dan
user diarahkan memilih jenis perangkat untuk asset yg belum ada jenis perangkatnya; fokus saat ini
adalah jenis perangkat pc dan laptop."**
- Jenis perangkat **wajib dipilih eksplisit** pada form maintenance (`device_type_id` required);
  tidak ada nilai default dan tidak ada tebakan dari master `assets_rs`.
- Alur `/maintenance/create`:
  1. pilih aset (cari di API atau pilih profil PM lokal);
  2. bila profil belum punya jenis, tampil langkah **"Tentukan Jenis Perangkat"** (tanpa preselect);
  3. setelah jenis dipilih, form penuh dirender dengan field/checklist/threshold jenis tersebut.
- Pilihan disimpan ke **profil lokal** `assets.device_type_id` (+ `has_battery` mengikuti definisi jenis)
  saat record maintenance disimpan â€” bukan ke API `assets_rs`.
- Mengubah jenis pada form edit/create memuat ulang form; saat disimpan, nilai field & checklist lama
  dihapus agar tidak ada sisa template jenis sebelumnya, dan snapshot `device_type_snapshot` diperbarui.
- Template PC/Laptop disejajarkan dengan pm-it lama: grup CPU, Storage (SSD/HDD multi-baris), Baterai
  (kondisional `has_battery`), checklist `task_definitions` (`FAN_CLEAN`, `HEATSINK_CLEAN`,
  `THERMAL_PASTE`, `DUST_INTERNAL`, `KEYBOARD_CASING`, `CABLE_CHECK`, `USB_PORT`, `AIRFLOW`,
  `PHYSICAL`, `PERIPHERAL`, plus `CHARGER` khusus laptop), dan threshold legacy
  (`CPU_TEMP` 85/95 umum & 90/98 laptop, `SSD/HDD_TEMP`, `SSD/HDD_HEALTH`, `BATTERY_HEALTH` 80/60).
- Ambang storage dipisah per media lewat kolom `hardware_thresholds.storage_type` (SSD/HDD).

---

## Keputusan tetap (tidak perlu ditanyakan)

| Hal | Keputusan |
|---|---|
| Integrasi `assets_rs` API | **Dibawa** (D11) â€” `/assets` API-backed |
| Integrasi `db_user` / sistem-user | **Dibawa** (D12) â€” pengganti `employees` |
| Autentikasi aplikasi | **`db_user.users`** (D15) â€” tabel `users` lokal hanya profil akses |
| Portal self-service & keluhan pengguna | Tidak dibawa |
| Agent hardware | Tidak dibawa |
| Database | PostgreSQL `db_asset_it` + koneksi `db_user` |
| Framework | Laravel 12 + Blade + Tailwind |
| Audit | `activity_logs` starterpack |
| QR/scan | Tidak dibuat |
| Spare part | Tidak dibuat |
| Master aset | Sumber kebenaran = API `assets_rs` |
| Pengguna PC/PIC | Sumber kebenaran = `db_user.users` |
| Serah terima | Dibawa (D14) â€” dokumen & lampiran di API `assets_rs` |
| Jenis perangkat PM | **Opsional di master** (D16), **wajib dipilih di form maintenance** (D18) |
| Filter & field `/assets` | **Paritas legacy** (D17) â€” parameter `q`/`location_id`/dst, `per_page` 25 |
| Kolom tabel `/assets` | Tanpa **Nilai Awal** dan **Profil PM** (permintaan pengguna) |
| Ekspor master aset | CSV mengikuti filter (`/assets/export.csv`) |
