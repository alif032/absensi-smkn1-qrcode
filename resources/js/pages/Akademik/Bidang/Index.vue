<script setup>
import { ref } from 'vue';
import { useForm, router, Head } from '@inertiajs/vue3';

const props = defineProps({
    bidangList: Object,
});

const showModal = ref(false);
const isEdit = ref(false);
const selectedId = ref(null);

const form = useForm({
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
        form.put(`/akademik/bidang-keahlian/${selectedId.value}`, {
            onSuccess: () => closeModal(),
        });
    } else {
        form.post('/akademik/bidang-keahlian', {
            onSuccess: () => closeModal(),
        });
    }
};

const deleteData = (id) => {
    if (confirm('Apakah Anda yakin ingin menghapus bidang keahlian ini?')) {
        router.delete(`/akademik/bidang-keahlian/${id}`);
    }
};
</script>

<template>
    <Head title="Manajemen Bidang Keahlian" />

    <div class="p-6 max-w-6xl mx-auto space-y-6">
        <div class="flex justify-between items-center">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Bidang Keahlian</h1>
                <p class="text-sm text-gray-500">Kelola data master bidang keahlian sekolah</p>
            </div>
            <button
                @click="openCreateModal"
                class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg text-sm transition shadow"
            >
                + Tambah Bidang
            </button>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-xs font-semibold text-gray-600 uppercase">
                        <th class="py-3 px-4 w-16 text-center">#</th>
                        <th class="py-3 px-4">Nama Bidang Keahlian</th>
                        <th class="py-3 px-4 text-center w-32">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-sm">
                    <tr v-for="(item, index) in bidangList.data" :key="item.id" class="hover:bg-gray-50/50">
                        <td class="py-3 px-4 text-center text-gray-500">
                            {{ (bidangList.current_page - 1) * bidangList.per_page + index + 1 }}
                        </td>
                        <td class="py-3 px-4 font-medium text-gray-800">{{ item.nama }}</td>
                        <td class="py-3 px-4 text-center space-x-2">
                            <button @click="openEditModal(item)" class="px-2.5 py-1 bg-amber-50 text-amber-600 hover:bg-amber-100 rounded text-xs">Edit</button>
                            <button @click="deleteData(item.id)" class="px-2.5 py-1 bg-rose-50 text-rose-600 hover:bg-rose-100 rounded text-xs">Hapus</button>
                        </td>
                    </tr>
                    <tr v-if="bidangList.data.length === 0">
                        <td colspan="3" class="py-6 text-center text-gray-500">Belum ada data bidang keahlian.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Modal Form -->
        <Teleport to="body">
            <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="bg-white rounded-xl shadow-xl w-full max-w-md p-6 space-y-4">
                    <h3 class="text-lg font-bold text-gray-800">{{ isEdit ? 'Edit Bidang' : 'Tambah Bidang' }}</h3>
                    <form @submit.prevent="submitForm" class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Nama Bidang Keahlian *</label>
                            <input v-model="form.nama" type="text" class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-indigo-500" />
                            <p v-if="form.errors.nama" class="mt-1 text-xs text-rose-500">{{ form.errors.nama }}</p>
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