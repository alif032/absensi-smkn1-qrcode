<script setup>
import { ref, watch, computed } from 'vue';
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
    status_pembelajaran: 'naik_kelas', // 'naik_kelas', 'tinggal_kelas', atau 'lulus'
    kelas_asal_id: '',
    kelas_tujuan_id: '',
    siswa_ids: [],
});

// Objek Kelas Asal yang sedang dipilih di modal
const selectedKelasAsalObj = computed(() => {
    if (!form.kelas_asal_id) return null;
    return (props.kelasList || []).find((k) => Number(k.id) === Number(form.kelas_asal_id)) || null;
});

// Filter cerdas Kelas Asal berdasarkan Aksi:
// - Jika 'naik_kelas': hanya tampilkan kelas tingkat X dan XI (karena XII tidak bisa naik ke XIII)
// - Jika 'lulus': hanya tampilkan kelas tingkat XII
// - Jika 'tinggal_kelas': tampilkan semua tingkat
const filteredKelasAsalOptions = computed(() => {
    const all = props.kelasList || [];
    if (form.status_pembelajaran === 'naik_kelas') {
        return all.filter((k) => ['X', '10', 'XI', '11'].includes(String(k.tingkat).toUpperCase()));
    }
    if (form.status_pembelajaran === 'lulus') {
        return all.filter((k) => ['XII', '12'].includes(String(k.tingkat).toUpperCase()));
    }
    return all;
});

// Filter cerdas Kelas Tujuan berdasarkan Tingkat Kelas Asal:
// - Jika Kelas Asal = X dan aksi = 'naik_kelas' -> Kelas Tujuan HANYA tingkat XI
// - Jika Kelas Asal = XI dan aksi = 'naik_kelas' -> Kelas Tujuan HANYA tingkat XII
// - Jika aksi = 'tinggal_kelas' -> Kelas Tujuan HANYA tingkat yang sama dengan Kelas Asal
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

// Reset pilihan kelas asal/tujuan jika aksi status_pembelajaran berubah
watch(
    () => form.status_pembelajaran,
    () => {
        form.kelas_asal_id = '';
        form.kelas_tujuan_id = '';
        daftarSiswa.value = [];
        form.siswa_ids = [];
        selectAll.value = false;
    },
);

// Watcher Filter & Pencarian Utama (Debounced)
const handleFilter = debounce(() => {
    router.get('/akademik/riwayat-kelas', {
        tahun_ajaran_id: selectedTahun.value,
        kelas_id: selectedKelasFilter.value,
        search: searchQuery.value,
    }, { preserveState: true, replace: true });
}, 300);

watch([selectedTahun, selectedKelasFilter, searchQuery], () => {
    handleFilter();
});

// Ambil Data Siswa berdasarkan Kelas Asal
const fetchSiswaForModal = async () => {
    form.kelas_tujuan_id = '';
    if (!form.kelas_asal_id) {
        daftarSiswa.value = [];
        return;
    }

    loadingSiswa.value = true;
    try {
        const response = await fetch(`/akademik/riwayat-kelas/get-siswa?kelas_id=${form.kelas_asal_id}`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        });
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

    if (['naik_kelas', 'tinggal_kelas'].includes(form.status_pembelajaran) && !form.kelas_tujuan_id) {
        alert('Silakan tentukan Kelas Tujuan secara spesifik terlebih dahulu.');
        return;
    }

    form.post('/akademik/riwayat-kelas/proses', {
        preserveScroll: true,
        onSuccess: () => {
            showModal.value = false;
            form.reset();
            daftarSiswa.value = [];
        },
    });
};
</script>

