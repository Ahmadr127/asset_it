# Analisa Alur Sistem Saat Ini — Modul Maintenance

Tanggal analisa: 2026-12-08
Cakupan: master aset → profil PM → record maintenance → evaluasi → plan → tindak lanjut → approval → dashboard.
Metode: pembacaan kode (`routes/web.php`, controller, service, model, migration, Blade) + cek data aktual di DB `asset_it`.

---

## 1. Ringkasan eksekutif

Sistem sudah punya kerangka PM yang lengkap (record dinamis, threshold, checklist, plan bulanan,
target, follow-up, approval, dashboard). Namun ada **satu perubahan desain terakhir (plan tanpa
`technician_user_id` dan `planned_date` nullable) yang tidak diikuti di seluruh lapisan**, sehingga
muncul beberapa jalur yang saling bertabrakan:

| # | Temuan | Dampak | Tingkat |
|---|---|---|---|
| 1 | `assets.show` masih memanggil `$plan->planned_date->format()` padahal plan hasil Assign bertanggal `NULL` | **HTTP 500** saat membuka detail aset yang punya plan aktif | **P0** |
| 2 | `cancel()` mencari plan dengan `whereBetween('planned_date', …)` sedangkan `assign()` menyimpan `planned_date = NULL` | Tombol **Batalkan selalu gagal** ("Tidak ada plan aktif bulan ini") | **P0** |
| 3 | Assign tidak pernah mengisi tanggal, padahal keputusan T3.4 menetapkan "tanggal hari ini" | Plan hilang dari kalender, dashboard Jatuh Tempo/Terlambat/Rencana Terdekat, tooltip aset; "1 plan aktif per bulan" tidak bisa ditegakkan | **P1** |
| 4 | Assign memblokir berdasarkan plan aktif **tanpa filter bulan** | Satu aset hanya bisa punya 1 plan seumur hidup; rencana bulan depan tidak bisa dibuat sebelum plan lama selesai/dibatalkan | **P1** |
| 5 | `complete()` menutup plan aktif termasuk yang `planned_date IS NULL` | Plan bulan lain (yang dibuat lebih awal) ikut tertutup sebagai "Selesai" | **P1** |
| 6 | `plan_id` pada `maintenance_records` tidak pernah terisi (tidak ada di validasi, tidak diteruskan dari halaman Plan) | Relasi record ↔ plan hanya satu arah; `MaintenanceRecord::plan` selalu `null` | **P1** |
| 7 | Kolom `technician_user_id` sudah di-drop dari plan, tapi view masih memanggil `$plan->technician`; tautan record↔plan terbelah dua arah | Kolom "Teknisi" di dashboard & detail aset selalu "—"; relasi plan→record selalu kosong | **P2** |
| 8 | `complete()` tidak idempoten (bisa dipanggil ulang lewat endpoint) | Follow-up otomatis duplikat, `AssetMovement` ganda, plan tertutup berulang | **P2** |
| 9 | `update()` untuk record yang sudah selesai hanya re-evaluasi | Status record berubah tapi `assets.current_health_status`, `next_maintenance_date`, follow-up, approval tidak ikut | **P2** |
| 10 | Permission `maintenance.edit_completed` & `plan.cancel` hanya dijaga di UI, tidak di route | User dengan `maintenance.update` / `plan.manage` bisa melewati pemisahan hak akses | **P2** |
| 11 | Tidak ada scheduler/command; status `Terlambat` tidak pernah ditulis | "Jatuh tempo/terlambat" hanya dihitung on-the-fly dari `planned_date`, tidak ada penanda/notifikasi (**logic dihapus 2026-12-09**) | **P2** |
| 12 | Timezone aplikasi masih `UTC` (`.env` tidak punya `APP_TIMEZONE`) | Tanggal "hari ini" dan batas periode bulanan bergeser 7 jam | **P2** |
| 13 | Tidak ada test otomatis untuk maintenance/plan | Regresi seperti #1/#2 tidak terdeteksi (T5.4 belum dikerjakan) | **P2** |

### 1a. Status perbaikan (putaran 2 — 2026-12-08)

Temuan #1–#9 sudah dikerjakan; P2-9 s/d P2-13 masih terbuka.

| # | Temuan | Status | Perbaikan |
|---|---|---|---|
| 1 | `assets.show` error `planned_date` null | ✅ Selesai | Null-safe `?->format()` + filter query |
| 2 | `cancel()` tidak menemukan plan hasil Assign | ✅ Selesai | `cancel()` memakai predikat sama dengan `assign()`: `whereBetween(...)->orWhereNull(...)` |
| 3 | Assign tidak mengisi tanggal | ✅ Selesai | `assign()` menyimpan `planned_date = today()` (kembali ke T3.4) |
| 4 | Assign memblokir lintas bulan | ⚠️ Sebagian | `assign()` masih mencari plan aktif tanpa filter bulan (lihat P1-4) |
| 5 | `complete()` menutup plan bulan lain | ✅ Selesai | Diganti `syncPlan()`: hanya plan aktif **di periode tanggal maintenance** |
| 6 | `plan_id` record tidak pernah terisi | ✅ Selesai | `plan_id` diteruskan dari halaman Plan **dan** di-resolve otomatis di `MaintenanceController::resolvePlanId()` untuk pintu Master Aset |
| 7 | Relasi record↔plan terbelah dua arah | ✅ Selesai | `MaintenancePlan::record()` = `belongsTo(..., 'maintenance_record_id')`; ditambah `records()` + `resolvedRecord()`; kedua arah diisi bersamaan oleh `syncPlan()` |
| 8 | `complete()` tidak idempoten | ✅ Selesai | Guard `if ($record->completed_at !== null) return $record->fresh();` di awal `complete()` |
| 9 | Periode plan ditulis ulang di tiap tempat | ✅ Selesai | Scope `MaintenancePlan::inPeriod()` dipakai bersama `/plans` + dashboard (lihat §10a) |

