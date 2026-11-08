# Sistem Informasi Warga (Skala RT/RW) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Membangun Sistem Informasi Warga skala RT/RW berbasis Laravel 11, Inertia.js, Vue 3, dan Tailwind CSS sesuai blueprint pada `rancangan_sistem_informasi_rt.md`.

**Architecture:** Monolith terpadu dengan Laravel 11 sebagai backend API & authentication, Inertia.js sebagai bridge, Vue 3 Composition API sebagai reactive frontend, Tailwind CSS dengan TailAdmin persistent layout untuk dashboard admin, serta portal publik semi-open untuk aduan warga dengan debounced autocomplete dan tracking resi.

**Tech Stack:** Laravel 11.x, PHP 8.3, Inertia.js Vue 3, Tailwind CSS, Vite, MySQL 8 (Laragon), Pest / PHPUnit.

**Spec:** `rancangan_sistem_informasi_rt.md`

## Global Constraints

- Backend: Laravel 11.x running on PHP 8.3
- Frontend: Vue 3 `<script setup>` Composition API + Inertia.js
- Styling: Tailwind CSS + TailAdmin persistent layout pattern
- Database: MySQL 8 (Laragon lokal: `127.0.0.1:3306`, user `root`, database `sistem_informasi_rt`)
- Windows Environment CLI: Gunakan `npm.cmd` untuk setiap perintah npm untuk menghindari batasan execution policy PowerShell
- Clean Architecture: Validation via FormRequests, business logic in Service classes (`PengaduanService`), and data transforms via Eloquent API Resources

## Review Focus

1. **Public Data Minimization:** Endpoint autocomplete nama warga di `/lapor` tidak boleh mengekspos `no_hp` atau data sensitif penduduk lainnya.
2. **Rate Limiting:** Endpoint publik (`/lapor` submit dan autocomplete) harus dibatasi rate limit (`throttle:60,1` atau `throttle:30,1`) untuk mencegah bot/scraping.
3. **Tracking ID Uniqueness & Collisions:** Format `RT-YYMM-XXXX` harus collision-safe dan terindeks unik di database.
4. **File Upload Security:** Upload foto bukti aduan wajib divalidasi MIME type (image/jpeg, image/png, image/webp) dan ukuran maksimal (maks 3MB).
5. **Precision Arithmetic Kas:** Kalkulasi saldo kas masuk dan keluar harus konsisten menggunakan representasi desimal 2 digit (`DECIMAL(12,2)`).

---

### Task 1: Project Scaffolding & Environment Setup

**Files:**
- Create/Initialize: Laravel 11 project structure
- Modify: `.env`, `composer.json`, `package.json`
- Test: `tests/Feature/ScaffoldingTest.php`

**Interfaces:**
- Produces: Working Laravel 11 + Inertia Vue 3 + Tailwind CSS runtime environment.

- [ ] **Step 1: Inisialisasi Laravel 11 dan Breeze Inertia Vue**
  Karena folder saat ini sudah berisi file rancangan, buat Laravel scaffolding dan install Laravel Breeze dengan stack Vue + Inertia + Tailwind CSS.
- [ ] **Step 2: Install dependencies frontend & backend**
  Jalankan `composer install` dan `npm.cmd install`.
- [ ] **Step 3: Setup database di file `.env`**
  Konfigurasikan `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=sistem_informasi_rt`, `DB_USERNAME=root`, `DB_PASSWORD=`. Buat database di MySQL jika belum ada.
- [ ] **Step 4: Jalankan build Vite frontend**
  Jalankan `npm.cmd run build` untuk memverifikasi tidak ada error build pada setup Inertia + Tailwind.
- [ ] **Step 5: Inisialisasi Git & Commit awal**
  Inisialisasi repo git lokal dan lakukan commit pertama.

---

### Task 2: Database Schema, Models, & Seeders

