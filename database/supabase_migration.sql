-- ==============================================================================
-- GRIA BY TRIASCEND - SUPABASE (POSTGRESQL) FULL MIGRATION & SEED SCRIPT
-- ==============================================================================
-- Petunjuk:
-- 1. Buka Supabase Dashboard -> Masuk ke Project Anda -> Buka menu "SQL Editor" (ikon terminal di kiri)
-- 2. Klik "New query", salin (paste) seluruh isi file ini, lalu klik "Run" (atau Ctrl+Enter).
-- 3. Seluruh tabel, relasi, indeks, dan data awal akun akan langsung siap digunakan!
-- ==============================================================================

-- 1. TABEL MIGRATIONS (Sinkronisasi dengan Laravel Artisan)
CREATE TABLE IF NOT EXISTS migrations (
    id SERIAL PRIMARY KEY,
    migration VARCHAR(255) NOT NULL,
    batch INT NOT NULL
);

INSERT INTO migrations (migration, batch) VALUES
('0001_01_01_000000_create_users_table', 1),
('0001_01_01_000001_create_cache_table', 1),
('0001_01_01_000002_create_jobs_table', 1),
('2026_11_08_000001_create_penduduk_table', 1),
('2026_11_08_000002_create_keuangan_table', 1),
('2026_11_08_000003_create_pengaduan_table', 1),
('2026_11_08_000004_add_jabatan_and_no_hp_to_users_table', 1),
('2026_11_10_152323_rename_blok_rumah_to_alamat_rumah_in_penduduk_table', 1),
('2026_11_10_160000_create_system_modules_table', 1),
('2026_11_10_170000_create_tarif_iuran_table', 1),
('2026_11_10_170001_create_iuran_warga_table', 1),
('2026_11_11_175506_add_created_by_and_rt_to_users_table', 1),
('2026_11_11_180000_upgrade_penduduk_census_and_status_warga', 1),
('2026_11_12_000001_add_role_and_permissions_to_users_table', 1),
('2026_11_12_064610_create_rts_table', 1),
('2026_11_12_064707_add_rt_id_to_operational_tables', 1),
('2026_11_12_085938_add_modules_to_rts_table', 1)
ON CONFLICT DO NOTHING;

