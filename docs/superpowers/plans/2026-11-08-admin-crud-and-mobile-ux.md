# Admin Pengurus CRUD & Mobile-First UI/UX Enhancement Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menambahkan modul CRUD Pengurus RT (multi-akun dengan peran/jabatan & audit trail) serta meredesain UI/UX portal warga dan panel admin menjadi ramah pengguna di smartphone (mobile-first, thumb-friendly, card-view responsif).

**Architecture:** 
1. Backend: Skema `users` diperkaya dengan kolom `jabatan` dan `no_hp`. Controller `PengurusController` menangani CRUD pengurus dengan proteksi anti self-delete.
2. Frontend Portal: Sentuhan mobile-first dengan touch-target berukuran 48px+, camera direct picker, autocomplete yang ramah layar sentuh, dan e-receipt tracking card dengan fitur share WhatsApp.
3. Frontend Admin: Transformasi tabel data menjadi *Stacked Card View* otomatis saat diakses dari layar ponsel, sidebar touch gesture, dan navigasi baru untuk kelola akun pengurus.

**Tech Stack:** Laravel 11.x, Inertia.js Vue 3 Composition API, Tailwind CSS, Vite, MySQL 8.

**Spec:** Permintaan pengguna: CRUD Admin (Multi-Akun Pengurus) + UI/UX Mobile Responsif.

## Global Constraints

- Backend: Laravel 11.x on PHP 8.3
- Frontend: Vue 3 `<script setup>` Composition API + Inertia.js + Tailwind CSS
- Mobile-First: Touch targets minimal 44-48px, tidak boleh ada overflow horizontal tak sengaja di HP (360px - 414px)
- Proteksi Akun: Admin aktif tidak boleh bisa menghapus akunnya sendiri
- CLI Environment: Gunakan `npm.cmd` untuk setiap perintah npm

## Review Focus

1. **Self-Deletion Prevention:** Admin yang sedang login tidak boleh dapat menghapus akunnya sendiri melalui endpoint delete pengurus.
2. **Password Handling on Update:** Update profil pengurus harus mengizinkan password dikosongkan jika tidak ingin diubah.
3. **Mobile Autocomplete Usability:** Dropdown pencarian nama warga di layar kecil tidak boleh terpotong atau tertutup keyboard HP.
4. **Mobile Responsive Data Views:** Modul Penduduk, Keuangan, dan Pengaduan harus beralih ke Card View di layar mobile (`< 768px`) tanpa merusak Desktop Table View.
5. **WhatsApp Share Formatter:** Tautan berbagi tracking ID ke WhatsApp harus mengenkode pesan teks dengan benar.

---

### Task 1: Database Migration & User Model Enhancement

**Files:**
- Create: `database/migrations/2026_11_08_000004_add_jabatan_and_no_hp_to_users_table.php`
- Modify: `app/Models/User.php`
- Modify: `database/seeders/AdminUserSeeder.php`
- Test: `tests/Feature/UserSchemaUpdateTest.php`

**Interfaces:**
- Produces: `User::$fillable` contains `jabatan`, `no_hp`.

- [ ] **Step 1: Tulis failing test di `tests/Feature/UserSchemaUpdateTest.php`**
- [ ] **Step 2: Jalankan test untuk memastikan RED**
- [ ] **Step 3: Buat migration penambahan kolom `jabatan` dan `no_hp`**
- [ ] **Step 4: Update `$fillable` di `app/Models/User.php` dan seeder**
- [ ] **Step 5: Jalankan migration dan test untuk memastikan GREEN**
- [ ] **Step 6: Commit perubahan**

---

### Task 2: Backend Pengurus RT CRUD & Requests

**Files:**
- Create: `app/Http/Requests/StorePengurusRequest.php`
- Create: `app/Http/Requests/UpdatePengurusRequest.php`
- Create: `app/Http/Controllers/Admin/PengurusController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/AdminPengurusCrudTest.php`

**Interfaces:**
- Consumes: `User` model from Task 1.
- Produces: Routes `admin.pengurus.*` with validation and anti self-delete rule.

- [ ] **Step 1: Tulis failing test di `tests/Feature/AdminPengurusCrudTest.php`**
  Menguji list pengurus, create pengurus, update pengurus (dengan/tanpa password), delete pengurus lain, dan pencegahan hapus akun sendiri (403/redirect error).
