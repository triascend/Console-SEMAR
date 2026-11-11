# Sensus Penduduk Lengkap & KTP Digital Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

This plan details the upgrade of **Modul Data Penduduk** into a full-fledged **Buku Induk Kependudukan & Sensus Warga RT 02 / RW 03**. It includes complete census fields matching Indonesian KTP/KK standards, KTP photo upload & preview, separation of `alamat_domisili` and `alamat_ktp` (with smart auto-sync UX for Warga Tetap), and migrating the status terminology from `'Lokal'` to **`'Tetap'`**.

---

## File Structure & Responsibilities

| File | Purpose |
| :--- | :--- |
| `database/migrations/2026_11_11_180000_upgrade_penduduk_census_and_status_warga.php` | Add census fields (NIK, No KK, TTL, JK, Agama, Kawin, Pekerjaan, SHDK, Alamat KTP, Alamat Domisili, Foto KTP) and migrate status 'Lokal' ➔ 'Tetap' |
| `app/Models/Penduduk.php` | Update fillable, casts, accessors for `alamat_domisili` (backward compatible with `alamat_rumah`), and `foto_ktp_url` |
| `app/Models/TarifIuran.php` | Update target_warga reference from 'Lokal' to 'Tetap' |
| `app/Http/Requests/StorePendudukRequest.php` | Comprehensive census validation rules (16-digit NIK/KK, image file validation, required addresses) |
| `app/Http/Requests/UpdatePendudukRequest.php` | Update validation rules handling unique NIK check with ignore current ID |
| `app/Http/Controllers/Admin/PendudukController.php` | Handle census CRUD, photo storage upload/delete, and multi-field search (NIK, No KK, nama, alamat) |
| `resources/js/Pages/Admin/Penduduk/Index.vue` | Responsive UI with Sky Blue & White theme, census modal tabs/sections, smart address sync checkbox, KTP preview lightbox, and census filters |
| `database/seeders/PendudukSeeder.php` | Update dummy census data with realistic NIK, KK, TTL, and status 'Tetap' |
| `database/seeders/IuranSeeder.php` | Update tarif & iuran references to 'Tetap' |
| `tests/Feature/PendudukCensusTest.php` | Tests for census CRUD, KTP photo upload, address auto-sync, and validation |

---

### Task 1: Database Migration for Census Fields & Status Warga Update

- [x] **Step 1.1: Create migration `2026_11_11_180000_upgrade_penduduk_census_and_status_warga.php`**
  - Add to `penduduk`: `nik` (char 16, nullable, unique), `no_kk` (char 16, nullable), `tempat_lahir` (string 100, nullable), `tanggal_lahir` (date, nullable), `jenis_kelamin` (enum: 'Laki-laki', 'Perempuan', nullable), `agama` (string 30, nullable), `status_perkawinan` (string 30, nullable), `pekerjaan` (string 100, nullable), `hubungan_keluarga` (string 50, nullable), `alamat_ktp` (string 255, nullable), `alamat_domisili` (string 255, nullable), `foto_ktp` (string 255, nullable).
  - Migrate existing records: populate `alamat_domisili = alamat_rumah`, and `alamat_ktp = alamat_rumah`.
  - Update `status_warga`: replace all `'Lokal'` with `'Tetap'`.
  - In `tarif_iuran`: replace all `target_warga = 'Lokal'` with `'Tetap'`.
- [x] **Step 1.2: Run migration**
  Run `php artisan migrate`.
- [x] **Step 1.3: Update `app/Models/Penduduk.php` & `TarifIuran.php`**
  Add attributes to `$fillable`, add `foto_ktp_url` accessor, cast `tanggal_lahir => 'date:Y-m-d'`.
- [x] **Step 1.4: Commit**
  `git commit -m "feat(penduduk): migrate schema for census fields, KTP photo, and status Tetap"`

---

### Task 2: Form Requests & Controller with KTP File Upload & Safe Storage

