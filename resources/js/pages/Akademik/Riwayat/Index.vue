
<script setup>
import { ref, watch } from 'vue';
import { useForm, Head, router, Link } from '@inertiajs/vue3';
import debounce from 'lodash/debounce';

const props = defineProps({
    tahunAjaranList: Array,
    tahunAktif: Object,
    kelasList: Array,
    riwayatList: Object,
    filters: Object,
});

// State Filter Utama
const selectedTahun = ref(props.filters?.tahun_ajaran_id || props.tahunAktif?.id || '');
const selectedKelasFilter = ref(props.filters?.kelas_id || '');
const searchQuery = ref(props.filters?.search || '');

// State Modal Proses
const showModal = ref(false);
const daftarSiswa = ref([]);
const loadingSiswa = ref(false);
const selectAll = ref(false);

const form = useForm({
    tahun_ajaran_id: props.tahunAktif?.id || '',
    status_pembelajaran: 'naik_kelas',
    kelas_asal_id: '',
    kelas_tujuan_id: '',
    siswa_ids: [],
});

// Watcher Filter & Pencarian Utama
const handleFilter = debounce(() => {
    router.get('/akademik/riwayat-kelas', {
        tahun_ajaran_id: selectedTahun.value,
        kelas_id: selectedKelasFilter.value,
        search: searchQuery.value,
    }, {
        preserveState: true,
        replace: true,
    });
}, 300);

watch([selectedTahun, selectedKelasFilter, searchQuery], () => {
    handleFilter();
});

// Ambil Data Siswa berdasarkan Kelas Asal
const fetchSiswaForModal = async () => {
    if (!form.kelas_asal_id) {
        daftarSiswa.value = [];
        return;
    }

    loadingSiswa.value = true;

    try {
        const response = await fetch(
            `/akademik/riwayat-kelas/get-siswa?kelas_id=${form.kelas_asal_id}`,
            {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            }
        );

        if (!response.ok) {
            throw new Error('Gagal mengambil data siswa.');
        }

        const data = await response.json();

        daftarSiswa.value = data;
        form.siswa_ids = [];
        selectAll.value = false;
    } catch (error) {
        console.error('Gagal memuat data siswa', error);
        daftarSiswa.value = [];
    } finally {
        loadingSiswa.value = false;
    }
};

// Toggle Pilih Semua
const toggleSelectAll = () => {
    if (selectAll.value) {
        form.siswa_ids = daftarSiswa.value.map(s => s.id);
    } else {
        form.siswa_ids = [];
    }
};

// Submit Proses
const submitProses = () => {
    if (form.siswa_ids.length === 0) {
        alert('Pilih setidaknya satu siswa untuk diproses.');
        return;
    }

    if (form.status_pembelajaran === 'naik_kelas' && !form.kelas_tujuan_id) {
        alert('Silakan tentukan Kelas Tujuan secara spesifik terlebih dahulu.');
        return;
    }

    form.post('/akademik/riwayat-kelas/proses', {
        onSuccess: () => {
            showModal.value = false;
            form.reset();
            daftarSiswa.value = [];
            selectAll.value = false;
            alert('Proses berhasil dijalankan!');
        },
        onError: (err) => {
            console.error(err);
            alert('Terjadi kesalahan saat memproses data.');
        }
    });
};
</script>