> **2026-12-09 — `planned_date` dihapus.** Rujukan `planned_date` di tabel/§1a ini
> adalah histori. Aturan yang berlaku sekarang ada di §7 dan §10b: `created_at` =
> waktu plan dibuat (bukan tenggat), tanggal realisasi = `maintenance_date` record,
> dan kartu/logic **Jatuh Tempo/Terlambat** sudah dihapus.

**Sumber kebenaran realisasi (T2.7).** Realisasi = `maintenance_records` berstatus `Selesai` pada
periode, dihitung oleh `MaintenanceTarget::actualForPeriod()`. Agar tabel `/plans` tidak lagi berbeda
dengan kartu Target, setiap record `Selesai` kini **selalu** punya plan pasangan lewat `syncPlan()`,
dan backfill data lama sudah dijalankan (PM-202612-0001 → plan 4, PM-202612-0002 → plan 7).

**Aturan `syncPlan()`** (`MaintenanceService`), berurutan:
1. Record sudah menunjuk plan (`plan_id`) → plan itu yang ditutup.
2. Ada **tepat satu** plan aktif aset (tanpa filter bulan) → tutup plan itu.
3. **Lebih dari satu** kandidat (ambigu) → jangan menebak **dan jangan** membuat plan baru; record
   dibiarkan tanpa plan sampai plan ganda dirapikan. (Membuat plan baru di sini justru menambah baris
   kembar untuk aset yang sama.)
4. Tidak ada kandidat → buat plan `Selesai` dengan `source = 'MAINTENANCE'`; `created_at` = waktu
   plan dibuat (bukan dimundurkan ke tanggal maintenance).

**Pintu masuk maintenance.** Ada dua tombol yang kini berperilaku sama:
`/plans` mengirim `plan_id` eksplisit; tombol di Master Aset (`assets/index`, `assets/show`) hanya
mengirim `asset_id`, lalu `MaintenanceController::resolvePlanId()` mencari satu-satunya plan aktif
aset itu (tanpa filter bulan). Bila kandidatnya lebih dari satu, form dibiarkan tanpa `plan_id`.

**Verifikasi.** Diuji dengan transaksi ber-rollback (data asli aman):

| Kasus | Harapan | Hasil |
|---|---|---|
| Satu plan aktif, maintenance tanpa `plan_id` | Tertaut ke plan itu, tanpa plan baru | ✅ |
| Dua plan aktif di bulan sama | Tidak menebak, tidak buat plan baru | ✅ |
| Tanpa plan sama sekali | Plan `Selesai`/`MAINTENANCE` dibuat & tertaut | ✅ |
| `complete()` dipanggil 3× | Jumlah plan & `AssetMovement` tetap | ✅ |
| Plan bulan lain (Nov/Jan) | Tidak ikut tertutup | ✅ |
| Draft → Selesai lewat `update()` | Plan tertaut & tertutup | ✅ |
| Tombol Master Aset, 1 plan aktif | Form menerima `plan_id` | ✅ |
| Tombol Master Aset, 2 plan aktif | Form menerima `null` | ✅ |
| Kartu Target vs tabel `/plans` | Angka sama (2 = 2) | ✅ |

---

## 2. Peta modul & entitas

```
routes/web.php
├── /maintenance*            → MaintenanceController          → MaintenanceService
│                                                              → DynamicFieldService
│                                                              → EvaluationService
├── /plans*              → MaintenancePlanController  → MaintenanceTarget
├── /maintenance-templates*  → MaintenanceTemplateController  → FieldGroup/FieldDefinition/
│                                                               ChecklistDefinition/HardwareThreshold
├── /assets/{asset}/plan → MaintenancePlanController@assign/cancel
└── /follow-ups*, /repairs*  → FollowUpController, RepairController
```

### Entitas inti

| Tabel | Peran | Catatan |
|---|---|---|
| `assets` | **Profil PM lokal** (bukan master) | ditautkan ke `assets_rs` lewat `external_id`; `device_type_id` nullable |
| `device_types` | Jenis perangkat PM | sumber `category`, `has_battery`, interval default |
| `field_groups` / `field_definitions` | Metadata form dinamis | scope `asset` & `maintenance`, filter `device_type_id`/`category`/`condition` |
| `maintenance_records` | Record PM | nomor `PM-YYYYMM-####`, snapshot aset, hasil evaluasi, approval |
| `maintenance_value_sets` / `maintenance_field_values` | Nilai field dinamis per record | repeatable group (mis. storage multi-baris) |
| `maintenance_checklist_definitions` / `_results` | Checklist per jenis | status: Sudah dilakukan / Tidak diperlukan / Belum dilakukan |
| `hardware_thresholds` | Ambang evaluasi | specificity: device_type > storage_type/model > brand > interface |
| `maintenance_plans` | Rencana PM | `created_at` = waktu plan dibuat (**bukan** tenggat), `technician_user_id` **sudah di-drop**, `source` = ASSIGN/MANUAL/AUTO; kolom `planned_date` **dihapus 2026-12-09** |
| `maintenance_targets` | Target bulanan | `period` = `YYYY-MM`, unik |
| `follow_up_actions` / `repair_records` | Tindak lanjut & perbaikan | follow-up otomatis saat hasil ≠ BAIK |
| `app_settings` | Parameter sistem | `approval_mode`, `interval_*_days`, `auto_follow_up`, `due_soon_days` |

