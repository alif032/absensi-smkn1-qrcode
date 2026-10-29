<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { Users, Shield, Plus } from 'lucide-vue-next';
import SearchableSelect from '@/components/SearchableSelect.vue';

const props = defineProps<{
    pegawaiList: any;
    allPegawais: Array<{ id: number; kode_pegawai: string; nama: string; tipe_pegawai?: string }>;
    programList: Array<any>;
    konsentrasiList: Array<any>;
    kelasList: Array<any>;
    filters: { search?: string; jabatan?: string };
}>();

const page = usePage();
const flashSuccess = computed(() => (page.props.flash as any)?.success);

const activeTab = ref<'penugasan' | 'direktori'>('penugasan');
const searchKelas = ref('');
const filterTingkatKelas = ref('');

const filteredKelasList = computed(() => {
    return (props.kelasList || []).filter((k) => {
        const matchTingkat = !filterTingkatKelas.value || k.tingkat === filterTingkatKelas.value;
        const q = searchKelas.value.trim().toLowerCase();
        const matchSearch =
            !q ||
            (k.nama || '').toLowerCase().includes(q) ||
            (k.wali_kelas?.nama || '').toLowerCase().includes(q);
        return matchTingkat && matchSearch;
    });
});

// Penugasan Jabatan Handler (Menerima ID Pegawai langsung dari SearchableSelect)
const assignJabatanValue = (
    jenis: 'kaprog' | 'ketua_konsentrasi' | 'wali_kelas',
    targetId: number,
    pegawaiId: number | null,
) => {
    router.post(
        '/akademik/pegawai/penugasan',
        {
            jenis,
            target_id: targetId,
            pegawai_id: pegawaiId,
        },
        {
            preserveScroll: true,
            preserveState: true,
        },
    );
};

// Filter Direktori Pegawai
const searchPegawai = ref(props.filters?.search || '');
const filterJabatan = ref(props.filters?.jabatan || '');

const applyPegawaiFilter = () => {
    router.get(
        '/akademik/pegawai',
        {
            search: searchPegawai.value || undefined,
            jabatan: filterJabatan.value || undefined,
        },
        {
            preserveScroll: true,
            preserveState: true,
            replace: true,
        },
    );
};

// Modal CRUD Pegawai
const showModal = ref(false);
const isEdit = ref(false);
const selectedId = ref<number | null>(null);

const form = useForm({
    kode_pegawai: '',
    nama: '',
    status_pegawai: '',
    tipe_pegawai: 'Guru',
});

const openCreateModal = () => {
    isEdit.value = false;
    selectedId.value = null;
    form.reset();
    form.clearErrors();
    showModal.value = true;
};

