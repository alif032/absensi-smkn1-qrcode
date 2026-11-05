<script setup>
import { ref, watch, computed } from 'vue';
import { useForm, usePage, Head, router, Link } from '@inertiajs/vue3';
import debounce from 'lodash/debounce';

const props = defineProps({
    tahunAjaranList: Array,
    tahunAktif: Object,
    kelasList: Array,
    angkatanList: Array,
    ringkasanAngkatanXII: Array,
    riwayatList: Object, // Paginator berisi daftar Siswa (1 baris = 1 siswa) beserta array riwayat_kelas
    filters: Object,
});

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success);
const flashError = computed(() => page.props.flash?.error);

// State Filter Utama
const selectedTahun = ref(props.filters?.tahun_ajaran_id || '');
const selectedKelasFilter = ref(props.filters?.kelas_id || '');
const selectedAngkatanFilter = ref(props.filters?.angkatan || '');
const selectedStatusFilter = ref(props.filters?.status_pembelajaran || '');
const searchQuery = ref(props.filters?.search || '');

const handleFilter = debounce(() => {
    router.get(
        '/akademik/riwayat-kelas',
        {
            tahun_ajaran_id: selectedTahun.value || undefined,
            kelas_id: selectedKelasFilter.value || undefined,
            angkatan: selectedAngkatanFilter.value || undefined,
            status_pembelajaran: selectedStatusFilter.value || undefined,
            search: searchQuery.value || undefined,
        },
        {
            preserveState: true,
            replace: true,
        },
    );
}, 300);

watch([selectedTahun, selectedKelasFilter, selectedAngkatanFilter, selectedStatusFilter, searchQuery], () => {
    handleFilter();
});

// Helper mengambil array riwayat dari objek siswa
const getRiwayatArray = (siswa) => {
    return siswa?.riwayat_kelas || siswa?.riwayatKelas || [];
};

// =========================================================================
// 1. STATE MODAL DETAIL TIMELINE RIWAYAT PER SISWA (X -> XI -> XII)
// =========================================================================
const showTimelineModal = ref(false);
const selectedSiswaTimeline = ref(null);

const openTimelineModal = (siswa) => {
    selectedSiswaTimeline.value = siswa;
    showTimelineModal.value = true;
};

// =========================================================================
// 2. STATE MODAL MUTASI / NAIK KELAS / ROTASI ROMBEL BERANTAI
// =========================================================================
const showModal = ref(false);
const daftarSiswa = ref([]);
const loadingSiswa = ref(false);
const selectAll = ref(false);
const kecualikanSiswaBaruMutasi = ref(true);
const formErrorAlert = ref('');

const form = useForm({
    tahun_ajaran_id: props.tahunAktif?.id || '',
    status_pembelajaran: 'naik_kelas',
    kelas_asal_id: '',
    kelas_tujuan_id: '',
    siswa_ids: [],
    catatan: '',
});

const selectedKelasAsalObj = computed(() => {
    if (!form.kelas_asal_id) return null;
    return (props.kelasList || []).find((k) => Number(k.id) === Number(form.kelas_asal_id)) || null;
});

const filteredKelasAsalOptions = computed(() => {
    const all = props.kelasList || [];
    if (form.status_pembelajaran === 'naik_kelas') {
        return all.filter((k) => ['X', '10', 'XI', '11'].includes(String(k.tingkat).toUpperCase()));
    }
    return all;
});

const filteredKelasTujuanOptions = computed(() => {
    if (!selectedKelasAsalObj.value) return [];
    const asalTingkat = String(selectedKelasAsalObj.value.tingkat).toUpperCase();
    const all = props.kelasList || [];

    if (form.status_pembelajaran === 'naik_kelas') {
        if (asalTingkat === 'X' || asalTingkat === '10') {
            return all.filter((k) => ['XI', '11'].includes(String(k.tingkat).toUpperCase()));
        }
        if (asalTingkat === 'XI' || asalTingkat === '11') {
            return all.filter((k) => ['XII', '12'].includes(String(k.tingkat).toUpperCase()));
        }
        return [];
    }

    if (form.status_pembelajaran === 'tinggal_kelas') {
        return all.filter((k) => String(k.tingkat).toUpperCase() === asalTingkat);
    }

    return [];
});

// Daftar kelas Tingkat XII untuk dropdown pindah kelas saat mengulang di Modal Kelulusan
const kelasXiiOptions = computed(() => {
    return (props.kelasList || []).filter((k) => ['XII', '12'].includes(String(k.tingkat).toUpperCase()));
});

// Hitung berapa siswa di kelas asal yang baru saja dimutasi masuk pada periode ini (kasus rotasi DPIB 1 -> 3 -> 2)
const jumlahSiswaBaruMutasiDiKelasAsal = computed(() => {
    return daftarSiswa.value.filter((s) => s.sudah_dimutasi_masuk).length;
});

// Daftar siswa yang ditampilkan di modal mutasi (menyaring siswa yang baru dimutasi masuk jika toggle aktif)
const displayedSiswaModal = computed(() => {
    if (kecualikanSiswaBaruMutasi.value && jumlahSiswaBaruMutasiDiKelasAsal.value > 0) {
        return daftarSiswa.value.filter((s) => !s.sudah_dimutasi_masuk);
    }
    return daftarSiswa.value;
});

const syncSelectedSiswaModal = () => {
    form.siswa_ids = displayedSiswaModal.value.map((s) => s.id);
    selectAll.value = displayedSiswaModal.value.length > 0;
};

watch(kecualikanSiswaBaruMutasi, () => {
    syncSelectedSiswaModal();
});

watch(
    () => form.status_pembelajaran,
    () => {
        form.kelas_asal_id = '';
        form.kelas_tujuan_id = '';
        daftarSiswa.value = [];
        form.siswa_ids = [];
        selectAll.value = false;
        formErrorAlert.value = '';
    },
);

const fetchSiswaForModal = async () => {
    form.kelas_tujuan_id = '';
    formErrorAlert.value = '';
    if (!form.kelas_asal_id) {
        daftarSiswa.value = [];
        return;
    }

    loadingSiswa.value = true;
    try {
        const response = await fetch(
            `/akademik/riwayat-kelas/get-siswa?kelas_id=${form.kelas_asal_id}&tahun_ajaran_id=${form.tahun_ajaran_id}`,
            { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } },
        );
        daftarSiswa.value = await response.json();
        kecualikanSiswaBaruMutasi.value = true;
        syncSelectedSiswaModal();
    } catch (error) {
        console.error('Gagal memuat data siswa', error);
        daftarSiswa.value = [];
    } finally {
        loadingSiswa.value = false;
    }
};

const toggleSelectAll = () => {
    if (selectAll.value) {
        form.siswa_ids = displayedSiswaModal.value.map((s) => s.id);
    } else {
        form.siswa_ids = [];
    }
};

