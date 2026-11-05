<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 0. Sederhanakan tabel tahun_ajarans: jadikan kolom semester nullable dan gabungkan duplikat tahun ajaran yang sama
        Schema::table('tahun_ajarans', function (Blueprint $table) {
            $table->string('semester', 20)->nullable()->default(null)->change();
        });

        $allTahun = DB::table('tahun_ajarans')->orderByDesc('is_active')->orderBy('id')->get();
        $groupedTahun = $allTahun->groupBy('nama');

        foreach ($groupedTahun as $nama => $rows) {
            $primary = $rows->first();
            DB::table('tahun_ajarans')->where('id', $primary->id)->update(['semester' => null]);

            if ($rows->count() > 1) {
                $duplicateIds = $rows->slice(1)->pluck('id')->all();

                if (Schema::hasColumn('siswas', 'tahun_ajaran_id')) {
                    DB::table('siswas')
                        ->whereIn('tahun_ajaran_id', $duplicateIds)
                        ->update(['tahun_ajaran_id' => $primary->id]);
                }

                // Pindahkan riwayat dari ID duplikat ke ID utama (hindari bentrok unique constraint)
                $dupRiwayats = DB::table('riwayat_kelas_siswas')->whereIn('tahun_ajaran_id', $duplicateIds)->get();
                foreach ($dupRiwayats as $dr) {
                    $alreadyExists = DB::table('riwayat_kelas_siswas')
                        ->where('siswas_id', $dr->siswas_id)
                        ->where('tahun_ajaran_id', $primary->id)
                        ->exists();

                    if ($alreadyExists) {
                        DB::table('riwayat_kelas_siswas')->where('id', $dr->id)->delete();
                    } else {
                        DB::table('riwayat_kelas_siswas')->where('id', $dr->id)->update(['tahun_ajaran_id' => $primary->id]);
                    }
                }

                DB::table('tahun_ajarans')->whereIn('id', $duplicateIds)->delete();
            }
        }

        // 1. Tambahkan pengunci Tahun Ajaran, Angkatan (Cohort), dan Catatan Mutasi pada tabel siswas
        Schema::table('siswas', function (Blueprint $table) {
            if (! Schema::hasColumn('siswas', 'tahun_ajaran_id')) {
                $table->foreignId('tahun_ajaran_id')
                    ->nullable()
                    ->after('kelas_id')
                    ->constrained('tahun_ajarans')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('siswas', 'angkatan')) {
                $table->string('angkatan', 20)
                    ->nullable()
                    ->index()
                    ->after('tahun_ajaran_id');
            }

            if (! Schema::hasColumn('siswas', 'catatan_mutasi')) {
                $table->text('catatan_mutasi')
                    ->nullable()
                    ->after('tanggal_selesai_pkl');
            }
        });

        // 2. Upgrade tabel riwayat_kelas_siswas agar tahan terhadap penghapusan rombel & pergantian Wali Kelas (Snapshot)
        Schema::table('riwayat_kelas_siswas', function (Blueprint $table) {
            // Lepas foreign key kelas_id lama yang menggunakan cascadeOnDelete
            $table->dropForeign(['kelas_id']);
        });

        Schema::table('riwayat_kelas_siswas', function (Blueprint $table) {
            $table->unsignedBigInteger('kelas_id')->nullable()->change();
            $table->foreign('kelas_id')
                ->references('id')
                ->on('kelas')
                ->nullOnDelete();

            if (! Schema::hasColumn('riwayat_kelas_siswas', 'nama_kelas_snapshot')) {
                $table->string('nama_kelas_snapshot', 50)->nullable()->after('kelas_id');
            }
            if (! Schema::hasColumn('riwayat_kelas_siswas', 'tingkat_snapshot')) {
                $table->string('tingkat_snapshot', 10)->nullable()->after('nama_kelas_snapshot');
            }
            if (! Schema::hasColumn('riwayat_kelas_siswas', 'jurusan_snapshot')) {
                $table->string('jurusan_snapshot', 150)->nullable()->after('tingkat_snapshot');
            }
            if (! Schema::hasColumn('riwayat_kelas_siswas', 'wali_kelas_id')) {
                $table->foreignId('wali_kelas_id')
                    ->nullable()
                    ->after('jurusan_snapshot')
                    ->constrained('pegawais')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('riwayat_kelas_siswas', 'nama_wali_kelas_snapshot')) {
                $table->string('nama_wali_kelas_snapshot', 150)->nullable()->after('wali_kelas_id');
            }
            if (! Schema::hasColumn('riwayat_kelas_siswas', 'catatan')) {
                $table->text('catatan')->nullable()->after('status_pembelajaran');
            }
        });

        // 3. AUTO-BACKFILL DATA EKSISTING:
        // Pastikan Tahun Ajaran aktif tersedia, lalu lengkapi angkatan & snapshot riwayat untuk siswa yang sudah ada
        $tahunAktif = DB::table('tahun_ajarans')->where('is_active', true)->first()
            ?? DB::table('tahun_ajarans')->orderByDesc('id')->first();

        if (! $tahunAktif) {
            $tahunId = DB::table('tahun_ajarans')->insertGetId([
                'nama'       => '2026/2027',
                'semester'   => null,
                'is_active'  => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $tahunAktif = DB::table('tahun_ajarans')->where('id', $tahunId)->first();
        }

        // Ekstrak tahun awal dari format "2026/2027" (default ke 2026 jika format berbeda)
        preg_match('/(\d{4})/', (string) $tahunAktif->nama, $matches);
        $baseYear = isset($matches[1]) ? (int) $matches[1] : (int) date('Y');

        // Peta informasi kelas + wali kelas + jurusan
        $kelasMap = [];
        $kelases = DB::table('kelas')
            ->leftJoin('pegawais', 'kelas.wali_kelas_id', '=', 'pegawais.id')
            ->leftJoin('konsentrasi_keahlians', 'kelas.konsentrasi_keahlian_id', '=', 'konsentrasi_keahlians.id')
            ->select(
                'kelas.id',
                'kelas.nama',
                'kelas.tingkat',
                'kelas.wali_kelas_id',
                'pegawais.nama as nama_wali',
                'konsentrasi_keahlians.nama as nama_jurusan'
            )
            ->get();

        foreach ($kelases as $k) {
            $kelasMap[$k->id] = $k;
        }

        // Lengkapi snapshot untuk baris riwayat_kelas_siswas yang sudah ada sebelumnya
        $existingRiwayats = DB::table('riwayat_kelas_siswas')->whereNull('nama_kelas_snapshot')->get();
        foreach ($existingRiwayats as $rw) {
            $kInfo = $kelasMap[$rw->kelas_id] ?? null;
            if ($kInfo) {
                DB::table('riwayat_kelas_siswas')
                    ->where('id', $rw->id)
                    ->update([
                        'nama_kelas_snapshot'      => $kInfo->nama,
                        'tingkat_snapshot'         => $kInfo->tingkat,
                        'jurusan_snapshot'         => $kInfo->nama_jurusan,
                        'wali_kelas_id'            => $kInfo->wali_kelas_id,
                        'nama_wali_kelas_snapshot' => $kInfo->nama_wali,
                    ]);
            }
        }

        // Lengkapi angkatan, tahun_ajaran_id, dan buat histori awal bagi siswa yang belum punya riwayat
        $siswas = DB::table('siswas')->select('id', 'kelas_id', 'status', 'angkatan', 'tahun_ajaran_id')->get();
        $now = now();

        foreach ($siswas as $s) {
            $kInfo = $kelasMap[$s->kelas_id] ?? null;
            $tingkat = strtoupper(trim((string) ($kInfo->tingkat ?? 'X')));

            $offset = match ($tingkat) {
                'XI', '11'  => 1,
                'XII', '12' => 2,
                default     => 0,
            };

            $startYr = $baseYear - $offset;
            $angkatanCalc = $startYr . '/' . ($startYr + 1);

            if (empty($s->angkatan) || empty($s->tahun_ajaran_id)) {
                DB::table('siswas')->where('id', $s->id)->update([
                    'angkatan'        => $s->angkatan ?: $angkatanCalc,
                    'tahun_ajaran_id' => $s->tahun_ajaran_id ?: $tahunAktif->id,
                ]);
            }

            $hasRiwayat = DB::table('riwayat_kelas_siswas')
                ->where('siswas_id', $s->id)
                ->exists();

            if (! $hasRiwayat && $kInfo) {
                $statusPembelajaran = match ($s->status) {
                    'lulus'  => 'lulus',
                    'pindah' => 'pindah',
                    'pkl'    => 'pkl',
                    default  => 'aktif',
                };

                DB::table('riwayat_kelas_siswas')->insert([
                    'siswas_id'                => $s->id,
                    'kelas_id'                 => $kInfo->id,
                    'nama_kelas_snapshot'      => $kInfo->nama,
                    'tingkat_snapshot'         => $kInfo->tingkat,
                    'jurusan_snapshot'         => $kInfo->nama_jurusan,
                    'wali_kelas_id'            => $kInfo->wali_kelas_id,
                    'nama_wali_kelas_snapshot' => $kInfo->nama_wali,
                    'tahun_ajaran_id'          => $tahunAktif->id,
                    'status_pembelajaran'      => $statusPembelajaran,
                    'catatan'                  => 'Data awal sistem',
                    'created_at'               => $now,
                    'updated_at'               => $now,
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('riwayat_kelas_siswas', function (Blueprint $table) {
            $table->dropForeign(['wali_kelas_id']);
            $table->dropColumn([
                'nama_kelas_snapshot',
                'tingkat_snapshot',
                'jurusan_snapshot',
                'wali_kelas_id',
                'nama_wali_kelas_snapshot',
                'catatan',
            ]);
        });

        Schema::table('siswas', function (Blueprint $table) {
            $table->dropForeign(['tahun_ajaran_id']);
            $table->dropColumn(['tahun_ajaran_id', 'angkatan', 'catatan_mutasi']);
        });
    }
};