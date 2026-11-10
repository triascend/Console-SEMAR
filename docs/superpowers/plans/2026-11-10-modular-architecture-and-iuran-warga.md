# Arsitektur Modular & Modul Iuran Warga Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Membangun fondasi arsitektur sistem modular (Feature Flagging / Module Licensing) agar modul-modul dapat dijual terpisah per paket, serta mengimplementasikan modul pertama yaitu Sistem Iuran Warga (tarif kustom, matriks bulanan, pembayaran multi-bulan, sinkronisasi otomatis ke kas, dan kwitansi digital WhatsApp).

**Architecture:** Menggunakan arsitektur *Feature-Flagged Modular Monolith* berbasis database registry (`system_modules`) yang dilindungi middleware `EnsureModuleEnabled` dan sinkronisasi reaktif ke Inertia.js. Modul Iuran Warga dibangun dengan domain models (`TarifIuran`, `IuranWarga`) yang terhubung langsung ke `Penduduk` (dengan `alamat_rumah`) dan secara otomatis mencatat jurnal kas masuk pada modul `Keuangan` saat pembayaran divalidasi.

**Tech Stack:** Laravel 11, Inertia.js v2, Vue 3 (Composition API, `<script setup>`), Tailwind CSS v3/v4 (Sky Blue & White theme), MySQL, Pest/PHPUnit.

**Spec:** Dokumen diskusi dan keputusan bisnis modular licensing, penyesuaian `alamat_rumah`, dan spesifikasi iuran bulanan RT 02/03.

## Global Constraints

- Warna tema wajib konsisten: **Biru Langit (`sky-500`, `sky-50`) & Putih (`bg-white`)**, tanpa warna gelap/dark mode.
- Field identitas rumah wajib menggunakan **`alamat_rumah`** (bukan blok rumah).
- Header (`72px`, `shrink-0`) dan Sidebar layout wajib dipertahankan presisi dan responsive.
- Command terminal Windows wajib menggunakan PowerShell dengan pemisah `;` (bukan `&&`) dan pemanggilan `npm.cmd`.
- Seluruh 48 automated test eksisting wajib tetap lulus (tidak boleh ada regresi).

## Review Focus

1. **Proteksi Modul Nonaktif:** Akses langsung via URL ke route modul yang dinonaktifkan harus ditolak (403 atau redirect dengan pesan informatif), dan item menu di sidebar harus otomatis tersembunyi.
2. **Pencegahan Double-Billing:** Satu warga tidak boleh memiliki lebih dari satu tagihan pada kombinasi bulan dan tahun yang sama (`unique(penduduk_id, bulan, tahun)`).
3. **Integritas Saldo Kas:** Setiap status iuran yang berubah menjadi Lunas wajib otomatis membuat record kas masuk di tabel `keuangan`, dan jika pembayaran dibatalkan/dihapus, record kas terkait harus terhapus/tersinkronisasi rapi.
4. **Pembayaran Borongan (Multi-Bulan):** Warga yang membayar beberapa bulan sekaligus (misal 3 bulan) harus tercatat lunas per bulan masing-masing dan menghasilkan satu atau per-bulan kwitansi yang akurat.
5. **Kwitansi WhatsApp:** Format teks URL WhatsApp harus ter-encode dengan benar (`encodeURIComponent`) dan memuat data valid: nomor kwitansi, nama warga, alamat rumah, rincian bulan lunas, total nominal, dan nama pengurus penerima.

---

### Task 1: Module Management System (Feature Flagging & Licensing Foundation)

**Files:**
- Create: `database/migrations/2026_11_10_160000_create_system_modules_table.php`
- Create: `app/Models/SystemModule.php`
- Create: `app/Services/ModuleManager.php`
- Create: `app/Http/Middleware/EnsureModuleEnabled.php`
- Modify: `bootstrap/app.php`
- Modify: `app/Http/Middleware/HandleInertiaRequests.php`
- Test: `tests/Feature/ModuleManagerTest.php`

