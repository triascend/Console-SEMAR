---
title: Console SEMAR
emoji: 🏛️
colorFrom: blue
colorTo: indigo
sdk: docker
app_port: 7860
---

# Semar by Triascend - Sistem Informasi Warga

Aplikasi manajemen lingkungan skala RT/RW berbasis **Laravel 11**, **Inertia.js**, **Vue 3 (Composition API)**, dan **Tailwind CSS** dengan arsitektur **TailAdmin persistent layout** dan desain **Mobile-First Responsif**.

---

## 🌟 Fitur Utama

1. **Portal Pengaduan Semi-Open (`/lapor`):**
   - **Bebas Friction:** Warga dapat menyampaikan aduan tanpa perlu mendaftar atau login.
   - **Validasi Reaktif (Anti-Spam):** Autocomplete pencarian nama warga (*debounced 300ms*) dengan pembeda blok rumah untuk nama kembar.
   - **Keamanan & Privasi:** Nomor HP warga **tidak pernah diekspos** di endpoint publik dan dilindungi *rate limiter*.
   - **Camera-First Upload:** Pilihan tombol langsung untuk memotret menggunakan kamera smartphone atau memilih foto dari galeri (maks. 3MB).
   - **Thumb-Friendly:** Touch-target berukuran 48px+ dan tombol sticky di bagian bawah layar HP agar mudah dijangkau satu tangan.
   - **Penerbitan Tracking ID:** Menghasilkan kode resi unik (contoh: `RT-2611-ABCD`).

2. **Pelacakan Resi & E-Receipt (`/tracking`):**
   - **Tampilan E-Tiket Resmi:** Kartu resi modern dengan badge status warna-warni (`Menunggu`, `Diproses`, `Selesai`, `Ditolak`).
   - **Bagikan ke WhatsApp:** Tombol satu-klik untuk membagikan rincian resi dan tautan pelacakan ke grup WhatsApp warga/keluarga.
   - **Salin Kode Resi Cepat:** Tombol salin resi otomatis ke clipboard.
   - **Tanggapan Resmi:** Membaca catatan atau instruksi penanganan dari pengurus RT.

3. **Dashboard & Panel Administrasi Pengurus RT:**
   - **Multi-Akun Pengurus (`/admin/pengurus`):**
     - Mendukung banyak akun pengurus (Ketua RT, Sekretaris, Bendahara, Seksi Keamanan, dsb.).
     - Dilengkapi proteksi keamanan: pengurus tidak dapat menghapus akunnya sendiri demi mencegah penguncian sistem.
     - Setiap pencatatan kas atau tanggapan aduan tercatat jelas siapa pengurus penanggung jawabnya (*audit trail*).
   - **Dual-View Responsif (Desktop Table + Mobile Card View):**
     - Di layar komputer/laptop tampil sebagai tabel data lebar.
     - Di layar smartphone secara otomatis berubah menjadi **Card View** (tampilan kartu tersusun) tanpa perlu scroll horizontal yang merepotkan.
   - **Manajemen Penduduk (`/admin/penduduk`):** CRUD data warga lokal dan pendatang beserta nomor kontak dan blok rumah.
   - **Buku Kas & Keuangan RT (`/admin/keuangan`):** Pencatatan kas masuk & keluar presisi tinggi (`DECIMAL(12,2)`) beserta ringkasan saldo berjalan.
   - **Tindak Lanjut Pengaduan (`/admin/pengaduan`):** Tinjauan foto bukti ukuran penuh, pembaruan status, dan pengisian tanggapan resmi.
   - **Persistent Layout (TailAdmin x Inertia):** Navigasi antar-menu secepat kilat tanpa re-render (bebas flicker) pada sidebar dan header.

---

## 🔑 Akun Default Pengurus (Admin)

Gunakan kredensial berikut untuk masuk ke panel administrasi RT:

* **URL Login:** `http://localhost:8000/login`
* **Email:** `admin@rt.local`
* **Password:** `password`
* **Jabatan Default:** Ketua RT 01

*(Pengurus tambahan seperti Bendahara dan Sekretaris dapat ditambahkan langsung melalui menu **Pengurus RT** setelah login).*

---

## 🚀 Cara Menjalankan Aplikasi

Pastikan Laragon / MySQL lokal Anda telah aktif pada port `3306`.

1. **Jalankan Migrasi & Data Seeder Awal:**
   ```bash
   php artisan migrate --seed
   ```

2. **Jalankan Storage Symlink (jika belum):**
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
   *Atau untuk kompilasi produksi:*
   ```bash
   npm.cmd run build
   ```

---

## 🧪 Pengujian Otomatis (Test Suite)

Untuk menjalankan seluruh test suite otomatis:
```bash
php artisan test
```

Semua **48 tests (153 assertions)** mencakup:
- Keamanan endpoint publik & pencegahan kebocoran data pribadi (nomor HP)
- Validasi form requests dan format tracking ID unik
- Multi-akun pengurus, audit trail, dan pencegahan self-delete
- Alur autentikasi admin dan otorisasi menu
- Ketepatan perhitungan saldo kas RT