**Files:**
- Create: `database/migrations/xxxx_create_penduduk_table.php`
- Create: `database/migrations/xxxx_create_keuangan_table.php`
- Create: `database/migrations/xxxx_create_pengaduan_table.php`
- Create: `app/Models/Penduduk.php`
- Create: `app/Models/Keuangan.php`
- Create: `app/Models/Pengaduan.php`
- Create: `database/seeders/AdminUserSeeder.php`
- Create: `database/seeders/PendudukSeeder.php`
- Create: `database/seeders/KeuanganSeeder.php`
- Modify: `database/seeders/DatabaseSeeder.php`
- Test: `tests/Feature/DatabaseSchemaTest.php`

**Interfaces:**
- Consumes: Database connection from Task 1.
- Produces: Eloquent models `Penduduk`, `Keuangan`, `Pengaduan`, and pre-seeded realistic data.

- [ ] **Step 1: Tulis migration tabel `penduduk`**
  Columns: `id`, `nama_lengkap` (varchar 100), `status_warga` (enum: 'Lokal', 'Pendatang'), `blok_rumah` (varchar 20), `no_hp` (varchar 20, nullable), `timestamps`. Index pada `nama_lengkap`.
- [ ] **Step 2: Tulis migration tabel `keuangan`**
  Columns: `id`, `jenis_transaksi` (enum: 'Masuk', 'Keluar'), `kategori` (varchar 50), `nominal` (decimal(12,2)), `keterangan` (text, nullable), `tanggal_transaksi` (date), `user_id` (foreignId to users), `timestamps`.
- [ ] **Step 3: Tulis migration tabel `pengaduan`**
  Columns: `id`, `tracking_id` (varchar 20, unique, index), `penduduk_id` (foreignId to penduduk), `judul_laporan` (varchar 150), `deskripsi` (text), `foto_bukti_path` (varchar 255), `status` (enum: 'Menunggu', 'Diproses', 'Selesai', 'Ditolak', default 'Menunggu', index), `tanggapan_admin` (text, nullable), `timestamps`.
- [ ] **Step 4: Buat Eloquent Models & Relationships**
  `Penduduk` hasMany `Pengaduan`; `Pengaduan` belongsTo `Penduduk`; `Keuangan` belongsTo `User`. Atur `$fillable` dan `$casts`.
- [ ] **Step 5: Buat Seeders & Jalankan Migration**
  Seeder untuk Admin default (`admin@rt.local` / `password`), 10 data master warga contoh (`Penduduk`), dan transaksi kas awal (`Keuangan`).
- [ ] **Step 6: Jalankan test database schema**
  Pastikan `php artisan migrate:fresh --seed` berjalan mulus dan test model assertions PASS.

---

### Task 3: Core Service, FormRequests, & Eloquent API Resources

**Files:**
- Create: `app/Services/PengaduanService.php`
- Create: `app/Http/Requests/LaporRequest.php`
- Create: `app/Http/Requests/UpdatePengaduanStatusRequest.php`
- Create: `app/Http/Requests/StoreKeuanganRequest.php`
- Create: `app/Http/Requests/StorePendudukRequest.php`
- Create: `app/Http/Resources/PendudukAutocompleteResource.php`
- Create: `app/Http/Resources/PengaduanResource.php`
- Create: `app/Http/Resources/KeuanganResource.php`
- Test: `tests/Unit/PengaduanServiceTest.php`

**Interfaces:**
- Consumes: Models `Pengaduan`, `Penduduk` from Task 2.
- Produces: `PengaduanService::generateTrackingId(): string`, `PengaduanService::createComplaint(array $data, ?UploadedFile $photo): Pengaduan`.

- [ ] **Step 1: Tulis unit test untuk `PengaduanService`**
  Verifikasi format tracking ID `RT-YYMM-XXXX` (uppercase alphanumeric) dan logika upload file foto ke storage.
- [ ] **Step 2: Implementasi `PengaduanService`**
  Metode `generateTrackingId()` dengan pengecekan loop collision safety, dan `createComplaint()` yang menyimpan file ke `complaints/` serta menyimpan record pengaduan.
