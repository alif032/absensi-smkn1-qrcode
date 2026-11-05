<script setup>
import { ref, watch, computed } from 'vue';
import { Head, router, useForm, usePage, Link } from '@inertiajs/vue3';

const props = defineProps({
    siswaList: {
        type: Object,
        default: () => ({ data: [], links: [] }),
    },
    filters: {
        type: Object,
        default: () => ({ search: '', kelas_id: '', status: 'aktif' }),
    },
    kelases: {
        type: Array,
        default: () => [],
    },
    konsentrasiKeahlians: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success);
const flashError = computed(() => page.props.flash?.error);

// Filter State (Default menampilkan siswa 'aktif' saja agar rapi)
const search = ref(props.filters?.search || '');
const selectedKelas = ref(props.filters?.kelas_id || '');
const selectedStatus = ref(props.filters?.status || 'aktif');

// Modal & Form State
const showModal = ref(false);
const isEdit = ref(false);
const selectedSiswaId = ref(null);
const initialSiswaStatus = ref('aktif');

const form = useForm({
    nisn: '',
    nis: '',
    nama: '',
    kelas_id: '',
    angkatan: '',
    jenis_kelamin: 'L',
    tempat_lahir: '',
    tanggal_lahir: '',
    agama: 'Islam',
    no_hp_ortu: '',
    status: 'aktif',
    catatan_mutasi: '',
});

// Deteksi tingkat kelas yang sedang dipilih di dalam Modal untuk mengunci opsi Lulus & PKL
const selectedKelasModalObj = computed(() => {
    if (!form.kelas_id) return null;
    return (props.kelases || []).find((k) => Number(k.id) === Number(form.kelas_id)) || null;
});

const modalTingkat = computed(() => {
    return selectedKelasModalObj.value
        ? String(selectedKelasModalObj.value.tingkat).toUpperCase().trim()
        : '';
});

const canSelectLulusInModal = computed(() => ['XII', '12'].includes(modalTingkat.value));
const canSelectPklInModal = computed(() => ['XI', '11', 'XII', '12'].includes(modalTingkat.value));

// Jika user mengganti Kelas di modal ke tingkat yang tidak mengizinkan Lulus/PKL, kembalikan status ke 'aktif'
watch(modalTingkat, (newTingkat) => {
    if (!newTingkat) return;
    if (form.status === 'lulus' && !['XII', '12'].includes(newTingkat)) {
        form.status = 'aktif';
    }
    if (form.status === 'pkl' && !['XI', '11', 'XII', '12'].includes(newTingkat)) {
        form.status = 'aktif';
    }
});

// Apply Filter Direct Request to Route GET /siswa
const applyFilters = () => {
    router.get(
        '/siswa',
        {
            search: search.value || undefined,
            kelas_id: selectedKelas.value || undefined,
            status: selectedStatus.value || 'aktif',
        },
        {
            preserveState: true,
            replace: true,
        },
    );
};

// Watch filters with debounce for search
let searchTimeout = null;
watch(search, () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        applyFilters();
    }, 400);
});

watch([selectedKelas, selectedStatus], () => {
    applyFilters();
});

// Reset Filters (Kembali ke default: Siswa Aktif)
const resetFilters = () => {
    search.value = '';
    selectedKelas.value = '';
    selectedStatus.value = 'aktif';
    router.get('/siswa', { status: 'aktif' }, { preserveState: true, replace: true });
};

const openCreateModal = () => {
    isEdit.value = false;
    selectedSiswaId.value = null;
    initialSiswaStatus.value = 'aktif';
    form.reset();
    form.clearErrors();
    showModal.value = true;
};

const openEditModal = (siswa) => {
    if (!siswa) return;
    isEdit.value = true;
    selectedSiswaId.value = siswa.id;
    initialSiswaStatus.value = siswa.status || 'aktif';
    form.nisn = siswa.nisn || '';
    form.nis = siswa.nis || '';
    form.nama = siswa.nama || '';
    form.kelas_id = siswa.kelas_id || '';
    form.angkatan = siswa.angkatan || '';
    form.jenis_kelamin = siswa.jenis_kelamin || 'L';
    form.tempat_lahir = siswa.tempat_lahir || '';
    form.tanggal_lahir = siswa.tanggal_lahir ? String(siswa.tanggal_lahir).substring(0, 10) : '';
    form.agama = siswa.agama || 'Islam';
    form.no_hp_ortu = siswa.no_hp_ortu || '';
    form.status = siswa.status || 'aktif';
    form.catatan_mutasi = siswa.catatan_mutasi || '';
    form.clearErrors();
    showModal.value = true;
};