- [ ] **Step 1: Write failing test for ModuleManager & Middleware**
  Test bahwa `ModuleManager::isEnabled('iuran')` bernilai sesuai database, route yang diproteksi `EnsureModuleEnabled` melempar status 403 saat nonaktif dan 200 saat aktif.
- [ ] **Step 2: Create migration for `system_modules`**
  Columns: `id`, `key` (unique), `name`, `description`, `is_active` (boolean), `is_core` (boolean), `icon`, `order`, `timestamps`.
- [ ] **Step 3: Create `SystemModule` model & `ModuleManager` service**
  Method `isEnabled($key)`, `getAll()`, `getActiveKeys()`, `toggle($key, $status)`.
- [ ] **Step 4: Create `EnsureModuleEnabled` middleware & register alias in `bootstrap/app.php`**
  Alias: `'module.enabled' => EnsureModuleEnabled::class`.
- [ ] **Step 5: Share active modules in `HandleInertiaRequests.php`**
  Prop `'active_modules' => app(ModuleManager::class)->getActiveKeys()`.
- [ ] **Step 6: Run test to make sure ModuleManager tests pass**
  Run `php artisan test tests/Feature/ModuleManagerTest.php`.
- [ ] **Step 7: Commit module management foundation**

---

### Task 2: Module Settings UI & Sidebar Dynamic Filtering

**Files:**
- Create: `app/Http/Controllers/Admin/ModuleSettingController.php`
- Create: `resources/js/Pages/Admin/Pengaturan/Modul.vue`
- Modify: `resources/js/Components/Admin/Sidebar.vue`
- Modify: `routes/web.php`
- Test: `tests/Feature/ModuleSettingUiTest.php`

- [ ] **Step 1: Write test for Module Settings endpoint**
  Test bahwa admin dapat melihat daftar modul dan mengubah toggle `is_active` pada modul non-core (modul core seperti `penduduk` dan `pengurus` tidak boleh dinonaktifkan).
- [ ] **Step 2: Create `ModuleSettingController` & route `/admin/pengaturan/modul`**
  Methods: `index` (render `Admin/Pengaturan/Modul`), `toggle` (update status modul).
- [ ] **Step 3: Create `Admin/Pengaturan/Modul.vue`**
  Tampilan kartu modul dengan badge "Core / Wajib" untuk modul dasar dan tombol switch ON/OFF untuk modul add-on (Kas & Keuangan, Iuran Warga, Pengaduan Warga).
- [ ] **Step 4: Update `Sidebar.vue` to filter navigation dynamically**
  Kondisikan item menu (Keuangan, Pengaduan, Iuran) hanya tampil jika `page.props.active_modules[item.module_key]` bernilai true.
- [ ] **Step 5: Run tests & verify UI build**
  Run `php artisan test tests/Feature/ModuleSettingUiTest.php` dan `npm.cmd run build`.
- [ ] **Step 6: Commit module settings & dynamic sidebar**

---

### Task 3: Database & Models for Tarif Iuran & Iuran Warga

**Files:**
- Create: `database/migrations/2026_11_10_170000_create_tarif_iuran_table.php`
- Create: `database/migrations/2026_11_10_170001_create_iuran_warga_table.php`
- Create: `app/Models/TarifIuran.php`
- Create: `app/Models/IuranWarga.php`
- Modify: `app/Models/Penduduk.php` (tambah relasi `iurans` dan `tarifIuran`)
- Modify: `database/seeders/DatabaseSeeder.php`
- Create: `database/seeders/IuranSeeder.php`
- Test: `tests/Feature/IuranDatabaseTest.php`

- [ ] **Step 1: Write failing test for Iuran models & relationships**
  Test relasi `TarifIuran` -> `IuranWarga`, `Penduduk` -> `IuranWarga`, dan perhitungan nominal tagihan.