---

## 3. Alur 1 — Master aset → profil PM

```mermaid
flowchart TD
    A[/assets/ daftar/] -->|GET list API assets_rs| B[InventoryService::list]
    B --> C{profil lokal ada?}
    C -->|tidak| D[baris hanya dari API<br/>profil TIDAK dibuat]
    C -->|ya| E[gabung health + next_maintenance + status plan bulan ini]
    F[/maintenance/create?q=/] --> G[InventoryService::searchMaster]
    G --> H[ensureProfiles → CREATE/UPDATE profil lokal]
    I[/assets/{id}/] --> J[refresh snapshot API bila > 5 menit]
    J --> K[ensureProfile]
```

Poin penting:
- Master identitas (kode, PIC, lokasi, status, kondisi, nilai, serah terima) **milik API `assets_rs`**.
  Tabel `assets` = profil PM (hostname, spesifikasi, jenis, kesehatan, plan).
- `device_type_id` **tidak ditebak** dari API (keputusan D16/D18). Profil baru selalu `NULL`.
- Efek samping: `searchMaster()` **membuat profil** untuk 20 hasil pencarian (write ke DB hanya karena
  user mengetik di kolom cari). Konsisten dengan kebutuhan maintenance, tapi perlu disadari.

---

## 4. Alur 2 — Membuat maintenance (Draft)

```mermaid
flowchart TD
    A[/maintenance/create/] --> B{asset dipilih?}
    B -->|belum| C[cari aset di API / pilih profil lokal]
    C --> A
    B -->|ya| D{device_type_id NULL?}
    D -->|ya| E[Langkah "Tentukan Jenis Perangkat"<br/>GET ?device_type_id=]
    E --> F[render form penuh]
    D -->|tidak| F
    F --> G[POST /maintenance]
    G --> H[MaintenanceController::store]
    H --> I[validated: asset_id, device_type_id, date, status, values, checklist, attachments]
    I --> J[MaintenanceService::create  — DB::transaction]
    J --> K[syncDeviceType → tulis assets.device_type_id + has_battery]
    K --> L[snapshot aset + NumberSequence PM-YYYYMM-0001]
    L --> M[saveMaintenanceValues + saveChecklist]
    M --> N{status = Selesai?}
    N -->|ya| O[complete]
    N -->|tidak| P[Draft]
    O --> Q[storeAttachments — DI LUAR transaksi]
    P --> Q
    Q --> R[redirect /maintenance/{id}]
```

Detail yang perlu dicatat:
- **Jenis perangkat dipilih di form maintenance dan ditulis ke profil aset** (`syncDeviceType`). Jika
  jenis berubah saat edit, seluruh `valueSets` + `checklistResults` record itu dihapus dan snapshot
  diperbarui (agar tidak ada sisa template jenis lama).
- Nomor record mengikuti bulan `maintenance_date` (backdate membuat sequence bulan lain).
- Lampiran (`attachments.*`, maks 10 MB, **tanpa validasi MIME**) disimpan setelah transaksi selesai,
  sehingga kegagalan upload tidak membatalkan record.

---

## 5. Alur 3 — Menyelesaikan maintenance (`complete`)

Dipicu oleh: (a) `POST /maintenance/{id}/complete`, (b) simpan form dengan `status = Selesai`
(create maupun update).

```mermaid
flowchart TD
    A[complete] --> B[assertRequiredFields<br/>field required_on_complete]
    B -->|gagal| Z[ValidationException → rollback]
    B --> C[EvaluationService::evaluate]
    C --> D[status = Selesai, completed_at, evaluated_status]
    D --> E[approval_status dari app_settings.approval_mode]
    E --> F[resolveNextInterval:<br/>KRITIS 45 / PERHATIAN 75 / default jenis]
    F --> G[next_maintenance_date = maintenance_date + interval]
    G --> H[tutup plan aktif aset:<br/>status Terjadwal/Dalam Proses/Ditunda<br/>planned_date di bulan maintenance_date<br/>ATAU planned_date IS NULL]
    H --> I[update assets: current_health_status,<br/>last/next_maintenance_date, physical_condition]
    I --> J{hasil BAIK?}
    J -->|ya| K[hapus follow-up auto milik record]
    J -->|tidak| L[buat follow-up auto baru<br/>prioritas Kritis/Sedang]
    K --> M[AssetMovement MAINTENANCE]
    L --> M
    M --> N[record->fresh]
```

Catatan penting:
- Penutupan plan memakai **bulan `maintenance_date`**, ditambah klausa `orWhereNull('planned_date')`.
  Klausa ini diperlukan untuk plan hasil Assign (tanggal null) tetapi berisiko menutup plan bulan lain.
- `physical_condition` aset diperbarui dari **kondisi fisik record** saja.
  `final_condition` (M.FINAL) sudah dihapus dari form; kolomnya tetap ada untuk data historis.
- Status tindak lanjut hanya **Perlu / Tidak Perlu**. `Perlu` selalu membuat follow-up;
  `Tidak Perlu` menghapus follow-up otomatis record tersebut. Bila kosong, perilaku lama
  (auto follow-up untuk hasil non-BAIK) tetap berlaku.