const submitProses = () => {
    formErrorAlert.value = '';
    if (form.siswa_ids.length === 0) {
        formErrorAlert.value = 'Pilih setidaknya satu siswa untuk diproses.';
        return;
    }

    if (!form.kelas_tujuan_id) {
        formErrorAlert.value = 'Silakan tentukan Kelas Tujuan secara spesifik terlebih dahulu.';
        return;
    }

    form.post('/akademik/riwayat-kelas/proses', {
        preserveScroll: true,
        onSuccess: () => {
            showModal.value = false;
            form.reset();
            daftarSiswa.value = [];
            selectAll.value = false;
        },
    });
};

// =========================================================================
// 3. STATE MODAL KELULUSAN MASSAL PER ANGKATAN (TANPA ALERT BROWSER)
// =========================================================================
const showModalKelulusan = ref(false);
const showConfirmStepKelulusan = ref(false);
const kandidatLulusList = ref([]);
const loadingKandidatLulus = ref(false);
const searchKandidatLulus = ref('');
const selectAllLulus = ref(true);

const formKelulusan = useForm({
    tahun_ajaran_id: props.tahunAktif?.id || '',
    angkatan: props.ringkasanAngkatanXII?.[0]?.angkatan || '',
    siswa_ids: [],
    kelas_mengulang_map: {},
});

const filteredKandidatLulus = computed(() => {
    const q = searchKandidatLulus.value.trim().toLowerCase();
    if (!q) return kandidatLulusList.value;

    return kandidatLulusList.value.filter(
        (s) =>
            String(s.nama || '').toLowerCase().includes(q) ||
            String(s.nisn || '').toLowerCase().includes(q) ||
            String(s.kelas_nama || '').toLowerCase().includes(q),
    );
});

const jumlahAkanLulus = computed(() => formKelulusan.siswa_ids.length);
const jumlahDitahan = computed(() => Math.max(0, kandidatLulusList.value.length - formKelulusan.siswa_ids.length));

// Deteksi siswa yang dicentang untuk lulus tetapi statusnya saat ini masih 'pkl'
const siswaLulusMasihPklList = computed(() => {
    return kandidatLulusList.value.filter(
        (s) => s.status === 'pkl' && formKelulusan.siswa_ids.includes(s.id),
    );
});

// Deteksi siswa yang dicentang untuk naik kelas/mutasi tetapi statusnya saat ini masih 'pkl'
const siswaMutasiMasihPklList = computed(() => {
    return displayedSiswaModal.value.filter(
        (s) => s.status === 'pkl' && form.siswa_ids.includes(s.id),
    );
});

const fetchKandidatKelulusan = async () => {
    showConfirmStepKelulusan.value = false;
    if (!formKelulusan.angkatan) {
        kandidatLulusList.value = [];
        formKelulusan.siswa_ids = [];
        formKelulusan.kelas_mengulang_map = {};
        return;
    }

    loadingKandidatLulus.value = true;
    try {
        const res = await fetch(
            `/akademik/riwayat-kelas/kandidat-lulus?angkatan=${encodeURIComponent(formKelulusan.angkatan)}`,
            { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } },
        );
        const data = await res.json();
        kandidatLulusList.value = data;
        formKelulusan.siswa_ids = data.map((s) => s.id);

        const mapDefault = {};
        data.forEach((s) => {
            mapDefault[s.id] = s.kelas_id;
        });
        formKelulusan.kelas_mengulang_map = mapDefault;
        selectAllLulus.value = data.length > 0;
    } catch (err) {
        console.error('Gagal memuat kandidat kelulusan angkatan:', err);
        kandidatLulusList.value = [];
    } finally {
        loadingKandidatLulus.value = false;
    }
};

const openModalKelulusanAngkatan = (defaultAngkatan = '') => {
    formKelulusan.tahun_ajaran_id = props.tahunAktif?.id || '';
    formKelulusan.angkatan =
        defaultAngkatan ||
        props.ringkasanAngkatanXII?.[0]?.angkatan ||
        props.angkatanList?.[0] ||
        '';
    searchKandidatLulus.value = '';
    showConfirmStepKelulusan.value = false;
    showModalKelulusan.value = true;
    fetchKandidatKelulusan();
};

const toggleSelectAllLulus = () => {
    showConfirmStepKelulusan.value = false;
    if (selectAllLulus.value) {
        formKelulusan.siswa_ids = kandidatLulusList.value.map((s) => s.id);
    } else {
        formKelulusan.siswa_ids = [];
    }
};

const executeKelulusanAngkatan = () => {
    if (formKelulusan.siswa_ids.length === 0) return;

    formKelulusan.post('/akademik/riwayat-kelas/proses-kelulusan-angkatan', {
        preserveScroll: true,
        onSuccess: () => {
            showConfirmStepKelulusan.value = false;
            showModalKelulusan.value = false;
            kandidatLulusList.value = [];
        },
    });
};

// =========================================================================
// 4. STATE MODAL EDIT CATATAN RIWAYAT / MUTASI SISWA
// =========================================================================
const showModalCatatan = ref(false);
const selectedRiwayatItem = ref(null);
const selectedSiswaForCatatan = ref(null);
const formCatatan = useForm({
    catatan: '',
    catatan_mutasi: '',
});

const openEditCatatanRiwayat = (riwayatItem, siswaObj = null) => {
    selectedRiwayatItem.value = riwayatItem;
    selectedSiswaForCatatan.value = siswaObj;
    formCatatan.catatan = riwayatItem.catatan || '';
    showModalCatatan.value = true;
};

const openEditCatatanSiswa = (siswaObj) => {
    const riwayatArr = getRiwayatArray(siswaObj);
    const latestRiwayat = riwayatArr.length > 0 ? riwayatArr[riwayatArr.length - 1] : null;

    if (latestRiwayat) {
        openEditCatatanRiwayat(latestRiwayat, siswaObj);
    } else {
        selectedRiwayatItem.value = null;
        selectedSiswaForCatatan.value = siswaObj;
        formCatatan.catatan_mutasi = siswaObj.catatan_mutasi || '';
        showModalCatatan.value = true;
    }
};

const submitUpdateCatatan = () => {
    if (selectedRiwayatItem.value) {
        formCatatan.patch(`/akademik/riwayat-kelas/${selectedRiwayatItem.value.id}/catatan`, {
            preserveScroll: true,
            onSuccess: () => {
                if (selectedRiwayatItem.value) {
                    selectedRiwayatItem.value.catatan = formCatatan.catatan;
                }
                if (selectedSiswaForCatatan.value) {
                    selectedSiswaForCatatan.value.catatan_mutasi = formCatatan.catatan;
                }
                showModalCatatan.value = false;
            },
        });
    } else if (selectedSiswaForCatatan.value) {
        formCatatan.catatan_mutasi = formCatatan.catatan;
        formCatatan.patch(`/siswa/${selectedSiswaForCatatan.value.id}/catatan-mutasi`, {
            preserveScroll: true,
            onSuccess: () => {
                showModalCatatan.value = false;
            },
        });
    }
};