<template>
    <Head title="Kelola Kenaikan Kelas" />

    <div class="py-8 px-6 max-w-7xl mx-auto space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
            <div>
                <h1 class="text-2xl font-extrabold text-gray-900 tracking-tight">Kelola Riwayat & Kenaikan Kelas</h1>
                <p class="text-sm text-gray-500 mt-1">Mutasi siswa antar kelas secara spesifik atau proses kelulusan menuju Buku Induk Alumni.</p>
            </div>
            <div class="flex items-center gap-3">
                <Link 
                    href="/akademik/alumni" 
                    class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-gray-200 hover:bg-gray-50 text-gray-700 font-semibold rounded-xl text-sm transition shadow-sm"
                >
                    &#127891; Lihat Buku Induk Alumni
                </Link>
                <button 
                    @click="showModal = true" 
                    class="inline-flex items-center gap-2 px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-xl text-sm transition shadow-sm shadow-indigo-200 cursor-pointer"
                >
                    + Proses Kenaikan / Kelulusan
                </button>
            </div>
        </div>

        <!-- Filter & Search Bar -->
        <div class="bg-white p-4 rounded-2xl shadow-sm border border-gray-100 flex flex-wrap gap-4 items-center justify-between">
            <div class="flex flex-wrap gap-3 w-full lg:w-auto items-center">
                <!-- Search Input Nama/NISN -->
                <div class="relative w-full sm:w-72">
                    <input 
                        type="text" 
                        v-model="searchQuery" 
                        placeholder="Cari nama atau NISN siswa..." 
                        class="w-full pl-10 pr-4 py-2 bg-gray-50/50 border border-gray-200 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600 outline-none transition"
                    />
                    <span class="absolute left-3.5 top-2.5 text-gray-400 text-sm">&#128269;</span>
                </div>  

                <select 
                    v-model="selectedTahun" 
                    class="w-full sm:w-52 px-4 py-2 bg-gray-50/50 border border-gray-200 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600 outline-none transition"
                >
                    <option value="">Semua Tahun Ajaran</option>
                    <option v-for="t in tahunAjaranList" :key="t.id" :value="t.id">{{ t.nama }} ({{ t.semester }})</option>
                </select>

                <select 
                    v-model="selectedKelasFilter" 
                    class="w-full sm:w-52 px-4 py-2 bg-gray-50/50 border border-gray-200 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600 outline-none transition"
                >
                    <option value="">Semua Kelas</option>
                    <option v-for="k in kelasList" :key="k.id" :value="k.id">{{ k.tingkat }} - {{ k.nama }}</option>
                </select>
            </div>
            <div class="text-xs text-gray-500 font-medium">
                Total Riwayat Tercatat: <span class="font-bold text-gray-800">{{ riwayatList?.total || 0 }} Data</span>
            </div>
        </div>

        <!-- Tabel Riwayat -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50/75 border-b border-gray-100 text-xs font-bold text-gray-500 uppercase tracking-wider">
                            <th class="py-4 px-6">Nama Siswa & NISN</th>
                            <th class="py-4 px-6">Kelas Terkait</th>
                            <th class="py-4 px-6">Tahun Ajaran</th>
                            <th class="py-4 px-6 text-center">Status Pembelajaran</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm text-gray-700">
                        <tr v-for="item in riwayatList?.data" :key="item.id" class="hover:bg-gray-50/60 transition-colors">
                            <td class="py-4 px-6">
                                <div class="font-bold text-gray-900">{{ item.siswa?.nama }}</div>
                                <div class="text-xs text-gray-500 font-mono mt-0.5">NISN: {{ item.siswa?.nisn || '-' }}</div>
                            </td>
                            <td class="py-4 px-6 font-medium text-gray-600">
                                {{ item.kelas?.tingkat }} - {{ item.kelas?.nama }}
                            </td>
                            <td class="py-4 px-6 text-gray-600">
                                {{ item.tahun_ajaran?.nama }} <span class="text-xs text-gray-400">({{ item.tahun_ajaran?.semester }})</span>
                            </td>
                            <td class="py-4 px-6 text-center">
                                <span 
                                    class="px-3 py-1 text-xs font-semibold rounded-full border"
                                    :class="{
                                        'bg-purple-50 text-purple-700 border-purple-200': item.status_pembelajaran === 'lulus',
                                        'bg-amber-50 text-amber-700 border-amber-200': item.status_pembelajaran === 'tinggal_kelas',
                                        'bg-emerald-50 text-emerald-700 border-emerald-200': item.status_pembelajaran !== 'lulus' && item.status_pembelajaran !== 'tinggal_kelas',
                                    }"
                                >
                                    {{
                                        item.status_pembelajaran === 'lulus'
                                            ? 'Lulus (Alumni)'
                                            : item.status_pembelajaran === 'tinggal_kelas'
                                              ? 'Tinggal Kelas / Mutasi Setara'
                                              : 'Naik Kelas'
                                    }}
                                </span>
                            </td>
                        </tr>
                        <tr v-if="!riwayatList?.data || riwayatList.data.length === 0">
                            <td colspan="4" class="py-12 text-center text-gray-400 italic">Belum ada data riwayat kelas yang tercatat.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div v-if="riwayatList?.links && riwayatList.data.length > 0" class="p-4 bg-gray-50/50 border-t border-gray-100 flex items-center justify-between">
                <p class="text-xs text-gray-500">
                    Menampilkan <span class="font-semibold">{{ riwayatList.from }}</span> sampai <span class="font-semibold">{{ riwayatList.to }}</span> dari <span class="font-semibold">{{ riwayatList.total }}</span> data
                </p>
                <div class="flex gap-1">
                    <template v-for="(link, index) in riwayatList.links" :key="index">
                        <component 
                            :is="link.url ? Link : 'span'"
                            :href="link.url"
                            v-html="link.label"
                            class="px-3 py-1.5 text-xs rounded-lg border font-medium transition"
                            :class="{
                                'bg-indigo-600 text-white border-indigo-600': link.active,
                                'bg-white text-gray-700 hover:bg-gray-100 border-gray-200': link.url && !link.active,
                                'bg-gray-100 text-gray-400 border-gray-200 cursor-not-allowed': !link.url
                            }"
                        />
                    </template>
                </div>
            </div>
        </div>

        <!-- MODAL PROSES -->
        <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4">
            <div class="bg-white rounded-3xl shadow-2xl max-w-2xl w-full max-h-[90vh] flex flex-col overflow-hidden animate-in fade-in zoom-in duration-200">
                
                <div class="px-6 py-5 border-b border-gray-100 flex justify-between items-center bg-gray-50/50">
                    <div>
                        <h3 class="text-lg font-extrabold text-gray-900">Proses Mutasi, Kenaikan Kelas & Kelulusan</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Sistem otomatis memvalidasi kesesuaian tingkat (X &rarr; XI, XI &rarr; XII, dan XII &rarr; Lulus).</p>
                    </div>
                    <button @click="showModal = false" class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 flex items-center justify-center text-gray-500 font-bold transition">&times;</button>
                </div>

                <div class="p-6 overflow-y-auto space-y-5 flex-1">
                    
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Tahun Ajaran Periode Baru *</label>
                        <select v-model="form.tahun_ajaran_id" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600 outline-none transition">
                            <option value="">Pilih Tahun Ajaran</option>
                            <option v-for="t in tahunAjaranList" :key="t.id" :value="t.id">{{ t.nama }} ({{ t.semester }})</option>
                        </select>
                        <p v-if="form.errors.tahun_ajaran_id" class="mt-1 text-xs text-rose-500">{{ form.errors.tahun_ajaran_id }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Aksi / Status Pembelajaran *</label>
                        <select v-model="form.status_pembelajaran" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600 outline-none transition">
                            <option value="naik_kelas">Naik Kelas (X &rarr; XI atau XI &rarr; XII)</option>
                            <option value="lulus">Lulus (Khusus Kelas XII &rarr; Buku Induk Alumni)</option>
                            <option value="tinggal_kelas">Tinggal Kelas / Mutasi Rombel Setara (Tingkat Sama)</option>
                        </select>
                        <p v-if="form.errors.status_pembelajaran" class="mt-1 text-xs text-rose-500">{{ form.errors.status_pembelajaran }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                            Sumber Kelas Asal *
                            <span v-if="form.status_pembelajaran === 'naik_kelas'" class="text-indigo-600 font-normal">(Hanya Tingkat X & XI)</span>
                            <span v-else-if="form.status_pembelajaran === 'lulus'" class="text-purple-600 font-normal">(Hanya Tingkat XII)</span>
                        </label>
                        <select 
                            v-model="form.kelas_asal_id" 
                            @change="fetchSiswaForModal" 
                            class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600 outline-none transition"
                        >
                            <option value="">Pilih Kelas Asal</option>
                            <option v-for="k in filteredKelasAsalOptions" :key="k.id" :value="k.id">{{ k.tingkat }} - {{ k.nama }}</option>
                        </select>
                        <p v-if="form.errors.kelas_asal_id" class="mt-1 text-xs text-rose-500">{{ form.errors.kelas_asal_id }}</p>
                    </div>

                    <div v-if="['naik_kelas', 'tinggal_kelas'].includes(form.status_pembelajaran)">
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                            Tentukan Kelas Tujuan Spesifik *
                            <span v-if="selectedKelasAsalObj && form.status_pembelajaran === 'naik_kelas'" class="text-emerald-600 font-semibold">
                                (Otomatis disaring ke Tingkat {{ String(selectedKelasAsalObj.tingkat).toUpperCase() === 'X' ? 'XI' : 'XII' }})
                            </span>
                        </label>
                        <select
                            v-model="form.kelas_tujuan_id"
                            :disabled="!form.kelas_asal_id"
                            class="w-full px-4 py-2.5 bg-white border border-gray-200 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600 outline-none transition disabled:bg-gray-100 disabled:text-gray-400"
                        >
                            <option value="">
                                {{ form.kelas_asal_id ? 'Pilih Kelas Tujuan Secara Tepat' : 'Pilih Kelas Asal terlebih dahulu...' }}
                            </option>
                            <option v-for="k in filteredKelasTujuanOptions" :key="k.id" :value="k.id">{{ k.tingkat }} - {{ k.nama }}</option>
                        </select>
                        <p v-if="form.errors.kelas_tujuan_id" class="mt-1 text-xs text-rose-500">{{ form.errors.kelas_tujuan_id }}</p>
                    </div>

                    <div v-if="form.kelas_asal_id" class="space-y-2">
                        <div class="flex justify-between items-center">
                            <span class="text-xs font-bold text-gray-700 uppercase tracking-wider">Daftar Siswa ({{ daftarSiswa.length }} Siswa)</span>
                            <label class="text-xs text-indigo-600 font-semibold cursor-pointer select-none">
                                <input type="checkbox" v-model="selectAll" @change="toggleSelectAll" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 mr-1.5" />
                                Pilih Semua
                            </label>
                        </div>

                        <div class="border border-gray-200 rounded-2xl max-h-56 overflow-y-auto divide-y divide-gray-100 bg-white">
                            <div v-if="loadingSiswa" class="py-8 text-center text-xs text-gray-400 italic">Memuat data siswa...</div>
                            <div v-else-if="daftarSiswa.length === 0" class="py-8 text-center text-xs text-gray-400 italic">Tidak ada siswa aktif di kelas ini.</div>
                            <label 
                                v-for="siswa in daftarSiswa" 
                                :key="siswa.id" 
                                class="flex items-center px-4 py-2.5 hover:bg-gray-50/80 cursor-pointer text-sm transition"
                            >
                                <input type="checkbox" :value="siswa.id" v-model="form.siswa_ids" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 mr-3" />
                                <div class="flex-1">
                                    <span class="font-semibold text-gray-900">{{ siswa.nama }}</span>
                                    <span class="text-xs text-gray-400 ml-2 font-mono">NISN: {{ siswa.nisn || '-' }}</span>
                                </div>
                                <span class="text-xs px-2 py-0.5 bg-gray-100 rounded text-gray-600">{{ siswa.jenis_kelamin }}</span>
                            </label>
                        </div>
                    </div>

                </div>

                <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50 flex justify-end gap-3">
                    <button @click="showModal = false" type="button" class="px-4 py-2.5 bg-white border border-gray-200 hover:bg-gray-50 text-gray-700 font-semibold rounded-xl text-xs transition">
                        Batal
                    </button>
                    <button 
                        @click="submitProses" 
                        type="button" 
                        :disabled="form.processing || form.siswa_ids.length === 0"
                        class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 disabled:bg-indigo-300 text-white font-semibold rounded-xl text-xs transition shadow-sm"
                    >
                        {{ form.processing ? 'Memproses...' : 'Jalankan Proses' }}
                    </button>
                </div>

            </div>
        </div>
    </div>
</template>