- PIC tindak lanjut tidak lagi diisi dari form maintenance; dikelola di menu Tindak Lanjut.

---

## 6. Alur 4 — Evaluasi & threshold

```
field is_evaluable + value_number NOT NULL
  → kode = threshold_code ?: evaluation_parameter
  → pilih HardwareThreshold paling spesifik
     (device_type 8 | storage_type 4 | model_pattern 4 | brand 2 | interface 1)
  → levelFor(value, threshold): direction ABOVE/BELOW, warning/critical
  → level per field disimpan di maintenance_field_values.evaluated_level
  → status record = level TERBURUK (BELUM < BAIK < PERHATIAN < KRITIS)
  → detectDeclines: bandingkan dengan record Selesai sebelumnya (app_settings.significant_drop_percent)
```

Status akhir menentukan `approval_status`:
- `SEMUA` → semua record "Menunggu Persetujuan"
- `KRITIS` (default bila setting kosong) → hanya KRITIS
- lainnya → "Tidak Diperlukan"

> Saat ini tabel `app_settings` **kosong** di DB, sehingga `approval_mode` jatuh ke default `KRITIS`.

---

## 7. Alur 5 — Plan / rencana (setelah rewrite 2026-12-08, revisi 2026-12-09)

```mermaid
flowchart LR
    A[Master Aset<br/>tombol Assign] -->|POST /assets/{id}/plan| B[assign]
    B --> C{ada plan aktif?}
    C -->|ada| D[info: sudah ada rencana aktif]
    C -->|tidak, ada Dibatalkan<br/>dibuat bulan berjalan| E[reaktivasi baris<br/>created_at tetap]
    C -->|tidak| F[create: status Terjadwal,<br/>source ASSIGN, created_at = sekarang]
    A -->|POST /assets/{id}/plan/cancel| G[cancel]
    G --> H[cari plan aktif aset<br/>tanpa filter bulan]
    H -->|tidak ketemu| I[error: tidak ada plan aktif]
    H -->|ketemu| J[status = Dibatalkan<br/>cancelled_at/by + alasan]
    P[/plans tombol Batalkan/] -->|POST /plans/{id}/cancel| G2[cancelPlan]
    G2 --> H2{status masih aktif?}
    H2 -->|tidak| I2[error: plan tidak bisa dibatalkan]
    H2 -->|ya| J
    K[/maintenance selesai/] --> L[tutup satu-satunya plan aktif aset<br/>tanpa filter bulan]
    L --> M[tidak ada plan aktif →<br/>buat plan Selesai, created_at = sekarang]
```

Fitur pendukung:
- `/plans?month=YYYY-MM` — daftar per bulan (default bulan berjalan), tab Tabel/Kalender,
  navigasi bulan, filter bulan.
- **Target bulanan** (`plan.target`): `maintenance_targets.period`, realisasi =
  `COUNT(maintenance_records WHERE status='Selesai' AND maintenance_date dalam periode)`.
- Edit plan (**status saja**; input tanggal dan catatan dihapus), hapus plan (`plan.manage`).
- Generate/tambah manual **sudah dihapus** sesuai keputusan; plan hanya lahir dari Assign.

**Semantik tanggal (penting).**
- `maintenance_plans.created_at` = **kapan plan dibuat**. Bukan tenggat, bukan hari-H plan.
  Karena itu ia dipakai untuk mengelompokkan plan per bulan tampilan, bukan untuk
  menghitung keterlambatan.
- Tanggal realisasi plan = `maintenance_records.maintenance_date` dari record `Selesai`
  (`MaintenancePlan::referenceDate()`); kalender memakai tanggal ini.
- Tenggat maintenance aset (`assets.next_maintenance_date`) tetap disimpan sebagai
  informasi jadwal berikutnya. Logic/kartu **Jatuh Tempo** dan **Terlambat** dihapus
  (2026-12-09), jadi tidak ada perhitungan due/late di dashboard.

---

## 8. Alur 6 — Tindak lanjut & perbaikan

```
complete() → keputusan tindak lanjut:
  follow_up_status = "Perlu"       → SELALU buat FollowUpAction (walau evaluasi BAIK)
  follow_up_status = "Tidak Perlu" → hapus FollowUpAction otomatis record ini
  follow_up_status kosong          → buat hanya bila evaluasi ≠ BAIK & auto_follow_up = 1
     → FollowUpAction (is_auto_generated = 1, status Terbuka, tanpa target_date)

FollowUpController → index (open / status / prioritas), store (manual via modal), update, destroy
RepairController   → store: repair_records + follow_up terkait → status "Dalam Proses"
```

- Tindak lanjut **tidak punya tenggat** (`target_date` dihapus). Dulu nilainya diisi
  `next_maintenance_date`, sehingga tampak seperti tenggat padahal itu jadwal servis
  berikutnya. Prioritas mengikuti hasil evaluasi: KRITIS → `Kritis`, selain itu `Sedang`.
- Follow-up otomatis **hanya** dibuat/dihapus oleh `complete()`; tidak ada rekonsiliasi saat record diedit.
- Tindak lanjut manual dibuat dari tombol **Tambah Tindak Lanjut** di `/follow-ups`
  (`is_auto_generated = 0`), dengan aset, prioritas, PIC, dan deskripsi.
- Perbaikan (repair) tidak mengubah kondisi aset maupun status follow-up ke "Selesai" otomatis.

---

