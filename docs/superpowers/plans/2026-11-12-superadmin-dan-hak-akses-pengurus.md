# Super Admin & Hak Akses Menu Pengurus RT Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Membangun peran `Super Admin` (pengelola platform & modul sistem) dan sistem `Hak Akses Menu Dinamis` untuk anggota pengurus RT (Ketua RT dapat menentukan menu apa saja yang bisa dilihat/diakses oleh masing-masing stafnya, misal Bendahara hanya melihat Iuran & Kas).

**Architecture:** Menggunakan standard Role-Based Access Control (RBAC) pada level kolom `role` ('super_admin', 'admin') dan `permissions` (JSON array: `['penduduk', 'iuran', 'keuangan', 'pengaduan', 'laporan']`) pada tabel `users`. Rute backend dilindungi dengan Middleware `EnsureSuperAdmin` dan `CheckMenuPermission`, sementara navigasi sidebar frontend di-filter secara reaktif sesuai izin aktif pengguna.

**Tech Stack:** Laravel 12, MySQL, Inertia.js (Vue 3 + Tailwind CSS), PHPUnit Feature Tests.

---

## Global Constraints
- Tetap gunakan palet warna resmi Sky Blue (`sky-500`, `sky-50`), White (`bg-white`), dan Slate (`text-slate-900`, `text-slate-500`).
- Jangan merusak fungsionalitas modul eksisting (Data Penduduk, Iuran, Keuangan, Pengaduan, Laporan PDF).
- Super Admin selalu memiliki bypass akses penuh ke semua modul dan menu pengaturan.
- Ketua RT selalu memiliki akses operasional penuh ke semua fitur RT dan menu manajemen pengurus.
- Anggota pengurus (Bendahara, Sekretaris, dll) hanya bisa mengakses menu yang dicentang oleh Ketua RT / Super Admin.
- Semua perintah PowerShell menggunakan titik koma `;` untuk chaining (bukan `&&`), dan eksekusi npm menggunakan `npm.cmd`.

---

## Review Focus
1. **Bypass Keamanan:** Akun pengurus non-superadmin tidak boleh bisa mengakses `/admin/pengaturan/modul` baik via link UI maupun ketik URL langsung di address bar.
2. **Pembatasan Menu Staf:** Akun Bendahara yang hanya diberi izin `iuran` dan `keuangan` tidak boleh bisa mengakses `/admin/penduduk` (harus dicegat 403 / redirect flash error).
3. **Perlindungan Akun Inti:** Pengurus biasa tidak boleh bisa menghapus atau mengubah password/role akun Ketua RT atau Super Admin.
4. **Backward Compatibility:** Akun lama yang memiliki `permissions` bernilai NULL otomatis dianggap memiliki akses operasional penuh agar sistem tidak broken.
5. **Reaktivitas UI Sidebar:** Sidebar harus otomatis hanya merender menu-menu yang diizinkan untuk akun yang sedang login tanpa reload halaman.

---

## Tasks

### Task 1: Database Migration & User Model Enhancement (Role & Permissions)

**Files:**
- Create: `database/migrations/2026_11_12_000001_add_role_and_permissions_to_users_table.php`
- Modify: `app/Models/User.php`
- Modify: `database/seeders/AdminUserSeeder.php`
- Test: `tests/Unit/UserRoleAndPermissionTest.php`

- [ ] **Step 1:** Buat file test `tests/Unit/UserRoleAndPermissionTest.php` untuk memvalidasi method `isSuperAdmin()`, `isKetuaRT()`, dan `hasPermission()`.
- [ ] **Step 2:** Jalankan test untuk memastikan test gagal (`php artisan test --filter=UserRoleAndPermissionTest`).
- [ ] **Step 3:** Buat migrasi `database/migrations/2026_11_12_000001_add_role_and_permissions_to_users_table.php` menambahkan:
  - `role`: string 30, default `'admin'`
  - `permissions`: json, nullable
- [ ] **Step 4:** Update `app/Models/User.php`:
  - Tambahkan `'role'` dan `'permissions'` ke `$fillable`.
  - Tambahkan cast `'permissions' => 'array'`.
  - Buat method `isSuperAdmin(): bool`.
  - Buat method `isKetuaRT(): bool`.
  - Buat method `hasPermission(string $menu): bool`.
  - Buat method `getAllowedMenus(): array`.
- [ ] **Step 5:** Update `database/seeders/AdminUserSeeder.php` untuk men-seed:
  - Super Admin: `superadmin@gria14.local`, role `'super_admin'`
  - Ketua RT: `admin@rt.local`, role `'admin'`, jabatan `'Ketua RT'`
  - Bendahara RT: `bendahara@gria14.local`, role `'admin'`, jabatan `'Bendahara'`, permissions `['iuran', 'keuangan', 'laporan']`
- [ ] **Step 6:** Jalankan migrasi dan seeding (`php artisan migrate; php artisan db:seed --class=AdminUserSeeder`).
- [ ] **Step 7:** Jalankan `UserRoleAndPermissionTest` dan pastikan PASS hijau.
- [ ] **Step 8:** Commit perubahan ke git (`git add ...; git commit -m "feat(auth): add role and permissions to users table with model helper methods"`).

