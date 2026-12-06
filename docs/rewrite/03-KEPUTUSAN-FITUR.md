# 03 — Keputusan Fitur Penting (SUDAH DIJAWAB)

> Diperbarui: 2026-12-06
> Status: **TERKUNCI** — implementasi mengikuti jawaban di bawah.

---

## D1 — Cakupan sesi ini
**Jawaban: A. Core dulu.**
- Fondasi, auth/RBAC, master data, master aset, maintenance dinamis, jadwal, follow-up.
- Laporan, dashboard lanjutan, backup, dan modul lain menyusul pada fase berikutnya.

## D2 — UI
**Jawaban: A. Blade + Tailwind + Alpine** (mengikuti starterpack).

## D3 — Data lama
**Jawaban: A. Fresh start.**
- Tidak ada migrasi data lama.
- Seeder contoh disediakan dan dapat dihapus.

## D4 — Input maintenance dinamis
**Jawaban: A. Metadata-driven penuh.**
- Grup, field, checklist, dan threshold disimpan di database.
- Admin dapat menambah/mengubah field lewat UI tanpa deploy.

## D5 — Jenis perangkat
**Jawaban: A. PC/Laptop/Workstation + Printer + UPS + Scanner.**
- Field awal mengikuti usulan di `02-RENCANA-REWRITE.md` §4.
- Semua field dapat diubah admin.

## D6 — Model user & organisasi
**Jawaban: A. Pisahkan akun IT & karyawan.**
- `users` = akun login tim IT.
- `employees` = pengguna PC/karyawan tanpa login.
- `organization_units` (starterpack) = departemen/unit.
- `locations` tetap terpisah.

## D7 — Fitur lanjutan
**Jawaban: semua dipertahankan KECUALI:**
- **Tanpa scan QR.**
- **Tanpa stok spare part.**
- Tetap: approval Manager IT, auto follow-up, jadwal otomatis, laporan + ekspor, audit log, backup/restore.

## D8 — Role
**Jawaban: A. Tiga role PM-IT:** Administrator, Manager IT, Staff IT.

## D9 — Atribut aset
**Jawaban: B. Field dinamis penuh untuk master aset juga.**
- Definisi field aset per jenis disimpan di database (scope `asset`).
- Form aset dirender dinamis seperti form maintenance.
- Nilai disimpan terpisah dari nilai maintenance.

## D10 — Format nomor
**Jawaban: A. Format lama.**
- Maintenance: `PM-YYYYMM-0001`.
- Kode aset otomatis bila kosong.

---

## Keputusan tetap (tidak perlu ditanyakan)

| Hal | Keputusan |
|---|---|
| Integrasi `assets_rs` API | Tidak dibawa |
| Integrasi `db_user` / sistem-user | Tidak dibawa |
| Portal self-service & keluhan pengguna | Tidak dibawa |
| Agent hardware | Tidak dibawa |
| Database | PostgreSQL `db_asset_it` |
| Framework | Laravel 12 + Blade + Tailwind |
| Audit | `activity_logs` starterpack |
| QR/scan | Tidak dibuat |
| Spare part | Tidak dibuat |
