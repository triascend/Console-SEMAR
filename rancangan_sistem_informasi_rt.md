# Rancangan Sistem Informasi Warga (Skala RT/RW)

Dokumen ini adalah *blueprint* atau rancangan arsitektur lengkap untuk pembuatan Sistem Informasi Warga skala RT/RW. Dokumen ini mencakup *tech stack*, skema database, arsitektur portal, dan *best practice* implementasi kode.

## 1. Tech Stack & Environment

*   **Backend Framework:** Laravel 11.x (PHP 8.2+)
*   **Frontend/SPA:** Vue.js 3 (Composition API, `<script setup>`)
*   **Bridge:** Inertia.js
*   **Styling & UI Kit:** Tailwind CSS + **TailAdmin Vue** (Admin Dashboard)
*   **Database:** MySQL 8.x (Development lokal menggunakan **Laragon**)
*   **Storage:** Local Disk (`public/storage`) untuk tahap development.

---

## 2. Arsitektur Portal Pengaduan (Semi-Open)

Portal didesain agar warga sangat mudah melapor tanpa perlu registrasi/login (menekan *friction*), namun data tetap tervalidasi dengan database penduduk RT (mencegah spam).

**Alur Kerja (Workflow):**
1.  **Halaman Form Terbuka:** Warga membuka portal publik (misal: `/lapor`).
2.  **Validasi Autocomplete (Ketik Nama):** Warga mengetikkan namanya di form (menggunakan komponen *searchable dropdown/autocomplete* Vue). Sistem secara reaktif mencari kecocokan nama di tabel `penduduk`. Warga mengklik namanya (misal: "Budi Santoso - Blok A1").
3.  **Isi Bukti & Submit:** Warga mengisi deskripsi aduan, mengunggah foto bukti, lalu *submit*. Data terikat dengan `penduduk_id` yang valid.
4.  **Generate Tiket:** Sistem menyimpan laporan dan menghasilkan **Tracking ID** unik (contoh: `RT-2611-ABCD`).
5.  **Tracking Aduan:** Warga bisa mengecek status aduan (Menunggu, Diproses, Selesai) menggunakan Tracking ID tersebut di portal pencarian tanpa harus login.

---

## 3. Skema Database (MySQL)

Gunakan tipe data standar MySQL melalui Laravel Migrations.

### A. Tabel `users` (Bawaan Laravel)
Hanya digunakan untuk login akun Admin (Ketua RT / Pengurus).
*   `id`, `name`, `email`, `password`, `remember_token`, `timestamps`.

### B. Tabel `penduduk`
Menyimpan data master warga RT.
*   `id` (BIGINT UNSIGNED, Primary Key)
*   `nama_lengkap` (VARCHAR 100)
*   `status_warga` (ENUM: 'Lokal', 'Pendatang')
*   `blok_rumah` (VARCHAR 20) -> *Pembeda untuk nama kembar.*
*   `no_hp` (VARCHAR 20, Nullable)
*   `timestamps`

### C. Tabel `keuangan`
Mencatat arus kas RT.
*   `id` (BIGINT UNSIGNED, Primary Key)
*   `jenis_transaksi` (ENUM: 'Masuk', 'Keluar')
*   `kategori` (VARCHAR 50) -> *Misal: 'Iuran Bulanan', 'Perbaikan Jalan'*
*   `nominal` (DECIMAL(12,2)) -> *Presisi akurat untuk uang.*
*   `keterangan` (TEXT, Nullable)
*   `tanggal_transaksi` (DATE)
*   `user_id` (BIGINT UNSIGNED, FK ke `users.id` - Admin pencatat)
*   `timestamps`

### D. Tabel `pengaduan`
Menyimpan data laporan pengaduan warga.
*   `id` (BIGINT UNSIGNED, Primary Key)
*   `tracking_id` (VARCHAR 20, Unique, Index) -> *Resi pelacakan warga.*
*   `penduduk_id` (BIGINT UNSIGNED, FK ke `penduduk.id`)
*   `judul_laporan` (VARCHAR 150)
*   `deskripsi` (TEXT)
*   `foto_bukti_path` (VARCHAR 255) -> *Path file: `complaints/namafile.jpg`*
*   `status` (ENUM: 'Menunggu', 'Diproses', 'Selesai', 'Ditolak') -> *Default: 'Menunggu', beri Index.*
*   `tanggapan_admin` (TEXT, Nullable)
*   `timestamps`

