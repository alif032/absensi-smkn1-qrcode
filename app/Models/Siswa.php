<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Carbon\Carbon;

class Siswa extends Model
{
    protected $table = 'siswas';

    protected $fillable = [
        'kelas_id',
        'tahun_ajaran_id',
        'angkatan',
        'nis',
        'nisn',
        'nama',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'agama',
        'no_hp_ortu',
        'status',
        'tempat_pkl',
        'tanggal_mulai_pkl',
        'tanggal_selesai_pkl',
        'catatan_mutasi',
    ];

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }

    public function riwayatKelas(): HasMany
    {
        return $this->hasMany(RiwayatKelasSiswa::class, 'siswas_id')
            ->orderBy(
                TahunAjaran::select('nama')
                    ->whereColumn('tahun_ajarans.id', 'riwayat_kelas_siswas.tahun_ajaran_id')
                    ->limit(1),
                'asc'
            );
    }

    /**
     * Menghitung string Tahun Angkatan (Cohort Masuk Kelas X) berdasarkan Tingkat Kelas saat ini
     * dan Nama Tahun Ajaran (Contoh: T.A. "2026/2027" -> Kelas X = "2026/2027", XI = "2025/2026", XII = "2024/2025").
     */
    public static function hitungAngkatanDariTingkat(string $tingkat, ?string $namaTahunAjaran = null): string
    {
        $acuanNama = $namaTahunAjaran;
        if (! $acuanNama) {
            $ta = TahunAjaran::where('is_active', true)->first()
                ?? TahunAjaran::orderBy('nama', 'desc')->first();
            $acuanNama = $ta?->nama ?? date('Y') . '/' . ((int) date('Y') + 1);
        }

        preg_match('/(\d{4})/', $acuanNama, $matches);
        $baseYear = isset($matches[1]) ? (int) $matches[1] : (int) date('Y');

        $cleanTingkat = strtoupper(trim($tingkat));
        $offset = match ($cleanTingkat) {
            'XI', '11'  => 1,
            'XII', '12' => 2,
            default     => 0,
        };

        $startYear = $baseYear - $offset;

        return $startYear . '/' . ($startYear + 1);
    }

    protected static function booted(): void
    {
        static::saving(function (Siswa $siswa) {
            \App\Services\Akademik\CohortSyncService::handleBeforeSave($siswa);
        });

        static::created(function (Siswa $siswa) {
            \App\Services\Akademik\CohortSyncService::handleAfterSave($siswa, true, []);
        });

        static::updated(function (Siswa $siswa) {
            $original = $siswa->getOriginal();
            \App\Services\Akademik\CohortSyncService::handleAfterSave($siswa, false, is_array($original) ? $original : []);
        });
    }

    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class, 'siswa_id');
    }

    public function absensiHariIni(): HasOne
    {
        return $this->hasOne(Absensi::class, 'siswa_id')->whereDate('waktu_masuk', Carbon::today());
    }
}