<script setup>
import { ref } from 'vue';
import { useForm, router, Head } from '@inertiajs/vue3';

const props = defineProps({
    kelasList: Object,
    konsentrasiList: Array,
    filters: {
        type: Object,
        default: () => ({ tingkat: '', search: '' }),
    },
});

const filterTingkat = ref(props.filters?.tingkat || '');
const filterSearch = ref(props.filters?.search || '');

const applyFilter = () => {
    router.get(
        '/akademik/kelas',
        {
            tingkat: filterTingkat.value || undefined,
            search: filterSearch.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

const showModal = ref(false);
const isEdit = ref(false);
const selectedId = ref(null);

const form = useForm({
    konsentrasi_keahlian_id: '',
    tingkat: 'X',
    nama: '',
});

const openCreateModal = () => {
    isEdit.value = false;
    selectedId.value = null;
    form.reset();
    form.clearErrors();
    showModal.value = true;
};

const openEditModal = (item) => {
    isEdit.value = true;
    selectedId.value = item.id;
    form.konsentrasi_keahlian_id = item.konsentrasi_keahlian_id;
    form.tingkat = item.tingkat;
    form.nama = item.nama;
    form.clearErrors();
    showModal.value = true;
};

const closeModal = () => {
    showModal.value = false;
    form.reset();
    form.clearErrors();
};

const submitForm = () => {
    if (isEdit.value) {
        form.put(`/akademik/kelas/${selectedId.value}`, {
            onSuccess: () => closeModal(),
        });
    } else {
        form.post('/akademik/kelas', {
            onSuccess: () => closeModal(),
        });
    }
};

const deleteData = (id) => {
    if (confirm('Apakah Anda yakin ingin menghapus data kelas ini?')) {
        router.delete(`/akademik/kelas/${id}`);
    }
};
</script>

<template>
    <Head title="Manajemen Kelas / Rombel" />

    <div class="p-4 sm:p-6 max-w-6xl mx-auto space-y-6">
        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Daftar Kelas / Rombel</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Kelola rombongan belajar (Kelas X berbasis Program Keahlian, Kelas XI & XII berbasis Konsentrasi Keahlian)
                </p>
            </div>
            <button
                @click="openCreateModal"
                class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg text-sm shadow cursor-pointer"
            >
                + Tambah Kelas
            </button>
        </div>

        <!-- Filter Tingkat & Pencarian -->
        <div class="flex flex-wrap items-center justify-between gap-3 bg-white dark:bg-slate-900 p-4 rounded-xl border border-gray-200 dark:border-slate-800 shadow-xs">
            <div class="flex flex-wrap items-center gap-2">
                <button
                    v-for="t in ['', 'X', 'XI', 'XII']"
                    :key="t"
                    type="button"
                    @click="filterTingkat = t; applyFilter()"
                    class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer"
                    :class="filterTingkat === t
                        ? 'bg-indigo-600 text-white'
                        : 'bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-slate-300 hover:bg-gray-200'"
                >
                    {{ t === '' ? `Semua Tingkat (${kelasList.total || 0})` : `Tingkat ${t}` }}
                </button>
            </div>

            <div class="flex items-center gap-2 w-full sm:w-auto">
                <input
                    v-model="filterSearch"
                    @keyup.enter="applyFilter"
                    type="text"
                    placeholder="Cari nama kelas (misal: X TM, XI RPL)..."
                    class="w-full sm:w-64 px-3 py-1.5 border border-gray-300 dark:border-slate-700 bg-transparent rounded-lg text-sm dark:text-white"
                />
                <button
                    type="button"
                    @click="applyFilter"
                    class="px-3.5 py-1.5 bg-slate-800 text-white rounded-lg text-xs font-semibold cursor-pointer"
                >
                    Cari
                </button>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-gray-200 dark:border-slate-800 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 dark:bg-slate-800/60 border-b border-gray-200 dark:border-slate-800 text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase">
                            <th class="py-3 px-4">Tingkat</th>
                            <th class="py-3 px-4">Nama Kelas / Rombel</th>
                            <th class="py-3 px-4">Program / Konsentrasi Keahlian</th>
                            <th class="py-3 px-4 text-center w-32">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-slate-800 text-sm">
                        <tr v-for="item in kelasList.data" :key="item.id" class="hover:bg-gray-50/50 dark:hover:bg-slate-800/40">
                            <td class="py-3 px-4 font-bold text-gray-700 dark:text-slate-200">
                                <span
                                    class="px-2.5 py-0.5 rounded-md text-xs font-bold"
                                    :class="{
                                        'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300': item.tingkat === 'X',
                                        'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300': item.tingkat === 'XI',
                                        'bg-purple-100 text-purple-800 dark:bg-purple-950 dark:text-purple-300': item.tingkat === 'XII',
                                    }"
                                >
                                    {{ item.tingkat }}
                                </span>
                            </td>
                            <td class="py-3 px-4 font-bold text-gray-900 dark:text-white">{{ item.nama }}</td>
                            <td class="py-3 px-4">
                                <!-- Jika Kelas X: Tampilkan Program Keahlian. Jika Kelas XI/XII: Tampilkan Konsentrasi Keahlian -->
                                <template v-if="item.tingkat === 'X' || item.tingkat === '10'">
                                    <div class="font-medium text-gray-800 dark:text-slate-200">
                                        {{ item.konsentrasi_keahlian?.program_keahlian?.nama || item.konsentrasi_keahlian?.nama || '-' }}
                                    </div>
                                    <span class="inline-block mt-0.5 text-[11px] font-semibold text-blue-600 dark:text-blue-400">
                                        Program Keahlian ({{ item.konsentrasi_keahlian?.program_keahlian?.kode || '-' }})
                                    </span>
                                </template>
                                <template v-else>
                                    <div class="font-medium text-gray-800 dark:text-slate-200">
                                        {{ item.konsentrasi_keahlian?.nama || '-' }}
                                    </div>
                                    <span class="inline-block mt-0.5 text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">
                                        Konsentrasi Keahlian ({{ item.konsentrasi_keahlian?.kode || '-' }})
                                    </span>
                                </template>
                            </td>
                            <td class="py-3 px-4 text-center space-x-2 whitespace-nowrap">
                                <button @click="openEditModal(item)" class="px-2.5 py-1 bg-amber-50 text-amber-600 rounded text-xs font-semibold cursor-pointer">Edit</button>
                                <button @click="deleteData(item.id)" class="px-2.5 py-1 bg-rose-50 text-rose-600 rounded text-xs font-semibold cursor-pointer">Hapus</button>
                            </td>
                        </tr>
                        <tr v-if="!kelasList.data || kelasList.data.length === 0">
                            <td colspan="4" class="py-8 text-center text-gray-500">Belum ada data kelas pada filter ini.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Footer -->
            <div
                v-if="kelasList.links && kelasList.links.length > 3"
                class="flex flex-col sm:flex-row items-center justify-between gap-3 border-t border-gray-200 dark:border-slate-800 px-4 py-3 text-xs text-gray-500"
            >
                <div>
                    Menampilkan {{ kelasList.from || 0 }} - {{ kelasList.to || 0 }} dari <strong>{{ kelasList.total }}</strong> rombel
                </div>
                <div class="flex flex-wrap gap-1">
                    <button
                        v-for="(link, idx) in kelasList.links"
                        :key="idx"
                        type="button"
                        :disabled="!link.url"
                        @click="link.url && router.get(link.url, {}, { preserveState: true, replace: true })"
                        v-html="link.label"
                        class="px-3 py-1 rounded border text-xs transition cursor-pointer"
                        :class="{
                            'bg-indigo-600 text-white border-indigo-600 font-bold': link.active,
                            'bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-200 border-gray-300 dark:border-slate-700 hover:bg-gray-50': !link.active && link.url,
                            'text-gray-300 dark:text-slate-600 border-gray-200 dark:border-slate-800 cursor-not-allowed': !link.url,
                        }"
                    />
                </div>
            </div>
        </div>

        <!-- Modal -->
        <Teleport to="body">
            <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="bg-white dark:bg-slate-900 rounded-xl shadow-xl w-full max-w-lg p-6 space-y-4">
                    <h3 class="text-lg font-bold text-gray-800 dark:text-white">{{ isEdit ? 'Edit Kelas' : 'Tambah Kelas' }}</h3>
                    <form @submit.prevent="submitForm" class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">Konsentrasi Keahlian *</label>
                            <select v-model="form.konsentrasi_keahlian_id" class="w-full px-3 py-2 border rounded-lg text-sm dark:bg-slate-800 dark:text-white">
                                <option value="" disabled>Pilih Konsentrasi</option>
                                <option v-for="k in konsentrasiList" :key="k.id" :value="k.id">{{ k.kode }} - {{ k.nama }}</option>
                            </select>
                            <p v-if="form.errors.konsentrasi_keahlian_id" class="mt-1 text-xs text-rose-500">{{ form.errors.konsentrasi_keahlian_id }}</p>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">Tingkat *</label>
                                <select v-model="form.tingkat" class="w-full px-3 py-2 border rounded-lg text-sm dark:bg-slate-800 dark:text-white">
                                    <option value="X">X (10)</option>
                                    <option value="XI">XI (11)</option>
                                    <option value="XII">XII (12)</option>
                                </select>
                                <p v-if="form.errors.tingkat" class="mt-1 text-xs text-rose-500">{{ form.errors.tingkat }}</p>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">Nama Rombel / Kelas *</label>
                                <input v-model="form.nama" type="text" placeholder="Contoh: X TM 1 atau XI RPL 1" class="w-full px-3 py-2 border rounded-lg text-sm dark:bg-slate-800 dark:text-white" />
                                <p v-if="form.errors.nama" class="mt-1 text-xs text-rose-500">{{ form.errors.nama }}</p>
                            </div>
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="closeModal" class="px-4 py-2 border rounded-lg text-sm text-gray-600 dark:text-slate-300">Batal</button>
                            <button type="submit" :disabled="form.processing" class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>
    </div>
</template>