- [ ] **Step 3: Buat FormRequests**
  - `LaporRequest`: validasi `penduduk_id` (exists:penduduk,id), `judul_laporan` (required|string|max:150), `deskripsi` (required|string), `foto_bukti` (required|image|mimes:jpeg,png,jpg,webp|max:3072).
  - `UpdatePengaduanStatusRequest`: `status` (in:Menunggu,Diproses,Selesai,Ditolak), `tanggapan_admin` (nullable|string).
  - `StoreKeuanganRequest`: `jenis_transaksi` (in:Masuk,Keluar), `kategori` (required|string|max:50), `nominal` (required|numeric|min:100), `tanggal_transaksi` (required|date), `keterangan` (nullable|string).
  - `StorePendudukRequest`: `nama_lengkap`, `status_warga`, `blok_rumah`, `no_hp`.
- [ ] **Step 4: Buat Eloquent API Resources**
  - `PendudukAutocompleteResource`: HANYA mengekspos `id`, `nama_lengkap`, dan `blok_rumah` (strictly hide `no_hp`).
  - `PengaduanResource` & `KeuanganResource`.
- [ ] **Step 5: Verifikasi test Service & Resource**
  Run: `php artisan test --filter=PengaduanServiceTest`.

---

### Task 4: Public Semi-Open Portal (`/lapor` & `/tracking`)

**Files:**
- Create: `app/Http/Controllers/PublicLaporController.php`
- Create: `resources/js/Pages/Public/Lapor.vue`
- Create: `resources/js/Pages/Public/Tracking.vue`
- Create: `resources/js/Components/PublicNavbar.vue`
- Modify: `routes/web.php`
- Test: `tests/Feature/PublicLaporTest.php`

**Interfaces:**
- Consumes: `PengaduanService`, `LaporRequest`, `PendudukAutocompleteResource` from Task 3.
- Produces: Public web routes and reactive Vue pages for complaints and tracking.

- [ ] **Step 1: Tulis Feature Test untuk Public Portal**
  - Test `GET /lapor` returns 200.
  - Test `GET /api/public/search-penduduk?q=Budi` returns matching records without `no_hp`.
  - Test `POST /lapor` stores record, uploads image, and returns tracking ID.
  - Test `GET /tracking/{tracking_id}` returns complaint details and status.
- [ ] **Step 2: Implementasi `PublicLaporController` & Routes**
  Menerapkan rate limiting `throttle:60,1` pada routes publik.
- [ ] **Step 3: Buat Komponen Frontend `/lapor` (Vue 3)**
  - Form interaktif dengan search dropdown debounced (300ms) untuk memilih nama warga + blok.
  - Form input judul laporan, textarea deskripsi, dan drag-and-drop / file picker untuk foto bukti dengan instant preview.
  - Modal sukses saat berhasil submit: menampilkan kartu Tracking ID yang besar, tombol Salin Resi, dan link langsung ke pelacakan status.
- [ ] **Step 4: Buat Komponen Frontend `/tracking` (Vue 3)**
  - Input pencarian Tracking ID.
  - Tampilan status dengan badge warna-warni dinamis (Kuning=Menunggu, Biru=Diproses, Hijau=Selesai, Merah=Ditolak), foto bukti, tanggal submit, dan tanggapan pengurus/admin RT.
- [ ] **Step 5: Run tests dan verifikasi UI build**
  Run `php artisan test --filter=PublicLaporTest` dan `npm.cmd run build`.

---

### Task 5: Admin Persistent Layout & Navigation (TailAdmin x Inertia)

**Files:**
- Create: `resources/js/Layouts/AdminLayout.vue`
- Create: `resources/js/Components/Admin/Sidebar.vue`
- Create: `resources/js/Components/Admin/Header.vue`
- Modify: `resources/js/app.js`
- Test: `tests/Feature/AdminAuthTest.php`

**Interfaces:**
- Consumes: TailAdmin styling & Inertia resolver.
- Produces: Seamless persistent layout without re-render flicker between page navigation.

- [ ] **Step 1: Setup AdminLayout, Sidebar, dan Header**
  Implementasikan komponen layout TailAdmin modern, responsif (hamburger mobile sidebar, profil dropdown, logout).
