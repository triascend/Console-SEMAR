<?php

namespace App\Models;

use App\Casts\SemarDecryptOnlyCast;
use App\Models\Traits\BelongsToRt;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pengaduan extends Model
{
    use HasFactory, BelongsToRt;

    protected $table = 'pengaduan';

    protected $fillable = [
        'rt_id',
        'tracking_id',
        'penduduk_id',
        'judul_laporan',
        'deskripsi',
        'foto_bukti_path',
        'status',
        'tanggapan_admin',
        'judul',
        'isi_pengaduan',
        'foto_bukti',
        'lampiran',
        'tanggapan',
        'kategori',
        'lokasi',
        'nik_pelapor',
        'nama_pelapor',
        'no_hp_pelapor',
        'tingkat_urgensi',
        'petugas_penindak',
        'tanggal_tindak_lanjut',
    ];

    protected function casts(): array
    {
        return [
            'nik_pelapor' => SemarDecryptOnlyCast::class,
            'no_hp_pelapor' => SemarDecryptOnlyCast::class,
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Pengaduan $p) {
            // Sinkronisasi judul & judul_laporan
            if (!empty($p->judul_laporan) && empty($p->judul)) {
                $p->judul = $p->judul_laporan;
            } elseif (!empty($p->judul) && empty($p->judul_laporan)) {
                $p->judul_laporan = $p->judul;
            }

            // Sinkronisasi deskripsi & isi_pengaduan
            if (!empty($p->deskripsi) && empty($p->isi_pengaduan)) {
                $p->isi_pengaduan = $p->deskripsi;
            } elseif (!empty($p->isi_pengaduan) && empty($p->deskripsi)) {
                $p->deskripsi = $p->isi_pengaduan;
            }

            // Sinkronisasi foto bukti & lampiran
            if (!empty($p->foto_bukti_path) && empty($p->foto_bukti)) {
                $p->foto_bukti = $p->foto_bukti_path;
                if (empty($p->lampiran)) {
                    $p->lampiran = $p->foto_bukti_path;
                }
            } elseif (!empty($p->foto_bukti) && empty($p->foto_bukti_path)) {
                $p->foto_bukti_path = $p->foto_bukti;
            } elseif (!empty($p->lampiran) && empty($p->foto_bukti_path)) {
                $p->foto_bukti_path = $p->lampiran;
            }

            // Sinkronisasi tanggapan admin & tanggapan
            if (isset($p->tanggapan_admin) && !isset($p->tanggapan)) {
                $p->tanggapan = $p->tanggapan_admin;
            } elseif (isset($p->tanggapan) && !isset($p->tanggapan_admin)) {
                $p->tanggapan_admin = $p->tanggapan;
            }

            // Default kategori
            if (empty($p->kategori)) {
                $p->kategori = 'Lainnya';
            }

            // Isi nama_pelapor, nik_pelapor & no_hp_pelapor jika belum ada
            if ($p->penduduk_id && empty($p->nama_pelapor)) {
                $penduduk = Penduduk::withoutGlobalScopes()->find($p->penduduk_id);
                if ($penduduk) {
                    $p->nama_pelapor = $penduduk->nama_lengkap;
                    $p->nik_pelapor = $p->nik_pelapor ?: $penduduk->nik;
                    $p->no_hp_pelapor = $p->no_hp_pelapor ?: ($penduduk->no_hp ?? $penduduk->no_telepon ?? null);
                    $p->lokasi = $p->lokasi ?: ($penduduk->alamat_rumah ?? $penduduk->blok_rumah);
                }
            } elseif (!empty($p->nik_pelapor) && empty($p->nama_pelapor)) {
                $pendudukQuery = Penduduk::withoutGlobalScopes()->whereNik($p->nik_pelapor);
                if ($p->rt_id) {
                    $pendudukQuery->where('rt_id', $p->rt_id);
                }
                $penduduk = $pendudukQuery->first();
                if ($penduduk) {
                    $p->penduduk_id = $p->penduduk_id ?: $penduduk->id;
                    $p->nama_pelapor = $penduduk->nama_lengkap;
                    $p->no_hp_pelapor = $p->no_hp_pelapor ?: ($penduduk->no_hp ?? $penduduk->no_telepon ?? null);
                    $p->lokasi = $p->lokasi ?: ($penduduk->alamat_rumah ?? $penduduk->blok_rumah);
                }
            }
        });
    }

    public function getJudulLaporanAttribute(): ?string
    {
        return $this->attributes['judul_laporan'] ?? $this->attributes['judul'] ?? null;
    }

    public function getDeskripsiAttribute(): ?string
    {
        return $this->attributes['deskripsi'] ?? $this->attributes['isi_pengaduan'] ?? null;
    }

    public function getFotoBuktiPathAttribute(): ?string
    {
        return $this->attributes['foto_bukti_path'] ?? $this->attributes['foto_bukti'] ?? $this->attributes['lampiran'] ?? null;
    }

    public function getTanggapanAdminAttribute(): ?string
    {
        return $this->attributes['tanggapan_admin'] ?? $this->attributes['tanggapan'] ?? null;
    }

    public function penduduk(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class, 'penduduk_id');
    }
}
