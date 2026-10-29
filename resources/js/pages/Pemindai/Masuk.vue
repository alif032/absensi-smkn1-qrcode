<script setup lang="ts">
import { ref, onMounted, onUnmounted, nextTick, watch } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { Html5Qrcode, Html5QrcodeSupportedFormats } from 'html5-qrcode';

defineOptions({ layout: undefined });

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
    kelas?: {
        nama?: string;
        nama_kelas?: string;
        konsentrasi_keahlian?: { kode?: string; nama?: string };
    };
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
    hadir_tepat_waktu: 0, terlambat: 0, sudah_pulang: 0, belum_pulang: 0, total_masuk: 0
});

const lastScanResult = ref<ScanResult | null>(props.lastScanResult ?? null);
const isSubmitting = ref(false);
const cameraError = ref('');
const manualCode = ref('');

let html5Qrcode: Html5Qrcode | null = null;
let resetTimer: number | null = null;

// Cooldown per-NISN (mencegah 1 kartu yang sama ter-scan ganda, tapi kartu siswa berikutnya langsung diproses 0ms)
const recentScannedCodes = new Map<string, number>();
const COOLDOWN_MS = 3500;

watch(() => props.statistikHariIni, (newVal) => {
    if (newVal) currentStatistik.value = newVal;
});

// Bunyi Beep Sintetis Instan (Web Audio API - Tanpa File MP3)
const playBeep = (success: boolean) => {
    try {
        const AudioCtx = window.AudioContext || (window as unknown as { webkitAudioContext: typeof AudioContext }).webkitAudioContext;
        const ctx = new AudioCtx();
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();

        osc.connect(gain);
        gain.connect(ctx.destination);

        osc.type = success ? 'sine' : 'sawtooth';
        osc.frequency.setValueAtTime(success ? 1046.5 : 240, ctx.currentTime);
        gain.gain.setValueAtTime(0.15, ctx.currentTime);

        osc.start();
        osc.stop(ctx.currentTime + (success ? 0.12 : 0.28));
    } catch {
        // Abaikan jika browser memblokir audio sebelum interaksi
    }
};

const getCsrfToken = (): string => {
    const match = document.cookie.match(new RegExp('(^|;\\s*)XSRF-TOKEN=([^;]*)'));
    return match ? decodeURIComponent(match[2]) : '';
};

const startCamera = async () => {
    cameraError.value = '';
    await nextTick();
    try {
        if (!html5Qrcode) {
            html5Qrcode = new Html5Qrcode('reader-masuk', {
                formatsToSupport: [
                    Html5QrcodeSupportedFormats.CODE_128,
                    Html5QrcodeSupportedFormats.CODE_39,
                    Html5QrcodeSupportedFormats.EAN_13,
                    Html5QrcodeSupportedFormats.QR_CODE,
                ],
                experimentalFeatures: {
                    useBarCodeDetectorIfSupported: true,
                },
                verbose: false,
            });
        }

        if (!html5Qrcode.isScanning) {
            await html5Qrcode.start(
                { facingMode: 'environment' },
                {
                    fps: 25,
                    disableFlip: false,
                    // Area tangkap lebar (88% lebar x 65% tinggi) agar kartu terbaca dari berbagai sudut tanpa harus pas di tengah
                    qrbox: (viewfinderWidth: number, viewfinderHeight: number) => ({
                        width: Math.max(220, Math.floor(viewfinderWidth * 0.88)),
                        height: Math.max(160, Math.floor(viewfinderHeight * 0.65)),
                    }),
                },
                (decodedText) => handleScan(decodedText),
                () => {}
            );
        }
    } catch (err) {
        cameraError.value = 'Gagal mengakses kamera. Pastikan izin diberikan dan gunakan HTTPS/localhost.';
        console.error('Camera Error:', err);
    }
};

const stopCamera = async () => {
    if (html5Qrcode && html5Qrcode.isScanning) {
        try {
            await html5Qrcode.stop();
        } catch (err) {
            console.error('Stop Camera Error:', err);
        }
    }
};

