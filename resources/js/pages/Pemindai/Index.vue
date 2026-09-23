<script setup lang="ts">
import { ref, onMounted, onUnmounted, nextTick, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { Html5Qrcode } from 'html5-qrcode';

interface Statistik {
    hadir_tepat_waktu: number;
    terlambat: number;
    sudah_pulang: number;
    belum_pulang: number;
    total_masuk: number;
}

interface SiswaDetail {
    nama: string;
    nisn?: string;
    // Disesuaikan agar mendukung properti 'nama' atau 'nama_kelas' dari backend
    kelas?: { nama?: string; nama_kelas?: string };
    jurusan?: { nama?: string; nama_jurusan?: string };
}

interface AbsensiData {
    id: number;
    waktu_masuk?: string;
    waktu_pulang?: string;
    status: string;
    menit_terlambat?: number;
    siswa?: SiswaDetail;
}

interface ScanResult {
    success: boolean;
    message: string;
    data?: AbsensiData;
}

interface Props {
    statistikHariIni?: Statistik;
    lastScanResult?: ScanResult | null;
}

const props = defineProps<Props>();

const currentStatistik = ref<Statistik>(props.statistikHariIni || {
    hadir_tepat_waktu: 0,
    terlambat: 0,
    sudah_pulang: 0,
    belum_pulang: 0,
    total_masuk: 0
});

// Menggunakan tipe Union (| null) secara eksplisit agar aman dari error tipe data
const lastScanResult = ref<ScanResult | null>(props.lastScanResult ?? null);

const tipeAbsen = ref<'masuk' | 'pulang'>('masuk');
const isCameraActive = ref(false);
const cameraError = ref('');
const isProcessing = ref(false);

let html5Qrcode: Html5Qrcode | null = null;
let resetTimer: number | null = null;

// Sinkronisasi reaktif jika props statistik dari controller berubah
watch(() => props.statistikHariIni, (newVal) => {
    if (newVal) {
        currentStatistik.value = newVal;
    }
});

// Sinkronisasi reaktif untuk lastScanResult dari props
watch(() => props.lastScanResult, (newVal: ScanResult | null | undefined) => {
    lastScanResult.value = newVal ?? null;
    if (newVal) {
        if (resetTimer) clearTimeout(resetTimer);
        resetTimer = window.setTimeout(() => {
            lastScanResult.value = null;
            isProcessing.value = false;
        }, 3000);
    }
}, { immediate: true });

const setTipe = (tipe: 'masuk' | 'pulang') => {
    tipeAbsen.value = tipe;
};

const startCamera = async () => {
    cameraError.value = '';
    await nextTick();

    try {
        if (!html5Qrcode) {
            html5Qrcode = new Html5Qrcode("reader");
        }

        if (html5Qrcode.isScanning) {
            await html5Qrcode.stop();
        }

        await html5Qrcode.start(
            { facingMode: "environment" },
            {
                fps: 10,
                qrbox: { width: 260, height: 260 },
            },
            (decodedText) => {
                handleScan(decodedText);
            },
            () => {}
        );
        isCameraActive.value = true;
    } catch (err: unknown) {
        isCameraActive.value = false;
        cameraError.value = 'Gagal mengakses kamera. Pastikan izin kamera telah diberikan dan gunakan koneksi HTTPS atau localhost.';
        console.error("Camera Error:", err);
    }
};

const stopCamera = async () => {
    if (html5Qrcode && isCameraActive.value) {
        try {
            await html5Qrcode.stop();
            isCameraActive.value = false;
        } catch (err) {
            console.error("Gagal menghentikan kamera", err);
        }
    }
};

const handleScan = (code: string) => {
    if (!code.trim() || isProcessing.value) return;

    isProcessing.value = true;
    if (resetTimer) clearTimeout(resetTimer);

    router.post('/pemindai/proses', {
        barcode_code: code.trim(),
        tipe: tipeAbsen.value,
    }, {
        preserveScroll: true,
        preserveState: false, 
        onFinish: () => {
            isProcessing.value = false;
        },
        onError: (errors) => {
            const errorMsg = Object.values(errors)[0] || 'Terjadi kesalahan saat memproses presensi.';
            lastScanResult.value = {
                success: false,
                message: Array.isArray(errorMsg) ? errorMsg[0] : errorMsg,
            };
            isProcessing.value = false;

            resetTimer = window.setTimeout(() => {
                lastScanResult.value = null;
            }, 3000);
        }
    });
};

onMounted(async () => {
    await startCamera();
});

onUnmounted(() => {
    stopCamera();
    if (resetTimer) clearTimeout(resetTimer);
});
</script>

<template>
    <Head title="Pemindai Presensi Kamera" />

    <div class="min-h-screen bg-slate-950 text-slate-100 p-4 md:p-8 flex flex-col items-center justify-between">
        <!-- Header Utama -->
        <header class="w-full max-w-4xl text-center mb-6">
            <h1 class="text-3xl font-extrabold tracking-tight text-transparent bg-clip-text bg-gradient-to-r from-blue-400 to-emerald-400">
                Sistem Pemindai Presensi Siswa
            </h1>
            <p class="text-sm text-slate-400 mt-1">Arahkan kamera perangkat ke barcode kartu pelajar</p>
        </header>

        <main class="w-full max-w-4xl grid grid-cols-1 md:grid-cols-12 gap-6 items-start">
            
            <!-- Kolom Kiri: Kamera & Pilihan Mode Masuk/Pulang -->
            <div class="md:col-span-7 bg-slate-900 border border-slate-800 rounded-2xl p-5 shadow-xl flex flex-col gap-5">
                
                <!-- Tombol Pemilihan Tipe Presensi -->
                <div class="grid grid-cols-2 gap-3">
                    <button 
                        type="button"
                        @click="setTipe('masuk')"
                        :class="[tipeAbsen === 'masuk' ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30 ring-2 ring-blue-400' : 'bg-slate-800 text-slate-300 hover:bg-slate-700', 'py-3 rounded-xl font-bold transition text-sm tracking-wide']">
                        MASUK
                    </button>
                    <button 
                        type="button"
                        @click="setTipe('pulang')"
                        :class="[tipeAbsen === 'pulang' ? 'bg-emerald-600 text-white shadow-lg shadow-emerald-600/30 ring-2 ring-emerald-400' : 'bg-slate-800 text-slate-300 hover:bg-slate-700', 'py-3 rounded-xl font-bold transition text-sm tracking-wide']">
                        PULANG
                    </button>
                </div>

                <!-- Viewfinder Kamera -->
                <div class="relative w-full aspect-square md:aspect-[4/3] bg-slate-950 rounded-xl overflow-hidden border border-slate-800 flex items-center justify-center">
                    <div id="reader" class="w-full h-full"></div>

                    <!-- Overlay Loading ketika sedang memproses scan -->
                    <div v-if="isProcessing && !lastScanResult" class="absolute inset-0 bg-slate-950/80 backdrop-blur-sm flex flex-col items-center justify-center z-10 text-blue-400">
                        <svg class="animate-spin h-10 w-10 mb-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span class="font-semibold text-sm">Memproses Barcode...</span>
                    </div>

                    <!-- Error Kamera jika izin ditolak -->
                    <div v-if="cameraError" class="absolute inset-0 bg-slate-950 p-6 flex flex-col items-center justify-center text-center z-20">
                        <p class="text-rose-400 text-sm mb-4">{{ cameraError }}</p>
                        <button type="button" @click="startCamera" class="px-4 py-2 bg-rose-600 hover:bg-rose-500 text-white rounded-lg text-xs font-bold transition">
                            Coba Aktifkan Kamera Lagi
                        </button>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Statistik & Kartu Hasil Scan Siswa -->
            <div class="md:col-span-5 flex flex-col gap-5">
                
                <!-- Hasil Scan Card UI -->
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 shadow-xl">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-3">Status Pemindaian Terakhir</h2>

                    <div v-if="!lastScanResult" class="flex flex-col items-center justify-center py-10 text-slate-500 text-center border border-dashed border-slate-800 rounded-xl">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 mb-2 stroke-1 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                        </svg>
                        <span class="text-sm">Arahkan kamera ke barcode untuk scan</span>
                    </div>

                    <div v-else :class="['p-4 rounded-xl border transition-all duration-300', lastScanResult.success ? 'bg-emerald-950/30 border-emerald-500/50 text-emerald-200' : 'bg-rose-950/30 border-rose-500/50 text-rose-200']">
                        <div class="flex items-start gap-3 mb-3">
                            <div :class="['p-2 rounded-lg mt-0.5', lastScanResult.success ? 'bg-emerald-500/20 text-emerald-400' : 'bg-rose-500/20 text-rose-400']">
                                <svg v-if="lastScanResult.success" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                </svg>
                                <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div class="flex-1 text-sm font-semibold leading-snug">
                                {{ lastScanResult.message }}
                            </div>
                        </div>

                        <!-- Detail Kartu Siswa -->
                        <div v-if="lastScanResult.data?.siswa" class="mt-3 pt-3 border-t border-slate-700/50 text-slate-300 space-y-2 text-xs">
                            <div class="flex justify-between items-center">
                                <span class="text-slate-400">Nama Siswa:</span>
                                <span class="font-bold text-white text-sm">{{ lastScanResult.data.siswa.nama }}</span>
                            </div>
                            <div class="flex justify-between items-center" v-if="lastScanResult.data.siswa.nisn">
                                <span class="text-slate-400">NISN:</span>
                                <span class="font-mono text-slate-200">{{ lastScanResult.data.siswa.nisn }}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-slate-400">Kelas / Jurusan:</span>
                                <span class="font-medium text-slate-200">
                                    {{ lastScanResult.data.siswa.kelas?.nama_kelas || lastScanResult.data.siswa.kelas?.nama || '-' }} 
                                    <span v-if="lastScanResult.data.siswa.jurusan">({{ lastScanResult.data.siswa.jurusan.nama_jurusan || lastScanResult.data.siswa.jurusan.nama }})</span>
                                </span>
                            </div>
                            <div class="flex justify-between items-center" v-if="lastScanResult.data.waktu_masuk">
                                <span class="text-slate-400">Waktu Masuk:</span>
                                <span class="font-mono text-blue-300 font-semibold">{{ lastScanResult.data.waktu_masuk }}</span>
                            </div>
                            <div class="flex justify-between items-center" v-if="lastScanResult.data.waktu_pulang">
                                <span class="text-slate-400">Waktu Pulang:</span>
                                <span class="font-mono text-emerald-300 font-semibold">{{ lastScanResult.data.waktu_pulang }}</span>
                            </div>
                            <div class="flex justify-between items-center pt-1">
                                <span class="text-slate-400">Status Kehadiran:</span>
                                <span class="px-2 py-0.5 rounded uppercase font-bold text-[10px]"
                                    :class="{
                                        'bg-blue-500/20 text-blue-300': lastScanResult.data.status === 'hadir',
                                        'bg-amber-500/20 text-amber-300': lastScanResult.data.status === 'terlambat',
                                        'bg-emerald-500/20 text-emerald-300': lastScanResult.data.status === 'pulang'
                                    }">
                                    {{ lastScanResult.data.status }}
                                    <span v-if="lastScanResult.data.menit_terlambat && lastScanResult.data.menit_terlambat > 0">
                                        ({{ lastScanResult.data.menit_terlambat }} mnt)
                                    </span>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Statistik Hari Ini Grid -->
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 shadow-xl">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-3">Statistik Hari Ini</h2>
                    <div class="grid grid-cols-2 gap-3 text-center">
                        <div class="bg-slate-950 p-3 rounded-xl border border-slate-800/60">
                            <div class="text-[11px] text-slate-400 font-medium uppercase">Tepat Waktu</div>
                            <div class="text-xl font-extrabold text-blue-400 mt-1">{{ currentStatistik.hadir_tepat_waktu }}</div>
                        </div>
                        <div class="bg-slate-950 p-3 rounded-xl border border-slate-800/60">
                            <div class="text-[11px] text-slate-400 font-medium uppercase">Terlambat</div>
                            <div class="text-xl font-extrabold text-amber-400 mt-1">{{ currentStatistik.terlambat }}</div>
                        </div>
                        <div class="bg-slate-950 p-3 rounded-xl border border-slate-800/60">
                            <div class="text-[11px] text-slate-400 font-medium uppercase">Sudah Pulang</div>
                            <div class="text-xl font-extrabold text-emerald-400 mt-1">{{ currentStatistik.sudah_pulang }}</div>
                        </div>
                        <div class="bg-slate-950 p-3 rounded-xl border border-slate-800/60">
                            <div class="text-[11px] text-slate-400 font-medium uppercase">Total Masuk</div>
                            <div class="text-xl font-extrabold text-purple-400 mt-1">{{ currentStatistik.total_masuk }}</div>
                        </div>
                    </div>
                </div>

            </div>

        </main>

        <!-- Footer Kecil -->
        <footer class="w-full max-w-4xl text-center text-xs text-slate-600 mt-6">
            Sistem Informasi Manajemen Presensi Sekolah &copy; 2026
        </footer>
    </div>
</template>