---

## 4. Application Architecture & Best Practices

1.  **Form Requests (Validation):** Ekstrak validasi dari Controller ke dalam `FormRequest` terpisah.
2.  **Service Classes:** Pindahkan logika kompleks (misal: *generate Tracking ID* dan *upload* foto) ke Service Class (`app/Services/PengaduanService.php`).
3.  **Eloquent API Resources:** Gunakan ini untuk me-*return* data dari Controller ke Inertia agar tidak mengekspos seluruh isi baris database.
4.  **Debounce API:** Gunakan fungsi *debounce* (~300ms) di Vue pada fitur Autocomplete Nama Warga agar tidak membebani database MySQL.

---

## 5. Implementasi Persistent Layout (TailAdmin x Inertia)

Agar SPA terasa sangat cepat (tanpa kedipan/re-render di Sidebar dan Header saat ganti halaman), gunakan fitur Persistent Layout Inertia.

### A. Buat Layout Utama (`resources/js/Layouts/AdminLayout.vue`)

```vue
<script setup>
import { ref } from 'vue';
import Sidebar from '@/Components/Sidebar.vue';
import Header from '@/Components/Header.vue';

const sidebarOpen = ref(false);
</script>

<template>
    <div class="flex h-screen overflow-hidden bg-gray-100">
        <Sidebar :sidebarOpen="sidebarOpen" @close-sidebar="sidebarOpen = false" />
        <div class="relative flex flex-col flex-1 overflow-x-hidden overflow-y-auto">
            <Header :sidebarOpen="sidebarOpen" @toggle-sidebar="sidebarOpen = !sidebarOpen" />
            <main class="w-full max-w-screen-2xl p-4 mx-auto md:p-6 2xl:p-10">
                <slot /> 
            </main>
        </div>
    </div>
</template>
```

### B. Konfigurasi Entry Point (`resources/js/app.js`)

Atur default layout secara global sehingga tidak perlu memanggilnya di setiap file halaman.

```javascript
import './bootstrap';
import '../css/app.css';

import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import AdminLayout from './Layouts/AdminLayout.vue'; 

createInertiaApp({
    title: (title) => `${title} - Sistem Warga`,
    resolve: (name) => {
        const page = resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue')
        );

        page.then((module) => {
            // SET PERSISTENT LAYOUT
            if (module.default.layout === undefined) {
                module.default.layout = AdminLayout;
            }
        });

        return page;
    },
    setup({ el, App, props, plugin }) {
        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el);
    },
    progress: { color: '#4B5563' },
});
```

### C. Contoh Halaman Inertia (`resources/js/Pages/Penduduk/Index.vue`)

Langsung buat komponen UI, Inertia otomatis membungkusnya dalam `AdminLayout`.

```vue
<script setup>
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    penduduk: Array,
});
</script>

<template>
    <Head title="Data Penduduk" />

    <div class="rounded-sm border border-stroke bg-white px-5 pt-6 pb-2.5 shadow-default sm:px-7.5 xl:pb-1">
        <div class="max-w-full overflow-x-auto">
            <h4 class="mb-6 text-xl font-semibold text-black">Daftar Penduduk RT</h4>
            <table class="w-full table-auto">
                <thead>
                    <tr class="bg-gray-2 text-left">
                        <th class="min-w-[150px] py-4 px-4 font-medium text-black">Nama Lengkap</th>
                        <th class="min-w-[120px] py-4 px-4 font-medium text-black">Blok Rumah</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="orang in penduduk" :key="orang.id">
                        <td class="border-b border-[#eee] py-5 px-4">{{ orang.nama_lengkap }}</td>
                        <td class="border-b border-[#eee] py-5 px-4">{{ orang.blok_rumah }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
```