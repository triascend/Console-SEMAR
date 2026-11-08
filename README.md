# Sistem Informasi Warga (Skala RT/RW)

Aplikasi manajemen lingkungan skala RT/RW berbasis **Laravel 11**, **Inertia.js**, **Vue 3 (Composition API)**, dan **Tailwind CSS** dengan arsitektur TailAdmin persistent layout.

---

## 🌟 Fitur Utama

1. **Portal Pengaduan Semi-Open (`/lapor`):**
   - Warga dapat menyampaikan pengaduan tanpa perlu membuat akun / login.
   - Fitur pencarian nama warga secara reaktif (*autocomplete with 300ms debounce*) yang terhubung ke data master `penduduk` (mencegah spam namun minim gesekan/friction).
   - Validasi data & perlindungan privasi: endpoint publik **tidak mengekspos nomor HP warga**.
   - Upload foto bukti langsung (kamera/galeri HP) dengan validasi MIME dan ukuran maks 3MB.
   - Penerbitan **Tracking ID** unik (contoh: `RT-2611-ABCD`).

2. **Pelacakan Resi Aduan (`/tracking`):**
   - Warga dapat memantau status aduan secara real-time (`Menunggu`, `Diproses`, `Selesai`, `Ditolak`).
   - Melihat catatan atau tanggapan resmi yang diberikan oleh pengurus RT.

3. **Dashboard Administrasi Pengurus RT (`/admin/dashboard`):**
   - Ringkasan statistik jumlah warga (Lokal vs Pendatang), saldo kas RT, dan status aduan.
   - **Manajemen Penduduk (`/admin/penduduk`):** CRUD warga lokal dan pendatang dengan pembeda blok rumah untuk nama kembar.
   - **Buku Kas & Keuangan (`/admin/keuangan`):** Pencatatan kas masuk & keluar dengan tipe data presisi tinggi (`DECIMAL(12,2)`) serta riwayat transaksi.
   - **Tindak Lanjut Aduan (`/admin/pengaduan`):** Verifikasi foto bukti, pembaruan status aduan, dan pengisian tanggapan resmi pengurus RT.
   - **Persistent Layout (TailAdmin x Inertia):** Pengalaman Single Page Application (SPA) instan tanpa kedipan (no flicker) pada sidebar dan header saat berpindah menu.

---

## 🔑 Akun Default Pengurus (Admin)

Gunakan kredensial berikut untuk masuk ke panel administrasi RT:

* **URL Login:** `http://localhost:8000/login`
* **Email:** `admin@rt.local`
* **Password:** `password`

---

## 🚀 Cara Menjalankan Aplikasi

Pastikan Laragon / MySQL lokal Anda telah aktif pada port `3306`.

1. **Jalankan Migrasi & Data Seeder Awal (Opsional jika sudah):**
   ```bash
   php artisan migrate --seed
   ```

2. **Jalankan Storage Symlink:**
   ```bash
   php artisan storage:link
   ```

3. **Jalankan Server Backend Laravel:**
   ```bash
   php artisan serve
   ```
   Aplikasi akan berjalan di: `http://127.0.0.1:8000`

4. **Jalankan Vite Development Server (Terminal Terpisah):**
   ```bash
   npm.cmd run dev
   ```
   *Atau untuk build produksi:*
   ```bash
   npm.cmd run build
   ```

---

## 🧪 Menjalankan Pengujian Otomatis (Test Suite)

Untuk memverifikasi seluruh fungsionalitas sistem:
```bash
php artisan test
```

Semua pengujian unit dan fitur mencakup validasi skema database, logika Service, rate limiting, data minimization, serta alur otentikasi admin.