<template>
    <Head title="Kelola Kenaikan Kelas" />

    <div class="min-h-screen bg-gray-50 px-4 py-6 text-gray-900 transition-colors dark:bg-gray-900 dark:text-gray-100 sm:px-6 sm:py-8">
        <div class="mx-auto max-w-7xl space-y-6">

            <!-- Header -->
            <div class="flex flex-col items-start justify-between gap-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:flex-row sm:items-center sm:p-6">
                <div>
                    <h1 class="text-xl font-extrabold tracking-tight text-gray-900 dark:text-white sm:text-2xl">
                        Kelola Riwayat & Kenaikan Kelas
                    </h1>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Mutasi siswa antar kelas secara spesifik atau proses kelulusan menuju Buku Induk Alumni.
                    </p>
                </div>

                <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row">
                    <Link
                        href="/akademik/alumni"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600"
                    >
                        🎓 Lihat Buku Induk Alumni
                    </Link>

                    <button
                        @click="showModal = true"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700"
                    >
                        + Proses Kenaikan / Kelulusan
                    </button>
                </div>
            </div>

            <!-- Filter & Search -->
            <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="flex w-full flex-wrap items-center gap-3 lg:w-auto">

                    <!-- Search -->
                    <div class="relative w-full sm:w-72">
                        <span class="absolute left-3.5 top-2.5 text-sm text-gray-400">
                            🔍
                        </span>

                        <input
                            type="text"
                            v-model="searchQuery"
                            placeholder="Cari nama atau NISN siswa..."
                            class="w-full rounded-xl border border-gray-200 bg-gray-50 py-2.5 pl-10 pr-4 text-sm text-gray-800 outline-none transition placeholder:text-gray-400 focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200 dark:placeholder:text-gray-500 dark:focus:bg-gray-900"
                        />
                    </div>

                    <!-- Filter Tahun -->
                    <select
                        v-model="selectedTahun"
                        class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-800 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200 sm:w-52"
                    >
                        <option value="">Semua Tahun Ajaran</option>
                        <option
                            v-for="t in tahunAjaranList"
                            :key="t.id"
                            :value="t.id"
                        >
                            {{ t.nama }} ({{ t.semester }})
                        </option>
                    </select>

                    <!-- Filter Kelas -->
                    <select
                        v-model="selectedKelasFilter"
                        class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-800 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200 sm:w-52"
                    >
                        <option value="">Semua Kelas</option>
                        <option
                            v-for="k in kelasList"
                            :key="k.id"
                            :value="k.id"
                        >
                            {{ k.tingkat }} - {{ k.nama }}
                        </option>
                    </select>
                </div>

                <div class="text-xs font-medium text-gray-500 dark:text-gray-400">
                    Total Riwayat Tercatat:
                    <span class="font-bold text-gray-800 dark:text-gray-200">
                        {{ riwayatList?.total || 0 }} Data
                    </span>
                </div>
            </div>

            <!-- Tabel Riwayat -->
            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr class="border-b border-gray-200 bg-gray-50/80 text-xs font-bold uppercase tracking-wider text-gray-500 dark:border-gray-700 dark:bg-gray-900/60 dark:text-gray-400">
                                <th class="whitespace-nowrap px-6 py-4">Nama Siswa & NISN</th>
                                <th class="whitespace-nowrap px-6 py-4">Kelas Terkait</th>
                                <th class="whitespace-nowrap px-6 py-4">Tahun Ajaran</th>
                                <th class="whitespace-nowrap px-6 py-4 text-center">Status Pembelajaran</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100 text-sm text-gray-700 dark:divide-gray-700 dark:text-gray-300">
                            <tr
                                v-for="item in riwayatList?.data"
                                :key="item.id"
                                class="transition-colors hover:bg-gray-50 dark:hover:bg-gray-700/40"
                            >
                                <td class="px-6 py-4">
                                    <div class="font-bold text-gray-900 dark:text-white">
                                        {{ item.siswa?.nama }}
                                    </div>
                                    <div class="mt-0.5 font-mono text-xs text-gray-500 dark:text-gray-400">
                                        NISN: {{ item.siswa?.nisn || '-' }}
                                    </div>
                                </td>

                                <td class="whitespace-nowrap px-6 py-4 font-medium text-gray-600 dark:text-gray-300">
                                    {{ item.kelas?.tingkat }} - {{ item.kelas?.nama }}
                                </td>

                                <td class="whitespace-nowrap px-6 py-4 text-gray-600 dark:text-gray-300">
                                    {{ item.tahun_ajaran?.nama }}
                                    <span class="text-xs text-gray-400 dark:text-gray-500">
                                        ({{ item.tahun_ajaran?.semester }})
                                    </span>
                                </td>

                                <td class="px-6 py-4 text-center">
                                    <span
                                        class="inline-flex rounded-full border px-3 py-1 text-xs font-semibold"
                                        :class="item.status_pembelajaran === 'lulus'
                                            ? 'border-purple-200 bg-purple-50 text-purple-700 dark:border-purple-500/30 dark:bg-purple-500/10 dark:text-purple-400'
                                            : 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-400'"
                                    >
                                        {{ item.status_pembelajaran === 'lulus' ? 'Lulus (Alumni)' : 'Naik Kelas' }}
                                    </span>
                                </td>
                            </tr>

                            <tr v-if="!riwayatList?.data || riwayatList.data.length === 0">
                                <td colspan="4" class="px-6 py-12 text-center text-sm italic text-gray-400 dark:text-gray-500">
                                    Belum ada data riwayat kelas yang tercatat.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div
                    v-if="riwayatList?.links && riwayatList.data.length > 0"
                    class="flex flex-col items-center justify-between gap-3 border-t border-gray-200 bg-gray-50/50 p-4 dark:border-gray-700 dark:bg-gray-900/40 sm:flex-row"
                >
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Menampilkan
                        <span class="font-semibold text-gray-800 dark:text-gray-200">{{ riwayatList.from }}</span>
                        sampai
                        <span class="font-semibold text-gray-800 dark:text-gray-200">{{ riwayatList.to }}</span>
                        dari
                        <span class="font-semibold text-gray-800 dark:text-gray-200">{{ riwayatList.total }}</span>
                        data
                    </p>

                    <div class="flex flex-wrap justify-center gap-1">
                        <template v-for="(link, index) in riwayatList.links" :key="index">
                            <component
                                :is="link.url ? Link : 'span'"
                                :href="link.url"
                                v-html="link.label"
                                class="rounded-lg border px-3 py-1.5 text-xs font-medium transition"
                                :class="{
                                    'border-indigo-600 bg-indigo-600 text-white': link.active,
                                    'border-gray-200 bg-white text-gray-700 hover:bg-gray-100 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700': link.url && !link.active,
                                    'cursor-not-allowed border-gray-200 bg-gray-100 text-gray-400 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-600': !link.url
                                }"
                            />
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL PROSES -->
        <Teleport to="body">
            <div
                v-if="showModal"
                class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-gray-900/60 p-4 backdrop-blur-sm"
                @click.self="showModal = false"
            >
                <div class="my-auto flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-3xl border border-gray-200 bg-white shadow-2xl dark:border-gray-700 dark:bg-gray-800">

                    <!-- Modal Header -->
                    <div class="flex items-center justify-between border-b border-gray-100 bg-gray-50/70 px-6 py-5 dark:border-gray-700 dark:bg-gray-900/50">
                        <div>
                            <h3 class="text-lg font-extrabold text-gray-900 dark:text-white">
                                Proses Mutasi & Kelulusan Siswa
                            </h3>
                            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                Pilih kelas asal dan tentukan aksi dengan fleksibel.
                            </p>
                        </div>

                        <button
                            @click="showModal = false"
                            type="button"
                            class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 font-bold text-gray-500 transition hover:bg-gray-200 hover:text-gray-700 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600 dark:hover:text-white"
                        >
                            ✕
                        </button>
                    </div>

                    <!-- Modal Body -->
                    <div class="flex-1 space-y-5 overflow-y-auto p-6">

                        <!-- Tahun Ajaran -->
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                Tahun Ajaran Periode Baru *
                            </label>

                            <select
                                v-model="form.tahun_ajaran_id"
                                class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-800 outline-none transition focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200 dark:focus:bg-gray-900"
                            >
                                <option value="">Pilih Tahun Ajaran</option>
                                <option
                                    v-for="t in tahunAjaranList"
                                    :key="t.id"
                                    :value="t.id"
                                >
                                    {{ t.nama }} ({{ t.semester }})
                                </option>
                            </select>
                        </div>

                        <!-- Status -->
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                Aksi / Status *
                            </label>

                            <select
                                v-model="form.status_pembelajaran"
                                class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-800 outline-none transition focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200 dark:focus:bg-gray-900"
                            >
                                <option value="naik_kelas">Naik Kelas (Mutasi ke Kelas Baru)</option>
                                <option value="lulus">Lulus (Pindah ke Buku Induk Alumni)</option>
                            </select>
                        </div>

                        <!-- Kelas Asal -->
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                Sumber Kelas Asal *
                            </label>

                            <select
                                v-model="form.kelas_asal_id"
                                @change="fetchSiswaForModal"
                                class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-800 outline-none transition focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200 dark:focus:bg-gray-900"
                            >
                                <option value="">Pilih Kelas Asal</option>
                                <option
                                    v-for="k in kelasList"
                                    :key="k.id"
                                    :value="k.id"
                                >
                                    {{ k.tingkat }} - {{ k.nama }}
                                </option>
                            </select>
                        </div>

                        <!-- Kelas Tujuan -->
                        <div v-if="form.status_pembelajaran === 'naik_kelas'">
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                Tentukan Kelas Tujuan Spesifik *
                            </label>

                            <select
                                v-model="form.kelas_tujuan_id"
                                class="w-full rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm text-gray-800 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200"
                            >
                                <option value="">Pilih Kelas Tujuan Secara Tepat</option>
                                <option
                                    v-for="k in kelasList"
                                    :key="k.id"
                                    :value="k.id"
                                >
                                    {{ k.tingkat }} - {{ k.nama }}
                                </option>
                            </select>
                        </div>

                        <!-- Daftar Siswa -->
                        <div v-if="form.kelas_asal_id" class="space-y-2">
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                    Daftar Siswa ({{ daftarSiswa.length }} Siswa)
                                </span>

                                <label class="flex cursor-pointer select-none items-center gap-1.5 text-xs font-semibold text-indigo-600 dark:text-indigo-400">
                                    <input
                                        type="checkbox"
                                        v-model="selectAll"
                                        @change="toggleSelectAll"
                                        class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-900"
                                    />
                                    Pilih Semua
                                </label>
                            </div>

                            <div class="max-h-56 divide-y divide-gray-100 overflow-y-auto rounded-2xl border border-gray-200 bg-white dark:divide-gray-700 dark:border-gray-600 dark:bg-gray-900">

                                <div v-if="loadingSiswa" class="py-8 text-center text-xs italic text-gray-400 dark:text-gray-500">
                                    Memuat data siswa...
                                </div>

                                <div v-else-if="daftarSiswa.length === 0" class="py-8 text-center text-xs italic text-gray-400 dark:text-gray-500">
                                    Tidak ada siswa aktif di kelas ini.
                                </div>

                                <label
                                    v-for="siswa in daftarSiswa"
                                    :key="siswa.id"
                                    class="flex cursor-pointer items-center px-4 py-3 text-sm transition hover:bg-gray-50 dark:hover:bg-gray-800"
                                >
                                    <input
                                        type="checkbox"
                                        :value="siswa.id"
                                        v-model="form.siswa_ids"
                                        class="mr-3 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800"
                                    />

                                    <div class="min-w-0 flex-1">
                                        <span class="font-semibold text-gray-900 dark:text-gray-200">
                                            {{ siswa.nama }}
                                        </span>
                                        <span class="ml-2 font-mono text-xs text-gray-400 dark:text-gray-500">
                                            NISN: {{ siswa.nisn || '-' }}
                                        </span>
                                    </div>

                                    <span class="rounded bg-gray-100 px-2 py-0.5 text-xs text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                                        {{ siswa.jenis_kelamin }}
                                    </span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Modal Footer -->
                    <div class="flex justify-end gap-3 border-t border-gray-100 bg-gray-50/70 px-6 py-4 dark:border-gray-700 dark:bg-gray-900/50">
                        <button
                            @click="showModal = false"
                            type="button"
                            class="rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-xs font-semibold text-gray-700 transition hover:bg-gray-100 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700"
                        >
                            Batal
                        </button>

                        <button
                            @click="submitProses"
                            type="button"
                            :disabled="form.processing || form.siswa_ids.length === 0"
                            class="rounded-xl bg-indigo-600 px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {{ form.processing ? 'Memproses...' : 'Jalankan Proses' }}
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>
    </div>
</template>