## 9. Alur 7 — Approval

```
approval_status = "Menunggu Persetujuan" (sesuai approval_mode)
   → halaman detail menampilkan form Setujui (permission maintenance.approve)
   → POST /maintenance/{id}/approve → approval_status = Disetujui, approved_by/at/notes
```

Tidak ada penolakan (reject) atau alur balik ke Draft; approver bebas menyetujui record miliknya sendiri.

---

## 10. Alur 8 — Dashboard

| Widget | Sumber data | Catatan |
|---|---|---|
| Total Aset | `InventoryService::countForDashboard()` (cache 5 menit) | master API |
| Maintenance Bulan Ini | `maintenance_records` status Selesai, bulan berjalan | — |
| Target Bulan Ini | `maintenance_targets.target` untuk bulan berjalan | — |
| Tindak Lanjut Terbuka | `follow_up_actions` status ∉ (Selesai, Dibatalkan) | — |
| Target vs Realisasi 6 bulan | `maintenance_targets` + record Selesai | 6 bulan terakhir, tidak ikut filter bulan |
| Card Target (kiri) | `MaintenanceTarget::forPeriod($selectedMonth)` | ikut filter bulan; judul card = angka target |
| Card Realisasi (kanan) | `MaintenanceTarget::actualForPeriod($selectedMonth)` | ikut filter bulan; judul card = angka realisasi |

### 10a. Filter bulan di dashboard (2026-12-08)

Kedua card ringkasan memakai satu pemilih bulan (`?month=YYYY-MM`, default bulan
berjalan). Nilai tidak valid (mis. `2026-13`, `abc`) dikembalikan ke bulan berjalan,
bukan error.

