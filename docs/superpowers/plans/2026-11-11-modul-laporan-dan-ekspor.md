# Modul Laporan & Ekspor Data (LPJ Cetak PDF & Excel) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

This plan details the implementation of **Modul 2: Laporan & Ekspor Data Pertanggungjawaban (PDF / Excel / Cetak Resmi A4)** for the **Rukunin RT 02 / RW 03** application. This module provides official print-ready A4 reports with official RT letterhead (Kop Surat), signature blocks for RT Chairman & Treasurer, and CSV/Excel downloads for book-keeping and audits. It is protected by the `module.enabled:laporan` feature flag.

---

## File Structure & Responsibilities

| File | Purpose |
| :--- | :--- |
| `app/Services/ModuleManager.php` | Add `laporan` key to `DEFAULT_MODULES` registry |
| `app/Services/LaporanService.php` | Aggregate report data (Keuangan LPJ, Iuran Matrix, Penduduk) & CSV formula-safe streamer |
| `app/Http/Controllers/Admin/LaporanController.php` | Handle preview page, CSV download streaming, and A4 print view rendering |
| `routes/web.php` | Register `/admin/laporan` routes protected by `auth` & `module.enabled:laporan` |
| `resources/views/laporan/layout.blade.php` | Base printable A4 layout with Kop Surat RT 02 / RW 03, metadata, and print CSS |
| `resources/views/laporan/keuangan.blade.php` | Printable LPJ Kas & Keuangan RT (Arus Kas Masuk/Keluar & Sisa Saldo) |
| `resources/views/laporan/iuran.blade.php` | Printable Rekap Tahunan Iuran Warga & Daftar Tunggakan |
| `resources/views/laporan/penduduk.blade.php` | Printable Rekap Buku Induk Penduduk & Alamat Rumah |
| `resources/js/Pages/Admin/Laporan/Index.vue` | Admin UI with interactive report tabs, live previews, filter bar, and export buttons |
| `resources/js/Components/Admin/Sidebar.vue` | Navigation link for "Laporan & Ekspor" filtered by `active_modules.laporan` |
| `tests/Feature/LaporanServiceTest.php` | Unit/Feature tests for data aggregation and CSV sanitization |
| `tests/Feature/AdminLaporanTest.php` | Integration tests for authentication, module gating, print view, and CSV export |

---

### Task 1: Module Registration & Dynamic Sidebar Navigation

- [ ] **Step 1.1: Update `ModuleManager.php`**
  Add `laporan` module to `DEFAULT_MODULES` in `app/Services/ModuleManager.php` with key `laporan`, name `Laporan & Rekap Ekspor`, and order 6.
- [ ] **Step 1.2: Update `Sidebar.vue`**
  Add navigation item `{ name: 'Laporan & Ekspor', module_key: 'laporan', href: route('admin.laporan.index'), ... }`.
- [ ] **Step 1.3: Verify via test**
  Run `php artisan test tests/Feature/ModuleManagerTest.php` to ensure module defaults pass.
- [ ] **Step 1.4: Commit**
  `git commit -m "feat(laporan): register laporan module in ModuleManager and add sidebar navigation"`

---

### Task 2: Service Layer for Report Aggregation & CSV Sanitization

- [ ] **Step 2.1: Write failing test `tests/Feature/LaporanServiceTest.php`**
  Test methods:
  - `test_can_get_keuangan_lpj_data`
  - `test_can_get_iuran_annual_recap_data`
  - `test_can_get_penduduk_demographic_data`
  - `test_csv_sanitizes_formula_injection_characters`
- [ ] **Step 2.2: Implement `app/Services/LaporanService.php`**
  Methods:
  - `getKeuanganLpj(int $tahun, ?int $bulan = null): array`
  - `getIuranRecap(int $tahun, ?string $statusFilter = null): array`
  - `getPendudukRecap(?string $statusWarga = null): array`
  - `streamCsv(string $filename, array $headers, iterable $rows): StreamedResponse` (includes UTF-8 BOM `\xEF\xBB\xBF` and prepends `'` to formulas starting with `=`, `+`, `-`, `@`).
- [ ] **Step 2.3: Run tests to verify green**
  Run `php artisan test tests/Feature/LaporanServiceTest.php`.
- [ ] **Step 2.4: Commit**
  `git commit -m "feat(laporan): implement LaporanService with LPJ calculations and safe CSV streaming"`

