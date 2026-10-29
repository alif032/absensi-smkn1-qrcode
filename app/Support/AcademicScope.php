<?php

namespace App\Support;

use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class AcademicScope
{
    /**
     * Daftar role tingkat manajemen sekolah yang memiliki akses global (tanpa pembatasan kelas/jurusan).
     */
    private const UNRESTRICTED_ROLES = [
        'superadmin',
        'admin_ict',
        'kesiswaan',
        'bk',
    ];

    /**
     * Mengecek apakah user memiliki akses penuh ke seluruh data sekolah.
     */
    public static function isUnrestricted(?User $user = null): bool
    {
        $user ??= Auth::user();

        if (! $user) {
            return true; // Untuk proses CLI / Cron Job / Public Scanner
        }

        return $user->hasAnyRole(self::UNRESTRICTED_ROLES);
    }

    /**
     * Mengambil daftar ID Kelas yang boleh dilihat oleh user yang sedang login.
     * Mengembalikan `null` jika user bersifat unrestricted (boleh melihat semua kelas).
     *
     * @return array<int>|null
     */
    public static function allowedKelasIds(?User $user = null): ?array
    {
        $user ??= Auth::user();

        if (self::isUnrestricted($user)) {
            return null;
        }

        $pegawai =$user->pegawai;
        if (! $pegawai) {
            return [];
        }

        $programIds =$pegawai->programDipimpin()->pluck('id')->all();
        $konsentrasiIds =$pegawai->konsentrasiDipimpin()->pluck('id')->all();
        $waliKelasIds =$pegawai->kelasBinaan()->pluck('id')->all();

        if (empty($programIds) && empty($konsentrasiIds) && empty($waliKelasIds)) {
            return [];
        }

        return Kelas::query()
            ->where(function (Builder $q) use ($waliKelasIds, $konsentrasiIds,$programIds) {
                if (! empty($waliKelasIds)) {
                    $q->orWhereIn('id',$waliKelasIds);
                }

                if (! empty($konsentrasiIds)) {
                    $q->orWhereIn('konsentrasi_keahlian_id',$konsentrasiIds);
                }

                if (! empty($programIds)) {$q->orWhereHas('konsentrasiKeahlian', function (Builder $kq) use ($programIds) {
                        $kq->whereIn('program_keahlian_id',$programIds);
                    });
                }
            })
            ->pluck('id')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Terapkan pembatasan Data Scoping pada query Model Kelas.
     */
    public static function applyToKelas(Builder $query, ?User $user = null): Builder
    {
        $allowedIds = self::allowedKelasIds($user);

        if ($allowedIds === null) {
            return $query;
        }

        if (empty($allowedIds)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn('kelas.id',$allowedIds);
    }

    /**
     * Terapkan pembatasan Data Scoping pada query Model Siswa.
     */
    public static function applyToSiswa(Builder $query, ?User $user = null): Builder
    {
        $allowedIds = self::allowedKelasIds($user);

        if ($allowedIds === null) {
            return $query;
        }

        if (empty($allowedIds)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn('siswas.kelas_id',$allowedIds);
    }

    /**
     * Terapkan pembatasan Data Scoping pada query Model Absensi / RekapPelanggaran (yang memiliki relasi `siswa`).
     */
    public static function applyToAbsensi(Builder $query, ?User $user = null): Builder
    {
        $allowedIds = self::allowedKelasIds($user);

        if ($allowedIds === null) {
            return $query;
        }

        if (empty($allowedIds)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('siswa', function (Builder $sq) use ($allowedIds) {
            $sq->whereIn('kelas_id',$allowedIds);
        });
    }

    /**
     * Memastikan apakah user berhak mengubah status absensi seorang siswa secara manual.
     * Wali Kelas hanya boleh mengubah siswa di kelas binaannya sendiri.
     */
    public static function canEditSiswa(int $siswaId, ?User $user = null): bool
    {
        $user ??= Auth::user();

        if (! $user) {
            return false;
        }

        if (self::isUnrestricted($user)) {
            return true;
        }

        $pegawai =$user->pegawai;
        if (! $pegawai) {
            return false;
        }

        $waliKelasIds =$pegawai->kelasBinaan()->pluck('id')->all();
        if (empty($waliKelasIds)) {
            return false;
        }

        return Siswa::where('id', $siswaId)
            ->whereIn('kelas_id', $waliKelasIds)
            ->exists();
    }
}