- [ ] **Step 2: Jalankan test untuk memastikan RED**
- [ ] **Step 3: Buat `StorePengurusRequest` dan `UpdatePengurusRequest`**
- [ ] **Step 4: Implementasikan `PengurusController` dan daftarkan route di `routes/web.php`**
- [ ] **Step 5: Jalankan test untuk memastikan GREEN**
- [ ] **Step 6: Commit perubahan**

---

### Task 3: Admin Pengurus UI & Navigation Update

**Files:**
- Modify: `resources/js/Components/Admin/Sidebar.vue`
- Create: `resources/js/Pages/Admin/Pengurus/Index.vue`
- Test: `npm.cmd run build`

**Interfaces:**
- Consumes: `admin.pengurus.*` routes from Task 2.
- Produces: Reactive user management interface with desktop table and mobile card view.

- [ ] **Step 1: Tambahkan item menu "Pengurus RT" di `Sidebar.vue`**
- [ ] **Step 2: Buat halaman `resources/js/Pages/Admin/Pengurus/Index.vue`**
  Dengan badge jabatan, modal tambah & edit akun, serta proteksi tombol hapus pada akun yang sedang login.
- [ ] **Step 3: Uji compile frontend dengan `npm.cmd run build`**
- [ ] **Step 4: Commit perubahan**

---

### Task 4: Mobile-First UX Redesign for Public Portal (`/lapor` & `/tracking`)

**Files:**
- Modify: `resources/js/Components/PublicNavbar.vue`
- Modify: `resources/js/Pages/Public/Lapor.vue`
- Modify: `resources/js/Pages/Public/Tracking.vue`
- Test: `tests/Feature/PublicLaporTest.php` & `npm.cmd run build`

**Interfaces:**
- Produces: Intuitive, thumb-friendly mobile UI for residents.

- [ ] **Step 1: Update `PublicNavbar.vue` untuk tampilan mobile ringkas**
- [ ] **Step 2: Tingkatkan UX `/lapor` di mobile**
  - Autocomplete dropdown lebar dengan opsi sentuh lega.
  - Tombol aksi pilih foto / kamera HP yang jelas.
  - Bottom sticky submit bar yang responsif di smartphone.
- [ ] **Step 3: Tingkatkan UX `/tracking` di mobile**
  - Desain kartu E-Receipt bertekstur modern.
  - Tombol "Bagikan ke WhatsApp" (`https://wa.me/?text=...`) agar warga bisa langsung kirim resi ke grup keluarga/RT.
  - Tombol salin resi cepat satu-klik.
- [ ] **Step 4: Jalankan verifikasi test dan build**
- [ ] **Step 5: Commit perubahan**

---

### Task 5: Mobile Card-View Transformation for Admin Tables

**Files:**
- Modify: `resources/js/Pages/Admin/Penduduk/Index.vue`
- Modify: `resources/js/Pages/Admin/Keuangan/Index.vue`
- Modify: `resources/js/Pages/Admin/Pengaduan/Index.vue`
- Test: `tests/Feature/AdminModulesTest.php` & `npm.cmd run build`

**Interfaces:**
- Produces: Dual-view design pattern: Desktop Table View + Mobile Stacked Card View.

- [ ] **Step 1: Implementasikan Responsive Card View pada Modul Penduduk**
- [ ] **Step 2: Implementasikan Responsive Card View pada Modul Keuangan**
- [ ] **Step 3: Implementasikan Responsive Card View pada Modul Pengaduan**
- [ ] **Step 4: Jalankan verifikasi test dan build**
- [ ] **Step 5: Commit perubahan**

---

### Task 6: Full Verification & Integration Polish

**Files:**
- Modify: `README.md`
- Test: `php artisan test` & `npm.cmd run build`

- [ ] **Step 1: Jalankan full test suite backend (`php artisan test`)**
- [ ] **Step 2: Jalankan build asset frontend produksi (`npm.cmd run build`)**
- [ ] **Step 3: Update dokumentasi akun pengurus dan fitur mobile di `README.md`**
- [ ] **Step 4: Final commit**