- [x] **Step 2.1: Write failing test `tests/Feature/PendudukCensusTest.php`**
  Test methods:
  - `test_admin_can_store_resident_with_full_census_and_ktp_photo`
  - `test_nik_must_be_16_digits_and_unique`
  - `test_admin_can_update_resident_and_replace_ktp_photo`
  - `test_admin_can_search_by_nik_and_no_kk`
- [x] **Step 2.2: Implement `StorePendudukRequest.php` and `UpdatePendudukRequest.php`**
  Validate 16-digit NIK & No KK, image validation (max 3MB, jpg/png/webp), status 'Tetap'/'Pendatang'.
- [x] **Step 2.3: Update `PendudukController.php`**
  Handle file upload using `Storage::disk('public')->put('ktp', $file)`, delete previous file on update or delete, and query by NIK/KK.
- [x] **Step 2.4: Run test to verify green**
  Run `php artisan test tests/Feature/PendudukCensusTest.php`.
- [x] **Step 2.5: Commit**
  `git commit -m "feat(penduduk): implement census validation, KTP upload storage, and controller CRUD"`

---

### Task 3: Update Related Seeders & Modules for 'Tetap' Compatibility

- [x] **Step 3.1: Update `PendudukSeeder.php`**
  Add complete census data (sample NIK, KK, TTL, JK, Agama, Pekerjaan, Alamat KTP, Alamat Domisili, status 'Tetap').
- [x] **Step 3.2: Update `IuranSeeder.php` & `IuranService.php`**
  Change all occurrences of `'Lokal'` to `'Tetap'`.
- [x] **Step 3.3: Update existing tests asserting `'Lokal'`**
  Update `IuranPaymentFlowTest`, `AdminIuranUiTest`, `PublicIuranTest`, `LaporanServiceTest`, etc.
- [x] **Step 3.4: Re-seed database**
  Run `php artisan db:seed`.
- [x] **Step 3.5: Commit**
  `git commit -m "refactor: update all seeders, services, and tests from Lokal to Tetap"`

---

### Task 4: Modern Sky Blue Census UI & Smart Form UX in `Admin/Penduduk/Index.vue`

- [x] **Step 4.1: Update `resources/js/Pages/Admin/Penduduk/Index.vue`**
  - Search bar supporting Nama, NIK, No KK, and Alamat.
  - KPI Metrics cards: Total Penduduk, Warga Tetap, Warga Pendatang, dan Jumlah KK Terdaftar.
  - Form Modal with clean tabs/sections:
    1. Identitas Sensus KTP (NIK, No KK, Nama, TTL, JK, Agama, Kawin, Pekerjaan, Hubungan Keluarga).
    2. Status & Alamat:
       - Status Warga: 'Tetap' vs 'Pendatang' (radio button/pills).
       - Alamat Domisili (RT 02 / RW 03).
       - Smart checkbox: `[✓] Alamat KTP sama dengan Alamat Domisili`.
       - Alamat KTP Asal (auto-syncs when checked, opens editable input when unchecked).
       - No. WhatsApp / HP.
    3. Foto KTP Asli:
       - File picker with image drag-and-drop.
       - Live image preview before submit.
  - Table:
    - Display columns: NIK & Nama Lengkap, No. KK & Hubungan, Status (Badge `Tetap` vs `Pendatang`), Alamat Domisili, No HP, KTP thumbnail.
    - Clickable KTP thumbnail opens Lightbox Modal to view full photo.
- [x] **Step 4.2: Build frontend assets**
  Run `npm.cmd run build`.
- [x] **Step 4.3: Commit**
  `git commit -m "feat(penduduk): implement census UI, smart address sync, and KTP photo lightbox"`

---

### Task 5: Full Verification & Automated Tests

- [x] **Step 5.1: Run full test suite**
  Run `php artisan test` (ensure all tests pass).
- [x] **Step 5.2: Verify storage symlink**
  Ensure `php artisan storage:link` is active.
- [x] **Step 5.3: Build Vite assets**
  Run `npm.cmd run build`.
- [x] **Step 5.4: Final report to user**
