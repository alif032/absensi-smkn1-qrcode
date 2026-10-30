<script setup>
import { ref } from 'vue';
import { useForm, router, Head } from '@inertiajs/vue3';

const props = defineProps({
    tahunAjaranList: Object, // Menerima data paginasi Laravel (.data & links)
});

const showModal = ref(false);
const isEdit = ref(false);
const selectedId = ref(null);

const form = useForm({
    nama: '',
    semester: 'Ganjil',
    is_active: false,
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
    form.semester = item.semester;
    form.is_active = Boolean(item.is_active);
    form.clearErrors();
    showModal.value = true;
};

const closeModal = () => {
    showModal.value = false;
    form.reset();
    form.clearErrors();
};

const submitForm = () => {
    form.is_active = Boolean(form.is_active);

    if (isEdit.value) {
        form.put(`/tahun-ajaran/${selectedId.value}`, {
            onSuccess: () => closeModal(),
        });
    } else {
        form.post('/tahun-ajaran', {
            onSuccess: () => closeModal(),
        });
    }
};

const deleteData = (id) => {
    if (confirm('Apakah Anda yakin ingin menghapus tahun ajaran ini?')) {
        router.delete(`/tahun-ajaran/${id}`);
    }
};
</script>

<template>
    <Head title="Manajemen Tahun Ajaran" />

    <div class="py-8 px-6 max-w-6xl mx-auto space-y-6">
        <!-- Header Section -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
            <div>
                <h1 class="text-2xl font-extrabold text-gray-900 tracking-tight">Tahun Ajaran & Semester</h1>
                <p class="text-sm text-gray-500 mt-1">Kelola daftar tahun ajaran akademik sekolah secara terpusat.</p>
            </div>
            <button 
                @click="openCreateModal" 
                class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-xl text-sm transition-all shadow-sm hover:shadow active:scale-95"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z" clip-rule="evenodd" />
                </svg>
                Tambah Tahun Ajaran
            </button>
        </div>

        <!-- Tabel Data Modern -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50/75 border-b border-gray-100 text-xs font-bold text-gray-500 uppercase tracking-wider">
                            <th class="py-4 px-6">Tahun Ajaran</th>
                            <th class="py-4 px-6">Semester</th>
                            <th class="py-4 px-6">Status Sistem</th>
                            <th class="py-4 px-6 text-center w-36">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm text-gray-700">
                        <tr v-for="item in tahunAjaranList?.data" :key="item.id" class="hover:bg-gray-50/60 transition-colors">
                            <td class="py-4 px-6 font-semibold text-gray-900 flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full" :class="item.is_active ? 'bg-emerald-500' : 'bg-gray-300'"></span>
                                {{ item.nama }}
                            </td>
                            <td class="py-4 px-6">
                                <span class="px-2.5 py-1 bg-gray-100 font-medium text-gray-600 rounded-lg text-xs">
                                    {{ item.semester }}
                                </span>
                            </td>
                            <td class="py-4 px-6">
                                <span :class="item.is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-gray-50 text-gray-500 border-gray-200'" class="px-3 py-1 text-xs font-semibold rounded-full border inline-flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 rounded-full" :class="item.is_active ? 'bg-emerald-500 animate-pulse' : 'bg-gray-400'"></span>
                                    {{ item.is_active ? 'Aktif Berjalan' : 'Tidak Aktif' }}
                                </span>
                            </td>
                            <td class="py-4 px-6 text-center space-x-1.5">
                                <button @click="openEditModal(item)" class="px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-700 font-medium rounded-lg text-xs transition">Edit</button>
                                <button @click="deleteData(item.id)" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 font-medium rounded-lg text-xs transition">Hapus</button>
                            </td>
                        </tr>
                        <tr v-if="!tahunAjaranList?.data || tahunAjaranList.data.length === 0">
                            <td colspan="4" class="py-12 text-center text-gray-400 italic">Belum ada data tahun ajaran yang terdaftar.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Paginator Navigasi (10 item per halaman) -->
            <div v-if="tahunAjaranList?.links && tahunAjaranList.data.length > 0" class="p-4 bg-gray-50/50 border-t border-gray-100 flex items-center justify-between">
                <p class="text-xs text-gray-500">
                    Menampilkan <span class="font-semibold">{{ tahunAjaranList.from }}</span> sampai <span class="font-semibold">{{ tahunAjaranList.to }}</span> dari <span class="font-semibold">{{ tahunAjaranList.total }}</span> data
                </p>
                <div class="flex gap-1">
                    <template v-for="(link, index) in tahunAjaranList.links" :key="index">
                        <component 
                            :is="link.url ? 'inertia-link' : 'span'"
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

        <!-- Modal Form (Tambah / Edit) yang Elegan -->
        <Teleport to="body">
            <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 backdrop-blur-xs p-4 animate-fade-in">
                <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden border border-gray-100">
                    <div class="px-6 py-4 bg-gray-50 border-b border-gray-100 flex justify-between items-center">
                        <h3 class="font-bold text-gray-800 text-base">{{ isEdit ? 'Edit Tahun Ajaran' : 'Tambah Tahun Ajaran Baru' }}</h3>
                        <button @click="closeModal" class="text-gray-400 hover:text-gray-600 text-lg font-bold">&times;</button>
                    </div>
                    
                    <form @submit.prevent="submitForm" class="p-6 space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Nama Tahun Ajaran *</label>
                            <input 
                                v-model="form.nama" 
                                type="text" 
                                placeholder="Contoh: 2026/2027" 
                                class="w-full px-4 py-2.5 bg-gray-50/50 border rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600 outline-none transition" 
                                :class="form.errors.nama ? 'border-rose-500' : 'border-gray-200'"
                            />
                            <p v-if="form.errors.nama" class="mt-1 text-xs text-rose-500 font-medium">{{ form.errors.nama }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Semester *</label>
                            <select 
                                v-model="form.semester" 
                                class="w-full px-4 py-2.5 bg-gray-50/50 border rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600 outline-none transition"
                                :class="form.errors.semester ? 'border-rose-500' : 'border-gray-200'"
                            >
                                <option value="Ganjil">Ganjil</option>
                                <option value="Genap">Genap</option>
                            </select>
                            <p v-if="form.errors.semester" class="mt-1 text-xs text-rose-500 font-medium">{{ form.errors.semester }}</p>
                        </div>

                        <div class="flex items-center gap-3 p-3 bg-indigo-50/40 rounded-xl border border-indigo-100/50">
                            <input 
                                type="checkbox" 
                                v-model="form.is_active" 
                                id="is_active" 
                                class="w-4 h-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer" 
                            />
                            <label for="is_active" class="text-xs font-semibold text-gray-800 cursor-pointer select-none">
                                Set sebagai Tahun Ajaran Aktif Berjalan (Sistem Utama)
                            </label>
                        </div>

                        <div class="flex justify-end gap-2.5 pt-4 border-t border-gray-100">
                            <button 
                                type="button" 
                                @click="closeModal" 
                                class="px-4 py-2.5 border border-gray-200 rounded-xl text-sm font-semibold text-gray-600 hover:bg-gray-50 transition"
                            >
                                Batal
                            </button>
                            <button 
                                type="submit" 
                                :disabled="form.processing" 
                                class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-sm font-semibold transition shadow-sm disabled:opacity-50"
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