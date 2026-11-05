<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    FileSpreadsheet,
    UploadCloud,
    CheckCircle2,
    AlertCircle,
    RefreshCw,
    X,
    FolderOpen,
    CalendarRange,
    ShieldCheck,
    Download,
    AlertTriangle,
} from 'lucide-vue-next';
import { computed, onUnmounted, ref } from 'vue';

interface TahunAjaranItem {
    id: number;
    nama: string;
    is_active: boolean;
}

const props = defineProps<{
    tahunAktif?: TahunAjaranItem | null;
    totalSiswaExisting?: number;
    xiiBelumDievaluasiCount?: number;
    angkatanXiiTertahan?: string | null;
}>();

const page = usePage();
const flashSuccess = computed(() => (page.props.flash as any)?.success);
const flashError = computed(() => (page.props.flash as any)?.error);
const importSummary = computed(() => (page.props.flash as any)?.import_summary);

const form = useForm({
    file_gabungan: null as File | null,
    file_siswa: null as File | null,
    file_program: null as File | null,
    file_pegawai: null as File | null,
});

const showConfirmCohortModal = ref(false);

// Timer Detik Berjalan untuk Full-Screen Loading Overlay
const elapsedSeconds = ref(0);
let timerInterval: ReturnType<typeof setInterval> | null = null;

const startTimer = () => {
    elapsedSeconds.value = 0;
    if (timerInterval) clearInterval(timerInterval);
    timerInterval = setInterval(() => {
        elapsedSeconds.value += 1;
    }, 1000);
};

const stopTimer = () => {
    if (timerInterval) {
        clearInterval(timerInterval);
        timerInterval = null;
    }
};

onUnmounted(() => {
    stopTimer();
});

// Pratinjau Tahun Angkatan (Cohort) terkunci pada Tahun Ajaran Aktif Berjalan
const cohortPreview = computed(() => {
    const namaTa = props.tahunAktif?.nama || `${new Date().getFullYear()}/${new Date().getFullYear() + 1}`;
    const match = namaTa.match(/(\d{4})/);
    const baseYear = match ? parseInt(match[1], 10) : new Date().getFullYear();

    return {
        tahunAjaranLabel: namaTa,
        kelasX: `${baseYear}/${baseYear + 1}`,
        kelasXI: `${baseYear - 1}/${baseYear}`,
        kelasXII: `${baseYear - 2}/${baseYear - 1}`,
    };
});

const inputGabunganRef = ref<HTMLInputElement | null>(null);
const inputSiswaRef = ref<HTMLInputElement | null>(null);
const inputProgramRef = ref<HTMLInputElement | null>(null);
const inputPegawaiRef = ref<HTMLInputElement | null>(null);

const handleFileChange = (
    field: 'file_gabungan' | 'file_siswa' | 'file_program' | 'file_pegawai',
    event: Event,
) => {
    const target = event.target as HTMLInputElement;
    if (target.files && target.files.length > 0) {
        form[field] = target.files[0];
    }
};

const clearFile = (
    field: 'file_gabungan' | 'file_siswa' | 'file_program' | 'file_pegawai',
    inputRef: HTMLInputElement | null,
) => {
    form[field] = null;
    if (inputRef) {
        inputRef.value = '';
    }
};

const formatFileSize = (bytes?: number) => {
    if (!bytes) return '0 KB';
    const kb = bytes / 1024;
    if (kb < 1024) return `${kb.toFixed(1)} KB`;
    return `${(kb / 1024).toFixed(2)} MB`;
};

const hasAnyFileSelected = computed(() => {
    return Boolean(
        form.file_gabungan ||
            form.file_siswa ||
            form.file_program ||
            form.file_pegawai,
    );
});

const hasValidationErrors = computed(() => {
    return Object.keys(form.errors).length > 0;
});

const openConfirmImporModal = () => {
    if (!hasAnyFileSelected.value) return;
    showConfirmCohortModal.value = true;
};

const executeConfirmedImpor = () => {
    showConfirmCohortModal.value = false;
    startTimer();

    form.post('/master-impor/proses', {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            form.reset();
            if (inputGabunganRef.value) inputGabunganRef.value.value = '';
            if (inputSiswaRef.value) inputSiswaRef.value.value = '';
            if (inputProgramRef.value) inputProgramRef.value.value = '';
            if (inputPegawaiRef.value) inputPegawaiRef.value.value = '';
        },
        onFinish: () => {
            stopTimer();
        },
    });
};

