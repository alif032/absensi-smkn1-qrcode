<script setup>
import { ref, watch } from 'vue';
import { useForm, Head, router, Link } from '@inertiajs/vue3';
import debounce from 'lodash/debounce';

const props = defineProps({
    pklList: Object,
    kelasList: Array,
    tahunAktif: Object,
    filters: Object,
});

const searchQuery = ref(props.filters?.search || '');
const showModal = ref(false);

// State untuk Modal Pencarian Siswa
const searchSiswaModal = ref('');
const selectedKelasFilter = ref('semua');
const daftarSiswaAktif = ref([]);
const loadingSiswa = ref(false);

const form = useForm({
    siswa_ids: [],
    tempat_pkl: '',
    tanggal_mulai: '',
    tanggal_selesai: '',
});

// Handler Pencarian Utama di Halaman
const handleSearch = debounce(() => {
    router.get('/akademik/pkl', { search: searchQuery.value }, { preserveState: true, replace: true });
}, 300);

watch(searchQuery, () => handleSearch());

// Pencarian Siswa Aktif Real-Time untuk Modal Penempatan
const fetchSiswaAktif = debounce(async () => {
    loadingSiswa.value = true;
    try {
        const url = `/akademik/pkl/search-siswa-aktif?search=${encodeURIComponent(searchSiswaModal.value)}&kelas_id=${selectedKelasFilter.value}`;
        const res = await fetch(url, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        daftarSiswaAktif.value = await res.json();
    } catch (err) {
        console.error('Gagal mengambil data siswa aktif:', err);
    } finally {
        loadingSiswa.value = false;
    }
}, 300);

watch([searchSiswaModal, selectedKelasFilter], () => {
    fetchSiswaAktif();
});

const openModal = () => {
    showModal.value = true;
    searchSiswaModal.value = '';
    form.reset();
    form.clearErrors();
    fetchSiswaAktif();
};

const submitPkl = () => {
    form.post('/akademik/pkl/proses', {
        preserveScroll: true,
        onSuccess: () => {
            showModal.value = false;
            form.reset();
        },
    });
};

const tarikSiswa = (id, nama) => {
    if (confirm(`Apakah Anda yakin ingin menarik "${nama}" kembali dari PKL ke kelas aktif?`)) {
        router.delete(`/akademik/pkl/${id}`, { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Kelola Penempatan PKL" />

    <div class="min-h-screen bg-gray-50 dark:bg-gray-900 py-8 px-4 sm:px-6 transition-colors duration-300">
        <div class="max-w-7xl mx-auto space-y-6">

            <!-- Header -->
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-white dark:bg-gray-800 p-6 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white tracking-tight">
                            Penempatan PKL (Magang)
                        </h1>
                        <span
                            v-if="tahunAktif"
                            class="px-2.5 py-0.5 text-xs font-bold bg-indigo-50 dark:bg-indigo-900/40 text-indigo-700 dark:text-indigo-300 border border-indigo-100 dark:border-indigo-800 rounded-lg"
                        >
                            T.A. {{ tahunAktif.nama }} ({{ tahunAktif.semester }})
                        </span>
                    </div>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                        Kelola dan kelompokkan siswa Tingkat XI & XII yang sedang melaksanakan Praktik Kerja Lapangan di industri/instansi.
                    </p>
                </div>

                <button
                    @click="openModal"
                    class="inline-flex items-center gap-2 px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 text-white font-semibold rounded-xl text-sm transition shadow-sm cursor-pointer"
                >
                    <span class="text-lg leading-none">+</span> Daftarkan Siswa PKL
                </button>
            </div>

            <!-- Filter & Bar Pencarian -->
            <div class="bg-white dark:bg-gray-800 p-4 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 flex flex-col sm:flex-row justify-between items-center gap-4">
                <div class="relative w-full sm:w-96">
                    <span class="absolute left-3.5 top-3 text-gray-400 text-sm">&#128269;</span>
                    <input
                        type="text"
                        v-model="searchQuery"
                        placeholder="Cari nama, NISN, atau tempat PKL..."
                        class="w-full pl-10 pr-4 py-2.5 bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-gray-900 dark:text-white rounded-xl text-sm outline-none focus:bg-white dark:focus:bg-gray-900 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600 transition"
                    />
                </div>

                <div class="text-xs font-medium text-gray-500 dark:text-gray-400">
                    Total Siswa Sedang PKL:
                    <span class="font-extrabold text-indigo-600 dark:text-indigo-400 text-sm ml-1">
                        {{ pklList?.total || 0 }} Orang
                    </span>
                </div>
            </div>

            <!-- Tabel Data PKL -->
            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50 dark:bg-gray-900/60 border-b border-gray-200 dark:border-gray-700 text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                <th class="py-4 px-6">Siswa & NISN</th>
                                <th class="py-4 px-6">Kelas</th>
                                <th class="py-4 px-6">Tempat / Instansi PKL</th>
                                <th class="py-4 px-6">Periode Pelaksanaan</th>
                                <th class="py-4 px-6 text-center">Status</th>
                                <th class="py-4 px-6 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700 text-sm text-gray-700 dark:text-gray-300">
                            <tr
                                v-for="siswa in pklList?.data"
                                :key="siswa.id"
                                class="hover:bg-gray-50/60 dark:hover:bg-gray-700/40 transition-colors"
                            >
                                <td class="py-4 px-6">
                                    <div class="font-bold text-gray-900 dark:text-white">{{ siswa.nama }}</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400 font-mono mt-0.5">
                                        NISN: {{ siswa.nisn || '-' }}
                                    </div>
                                </td>
                                <td class="py-4 px-6">
                                    <span class="px-2.5 py-1 bg-gray-100 dark:bg-gray-700 rounded-lg text-xs font-semibold text-gray-700 dark:text-gray-200">
                                        {{ siswa.kelas ? `${siswa.kelas.tingkat} - ${siswa.kelas.nama}` : '-' }}
                                    </span>
                                </td>
                                <td class="py-4 px-6">
                                    <div class="font-bold text-indigo-900 dark:text-indigo-300">
                                        {{ siswa.tempat_pkl || 'Belum diatur' }}
                                    </div>
                                </td>
                                <td class="py-4 px-6 text-xs text-gray-600 dark:text-gray-300">
                                    <div v-if="siswa.tanggal_mulai_pkl" class="font-medium">
                                        {{ siswa.tanggal_mulai_pkl }}
                                        <span class="text-gray-400">s/d</span>
                                        {{ siswa.tanggal_selesai_pkl || 'Selesai' }}
                                    </div>
                                    <div v-else class="text-gray-400 italic">Periode belum diisi</div>
                                </td>
                                <td class="py-4 px-6 text-center">
                                    <span class="px-3 py-1 text-xs font-semibold rounded-full bg-amber-50 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-800 inline-flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> PKL Aktif
                                    </span>
                                </td>
                                <td class="py-4 px-6 text-center">
                                    <button
                                        @click="tarikSiswa(siswa.id, siswa.nama)"
                                        class="px-3 py-1.5 bg-rose-50 dark:bg-rose-900/30 hover:bg-rose-100 dark:hover:bg-rose-900/50 text-rose-600 dark:text-rose-400 rounded-lg font-semibold text-xs border border-rose-200 dark:border-rose-800 transition cursor-pointer"
                                    >
                                        Tarik ke Sekolah
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="!pklList?.data || pklList.data.length === 0">
                                <td colspan="6" class="py-12 text-center text-gray-400 dark:text-gray-500 italic">
                                    Belum ada siswa yang terdaftar dalam program PKL.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div
                    v-if="pklList?.links && pklList.data.length > 0"
                    class="p-4 bg-gray-50/70 dark:bg-gray-900/30 border-t border-gray-200 dark:border-gray-700 flex flex-col sm:flex-row items-center justify-between gap-3"
                >
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Menampilkan <span class="font-semibold text-gray-700 dark:text-gray-200">{{ pklList.from }}</span> sampai
                        <span class="font-semibold text-gray-700 dark:text-gray-200">{{ pklList.to }}</span> dari
                        <span class="font-semibold text-gray-700 dark:text-gray-200">{{ pklList.total }}</span> siswa
                    </p>
                    <div class="flex flex-wrap gap-1">
                        <template v-for="(link, idx) in pklList.links" :key="idx">
                            <component
                                :is="link.url ? Link : 'span'"
                                :href="link.url"
                                v-html="link.label"
                                class="px-3 py-1.5 text-xs rounded-lg border font-medium transition cursor-pointer"
                                :class="{
                                    'bg-indigo-600 text-white border-indigo-600': link.active,
                                    'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 border-gray-200 dark:border-gray-600':
                                        link.url && !link.active,
                                    'bg-gray-100 dark:bg-gray-900 text-gray-400 dark:text-gray-600 border-gray-200 dark:border-gray-700 cursor-not-allowed':
                                        !link.url,
                                }"
                            />
                        </template>
                    </div>
                </div>
            </div>

            <!-- MODAL PENDAFTARAN PKL -->
            <div
                v-if="showModal"
                class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 backdrop-blur-sm p-4"
            >
                <div class="bg-white dark:bg-gray-800 rounded-3xl shadow-2xl max-w-xl w-full max-h-[90vh] flex flex-col overflow-hidden border border-gray-200 dark:border-gray-700">
                    <!-- Modal Header -->
                    <div class="px-6 py-5 border-b border-gray-200 dark:border-gray-700 flex justify-between items-center bg-gray-50 dark:bg-gray-900/50">
                        <div>
                            <h3 class="text-lg font-extrabold text-gray-900 dark:text-white">
                                Daftarkan Penempatan PKL
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                Pilih siswa aktif (Tingkat XI & XII) dan tentukan lokasi magang/industri.
                            </p>
                        </div>

                        <button
                            @click="showModal = false"
                            class="w-8 h-8 rounded-full bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 dark:hover:bg-gray-600 font-bold text-gray-500 dark:text-gray-300 transition flex items-center justify-center cursor-pointer"
                        >
                            &times;
                        </button>
                    </div>

                    <!-- Modal Body -->
                    <div class="p-6 overflow-y-auto space-y-4 flex-1">
                        <!-- Input Instansi -->
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-1">
                                Nama Tempat / Perusahaan PKL *
                            </label>
                            <input
                                type="text"
                                v-model="form.tempat_pkl"
                                placeholder="Contoh: PT Telekomunikasi / Diskominfo"
                                class="w-full px-4 py-2.5 border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white rounded-xl text-sm outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600"
                            />
                            <span v-if="form.errors.tempat_pkl" class="block text-xs text-rose-500 mt-1">
                                {{ form.errors.tempat_pkl }}
                            </span>
                        </div>

                        <!-- Input Tanggal (Dengan Pengunci :min & Pesan Error) -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-1">
                                    Tanggal Mulai
                                </label>
                                <input
                                    type="date"
                                    v-model="form.tanggal_mulai"
                                    class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white rounded-xl text-sm outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600"
                                    :class="{ 'border-rose-500': form.errors.tanggal_mulai }"
                                />
                                <span v-if="form.errors.tanggal_mulai" class="block text-xs text-rose-500 mt-1">
                                    {{ form.errors.tanggal_mulai }}
                                </span>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-1">
                                    Tanggal Selesai
                                </label>
                                <input
                                    type="date"
                                    v-model="form.tanggal_selesai"
                                    :min="form.tanggal_mulai || undefined"
                                    class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white rounded-xl text-sm outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600"
                                    :class="{ 'border-rose-500': form.errors.tanggal_selesai }"
                                />
                                <span v-if="form.errors.tanggal_selesai" class="block text-xs text-rose-500 mt-1">
                                    {{ form.errors.tanggal_selesai }}
                                </span>
                            </div>
                        </div>

                        <!-- Section Pilih Siswa Aktif -->
                        <div class="space-y-2 pt-2 border-t border-gray-100 dark:border-gray-700">
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase">
                                Pilih Siswa Aktif Sekolah (Tingkat XI & XII) *
                            </label>

                            <!-- Search & Filter Kelas -->
                            <div class="flex gap-2">
                                <input
                                    type="text"
                                    v-model="searchSiswaModal"
                                    placeholder="Cari nama atau NISN..."
                                    class="flex-1 px-3.5 py-2 border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white rounded-xl text-xs outline-none focus:border-indigo-600"
                                />
                                <select
                                    v-model="selectedKelasFilter"
                                    class="px-3 py-2 border border-gray-200 dark:border-gray-700 rounded-xl text-xs outline-none focus:border-indigo-600 bg-gray-50 dark:bg-gray-900 text-gray-900 dark:text-white"
                                >
                                    <option value="semua">Semua Kelas (XI & XII)</option>
                                    <option v-for="k in kelasList" :key="k.id" :value="k.id">
                                        {{ k.tingkat }} - {{ k.nama }}
                                    </option>
                                </select>
                            </div>

                            <!-- Daftar Checklist Siswa -->
                            <div class="border border-gray-200 dark:border-gray-700 rounded-2xl max-h-48 overflow-y-auto divide-y divide-gray-100 dark:divide-gray-700 p-1 bg-gray-50/50 dark:bg-gray-900/50">
                                <div v-if="loadingSiswa" class="text-center text-xs text-gray-400 py-6">
                                    Memuat daftar siswa aktif...
                                </div>
                                <label
                                    v-for="s in daftarSiswaAktif"
                                    :key="s.id"
                                    class="flex items-center px-3 py-2.5 hover:bg-white dark:hover:bg-gray-800 cursor-pointer rounded-xl transition text-sm select-none"
                                >
                                    <input
                                        type="checkbox"
                                        :value="s.id"
                                        v-model="form.siswa_ids"
                                        class="rounded text-indigo-600 focus:ring-indigo-500 mr-3 w-4 h-4"
                                    />
                                    <div class="flex-1">
                                        <span class="font-bold text-gray-800 dark:text-gray-200 block text-xs">
                                            {{ s.nama }}
                                        </span>
                                        <span class="text-[11px] text-gray-400 font-mono">
                                            NISN: {{ s.nisn || '-' }}
                                        </span>
                                    </div>
                                    <span class="px-2 py-0.5 bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800 rounded-md text-[10px] font-bold">
                                        Aktif
                                    </span>
                                </label>
                                <div
                                    v-if="!loadingSiswa && daftarSiswaAktif.length === 0"
                                    class="text-center text-xs text-gray-400 py-6"
                                >
                                    Tidak ada siswa aktif Tingkat XI/XII yang ditemukan.
                                </div>
                            </div>
                            <span v-if="form.errors.siswa_ids" class="text-xs text-rose-500">
                                {{ form.errors.siswa_ids }}
                            </span>
                        </div>
                    </div>

                    <!-- Modal Footer -->
                    <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/50 flex justify-between items-center">
                        <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">
                            Terpilih: {{ form.siswa_ids.length }} Siswa
                        </span>
                        <div class="flex gap-2">
                            <button
                                @click="showModal = false"
                                class="px-4 py-2.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700 rounded-xl text-xs font-semibold text-gray-700 dark:text-gray-300 transition cursor-pointer"
                            >
                                Batal
                            </button>
                            <button
                                @click="submitPkl"
                                :disabled="form.processing || form.siswa_ids.length === 0"
                                class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white rounded-xl text-xs font-bold transition shadow-sm cursor-pointer"
                            >
                                Simpan Penempatan
                            </button>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</template>