const handleScan = async (rawCode: string) => {
    const code = rawCode.trim();
    if (!code) return;

    const now = Date.now();
    const lastTime = recentScannedCodes.get(code);

    // Jika barcode yang SAMA baru saja di-scan < 3.5 detik lalu, abaikan.
    // Namun jika barcode BERBEDA (siswa berikutnya di antrean), langsung eksekusi detik itu juga!
    if (lastTime && now - lastTime < COOLDOWN_MS) {
        return;
    }

    recentScannedCodes.set(code, now);
    isSubmitting.value = true;

    if (resetTimer) clearTimeout(resetTimer);

    try {
        const response = await fetch('/pemindai/masuk/proses', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-XSRF-TOKEN': getCsrfToken(),
            },
            body: JSON.stringify({ barcode_code: code }),
        });

        const payload = await response.json();

        if (payload.statistikHariIni) {
            currentStatistik.value = payload.statistikHariIni;
        }

        if (payload.lastScanResult) {
            lastScanResult.value = payload.lastScanResult;
            playBeep(Boolean(payload.lastScanResult.success));
        } else {
            lastScanResult.value = {
                success: false,
                message: payload.message || 'Gagal memproses barcode.',
            };
            playBeep(false);
        }
    } catch {
        lastScanResult.value = {
            success: false,
            message: 'Gangguan koneksi jaringan saat memproses presensi.',
        };
        playBeep(false);
    } finally {
        isSubmitting.value = false;
        resetTimer = window.setTimeout(() => {
            lastScanResult.value = null;
        }, 3500);
    }
};

const submitManual = () => {
    if (!manualCode.value.trim()) return;
    const code = manualCode.value.trim();
    manualCode.value = '';
    recentScannedCodes.delete(code);
    handleScan(code);
};

// Listener untuk USB 2D/Laser Barcode Scanner Gun (Plug & Play)
let scannerBuffer = '';
let scannerTimeout: number | null = null;

const handleGlobalKeydown = (e: KeyboardEvent) => {
    const target = e.target as HTMLElement | null;
    if (target && (target.tagName === 'INPUT' || target.tagName === 'TEXTAREA')) {
        return;
    }

    if (e.key === 'Enter' && scannerBuffer.length >= 4) {
        const code = scannerBuffer;
        scannerBuffer = '';
        handleScan(code);
        return;
    }

    if (e.key.length === 1) {
        scannerBuffer += e.key;
        if (scannerTimeout) clearTimeout(scannerTimeout);
        scannerTimeout = window.setTimeout(() => {
            scannerBuffer = '';
        }, 120);
    }
};

onMounted(() => {
    startCamera();
    window.addEventListener('keydown', handleGlobalKeydown);
});

onUnmounted(() => {
    stopCamera();
    window.removeEventListener('keydown', handleGlobalKeydown);
    if (resetTimer) clearTimeout(resetTimer);
});
</script>