const getStatusBadge = (status) => {
    switch (status) {
        case 'lulus':
            return {
                label: 'Lulus (Alumni)',
                class: 'border-purple-200 bg-purple-50 text-purple-700 dark:border-purple-800 dark:bg-purple-900/30 dark:text-purple-300',
            };
        case 'tinggal_kelas':
            return {
                label: 'Tinggal Kelas / Mengulang',
                class: 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-900/30 dark:text-amber-300',
            };
        case 'naik_kelas':
            return {
                label: 'Naik Kelas',
                class: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-300',
            };
        case 'pindah':
            return {
                label: 'Pindah / Mutasi',
                class: 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-800 dark:bg-rose-900/30 dark:text-rose-300',
            };
        default:
            return {
                label: 'Aktif di Kelas',
                class: 'border-blue-200 bg-blue-50 text-blue-700 dark:border-blue-800 dark:bg-blue-900/30 dark:text-blue-300',
            };
    }
};
</script>

<template>
    <Head title="Riwayat Kelas, Wali Kelas & Kelulusan Angkatan" />

    <div class="min-h-screen bg-gray-50 px-4 py-6 text-gray-900 transition-colors dark:bg-gray-900 dark:text-gray-100 sm:px-6 sm:py-8">
        <div class="mx-auto max-w-7xl space-y-6">

            <!-- Header -->
            <div class="flex flex-col items-start justify-between gap-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:flex-row sm:items-center sm:p-6">
                <div>
                    <h1 class="text-xl font-extrabold tracking-tight text-gray-900 dark:text-white sm:text-2xl">
                        Riwayat Kelas, Wali Kelas &amp; Kelulusan Angkatan
                    </h1>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        1 baris menampilkan 1 siswa beserta ringkasan jejak kelasnya (klik <strong>Lihat Riwayat</strong> untuk melihat detail Kelas X, XI, dan XII).
                    </p>
                </div>

                <div class="flex w-full flex-wrap gap-2 sm:w-auto">
                    <Link
                        href="/akademik/alumni"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-xs sm:text-sm font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600"
                    >
                        Buku Induk Alumni
                    </Link>

                    <button
                        type="button"
                        @click="openModalKelulusanAngkatan('')"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-purple-600 px-4 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-sm transition hover:bg-purple-700 cursor-pointer"
                    >
                        &#127891; Luluskan per Angkatan
                    </button>

                    <button
                        type="button"
                        @click="showModal = true"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 cursor-pointer"
                    >
                        + Mutasi / Naik Kelas
                    </button>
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

            <!-- Panel Cepat Angkatan Kelas XII Siap Lulus -->
            <div
                v-if="ringkasanAngkatanXII && ringkasanAngkatanXII.length > 0"
                class="rounded-2xl border border-purple-200 bg-purple-50/60 p-4 dark:border-purple-900/60 dark:bg-purple-950/20 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
            >
                <div>
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-purple-800 dark:text-purple-300">
                        Angkatan Tingkat XII Aktif (Siap Diluluskan)
                    </h3>
                    <p class="text-xs text-purple-700 dark:text-purple-400 mt-0.5">
                        Klik pada angkatan di kanan untuk meluluskan 1 angkatan penuh (dilengkapi opsi un-check &amp; pilih kelas mengulang bagi siswa yang tidak lulus).
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="item in ringkasanAngkatanXII"
                        :key="item.angkatan"
                        type="button"
                        @click="openModalKelulusanAngkatan(item.angkatan)"
                        class="inline-flex items-center gap-2 rounded-xl border border-purple-300 bg-white dark:bg-gray-800 dark:border-purple-700 px-3.5 py-2 text-xs font-bold text-purple-700 dark:text-purple-300 hover:bg-purple-600 hover:text-white transition shadow-2xs cursor-pointer"
                    >
                        <span>Angkatan {{ item.angkatan }}</span>
                        <span class="rounded-full bg-purple-100 dark:bg-purple-900/60 px-2 py-0.5 text-[11px] text-purple-800 dark:text-purple-200">
                            {{ item.total_siswa }} Siswa XII
                        </span>
                    </button>
                </div>
            </div>

            <!-- Filter & Search -->
            <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="flex w-full flex-wrap items-center gap-3 lg:w-auto">
                    <div class="relative w-full sm:w-64">
                        <span class="absolute left-3.5 top-2.5 text-sm text-gray-400">&#128269;</span>
                        <input
                            type="text"
                            v-model="searchQuery"
                            placeholder="Cari siswa, NISN, wali kelas..."
                            class="w-full rounded-xl border border-gray-200 bg-gray-50/50 py-2 pl-10 pr-4 text-sm text-gray-900 outline-none transition focus:border-indigo-600 focus:bg-white dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                        />
                    </div>

                    <select
                        v-model="selectedAngkatanFilter"
                        class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-3.5 py-2 text-sm text-gray-900 outline-none transition focus:border-indigo-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white sm:w-44"
                    >
                        <option value="">Semua Angkatan</option>
                        <option v-for="angk in angkatanList" :key="angk" :value="angk">
                            Angkatan {{ angk }}
                        </option>
                    </select>

                    <select
                        v-model="selectedTahun"
                        class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-3.5 py-2 text-sm text-gray-900 outline-none transition focus:border-indigo-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white sm:w-44"
                    >
                        <option value="">Semua Tahun Ajaran</option>
                        <option v-for="t in tahunAjaranList" :key="t.id" :value="t.id">
                            T.A. {{ t.nama }}
                        </option>
                    </select>

                    <select
                        v-model="selectedKelasFilter"
                        class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-3.5 py-2 text-sm text-gray-900 outline-none transition focus:border-indigo-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white sm:w-44"
                    >
                        <option value="">Semua Kelas Aktif</option>
                        <option v-for="k in kelasList" :key="k.id" :value="k.id">
                            {{ k.tingkat }} - {{ k.nama }}
                        </option>
                    </select>

                    <select
                        v-model="selectedStatusFilter"
                        class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-3.5 py-2 text-sm text-gray-900 outline-none transition focus:border-indigo-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white sm:w-44"
                    >
                        <option value="">Semua Riwayat Status</option>
                        <option value="aktif">Aktif</option>
                        <option value="naik_kelas">Pernah Naik Kelas</option>
                        <option value="tinggal_kelas">Pernah Tinggal Kelas</option>
                    </select>
                </div>

                <div class="text-xs font-medium text-gray-500 dark:text-gray-400">
                    Total Siswa:
                    <span class="font-bold text-gray-800 dark:text-white">{{ riwayatList?.total || 0 }} Siswa</span>
                </div>
            </div>

            <!-- Tabel Utama: 1 Baris = 1 Siswa -->
            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr class="border-b border-gray-200 bg-gray-50/75 text-xs font-bold uppercase tracking-wider text-gray-500 dark:border-gray-700 dark:bg-gray-900/60 dark:text-gray-400">
                                <th class="px-5 py-4">Identitas Siswa &amp; Angkatan</th>
                                <th class="px-5 py-4">Kelas &amp; Wali Kelas Saat Ini</th>
                                <th class="px-5 py-4">Rekam Jejak Tingkat (X &rarr; XII)</th>
                                <th class="px-5 py-4">Catatan Mutasi / Keterangan</th>
                                <th class="px-5 py-4 text-center">Detail Riwayat</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-sm text-gray-700 dark:divide-gray-700 dark:text-gray-300">
                            <tr
                                v-for="siswa in riwayatList?.data"
                                :key="siswa.id"
                                class="transition-colors hover:bg-gray-50/60 dark:hover:bg-gray-700/40"
                            >
                                <!-- Kolom 1: Identitas & Angkatan -->
                                <td class="px-5 py-4">
                                    <div class="font-bold text-gray-900 dark:text-white">{{ siswa.nama }}</div>
                                    <div class="mt-0.5 flex flex-wrap items-center gap-1.5 font-mono text-xs text-gray-500 dark:text-gray-400">
                                        <span>NISN: {{ siswa.nisn || '-' }}</span>
                                        <span
                                            v-if="siswa.angkatan"
                                            class="rounded bg-indigo-50 dark:bg-indigo-900/40 px-1.5 py-0.5 font-sans text-[10px] font-bold text-indigo-700 dark:text-indigo-300"
                                        >
                                            Angkatan {{ siswa.angkatan }}
                                        </span>
                                    </div>
                                </td>

                                <!-- Kolom 2: Kelas & Wali Kelas Saat Ini -->
                                <td class="px-5 py-4">
                                    <div class="font-bold text-gray-800 dark:text-gray-200">
                                        {{ siswa.kelas ? `${siswa.kelas.tingkat} - ${siswa.kelas.nama}` : '-' }}
                                    </div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                        Wali: <span class="font-medium text-gray-700 dark:text-gray-300">{{ siswa.kelas?.wali_kelas?.nama || 'Belum Ditentukan' }}</span>
                                    </div>
                                </td>

                                <!-- Kolom 3: Ringkasan Jejak Tingkat (Pills) -->
                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <template v-for="(rw, idx) in getRiwayatArray(siswa)" :key="rw.id">
                                            <span
                                                class="inline-flex items-center gap-1 rounded-lg border px-2 py-0.5 text-[11px] font-semibold"
                                                :class="
                                                    rw.status_pembelajaran === 'tinggal_kelas'
                                                        ? 'border-amber-300 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300'
                                                        : 'border-gray-200 bg-gray-100 text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300'
                                                "
                                                :title="`T.A. ${rw.tahun_ajaran?.nama || '-'} | Wali: ${rw.nama_wali_kelas_snapshot || '-'}`"
                                            >
                                                <span>{{ rw.nama_kelas_snapshot || rw.kelas?.nama || rw.tingkat_snapshot }}</span>
                                                <span class="text-[10px] text-gray-400">({{ rw.tahun_ajaran?.nama }})</span>
                                            </span>
                                            <span v-if="idx < getRiwayatArray(siswa).length - 1" class="text-xs text-gray-400">&rarr;</span>
                                        </template>
                                        <span v-if="getRiwayatArray(siswa).length === 0" class="text-xs italic text-gray-400">
                                            Belum ada snapshot
                                        </span>
                                    </div>
                                </td>

                                <!-- Kolom 4: Catatan Mutasi / Pindahan / Mengulang -->
                                <td class="px-5 py-4 max-w-xs">
                                    <div class="flex items-start justify-between gap-2">
                                        <p
                                            class="text-xs leading-relaxed"
                                            :class="
                                                siswa.catatan_mutasi
                                                    ? 'font-medium text-amber-700 dark:text-amber-300'
                                                    : 'text-gray-400 italic'
                                            "
                                        >
                                            {{ siswa.catatan_mutasi || 'Reguler (Tanpa catatan khusus)' }}
                                        </p>
                                        <button
                                            type="button"
                                            @click="openEditCatatanSiswa(siswa)"
                                            class="shrink-0 rounded-lg border border-gray-200 dark:border-gray-700 px-2 py-1 text-[11px] font-semibold text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-gray-700 cursor-pointer"
                                        >
                                            Edit
                                        </button>
                                    </div>
                                </td>

                                <!-- Kolom 5: Tombol Buka Modal Timeline Riwayat Lengkap -->
                                <td class="px-5 py-4 text-center whitespace-nowrap">
                                    <button
                                        type="button"
                                        @click="openTimelineModal(siswa)"
                                        class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 border border-indigo-200 dark:border-indigo-800 px-3 py-1.5 text-xs font-bold text-indigo-700 dark:text-indigo-300 hover:bg-indigo-600 hover:text-white transition cursor-pointer"
                                    >
                                        <span>Lihat Riwayat ({{ getRiwayatArray(siswa).length }})</span>
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="!riwayatList?.data || riwayatList.data.length === 0">
                                <td colspan="5" class="py-12 text-center italic text-gray-400 dark:text-gray-500">
                                    Belum ada data siswa yang sesuai filter.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div
                    v-if="riwayatList?.links && riwayatList.data.length > 0"
                    class="flex flex-col items-center justify-between gap-3 border-t border-gray-200 bg-gray-50/70 p-4 dark:border-gray-700 dark:bg-gray-900/30 sm:flex-row"
                >
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Menampilkan <span class="font-semibold text-gray-700 dark:text-gray-200">{{ riwayatList.from }}</span> sampai
                        <span class="font-semibold text-gray-700 dark:text-gray-200">{{ riwayatList.to }}</span> dari
                        <span class="font-semibold text-gray-700 dark:text-gray-200">{{ riwayatList.total }}</span> siswa
                    </p>
                    <div class="flex flex-wrap gap-1">
                        <template v-for="(link, index) in riwayatList.links" :key="index">
                            <component
                                :is="link.url ? Link : 'span'"
                                :href="link.url"
                                v-html="link.label"
                                class="rounded-lg border px-3 py-1.5 text-xs font-medium transition"
                                :class="{
                                    'border-indigo-600 bg-indigo-600 text-white': link.active,
                                    'border-gray-200 bg-white text-gray-700 hover:bg-gray-100 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300':
                                        link.url && !link.active,
                                    'cursor-not-allowed border-gray-200 bg-gray-100 text-gray-400 dark:border-gray-700 dark:bg-gray-900':
                                        !link.url,
                                }"
                            />
                        </template>
                    </div>
                </div>
            </div>

        </div>

        <!-- =============================================================== -->
        <!-- MODAL 1: TIMELINE RIWAYAT AKADEMIK PER SISWA (X -> XI -> XII)   -->
        <!-- =============================================================== -->
        <Teleport to="body">
            <div
                v-if="showTimelineModal && selectedSiswaTimeline"
                class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-gray-900/60 p-4 backdrop-blur-sm"
                @click.self="showTimelineModal = false"
            >
                <div class="my-auto flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-3xl border border-gray-200 bg-white shadow-2xl dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center justify-between border-b border-gray-100 bg-indigo-50/60 px-6 py-4 dark:border-gray-700 dark:bg-indigo-950/30">
                        <div>
                            <h3 class="text-base font-extrabold text-gray-900 dark:text-white">
                                Rekam Jejak Kelas &amp; Wali Kelas: {{ selectedSiswaTimeline.nama }}
                            </h3>
                            <p class="mt-0.5 text-xs text-gray-600 dark:text-gray-400 font-mono">
                                NISN: {{ selectedSiswaTimeline.nisn || '-' }} &bull; Angkatan Masuk: <strong>{{ selectedSiswaTimeline.angkatan || '-' }}</strong>
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="showTimelineModal = false"
                            class="flex h-8 w-8 items-center justify-center rounded-full bg-white dark:bg-gray-700 font-bold text-gray-500 hover:bg-gray-200 cursor-pointer"
                        >
                            &times;
                        </button>
                    </div>

                    <div class="flex-1 overflow-y-auto p-6 space-y-4">
                        <div
                            v-if="selectedSiswaTimeline.catatan_mutasi"
                            class="rounded-xl border border-amber-200 bg-amber-50/70 dark:border-amber-800 dark:bg-amber-950/30 p-3.5 text-xs text-amber-900 dark:text-amber-200"
                        >
                            <strong>Catatan Mutasi Siswa:</strong> {{ selectedSiswaTimeline.catatan_mutasi }}
                        </div>

                        <div class="overflow-hidden rounded-2xl border border-gray-200 dark:border-gray-700">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-gray-50 dark:bg-gray-900/60 text-gray-500 dark:text-gray-400 uppercase font-bold">
                                    <tr>
                                        <th class="py-3.5 px-4">Tahun Ajaran</th>
                                        <th class="py-3.5 px-4">Kelas Saat Itu (Snapshot)</th>
                                        <th class="py-3.5 px-4">Wali Kelas Saat Itu</th>
                                        <th class="py-3.5 px-4 text-center">Status</th>
                                        <th class="py-3.5 px-4">Catatan Periode Ini</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-700 text-gray-700 dark:text-gray-300">
                                    <tr v-for="rw in getRiwayatArray(selectedSiswaTimeline)" :key="rw.id">
                                        <td class="py-3.5 px-4 font-mono font-bold text-indigo-600 dark:text-indigo-400 whitespace-nowrap">
                                            {{ rw.tahun_ajaran?.nama || '-' }}
                                        </td>
                                        <td class="py-3.5 px-4 font-bold text-gray-900 dark:text-white">
                                            {{ rw.tingkat_snapshot || rw.kelas?.tingkat || '-' }} -
                                            {{ rw.nama_kelas_snapshot || rw.kelas?.nama || 'Kelas Dihapus' }}
                                            <div v-if="rw.jurusan_snapshot" class="text-[10px] font-normal text-gray-400">
                                                {{ rw.jurusan_snapshot }}
                                            </div>
                                        </td>
                                        <td class="py-3.5 px-4 font-medium">
                                            {{ rw.nama_wali_kelas_snapshot || rw.wali_kelas?.nama || 'Belum Ditentukan' }}
                                        </td>
                                        <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                            <span
                                                class="rounded-full border px-2.5 py-0.5 text-[11px] font-semibold"
                                                :class="getStatusBadge(rw.status_pembelajaran).class"
                                            >
                                                {{ getStatusBadge(rw.status_pembelajaran).label }}
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-4">
                                            <div class="flex items-center justify-between gap-2">
                                                <span>{{ rw.catatan || '-' }}</span>
                                                <button
                                                    type="button"
                                                    @click="openEditCatatanRiwayat(rw, selectedSiswaTimeline)"
                                                    class="shrink-0 rounded border border-gray-200 dark:border-gray-700 px-2 py-0.5 text-[10px] font-semibold text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 cursor-pointer"
                                                >
                                                    Ubah
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr v-if="getRiwayatArray(selectedSiswaTimeline).length === 0">
                                        <td colspan="5" class="py-8 text-center italic text-gray-400">
                                            Belum ada riwayat kelas yang tercatat untuk siswa ini.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="flex justify-end border-t border-gray-100 bg-gray-50/70 px-6 py-3.5 dark:border-gray-700 dark:bg-gray-900/50">
                        <button
                            type="button"
                            @click="showTimelineModal = false"
                            class="rounded-xl bg-gray-800 dark:bg-gray-700 px-5 py-2 text-xs font-bold text-white hover:bg-gray-900 cursor-pointer"
                        >
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>

        <!-- =============================================================== -->
        <!-- MODAL 2: KELULUSAN MASSAL PER ANGKATAN + PILIH KELAS MENGULANG  -->
        <!-- =============================================================== -->
        <Teleport to="body">
            <div
                v-if="showModalKelulusan"
                class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-gray-900/60 p-4 backdrop-blur-sm"
                @click.self="showModalKelulusan = false"
            >
                <div class="my-auto flex max-h-[92vh] w-full max-w-3xl flex-col overflow-hidden rounded-3xl border border-gray-200 bg-white shadow-2xl dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center justify-between border-b border-gray-100 bg-purple-50/70 px-6 py-4 dark:border-gray-700 dark:bg-purple-950/30">
                        <div>
                            <h3 class="text-lg font-extrabold text-gray-900 dark:text-white">
                                &#127891; Kelulusan Massal per Angkatan (Cohort)
                            </h3>
                            <p class="mt-0.5 text-xs text-gray-600 dark:text-gray-400">
                                Un-check siswa yang tidak lulus/ditahan. Anda juga dapat memilih kelas tujuan mengulangnya di Tingkat XII.
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="showModalKelulusan = false"
                            class="flex h-8 w-8 items-center justify-center rounded-full bg-white dark:bg-gray-700 font-bold text-gray-500 hover:bg-gray-200 cursor-pointer"
                        >
                            &times;
                        </button>
                    </div>

                    <div class="flex-1 space-y-4 overflow-y-auto p-6">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                    Pilih Angkatan Masuk (Cohort) *
                                </label>
                                <select
                                    v-model="formKelulusan.angkatan"
                                    @change="fetchKandidatKelulusan"
                                    class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm font-bold text-gray-900 outline-none focus:border-purple-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                >
                                    <option value="">-- Pilih Angkatan --</option>
                                    <option
                                        v-for="item in ringkasanAngkatanXII"
                                        :key="item.angkatan"
                                        :value="item.angkatan"
                                    >
                                        Angkatan {{ item.angkatan }} ({{ item.total_siswa }} Siswa Kelas XII)
                                    </option>
                                    <option value="semua_xii">Semua Siswa Aktif Tingkat XII</option>
                                </select>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                    Tahun Ajaran Kelulusan *
                                </label>
                                <select
                                    v-model="formKelulusan.tahun_ajaran_id"
                                    class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-900 outline-none focus:border-purple-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                >
                                    <option v-for="t in tahunAjaranList" :key="t.id" :value="t.id">
                                        T.A. {{ t.nama }} {{ t.is_active ? '(Aktif)' : '' }}
                                    </option>
                                </select>
                            </div>
                        </div>

                        <!-- Search Bar & Pilih Semua -->
                        <div class="space-y-2 pt-1">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div class="relative flex-1">
                                    <span class="absolute left-3.5 top-2.5 text-xs text-gray-400">&#128269;</span>
                                    <input
                                        v-model="searchKandidatLulus"
                                        type="text"
                                        placeholder="Cari nama siswa, NISN, atau kelas untuk un-check siswa yang tidak lulus..."
                                        class="w-full rounded-xl border border-gray-200 bg-gray-50 py-2 pl-9 pr-4 text-xs text-gray-900 outline-none focus:border-purple-600 focus:bg-white dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                    />
                                </div>

                                <label class="inline-flex items-center gap-2 cursor-pointer select-none text-xs font-bold text-purple-700 dark:text-purple-300 px-2">
                                    <input
                                        type="checkbox"
                                        v-model="selectAllLulus"
                                        @change="toggleSelectAllLulus"
                                        class="rounded border-gray-300 text-purple-600 focus:ring-purple-500 h-4 w-4"
                                    />
                                    <span>Pilih Semua ({{ kandidatLulusList.length }} Siswa)</span>
                                </label>
                            </div>

                            <!-- Daftar Kandidat Kelulusan -->
                            <div class="max-h-64 overflow-y-auto divide-y divide-gray-100 rounded-2xl border border-gray-200 bg-white dark:divide-gray-700 dark:border-gray-700 dark:bg-gray-900">
                                <div v-if="loadingKandidatLulus" class="py-10 text-center text-xs italic text-gray-400">
                                    Memuat daftar siswa Tingkat XII pada angkatan ini...
                                </div>
                                <div v-else-if="filteredKandidatLulus.length === 0" class="py-10 text-center text-xs italic text-gray-400">
                                    Tidak ditemukan siswa Tingkat XII yang sesuai.
                                </div>
                                <div
                                    v-for="s in filteredKandidatLulus"
                                    :key="s.id"
                                    class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 px-4 py-3 text-xs transition hover:bg-gray-50 dark:hover:bg-gray-800"
                                    :class="{
                                        'bg-amber-50/70 dark:bg-amber-950/30': !formKelulusan.siswa_ids.includes(s.id),
                                    }"
                                >
                                    <label class="flex flex-1 cursor-pointer items-center gap-3">
                                        <input
                                            type="checkbox"
                                            :value="s.id"
                                            v-model="formKelulusan.siswa_ids"
                                            @change="showConfirmStepKelulusan = false"
                                            class="h-4 w-4 rounded border-gray-300 text-purple-600 focus:ring-purple-500"
                                        />
                                        <div>
                                            <div class="font-bold text-gray-900 dark:text-white flex flex-wrap items-center gap-2">
                                                <span>{{ s.nama }}</span>
                                                <span
                                                    v-if="s.status === 'pkl'"
                                                    class="rounded-md border border-amber-300 bg-amber-100 px-2 py-0.5 text-[10px] font-extrabold text-amber-900 dark:border-amber-700 dark:bg-amber-900/60 dark:text-amber-200"
                                                >
                                                    &#9888; Masih Berstatus PKL {{ s.tempat_pkl ? `(${s.tempat_pkl})` : '' }}
                                                </span>
                                                <span
                                                    v-if="s.is_mengulang"
                                                    class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-800"
                                                >
                                                    Mengulang dari Angkatan {{ s.angkatan }}
                                                </span>
                                            </div>
                                            <div class="font-mono text-[11px] text-gray-500">
                                                NISN: {{ s.nisn || '-' }} &bull; Kelas Asal: <strong>{{ s.kelas_nama }}</strong> &bull; Wali: {{ s.wali_kelas_nama }}
                                            </div>
                                        </div>
                                    </label>

                                    <div class="flex items-center gap-2 self-end sm:self-center">
                                        <span
                                            v-if="formKelulusan.siswa_ids.includes(s.id)"
                                            class="rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700 dark:bg-emerald-950/50 dark:border-emerald-800 dark:text-emerald-300"
                                        >
                                            Akan Lulus
                                        </span>

                                        <!-- Jika di-uncheck (Ditahan): Munculkan pemilih Kelas Mengulang (bisa tetap atau pindah kelas XII) -->
                                        <div v-else class="flex items-center gap-1.5">
                                            <span class="rounded-full bg-amber-100 border border-amber-300 px-2 py-0.5 text-[10px] font-bold text-amber-800 dark:bg-amber-900/60 dark:text-amber-200">
                                                Ditahan &rarr; Mengulang di:
                                            </span>
                                            <select
                                                v-model="formKelulusan.kelas_mengulang_map[s.id]"
                                                class="rounded-lg border border-amber-300 bg-white dark:bg-gray-800 px-2 py-1 text-[11px] font-bold text-gray-800 dark:text-white outline-none focus:border-amber-500"
                                            >
                                                <option v-for="kXii in kelasXiiOptions" :key="kXii.id" :value="kXii.id">
                                                    {{ kXii.nama }} {{ Number(kXii.id) === Number(s.kelas_id) ? '(Tetap)' : '(Pindah Kelas)' }}
                                                </option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        

                            <!-- Banner Pengingat Jika Ada Siswa Terpilih yang Masih Berstatus PKL -->
                            <div
                                v-if="siswaLulusMasihPklList.length > 0"
                                class="rounded-xl border border-amber-300 bg-amber-50/90 dark:border-amber-800 dark:bg-amber-950/40 p-3.5 text-xs text-amber-900 dark:text-amber-200 space-y-1"
                            >
                                <div class="font-extrabold flex items-center gap-1.5 text-amber-800 dark:text-amber-300">
                                    <span>&#9888; Pengingat: {{ siswaLulusMasihPklList.length }} Siswa Terpilih Masih Berstatus PKL!</span>
                                </div>
                                <p class="leading-relaxed">
                                    Siswa berikut masih tercatat berstatus <strong>PKL</strong>:
                                    <strong>{{ siswaLulusMasihPklList.slice(0, 4).map((x) => x.nama).join(', ') }}{{ siswaLulusMasihPklList.length > 4 ? `, dan ${siswaLulusMasihPklList.length - 4} lainnya` : '' }}</strong>.
                                    Jika Admin/Wali Kelas hanya lupa menarik statusnya ke sekolah, Anda dapat tetap melanjutkan kelulusan. Namun jika siswa tersebut belum menyelesaikan PKL, silakan <strong>un-check</strong> namanya terlebih dahulu untuk mengecek datanya kembali.
                                </p>
                            </div>
                        </div>

                        <!-- Panel Konfirmasi In-Modal (Menggantikan window.confirm 127.0.0.1:8000 says) -->
                        <div
                            v-if="showConfirmStepKelulusan"
                            class="rounded-2xl border-2 border-purple-300 bg-purple-50/90 dark:border-purple-700 dark:bg-purple-950/50 p-4 space-y-3 animate-in fade-in duration-150"
                        >
                            <div class="text-xs font-extrabold uppercase tracking-wider text-purple-900 dark:text-purple-200">
                                Konfirmasi Akhir Eksekusi Kelulusan Angkatan {{ formKelulusan.angkatan }}
                            </div>
                            <ul class="text-xs space-y-1 text-purple-900 dark:text-purple-200 list-disc pl-4">
                                <li>
                                    Sebanyak <strong>{{ jumlahAkanLulus }} siswa</strong> akan dinyatakan <strong>LULUS RESMI</strong> dan dipindahkan ke Buku Induk Alumni.
                                </li>
                                <li v-if="siswaLulusMasihPklList.length > 0" class="font-semibold text-amber-800 dark:text-amber-300">
                                    Termasuk <strong>{{ siswaLulusMasihPklList.length }} siswa yang masih berstatus PKL</strong> ({{ siswaLulusMasihPklList.slice(0, 3).map((x) => x.nama).join(', ') }}{{ siswaLulusMasihPklList.length > 3 ? ', dst.' : '' }}) — tetap luluskan dan tutup status PKL-nya?
                                </li>
                                <li v-if="jumlahDitahan > 0" class="text-amber-800 dark:text-amber-300">
                                    Sebanyak <strong>{{ jumlahDitahan }} siswa</strong> yang tidak dicentang akan otomatis dicatat <strong>TINGGAL KELAS (Mengulang di Tingkat XII)</strong> sesuai kelas tujuan mengulang yang dipilih.
                                </li>
                            </ul>
                            <div class="flex justify-end gap-2 pt-1">
                                <button
                                    type="button"
                                    @click="showConfirmStepKelulusan = false"
                                    class="rounded-xl border border-purple-300 bg-white dark:bg-gray-800 px-3.5 py-1.5 text-xs font-semibold text-gray-700 dark:text-gray-200 cursor-pointer"
                                >
                                    Periksa Kembali
                                </button>
                                <button
                                    type="button"
                                    @click="executeKelulusanAngkatan"
                                    :disabled="formKelulusan.processing"
                                    class="rounded-xl bg-emerald-600 hover:bg-emerald-700 px-4 py-1.5 text-xs font-bold text-white shadow-sm cursor-pointer"
                                >
                                    {{ formKelulusan.processing ? 'Memproses...' : 'Ya, Eksekusi Kelulusan Sekarang' }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-t border-gray-100 bg-gray-50/80 px-6 py-4 dark:border-gray-700 dark:bg-gray-900/50">
                        <div class="text-xs space-x-3">
                            <span class="font-bold text-emerald-600 dark:text-emerald-400">
                                Akan Lulus: {{ jumlahAkanLulus }} Siswa
                            </span>
                            <span v-if="jumlahDitahan > 0" class="font-bold text-amber-600 dark:text-amber-400">
                                &bull; Ditahan (Mengulang XII): {{ jumlahDitahan }} Siswa
                            </span>
                        </div>
                        <div class="flex justify-end gap-2">
                            <button
                                type="button"
                                @click="showModalKelulusan = false"
                                class="rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 cursor-pointer"
                            >
                                Batal
                            </button>
                            <button
                                v-if="!showConfirmStepKelulusan"
                                type="button"
                                @click="showConfirmStepKelulusan = true"
                                :disabled="formKelulusan.processing || jumlahAkanLulus === 0"
                                class="rounded-xl bg-purple-600 px-5 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-purple-700 disabled:opacity-50 cursor-pointer"
                            >
                                Luluskan {{ jumlahAkanLulus }} Siswa...
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </Teleport>

        <!-- =============================================================== -->
        <!-- MODAL 3: PROSES MUTASI / NAIK KELAS / ROTASI ROMBEL BERANTAI    -->
        <!-- =============================================================== -->
        <Teleport to="body">
            <div
                v-if="showModal"
                class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-gray-900/60 p-4 backdrop-blur-sm"
                @click.self="showModal = false"
            >
                <div class="my-auto flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-3xl border border-gray-200 bg-white shadow-2xl dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center justify-between border-b border-gray-100 bg-gray-50/70 px-6 py-5 dark:border-gray-700 dark:bg-gray-900/50">
                        <div>
                            <h3 class="text-lg font-extrabold text-gray-900 dark:text-white">
                                Proses Kenaikan Kelas &amp; Rotasi/Mutasi Rombel
                            </h3>
                            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                Mendukung kenaikan tingkat (X &rarr; XI, XI &rarr; XII) maupun perombakan kelas berantai tanpa tercampur.
                            </p>
                        </div>
                        <button
                            @click="showModal = false"
                            type="button"
                            class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 font-bold text-gray-500 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 cursor-pointer"
                        >
                            &times;
                        </button>
                    </div>

                    <div class="flex-1 space-y-4 overflow-y-auto p-6">
                        <div
                            v-if="formErrorAlert"
                            class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-semibold text-rose-700"
                        >
                            {{ formErrorAlert }}
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                    Tahun Ajaran Target *
                                </label>
                                <select
                                    v-model="form.tahun_ajaran_id"
                                    @change="fetchSiswaForModal"
                                    class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-900 outline-none focus:border-indigo-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                >
                                    <option v-for="t in tahunAjaranList" :key="t.id" :value="t.id">
                                        T.A. {{ t.nama }} {{ t.is_active ? '(Aktif)' : '' }}
                                    </option>
                                </select>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                    Jenis Aksi Pembelajaran *
                                </label>
                                <select
                                    v-model="form.status_pembelajaran"
                                    class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-900 outline-none focus:border-indigo-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                >
                                    <option value="naik_kelas">Naik Kelas (X &rarr; XI atau XI &rarr; XII)</option>
                                    <option value="tinggal_kelas">Tinggal Kelas / Perombakan Rombel Setara</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                    Sumber Kelas Asal *
                                </label>
                                <select
                                    v-model="form.kelas_asal_id"
                                    @change="fetchSiswaForModal"
                                    class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-900 outline-none focus:border-indigo-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                >
                                    <option value="">Pilih Kelas Asal</option>
                                    <option v-for="k in filteredKelasAsalOptions" :key="k.id" :value="k.id">
                                        {{ k.tingkat }} - {{ k.nama }}
                                    </option>
                                </select>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                    Kelas Tujuan Spesifik *
                                </label>
                                <select
                                    v-model="form.kelas_tujuan_id"
                                    :disabled="!form.kelas_asal_id"
                                    class="w-full rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm text-gray-900 outline-none focus:border-indigo-600 disabled:bg-gray-100 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                >
                                    <option value="">Pilih Kelas Tujuan</option>
                                    <option v-for="k in filteredKelasTujuanOptions" :key="k.id" :value="k.id">
                                        {{ k.tingkat }} - {{ k.nama }}
                                    </option>
                                </select>
                            </div>
                        </div>

                        <!-- Proteksi Pintar Rotasi Kelas Berantai (DPIB 1 -> 3, DPIB 3 -> 2) -->
                        <div
                            v-if="jumlahSiswaBaruMutasiDiKelasAsal > 0"
                            class="rounded-xl border border-amber-300 bg-amber-50/80 dark:border-amber-800 dark:bg-amber-950/40 p-3.5 space-y-2"
                        >
                            <label class="flex items-start gap-2.5 cursor-pointer select-none">
                                <input
                                    type="checkbox"
                                    v-model="kecualikanSiswaBaruMutasi"
                                    class="mt-0.5 h-4 w-4 rounded border-amber-400 text-indigo-600 focus:ring-indigo-500"
                                />
                                <div class="text-xs text-amber-900 dark:text-amber-200">
                                    <span class="font-bold block">
                                        Proteksi Rotasi Kelas: Sembunyikan {{ jumlahSiswaBaruMutasiDiKelasAsal }} siswa yang baru saja dimutasi masuk ke kelas ini
                                    </span>
                                    <span class="text-[11px] text-amber-700 dark:text-amber-300">
                                        Memastikan hanya siswa penghuni asli kelas ini yang terpilih saat Anda melakukan perombakan kelas berantai (misal: DPIB 1 &rarr; 3, lalu DPIB 3 &rarr; 2).
                                    </span>
                                </div>
                            </label>
                        </div>

                        <div v-if="form.kelas_asal_id" class="space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                    Pilih Siswa ({{ form.siswa_ids.length }} / {{ displayedSiswaModal.length }} Siswa Ditampilkan)
                                </span>
                                <label class="cursor-pointer select-none text-xs font-semibold text-indigo-600 dark:text-indigo-400">
                                    <input
                                        type="checkbox"
                                        v-model="selectAll"
                                        @change="toggleSelectAll"
                                        class="mr-1.5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                    />
                                    Pilih Semua
                                </label>
                            </div>

                            <div class="max-h-52 overflow-y-auto divide-y divide-gray-100 rounded-2xl border border-gray-200 bg-white dark:divide-gray-700 dark:border-gray-700 dark:bg-gray-900">
                                <div v-if="loadingSiswa" class="py-8 text-center text-xs italic text-gray-400">
                                    Memuat data siswa...
                                </div>
                                <div v-else-if="displayedSiswaModal.length === 0" class="py-8 text-center text-xs italic text-gray-400">
                                    Tidak ada siswa yang ditampilkan pada filter ini.
                                </div>
                                <label
                                    v-for="siswa in displayedSiswaModal"
                                    :key="siswa.id"
                                    class="flex cursor-pointer items-center px-4 py-2.5 text-xs transition hover:bg-gray-50 dark:hover:bg-gray-800"
                                >
                                    <input
                                        type="checkbox"
                                        :value="siswa.id"
                                        v-model="form.siswa_ids"
                                        class="mr-3 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                    />
                                    <div class="flex-1">
                                        <span class="font-bold text-gray-900 dark:text-white">{{ siswa.nama }}</span>
                                        <span class="ml-2 font-mono text-gray-400">NISN: {{ siswa.nisn || '-' }}</span>
                                        <span
                                            v-if="siswa.status === 'pkl'"
                                            class="ml-2 rounded bg-amber-100 border border-amber-300 px-1.5 py-0.5 text-[10px] font-bold text-amber-900"
                                        >
                                            &#9888; Masih PKL {{ siswa.tempat_pkl ? `(${siswa.tempat_pkl})` : '' }}
                                        </span>
                                        <span
                                            v-if="siswa.sudah_dimutasi_masuk"
                                            class="ml-2 rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-800"
                                        >
                                            Baru Masuk: {{ siswa.info_mutasi }}
                                        </span>
                                    </div>
                                    <span class="rounded bg-indigo-50 dark:bg-indigo-900/40 px-2 py-0.5 text-[10px] font-semibold text-indigo-700 dark:text-indigo-300">
                                        Angkatan {{ siswa.angkatan || '-' }}
                                    </span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 border-t border-gray-100 bg-gray-50/70 px-6 py-4 dark:border-gray-700 dark:bg-gray-900/50">
                        <button
                            @click="showModal = false"
                            type="button"
                            class="rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            @click="submitProses"
                            type="button"
                            :disabled="form.processing || form.siswa_ids.length === 0"
                            class="rounded-xl bg-indigo-600 px-5 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-indigo-700 disabled:opacity-50 cursor-pointer"
                        >
                            {{ form.processing ? 'Memproses...' : 'Jalankan Proses' }}
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>

        <!-- =============================================================== -->
        <!-- MODAL 4: EDIT CATATAN MUTASI / SISWA PINDAHAN / TINGGAL KELAS   -->
        <!-- =============================================================== -->
        <Teleport to="body">
            <div
                v-if="showModalCatatan"
                class="fixed inset-0 z-[60] flex items-center justify-center bg-gray-900/60 p-4 backdrop-blur-sm"
                @click.self="showModalCatatan = false"
            >
                <div class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-6 shadow-2xl dark:border-gray-700 dark:bg-gray-800 space-y-4">
                    <h3 class="text-base font-extrabold text-gray-900 dark:text-white">
                        Edit Catatan Riwayat &amp; Mutasi Siswa
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Siswa: <strong>{{ selectedSiswaForCatatan?.nama || selectedRiwayatItem?.siswa?.nama }}</strong>
                    </p>
                    <form @submit.prevent="submitUpdateCatatan" class="space-y-4">
                        <textarea
                            v-model="formCatatan.catatan"
                            rows="3"
                            placeholder="Contoh: Siswa pindahan masuk di Kelas XI / Mengulang di Kelas XII..."
                            class="w-full rounded-xl border border-gray-200 bg-gray-50 p-3 text-xs text-gray-900 outline-none focus:border-indigo-600 focus:bg-white dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                        ></textarea>
                        <div class="flex justify-end gap-2">
                            <button
                                type="button"
                                @click="showModalCatatan = false"
                                class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-600 dark:border-gray-700 dark:text-gray-300 cursor-pointer"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                :disabled="formCatatan.processing"
                                class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-bold text-white hover:bg-indigo-700 cursor-pointer"
                            >
                                Simpan Catatan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>
    </div>
</template>