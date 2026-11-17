-- ==============================================================================
-- SISTEM INFORMASI RT (GRIA BY TRIASCEND) - UNIFIED SUPABASE MIGRATION
-- Versi: 2.1 (Schema Terpadu: Aligned Android Citizen App & Web Multi-RT)
-- Catatan Revisi:
--  1. Menghapus nomor_rt & nomor_rw (sudah diwakili oleh nama_rt & nama_rw).
--  2. Menghapus nama_lingkungan (hierarki wilayah: kelurahan, kecamatan, kota, provinsi).
--  3. Standarisasi kolom 'kota' (menghapus duplikasi kabupaten_kota).
-- ==============================================================================

-- 1. TABEL RTS (Master Data Unit RT / Multi-Tenancy)
CREATE TABLE IF NOT EXISTS rts (
    id BIGSERIAL PRIMARY KEY,
    nama_rt VARCHAR(50) DEFAULT 'RT 14',
    nama_rw VARCHAR(50) DEFAULT 'RW 03',
    kelurahan VARCHAR(100) DEFAULT 'Terban',
    kecamatan VARCHAR(100) DEFAULT 'Gondokusuman',
    kota VARCHAR(100) DEFAULT 'Kota Yogyakarta',
    provinsi VARCHAR(100) DEFAULT 'D.I. Yogyakarta',
    kode_pos VARCHAR(20) DEFAULT '55223',
    nama_ketua_rt VARCHAR(100),
    no_hp_ketua_rt VARCHAR(30),
    created_at TIMESTAMPTZ DEFAULT NOW(),
    updated_at TIMESTAMPTZ DEFAULT NOW()
);

-- Penyesuaian Kolom Tambahan RTS untuk Web Multi-RT Platform
ALTER TABLE rts ADD COLUMN IF NOT EXISTS slug VARCHAR(50);
ALTER TABLE rts ADD COLUMN IF NOT EXISTS logo VARCHAR(255);
ALTER TABLE rts ADD COLUMN IF NOT EXISTS modules JSONB DEFAULT '{"iuran": true, "laporan": true, "keuangan": true, "penduduk": true, "pengurus": true, "pengaduan": true}'::jsonb;
ALTER TABLE rts ADD COLUMN IF NOT EXISTS status_aktif BOOLEAN DEFAULT TRUE;
ALTER TABLE rts ADD COLUMN IF NOT EXISTS keterangan TEXT;

-- Hapus Kolom Redundan Sesuai Revisi Terbaru
ALTER TABLE rts DROP COLUMN IF EXISTS nomor_rt;
ALTER TABLE rts DROP COLUMN IF EXISTS nomor_rw;
ALTER TABLE rts DROP COLUMN IF EXISTS nama_lingkungan;
ALTER TABLE rts DROP COLUMN IF EXISTS kabupaten_kota;

-- Inisialisasi slug dan status_aktif default untuk RT id 1
UPDATE rts SET 
    slug = COALESCE(slug, 'rt14'),
    status_aktif = COALESCE(status_aktif, TRUE)
WHERE id = 1;

CREATE UNIQUE INDEX IF NOT EXISTS rts_slug_unique ON rts(slug);


-- 2. TABEL PENDUDUK (Data Sensus & Administrasi Warga)
CREATE TABLE IF NOT EXISTS penduduk (
    id BIGSERIAL PRIMARY KEY,
    rt_id BIGINT REFERENCES rts(id) ON DELETE CASCADE,
    nik TEXT UNIQUE,
    no_kk TEXT,
    nama_lengkap VARCHAR(100) NOT NULL,
    jenis_kelamin VARCHAR(20) NOT NULL,
    tempat_lahir VARCHAR(100),
    tanggal_lahir DATE,
    agama VARCHAR(50) DEFAULT 'Islam',
    status_perkawinan VARCHAR(50) DEFAULT 'Belum Kawin',
    pekerjaan VARCHAR(100),
    pendidikan_terakhir VARCHAR(50),
    golongan_darah VARCHAR(5),
    hubungan_keluarga VARCHAR(50) DEFAULT 'Kepala Keluarga',
    status_warga VARCHAR(50) DEFAULT 'Tetap',
    alamat_ktp TEXT,
    alamat_domisili TEXT NOT NULL,
    blok_rumah VARCHAR(50),
    no_hp TEXT,
    nama_pemilik_hunian VARCHAR(100),
    no_hp_pemilik TEXT,
    tanggal_mulai_menetap DATE,
    alasan_menetap VARCHAR(50) DEFAULT 'Bekerja',
    status_aktif VARCHAR(20) DEFAULT 'Aktif',
    catatan TEXT,
    foto_ktp TEXT,
    foto_kk TEXT,
    created_at TIMESTAMPTZ DEFAULT NOW(),
    updated_at TIMESTAMPTZ DEFAULT NOW()
);

