# Rencana Implementasi Multi-RT (Tahap 1: Master Data RT & Tenant Scoping)

> **Tujuan:** Membangun fondasi arsitektur Multi-RT yang kokoh (*best-practice single-database multi-tenancy*), mengisolasi data antar-RT menggunakan Laravel Global Scope (`BelongsToRt`), serta memigrasikan seluruh data eksisting RT 14 agar terikat secara aman tanpa ada data yang hilang.

---

## 1. Arsitektur & Daftar File yang Terlibat

### File Baru:
- `database/migrations/2026_11_12_000003_create_rts_table.php`: Tabel master `rts`.
- `database/migrations/2026_11_12_000004_add_rt_id_to_operational_tables.php`: Menambahkan foreign key `rt_id` dengan index pada tabel `users`, `penduduk`, `keuangan`, `pengaduan`, `tarif_iuran`, `iuran_warga`.
- `app/Models/Rt.php`: Model Eloquent untuk entitas RT.
- `app/Models/Scopes/RtScope.php`: Global Scope untuk menyaring otomatis setiap kueri berdasarkan `rt_id` user yang sedang login.
- `app/Models/Traits/BelongsToRt.php`: Trait untuk model-model operasional (`Penduduk`, `Keuangan`, `Pengaduan`, `TarifIuran`, `IuranWarga`).
- `database/factories/RtFactory.php`: Factory untuk keperluan pengujian otomatis.
- `tests/Unit/RtModelTest.php`: Unit test untuk model RT dan relasinya.
- `tests/Feature/MultiTenantDataScopingTest.php`: Feature test pembuktian isolasi data antar-RT.

### File yang Dimodifikasi:
- `app/Models/User.php`: Tambahkan `rt_id` ke fillable & relasi `rt()`.
- `app/Models/Penduduk.php`: Gunakan trait `BelongsToRt`.
- `app/Models/Keuangan.php`: Gunakan trait `BelongsToRt`.
- `app/Models/Pengaduan.php`: Gunakan trait `BelongsToRt`.
- `app/Models/TarifIuran.php`: Gunakan trait `BelongsToRt`.
- `app/Models/IuranWarga.php`: Gunakan trait `BelongsToRt`.
- `app/Http/Middleware/HandleInertiaRequests.php`: Bagikan data objek `current_rt` ke frontend Vue.
- `database/seeders/AdminUserSeeder.php`: Hubungkan akun default RT 14 ke `rt_id`.

---

## 2. Tahapan Tugas Terperinci (Bite-Sized Tasks)

### Task 1: Tabel Master `rts` & Model `Rt`
- **Langkah 1:** Buat migrasi `create_rts_table` dengan field:
  - `id`
  - `nama_rt` (varchar 50, misal: 'RT 14')
  - `nomor_rt` (varchar 10, misal: '14')
  - `nomor_rw` (varchar 10, misal: '08')
  - `nama_lingkungan` (varchar 100, misal: 'Lingkungan RT 14')
  - `kelurahan` (varchar 100, nullable)
  - `kecamatan` (varchar 100, nullable)
  - `kabupaten_kota` (varchar 100, nullable)
  - `provinsi` (varchar 100, nullable)
  - `slug` (varchar 50, unique, index, misal: 'rt14')
  - `logo` (varchar 255, nullable)
  - `status_aktif` (boolean, default true)
  - `keterangan` (text, nullable)
  - `timestamps()`
- **Langkah 2:** Buat model `App\Models\Rt` dengan fillable, casts, dan relasi (`users()`, `penduduk()`, `keuangan()`, `pengaduan()`, `tarifIuran()`, `iuranWarga()`).
- **Langkah 3:** Buat `RtFactory`.
- **Langkah 4:** Jalankan `php artisan migrate`.

