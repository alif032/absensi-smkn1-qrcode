<script setup>
import { ref } from 'vue';
import { useForm, router, Head } from '@inertiajs/vue3';

const props = defineProps({
    kelasList: Object,
    konsentrasiList: Array,
});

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

    <div class="p-6 max-w-6xl mx-auto space-y-6">
        <div class="flex justify-between items-center">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Daftar Kelas / Rombel</h1>
                <p class="text-sm text-gray-500">Kelola rombongan belajar tingkat X, XI, dan XII</p>
            </div>
            <button @click="openCreateModal" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg text-sm shadow">
                + Tambah Kelas
            </button>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-xs font-semibold text-gray-600 uppercase">
                        <th class="py-3 px-4">Tingkat</th>
                        <th class="py-3 px-4">Nama Kelas</th>
                        <th class="py-3 px-4">Konsentrasi Keahlian</th>
                        <th class="py-3 px-4 text-center w-32">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-sm">
                    <tr v-for="item in kelasList.data" :key="item.id" class="hover:bg-gray-50/50">
                        <td class="py-3 px-4 font-semibold text-gray-700">{{ item.tingkat }}</td>
                        <td class="py-3 px-4 font-medium text-gray-800">{{ item.nama }}</td>
                        <td class="py-3 px-4 text-gray-600">{{ item.konsentrasi_keahlian?.nama || '-' }}</td>
                        <td class="py-3 px-4 text-center space-x-2">
                            <button @click="openEditModal(item)" class="px-2.5 py-1 bg-amber-50 text-amber-600 rounded text-xs">Edit</button>
                            <button @click="deleteData(item.id)" class="px-2.5 py-1 bg-rose-50 text-rose-600 rounded text-xs">Hapus</button>
                        </td>
                    </tr>
                    <tr v-if="kelasList.data.length === 0">
                        <td colspan="4" class="py-6 text-center text-gray-500">Belum ada data kelas.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Modal -->
        <Teleport to="body">
            <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="bg-white rounded-xl shadow-xl w-full max-w-lg p-6 space-y-4">
                    <h3 class="text-lg font-bold text-gray-800">{{ isEdit ? 'Edit Kelas' : 'Tambah Kelas' }}</h3>
                    <form @submit.prevent="submitForm" class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Konsentrasi Keahlian *</label>
                            <select v-model="form.konsentrasi_keahlian_id" class="w-full px-3 py-2 border rounded-lg text-sm">
                                <option value="" disabled>Pilih Konsentrasi</option>
                                <option v-for="k in konsentrasiList" :key="k.id" :value="k.id">{{ k.kode }} - {{ k.nama }}</option>
                            </select>
                            <p v-if="form.errors.konsentrasi_keahlian_id" class="mt-1 text-xs text-rose-500">{{ form.errors.konsentrasi_keahlian_id }}</p>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Tingkat *</label>
                                <select v-model="form.tingkat" class="w-full px-3 py-2 border rounded-lg text-sm">
                                    <option value="X">X (10)</option>
                                    <option value="XI">XI (11)</option>
                                    <option value="XII">XII (12)</option>
                                </select>
                                <p v-if="form.errors.tingkat" class="mt-1 text-xs text-rose-500">{{ form.errors.tingkat }}</p>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Nama Rombel / Kelas *</label>
                                <input v-model="form.nama" type="text" placeholder="Contoh: X RPL 1" class="w-full px-3 py-2 border rounded-lg text-sm" />
                                <p v-if="form.errors.nama" class="mt-1 text-xs text-rose-500">{{ form.errors.nama }}</p>
                            </div>
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="closeModal" class="px-4 py-2 border rounded-lg text-sm text-gray-600">Batal</button>
                            <button type="submit" :disabled="form.processing" class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>
    </div>
</template>