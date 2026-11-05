<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatKelasSiswa extends Model
{
    protected $table = 'riwayat_kelas_siswas';

    protected $fillable = [
        'siswas_id',
        'kelas_id',
        'nama_kelas_snapshot',
        'tingkat_snapshot',
        'jurusan_snapshot',
        'wali_kelas_id',
        'nama_wali_kelas_snapshot',
        'tahun_ajaran_id',
        'status_pembelajaran',
        'catatan',
    ];

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswas_id');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function waliKelas(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'wali_kelas_id');
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }

    /**
     * Mencatat atau memperbarui histori kelas siswa pada Tahun Ajaran tertentu
     * lengkap dengan snapshot permanen Nama Kelas, Tingkat, Jurusan, dan Nama Wali Kelas.
     */
    public static function simpanSnapshot(
        int $siswaId,
        int $tahunAjaranId,
        ?Kelas $kelas,
        string $statusPembelajaran = 'aktif',
        ?string $catatan = null
    ): self {
        $kelas?->loadMissing(['waliKelas', 'konsentrasiKeahlian']);

        $payload = [
            'kelas_id'                 => $kelas?->id,
            'nama_kelas_snapshot'      => $kelas?->nama,
            'tingkat_snapshot'         => $kelas?->tingkat,
            'jurusan_snapshot'         => $kelas?->konsentrasiKeahlian?->nama,
            'wali_kelas_id'            => $kelas?->wali_kelas_id,
            'nama_wali_kelas_snapshot' => $kelas?->waliKelas?->nama,
            'status_pembelajaran'      => $statusPembelajaran,
        ];

        if ($catatan !== null) {
            $payload['catatan'] = $catatan;
        }

        return self::updateOrCreate(
            [
                'siswas_id'       => $siswaId,
                'tahun_ajaran_id' => $tahunAjaranId,
            ],
            $payload
        );
    }

    /**
     * Menutup/memfinalisasi status pembelajaran pada Tahun Ajaran lama (menjadi 'naik_kelas' atau 'tinggal_kelas')
     * tanpa menimpa snapshot Wali Kelas lama yang sudah terkunci di periode tersebut.
     */
    public static function finalisasiPeriodeLama(
        int $siswaId,
        int $oldTahunAjaranId,
        ?Kelas $kelasLama,
        string $statusAkhir,
        ?string $catatanAkhir = null
    ): self {
        $existing = self::where('siswas_id', $siswaId)
            ->where('tahun_ajaran_id', $oldTahunAjaranId)
            ->first();

        if ($existing) {
            $kelasLama?->loadMissing(['waliKelas', 'konsentrasiKeahlian']);

            $existing->update([
                'nama_kelas_snapshot'      => $existing->nama_kelas_snapshot ?: $kelasLama?->nama,
                'tingkat_snapshot'         => $existing->tingkat_snapshot ?: $kelasLama?->tingkat,
                'jurusan_snapshot'         => $existing->jurusan_snapshot ?: $kelasLama?->konsentrasiKeahlian?->nama,
                'wali_kelas_id'            => $existing->wali_kelas_id ?: $kelasLama?->wali_kelas_id,
                'nama_wali_kelas_snapshot' => $existing->nama_wali_kelas_snapshot ?: $kelasLama?->waliKelas?->nama,
                'status_pembelajaran'      => $statusAkhir,
                'catatan'                  => $catatanAkhir ?? $existing->catatan,
            ]);

            return $existing;
        }

        return self::simpanSnapshot(
            $siswaId,
            $oldTahunAjaranId,
            $kelasLama,
            $statusAkhir,
            $catatanAkhir
        );
    }
}