const closeModal = () => {
    showModal.value = false;
    form.reset();
    form.clearErrors();
};

const submitForm = () => {
    if (isEdit.value && selectedSiswaId.value) {
        form.put(`/siswa/perbarui/${selectedSiswaId.value}`, {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    } else {
        form.post('/siswa/simpan', {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    }
};

const deleteSiswa = (id) => {
    if (!id) return;
    if (confirm('Apakah Anda yakin ingin menghapus data siswa ini?')) {
        router.delete(`/siswa/hapus/${id}`, {
            preserveScroll: true,
        });
    }
};

// State & Handler untuk Inline Quick-Edit Nomor HP Orang Tua
const editingPhoneSiswaId = ref(null);
const inlinePhoneValue = ref('');
const isSavingPhone = ref(false);

const startInlinePhoneEdit = (siswa) => {
    if (!siswa || !siswa.id) return;
    editingPhoneSiswaId.value = siswa.id;
    inlinePhoneValue.value = siswa.no_hp_ortu || '';
};

const cancelInlinePhoneEdit = () => {
    editingPhoneSiswaId.value = null;
    inlinePhoneValue.value = '';
};

const saveInlinePhone = (siswaId) => {
    if (!siswaId) return;
    isSavingPhone.value = true;
    router.patch(
        `/siswa/kontak-ortu/${siswaId}`,
        { no_hp_ortu: inlinePhoneValue.value },
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                editingPhoneSiswaId.value = null;
            },
            onFinish: () => {
                isSavingPhone.value = false;
            },
        },
    );
};
</script>

<template>
    <Head title="Data Master Siswa" />

    <div class="mx-auto max-w-7xl space-y-6 p-4 sm:p-6">
        <!-- Header & Action Buttons -->
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
                    Manajemen Data Siswa
                </h1>
                <p class="mt-1 text-sm text-gray-500 dark:text-slate-400">
                    Kelola data induk siswa, status aktif/pindah, dan lengkapi nomor HP orang tua secara cepat.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <Link
                    href="/master-impor"
                    class="rounded-xl border border-indigo-200 dark:border-indigo-800 bg-indigo-50 dark:bg-indigo-950/40 px-4 py-2 text-xs font-bold text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 transition"
                >
                    Impor Excel Master
                </Link>
                <a
                    href="/siswa/export-excel"
                    class="rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/40 px-4 py-2 text-xs font-bold text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100 transition"
                >
                    Export Excel
                </a>
                <button
                    type="button"
                    @click="openCreateModal"
                    class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-indigo-700 transition cursor-pointer"
                >
                    + Tambah Siswa
                </button>
            </div>
        </div>

        <!-- Flash Notifications -->
        <div
            v-if="flashSuccess"
            class="rounded-xl border border-emerald-200 bg-emerald-50 dark:bg-emerald-950/40 dark:border-emerald-800 px-4 py-3 text-xs font-semibold text-emerald-800 dark:text-emerald-300"
        >
            {{ flashSuccess }}
        </div>
        <div
            v-if="flashError"
            class="rounded-xl border border-rose-200 bg-rose-50 dark:bg-rose-950/40 dark:border-rose-800 px-4 py-3 text-xs font-semibold text-rose-800 dark:text-rose-300"
        >
            {{ flashError }}
        </div>

        <!-- Filter Bar -->
        <div
            class="grid grid-cols-1 gap-3 rounded-xl border border-gray-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm sm:grid-cols-12"
        >
            <div class="sm:col-span-4">
                <input
                    v-model="search"
                    type="text"
                    placeholder="Cari Nama, NISN, Kelas, atau Jurusan..."
                    class="w-full rounded-lg border border-gray-300 dark:border-slate-700 bg-transparent px-3 py-2 text-sm dark:text-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                />
            </div>
            <div class="sm:col-span-3">
                <select
                    v-model="selectedKelas"
                    class="w-full rounded-lg border border-gray-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm dark:text-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                >
                    <option value="">Semua Kelas</option>
                    <option v-for="k in kelases" :key="k.id" :value="k.id">
                        {{ k.tingkat }} - {{ k.nama }}
                    </option>
                </select>
            </div>
            <div class="sm:col-span-3">
                <select
                    v-model="selectedStatus"
                    class="w-full rounded-lg border border-gray-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm font-semibold dark:text-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                >
                    <option value="aktif">Status: Hanya Siswa Aktif</option>
                    <option value="semua">Status: Semua Siswa</option>
                    <option value="pindah">Status: Pindah / Mutasi</option>
                    <option value="mengundurkan diri">Status: Mengundurkan Diri</option>
                    <option value="keluar">Status: Keluar / DO</option>
                    <option value="pkl">Status: PKL / Magang / Prakerin</option>
                    <option value="lulus">Status: Lulus (Alumni)</option>
                </select>
            </div>
            <div class="sm:col-span-2 flex items-center">
                <button
                    type="button"
                    @click="resetFilters"
                    class="w-full rounded-lg bg-gray-100 dark:bg-slate-800 py-2 text-sm font-medium text-gray-700 dark:text-slate-200 transition hover:bg-gray-200 cursor-pointer"
                >
                    Reset Filter
                </button>
            </div>
        </div>

        <!-- Data Table -->
        <div
            class="overflow-hidden rounded-xl border border-gray-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm"
        >
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr
                            class="border-b border-gray-200 dark:border-slate-800 bg-gray-50 dark:bg-slate-800/60 text-xs font-semibold tracking-wider text-gray-600 dark:text-slate-300 uppercase"
                        >
                            <th class="px-4 py-3.5">NISN / NIS</th>
                            <th class="px-4 py-3.5">Nama Siswa</th>
                            <th class="px-4 py-3.5">Kelas & Keahlian</th>
                            <th class="px-4 py-3.5">L/P</th>
                            <th class="px-4 py-3.5">No. HP Orang Tua (Klik untuk Isi)</th>
                            <th class="px-4 py-3.5 text-center">Status</th>
                            <th class="px-4 py-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-slate-800 text-sm">
                        <tr
                            v-for="siswa in siswaList?.data || []"
                            :key="siswa.id"
                            class="transition hover:bg-gray-50/60 dark:hover:bg-slate-800/40"
                        >
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="font-mono text-xs font-bold text-indigo-600 dark:text-indigo-400">
                                    {{ siswa.nisn }}
                                </div>
                                <div class="font-mono text-[11px] text-gray-400">
                                    NIS: {{ siswa.nis || '-' }}
                                </div>
                            </td>

                            <td class="px-4 py-3">
                                <div class="font-semibold text-gray-900 dark:text-white">
                                    {{ siswa.nama }}
                                </div>
                                <div class="text-xs text-gray-400">
                                    {{ siswa.tempat_lahir || '-' }} &bull; {{ siswa.agama || '-' }}
                                </div>
                            </td>

                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="font-bold text-gray-800 dark:text-slate-200">
                                    {{ siswa.kelas?.nama || '-' }}
                                </div>
                                <div class="text-xs text-gray-500 dark:text-slate-400">
                                    <template v-if="siswa.kelas?.tingkat === 'X'">
                                        {{ siswa.kelas?.konsentrasi_keahlian?.program_keahlian?.nama || siswa.kelas?.konsentrasi_keahlian?.nama || '-' }}
                                    </template>
                                    <template v-else>
                                        {{ siswa.kelas?.konsentrasi_keahlian?.nama || '-' }}
                                    </template>
                                </div>
                            </td>

                            <td class="px-4 py-3 text-gray-600 dark:text-slate-300 whitespace-nowrap text-xs">
                                {{ siswa.jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}
                            </td>

                            <!-- Kolom Inline Quick-Edit No. HP Ortu -->
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div
                                    v-if="editingPhoneSiswaId === siswa.id"
                                    class="flex items-center gap-1.5"
                                >
                                    <input
                                        v-model="inlinePhoneValue"
                                        @keyup.enter="saveInlinePhone(siswa.id)"
                                        @keyup.esc="cancelInlinePhoneEdit"
                                        type="text"
                                        placeholder="0812xxxx..."
                                        class="w-32 rounded-lg border border-indigo-400 bg-white dark:bg-slate-800 px-2 py-1 text-xs font-mono dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                    />
                                    <button
                                        type="button"
                                        :disabled="isSavingPhone"
                                        @click="saveInlinePhone(siswa.id)"
                                        class="rounded-md bg-emerald-600 hover:bg-emerald-700 px-2 py-1 text-[11px] font-bold text-white cursor-pointer"
                                    >
                                        Simpan
                                    </button>
                                    <button
                                        type="button"
                                        @click="cancelInlinePhoneEdit"
                                        class="rounded-md bg-slate-200 dark:bg-slate-700 px-1.5 py-1 text-[11px] font-bold text-slate-600 dark:text-slate-300 cursor-pointer"
                                    >
                                        &times;
                                    </button>
                                </div>

                                <div v-else class="flex items-center gap-2">
                                    <button
                                        v-if="siswa.no_hp_ortu && siswa.no_hp_ortu !== '-'"
                                        type="button"
                                        @click="startInlinePhoneEdit(siswa)"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 px-2.5 py-1 font-mono text-xs font-semibold text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100 transition cursor-pointer"
                                        title="Klik untuk mengubah No. HP Ortu"
                                    >
                                        <span>{{ siswa.no_hp_ortu }}</span>
                                    </button>
                                    <button
                                        v-else
                                        type="button"
                                        @click="startInlinePhoneEdit(siswa)"
                                        class="inline-flex items-center gap-1 rounded-lg border border-dashed border-slate-300 dark:border-slate-700 px-2.5 py-1 text-[11px] font-medium text-slate-400 hover:border-indigo-400 hover:text-indigo-600 dark:hover:text-indigo-400 transition cursor-pointer"
                                    >
                                        <span>+ Isi No. HP</span>
                                    </button>
                                </div>
                            </td>

                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                <span
                                    class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold capitalize"
                                    :class="{
                                        'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300':
                                            siswa.status === 'aktif',
                                        'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300':
                                            siswa.status === 'pindah',
                                        'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300':
                                            siswa.status === 'keluar' || siswa.status === 'mengundurkan diri',
                                        'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300':
                                            siswa.status === 'lulus',
                                        'bg-violet-100 text-violet-800 dark:bg-violet-950 dark:text-violet-300':
                                            siswa.status === 'pkl'
                                    }"
                                >
                                    {{ siswa.status }}
                                </span>
                            </td>

                            <td class="px-4 py-3 text-center whitespace-nowrap space-x-1.5">
                                <button
                                    type="button"
                                    @click="openEditModal(siswa)"
                                    class="rounded-lg bg-amber-50 dark:bg-amber-950/50 px-2.5 py-1 text-xs font-semibold text-amber-600 dark:text-amber-300 hover:bg-amber-100 cursor-pointer"
                                >
                                    Edit
                                </button>
                                <button
                                    type="button"
                                    @click="deleteSiswa(siswa.id)"
                                    class="rounded-lg bg-rose-50 dark:bg-rose-950/50 px-2.5 py-1 text-xs font-semibold text-rose-600 dark:text-rose-300 hover:bg-rose-100 cursor-pointer"
                                >
                                    Hapus
                                </button>
                            </td>
                        </tr>

                        <tr v-if="!siswaList?.data || siswaList.data.length === 0">
                            <td colspan="7" class="px-4 py-10 text-center text-gray-500">
                                Tidak ada data siswa yang cocok dengan filter pencarian.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div
                v-if="siswaList?.links && siswaList.links.length > 3"
                class="flex flex-col sm:flex-row items-center justify-between gap-3 border-t border-gray-200 dark:border-slate-800 px-4 py-3 text-xs text-gray-500"
            >
                <div>
                    Menampilkan {{ siswaList.from || 0 }} - {{ siswaList.to || 0 }} dari
                    <strong>{{ siswaList.total || 0 }}</strong> siswa
                </div>
                <div class="flex flex-wrap justify-center gap-1">
                    <button
                        v-for="(link, idx) in siswaList.links"
                        :key="idx"
                        type="button"
                        :disabled="!link.url"
                        @click="link.url && router.get(link.url, {}, { preserveState: true, replace: true })"
                        v-html="link.label"
                        class="rounded border px-3 py-1 text-xs transition cursor-pointer"
                        :class="{
                            'border-indigo-600 bg-indigo-600 font-bold text-white': link.active,
                            'border-gray-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-200 hover:bg-gray-50':
                                !link.active && link.url,
                            'border-gray-200 dark:border-slate-800 text-gray-300 dark:text-slate-600 cursor-not-allowed':
                                !link.url,
                        }"
                    />
                </div>
            </div>
        </div>

        <!-- Modal Tambah / Edit Siswa Lengkap -->
        <Teleport to="body">
            <div
                v-if="showModal"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs"
            >
                <div
                    class="w-full max-w-xl rounded-2xl bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto"
                >
                    <div class="flex items-center justify-between border-b border-gray-100 dark:border-slate-800 pb-3">
                        <h3 class="text-lg font-bold text-gray-900 dark:text-white">
                            {{ isEdit ? 'Edit Data Siswa & Kontak Ortu' : 'Tambah Siswa Baru' }}
                        </h3>
                        <button
                            type="button"
                            @click="closeModal"
                            class="text-gray-400 hover:text-gray-600 text-xl leading-none cursor-pointer"
                        >
                            &times;
                        </button>
                    </div>

                    <form @submit.prevent="submitForm" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                                    NISN (Maks 10 Karakter) *
                                </label>
                                <input
                                    v-model="form.nisn"
                                    type="text"
                                    maxlength="10"
                                    class="w-full rounded-xl border border-gray-300 dark:border-slate-700 bg-transparent px-3 py-2 text-sm dark:text-white"
                                    required
                                />
                                <p v-if="form.errors.nisn" class="mt-1 text-xs text-rose-500">{{ form.errors.nisn }}</p>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                                    NIS (Opsional)
                                </label>
                                <input
                                    v-model="form.nis"
                                    type="text"
                                    maxlength="10"
                                    class="w-full rounded-xl border border-gray-300 dark:border-slate-700 bg-transparent px-3 py-2 text-sm dark:text-white"
                                />
                                <p v-if="form.errors.nis" class="mt-1 text-xs text-rose-500">{{ form.errors.nis }}</p>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                                Nama Lengkap Siswa *
                            </label>
                            <input
                                v-model="form.nama"
                                type="text"
                                class="w-full rounded-xl border border-gray-300 dark:border-slate-700 bg-transparent px-3 py-2 text-sm dark:text-white"
                                required
                            />
                            <p v-if="form.errors.nama" class="mt-1 text-xs text-rose-500">{{ form.errors.nama }}</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                                    Kelas / Rombel *
                                </label>
                                <select
                                    v-model="form.kelas_id"
                                    class="w-full rounded-xl border border-gray-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm dark:text-white"
                                    required
                                >
                                    <option value="" disabled>Pilih Kelas</option>
                                    <option v-for="k in kelases" :key="k.id" :value="k.id">
                                        {{ k.tingkat }} - {{ k.nama }}
                                    </option>
                                </select>
                                <p v-if="form.errors.kelas_id" class="mt-1 text-xs text-rose-500">{{ form.errors.kelas_id }}</p>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                                    Jenis Kelamin *
                                </label>
                                <select
                                    v-model="form.jenis_kelamin"
                                    class="w-full rounded-xl border border-gray-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm dark:text-white"
                                >
                                    <option value="L">Laki-laki (L)</option>
                                    <option value="P">Perempuan (P)</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                                    Tempat Lahir *
                                </label>
                                <input
                                    v-model="form.tempat_lahir"
                                    type="text"
                                    class="w-full rounded-xl border border-gray-300 dark:border-slate-700 bg-transparent px-3 py-2 text-sm dark:text-white"
                                    required
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                                    Tanggal Lahir *
                                </label>
                                <input
                                    v-model="form.tanggal_lahir"
                                    type="date"
                                    class="w-full rounded-xl border border-gray-300 dark:border-slate-700 bg-transparent px-3 py-2 text-sm dark:text-white"
                                    required
                                />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                                    Agama *
                                </label>
                                <input
                                    v-model="form.agama"
                                    type="text"
                                    class="w-full rounded-xl border border-gray-300 dark:border-slate-700 bg-transparent px-3 py-2 text-sm dark:text-white"
                                    required
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                                    No. HP Orang Tua / Wali
                                </label>
                                <input
                                    v-model="form.no_hp_ortu"
                                    type="text"
                                    placeholder="Contoh: 081234567890"
                                    class="w-full rounded-xl border border-gray-300 dark:border-slate-700 bg-transparent px-3 py-2 text-sm font-mono dark:text-white"
                                />
                                <p v-if="form.errors.no_hp_ortu" class="mt-1 text-xs text-rose-500">{{ form.errors.no_hp_ortu }}</p>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                                Status Siswa *
                            </label>
                            <select
                                v-model="form.status"
                                class="w-full rounded-xl border border-gray-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm dark:text-white"
                                :class="{ 'border-rose-500': form.errors.status }"
                            >
                                <option value="aktif">Aktif</option>
                                <option value="pkl" :disabled="!canSelectPklInModal">
                                    PKL / Magang / Prakerin {{ !canSelectPklInModal ? '(Khusus Kelas XI & XII)' : '' }}
                                </option>
                                <option value="pindah">Pindah / Mutasi</option>
                                <option value="mengundurkan diri">Mengundurkan Diri</option>
                                <option value="keluar">Keluar / DO</option>
                                <option value="lulus" :disabled="!canSelectLulusInModal">
                                    Lulus / Alumni {{ !canSelectLulusInModal ? '(Terkunci: Hanya untuk Kelas XII)' : '' }}
                                </option>
                            </select>
                            <p v-if="form.errors.status" class="mt-1 text-xs font-medium text-rose-500">
                                {{ form.errors.status }}
                            </p>
                            <p
                                v-if="isEdit && ['pindah', 'keluar', 'mengundurkan diri', 'lulus'].includes(initialSiswaStatus) && form.status === 'aktif'"
                                class="mt-1.5 rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 text-[11px] font-medium text-amber-800"
                            >
                                Perhatian: Mengubah kembali siswa berstatus <strong>{{ initialSiswaStatus.toUpperCase() }}</strong> menjadi <strong>AKTIF</strong> akan memasukkannya kembali ke daftar wajib presensi harian.
                            </p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                                    Tahun Angkatan Masuk (Cohort)
                                </label>
                                <input
                                    v-model="form.angkatan"
                                    type="text"
                                    placeholder="Otomatis (Contoh: 2026/2027)"
                                    class="w-full rounded-xl border border-gray-300 dark:border-slate-700 bg-transparent px-3 py-2 text-sm font-mono dark:text-white"
                                />
                                <p class="mt-0.5 text-[10px] text-gray-400">Kosongkan agar dihitung otomatis sesuai tingkat kelas.</p>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                                    Catatan Mutasi / Siswa Pindahan
                                </label>
                                <input
                                    v-model="form.catatan_mutasi"
                                    type="text"
                                    placeholder="Contoh: Siswa pindahan masuk di Kelas XI..."
                                    class="w-full rounded-xl border border-gray-300 dark:border-slate-700 bg-transparent px-3 py-2 text-sm dark:text-white"
                                />
                            </div>
                        </div>

                        <div class="flex justify-end gap-2 pt-3 border-t border-gray-100 dark:border-slate-800">
                            <button
                                type="button"
                                @click="closeModal"
                                class="rounded-xl border border-gray-300 dark:border-slate-700 px-4 py-2 text-xs font-semibold text-gray-600 dark:text-slate-300 cursor-pointer"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="rounded-xl bg-indigo-600 hover:bg-indigo-700 px-5 py-2 text-xs font-bold text-white shadow-sm disabled:opacity-50 cursor-pointer"
                            >
                                {{ form.processing ? 'Menyimpan...' : 'Simpan Data' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>
    </div>
</template>