- [ ] **Step 2: Create migration for `tarif_iuran`**
  Fields: `id`, `nama_tarif`, `nominal` (`decimal:12,2`), `target_warga` (`Lokal`, `Pendatang`, `Semua`, `Khusus`), `keterangan`, `is_active`, `timestamps`.
- [ ] **Step 3: Create migration for `iuran_warga`**
  Fields: `id`, `penduduk_id`, `tarif_iuran_id`, `bulan` (tinyint 1-12), `tahun` (smallint), `nominal` (`decimal:12,2`), `status` (`Lunas`, `Belum Lunas`), `metode_pembayaran` (`Tunai`, `Transfer`, nullable), `tanggal_bayar` (date nullable), `nomor_kwitansi` (varchar 50 nullable unique), `catatan`, `user_id` (foreign to users, nullable), `keuangan_id` (foreign to keuangan, nullable), `timestamps`, `unique(['penduduk_id', 'bulan', 'tahun'])`.
- [ ] **Step 4: Create models `TarifIuran` and `IuranWarga`**
  Setup fillable, casts, dan relationships ke `Penduduk`, `User`, `Keuangan`.
- [ ] **Step 5: Create `IuranSeeder`**
  Seed tarif default (Warga Tetap: Rp 50.000, Warga Pendatang: Rp 60.000) dan generate tagihan awal tahun berjalan.
- [ ] **Step 6: Run tests to verify schema and seeds**
  Run `php artisan test tests/Feature/IuranDatabaseTest.php`.
- [ ] **Step 7: Commit Iuran models and migrations**

---

### Task 4: Iuran Warga Service & Business Logic (Billing Matrix, Multi-month Payment, Auto-Sync Kas, WhatsApp)

**Files:**
- Create: `app/Services/IuranService.php`
- Create: `app/Http/Requests/BayarIuranRequest.php`
- Create: `app/Http/Requests/StoreTarifIuranRequest.php`
- Test: `tests/Unit/IuranServiceTest.php`
- Test: `tests/Feature/IuranPaymentFlowTest.php`

- [ ] **Step 1: Write failing tests for `IuranService`**
  Test generate tagihan tahunan warga, bayar 1 bulan, bayar multi-bulan (borongan), auto-create transaksi kas di tabel `keuangan`, generate nomor kwitansi, dan pembatalan pembayaran.
- [ ] **Step 2: Create `IuranService`**
  - `getMatrixData(int $tahun, ?string $search, ?string $status)`
  - `bayarIuran(Penduduk $penduduk, array $bulanList, int $tahun, string $metode, User $petugas, ?string $catatan)`
  - `batalBayar(IuranWarga $iuran)`
  - `generateKwitansiUrl(IuranWarga $iuran)`
- [ ] **Step 3: Integrate with Keuangan auto-sync**
  Setiap pembayaran sukses membuat record di `keuangan` (jenis: `Masuk`, kategori: `Iuran Warga`, nominal: `sum(nominal)`), dan menyimpan `keuangan_id` pada entitas `iuran_warga`.
- [ ] **Step 4: Create Form Requests**
  Validasi input pembayaran dan CRUD tarif iuran.
- [ ] **Step 5: Run tests to verify service logic**
  Run `php artisan test tests/Unit/IuranServiceTest.php` dan `tests/Feature/IuranPaymentFlowTest.php`.
- [ ] **Step 6: Commit Iuran business logic and service**

---

### Task 5: Iuran Warga Admin Interface (Interactive Month Matrix, Quick Pay Modal, Manage Tarif)

**Files:**
- Create: `app/Http/Controllers/Admin/IuranController.php`
- Create: `app/Http/Controllers/Admin/TarifIuranController.php`
- Create: `resources/js/Pages/Admin/Iuran/Index.vue`
- Create: `resources/js/Components/Admin/Iuran/BayarModal.vue`
- Create: `resources/js/Components/Admin/Iuran/TarifModal.vue`
- Modify: `routes/web.php`
- Modify: `resources/js/Components/Admin/Sidebar.vue` (tambah link navigasi Iuran Warga)
- Test: `tests/Feature/AdminIuranUiTest.php`