### Task 2: Penambahan `rt_id` pada Tabel Operasional & Migrasi Data RT 14
- **Langkah 1:** Buat migrasi `add_rt_id_to_operational_tables`:
  - Masukkan data awal RT 14 ke tabel `rts` (`nama_rt` => 'RT 14', `nomor_rt` => '14', `nomor_rw` => '08', `nama_lingkungan` => 'Lingkungan RT 14', `slug` => 'rt14').
  - Tambah kolom `rt_id` (foreign key & index) pada:
    - `users` (nullable, nullOnDelete)
    - `penduduk` (nullable, cascadeOnDelete)
    - `keuangan` (nullable, cascadeOnDelete)
    - `pengaduan` (nullable, cascadeOnDelete)
    - `tarif_iuran` (nullable, cascadeOnDelete)
    - `iuran_warga` (nullable, cascadeOnDelete)
  - Isi semua data eksisting yang `rt_id`-nya masih null dengan `rt_id = 1` (RT 14).
  - Khusus akun Super Admin (`role = 'super_admin'`), biarkan `rt_id = null` karena Super Admin adalah pengelola platform lintas RT.
- **Langkah 2:** Jalankan `php artisan migrate`.

### Task 3: Arsitektur Multi-Tenancy (`RtScope` & `BelongsToRt`)
- **Langkah 1:** Buat class `App\Models\Scopes\RtScope`:
  - Jika user sedang login (`auth()->check()`):
    - Jika user adalah Super Admin (`user->isSuperAdmin()`), jangan terapkan batasan (unscoped).
    - Jika user adalah Admin/Staf RT (`user->rt_id`), terapkan:
      `$builder->where($model->getTable() . '.rt_id', auth()->user()->rt_id);`
- **Langkah 2:** Buat trait `App\Models\Traits\BelongsToRt`:
  - `bootBelongsToRt()`: mendaftarkan `RtScope`, dan saat `creating`, jika `!$model->rt_id && auth()->check() && auth()->user()->rt_id`, otomatis isi `$model->rt_id = auth()->user()->rt_id`.
  - Tambahkan relasi `rt()`: `belongsTo(Rt::class, 'rt_id')`.
- **Langkah 3:** Pasang `use BelongsToRt;` pada model:
  - `Penduduk`
  - `Keuangan`
  - `Pengaduan`
  - `TarifIuran`
  - `IuranWarga`

### Task 4: Pembaruan Context Pengguna & Shared Inertia Props
- **Langkah 1:** Perbarui `app/Models/User.php`:
  - Tambah `rt_id` pada fillable dan casts.
  - Tambahkan relasi `rt()`: `belongsTo(Rt::class, 'rt_id')`.
- **Langkah 2:** Perbarui `app/Http/Middleware/HandleInertiaRequests.php`:
  - Bagikan objek `current_rt` (id, nama_rt, nomor_rt, nomor_rw, nama_lingkungan, slug, logo) jika user memiliki `rt_id`.
- **Langkah 3:** Perbarui `AdminUserSeeder`:
  - Pastikan `admin@rt.local` dan `bendahara@gria14.local` memiliki `rt_id = 1`.
  - `superadmin@gria14.local` memiliki `rt_id = null`.

### Task 5: Pengujian Otomatis & Verifikasi Regresi
- **Langkah 1:** Tulis test `MultiTenantDataScopingTest`:
  - Uji isolasi data Penduduk: RT 14 tidak bisa melihat penduduk RT 15.
  - Uji isolasi data Kas Keuangan: RT 14 tidak bisa melihat catatan kas RT 15.
  - Uji isolasi data Pengaduan: RT 14 tidak bisa melihat aduan RT 15.
  - Uji isolasi data Iuran Warga: RT 14 tidak bisa melihat iuran RT 15.
  - Uji Super Admin: dapat melihat seluruh data secara menyeluruh.
- **Langkah 2:** Jalankan seluruh test suite (`php artisan test`). Wajib 100+ tes lulus 100%.
- **Langkah 3:** Jalankan `npm run build` untuk memverifikasi kompatibilitas asset frontend.