-- 2. TABEL RTS (Master Data Unit RT / Multi-Tenancy)
CREATE TABLE IF NOT EXISTS rts (
    id BIGSERIAL PRIMARY KEY,
    nama_rt VARCHAR(50) DEFAULT 'RT 14',
    nomor_rt VARCHAR(10) DEFAULT '14',
    nomor_rw VARCHAR(10) DEFAULT '08',
    nama_lingkungan VARCHAR(100) DEFAULT 'Lingkungan RT 14',
    kelurahan VARCHAR(100),
    kecamatan VARCHAR(100),
    kabupaten_kota VARCHAR(100),
    provinsi VARCHAR(100),
    slug VARCHAR(50) UNIQUE NOT NULL,
    logo VARCHAR(255),
    modules JSONB DEFAULT '{"penduduk":true,"iuran":true,"keuangan":true,"pengaduan":true,"laporan":true,"pengurus":true}',
    status_aktif BOOLEAN DEFAULT TRUE,
    keterangan TEXT,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS rts_slug_idx ON rts (slug);

-- 3. TABEL USERS (Pengurus, Ketua RT, Bendahara, Super Admin)
CREATE TABLE IF NOT EXISTS users (
    id BIGSERIAL PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    email_verified_at TIMESTAMP(0) WITHOUT TIME ZONE,
    password VARCHAR(255) NOT NULL,
    remember_token VARCHAR(100),
    jabatan VARCHAR(50) DEFAULT 'Pengurus RT',
    role VARCHAR(30) DEFAULT 'admin',
    created_by BIGINT REFERENCES users(id) ON DELETE SET NULL,
    rt VARCHAR(10) DEFAULT '14',
    rt_id BIGINT REFERENCES rts(id) ON DELETE SET NULL,
    permissions JSONB,
    no_hp VARCHAR(20),
    created_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS users_rt_id_idx ON users (rt_id);

-- 4. TABEL AUTENTIKASI, SESSION & CACHE LARAVEL
CREATE TABLE IF NOT EXISTS password_reset_tokens (
    email VARCHAR(255) PRIMARY KEY,
    token VARCHAR(255) NOT NULL,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE
);

CREATE TABLE IF NOT EXISTS sessions (
    id VARCHAR(255) PRIMARY KEY,
    user_id BIGINT REFERENCES users(id) ON DELETE CASCADE,
    ip_address VARCHAR(45),
    user_agent TEXT,
    payload TEXT NOT NULL,
    last_activity INT NOT NULL
);
CREATE INDEX IF NOT EXISTS sessions_user_id_idx ON sessions (user_id);
CREATE INDEX IF NOT EXISTS sessions_last_activity_idx ON sessions (last_activity);

CREATE TABLE IF NOT EXISTS cache (
    key VARCHAR(255) PRIMARY KEY,
    value TEXT NOT NULL,
    expiration BIGINT NOT NULL
);
CREATE INDEX IF NOT EXISTS cache_expiration_idx ON cache (expiration);

CREATE TABLE IF NOT EXISTS cache_locks (
    key VARCHAR(255) PRIMARY KEY,
    owner VARCHAR(255) NOT NULL,
    expiration BIGINT NOT NULL
);
CREATE INDEX IF NOT EXISTS cache_locks_expiration_idx ON cache_locks (expiration);

-- 5. TABEL QUEUE / JOBS LARAVEL
CREATE TABLE IF NOT EXISTS jobs (
    id BIGSERIAL PRIMARY KEY,
    queue VARCHAR(255) NOT NULL,
    payload TEXT NOT NULL,
    attempts SMALLINT NOT NULL,
    reserved_at INT,
    available_at INT NOT NULL,
    created_at INT NOT NULL
);
CREATE INDEX IF NOT EXISTS jobs_queue_idx ON jobs (queue);

CREATE TABLE IF NOT EXISTS job_batches (
    id VARCHAR(255) PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    total_jobs INT NOT NULL,
    pending_jobs INT NOT NULL,
    failed_jobs INT NOT NULL,
    failed_job_ids TEXT NOT NULL,
    options TEXT,
    cancelled_at INT,
    created_at INT NOT NULL,
    finished_at INT
);

CREATE TABLE IF NOT EXISTS failed_jobs (
    id BIGSERIAL PRIMARY KEY,
    uuid VARCHAR(255) UNIQUE NOT NULL,
    connection TEXT NOT NULL,
    queue TEXT NOT NULL,
    payload TEXT NOT NULL,
    exception TEXT NOT NULL,
    failed_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS failed_jobs_conn_queue_failed_idx ON failed_jobs (connection, queue, failed_at);

-- 6. TABEL SYSTEM_MODULES (Feature Flags Modul Global)
CREATE TABLE IF NOT EXISTS system_modules (
    id BIGSERIAL PRIMARY KEY,
    key VARCHAR(50) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    category VARCHAR(50) DEFAULT 'general',
    is_active BOOLEAN DEFAULT TRUE,
    is_enabled BOOLEAN DEFAULT TRUE,
    is_core BOOLEAN DEFAULT FALSE,
    icon VARCHAR(50) DEFAULT 'cube',
    "order" INTEGER DEFAULT 0,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- 7. TABEL PENDUDUK (Data Sensus & Administrasi Warga)
CREATE TABLE IF NOT EXISTS penduduk (
    id BIGSERIAL PRIMARY KEY,
    rt_id BIGINT REFERENCES rts(id) ON DELETE CASCADE,
    nik VARCHAR(16) UNIQUE,
    no_kk VARCHAR(16),
    nama_lengkap VARCHAR(100) NOT NULL,
    tempat_lahir VARCHAR(50),
    tanggal_lahir DATE,
    jenis_kelamin VARCHAR(20),
    agama VARCHAR(30),
    status_perkawinan VARCHAR(30),
    pekerjaan VARCHAR(100),
    hubungan_keluarga VARCHAR(50),
    status_warga VARCHAR(30) DEFAULT 'Tetap',
    alamat_ktp VARCHAR(255),
    alamat_domisili VARCHAR(255),
    alamat_rumah VARCHAR(255) NOT NULL,
    no_hp VARCHAR(20),
    foto_ktp VARCHAR(255),
    created_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS penduduk_nama_lengkap_idx ON penduduk (nama_lengkap);
CREATE INDEX IF NOT EXISTS penduduk_rt_id_idx ON penduduk (rt_id);

-- 8. TABEL KEUANGAN (Buku Kas Masuk / Keluar)
CREATE TABLE IF NOT EXISTS keuangan (
    id BIGSERIAL PRIMARY KEY,
    rt_id BIGINT REFERENCES rts(id) ON DELETE CASCADE,
    jenis_transaksi VARCHAR(20) NOT NULL,
    kategori VARCHAR(50) NOT NULL,
    nominal NUMERIC(12, 2) NOT NULL,
    keterangan TEXT,
    tanggal_transaksi DATE NOT NULL,
    user_id BIGINT REFERENCES users(id) ON DELETE CASCADE,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS keuangan_rt_id_idx ON keuangan (rt_id);

-- 9. TABEL TARIF_IURAN (Master Kategori Iuran Warga)
CREATE TABLE IF NOT EXISTS tarif_iuran (
    id BIGSERIAL PRIMARY KEY,
    rt_id BIGINT REFERENCES rts(id) ON DELETE CASCADE,
    nama_tarif VARCHAR(100) NOT NULL,
    nominal NUMERIC(12, 2) NOT NULL,
    target_warga VARCHAR(30) DEFAULT 'Semua',
    keterangan TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS tarif_iuran_rt_id_idx ON tarif_iuran (rt_id);

-- 10. TABEL IURAN_WARGA (Matriks Tagihan & Pembayaran Bulanan)
CREATE TABLE IF NOT EXISTS iuran_warga (
    id BIGSERIAL PRIMARY KEY,
    rt_id BIGINT REFERENCES rts(id) ON DELETE CASCADE,
    penduduk_id BIGINT NOT NULL REFERENCES penduduk(id) ON DELETE CASCADE,
    tarif_iuran_id BIGINT NOT NULL REFERENCES tarif_iuran(id) ON DELETE CASCADE,
    bulan SMALLINT NOT NULL,
    tahun SMALLINT NOT NULL,
    nominal NUMERIC(12, 2) NOT NULL,
    status VARCHAR(20) DEFAULT 'Belum Lunas',
    metode_pembayaran VARCHAR(20),
    tanggal_bayar DATE,
    nomor_kwitansi VARCHAR(50),
    catatan TEXT,
    user_id BIGINT REFERENCES users(id) ON DELETE SET NULL,
    keuangan_id BIGINT REFERENCES keuangan(id) ON DELETE SET NULL,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_iuran_warga_billing UNIQUE (penduduk_id, bulan, tahun)
);
CREATE INDEX IF NOT EXISTS iuran_warga_tahun_bulan_status_idx ON iuran_warga (tahun, bulan, status);
CREATE INDEX IF NOT EXISTS iuran_warga_rt_id_idx ON iuran_warga (rt_id);
CREATE INDEX IF NOT EXISTS iuran_warga_nomor_kwitansi_idx ON iuran_warga (nomor_kwitansi);

-- 11. TABEL PENGADUAN (Layanan Aduan & Pelacakan Resi Warga)
CREATE TABLE IF NOT EXISTS pengaduan (
    id BIGSERIAL PRIMARY KEY,
    rt_id BIGINT REFERENCES rts(id) ON DELETE CASCADE,
    tracking_id VARCHAR(20) UNIQUE NOT NULL,
    penduduk_id BIGINT NOT NULL REFERENCES penduduk(id) ON DELETE CASCADE,
    judul_laporan VARCHAR(150) NOT NULL,
    deskripsi TEXT NOT NULL,
    foto_bukti_path VARCHAR(255) NOT NULL,
    status VARCHAR(20) DEFAULT 'Menunggu',
    tanggapan_admin TEXT,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS pengaduan_tracking_id_idx ON pengaduan (tracking_id);
CREATE INDEX IF NOT EXISTS pengaduan_status_idx ON pengaduan (status);
CREATE INDEX IF NOT EXISTS pengaduan_rt_id_idx ON pengaduan (rt_id);

-- ==============================================================================
-- 12. DATA AWAL (SEED DATA & AKUN DEFAULT)
-- ==============================================================================

-- A. Unit RT Utama (RT 14)
INSERT INTO rts (id, nama_rt, nomor_rt, nomor_rw, nama_lingkungan, kelurahan, kecamatan, kabupaten_kota, provinsi, slug, status_aktif, modules, created_at, updated_at)
VALUES (
    1,
    'RT 14',
    '14',
    '08',
    'Lingkungan RT 14',
    'Pasir Angin',
    'Cileungsi',
    'Kab. Bogor',
    'Jawa Barat',
    'rt14',
    TRUE,
    '{"penduduk": true, "iuran": true, "keuangan": true, "pengaduan": true, "laporan": true, "pengurus": true}',
    NOW(),
    NOW()
)
ON CONFLICT (slug) DO UPDATE SET
    nama_rt = EXCLUDED.nama_rt,
    status_aktif = EXCLUDED.status_aktif;

-- B. Akun Pengguna Default (Password semua akun: "password")
-- Catatan: Hash bcrypt '$2y$10$JhDExj.7SEmcrgrLKIPtlOKzQXgwpXRvv95zCpQeHzCEtFYlsW0KG' adalah teks 'password'
INSERT INTO users (id, name, email, password, jabatan, role, rt_id, rt, permissions, no_hp, email_verified_at, created_at, updated_at)
VALUES 
(
    1,
    'Super Admin Platform',
    'superadmin@gria14.local',
    '$2y$10$JhDExj.7SEmcrgrLKIPtlOKzQXgwpXRvv95zCpQeHzCEtFYlsW0KG',
    'Super Admin',
    'super_admin',
    NULL,
    NULL,
    '["penduduk", "iuran", "keuangan", "pengaduan", "laporan", "pengurus", "modul"]',
    '081112223334',
    NOW(),
    NOW(),
    NOW()
),
(
    2,
    'Bambang Irawan (Ketua RT 14)',
    'admin@rt.local',
    '$2y$10$JhDExj.7SEmcrgrLKIPtlOKzQXgwpXRvv95zCpQeHzCEtFYlsW0KG',
    'Ketua RT',
    'admin',
    1,
    '14',
    '["penduduk", "iuran", "keuangan", "pengaduan", "laporan", "pengurus"]',
    '081234567890',
    NOW(),
    NOW(),
    NOW()
),
(
    3,
    'Siti Nurhaliza (Bendahara RT 14)',
    'bendahara@gria14.local',
    '$2y$10$JhDExj.7SEmcrgrLKIPtlOKzQXgwpXRvv95zCpQeHzCEtFYlsW0KG',
    'Bendahara',
    'admin',
    1,
    '14',
    '["iuran", "keuangan", "laporan"]',
    '081298765432',
    NOW(),
    NOW(),
    NOW()
)
ON CONFLICT (email) DO UPDATE SET
    name = EXCLUDED.name,
    password = EXCLUDED.password,
    role = EXCLUDED.role;

UPDATE users SET created_by = 2 WHERE id = 3;

-- C. Modul Sistem (System Modules)
INSERT INTO system_modules (key, name, description, category, is_active, is_enabled, is_core, icon, "order", created_at, updated_at)
VALUES 
('penduduk', 'Data Penduduk', 'Pencatatan data warga dan sensus RT', 'core', TRUE, TRUE, TRUE, 'users', 1, NOW(), NOW()),
('pengurus', 'Kelola Pengurus RT', 'Manajemen hak akses staf kepengurusan RT', 'core', TRUE, TRUE, TRUE, 'user-group', 2, NOW(), NOW()),
('keuangan', 'Kas Keuangan RT', 'Pencatatan arus kas masuk dan kas keluar RT', 'keuangan', TRUE, TRUE, FALSE, 'banknotes', 3, NOW(), NOW()),
('pengaduan', 'Pengaduan Warga', 'Layanan pelaporan aduan dan fasilitas lacak resi', 'pelayanan', TRUE, TRUE, FALSE, 'inbox-stack', 4, NOW(), NOW()),
('iuran', 'Iuran Warga', 'Pencatatan tagihan dan pembayaran iuran bulanan', 'keuangan', TRUE, TRUE, FALSE, 'receipt', 5, NOW(), NOW()),
('laporan', 'Laporan & Ekspor', 'Ekspor CSV dan cetak laporan pertanggungjawaban', 'administrasi', TRUE, TRUE, FALSE, 'document-arrow-down', 6, NOW(), NOW())
ON CONFLICT (key) DO UPDATE SET
    name = EXCLUDED.name,
    description = EXCLUDED.description,
    is_active = EXCLUDED.is_active,
    icon = EXCLUDED.icon,
    "order" = EXCLUDED."order";

-- D. Tarif Iuran Default
INSERT INTO tarif_iuran (id, rt_id, nama_tarif, nominal, target_warga, keterangan, is_active, created_at, updated_at)
VALUES
(1, 1, 'Iuran Warga Tetap', 50000.00, 'Tetap', 'Iuran bulanan warga tetap (kebersihan, sampah, keamanan, dan kas RT)', TRUE, NOW(), NOW()),
(2, 1, 'Iuran Warga Pendatang / Kontrak', 60000.00, 'Pendatang', 'Iuran bulanan warga pendatang / pengontrak', TRUE, NOW(), NOW()),
(3, 1, 'Iuran Usaha / Toko', 100000.00, 'Khusus', 'Iuran bulanan untuk rumah yang memiliki usaha/warung/toko', TRUE, NOW(), NOW())
ON CONFLICT (id) DO NOTHING;

-- E. Data Sampel Warga (Penduduk RT 14)
INSERT INTO penduduk (id, rt_id, nik, no_kk, nama_lengkap, tempat_lahir, tanggal_lahir, jenis_kelamin, agama, status_perkawinan, pekerjaan, hubungan_keluarga, status_warga, alamat_domisili, alamat_ktp, alamat_rumah, no_hp, created_at, updated_at)
VALUES
(1, 1, '3201021205850001', '3201022001100001', 'Budi Santoso', 'Bogor', '1985-05-12', 'Laki-laki', 'Islam', 'Kawin', 'Karyawan Swasta', 'Kepala Keluarga', 'Tetap', 'Blok A1 No 05 RT 14', 'Blok A1 No 05 RT 14', 'Blok A1 No 05', '081234567890', NOW(), NOW()),
(2, 1, '3201024508880002', '3201022001100001', 'Siti Aminah', 'Jakarta', '1988-08-15', 'Perempuan', 'Islam', 'Kawin', 'Ibu Rumah Tangga', 'Istri', 'Tetap', 'Blok A1 No 05 RT 14', 'Blok A1 No 05 RT 14', 'Blok A1 No 05', '081298765432', NOW(), NOW()),
(3, 1, '3201022001900003', '3201021503150002', 'Agus Setiawan', 'Bandung', '1990-01-20', 'Laki-laki', 'Islam', 'Kawin', 'Wiraswasta', 'Kepala Keluarga', 'Tetap', 'Blok A2 No 08 RT 14', 'Blok A2 No 08 RT 14', 'Blok A2 No 08', '081345678901', NOW(), NOW()),
(4, 1, '3201021407780004', '3201021008050004', 'Ahmad Hidayat', 'Surabaya', '1978-07-14', 'Laki-laki', 'Islam', 'Kawin', 'Guru / Dosen', 'Kepala Keluarga', 'Tetap', 'Blok B1 No 07 RT 14', 'Blok B1 No 07 RT 14', 'Blok B1 No 07', '081122334455', NOW(), NOW()),
(5, 1, '3515086011950005', '3515082409200005', 'Dewi Lestari', 'Sidoarjo', '1995-11-20', 'Perempuan', 'Islam', 'Belum Kawin', 'Perawat', 'Kepala Keluarga', 'Pendatang', 'Blok B2 No 10 RT 14 (Kost)', 'Jl. Pahlawan No. 18 RT 02/RW 04, Sidoarjo', 'Blok B2 No 10', '081988776655', NOW(), NOW()),
(6, 1, '3201021703820006', '3201021406080006', 'Eko Prasetyo', 'Solo', '1982-03-17', 'Laki-laki', 'Islam', 'Kawin', 'PNS', 'Kepala Keluarga', 'Tetap', 'Blok C1 No 02 RT 14', 'Blok C1 No 02 RT 14', 'Blok C1 No 02', '081544332211', NOW(), NOW()),
(7, 1, '3201022512800007', '3201020112060007', 'Hendra Setiawan', 'Jakarta', '1980-12-25', 'Laki-laki', 'Kristen', 'Kawin', 'Arsitek', 'Kepala Keluarga', 'Tetap', 'Blok C2 No 09 RT 14', 'Blok C2 No 09 RT 14', 'Blok C2 No 09', '081766554433', NOW(), NOW()),
(8, 1, '3201024409890008', '3201020112060007', 'Rina Kartika', 'Bandung', '1989-09-04', 'Perempuan', 'Kristen', 'Kawin', 'Ibu Rumah Tangga', 'Istri', 'Tetap', 'Blok C2 No 09 RT 14', 'Blok C2 No 09 RT 14', 'Blok C2 No 09', '081877665544', NOW(), NOW()),
(9, 1, '3171051101930009', '3171051904190009', 'Surya Saputra', 'Jakarta', '1993-01-11', 'Laki-laki', 'Islam', 'Belum Kawin', 'Teknisi IT', 'Kepala Keluarga', 'Pendatang', 'Blok D1 No 04 RT 14', 'Jl. Tebet Barat Dalam No. 12 RT 04/RW 02, Jakarta Selatan', 'Blok D1 No 04', '081900112233', NOW(), NOW()),
(10, 1, '3201026002750010', '3201020505980010', 'Sri Wahyuni', 'Sukabumi', '1975-02-20', 'Perempuan', 'Islam', 'Cerai Mati', 'Pedagang', 'Kepala Keluarga', 'Tetap', 'Blok D2 No 01 RT 14', 'Blok D2 No 01 RT 14', 'Blok D2 No 01', '081233445566', NOW(), NOW())
ON CONFLICT (nik) DO NOTHING;

-- F. Saldo Awal Kas RT (Keuangan)
INSERT INTO keuangan (id, rt_id, jenis_transaksi, kategori, nominal, keterangan, tanggal_transaksi, user_id, created_at, updated_at)
VALUES 
(1, 1, 'Masuk', 'Saldo Awal', 5000000.00, 'Saldo kas awal periode RT 14', CURRENT_DATE, 2, NOW(), NOW())
ON CONFLICT (id) DO NOTHING;

-- G. Tagihan Iuran Awal (Januari 2026 - Lunas untuk sebagian warga)
INSERT INTO iuran_warga (rt_id, penduduk_id, tarif_iuran_id, bulan, tahun, nominal, status, metode_pembayaran, tanggal_bayar, nomor_kwitansi, user_id, keuangan_id, created_at, updated_at)
VALUES
(1, 1, 1, 1, 2026, 50000.00, 'Lunas', 'Tunai', CURRENT_DATE, 'KW-202601-0001', 3, 1, NOW(), NOW()),
(1, 2, 1, 1, 2026, 50000.00, 'Lunas', 'Tunai', CURRENT_DATE, 'KW-202601-0002', 3, 1, NOW(), NOW()),
(1, 3, 1, 1, 2026, 50000.00, 'Belum Lunas', NULL, NULL, NULL, NULL, NULL, NOW(), NOW()),
(1, 4, 1, 1, 2026, 50000.00, 'Belum Lunas', NULL, NULL, NULL, NULL, NULL, NOW(), NOW()),
(1, 5, 2, 1, 2026, 60000.00, 'Belum Lunas', NULL, NULL, NULL, NULL, NULL, NOW(), NOW())
ON CONFLICT (penduduk_id, bulan, tahun) DO NOTHING;

-- H. Sampel Aduan Warga
INSERT INTO pengaduan (rt_id, tracking_id, penduduk_id, judul_laporan, deskripsi, foto_bukti_path, status, tanggapan_admin, created_at, updated_at)
VALUES
(1, 'RT-2611-ABCD', 4, 'Lampu Jalan Blok B Padam', 'Lampu penerangan jalan di depan Blok B1 No 07 padam sejak kemarin malam.', 'complaints/sample.jpg', 'Diproses', 'Petugas keamanan dan teknisi lingkungan sudah dijadwalkan untuk perbaikan sore ini.', NOW(), NOW())
ON CONFLICT (tracking_id) DO NOTHING;

-- ==============================================================================
-- 13. SINKRONISASI SEQUENCE SERIAL (Mencegah Duplicate ID di Masa Depan)
-- ==============================================================================
SELECT setval('rts_id_seq', (SELECT COALESCE(MAX(id), 1) FROM rts));
SELECT setval('users_id_seq', (SELECT COALESCE(MAX(id), 1) FROM users));
SELECT setval('system_modules_id_seq', (SELECT COALESCE(MAX(id), 1) FROM system_modules));
SELECT setval('tarif_iuran_id_seq', (SELECT COALESCE(MAX(id), 1) FROM tarif_iuran));
SELECT setval('penduduk_id_seq', (SELECT COALESCE(MAX(id), 1) FROM penduduk));
SELECT setval('keuangan_id_seq', (SELECT COALESCE(MAX(id), 1) FROM keuangan));
SELECT setval('iuran_warga_id_seq', (SELECT COALESCE(MAX(id), 1) FROM iuran_warga));
SELECT setval('pengaduan_id_seq', (SELECT COALESCE(MAX(id), 1) FROM pengaduan));

-- SELESAI: Database Supabase siap digunakan untuk Gria by Triascend!