---

### Task 3: Routes & Controller for Report Center

- [ ] **Step 3.1: Write failing test `tests/Feature/AdminLaporanTest.php`**
  Test methods:
  - `test_guest_cannot_access_laporan`
  - `test_admin_can_access_laporan_index_with_matrix_and_summary`
  - `test_admin_can_download_keuangan_csv`
  - `test_admin_can_download_iuran_csv`
  - `test_admin_can_view_printable_a4_html`
  - `test_cannot_access_laporan_when_module_disabled`
- [ ] **Step 3.2: Implement `app/Http/Controllers/Admin/LaporanController.php`**
  Methods:
  - `index(Request $request): Response` (renders `Admin/Laporan/Index` with initial data and filters)
  - `exportCsv(Request $request): StreamedResponse` (exports chosen report to `.csv`)
  - `cetak(Request $request): \Illuminate\View\View` (renders printable A4 Blade view)
- [ ] **Step 3.3: Register routes in `routes/web.php`**
  Group under `['auth', 'module.enabled:laporan']` prefix `/admin/laporan`.
- [ ] **Step 3.4: Run test to verify**
  Run `php artisan test tests/Feature/AdminLaporanTest.php`.
- [ ] **Step 3.5: Commit**
  `git commit -m "feat(laporan): implement LaporanController and secure routes"`

---

### Task 4: Printable A4 Blade Templates with Official Kop RT & Signatures

- [ ] **Step 4.1: Create base template `resources/views/laporan/layout.blade.php`**
  Includes:
  - Clean A4 CSS styling (`@media print`, margins, typography, page break utilities).
  - Official Kop Surat: `RUKUN TETANGGA 02 / RUKUN WARGA 03`, `Kelurahan / Desa ...`, `Kecamatan ...`.
  - Signature blocks: Ketua RT 02, Bendahara RT 02, and Sekretaris RT.
  - Auto print script trigger (`window.print()`).
- [ ] **Step 4.2: Create `resources/views/laporan/keuangan.blade.php`**
  Renders LPJ Kas RT: Arus Masuk, Arus Keluar, Rincian Kategori, dan Sisa Saldo Kas.
- [ ] **Step 4.3: Create `resources/views/laporan/iuran.blade.php`**
  Renders Matriks Iuran Tahunan: Daftar warga, 12 bulan (Jan-Des), total lunas, dan rincian tunggakan.
- [ ] **Step 4.4: Create `resources/views/laporan/penduduk.blade.php`**
  Renders Buku Induk Data Warga: Nomor, Nama Lengkap, Status Warga, Alamat Rumah, No HP.
- [ ] **Step 4.5: Commit**
  `git commit -m "feat(laporan): create printable A4 Blade templates with official letterhead and signature blocks"`

---

### Task 5: Admin Inertia UI `Admin/Laporan/Index.vue`

- [ ] **Step 5.1: Create `resources/js/Pages/Admin/Laporan/Index.vue`**
  Includes:
  - Top header with module title & description.
  - Report Tab Switcher:
    - Tab 1: **Laporan Buku Kas RT (LPJ Keuangan)**
    - Tab 2: **Rekap Iuran Warga (Matriks Tahunan)**
    - Tab 3: **Daftar Induk Penduduk & Alamat Rumah**
  - Dynamic Filter Controls per Tab:
    - Tahun buku selector.
    - Bulan filter (optional/semua).
    - Status filter (Lokal/Pendatang/Tunggakan).
  - Live Preview Card: Displays summarized metrics and table preview before downloading.
  - Action Buttons:
    - "Cetak Dokumen Resmi (PDF/Print)" (opens `/admin/laporan/cetak` in new tab with print dialog).
    - "Unduh Excel / CSV" (direct download link).
- [ ] **Step 5.2: Compile assets with Vite**
  Run `npm.cmd run build` to verify Vue template compilation.
- [ ] **Step 5.3: Commit**
  `git commit -m "feat(laporan): implement Admin Laporan index UI with tabs, live preview, and export actions"`

---

### Task 6: Full Integration Tests & Verification

- [ ] **Step 6.1: Run complete test suite**
  Run `php artisan test` to verify all existing and new tests pass without regressions.
- [ ] **Step 6.2: Verify assets build**
  Run `npm.cmd run build`.
- [ ] **Step 6.3: Report completion to user**