const showResetModal = ref(false);
const resetForm = useForm({
    konfirmasi: '',
});

const submitReset = () => {
    resetForm.post('/master-impor/reset', {
        preserveScroll: true,
        onSuccess: () => {
            showResetModal.value = false;
            resetForm.reset();
        },
    });
};
</script>

<template>
    <Head title="Pusat Impor Data Master" />

    <div class="mx-auto max-w-5xl space-y-6 p-4 sm:p-6">
        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                    Pusat Impor Data Master Excel
                </h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    1 kali unggah otomatis memproses siswa baru, menaikkan kelas siswa lama, dan mengarsipkan histori Wali Kelas.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    v-if="totalSiswaExisting && totalSiswaExisting > 0"
                    href="/master-impor/simulasi-kenaikan"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-indigo-200 dark:border-indigo-800 bg-indigo-50 dark:bg-indigo-950/50 px-3.5 py-2 text-xs font-bold text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 transition"
                    title="Unduh file Excel simulasi di mana siswa Kelas X naik ke XI, XI naik ke XII, ditambah sampel siswa baru & pindahan"
                >
                    <Download class="size-3.5" />
                    <span>Unduh Excel Simulasi Kenaikan Kelas</span>
                </a>
                <Link
                    href="/siswa"
                    class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-4 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 transition"
                >
                    Lihat Data Siswa &rarr;
                </Link>
            </div>
        </div>

        <!-- Peringatan Jika Masih Ada Siswa Kelas XII yang Belum Diluluskan -->
        <div
            v-if="xiiBelumDievaluasiCount && xiiBelumDievaluasiCount > 0"
            class="rounded-2xl border border-amber-300 bg-amber-50/90 dark:bg-amber-950/40 dark:border-amber-800 p-4 text-xs text-amber-900 dark:text-amber-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
        >
            <div class="flex items-start gap-3">
                <AlertTriangle class="size-5 shrink-0 text-amber-600 dark:text-amber-400 mt-0.5" />
                <div class="space-y-0.5">
                    <p class="font-bold text-sm">
                        Perhatian Sebelum Mengimpor Kenaikan Kelas Tahun Ajaran Baru:
                    </p>
                    <p class="leading-relaxed">
                        Saat ini masih terdapat <strong>{{ xiiBelumDievaluasiCount }} siswa aktif Tingkat XII</strong>
                        <span v-if="angkatanXiiTertahan">(Angkatan {{ angkatanXiiTertahan }})</span>
                        yang belum dievaluasi kelulusannya pada periode berjalan. Jika Anda hendak mengimpor kenaikan kelas tahun ajaran baru, luluskan angkatan Kelas XII lama terlebih dahulu agar rombel Kelas XII tidak bercampur.
                    </p>
                </div>
            </div>
            <Link
                href="/akademik/riwayat-kelas"
                class="shrink-0 rounded-xl bg-amber-600 hover:bg-amber-700 px-4 py-2 text-xs font-bold text-white shadow-xs transition text-center"
            >
                Ke Menu Kelulusan Angkatan &rarr;
            </Link>
        </div>

        <!-- Flash Success & Summary -->
        <div
            v-if="flashSuccess"
            class="rounded-2xl border border-emerald-300 bg-emerald-50 dark:bg-emerald-950/40 dark:border-emerald-800 p-4 text-sm text-emerald-900 dark:text-emerald-200 shadow-sm space-y-3"
        >
            <div class="flex items-start gap-3">
                <CheckCircle2 class="size-5 shrink-0 text-emerald-600 dark:text-emerald-400 mt-0.5" />
                <div class="font-semibold">{{ flashSuccess }}</div>
            </div>

            <div v-if="importSummary" class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
                <div class="rounded-xl bg-white/80 dark:bg-slate-900/80 p-3 border border-emerald-200 dark:border-emerald-800/60">
                    <div class="text-xs text-slate-500">Data Siswa Diproses</div>
                    <div class="text-xl font-extrabold text-emerald-600">{{ importSummary.siswa }} Baris</div>
                </div>
                <div class="rounded-xl bg-white/80 dark:bg-slate-900/80 p-3 border border-emerald-200 dark:border-emerald-800/60">
                    <div class="text-xs text-slate-500">Konsentrasi &amp; Rombel</div>
                    <div class="text-xl font-extrabold text-indigo-600">
                        {{ importSummary.program }} Jurusan ({{ importSummary.rombel || 0 }} Rombel)
                    </div>
                </div>
                <div class="rounded-xl bg-white/80 dark:bg-slate-900/80 p-3 border border-emerald-200 dark:border-emerald-800/60">
                    <div class="text-xs text-slate-500">Data Pegawai Terdeteksi</div>
                    <div class="text-xl font-extrabold text-amber-600">{{ importSummary.pegawai }} Baris</div>
                </div>
            </div>

            <div
                v-if="importSummary?.anomalies?.length"
                class="mt-3 rounded-xl border border-amber-300 bg-amber-50 dark:bg-amber-950/50 dark:border-amber-800 p-3 text-xs text-amber-900 dark:text-amber-200 space-y-1"
            >
                <div class="font-bold">Catatan Deteksi Anomali Data Excel ({{ importSummary.anomalies.length }} baris tetap diselamatkan):</div>
                <ul class="list-disc pl-4 space-y-0.5">
                    <li v-for="(note, idx) in importSummary.anomalies" :key="idx">{{ note }}</li>
                </ul>
            </div>
        </div>

        <!-- Flash Error / Validation Errors -->
        <div
            v-if="flashError || hasValidationErrors"
            class="rounded-2xl border border-rose-300 bg-rose-50 dark:bg-rose-950/40 dark:border-rose-800 p-4 text-sm text-rose-900 dark:text-rose-200 shadow-sm space-y-2"
        >
            <div class="flex items-start gap-3">
                <AlertCircle class="size-5 shrink-0 text-rose-600 dark:text-rose-400 mt-0.5" />
                <div class="space-y-1">
                    <p v-if="flashError" class="font-semibold">{{ flashError }}</p>
                    <ul v-if="hasValidationErrors" class="list-disc pl-4 text-xs space-y-1">
                        <li v-for="(err, key) in form.errors" :key="key">{{ err }}</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Main Form Card -->
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 dark:border-slate-800 px-6 py-4">
                <h2 class="font-semibold text-base text-slate-900 dark:text-white flex items-center gap-2">
                    <FileSpreadsheet class="size-5 text-indigo-600 dark:text-indigo-400" />
                    <span>Formulir Unggah Berkas Master (.xlsx, .xls, .csv)</span>
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Tidak perlu mengunggah 2 kali: sistem otomatis membedakan siswa baru Kelas X, siswa lama yang naik kelas (X &rarr; XI, XI &rarr; XII), dan siswa pindahan dalam 1 proses terpadu.
                </p>
            </div>

            <form @submit.prevent="openConfirmImporModal" class="p-6 space-y-6">
                <!-- PANEL PENGUNCI TAHUN AJARAN AKTIF & SKEMA ANGKATAN OTOMATIS -->
                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 p-5 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="flex items-center gap-2 text-sm font-bold text-slate-800 dark:text-slate-100">
                            <CalendarRange class="size-4 text-indigo-600 dark:text-indigo-400" />
                            <span>Target Tahun Ajaran Aktif Berjalan:</span>
                            <span class="rounded-lg bg-emerald-100 dark:bg-emerald-950/60 border border-emerald-300 dark:border-emerald-800 px-2.5 py-0.5 font-mono text-sm font-extrabold text-emerald-800 dark:text-emerald-300">
                                {{ cohortPreview.tahunAjaranLabel }} (Terkunci)
                            </span>
                        </div>
                        <Link
                            href="/tahun-ajaran"
                            class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:underline"
                        >
                            Ubah Tahun Ajaran Aktif &rarr;
                        </Link>
                    </div>

                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                        Seluruh data yang diimpor dikunci secara otomatis ke Tahun Ajaran Aktif <strong>{{ cohortPreview.tahunAjaranLabel }}</strong>. Bagi siswa yang <strong>belum terdaftar</strong> di database, Tahun Angkatan masuknya dihitung otomatis:
                    </p>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="rounded-xl border border-indigo-200 dark:border-indigo-900/60 bg-white dark:bg-slate-900 px-3.5 py-2.5">
                            <span class="text-[11px] font-semibold text-slate-500 block">Siswa Baru Tingkat X</span>
                            <span class="text-sm font-extrabold text-indigo-600 dark:text-indigo-400">
                                Angkatan {{ cohortPreview.kelasX }}
                            </span>
                        </div>
                        <div class="rounded-xl border border-indigo-200 dark:border-indigo-900/60 bg-white dark:bg-slate-900 px-3.5 py-2.5">
                            <span class="text-[11px] font-semibold text-slate-500 block">Siswa Baru Tingkat XI (Mundur 1 Thn)</span>
                            <span class="text-sm font-extrabold text-indigo-600 dark:text-indigo-400">
                                Angkatan {{ cohortPreview.kelasXI }}
                            </span>
                        </div>
                        <div class="rounded-xl border border-indigo-200 dark:border-indigo-900/60 bg-white dark:bg-slate-900 px-3.5 py-2.5">
                            <span class="text-[11px] font-semibold text-slate-500 block">Siswa Baru Tingkat XII (Mundur 2 Thn)</span>
                            <span class="text-sm font-extrabold text-indigo-600 dark:text-indigo-400">
                                Angkatan {{ cohortPreview.kelasXII }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- OPSI A: FILE GABUNGAN -->
                <div class="rounded-2xl border-2 border-dashed border-indigo-300 dark:border-indigo-800 bg-indigo-50/50 dark:bg-indigo-950/20 p-6 transition hover:border-indigo-500">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="space-y-1">
                            <span class="inline-flex items-center rounded-md bg-indigo-600 px-2.5 py-0.5 text-[11px] font-bold text-white uppercase tracking-wide">
                                Direkomendasikan (Opsi A)
                            </span>
                            <h3 class="text-base font-bold text-slate-900 dark:text-white pt-1">
                                Unggah 1 File Excel Gabungan (Multi-Sheet)
                            </h3>
                            <p class="text-xs text-slate-600 dark:text-slate-400">
                                Gunakan kotak ini jika file Excel sekolah Anda sudah berisi sheet Siswa, Program Keahlian, dan Pegawai dalam 1 file.
                            </p>
                        </div>

                        <div class="shrink-0">
                            <input
                                ref="inputGabunganRef"
                                id="input-file-gabungan"
                                type="file"
                                accept=".xlsx,.xls,.csv"
                                class="hidden"
                                @change="(e) => handleFileChange('file_gabungan', e)"
                            />
                            <label
                                for="input-file-gabungan"
                                class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 px-5 py-3 text-xs font-bold text-white shadow-md shadow-indigo-600/20 transition cursor-pointer"
                            >
                                <FolderOpen class="size-4" />
                                <span>{{ form.file_gabungan ? 'Ganti File Excel' : 'Pilih File Gabungan...' }}</span>
                            </label>
                        </div>
                    </div>

                    <div
                        v-if="form.file_gabungan"
                        class="mt-4 flex items-center justify-between gap-3 rounded-xl bg-white dark:bg-slate-900 border border-indigo-200 dark:border-indigo-800 px-4 py-3 shadow-xs"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <FileSpreadsheet class="size-5 text-emerald-600 shrink-0" />
                            <div class="truncate">
                                <p class="text-xs font-bold text-slate-900 dark:text-white truncate">
                                    {{ form.file_gabungan.name }}
                                </p>
                                <p class="text-[11px] text-slate-500">
                                    Ukuran: {{ formatFileSize(form.file_gabungan.size) }} &bull; Siap diimpor
                                </p>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="clearFile('file_gabungan', inputGabunganRef)"
                            class="rounded-lg p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600 transition cursor-pointer"
                            title="Batal pilih file"
                        >
                            <X class="size-4" />
                        </button>
                    </div>
                </div>

                <div class="relative flex py-1 items-center">
                    <div class="flex-grow border-t border-slate-200 dark:border-slate-800"></div>
                    <span class="flex-shrink mx-4 text-xs font-semibold uppercase tracking-wider text-slate-400">
                        Atau Unggah File Terpisah (Opsi B)
                    </span>
                    <div class="flex-grow border-t border-slate-200 dark:border-slate-800"></div>
                </div>

                <!-- OPSI B: 3 KOTAK FILE TERPISAH -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="rounded-xl border border-slate-200 dark:border-slate-800 p-4 flex flex-col justify-between gap-3 bg-slate-50/60 dark:bg-slate-800/30">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200 block">
                                1. File Khusus Siswa
                            </span>
                            <p class="text-[11px] text-slate-500 mt-0.5">
                                Kolom: NIS, NISN, Kelas, Nama, JK, Tempat Lahir, Agama.
                            </p>
                        </div>

                        <div>
                            <input
                                ref="inputSiswaRef"
                                id="input-file-siswa"
                                type="file"
                                accept=".xlsx,.xls,.csv"
                                class="hidden"
                                @change="(e) => handleFileChange('file_siswa', e)"
                            />
                            <label
                                for="input-file-siswa"
                                class="flex items-center justify-center gap-2 w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 hover:bg-slate-100 dark:hover:bg-slate-800 px-3 py-2.5 text-xs font-semibold text-slate-700 dark:text-slate-200 shadow-2xs transition cursor-pointer"
                            >
                                <UploadCloud class="size-4 text-indigo-600" />
                                <span>{{ form.file_siswa ? 'Ganti File Siswa' : 'Pilih File Siswa...' }}</span>
                            </label>

                            <div v-if="form.file_siswa" class="mt-2 flex items-center justify-between gap-2 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 px-2.5 py-1.5 text-[11px] text-emerald-800 dark:text-emerald-300">
                                <span class="truncate font-medium">{{ form.file_siswa.name }}</span>
                                <button type="button" @click="clearFile('file_siswa', inputSiswaRef)" class="text-rose-500 font-bold">&times;</button>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 dark:border-slate-800 p-4 flex flex-col justify-between gap-3 bg-slate-50/60 dark:bg-slate-800/30">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200 block">
                                2. File Program Keahlian
                            </span>
                            <p class="text-[11px] text-slate-500 mt-0.5">
                                Kolom: Bidang, Program, Kode PK, Konsentrasi, Kode KK, Rombel X/XI/XII.
                            </p>
                        </div>

                        <div>
                            <input
                                ref="inputProgramRef"
                                id="input-file-program"
                                type="file"
                                accept=".xlsx,.xls,.csv"
                                class="hidden"
                                @change="(e) => handleFileChange('file_program', e)"
                            />
                            <label
                                for="input-file-program"
                                class="flex items-center justify-center gap-2 w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 hover:bg-slate-100 dark:hover:bg-slate-800 px-3 py-2.5 text-xs font-semibold text-slate-700 dark:text-slate-200 shadow-2xs transition cursor-pointer"
                            >
                                <UploadCloud class="size-4 text-indigo-600" />
                                <span>{{ form.file_program ? 'Ganti File Program' : 'Pilih File Program...' }}</span>
                            </label>

                            <div v-if="form.file_program" class="mt-2 flex items-center justify-between gap-2 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 px-2.5 py-1.5 text-[11px] text-emerald-800 dark:text-emerald-300">
                                <span class="truncate font-medium">{{ form.file_program.name }}</span>
                                <button type="button" @click="clearFile('file_program', inputProgramRef)" class="text-rose-500 font-bold">&times;</button>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 dark:border-slate-800 p-4 flex flex-col justify-between gap-3 bg-slate-50/60 dark:bg-slate-800/30">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200 block">
                                3. File Data Pegawai
                            </span>
                            <p class="text-[11px] text-slate-500 mt-0.5">
                                Kolom: Kode Pegawai, Nama Lengkap, Status Pegawai, Tipe Pegawai.
                            </p>
                        </div>

                        <div>
                            <input
                                ref="inputPegawaiRef"
                                id="input-file-pegawai"
                                type="file"
                                accept=".xlsx,.xls,.csv"
                                class="hidden"
                                @change="(e) => handleFileChange('file_pegawai', e)"
                            />
                            <label
                                for="input-file-pegawai"
                                class="flex items-center justify-center gap-2 w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 hover:bg-slate-100 dark:hover:bg-slate-800 px-3 py-2.5 text-xs font-semibold text-slate-700 dark:text-slate-200 shadow-2xs transition cursor-pointer"
                            >
                                <UploadCloud class="size-4 text-indigo-600" />
                                <span>{{ form.file_pegawai ? 'Ganti File Pegawai' : 'Pilih File Pegawai...' }}</span>
                            </label>

                            <div v-if="form.file_pegawai" class="mt-2 flex items-center justify-between gap-2 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 px-2.5 py-1.5 text-[11px] text-emerald-800 dark:text-emerald-300">
                                <span class="truncate font-medium">{{ form.file_pegawai.name }}</span>
                                <button type="button" @click="clearFile('file_pegawai', inputPegawaiRef)" class="text-rose-500 font-bold">&times;</button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Submit Action Bar -->
                <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-4 border-t border-slate-100 dark:border-slate-800">
                    <span class="text-xs text-slate-500">
                        {{ hasAnyFileSelected ? 'Berkas siap diproses. Klik tombol di kanan untuk meninjau konfirmasi.' : 'Belum ada berkas Excel yang dipilih.' }}
                    </span>
                    <button
                        type="submit"
                        :disabled="form.processing || !hasAnyFileSelected"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-6 py-3 text-sm font-bold text-white shadow-md shadow-emerald-600/20 hover:bg-emerald-700 transition disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
                    >
                        <RefreshCw class="size-4" :class="{ 'animate-spin': form.processing }" />
                        <span>{{ form.processing ? 'Sedang Memproses Data...' : 'Mulai Impor Data Master' }}</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Zona Berbahaya: Reset / Kosongkan Data Master -->
        <div class="rounded-2xl border border-rose-200 dark:border-rose-900/60 bg-rose-50/40 dark:bg-rose-950/20 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h3 class="text-sm font-bold text-rose-700 dark:text-rose-400">
                    Reset / Kosongkan Seluruh Data Hasil Impor
                </h3>
                <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">
                    Gunakan fitur ini jika Anda ingin menghapus seluruh data Siswa, Kelas/Rombel, dan Jurusan yang sudah terinput untuk melakukan uji impor ulang dari nol.
                </p>
            </div>
            <button
                type="button"
                @click="showResetModal = true"
                class="shrink-0 rounded-xl bg-rose-600 hover:bg-rose-700 px-4 py-2.5 text-xs font-bold text-white shadow-xs transition cursor-pointer"
            >
                Kosongkan Data Master...
            </button>
        </div>

        <!-- Modal Konfirmasi Ketat Reset Data -->
        <div v-if="showResetModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-xs">
            <div class="w-full max-w-md rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 shadow-2xl space-y-4">
                <h3 class="text-lg font-bold text-rose-600 dark:text-rose-400">
                    Konfirmasi Kosongkan Data Master
                </h3>
                <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                    Tindakan ini akan menghapus seluruh data <strong>Siswa, Kelas/Rombel, Konsentrasi, Program, dan Bidang Keahlian</strong>. Untuk melanjutkan, ketik kalimat berikut dengan huruf kapital:
                    <code class="block mt-2 rounded bg-slate-100 dark:bg-slate-800 p-2 font-mono font-bold text-center text-rose-600 select-all">RESET DATA MASTER</code>
                </p>
                <form @submit.prevent="submitReset" class="space-y-4">
                    <div>
                        <input
                            v-model="resetForm.konfirmasi"
                            type="text"
                            placeholder="Ketik RESET DATA MASTER"
                            class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-transparent px-3.5 py-2.5 text-sm font-mono dark:text-white focus:border-rose-500 focus:outline-none"
                        />
                        <p v-if="resetForm.errors.konfirmasi" class="mt-1 text-xs text-rose-500">
                            {{ resetForm.errors.konfirmasi }}
                        </p>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button
                            type="button"
                            @click="showResetModal = false; resetForm.reset()"
                            class="rounded-xl border border-slate-300 dark:border-slate-700 px-4 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300 cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="resetForm.processing || resetForm.konfirmasi !== 'RESET DATA MASTER'"
                            class="rounded-xl bg-rose-600 hover:bg-rose-700 px-4 py-2 text-xs font-bold text-white disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
                        >
                            {{ resetForm.processing ? 'Menghapus...' : 'Ya, Hapus Semua Data' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Konfirmasi Validasi Tahun Ajaran Aktif & Skema Angkatan Sebelum Impor -->
        <div
            v-if="showConfirmCohortModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-xs"
        >
            <div class="w-full max-w-lg rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 shadow-2xl space-y-4">
                <div class="flex items-start gap-3">
                    <div class="rounded-xl bg-indigo-50 dark:bg-indigo-950/60 p-2.5 text-indigo-600 dark:text-indigo-400 shrink-0">
                        <ShieldCheck class="size-6" />
                    </div>
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900 dark:text-white">
                            Konfirmasi Tahun Ajaran Aktif &amp; Pemrosesan Terpadu
                        </h3>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            Pastikan Tahun Ajaran Aktif di bawah ini sudah sesuai sebelum berkas Excel diproses.
                        </p>
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50 p-4 space-y-2.5 text-xs">
                    <div class="flex justify-between items-center border-b border-slate-200 dark:border-slate-700 pb-2">
                        <span class="text-slate-500">Tahun Ajaran Aktif (Acuan Sistem):</span>
                        <span class="font-extrabold text-emerald-600 dark:text-emerald-400 font-mono text-sm">
                            {{ cohortPreview.tahunAjaranLabel }}
                        </span>
                    </div>

                    <p class="font-bold text-slate-700 dark:text-slate-300 pt-1">
                        Otomatisasi yang Akan Dijalankan dalam 1 Proses:
                    </p>
                    <ul class="space-y-1.5 pl-4 list-disc text-slate-600 dark:text-slate-300">
                        <li>
                            <strong>Siswa Baru (Belum Ada di DB):</strong> Dikunci ke Angkatan
                            <strong>{{ cohortPreview.kelasX }}</strong> (Kelas X),
                            <strong>{{ cohortPreview.kelasXI }}</strong> (Kelas XI), atau
                            <strong>{{ cohortPreview.kelasXII }}</strong> (Kelas XII).
                        </li>
                        <li>
                            <strong>Siswa Lama (Naik Kelas):</strong> Kelas &amp; Wali Kelas lama otomatis di-snapshot ke Riwayat Kelas, lalu kelas siswa diperbarui ke kelas baru. Angkatan awal siswa tetap terjaga.
                        </li>
                        <li>
                            <strong>Deteksi Siswa Pindahan:</strong> Jika sistem sudah memiliki histori tahun ajaran sebelumnya dan ada NISN baru masuk langsung di Kelas XI/XII, otomatis diberi catatan <em>"Kemungkinan Siswa Pindahan"</em>.
                        </li>
                    </ul>
                </div>

                <div class="flex justify-end gap-2.5 pt-2">
                    <button
                        type="button"
                        @click="showConfirmCohortModal = false"
                        class="rounded-xl border border-slate-300 dark:border-slate-700 px-4 py-2.5 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="executeConfirmedImpor"
                        class="rounded-xl bg-emerald-600 hover:bg-emerald-700 px-5 py-2.5 text-xs font-bold text-white shadow-sm cursor-pointer"
                    >
                        Ya, Konfirmasi &amp; Mulai Impor
                    </button>
                </div>
            </div>
        </div>

        <!-- FULL-SCREEN LOADING OVERLAY SAAT IMPOR RIBUAN BARIS BERJALAN -->
        <Teleport to="body">
            <div
                v-if="form.processing"
                class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/75 p-4 backdrop-blur-sm"
            >
                <div class="w-full max-w-md rounded-3xl border border-slate-800 bg-white dark:bg-slate-900 p-7 text-center shadow-2xl space-y-4">
                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-indigo-50 dark:bg-indigo-950/80 text-indigo-600 dark:text-indigo-400">
                        <RefreshCw class="size-8 animate-spin" />
                    </div>

                    <div class="space-y-1.5">
                        <h3 class="text-lg font-extrabold text-slate-900 dark:text-white">
                            Sedang Memproses Ribuan Data Excel...
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                            Sistem sedang memetakan Jurusan, Rombel, menyinkronkan Kenaikan Kelas, serta membekukan Snapshot Histori &amp; Wali Kelas pada <strong>T.A. {{ cohortPreview.tahunAjaranLabel }}</strong>.
                        </p>
                    </div>

                    <div class="rounded-2xl border border-indigo-100 dark:border-indigo-900/60 bg-indigo-50/60 dark:bg-indigo-950/30 py-3 px-4">
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">
                            Waktu Pemrosesan Berjalan
                        </div>
                        <div class="mt-0.5 font-mono text-2xl font-extrabold text-indigo-700 dark:text-indigo-300">
                            {{ elapsedSeconds }} Detik
                        </div>
                    </div>

                    <p class="text-[11px] font-semibold text-amber-600 dark:text-amber-400">
                        Mohon tunggu dan jangan menutup atau me-refresh halaman ini hingga proses selesai.
                    </p>
                </div>
            </div>
        </Teleport>
    </div>
</template>