- [ ] **Step 1: Write controller tests for Admin Iuran routes**
  Test index matrix, store payment, cancel payment, update tarif yang diproteksi `auth` dan `module.enabled:iuran`.
- [ ] **Step 2: Create `IuranController` and `TarifIuranController`**
  Implementasikan method `index`, `bayar`, `batal`, `kwitansi` dan CRUD tarif.
- [ ] **Step 3: Register web routes in `routes/web.php`**
  Route group `/admin/iuran` dengan middleware `['auth', 'module.enabled:iuran']`.
- [ ] **Step 4: Create `Admin/Iuran/Index.vue`**
  - Ringkasan KPI Card (Total Iuran Terkumpul, Warga Lunas, Warga Menunggak, Estimasi).
  - Filter Tahun & Pencarian Alamat Rumah / Nama Warga.
  - Tabel Matriks Bulan (Januari s/d Desember) dengan status Lunas (Hijau) / Belum (Abu-abu).
  - Tombol aksi "Bayar Cepat" dan "Cetak / Kirim WA".
- [ ] **Step 5: Create `BayarModal.vue` and `TarifModal.vue`**
  - Modal pembayaran dengan checklist multi-bulan (otomatis kalkulasi total bayar) dan pilihan metode Tunai/Transfer.
  - Modal kelola tarif kustom (Warga Tetap, Pendatang, Usaha, dsb.).
- [ ] **Step 6: Add "Iuran Warga" item to `Sidebar.vue`**
  Navigasi reaktif berikon kwitansi/receipt yang otomatis terkontrol oleh `active_modules.iuran`.
- [ ] **Step 7: Build frontend assets & run tests**
  Run `npm.cmd run build` dan `php artisan test tests/Feature/AdminIuranUiTest.php`.
- [ ] **Step 8: Commit admin Iuran UI and controllers**

---

### Task 6: Public Transparency Portal for Cek Iuran & WhatsApp Receipt

**Files:**
- Create: `app/Http/Controllers/PublicIuranController.php`
- Create: `resources/js/Pages/Public/CekIuran.vue`
- Modify: `resources/js/Components/Public/PublicNavbar.vue`
- Modify: `routes/web.php`
- Test: `tests/Feature/PublicIuranTest.php`

- [ ] **Step 1: Write test for public Iuran status check**
  Test pencarian status iuran berdasarkan nama/alamat tanpa membocorkan nomor telepon pribadi warga.
- [ ] **Step 2: Create `PublicIuranController` & route `/cek-iuran`**
  Endpoint publik pencarian status iuran tahun berjalan.
- [ ] **Step 3: Create `Public/CekIuran.vue`**
  Tampilan kartu transparansi iuran warga dengan status lunas per bulan dan opsi unduh bukti pembayaran digital.
- [ ] **Step 4: Add link to `PublicNavbar.vue`**
  Navigasi portal publik dengan label "Cek Iuran RT".
- [ ] **Step 5: Run tests & verify public UI**
  Run `php artisan test tests/Feature/PublicIuranTest.php` dan `npm.cmd run build`.
- [ ] **Step 6: Commit public Iuran portal**

---

### Task 7: Comprehensive Integration Tests, Seeders, & Build Verification

**Files:**
- Modify: `database/seeders/DatabaseSeeder.php`
- Test: All tests (`php artisan test`)

- [ ] **Step 1: Seed real initial data for modules & iuran**
  Jalankan `php artisan migrate --seed` untuk memastikan seeder modul dan iuran bekerja mulus pada database bersih.
- [ ] **Step 2: Run full automated test suite**
  Pastikan 100% test lulus tanpa ada kegagalan.
- [ ] **Step 3: Compile production assets**
  Run `npm.cmd run build`.
- [ ] **Step 4: Final commit and summary documentation**
