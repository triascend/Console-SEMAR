# Rencana Implementasi Multi-RT (Tahap 2: Panel Kelola RT & Modul di Super Admin)

> **Tujuan:** Membangun antarmuka dan backend manajemen Multi-RT khusus Super Admin untuk mendaftarkan RT baru (beserta akun Ketua RT-nya), mengatur identitas wilayah & slug portal warga, serta mengaktifkan/menonaktifkan modul sistem per RT secara dinamis (*tenant feature flagging*).

---

## 1. Arsitektur & Daftar File yang Terlibat

### File Baru:
- `database/migrations/2026_11_12_070000_add_modules_to_rts_table.php`: Menambahkan kolom `modules` (JSON nullable) pada tabel `rts`.
- `app/Http/Requests/StoreRtRequest.php`: Validasi pendaftaran RT baru dan akun Ketua RT.
- `app/Http/Requests/UpdateRtRequest.php`: Validasi pembaruan profil identitas RT.
- `app/Http/Controllers/Admin/SuperRtController.php`: Controller CRUD RT dan modul khusus Super Admin.
- `resources/js/Pages/Admin/Super/Rts/Index.vue`: Halaman panel Super Admin untuk Kelola RT.
- `tests/Feature/SuperRtManagementTest.php`: Feature test untuk pengujian pendaftaran RT baru, isolasi data, dan aktivasi modul per RT.

### File yang Dimodifikasi:
- `app/Models/Rt.php`: Tambahkan `modules` ke `$fillable`, cast `modules => array`, dan helper `isModuleEnabled(string $key)`.
- `app/Services/ModuleManager.php`: Dukung pengecekan status modul per RT (`isEnabled($key, ?Rt $rt = null)` & `getActiveKeys(?Rt $rt = null)`).
- `app/Http/Middleware/EnsureModuleEnabled.php`: Periksa status aktif modul untuk RT user yang sedang login.
- `app/Http/Middleware/HandleInertiaRequests.php`: Berikan `active_modules` yang sudah disaring sesuai RT user yang sedang aktif.
- `routes/web.php`: Daftarkan rute `/admin/super/rts` dengan proteksi `super_admin`.
- `resources/js/Components/Admin/Sidebar.vue`: Tambahkan menu "Kelola RT Mitra" khusus Super Admin.

---

## 2. Tahapan Tugas Terperinci (Bite-Sized Tasks)

### Task 1: Migrasi Kolom `modules` pada Tabel `rts` & Model Update
- **Langkah 1:** Buat migrasi `add_modules_to_rts_table` (tambah kolom `modules` JSON nullable setelah `logo`).
- **Langkah 2:** Perbarui `app/Models/Rt.php`:
  - Tambahkan `'modules'` pada `$fillable`.
  - Tambahkan `'modules' => 'array'` pada `$casts`.
  - Tambahkan method `isModuleEnabled(string $key): bool`.
  - Tambahkan relasi `ketuaRt()` (hasOne User dengan jabatan Ketua RT atau fallback).
- **Langkah 3:** Jalankan `php artisan migrate`.

### Task 2: Service & Middleware Per-RT Module Filtering
- **Langkah 1:** Perbarui `app/Services/ModuleManager.php`:
  - Modifikasi `isEnabled(string $key, ?Rt $rt = null): bool`: jika `$rt` diberikan (atau user yang login memiliki `rt_id`), periksa apakah modul aktif secara global DAN aktif di `$rt->modules`.
  - Modifikasi `getActiveKeys(?Rt $rt = null): array`: gabungkan status modul global dengan kustomisasi per RT.
- **Langkah 2:** Perbarui `app/Http/Middleware/EnsureModuleEnabled.php`:
  - Ambil `rt_id` dari user yang sedang login dan kirim ke `ModuleManager::isEnabled()`.
- **Langkah 3:** Perbarui `app/Http/Middleware/HandleInertiaRequests.php`:
  - Kirim `active_modules` yang relevan dengan RT pengguna yang sedang login.

### Task 3: Form Request & Controller Super Admin (`SuperRtController`)
- **Langkah 1:** Buat `app/Http/Requests/StoreRtRequest.php` dan `app/Http/Requests/UpdateRtRequest.php`.
- **Langkah 2:** Buat `app/Http/Controllers/Admin/SuperRtController.php`:
  - `index()`: Mengambil daftar seluruh RT beserta jumlah penduduk, jumlah staf, dan info Ketua RT.
  - `store()`: Dalam `DB::transaction`, simpan data `Rt` baru dan buat akun `User` Ketua RT pertama.
  - `update()`: Perbarui data wilayah & slug RT.
  - `updateModules()`: Perbarui konfigurasi modul khusus RT tersebut (`rts.modules`).
  - `toggleStatus()`: Ubah status aktif/nonaktif RT.
- **Langkah 3:** Daftarkan rute di `routes/web.php` dalam grup `middleware('super_admin')`.

### Task 4: Antarmuka Panel Super Admin (`Admin/Super/Rts/Index.vue`) & Sidebar
- **Langkah 1:** Buat halaman `resources/js/Pages/Admin/Super/Rts/Index.vue`:
  - Header yang jelas & tombol "+ Daftarkan RT Baru".
  - Filter pencarian cepat.
  - Tabel desktop & kartu mobile dengan teks ringkas, rapi, dan tanpa ikon berlebihan (sesuai arahan).
  - Modal Daftarkan RT Baru (3 bagian: Wilayah, Akun Ketua RT, Modul Awal).
  - Modal Edit Identitas RT.
  - Modal Atur Modul RT.
- **Langkah 2:** Tambahkan tautan menu "Kelola RT Mitra" di `resources/js/Components/Admin/Sidebar.vue` (hanya tampil jika `is_super_admin === true`).
- **Langkah 3:** Jalankan `npm run build` untuk memverifikasi kompilasi template Vue.

### Task 5: Pengujian Otomatis & Verifikasi Menyeluruh
- **Langkah 1:** Tulis test `tests/Feature/SuperRtManagementTest.php`:
  - Super admin dapat membuka daftar RT.
  - Super admin dapat mendaftarkan RT baru dan akun Ketua RT otomatis terbuat.
  - Non-super admin dilarang mengakses rute `/admin/super/rts` (403).
  - Penonaktifan modul untuk RT tertentu memblokir akses rute tersebut untuk RT yang bersangkutan.
- **Langkah 2:** Jalankan `php artisan test` (harus 106+ lulus).
- **Langkah 3:** Verifikasi akhir seluruh alur.