- [ ] **Step 2: Konfigurasi `app.js` untuk Persistent Layout**
  Atur layout default `AdminLayout` di resolver Inertia bila komponen tidak mendeklarasikan layout khusus.
- [ ] **Step 3: Verifikasi Autentikasi Admin**
  Pastikan middleware `auth` Laravel Breeze melindungi rute admin (`/admin/*`) dan redirect non-authenticated user ke `/login`.

---

### Task 6: Admin Modules (Dashboard, Penduduk, Keuangan, Pengaduan)

**Files:**
- Create: `app/Http/Controllers/Admin/DashboardController.php`
- Create: `app/Http/Controllers/Admin/PendudukController.php`
- Create: `app/Http/Controllers/Admin/KeuanganController.php`
- Create: `app/Http/Controllers/Admin/PengaduanController.php`
- Create: `resources/js/Pages/Admin/Dashboard.vue`
- Create: `resources/js/Pages/Admin/Penduduk/Index.vue`
- Create: `resources/js/Pages/Admin/Keuangan/Index.vue`
- Create: `resources/js/Pages/Admin/Pengaduan/Index.vue`
- Modify: `routes/web.php`
- Test: `tests/Feature/AdminModulesTest.php`

**Interfaces:**
- Consumes: Models `Penduduk`, `Keuangan`, `Pengaduan`, FormRequests from Task 3, `AdminLayout` from Task 5.
- Produces: Complete back-office management for RT officers.

- [ ] **Step 1: Tulis Feature Test untuk Modul Admin**
  - Admin dapat melihat statistik (total warga, saldo kas, aduan baru).
  - Admin CRUD data penduduk.
  - Admin mencatat transaksi kas masuk/keluar dan kalkulasi saldo akurat.
  - Admin merubah status aduan dan menulis tanggapan resmi.
- [ ] **Step 2: Implementasi Dashboard Admin**
  Cards metrik ringkas: Total Penduduk (Lokal vs Pendatang), Saldo Kas Saat Ini, Aduan Menunggu Tindakan.
- [ ] **Step 3: Implementasi Modul Penduduk**
  Tabel data warga dengan pencarian nama/blok, modal/form tambah dan edit penduduk, tombol hapus.
- [ ] **Step 4: Implementasi Modul Keuangan (Kas RT)**
  Ringkasan total pemasukan, total pengeluaran, saldo berjalan. Filter berdasarkan rentang tanggal/jenis transaksi, dan form input transaksi baru.
- [ ] **Step 5: Implementasi Modul Pengaduan Warga**
  Tabel daftar pengaduan dengan filter status, modal detail pengaduan (melihat foto bukti ukuran penuh), form update status ('Diproses' / 'Selesai' / 'Ditolak') dan textarea tanggapan admin yang langsung terlihat oleh warga di halaman tracking.
- [ ] **Step 6: Jalankan seluruh test modul admin**
  Run: `php artisan test --filter=AdminModulesTest`.

---

### Task 7: Full System Verification & End-to-End Polish

**Files:**
- Modify: `README.md`
- Test: Full test suite (`php artisan test`)

**Interfaces:**
- Consumes: Completed modules from Tasks 1-6.
- Produces: Production-ready codebase with documentation and passing tests.

- [ ] **Step 1: Jalankan Full Test Suite Backend**
  Run: `php artisan test` dan verifikasi semua test (unit + feature) berstatus PASS (100%).
- [ ] **Step 2: Jalankan Production Build Frontend**
  Run: `npm.cmd run build` dan pastikan asset Vite ter-bundle tanpa warning kritis.
- [ ] **Step 3: Jalankan symlink storage**
  Run: `php artisan storage:link` agar file bukti pengaduan dapat diakses publik via browser.
- [ ] **Step 4: Dokumentasikan petunjuk penggunaan & akun demo**
  Tulis di `README.md` cara menjalankan aplikasi, akun default admin, dan endpoint-endpoint utama.
- [ ] **Step 5: Final Git Commit**
  Commit semua file yang telah selesai diimplementasikan dengan pesan commit yang rapi.