const openEditModal = (item: any) => {
    if (!item) return;
    isEdit.value = true;
    selectedId.value = item.id;
    form.kode_pegawai = item.kode_pegawai || '';
    form.nama = item.nama || '';
    form.status_pegawai = item.status_pegawai || '';
    form.tipe_pegawai = item.tipe_pegawai || '';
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
        form.put(`/akademik/pegawai/${selectedId.value}`, {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    } else {
        form.post('/akademik/pegawai', {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    }
};

const deletePegawai = (id: number) => {
    if (confirm('Apakah Anda yakin ingin menghapus data pegawai ini?')) {
        router.delete(`/akademik/pegawai/${id}`, { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Pegawai & Penugasan Jabatan" />

    <div class="p-4 sm:p-6 max-w-7xl mx-auto space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white">
                    Manajemen Pegawai & Penugasan Jabatan
                </h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    Tetapkan Kaprog, Ketua Konsentrasi, dan Wali Kelas dengan pencarian cepat. Sistem otomatis menyinkronkan akun & cakupan data (*Data Scoping*).
                </p>
            </div>
            <button
                type="button"
                @click="openCreateModal"
                class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-xl text-xs shadow cursor-pointer"
            >
                <Plus class="size-4" />
                <span>Tambah Pegawai</span>
            </button>
        </div>

        <div
            v-if="flashSuccess"
            class="rounded-xl border border-emerald-200 bg-emerald-50 dark:bg-emerald-950/40 dark:border-emerald-800 px-4 py-3 text-xs font-semibold text-emerald-800 dark:text-emerald-300"
        >
            {{ flashSuccess }}
        </div>

        <!-- Tabs Navigation -->
        <div class="flex flex-wrap gap-2 border-b border-slate-200 dark:border-slate-800 pb-3">
            <button
                type="button"
                @click="activeTab = 'penugasan'"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold transition cursor-pointer"
                :class="
                    activeTab === 'penugasan'
                        ? 'bg-indigo-600 text-white shadow-sm'
                        : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-200'
                "
            >
                <Shield class="size-4" />
                <span>1. Matriks Penugasan (Kaprog, Ketua Konsentrasi, & Wali Kelas)</span>
            </button>
            <button
                type="button"
                @click="activeTab = 'direktori'"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold transition cursor-pointer"
                :class="
                    activeTab === 'direktori'
                        ? 'bg-indigo-600 text-white shadow-sm'
                        : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-200'
                "
            >
                <Users class="size-4" />
                <span>2. Direktori Data Pegawai ({{ pegawaiList?.total || 0 }})</span>
            </button>
        </div>

        <!-- ==========================================================
             TAB 1: MATRIKS PENUGASAN JABATAN & HAK AKSES DATA SCOPING
        =========================================================== -->
        <div v-if="activeTab === 'penugasan'" class="space-y-6">
            <div class="rounded-xl border border-blue-200 dark:border-blue-900/50 bg-blue-50/60 dark:bg-blue-950/20 p-4 text-xs text-slate-700 dark:text-slate-300 leading-relaxed">
                <strong class="font-bold text-blue-700 dark:text-blue-400">Info Otomatisasi Akun & Pencarian Cepat:</strong>
                Klik kolom pemilihan di bawah lalu ketik potongan <strong>Nama Guru</strong> atau <strong>Kode Pegawai</strong> untuk mencari secara instan tanpa perlu scroll manual. Akun login otomatis dibuat dengan email
                <code class="px-1.5 py-0.5 rounded bg-white dark:bg-slate-800 font-mono text-indigo-600">[kode_pegawai]@smkn1.sch.id</code>
                dan password default <code class="px-1.5 py-0.5 rounded bg-white dark:bg-slate-800 font-mono text-indigo-600">password123</code>.
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Panel A: Ketua Program Keahlian (Kaprog) -->
                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs">
                    <div class="border-b border-slate-100 dark:border-slate-800 px-5 py-4 bg-slate-50/50 dark:bg-slate-800/40 rounded-t-2xl">
                        <h2 class="font-bold text-sm text-slate-900 dark:text-white">
                            A. Ketua Program Keahlian (Kaprog)
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Dapat memantau seluruh konsentrasi keahlian dan kelas di bawah Program Keahliannya.
                        </p>
                    </div>
                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        <div
                            v-for="prog in programList"
                            :key="prog.id"
                            class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                        >
                            <div>
                                <div class="font-bold text-xs text-indigo-600 dark:text-indigo-400 font-mono">
                                    {{ prog.kode }}
                                </div>
                                <div class="font-semibold text-sm text-slate-900 dark:text-white">
                                    {{ prog.nama }}
                                </div>
                            </div>
                            <div class="w-full sm:w-72">
                                <SearchableSelect
                                    :model-value="prog.kaprog_id"
                                    :options="allPegawais"
                                    placeholder="Ketik & pilih Kaprog..."
                                    @change="(val) => assignJabatanValue('kaprog', prog.id, val)"
                                />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Panel B: Ketua Konsentrasi Keahlian -->
                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs">
                    <div class="border-b border-slate-100 dark:border-slate-800 px-5 py-4 bg-slate-50/50 dark:bg-slate-800/40 rounded-t-2xl">
                        <h2 class="font-bold text-sm text-slate-900 dark:text-white">
                            B. Ketua Konsentrasi Keahlian
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Hanya dapat memantau siswa dan kelas pada Konsentrasi Keahlian spesifik yang diampunya.
                        </p>
                    </div>
                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        <div
                            v-for="kon in konsentrasiList"
                            :key="kon.id"
                            class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                        >
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-xs text-emerald-600 dark:text-emerald-400 font-mono">
                                        {{ kon.kode }}
                                    </span>
                                    <span class="text-[11px] text-slate-400">
                                        (Program: {{ kon.program_keahlian?.kode || '-' }})
                                    </span>
                                </div>
                                <div class="font-semibold text-sm text-slate-900 dark:text-white">
                                    {{ kon.nama }}
                                </div>
                            </div>
                            <div class="w-full sm:w-72">
                                <SearchableSelect
                                    :model-value="kon.ketua_id"
                                    :options="allPegawais"
                                    placeholder="Ketik & pilih Ketua..."
                                    @change="(val) => assignJabatanValue('ketua_konsentrasi', kon.id, val)"
                                />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Panel C: Wali Kelas per Rombel (72 Kelas) -->
            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs">
                <div class="border-b border-slate-100 dark:border-slate-800 px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/50 dark:bg-slate-800/40 rounded-t-2xl">
                    <div>
                        <h2 class="font-bold text-sm text-slate-900 dark:text-white">
                            C. Penugasan Wali Kelas per Rombel ({{ filteredKelasList.length }} Kelas)
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Wali Kelas hanya dapat melihat dan mengubah status izin/sakit/dispensasi siswa di kelas binaannya sendiri.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <select
                            v-model="filterTingkatKelas"
                            class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-1.5 text-xs font-semibold dark:text-white"
                        >
                            <option value="">Semua Tingkat</option>
                            <option value="X">Tingkat X</option>
                            <option value="XI">Tingkat XI</option>
                            <option value="XII">Tingkat XII</option>
                        </select>
                        <input
                            v-model="searchKelas"
                            type="text"
                            placeholder="Cari kelas / wali kelas..."
                            class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-1.5 text-xs dark:text-white"
                        />
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 p-4">
                    <div
                        v-for="kls in filteredKelasList"
                        :key="kls.id"
                        class="rounded-xl border border-slate-200 dark:border-slate-800 p-3.5 space-y-2.5 bg-slate-50/40 dark:bg-slate-800/20"
                    >
                        <div class="flex items-center justify-between">
                            <span class="font-extrabold text-sm text-slate-900 dark:text-white">
                                {{ kls.nama }}
                            </span>
                            <span
                                class="px-2 py-0.5 rounded text-[10px] font-bold"
                                :class="
                                    kls.wali_kelas_id
                                        ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300'
                                        : 'bg-slate-200 text-slate-600 dark:bg-slate-800 dark:text-slate-400'
                                "
                            >
                                {{ kls.wali_kelas_id ? 'Terisi' : 'Kosong' }}
                            </span>
                        </div>

                        <SearchableSelect
                            :model-value="kls.wali_kelas_id"
                            :options="allPegawais"
                            placeholder="Ketik & pilih Wali Kelas..."
                            @change="(val) => assignJabatanValue('wali_kelas', kls.id, val)"
                        />
                    </div>
                </div>
            </div>
        </div>

        <!-- ==========================================================
             TAB 2: DIREKTORI DATA PEGAWAI & AKUN LOGIN
        =========================================================== -->
        <div v-else class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-800">
                <div class="flex flex-wrap items-center gap-2 flex-1">
                    <input
                        v-model="searchPegawai"
                        @keyup.enter="applyPegawaiFilter"
                        type="text"
                        placeholder="Cari Nama atau Kode Pegawai..."
                        class="w-full sm:w-72 rounded-xl border border-slate-300 dark:border-slate-700 bg-transparent px-3.5 py-2 text-xs dark:text-white"
                    />
                    <select
                        v-model="filterJabatan"
                        @change="applyPegawaiFilter"
                        class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-xs font-semibold dark:text-white"
                    >
                        <option value="">Semua Pegawai</option>
                        <option value="kaprog">Menjabat Kaprog</option>
                        <option value="ketua_konsentrasi">Menjabat Ketua Konsentrasi</option>
                        <option value="wali_kelas">Menjabat Wali Kelas</option>
                    </select>
                    <button
                        type="button"
                        @click="applyPegawaiFilter"
                        class="px-4 py-2 bg-slate-800 text-white rounded-xl text-xs font-semibold cursor-pointer"
                    >
                        Cari
                    </button>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-xs font-semibold uppercase text-slate-600 dark:text-slate-300">
                            <tr>
                                <th class="px-4 py-3">Kode</th>
                                <th class="px-4 py-3">Nama Pegawai</th>
                                <th class="px-4 py-3">Status & Tipe</th>
                                <th class="px-4 py-3">Jabatan Aktif</th>
                                <th class="px-4 py-3">Akun Login Sistem</th>
                                <th class="px-4 py-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                            <tr v-for="item in pegawaiList?.data" :key="item.id" class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                                <td class="px-4 py-3 font-mono font-bold text-indigo-600 dark:text-indigo-400">
                                    {{ item.kode_pegawai }}
                                </td>
                                <td class="px-4 py-3 font-semibold text-slate-900 dark:text-white">
                                    {{ item.nama }}
                                </td>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-400">
                                    <div>{{ item.tipe_pegawai || '-' }}</div>
                                    <div class="text-[11px] text-slate-400">{{ item.status_pegawai || '-' }}</div>
                                </td>
                                <td class="px-4 py-3 space-y-1">
                                    <div
                                        v-for="prog in item.program_dipimpin"
                                        :key="`p-${prog.id}`"
                                        class="inline-block mr-1 px-2 py-0.5 rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-950 dark:text-indigo-300 font-bold text-[11px]"
                                    >
                                        Kaprog: {{ prog.kode }}
                                    </div>
                                    <div
                                        v-for="kon in item.konsentrasi_dipimpin"
                                        :key="`k-${kon.id}`"
                                        class="inline-block mr-1 px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300 font-bold text-[11px]"
                                    >
                                        Ka. Konsentrasi: {{ kon.kode }}
                                    </div>
                                    <div
                                        v-for="kls in item.kelas_binaan"
                                        :key="`w-${kls.id}`"
                                        class="inline-block mr-1 px-2 py-0.5 rounded bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300 font-bold text-[11px]"
                                    >
                                        Wali Kelas: {{ kls.nama }}
                                    </div>
                                    <span
                                        v-if="!item.program_dipimpin?.length && !item.konsentrasi_dipimpin?.length && !item.kelas_binaan?.length"
                                        class="text-slate-400"
                                    >
                                        -
                                    </span>
                                </td>
                                <td class="px-4 py-3 font-mono text-[11px]">
                                    <div v-if="item.user" class="text-emerald-600 dark:text-emerald-400 font-semibold">
                                        {{ item.user.email }}
                                    </div>
                                    <span v-else class="text-slate-400">Otomatis saat diberi jabatan</span>
                                </td>
                                <td class="px-4 py-3 text-center space-x-1.5 whitespace-nowrap">
                                    <button
                                        type="button"
                                        @click="openEditModal(item)"
                                        class="px-2.5 py-1 rounded bg-amber-50 text-amber-600 font-semibold cursor-pointer"
                                    >
                                        Edit
                                    </button>
                                    <button
                                        type="button"
                                        @click="deletePegawai(item.id)"
                                        class="px-2.5 py-1 rounded bg-rose-50 text-rose-600 font-semibold cursor-pointer"
                                    >
                                        Hapus
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div
                    v-if="pegawaiList?.links && pegawaiList.links.length > 3"
                    class="flex flex-col sm:flex-row items-center justify-between gap-3 border-t border-slate-200 dark:border-slate-800 px-4 py-3 text-xs text-slate-500"
                >
                    <div>
                        Menampilkan {{ pegawaiList.from || 0 }} - {{ pegawaiList.to || 0 }} dari {{ pegawaiList.total }} pegawai
                    </div>
                    <div class="flex flex-wrap gap-1">
                        <button
                            v-for="(link, idx) in pegawaiList.links"
                            :key="idx"
                            type="button"
                            :disabled="!link.url"
                            @click="link.url && router.get(link.url, {}, { preserveState: true, replace: true })"
                            v-html="link.label"
                            class="px-3 py-1 rounded border text-xs cursor-pointer"
                            :class="{
                                'bg-indigo-600 text-white border-indigo-600 font-bold': link.active,
                                'bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 border-slate-300 dark:border-slate-700': !link.active && link.url,
                                'text-slate-300 border-slate-200 cursor-not-allowed': !link.url,
                            }"
                        />
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Tambah/Edit Pegawai -->
        <Teleport to="body">
            <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-xl w-full max-w-md p-6 space-y-4">
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">
                        {{ isEdit ? 'Edit Data Pegawai' : 'Tambah Data Pegawai' }}
                    </h3>
                    <form @submit.prevent="submitForm" class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">
                                Kode Pegawai (ID Sinkronisasi Master / SSO) *
                            </label>
                            <input
                                v-model="form.kode_pegawai"
                                type="text"
                                :readonly="isEdit"
                                class="w-full px-3 py-2 border rounded-xl text-sm dark:bg-slate-800 dark:text-white read-only:bg-slate-100 dark:read-only:bg-slate-800/60 read-only:text-slate-500"
                                required
                            />
                            <p v-if="isEdit" class="mt-1 text-[11px] text-slate-400">
                                Kode pegawai dikunci agar tetap sinkron dengan file Master Excel & integrasi SSO Gapura.
                            </p>
                            <p v-if="form.errors.kode_pegawai" class="mt-1 text-xs text-rose-500">{{ form.errors.kode_pegawai }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Lengkap & Gelar *</label>
                            <input v-model="form.nama" type="text" class="w-full px-3 py-2 border rounded-xl text-sm dark:bg-slate-800 dark:text-white" required />
                            <p v-if="form.errors.nama" class="mt-1 text-xs text-rose-500">{{ form.errors.nama }}</p>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Status Pegawai</label>
                                <input v-model="form.status_pegawai" type="text" placeholder="PNS / PPPK / Honorer" class="w-full px-3 py-2 border rounded-xl text-sm dark:bg-slate-800 dark:text-white" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Tipe Pegawai</label>
                                <input v-model="form.tipe_pegawai" type="text" placeholder="Guru / TU" class="w-full px-3 py-2 border rounded-xl text-sm dark:bg-slate-800 dark:text-white" />
                            </div>
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="closeModal" class="px-4 py-2 border rounded-xl text-xs font-semibold text-slate-600 dark:text-slate-300 cursor-pointer">Batal</button>
                            <button type="submit" :disabled="form.processing" class="px-4 py-2 bg-indigo-600 text-white rounded-xl text-xs font-bold cursor-pointer">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>
    </div>
</template>