Kedua card **tidak lagi memakai judul teks** ("Rencana Terdekat" / "Maintenance
Terbaru"). Kepala card berisi angka bulan terpilih:

- card kiri — `Target <bulan> <angka target>`, subjudul `<n> plan pada bulan ini · realisasi <x> (<y>%)`;
- card kanan — `Realisasi <bulan> <angka realisasi>`, subjudul `<n> record pada bulan ini · dari target <t>`.

Karena judul perlu penekanan (angka besar), komponen `x-card` menerima slot baru
`titleHtml` yang dirender tanpa escape. Isinya **hanya** boleh berasal dari template
Blade sendiri — jangan pernah diisi input pengguna. `title` biasa tetap berperilaku
seperti sebelumnya (di-escape, dirender sebagai `<h5>`).

Penting: variabel string bulan **tidak** boleh bernama `$month` di
`DashboardController::index()`, karena loop grafik tren memakai `$month` untuk objek
Carbon. Nama yang dipakai: `$selectedMonth` (string) + `$monthStart`/`$monthEnd`.

Periode plan memakai scope `MaintenancePlan::inPeriod()` — **satu definisi** yang
dipakai bersama oleh `/plans`, dashboard, dan Master Aset, sehingga jumlah plan pada
tempat-tempat itu tidak bisa berbeda. Aturannya:

1. `created_at` (waktu plan dibuat) di dalam periode;
2. tanggal realisasi record (`maintenance_date`, status `Selesai`) di dalam periode.

Karena aturan (2), satu plan bisa muncul di **dua** bulan: bulan pembuatan dan bulan
realisasi. Ini disengaja agar plan tidak "hilang" dari kalender bulan realisasinya.
`created_at` **hanya** keterangan kapan plan dibuat; tenggat maintenance tetap
`assets.next_maintenance_date`.

`/maintenance` juga menerima `?month=YYYY-MM` (opsional; kosong = semua bulan) supaya
tautan "Lihat semua" dari dashboard membawa bulan yang sedang dipilih.

### 10b. Penghapusan `planned_date` (2026-12-09)

Kolom `maintenance_plans.planned_date` **dihapus dari database** lewat migrasi
`2026_12_09_000000_drop_planned_date_from_maintenance_plans.php` (index
`planned_date,status` ikut dibuang; `down()` menambah kembali kolom nullable + index).
Keputusan ini sudah dikonfirmasi pengguna dan bersifat destruktif terhadap tanggal
rencana lama.

Aturan pengganti:

| Kebutuhan | Sumber baru |
|---|---|
| Tanggal plan / pengelompokan bulan | `created_at` (waktu plan dibuat) |
| Tanggal realisasi di kalender | `maintenance_date` record `Selesai` |
| Tenggat / jatuh tempo / terlambat | **tidak ada** — logic dan kartunya dihapus; `assets.next_maintenance_date` tetap informasi jadwal berikutnya |
| Tampilan kolom tanggal plan | dua kolom terpisah: **Dibuat** (`created_at`) dan **Realisasi** (`maintenance_date` record); input tanggal di form edit dihapus |

Perubahan kode yang menyertainya:

- `MaintenancePlan` — `planned_date` dihapus dari `$fillable`/cast; `referenceDate()`
  memakai `maintenance_date` record `Selesai`, jika tidak `created_at`;
  `inPeriod()` memakai `created_at` + tanggal realisasi.
- `MaintenanceService::syncPlan()` — kandidat = **satu-satunya plan aktif aset**
  (tanpa filter bulan). Plan otomatis dari `complete()` **tidak** memundurkan
  `created_at`; tanggal realisasinya dibaca dari record.
- `MaintenancePlanController` — `assign()` hanya me-reaktivasi plan `Dibatalkan`
  yang dibuat bulan berjalan (selain itu membuat plan baru); `cancel()` mencari
  plan aktif aset tanpa filter bulan; `update()` tidak lagi menerima tanggal.
- `MaintenanceController::resolvePlanId()` — mencari plan aktif aset tanpa filter bulan.
- `DashboardController` — kartu **Jatuh Tempo** dan **Terlambat** dihapus
  beserta query `$dueSoon`/`$late`; chart/tooltip plan memakai `created_at`.
- View `plans/index`, `dashboard`, `assets/show` — kolom **Dibuat** memakai
  `created_at`; `plans/index` dan `dashboard` menampilkan **Realisasi** sebagai
  kolom terpisah, bukan digabung; `planned_date` tidak direferensikan lagi.

Verifikasi (2026-12-09): migrasi berhasil di PostgreSQL, kolom & index lama hilang,
7 plan/3 record utuh, semua halaman utama 200, `inPeriod` cocok dengan dashboard
untuk Sep 2026–Feb 2027, dan uji transaksi ber-rollback (cancel → assign ulang,
`complete()` record Draft, serta pembuatan plan otomatis) berjalan sesuai aturan.

---

## 11. Temuan detail

### P0-1 — Detail aset error 500 untuk aset dengan plan aktif
`app/Http/Controllers/AssetController.php:191` memuat plan aktif **tanpa filter tanggal**:
```php
'plans' => fn ($q) => $q->whereIn('status', ['Terjadwal', 'Dalam Proses'])->orderBy('planned_date'),
```
`resources/views/assets/show.blade.php:351` merender:
```php
{{ $plan->planned_date->format('d/m/Y') }}
```
Semua plan hasil Assign bernilai `NULL` (terverifikasi: 5 dari 6 baris di DB). Membuka detail aset
tersebut → *Call to a member function format() on null*.
Perbaikan: `{{ $plan->planned_date?->format('d/m/Y') ?? '—' }}` **dan** filter query
(`whereNotNull('planned_date')` atau tampilkan "belum diplankan").

### P0-2 — Cancel tidak pernah menemukan plan hasil Assign — ✅ SELESAI
`MaintenancePlanController.php:159-162`:
```php
->whereBetween('planned_date', [$start, $end])
->whereIn('status', ['Terjadwal', 'Dalam Proses', 'Ditunda'])
```
Karena `assign()` menyimpan `planned_date = NULL` (`:122` dan `:134`), `whereBetween` tidak pernah cocok
→ tombol "Batalkan" di Master Aset selalu gagal.
Perbaikan: samakan predikat dengan `assign()` dan `complete()`, mis.
`where(fn ($q) => $q->whereBetween('planned_date', [$start,$end])->orWhereNull('planned_date'))`.

**Perbaikan diterapkan:** `cancel()` sekarang memakai predikat `whereBetween('planned_date', …)->orWhereNull('planned_date')`
yang identik dengan `assign()`, sehingga plan bertanggal kosong (data lama) tetap bisa dibatalkan.

### P1-3 — Assign tidak mengisi tanggal (drift dari keputusan T3.4) — ✅ SELESAI
Konsekuensi berantai: kalender kosong, dashboard "Jatuh Tempo/Terlambat/Rencana Terdekat" kosong,
tooltip `monthAssets` kosong, dan konsep "periode" plan hilang (hanya `created_at` yang menentukan
bulan tampil — lihat `MaintenancePlanController::index:30-36` dan
`InventoryService::plansForProfiles:409-419`).
Rekomendasi: `planned_date = today()` (atau tanggal yang bisa dipilih user), sehingga periode plan
eksplisit dan filter bulan menjadi konsisten di semua tempat.

**Perbaikan diterapkan:** `assign()` mengisi `planned_date = today()` (kembali ke keputusan T3.4).
Query periode di `/plans` dan `InventoryService::plansForProfiles()` tetap menyertakan plan
`planned_date IS NULL` lewat `created_at` sebagai fallback untuk data lama.

### P1-4 — Assign memblokir lintas bulan — ⚠️ BELUM SELESAI
`MaintenancePlanController.php:107-113` mencari plan aktif **tanpa** `planned_date` bulan berjalan.
Akibatnya satu aset hanya punya satu plan aktif seumur hidup dan rencana bulan berikutnya tidak bisa
dibuat. Bertentangan dengan acceptance criteria #4.
Rekomendasi: batasi pencarian ke periode berjalan (setelah P1-3 dibereskan), atau tambahkan kolom
`period` (`YYYY-MM`) pada `maintenance_plans` sebagai kunci unik `(asset_id, period)`.

### P1-5 — `complete()` menutup plan yang bukan milik bulan tersebut — ✅ SELESAI
`MaintenanceService.php:156-171` memakai `orWhereNull('planned_date')`. Jika aset punya plan aktif
tanpa tanggal yang dibuat untuk bulan depan, plan itu ikut berubah menjadi `Selesai` dan terisi
`maintenance_record_id` yang salah.
Rekomendasi: setelah P1-3 (tanggal selalu terisi) hapus klausa `orWhereNull`, atau batasi dengan
`created_at` pada bulan yang sama.

**Perbaikan diterapkan:** blok `$plansToClose` diganti `syncPlan()`. Plan yang ditutup hanya plan yang
ditunjuk eksplisit oleh record, atau satu-satunya plan aktif pada **periode tanggal maintenance**.
Plan bulan lain tidak tersentuh (diuji: plan Nov & Jan tetap `Terjadwal`).

### P1-6 — `plan_id` record tidak pernah terisi — ✅ SELESAI
- `MaintenanceController::validated()` tidak punya aturan `plan_id`.
- Link "Maintenance" di halaman Plan hanya mengirim `asset_id`
  (`resources/views/plans/index.blade.php:110`).
- `MaintenanceService::baseAttributes()` membaca `$data['plan_id'] ?? $record?->plan_id` → selalu `null`.

Akibat: `MaintenanceRecord::plan()` selalu `null`, sedangkan kebenaran relasi hanya ada di
`maintenance_plans.maintenance_record_id`. Dua arah tautan, satu yang terpakai.
Rekomendasi: teruskan `plan_id` dari halaman Plan, tambahkan `'plan_id' => ['nullable','exists:maintenance_plans,id']`,
dan isi saat `complete()`; atau hapus kolomnya bila memang tidak dipakai.

**Perbaikan diterapkan:** `plan_id` kini mengalir penuh — hidden input di `maintenance/_form.blade.php`,
aturan validasi `exists:maintenance_plans,id`, `baseAttributes()`, lalu `syncPlan()` mengisi kedua arah.
Tombol di Master Aset (yang hanya mengirim `asset_id`) di-resolve otomatis oleh
`MaintenanceController::resolvePlanId()`, sehingga kedua pintu konsisten.

### P2-7 — Relasi & kolom teknisi pada plan
- `maintenance_plans.technician_user_id` sudah di-drop (migration `2026_12_08_000002`).
- `MaintenancePlan` tidak punya relasi `technician()`.
- `resources/views/dashboard.blade.php:131` dan `resources/views/assets/show.blade.php:352` masih
  memanggil `$plan->technician?->name` → selalu "—" (tidak error, tapi UI menyesatkan).
- Tautan record ↔ plan ada **dua arah**: `maintenance_plans.maintenance_record_id` (terisi oleh
  `complete()`) dan `maintenance_records.plan_id` (tidak pernah terisi, lihat P1-6).
  `MaintenancePlan::record()` = `hasOne(MaintenanceRecord, 'plan_id')` sehingga selalu kosong,
  padahal data tersedia di kolom seberang.

Rekomendasi: hapus kolom "Teknisi" dari tabel plan, dan ubah `record()` menjadi
`belongsTo(MaintenanceRecord::class, 'maintenance_record_id')` (atau pilih satu arah saja dan hapus
kolom lainnya).

### P2-8 — `complete()` tidak idempoten — ✅ SELESAI
Route `POST /maintenance/{id}/complete` tidak memeriksa status record. Memanggilnya dua kali:
evaluasi diulang, `AssetMovement` dibuat lagi, plan ditutup lagi, dan **follow-up otomatis baru dibuat
lagi** (`maybeCreateFollowUp` selalu `create`, tidak `updateOrCreate`).
Rekomendasi: guard `abort_if($record->status === 'Selesai')` atau `firstOrCreate` untuk follow-up.

**Perbaikan diterapkan:** guard di awal `complete()`:
`if ($record->completed_at !== null) { return $record->fresh(); }`.
Karena `complete()` dipanggil dari `create()` **dan** `update()`, guard ini sekaligus mencegah
plan/`AssetMovement`/follow-up ganda saat record `Selesai` disimpan ulang. Diuji: 3× pemanggilan →
jumlah plan dan `AssetMovement` tidak berubah.

### P2-9 — Edit record selesai tidak menyinkronkan efek samping
`MaintenanceService::update():118-122`:
```php
if (status === 'Selesai' && ! $record->completed_at) { $this->complete(...); }
elseif ($record->completed_at) { $this->evaluation->evaluate($record); }
```
Cabang kedua hanya menghitung ulang `evaluated_status`/`evaluation_data`, **tanpa** memperbarui
`next_maintenance_date`, `assets.current_health_status`, penutupan plan, follow-up, dan `approval_status`.
Karena `AssetController::show()` juga menyelaraskan `assets.current_health_status` dari record terakhir,
nilai aset bisa "berubah sendiri" hanya ketika halaman detail dibuka — dua sumber kebenaran.

### P2-10 — Pemisahan permission tidak dijaga di route
| Permission di seeder | Dipakai di | Seharusnya juga di route |
|---|---|---|
| `maintenance.edit_completed` | hanya `maintenance/show.blade.php:28` | `maintenance.edit` / `maintenance.update` |
| `plan.cancel` | hanya `assets/index.blade.php:178` | `plans.update` (modal bisa set status `Dibatalkan`) |
| `view_dashboard` | hanya `config/menu.php` | route `/dashboard` (sekarang hanya `auth,active,password.changed`) |
| `report.view`, `report.export`, `asset.import` | tidak dipakai di kode mana pun | fitur laporan belum ada |

### P2-11 — Tidak ada penjadwalan & status `Terlambat`
`routes/console.php` hanya berisi `inspire`, tidak ada folder `app/Console`. Status `Terlambat` tidak
pernah ditulis. Query ad-hoc "jatuh tempo"/"terlambat" di `DashboardController` **sudah dihapus
2026-12-09**; `assets.next_maintenance_date` kini hanya informasi jadwal berikutnya.

### P2-12 — Timezone
`config/app.php` masih `'timezone' => 'UTC'`, `.env` tidak mendefinisikan `APP_TIMEZONE` (rencana Fase 0:
`Asia/Jakarta`). `now()` bergeser 7 jam → "hari ini" untuk Assign, periode bulanan target, dan
`maintenance_date` default berpotensi salah hari di akhir/awal bulan.

### P2-13 — Minim pengujian
`tests/` hanya berisi `ExampleTest`. T5.4 (feature test assign/cancel/target/dashboard) belum dikerjakan,
sehingga bug P0-1/P0-2 tidak terdeteksi.

### Temuan kecil lainnya
- `MaintenancePlanController::updateTarget():78-86` menulis `created_by` pada kedua array
  `updateOrCreate`, lalu "memperbaikinya" dengan `update(['created_by' => $target->getOriginal('created_by')])`.
  Setelah `save()`, `getOriginal()` sudah tersinkron dengan nilai baru → **`created_by` ikut tertimpa
  user terakhir yang mengubah target**.
- `bulkAssign()` + route `plans/bulk-assign` adalah dead code (selalu redirect).
- `$technicians` masih dikirim ke view `plans.index` tetapi tidak dipakai.
- `$chartPlans` dan `MaintenanceTarget::progress()` dihitung/disediakan tetapi tidak dipakai view.
- Lampiran maintenance **tidak punya route unduh** (hanya upload & delete, disk `local` = privat),
  berbeda dengan lampiran serah terima yang punya proxy download.
- Form maintenance tidak menyediakan input `follow_up_pic` walau kolom & `baseAttributes` mendukungnya.
- `MaintenanceController::index` mengirim `healths` tetapi view tidak merender filter `health`
  (filter tetap bisa dipakai lewat query string).
- `storeAttachments` tidak membatasi MIME (`pdf/jpg/png`), hanya ukuran.
- `update()` mengizinkan pindah `asset_id`; aset lama tidak dihitung ulang kesehatan/next date-nya.

---

## 12. Rencana perbaikan yang disarankan (urut prioritas)

**Tahap 1 — hentikan kerusakan (1 PR kecil)** — ✅ SELESAI
1. `assets/show.blade.php:351` → null-safe `planned_date` (+ filter query `AssetController:191`).
2. `MaintenancePlanController::cancel()` → predikat plan aktif disamakan dengan `assign()`
   (`whereBetween(...)->orWhereNull(...)`).
3. Guard idempoten di `complete()`.

**Tahap 2 — satukan model periode plan (perlu keputusan)** — ⚠️ SEBAGIAN
4. ✅ Tetapkan `planned_date` selalu terisi saat Assign (kembali ke T3.4).
   Opsi kolom `period` (`YYYY-MM`) + unique `(asset_id, period)` belum diambil.
5. ⚠️ `assign()` **belum** dibatasi ke periode berjalan; `complete()` sudah hanya menutup plan
   periode tanggal maintenance lewat `syncPlan()`.
6. ✅ Teruskan `plan_id` dari halaman Plan → record; perbaiki relasi `MaintenancePlan::record()`.

**Tahap 3 — konsistensi data & hak akses**
7. Sinkronkan efek samping saat edit record selesai (aset, next date, follow-up, approval) atau
   larang edit nilai setelah selesai dan sediakan alur "revisi".
8. Guard permission di route (`maintenance.edit_completed`, `plan.cancel`, `view_dashboard`).
9. Perbaiki `updateTarget()` (jangan sentuh `created_by` saat update).
10. Bersihkan dead code (`bulkAssign`, `chartPlans`, `progress()`, kolom Teknisi, `$technicians`).

**Tahap 4 — operasional**
11. Set `APP_TIMEZONE=Asia/Jakarta`, isi `app_settings` default via seeder.
12. Tambah command terjadwal (mis. `pm:mark-late`, `pm:due-reminder`) + status `Terlambat`/notifikasi.
13. Feature test: assign → cancel → assign ulang, complete menutup plan, target & realisasi,
    permission ditolak, dashboard angka.
14. Route unduh lampiran maintenance + validasi MIME.

---

## 13. Matriks alur saat ini (ringkas)

| Langkah | Trigger | Tabel yang berubah | Efek samping |
|---|---|---|---|
| Pilih aset | `/maintenance/create?q=` | `assets` (profil dibuat) | write ke DB saat pencarian |
| Tentukan jenis | GET `?device_type_id=` | — (belum disimpan) | form dirender ulang |
| Simpan Draft | `POST /maintenance` | `maintenance_records`, `_value_sets`, `_field_values`, `_checklist_results`, `assets.device_type_id` | nomor urut, snapshot |
| Simpan Selesai | `POST /maintenance` / `PUT` / `POST .../complete` | + `evaluated_status`, `evaluation_data`, `maintenance_plans`, `assets`, `follow_up_actions`, `asset_movements` | evaluasi, plan ditutup, follow-up |
| Approve | `POST .../approve` | `maintenance_records` | — |
| Assign | `POST /assets/{id}/plan` | `maintenance_plans` (`created_at` = sekarang, status Terjadwal) | — |
| Cancel | `POST /assets/{id}/plan/cancel` | `maintenance_plans.status = Dibatalkan` | predikat sama dengan Assign |
| Batalkan plan | `POST /plans/{id}/cancel` | `maintenance_plans` (`cancelled_at`, `cancelled_by`, `cancellation_reason`) | `cancelled_by` = user login (bukan input); hanya plan aktif |
| Target | `PUT /plans/target` | `maintenance_targets` | `created_by` tertimpa |
| Edit plan | `PUT /plans/{id}` | `maintenance_plans` | status saja (input tanggal & catatan dihapus); set status `Dibatalkan` ikut mengisi `cancelled_at/by` |
