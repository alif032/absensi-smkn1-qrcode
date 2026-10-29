<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class Pegawai extends Model
{
    protected $table = 'pegawais';

    protected $fillable = [
        'user_id',
        'kode_pegawai',
        'nama',
        'status_pegawai',
        'tipe_pegawai',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function programDipimpin(): HasMany
    {
        return $this->hasMany(ProgramKeahlian::class, 'kaprog_id');
    }

    public function konsentrasiDipimpin(): HasMany
    {
        return $this->hasMany(KonsentrasiKeahlian::class, 'ketua_id');
    }

    public function kelasBinaan(): HasMany
    {
        return $this->hasMany(Kelas::class, 'wali_kelas_id');
    }

    /**
     * Memastikan pegawai yang diberi jabatan memiliki akun User login
     * dan menyinkronkan role Spatie (kaprog, ketua_konsentrasi, wali_kelas).
     */
    public function syncAccountAndRoles(): ?User
    {
        $isKaprog = $this->programDipimpin()->exists();
        $isKetuaKonsentrasi = $this->konsentrasiDipimpin()->exists();
        $isWaliKelas = $this->kelasBinaan()->exists();

        if (! $isKaprog && ! $isKetuaKonsentrasi && ! $isWaliKelas && ! $this->user_id) {
            return null;
        }

        $user = $this->user;

        if (! $user) {
            $cleanKode = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $this->kode_pegawai));
            $baseEmail = ($cleanKode !== '' ? $cleanKode : 'pegawai' . $this->id) . '@smkn1.sch.id';

            $email = $baseEmail;
            $counter = 1;
            while (User::where('email', $email)->exists()) {
                $email = ($cleanKode !== '' ? $cleanKode : 'pegawai' . $this->id) . $counter . '@smkn1.sch.id';
                $counter++;
            }

            $user = User::create([
                'name'     => $this->nama,
                'email'    => $email,
                'password' => Hash::make('password123'),
            ]);

            $this->update(['user_id' => $user->id]);
        } else {
            $user->update(['name' => $this->nama]);
        }

        // Pastikan role struktural tersedia di database
        foreach (['kaprog', 'ketua_konsentrasi', 'wali_kelas'] as $rName) {
            Role::firstOrCreate(['name' => $rName]);
        }

        $structuralRoles = ['kaprog', 'ketua_konsentrasi', 'wali_kelas'];
        $existingOtherRoles = $user->getRoleNames()
            ->reject(fn (string $role) => in_array($role, $structuralRoles, true))
            ->values()
            ->all();

        $activeStructuralRoles = [];
        if ($isKaprog) {
            $activeStructuralRoles[] = 'kaprog';
        }
        if ($isKetuaKonsentrasi) {
            $activeStructuralRoles[] = 'ketua_konsentrasi';
        }
        if ($isWaliKelas) {
            $activeStructuralRoles[] = 'wali_kelas';
        }

        $finalRoles = array_unique(array_merge($existingOtherRoles, $activeStructuralRoles));
        $user->syncRoles($finalRoles);

        // Jika seluruh jabatan pegawai dicabut hingga tidak memiliki role aktif sama sekali,
        // cabut seluruh sesi login aktifnya di tabel sessions agar langsung dievaluasi ulang.
        if (empty($finalRoles)) {
            \Illuminate\Support\Facades\DB::table('sessions')
                ->where('user_id', $user->id)
                ->delete();
        }

        return $user;
    }
}