-- Penyesuaian Kolom Tambahan PENDUDUK untuk Web Platform
ALTER TABLE penduduk ADD COLUMN IF NOT EXISTS alamat_rumah VARCHAR(255);
UPDATE penduduk SET alamat_rumah = alamat_domisili WHERE alamat_rumah IS NULL;

CREATE INDEX IF NOT EXISTS idx_penduduk_rt_id ON penduduk(rt_id);
CREATE INDEX IF NOT EXISTS idx_penduduk_status_warga ON penduduk(status_warga);
CREATE INDEX IF NOT EXISTS idx_penduduk_blok_rumah ON penduduk(blok_rumah);


-- 3. TABEL USERS (Pengguna & Manajemen Akses Pengurus RT)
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
    permissions JSONB DEFAULT '["penduduk","iuran","keuangan","pengaduan","laporan","pengurus"]'::jsonb,
    no_hp VARCHAR(20),
    created_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_users_rt_id ON users(rt_id);


-- 4. TABEL SYSTEM_MODULES (Katalog & Lisensi Modul Platform)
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


-- 5. TABEL TARIF_IURAN (Katalog Tarif Iuran per RT)
CREATE TABLE IF NOT EXISTS tarif_iuran (
    id BIGSERIAL PRIMARY KEY,
    rt_id BIGINT REFERENCES rts(id) ON DELETE CASCADE,
    nama_tarif VARCHAR(100) NOT NULL,
    nominal NUMERIC(12, 2) NOT NULL,
    target_warga VARCHAR(50) DEFAULT 'Semua',
    keterangan TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_tarif_iuran_rt_id ON tarif_iuran(rt_id);


-- 6. TABEL IURAN_WARGA (Pencatatan Pembayaran Iuran)
CREATE TABLE IF NOT EXISTS iuran_warga (
    id BIGSERIAL PRIMARY KEY,
    rt_id BIGINT REFERENCES rts(id) ON DELETE CASCADE,
    penduduk_id BIGINT REFERENCES penduduk(id) ON DELETE CASCADE,
    tarif_id BIGINT REFERENCES tarif_iuran(id) ON DELETE SET NULL,
    nomor_kk VARCHAR(16),
    blok_rumah VARCHAR(20),
    nama_warga VARCHAR(100),
    periode_bulan INT NOT NULL,
    periode_tahun INT NOT NULL,
    nominal NUMERIC(12, 2) NOT NULL,
    status VARCHAR(20) DEFAULT 'Lunas',
    tanggal_bayar DATE,
    metode_pembayaran VARCHAR(30) DEFAULT 'Tunai',
    nomor_kwitansi VARCHAR(50) UNIQUE,
    catatan TEXT,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_iuran_warga_rt_id ON iuran_warga(rt_id);
CREATE INDEX IF NOT EXISTS idx_iuran_warga_periode ON iuran_warga(periode_tahun, periode_bulan);


-- 7. TABEL KEUANGAN (Buku Kas & Transaksi Masuk/Keluar RT)
CREATE TABLE IF NOT EXISTS keuangan (
    id BIGSERIAL PRIMARY KEY,
    rt_id BIGINT REFERENCES rts(id) ON DELETE CASCADE,
    iuran_id BIGINT REFERENCES iuran_warga(id) ON DELETE SET NULL,
    jenis_transaksi VARCHAR(10) NOT NULL CHECK (jenis_transaksi IN ('Masuk', 'Keluar')),
    kategori VARCHAR(50) NOT NULL,
    nominal NUMERIC(12, 2) NOT NULL,
    keterangan TEXT NOT NULL,
    tanggal_transaksi DATE NOT NULL,
    bukti_transaksi VARCHAR(255),
    created_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_keuangan_rt_id ON keuangan(rt_id);
CREATE INDEX IF NOT EXISTS idx_keuangan_tanggal ON keuangan(tanggal_transaksi);


-- 8. TABEL PENGADUAN (Aspirasi & Laporan Warga dengan Resi Lacak)
CREATE TABLE IF NOT EXISTS pengaduan (
    id BIGSERIAL PRIMARY KEY,
    rt_id BIGINT REFERENCES rts(id) ON DELETE CASCADE,
    penduduk_id BIGINT REFERENCES penduduk(id) ON DELETE SET NULL,
    tracking_id VARCHAR(20) UNIQUE NOT NULL,
    judul VARCHAR(150),
    judul_laporan VARCHAR(150),
    isi_pengaduan TEXT,
    deskripsi TEXT,
    kategori VARCHAR(50) DEFAULT 'Lainnya',
    lokasi VARCHAR(150),
    status VARCHAR(20) DEFAULT 'Menunggu' CHECK (status IN ('Menunggu', 'Diproses', 'Selesai', 'Ditolak')),
    tanggapan TEXT,
    tanggapan_admin TEXT,
    lampiran TEXT,
    foto_bukti TEXT,
    foto_bukti_path TEXT,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- Penyesuaian Kolom Tambahan Pengaduan untuk Web & Mobile Compatibility
ALTER TABLE pengaduan ADD COLUMN IF NOT EXISTS judul_laporan VARCHAR(150);
ALTER TABLE pengaduan ADD COLUMN IF NOT EXISTS deskripsi TEXT;
ALTER TABLE pengaduan ADD COLUMN IF NOT EXISTS foto_bukti_path TEXT;
ALTER TABLE pengaduan ADD COLUMN IF NOT EXISTS tanggapan_admin TEXT;
ALTER TABLE pengaduan ALTER COLUMN judul DROP NOT NULL;
ALTER TABLE pengaduan ALTER COLUMN isi_pengaduan DROP NOT NULL;
ALTER TABLE pengaduan ALTER COLUMN kategori DROP NOT NULL;
ALTER TABLE pengaduan ALTER COLUMN kategori SET DEFAULT 'Lainnya';

CREATE INDEX IF NOT EXISTS idx_pengaduan_rt_id ON pengaduan(rt_id);
CREATE INDEX IF NOT EXISTS idx_pengaduan_status ON pengaduan(status);


-- 9. TABEL INFRASTRUKTUR LARAVEL (Sessions, Cache, Jobs, Reset Tokens)
CREATE TABLE IF NOT EXISTS password_reset_tokens (
    email VARCHAR(255) PRIMARY KEY,
    token VARCHAR(255) NOT NULL,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE
);

CREATE TABLE IF NOT EXISTS sessions (
    id VARCHAR(255) PRIMARY KEY,
    user_id BIGINT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    payload TEXT NOT NULL,
    last_activity INTEGER NOT NULL
);
CREATE INDEX IF NOT EXISTS sessions_user_id_index ON sessions (user_id);
CREATE INDEX IF NOT EXISTS sessions_last_activity_index ON sessions (last_activity);

CREATE TABLE IF NOT EXISTS cache (
    key VARCHAR(255) PRIMARY KEY,
    value TEXT NOT NULL,
    expiration INTEGER NOT NULL
);
CREATE TABLE IF NOT EXISTS cache_locks (
    key VARCHAR(255) PRIMARY KEY,
    owner VARCHAR(255) NOT NULL,
    expiration INTEGER NOT NULL
);

CREATE TABLE IF NOT EXISTS jobs (
    id BIGSERIAL PRIMARY KEY,
    queue VARCHAR(255) NOT NULL,
    payload TEXT NOT NULL,
    attempts SMALLINT NOT NULL,
    reserved_at INTEGER,
    available_at INTEGER NOT NULL,
    created_at INTEGER NOT NULL
);
CREATE INDEX IF NOT EXISTS jobs_queue_index ON jobs (queue);

CREATE TABLE IF NOT EXISTS job_batches (
    id VARCHAR(255) PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    total_jobs INTEGER NOT NULL,
    pending_jobs INTEGER NOT NULL,
    failed_jobs INTEGER NOT NULL,
    failed_job_ids TEXT NOT NULL,
    options TEXT,
    cancelled_at INTEGER,
    created_at INTEGER NOT NULL,
    finished_at INTEGER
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


-- ==============================================================================
-- 10. SEED DATA DEFAULT (Aman, Tanpa Menghapus Data Android)
-- ==============================================================================

-- A. System Modules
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

-- B. Default Users (Password: password)
INSERT INTO users (id, name, email, password, role, jabatan, rt_id, rt, permissions, email_verified_at, created_at, updated_at)
VALUES 
(1, 'Super Admin Platform', 'superadmin@gria14.local', '$2y$10$.J.iO/6UpjirpSKSsOv58eG5uqJ5PkqTyd5VVY50sHqUxZfiYziNy', 'super_admin', 'Super Admin Platform', NULL, NULL, '["penduduk","iuran","keuangan","pengaduan","laporan","pengurus"]'::jsonb, NOW(), NOW(), NOW()),
(2, 'Bambang Sudarmono (Ketua RT 14)', 'admin@rt.local', '$2y$10$.J.iO/6UpjirpSKSsOv58eG5uqJ5PkqTyd5VVY50sHqUxZfiYziNy', 'admin', 'Ketua RT', 1, '14', '["penduduk","iuran","keuangan","pengaduan","laporan","pengurus"]'::jsonb, NOW(), NOW(), NOW()),
(3, 'Siti Rahayu (Bendahara RT 14)', 'bendahara@gria14.local', '$2y$10$.J.iO/6UpjirpSKSsOv58eG5uqJ5PkqTyd5VVY50sHqUxZfiYziNy', 'admin', 'Bendahara RT', 1, '14', '["iuran","keuangan","laporan"]'::jsonb, NOW(), NOW(), NOW())
ON CONFLICT (email) DO NOTHING;

-- C. Tarif Iuran Default untuk RT 1
INSERT INTO tarif_iuran (id, rt_id, nama_tarif, nominal, target_warga, keterangan, is_active, created_at, updated_at)
VALUES
(1, 1, 'Iuran Warga Tetap', 50000.00, 'Tetap', 'Iuran bulanan warga tetap (kebersihan, sampah, keamanan, dan kas RT)', TRUE, NOW(), NOW()),
(2, 1, 'Iuran Warga Pendatang / Kontrak', 60000.00, 'Pendatang', 'Iuran bulanan warga pendatang / pengontrak', TRUE, NOW(), NOW()),
(3, 1, 'Iuran Usaha / Toko', 100000.00, 'Khusus', 'Iuran bulanan untuk rumah yang memiliki usaha/warung/toko', TRUE, NOW(), NOW())
ON CONFLICT (id) DO NOTHING;

-- Sinkronisasi Urutan Auto-Increment Sequences
SELECT setval('users_id_seq', (SELECT COALESCE(MAX(id), 1) FROM users));
SELECT setval('system_modules_id_seq', (SELECT COALESCE(MAX(id), 1) FROM system_modules));
SELECT setval('tarif_iuran_id_seq', (SELECT COALESCE(MAX(id), 1) FROM tarif_iuran));
SELECT setval('rts_id_seq', (SELECT COALESCE(MAX(id), 1) FROM rts));
SELECT setval('penduduk_id_seq', (SELECT COALESCE(MAX(id), 1) FROM penduduk));

-- ==============================================================================
-- SELESAI: Skema Database Supabase Bersih & Terpadu (Web & Android)
-- ==============================================================================