<template>
    <Head title="Pemindai Presensi Masuk" />
    <div class="min-h-screen w-full bg-slate-950 text-slate-100 p-3 sm:p-6 flex flex-col items-center justify-between">
        <!-- Top Navigation Bar Responsif -->
        <header class="w-full max-w-5xl flex flex-col sm:flex-row items-center justify-between gap-3 mb-4">
            <div class="text-center sm:text-left">
                <h1 class="text-xl sm:text-2xl md:text-3xl font-extrabold tracking-tight text-transparent bg-clip-text bg-gradient-to-r from-blue-400 to-cyan-400">
                    Pemindai Presensi Masuk Gerbang
                </h1>
                <p class="text-xs sm:text-sm text-slate-400 mt-0.5">
                    Mode Continuous Scan Aktif &mdash; Arahkan kartu pelajar ke area kamera
                </p>
            </div>

            <div class="flex flex-wrap items-center justify-center gap-2 w-full sm:w-auto">
                <Link
                    href="/pemindai/masuk"
                    class="flex-1 sm:flex-initial text-center px-3.5 py-2 rounded-xl text-xs font-bold bg-blue-600 text-white shadow-lg shadow-blue-600/30"
                >
                    Mode Masuk
                </Link>
                <Link
                    href="/pemindai/pulang"
                    class="flex-1 sm:flex-initial text-center px-3.5 py-2 rounded-xl text-xs font-bold bg-slate-800 text-slate-300 hover:bg-slate-700 transition"
                >
                    Mode Pulang
                </Link>
                <Link
                    href="/"
                    class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-slate-900 border border-slate-800 text-slate-400 hover:text-white transition"
                >
                    Beranda
                </Link>
            </div>
        </header>

        <main class="w-full max-w-5xl grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <!-- Kolom Kamera -->
            <div class="lg:col-span-7 bg-slate-900 border border-blue-500/30 rounded-2xl p-3 sm:p-4 shadow-xl flex flex-col gap-3">
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-2 bg-blue-500/10 text-blue-400 border border-blue-500/20 px-3 py-1 rounded-full text-xs font-bold tracking-wider">
                        <span class="h-2 w-2 rounded-full bg-blue-400 animate-ping"></span>
                        KAMERA SCANNER MASUK (25 FPS)
                    </span>
                    <span v-if="isSubmitting" class="text-xs font-semibold text-cyan-400 animate-pulse">
                        Memproses...
                    </span>
                </div>

                <div class="relative w-full aspect-[4/3] bg-slate-950 rounded-xl overflow-hidden border border-slate-800 flex items-center justify-center">
                    <div id="reader-masuk" class="w-full h-full"></div>
                </div>

                <div v-if="cameraError" class="bg-rose-950/40 border border-rose-500/50 p-3 rounded-xl text-center text-rose-300 text-xs">
                    {{ cameraError }}
                    <button type="button" @click="startCamera" class="ml-2 underline font-bold cursor-pointer">
                        Coba Lagi
                    </button>
                </div>

                <!-- Input Cepat Manual / USB Scanner Fallback -->
                <form @submit.prevent="submitManual" class="flex gap-2 pt-1">
                    <input
                        v-model="manualCode"
                        type="text"
                        placeholder="Ketik NISN / Scan via USB Laser..."
                        class="flex-1 rounded-xl bg-slate-950 border border-slate-800 px-3.5 py-2 text-xs text-white placeholder-slate-500 focus:border-blue-500 focus:outline-none"
                    />
                    <button
                        type="submit"
                        class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold transition cursor-pointer shrink-0"
                    >
                        Kirim
                    </button>
                </form>
            </div>

            <!-- Kolom Status & Statistik -->
            <div class="lg:col-span-5 flex flex-col gap-4">
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 shadow-xl">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-3">
                        Status Pemindaian Terakhir
                    </h2>

                    <div
                        v-if="!lastScanResult"
                        class="flex flex-col items-center justify-center py-8 text-slate-500 text-center border border-dashed border-slate-800 rounded-xl"
                    >
                        <span class="text-xs">Siap memindai kartu berikutnya secara beruntun...</span>
                    </div>

                    <div
                        v-else
                        :class="[
                            'p-4 rounded-xl border transition-all duration-150',
                            lastScanResult.success
                                ? 'bg-emerald-950/40 border-emerald-500/60 text-emerald-200'
                                : 'bg-rose-950/40 border-rose-500/60 text-rose-200',
                        ]"
                    >
                        <div class="text-sm font-bold leading-snug mb-2">
                            {{ lastScanResult.message }}
                        </div>
                        <div
                            v-if="lastScanResult.data?.siswa"
                            class="mt-2 pt-2 border-t border-slate-700/60 text-slate-200 space-y-1.5 text-xs"
                        >
                            <div class="flex justify-between gap-2">
                                <span class="text-slate-400">Nama:</span>
                                <span class="font-bold text-white text-right">{{ lastScanResult.data.siswa.nama }}</span>
                            </div>
                            <div class="flex justify-between gap-2" v-if="lastScanResult.data.siswa.nisn">
                                <span class="text-slate-400">NISN:</span>
                                <span class="font-mono">{{ lastScanResult.data.siswa.nisn }}</span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-slate-400">Kelas:</span>
                                <span class="font-semibold text-right">
                                    {{ lastScanResult.data.siswa.kelas?.nama_kelas || lastScanResult.data.siswa.kelas?.nama || '-' }}
                                </span>
                            </div>
                            <div class="flex justify-between gap-2" v-if="lastScanResult.data.waktu_masuk">
                                <span class="text-slate-400">Waktu Masuk:</span>
                                <span class="font-mono text-blue-300 font-bold">{{ lastScanResult.data.waktu_masuk }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 shadow-xl">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-3">
                        Statistik Masuk Hari Ini
                    </h2>
                    <div class="grid grid-cols-3 gap-2 text-center">
                        <div class="bg-slate-950 p-2.5 rounded-xl border border-slate-800/60">
                            <div class="text-[10px] text-slate-400 font-medium uppercase">Tepat Waktu</div>
                            <div class="text-lg font-extrabold text-blue-400 mt-0.5">{{ currentStatistik.hadir_tepat_waktu }}</div>
                        </div>
                        <div class="bg-slate-950 p-2.5 rounded-xl border border-slate-800/60">
                            <div class="text-[10px] text-slate-400 font-medium uppercase">Terlambat</div>
                            <div class="text-lg font-extrabold text-amber-400 mt-0.5">{{ currentStatistik.terlambat }}</div>
                        </div>
                        <div class="bg-slate-950 p-2.5 rounded-xl border border-slate-800/60">
                            <div class="text-[10px] text-slate-400 font-medium uppercase">Total Masuk</div>
                            <div class="text-lg font-extrabold text-emerald-400 mt-0.5">{{ currentStatistik.total_masuk }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </main>

        <footer class="w-full max-w-5xl text-center text-xs text-slate-600 mt-4">
            Sistem Presensi Sekolah &copy; {{ new Date().getFullYear() }}
        </footer>
    </div>
</template>