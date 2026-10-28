<script setup lang="ts">
import { ref, onMounted, onUnmounted, nextTick, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { Html5Qrcode } from 'html5-qrcode';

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
    hadir_tepat_waktu: 0, terlambat: 0, sudah_pulang: 0, belum_pulang: 0, total_masuk: 0
});

const lastScanResult = ref<ScanResult | null>(props.lastScanResult ?? null);
const isProcessing = ref(false);
const cameraError = ref('');

let html5Qrcode: Html5Qrcode | null = null;
let resetTimer: number | null = null;

watch(() => props.statistikHariIni, (newVal) => {
    if (newVal) currentStatistik.value = newVal;
});

watch(() => props.lastScanResult, (newVal) => {
    lastScanResult.value = newVal ?? null;
    if (newVal) {
        if (resetTimer) clearTimeout(resetTimer);
        resetTimer = window.setTimeout(() => {
            lastScanResult.value = null;
            isProcessing.value = false;
        }, 3000);
    }
}, { immediate: true });

const startCamera = async () => {
    cameraError.value = '';
    await nextTick();
    try {
        if (!html5Qrcode) html5Qrcode = new Html5Qrcode("reader-pulang");
        if (!html5Qrcode.isScanning) {
            await html5Qrcode.start(
                { facingMode: "environment" },
                { fps: 10, qrbox: { width: 280, height: 280 } },
                (decodedText) => handleScan(decodedText),
                () => {}
            );
        }
    } catch (err) {
        cameraError.value = 'Gagal mengakses kamera. Pastikan izin diberikan dan gunakan HTTPS/localhost.';
        console.error("Camera Error:", err);
    }
};

const stopCamera = async () => {
    if (html5Qrcode && html5Qrcode.isScanning) {
        await html5Qrcode.stop();
    }
};

const handleScan = (code: string) => {
    if (!code.trim() || isProcessing.value) return;
    isProcessing.value = true;
    if (resetTimer) clearTimeout(resetTimer);

    router.post('/pemindai/pulang/proses', {
        barcode_code: code.trim(),
    }, {
        preserveScroll: true,
        preserveState: false,
        onFinish: () => { isProcessing.value = false; },
        onError: (errors) => {
            const errorMsg = Object.values(errors)[0] || 'Terjadi kesalahan.';
            lastScanResult.value = {
                success: false,
                message: Array.isArray(errorMsg) ? errorMsg[0] : errorMsg,
            };
            isProcessing.value = false;
            resetTimer = window.setTimeout(() => { lastScanResult.value = null; }, 3000);
        }
    });
};

onMounted(() => { startCamera(); });
onUnmounted(() => { stopCamera(); if (resetTimer) clearTimeout(resetTimer); });
</script>

<template>
    <Head title="Pemindai Presensi Pulang" />
    <div class="min-h-screen w-full bg-slate-950 text-slate-100 p-4 md:p-6 flex flex-col items-center justify-between">
        <header class="w-full max-w-5xl text-center mb-4">
            <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-transparent bg-clip-text bg-gradient-to-r from-emerald-400 to-teal-400">
                Sistem Pemindai Presensi Pulang Gerbang
            </h1>
            <p class="text-xs md:text-sm text-slate-400 mt-1">Arahkan kartu pelajar ke kamera untuk mencatat <span class="text-emerald-400 font-semibold">Absen Pulang</span></p>
        </header>

        <main class="w-full max-w-5xl grid grid-cols-1 md:grid-cols-12 gap-5 items-start">
            <div class="md:col-span-7 bg-slate-900 border border-emerald-500/30 rounded-2xl p-4 shadow-xl flex flex-col gap-3">
                <div class="text-center">
                    <span class="bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 px-3 py-1 rounded-full text-xs font-bold tracking-wider">
                        KAMERA SCANNER PULANG
                    </span>
                </div>
                <div class="relative w-full aspect-[4/4.5] bg-slate-950 rounded-xl overflow-hidden border border-slate-800 flex items-center justify-center">
                    <div id="reader-pulang" class="w-full h-full"></div>
                </div>
                <div v-if="cameraError" class="bg-rose-950/40 border border-rose-500/50 p-3 rounded-xl text-center text-rose-300 text-xs">
                    {{ cameraError }} <button @click="startCamera" class="ml-2 underline font-bold">Coba Lagi</button>
                </div>
            </div>

            <div class="md:col-span-5 flex flex-col gap-4">
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 shadow-xl">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-3">Status Pemindaian Terakhir</h2>
                    <div v-if="!lastScanResult" class="flex flex-col items-center justify-center py-8 text-slate-500 text-center border border-dashed border-slate-800 rounded-xl">
                        <span class="text-xs">Menunggu scan kartu pulang...</span>
                    </div>
                    <div v-else :class="['p-3 rounded-xl border transition-all duration-300', lastScanResult.success ? 'bg-emerald-950/30 border-emerald-500/50 text-emerald-200' : 'bg-rose-950/30 border-rose-500/50 text-rose-200']">
                        <div class="text-xs font-semibold leading-snug mb-2">{{ lastScanResult.message }}</div>
                        <div v-if="lastScanResult.data?.siswa" class="mt-2 pt-2 border-t border-slate-700/50 text-slate-300 space-y-1 text-[11px]">
                            <div class="flex justify-between"><span class="text-slate-400">Nama:</span><span class="font-bold text-white">{{ lastScanResult.data.siswa.nama }}</span></div>
                            <div class="flex justify-between"><span class="text-slate-400">Kelas:</span><span>{{ lastScanResult.data.siswa.kelas?.nama_kelas || lastScanResult.data.siswa.kelas?.nama || '-' }}</span></div>
                            <div class="flex justify-between" v-if="lastScanResult.data.waktu_pulang"><span class="text-slate-400">Pulang:</span><span class="font-mono text-emerald-300">{{ lastScanResult.data.waktu_pulang }}</span></div>
                        </div>
                    </div>
                </div>

                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 shadow-xl">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-3">Statistik Pulang Hari Ini</h2>
                    <div class="grid grid-cols-2 gap-2 text-center">
                        <div class="bg-slate-950 p-2.5 rounded-xl border border-slate-800/60">
                            <div class="text-[10px] text-slate-400 font-medium uppercase">Sudah Pulang</div>
                            <div class="text-lg font-extrabold text-emerald-400 mt-0.5">{{ currentStatistik.sudah_pulang }}</div>
                        </div>
                        <div class="bg-slate-950 p-2.5 rounded-xl border border-slate-800/60">
                            <div class="text-[10px] text-slate-400 font-medium uppercase">Belum Pulang</div>
                            <div class="text-lg font-extrabold text-amber-400 mt-0.5">{{ currentStatistik.belum_pulang }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
        <footer class="w-full max-w-5xl text-center text-xs text-slate-600 mt-4">Sistem Presensi Sekolah &copy; 2026</footer>
    </div>
</template>