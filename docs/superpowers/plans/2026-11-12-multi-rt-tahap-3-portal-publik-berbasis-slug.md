# Rencana Implementasi Multi-RT (Tahap 3: Routing Portal Publik Warga Berbasis Slug RT)

> **Tujuan:** Menyediakan portal pelayanan publik warga berbasis slug RT (`/{slug}/lapor`, `/{slug}/tracking`, `/{slug}/cek-iuran`), direktori pencarian RT di halaman root (`/`), validasi aduan agar tidak salah sasaran antar-RT, serta tampilan antarmuka yang bersih, simpel, dan konsisten (*Sky-500, White, tanpa ikon berlebih*).

---

## 1. Arsitektur & Daftar File yang Terlibat

### File Baru:
- `app/Http/Controllers/PublicDirectoryController.php`: Controller halaman direktori pencarian RT utama di root `/`.
- `resources/js/Pages/Public/Directory.vue`: Halaman direktori pencarian RT (Gria by Triascend).
- `resources/js/Pages/Public/RtInactive.vue`: Halaman informasi jika unit RT dinonaktifkan oleh platform.
- `tests/Feature/TenantPublicPortalTest.php`: Feature test untuk pengujian rute portal slug, isolasi aduan, cek iuran publik per RT, dan proteksi RT nonaktif.

### File yang Dimodifikasi:
- `routes/web.php`: Daftarkan rute tenant slug `/{rt:slug}/...`, direktori root `/`, serta rute redirect ramah mundur (*backward compatibility*).
- `app/Services/PengaduanService.php`: Simpan `rt_id` pada pengaduan baru.
- `app/Services/IuranService.php`: Dukung `$rtId` pada pembuatan tagihan dan pengambilan matriks iuran publik.
- `app/Http/Controllers/PublicLaporController.php`: Dukung model binding `Rt $rt` pada form lapor, autocomplete pencarian warga per RT, dan pelacakan resi per RT.
- `app/Http/Controllers/PublicIuranController.php`: Dukung model binding `Rt $rt` pada transparansi iuran warga publik.
- `app/Http/Requests/LaporRequest.php`: Validasi `penduduk_id` harus terdaftar di RT yang sesuai.
- `resources/js/Components/PublicNavbar.vue`: Tampilkan identitas nama RT dinamis dan navigasi rute berbasis slug.
- `resources/js/Pages/Public/Lapor.vue`: Tampilkan kop resmi wilayah RT dan formulir lapor terikat RT.
- `resources/js/Pages/Public/Tracking.vue`: Tampilkan identitas RT pada status resi.
- `resources/js/Pages/Public/CekIuran.vue`: Tampilkan tabel matriks iuran yang dinamis sesuai RT.

---

## 2. Tahapan Tugas Terperinci (Bite-Sized Tasks)

### Task 1: Update Service & Form Request (`PengaduanService`, `IuranService`, `LaporRequest`)
- **Langkah 1:** Perbarui `PengaduanService::createComplaint()` untuk menerima dan mengisi `rt_id`.
- **Langkah 2:** Perbarui `IuranService::ensureBillingGenerated()` dan `IuranService::getMatrixData()` untuk mendukung parameter `?int $rtId = null`.
- **Langkah 3:** Perbarui `LaporRequest::rules()` agar memvalidasi `penduduk_id` milik RT yang bersangkutan.

### Task 2: Controller & Rute Tenant Publik Berbasis Slug
- **Langkah 1:** Buat `app/Http/Controllers/PublicDirectoryController.php` untuk menampilkan daftar RT aktif dan pencarian lingkungan di `/`.
- **Langkah 2:** Perbarui `PublicLaporController.php`:
  - `index(Rt $rt)`: Cek status aktif RT, kirim data `rt`.
  - `searchPenduduk(Request $request, Rt $rt)`: Saring autocomplete warga hanya dari `rt_id = $rt->id`.
  - `store(LaporRequest $request, Rt $rt)`: Simpan aduan dengan `rt_id = $rt->id`, redirect ke rute tracking tenant.
  - `trackingIndex(Rt $rt)` & `trackingShow(Rt $rt, $tracking_id)`: Tampilkan pelacakan dalam konteks RT.
- **Langkah 3:** Perbarui `PublicIuranController.php`:
  - `index(Request $request, Rt $rt)`: Validasi modul iuran aktif di RT tersebut, ambil matriks data iuran untuk RT tersebut.
- **Langkah 4:** Perbarui `routes/web.php`:
  - Tambahkan rute tenant `prefix('{rt:slug}')->name('tenant.')`.
  - Tambahkan fallback redirect untuk rute legacy `/lapor`, `/tracking`, `/cek-iuran` ke `/rt14/...`.

### Task 3: Antarmuka Publik Dinamis (Vue Components)
- **Langkah 1:** Perbarui `resources/js/Components/PublicNavbar.vue`:
  - Tampilkan nama RT dinamis (`props.rt.nama_rt`) dan nama lingkungan.
  - Tautan navigasi otomatis mengarah ke `route('tenant.lapor.index', rt.slug)`, `tracking`, dan `cek-iuran`.
- **Langkah 2:** Perbarui `resources/js/Pages/Public/Lapor.vue`:
  - Tampilkan banner identitas wilayah RT di bagian atas formulir.
  - Kirim request autocomplete warga ke rute pencarian RT yang aktif.
- **Langkah 3:** Perbarui `resources/js/Pages/Public/Tracking.vue` & `resources/js/Pages/Public/CekIuran.vue`.
- **Langkah 4:** Buat `resources/js/Pages/Public/Directory.vue` dan `resources/js/Pages/Public/RtInactive.vue`.
- **Langkah 5:** Jalankan `npm run build`.

### Task 4: Pengujian Otomatis & Verifikasi Menyeluruh
- **Langkah 1:** Buat `tests/Feature/TenantPublicPortalTest.php`:
  - Akses `/rt14/lapor` mengembalikan 200 dan data RT 14.
  - Submit laporan di RT 14 otomatis tersimpan dengan `rt_id = RT 14`.
  - Percobaan submit warga RT 15 ke portal RT 14 ditolak validasi.
  - Akses RT yang dinonaktifkan menampilkan halaman inactive.
  - Cek iuran di `/rt14/cek-iuran` hanya menampilkan warga RT 14.
- **Langkah 2:** Jalankan `php artisan test` (harus 112+ tes lulus 100%).