---

### Task 2: Middleware & Route Protection for Super Admin & Menu Permissions

**Files:**
- Create: `app/Http/Middleware/EnsureSuperAdmin.php`
- Create: `app/Http/Middleware/CheckMenuPermission.php`
- Modify: `bootstrap/app.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/SuperAdminAndMenuPermissionMiddlewareTest.php`

- [ ] **Step 1:** Buat feature test `tests/Feature/SuperAdminAndMenuPermissionMiddlewareTest.php`:
  - Super Admin dapat mengakses `/admin/pengaturan/modul`.
  - Admin RT / Bendahara diblokir (403 Forbidden) saat mengakses `/admin/pengaturan/modul`.
  - Bendahara dengan izin `['iuran', 'keuangan']` berhasil membuka `/admin/iuran`.
  - Bendahara dengan izin `['iuran', 'keuangan']` ditolak (403 Forbidden) saat membuka `/admin/penduduk`.
  - Ketua RT berhasil membuka semua menu operasional.
- [ ] **Step 2:** Jalankan test dan pastikan gagal sebelum middleware dipasang.
- [ ] **Step 3:** Buat `app/Http/Middleware/EnsureSuperAdmin.php`:
  - Cek `$request->user()?->isSuperAdmin()`. Jika tidak, abort(403, 'Akses ditolak. Halaman ini hanya untuk Super Admin.')
- [ ] **Step 4:** Buat `app/Http/Middleware/CheckMenuPermission.php`:
  - Menerima parameter `$menu`.
  - Cek `$request->user()?->hasPermission($menu)`. Jika tidak, abort(403, 'Akses ditolak. Anda tidak memiliki izin untuk mengakses menu ini.').
- [ ] **Step 5:** Daftarkan middleware alias di `bootstrap/app.php`:
  - `'super_admin' => \App\Http\Middleware\EnsureSuperAdmin::class`
  - `'permission' => \App\Http\Middleware\CheckMenuPermission::class`
- [ ] **Step 6:** Terapkan middleware pada rute di `routes/web.php`:
  - Rute `/admin/pengaturan/modul` diproteksi middleware `super_admin`.
  - Rute `/admin/penduduk` diproteksi middleware `permission:penduduk`.
  - Rute `/admin/iuran` diproteksi middleware `permission:iuran`.
  - Rute `/admin/keuangan` diproteksi middleware `permission:keuangan`.
  - Rute `/admin/pengaduan` diproteksi middleware `permission:pengaduan`.
  - Rute `/admin/laporan` diproteksi middleware `permission:laporan`.
  - Rute `/admin/pengurus` diproteksi middleware `permission:pengurus`.
- [ ] **Step 7:** Jalankan `SuperAdminAndMenuPermissionMiddlewareTest` dan pastikan PASS hijau.
- [ ] **Step 8:** Commit perubahan ke git (`git commit -m "feat(security): implement EnsureSuperAdmin and CheckMenuPermission middlewares"`).

---

### Task 3: Backend Controllers & Form Request Updates for Pengurus Management

**Files:**
- Modify: `app/Http/Requests/StorePengurusRequest.php`
- Modify: `app/Http/Requests/UpdatePengurusRequest.php`
- Modify: `app/Http/Controllers/Admin/PengurusController.php`
- Modify: `tests/Feature/AdminPengurusCrudTest.php`

- [ ] **Step 1:** Update `app/Http/Requests/StorePengurusRequest.php`:
  - Validasi `role`: `'nullable', 'string', 'in:super_admin,admin'`
  - Validasi `permissions`: `'nullable', 'array'`
  - Validasi `permissions.*`: `'string', 'in:penduduk,iuran,keuangan,pengaduan,laporan,pengurus'`
- [ ] **Step 2:** Update `app/Http/Requests/UpdatePengurusRequest.php`:
  - Validasi `role` dan `permissions` sama seperti di store request.
- [ ] **Step 3:** Update `app/Http/Controllers/Admin/PengurusController.php`:
  - Di `index()`: sertakan data `permissions` dan flag `is_super_admin` pada response Inertia.
  - Di `store()`: simpan `role` (default 'admin' jika bukan superadmin yang membuat) dan array `permissions`.
  - Di `update()`: update `permissions`. Cegah admin biasa mengubah role menjadi superadmin.
  - Di `destroy()`: cegah menghapus user dengan role `super_admin` jika pemohon bukan superadmin.
- [ ] **Step 4:** Tambahkan pengujian hak akses menu di `tests/Feature/AdminPengurusCrudTest.php`:
  - Admin membuat pengurus baru dengan spesifik permissions `['iuran', 'keuangan']`.
  - Admin memperbarui permissions pengurus.
- [ ] **Step 5:** Jalankan `php artisan test --filter=AdminPengurusCrudTest` dan pastikan PASS.
- [ ] **Step 6:** Commit perubahan ke git (`git commit -m "feat(pengurus): update request and controller to handle custom permissions and role protection"`).

---

### Task 4: Frontend Sidebar & Header Dynamic Menu Rendering

