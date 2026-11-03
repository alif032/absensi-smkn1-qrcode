<script setup>
import { ref, watch, computed } from 'vue';
import { Head, router, useForm, usePage, Link } from '@inertiajs/vue3';
import debounce from 'lodash/debounce';
import {
    CalendarOff,
    CalendarCheck2,
    Plus,
    Search,
    Pencil,
    Trash2,
    CalendarRange,
    Info,
} from 'lucide-vue-next';

const props = defineProps({
    hariLiburList: {
        type: Object,
        default: () => ({ data: [], links: [] }),
    },
    statusHariIni: {
        type: Object,
        default: null,
    },
    filters: {
        type: Object,
        default: () => ({ tahun: String(new Date().getFullYear()), kategori: '', search: '' }),
    },
});

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success);
const flashError = computed(() => page.props.flash?.error);

// State Filter & Pencarian
const currentYear = new Date().getFullYear();
const yearOptions = [
    currentYear - 1,
    currentYear,
    currentYear + 1,
    currentYear + 2,
];

const searchQuery = ref(props.filters?.search || '');
const selectedTahun = ref(props.filters?.tahun ?? String(currentYear));
const selectedKategori = ref(props.filters?.kategori || '');

const applyFilter = debounce(() => {
    router.get(
        '/hari-libur',
        {
            tahun: selectedTahun.value || 'semua',
            kategori: selectedKategori.value || undefined,
            search: searchQuery.value || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}, 300);

watch([searchQuery, selectedTahun, selectedKategori], () => {
    applyFilter();
});

const resetFilter = () => {
    searchQuery.value = '';
    selectedTahun.value = String(currentYear);
    selectedKategori.value = '';
    router.get('/hari-libur', { tahun: String(currentYear) }, { preserveState: true, replace: true });
};

// State Modal Tambah / Edit Hari Libur
const showModal = ref(false);
const isEdit = ref(false);
const selectedId = ref(null);

const form = useForm({
    nama: '',
    kategori: 'nasional',
    tanggal_mulai: '',
    tanggal_selesai: '',
    keterangan: '',
});

// Otomatis sesuaikan tanggal_selesai jika tanggal_mulai diubah dan tanggal_selesai masih kosong atau lebih kecil
watch(
    () => form.tanggal_mulai,
    (newStart) => {
        if (!newStart) return;
        if (!form.tanggal_selesai || form.tanggal_selesai < newStart) {
            form.tanggal_selesai = newStart;
        }
    },
);

const openCreateModal = () => {
    isEdit.value = false;
    selectedId.value = null;
    form.reset();
    form.clearErrors();

    const todayStr = new Date().toISOString().substring(0, 10);
    form.tanggal_mulai = todayStr;
    form.tanggal_selesai = todayStr;
    form.kategori = 'nasional';
    showModal.value = true;
};

const openEditModal = (item) => {
    if (!item) return;
    isEdit.value = true;
    selectedId.value = item.id;
    form.nama = item.nama || '';
    form.kategori = item.kategori || 'nasional';
    form.tanggal_mulai = item.tanggal_mulai ? String(item.tanggal_mulai).substring(0, 10) : '';
    form.tanggal_selesai = item.tanggal_selesai ? String(item.tanggal_selesai).substring(0, 10) : '';
    form.keterangan = item.keterangan || '';
    form.clearErrors();
    showModal.value = true;
};

const closeModal = () => {
    showModal.value = false;
    form.reset();
    form.clearErrors();
};

const submitForm = () => {
    if (isEdit.value && selectedId.value) {
        form.put(`/hari-libur/${selectedId.value}`, {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    } else {
        form.post('/hari-libur', {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    }
};

const deleteHariLibur = (item) => {
    if (!item) return;
    if (confirm(`Apakah Anda yakin ingin menghapus jadwal libur "${item.nama}"?`)) {
        router.delete(`/hari-libur/${item.id}`, {
            preserveScroll: true,
        });
    }
};

// Helper Format Tanggal & Kalkulasi Durasi Hari
const formatTanggalIndo = (dateStr) => {
    if (!dateStr) return '-';
    const clean = String(dateStr).substring(0, 10);
    const d = new Date(`${clean}T00:00:00`);
    if (Number.isNaN(d.getTime())) return dateStr;

    return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    }).format(d);
};

const hitungDurasiHari = (mulaiStr, selesaiStr) => {
    if (!mulaiStr) return 1;
    const s = new Date(`${String(mulaiStr).substring(0, 10)}T00:00:00`);
    const e = selesaiStr
        ? new Date(`${String(selesaiStr).substring(0, 10)}T00:00:00`)
        : s;

    const diffTime = e.getTime() - s.getTime();
    const diffDays = Math.round(diffTime / (1000 * 60 * 60 * 24)) + 1;
    return diffDays > 0 ? diffDays : 1;
};

const getStatusWaktu = (mulaiStr, selesaiStr) => {
    const today = new Date().toISOString().substring(0, 10);
    const start = String(mulaiStr || '').substring(0, 10);
    const end = String(selesaiStr || mulaiStr || '').substring(0, 10);

    if (today >= start && today <= end) {
        return { label: 'Sedang Berlangsung', color: 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800' };
    }
    if (today < start) {
        return { label: 'Akan Datang', color: 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800' };
    }
    return { label: 'Sudah Lewat', color: 'bg-gray-100 text-gray-500 border-gray-200 dark:bg-gray-800 dark:text-gray-400 dark:border-gray-700' };
};

const getKategoriBadge = (kategori) => {
    switch (kategori) {
        case 'nasional':
            return {
                label: 'Libur Nasional',
                class: 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800',
            };
        case 'cuti_bersama':
            return {
                label: 'Cuti Bersama',
                class: 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800',
            };
        default:
            return {
                label: 'Libur Sekolah / Akademik',
                class: 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-950/40 dark:text-indigo-300 dark:border-indigo-800',
            };
    }
};

// Hitung estimasi durasi di dalam modal secara real-time
const durasiModal = computed(() => {
    if (!form.tanggal_mulai) return 0;
    return hitungDurasiHari(form.tanggal_mulai, form.tanggal_selesai || form.tanggal_mulai);
});
</script>

<template>
    <Head title="Kalender Hari Libur" />

    <div class="min-h-screen bg-gray-50 px-4 py-6 text-gray-900 transition-colors dark:bg-gray-900 dark:text-gray-100 sm:px-6 sm:py-8">
        <div class="mx-auto max-w-7xl space-y-6">

            <!-- Header -->
            <div class="flex flex-col items-start justify-between gap-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:flex-row sm:items-center sm:p-6">
                <div>
                    <div class="flex items-center gap-2.5">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-400">
                            <CalendarOff class="h-5 w-5" />
                        </div>
                        <div>
                            <h1 class="text-xl font-extrabold tracking-tight text-gray-900 dark:text-white sm:text-2xl">
                                Kalender Hari Libur & Cuti Akademik
                            </h1>
                            <p class="mt-0.5 text-xs sm:text-sm text-gray-500 dark:text-gray-400">
                                Atur jadwal libur nasional, cuti bersama, dan libur internal sekolah untuk menonaktifkan presensi & evaluasi Alpa otomatis.
                            </p>
                        </div>
                    </div>
                </div>

                <button
                    type="button"
                    @click="openCreateModal"
                    class="inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 cursor-pointer"
                >
                    <Plus class="h-4 w-4" />
                    <span>Tambah Hari Libur</span>
                </button>
            </div>

            <!-- Banner Status Operasional Hari Ini -->
            <div
                class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 rounded-2xl border p-4 sm:p-5 transition"
                :class="
                    statusHariIni?.is_libur
                        ? 'border-amber-200 bg-amber-50/80 dark:border-amber-800/70 dark:bg-amber-950/30'
                        : 'border-emerald-200 bg-emerald-50/70 dark:border-emerald-800/70 dark:bg-emerald-950/30'
                "
            >
                <div class="flex items-start sm:items-center gap-3.5">
                    <div
                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl"
                        :class="
                            statusHariIni?.is_libur
                                ? 'bg-amber-500/15 text-amber-600 dark:text-amber-400'
                                : 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'
                        "
                    >
                        <CalendarOff v-if="statusHariIni?.is_libur" class="h-5 w-5" />
                        <CalendarCheck2 v-else class="h-5 w-5" />
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="text-xs font-extrabold uppercase tracking-wider"
                                :class="
                                    statusHariIni?.is_libur
                                        ? 'text-amber-800 dark:text-amber-300'
                                        : 'text-emerald-800 dark:text-emerald-300'
                                "
                            >
                                Status KBM Hari Ini:
                            </span>
                            <span
                                class="rounded-full px-2.5 py-0.5 text-xs font-bold"
                                :class="
                                    statusHariIni?.is_libur
                                        ? 'bg-amber-200/70 text-amber-900 dark:bg-amber-900/60 dark:text-amber-200'
                                        : 'bg-emerald-200/70 text-emerald-900 dark:bg-emerald-900/60 dark:text-emerald-200'
                                "
                            >
                                {{ statusHariIni?.is_libur ? statusHariIni.label : 'Hari Efektif Sekolah (KBM Aktif)' }}
                            </span>
                        </div>
                        <p
                            class="mt-1 text-xs leading-relaxed"
                            :class="
                                statusHariIni?.is_libur
                                    ? 'text-amber-700 dark:text-amber-400'
                                    : 'text-emerald-700 dark:text-emerald-400'
                            "
                        >
                            <template v-if="statusHariIni?.is_libur">
                                Pemindai barcode gerbang dan Cron Job evaluasi Alpa otomatis <strong>dinonaktifkan sementara</strong> sepanjang hari ini.
                            </template>
                            <template v-else>
                                Sistem pemindai presensi masuk/pulang dan evaluasi kehadiran harian berjalan normal sesuai jam operasional. (Sabtu &amp; Minggu otomatis libur).
                            </template>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Flash Notifications -->
            <div
                v-if="flashSuccess"
                class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300"
            >
                {{ flashSuccess }}
            </div>
            <div
                v-if="flashError"
                class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-800 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300"
            >
                {{ flashError }}
            </div>

            <!-- Filter & Search Bar -->
            <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="flex w-full flex-wrap items-center gap-3 lg:w-auto">
                    <!-- Search Input -->
                    <div class="relative w-full sm:w-72">
                        <Search class="absolute left-3.5 top-2.5 h-4 w-4 text-gray-400 pointer-events-none" />
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Cari nama libur atau keterangan..."
                            class="w-full rounded-xl border border-gray-200 bg-gray-50/50 py-2 pl-10 pr-4 text-sm text-gray-900 outline-none transition focus:border-indigo-600 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                        />
                    </div>

                    <!-- Filter Tahun -->
                    <select
                        v-model="selectedTahun"
                        class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-4 py-2 text-sm font-medium text-gray-900 outline-none transition focus:border-indigo-600 focus:bg-white dark:border-gray-700 dark:bg-gray-900 dark:text-white sm:w-44"
                    >
                        <option value="semua">Semua Tahun</option>
                        <option v-for="yr in yearOptions" :key="yr" :value="String(yr)">
                            Tahun {{ yr }}
                        </option>
                    </select>

                    <!-- Filter Kategori -->
                    <select
                        v-model="selectedKategori"
                        class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-4 py-2 text-sm font-medium text-gray-900 outline-none transition focus:border-indigo-600 focus:bg-white dark:border-gray-700 dark:bg-gray-900 dark:text-white sm:w-52"
                    >
                        <option value="">Semua Kategori</option>
                        <option value="nasional">Libur Nasional</option>
                        <option value="cuti_bersama">Cuti Bersama</option>
                        <option value="sekolah">Libur Sekolah / Akademik</option>
                    </select>

                    <button
                        type="button"
                        @click="resetFilter"
                        class="rounded-xl bg-gray-100 px-3.5 py-2 text-xs font-semibold text-gray-700 transition hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600 cursor-pointer"
                    >
                        Reset
                    </button>
                </div>

                <div class="text-xs font-medium text-gray-500 dark:text-gray-400">
                    Total Jadwal Libur:
                    <span class="font-bold text-gray-900 dark:text-white">{{ hariLiburList?.total || 0 }} Agenda</span>
                </div>
            </div>

            <!-- Tabel Daftar Hari Libur -->
            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr class="border-b border-gray-200 bg-gray-50/75 text-xs font-bold uppercase tracking-wider text-gray-500 dark:border-gray-700 dark:bg-gray-900/60 dark:text-gray-400">
                                <th class="px-6 py-4">Nama Hari Libur &amp; Keterangan</th>
                                <th class="px-6 py-4">Kategori</th>
                                <th class="px-6 py-4">Rentang Tanggal</th>
                                <th class="px-6 py-4 text-center">Durasi</th>
                                <th class="px-6 py-4 text-center">Status Waktu</th>
                                <th class="px-6 py-4 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-sm text-gray-700 dark:divide-gray-700 dark:text-gray-300">
                            <tr
                                v-for="item in hariLiburList?.data"
                                :key="item.id"
                                class="transition-colors hover:bg-gray-50/60 dark:hover:bg-gray-700/40"
                            >
                                <td class="px-6 py-4">
                                    <div class="font-bold text-gray-900 dark:text-white">
                                        {{ item.nama }}
                                    </div>
                                    <div v-if="item.keterangan" class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                        {{ item.keterangan }}
                                    </div>
                                </td>

                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span
                                        class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold"
                                        :class="getKategoriBadge(item.kategori).class"
                                    >
                                        {{ getKategoriBadge(item.kategori).label }}
                                    </span>
                                </td>

                                <td class="px-6 py-4 whitespace-nowrap text-xs font-medium text-gray-700 dark:text-gray-200">
                                    <div class="flex items-center gap-1.5">
                                        <CalendarRange class="h-3.5 w-3.5 text-indigo-500 shrink-0" />
                                        <template v-if="item.tanggal_mulai === item.tanggal_selesai">
                                            <span>{{ formatTanggalIndo(item.tanggal_mulai) }}</span>
                                        </template>
                                        <template v-else>
                                            <span>{{ formatTanggalIndo(item.tanggal_mulai) }}</span>
                                            <span class="text-gray-400">&ndash;</span>
                                            <span>{{ formatTanggalIndo(item.tanggal_selesai) }}</span>
                                        </template>
                                    </div>
                                </td>

                                <td class="px-6 py-4 text-center whitespace-nowrap">
                                    <span class="rounded-lg bg-gray-100 px-2.5 py-1 font-mono text-xs font-bold text-gray-700 dark:bg-gray-700 dark:text-gray-200">
                                        {{ hitungDurasiHari(item.tanggal_mulai, item.tanggal_selesai) }} Hari
                                    </span>
                                </td>

                                <td class="px-6 py-4 text-center whitespace-nowrap">
                                    <span
                                        class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold"
                                        :class="getStatusWaktu(item.tanggal_mulai, item.tanggal_selesai).color"
                                    >
                                        {{ getStatusWaktu(item.tanggal_mulai, item.tanggal_selesai).label }}
                                    </span>
                                </td>

                                <td class="px-6 py-4 text-center whitespace-nowrap space-x-1.5">
                                    <button
                                        type="button"
                                        @click="openEditModal(item)"
                                        class="inline-flex items-center gap-1 rounded-lg bg-amber-50 px-2.5 py-1.5 text-xs font-semibold text-amber-700 transition hover:bg-amber-100 dark:bg-amber-900/30 dark:text-amber-300 dark:hover:bg-amber-900/50 cursor-pointer"
                                    >
                                        <Pencil class="h-3.5 w-3.5" />
                                        <span>Edit</span>
                                    </button>
                                    <button
                                        type="button"
                                        @click="deleteHariLibur(item)"
                                        class="inline-flex items-center gap-1 rounded-lg bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-100 dark:bg-rose-900/30 dark:text-rose-300 dark:hover:bg-rose-900/50 cursor-pointer"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                        <span>Hapus</span>
                                    </button>
                                </td>
                            </tr>

                            <tr v-if="!hariLiburList?.data || hariLiburList.data.length === 0">
                                <td colspan="6" class="px-6 py-12 text-center italic text-gray-400 dark:text-gray-500">
                                    Belum ada jadwal hari libur yang terdaftar pada filter tahun/kategori ini.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div
                    v-if="hariLiburList?.links && hariLiburList.data.length > 0"
                    class="flex flex-col items-center justify-between gap-3 border-t border-gray-200 bg-gray-50/70 p-4 dark:border-gray-700 dark:bg-gray-900/30 sm:flex-row"
                >
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Menampilkan
                        <span class="font-semibold text-gray-700 dark:text-gray-200">{{ hariLiburList.from }}</span>
                        sampai
                        <span class="font-semibold text-gray-700 dark:text-gray-200">{{ hariLiburList.to }}</span>
                        dari
                        <span class="font-semibold text-gray-700 dark:text-gray-200">{{ hariLiburList.total }}</span>
                        jadwal libur
                    </p>

                    <div class="flex flex-wrap justify-center gap-1">
                        <template v-for="(link, index) in hariLiburList.links" :key="index">
                            <component
                                :is="link.url ? Link : 'span'"
                                :href="link.url"
                                v-html="link.label"
                                class="rounded-lg border px-3 py-1.5 text-xs font-medium transition"
                                :class="{
                                    'border-indigo-600 bg-indigo-600 text-white': link.active,
                                    'border-gray-200 bg-white text-gray-700 hover:bg-gray-100 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700':
                                        link.url && !link.active,
                                    'cursor-not-allowed border-gray-200 bg-gray-100 text-gray-400 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-600':
                                        !link.url,
                                }"
                            />
                        </template>
                    </div>
                </div>
            </div>

        </div>

        <!-- MODAL TAMBAH / EDIT HARI LIBUR -->
        <Teleport to="body">
            <div
                v-if="showModal"
                class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-gray-900/60 p-4 backdrop-blur-xs"
                @click.self="closeModal"
            >
                <div class="my-auto flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-3xl border border-gray-200 bg-white shadow-2xl dark:border-gray-700 dark:bg-gray-800">
                    <!-- Modal Header -->
                    <div class="flex items-center justify-between border-b border-gray-100 bg-gray-50/70 px-6 py-4 dark:border-gray-700 dark:bg-gray-900/50">
                        <div>
                            <h3 class="text-base font-extrabold text-gray-900 dark:text-white">
                                {{ isEdit ? 'Edit Jadwal Hari Libur' : 'Tambah Jadwal Hari Libur Baru' }}
                            </h3>
                            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                Mendukung libur 1 hari maupun rentang beberapa hari sekaligus.
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="closeModal"
                            class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 font-bold text-gray-500 transition hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 cursor-pointer"
                        >
                            &times;
                        </button>
                    </div>

                    <!-- Modal Form Body -->
                    <form @submit.prevent="submitForm" class="flex-1 space-y-4 overflow-y-auto p-6">
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                Nama Hari Libur / Kegiatan *
                            </label>
                            <input
                                v-model="form.nama"
                                type="text"
                                placeholder="Contoh: Libur Hari Raya Idul Fitri / Libur Akhir Semester"
                                class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-4 py-2.5 text-sm text-gray-900 outline-none transition focus:border-indigo-600 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                required
                            />
                            <p v-if="form.errors.nama" class="mt-1 text-xs text-rose-500">{{ form.errors.nama }}</p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                Kategori Libur *
                            </label>
                            <select
                                v-model="form.kategori"
                                class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-4 py-2.5 text-sm text-gray-900 outline-none transition focus:border-indigo-600 focus:bg-white dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                            >
                                <option value="nasional">Libur Nasional</option>
                                <option value="cuti_bersama">Cuti Bersama</option>
                                <option value="sekolah">Libur Sekolah / Akademik Internal</option>
                            </select>
                            <p v-if="form.errors.kategori" class="mt-1 text-xs text-rose-500">{{ form.errors.kategori }}</p>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                    Tanggal Mulai *
                                </label>
                                <input
                                    v-model="form.tanggal_mulai"
                                    type="date"
                                    class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-4 py-2.5 text-sm text-gray-900 outline-none transition focus:border-indigo-600 focus:bg-white dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                    required
                                />
                                <p v-if="form.errors.tanggal_mulai" class="mt-1 text-xs text-rose-500">
                                    {{ form.errors.tanggal_mulai }}
                                </p>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                    Tanggal Selesai
                                </label>
                                <input
                                    v-model="form.tanggal_selesai"
                                    type="date"
                                    :min="form.tanggal_mulai || undefined"
                                    class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-4 py-2.5 text-sm text-gray-900 outline-none transition focus:border-indigo-600 focus:bg-white dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                />
                                <p v-if="form.errors.tanggal_selesai" class="mt-1 text-xs text-rose-500">
                                    {{ form.errors.tanggal_selesai }}
                                </p>
                            </div>
                        </div>

                        <!-- Info Durasi Otomatis -->
                        <div
                            v-if="durasiModal > 0"
                            class="flex items-center gap-2 rounded-xl border border-indigo-100 bg-indigo-50/60 px-3.5 py-2 text-xs text-indigo-800 dark:border-indigo-900/50 dark:bg-indigo-950/30 dark:text-indigo-300"
                        >
                            <Info class="h-4 w-4 shrink-0 text-indigo-600 dark:text-indigo-400" />
                            <span>
                                Durasi libur tercatat: <strong>{{ durasiModal }} Hari</strong>
                                <span v-if="durasiModal === 1">(Libur 1 hari pada tanggal tersebut)</span>
                            </span>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                Keterangan Tambahan (Opsional)
                            </label>
                            <textarea
                                v-model="form.keterangan"
                                rows="2"
                                placeholder="Contoh: Berdasarkan SKB 3 Menteri / Kalender Pendidikan Jawa Barat"
                                class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-4 py-2.5 text-sm text-gray-900 outline-none transition focus:border-indigo-600 focus:bg-white dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                            ></textarea>
                            <p v-if="form.errors.keterangan" class="mt-1 text-xs text-rose-500">
                                {{ form.errors.keterangan }}
                            </p>
                        </div>

                        <!-- Modal Footer -->
                        <div class="flex justify-end gap-2.5 border-t border-gray-100 pt-4 dark:border-gray-700">
                            <button
                                type="button"
                                @click="closeModal"
                                class="rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-xs font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 cursor-pointer"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="rounded-xl bg-indigo-600 px-5 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-indigo-700 disabled:opacity-50 cursor-pointer"
                            >
                                {{ form.processing ? 'Menyimpan...' : 'Simpan Jadwal Libur' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>
    </div>
</template>