**Files:**
- Modify: `app/Http/Middleware/HandleInertiaRequests.php`
- Modify: `resources/js/Components/Admin/Sidebar.vue`
- Modify: `resources/js/Components/Admin/Header.vue`

- [ ] **Step 1:** Update `app/Http/Middleware/HandleInertiaRequests.php`:
  - Pada array `auth.user`, tambahkan:
    - `'role' => $user->role`
    - `'permissions' => $user->getAllowedMenus()`
    - `'is_super_admin' => $user->isSuperAdmin()`
    - `'is_ketua_rt' => $user->isKetuaRT()`
- [ ] **Step 2:** Update `resources/js/Components/Admin/Sidebar.vue`:
  - Tambahkan properti `permission` pada setiap item di array `navigation`:
    - Data Penduduk -> `permission: 'penduduk'`
    - Iuran Warga -> `permission: 'iuran'`
    - Kas RT -> `permission: 'keuangan'`
    - Aduan Warga -> `permission: 'pengaduan'`
    - Laporan PDF -> `permission: 'laporan'`
  - Saring item navigasi: item hanya ditampilkan jika user adalah Super Admin, Ketua RT, ATAU user memiliki `permissions.includes(item.permission)`.
  - Menu `Kelola Modul`: HANYA tampil jika `user.is_super_admin`.
  - Menu `Pengurus RT`: HANYA tampil jika `user.is_super_admin || user.is_ketua_rt || user.permissions.includes('pengurus')`.
- [ ] **Step 3:** Update `resources/js/Components/Admin/Header.vue`:
  - Tampilkan badge peran: `Super Admin` (badge purple/indigo), `Ketua RT` (badge sky-100), atau `Bendahara / Pengurus` (badge emerald/slate).
- [ ] **Step 4:** Build aset (`npm.cmd run build`) untuk memverifikasi tidak ada kesalahan sintaks template Vue.
- [ ] **Step 5:** Commit perubahan ke git (`git commit -m "feat(ui): dynamic sidebar menu filtering based on staff permissions"`).

---

### Task 5: Frontend UI Pengurus Management with Permission Checkboxes & Presets

**Files:**
- Modify: `resources/js/Pages/Admin/Pengurus/Index.vue`

- [ ] **Step 1:** Buka `resources/js/Pages/Admin/Pengurus/Index.vue` dan tambahkan field `permissions` pada form Inertia:
  ```javascript
  const form = useForm({
      name: '',
      jabatan: 'Pengurus RT',
      email: '',
      no_hp: '',
      password: '',
      password_confirmation: '',
      permissions: ['penduduk', 'iuran', 'pengaduan', 'laporan'],
  });
  ```
- [ ] **Step 2:** Tambahkan helper preset hak akses pada modal form:
  - Tombol **[Semua Menu]**: mencentang semua izin menu.
  - Tombol **[Preset Bendahara]**: mencentang hanya `iuran`, `keuangan`, `laporan`.
  - Tombol **[Preset Sekretaris]**: mencentang hanya `penduduk`, `laporan`.
  - Tombol **[Preset Humas/Keamanan]**: mencentang hanya `pengaduan`.
- [ ] **Step 3:** Render kotak centang (checkboxes) hak akses menu yang rapi dan terstruktur:
  - 🏠 Data Warga RT 14 (`penduduk`)
  - 💰 Iuran Warga & Tarif (`iuran`)
  - 📊 Kas RT & Keuangan (`keuangan`)
  - 📢 Aduan Warga Lingkungan (`pengaduan`)
  - 📄 Cetak Laporan PDF (`laporan`)
- [ ] **Step 4:** Pada Tabel Daftar Pengurus, tambahkan kolom **Hak Akses Menu**:
  - Menampilkan badge mini untuk setiap menu yang diizinkan (misal badge biru muda: `Iuran`, `Kas RT`, dsb).
- [ ] **Step 5:** Sediakan proteksi tampilan: Tombol Hapus tidak muncul untuk akun Super Admin atau akun diri sendiri.
- [ ] **Step 6:** Build aset frontend (`npm.cmd run build`).
- [ ] **Step 7:** Commit perubahan ke git (`git commit -m "feat(ui): add permission checkboxes and quick presets in pengurus management modal"`).

---

### Task 6: Verification & Full Regression Testing

**Files:**
- Test: Seluruh unit & feature tests di direktori `tests/`

- [ ] **Step 1:** Jalankan `php artisan test` untuk memastikan seluruh 86+ test suite tetap lolos 100% tanpa regresi.
- [ ] **Step 2:** Lakukan simulasi seeder dan verifikasi kredensial:
  - Super Admin (`superadmin@gria14.local` / `password`) -> melihat semua menu + Kelola Modul.
  - Ketua RT (`admin@rt.local` / `password`) -> melihat semua menu operasional RT 14 + Kelola Pengurus.
  - Bendahara (`bendahara@gria14.local` / `password`) -> hanya melihat Iuran, Kas RT, dan Laporan.
- [ ] **Step 3:** Commit dan laporkan hasil implementasi kepada pengguna.
