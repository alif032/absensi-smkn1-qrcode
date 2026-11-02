
<script setup>
import { ref } from 'vue';
import { useForm, router, Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    tahunAjaranList: Object,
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
            onSuccess: closeModal,
        });
    } else {
        form.post('/tahun-ajaran', {
            onSuccess: closeModal,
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

    <div class="min-h-screen px-4 py-8 sm:px-6">
        <div class="mx-auto max-w-6xl space-y-6">

            <!-- Header -->
            <div class="flex flex-col items-start justify-between gap-4 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm sm:flex-row sm:items-center dark:border-gray-700 dark:bg-gray-800">
                <div>
                    <h1 class="text-2xl font-extrabold tracking-tight text-gray-900 dark:text-white">
                        Tahun Ajaran & Semester
                    </h1>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Kelola daftar tahun ajaran akademik secara terpusat.
                    </p>
                </div>

                <button
                    @click="openCreateModal"
                    class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 active:scale-95"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z" clip-rule="evenodd" />
                    </svg>
                    Tambah Tahun Ajaran
                </button>
            </div>

            <!-- Table -->
            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr class="border-b border-gray-200 bg-gray-50 text-xs font-bold uppercase tracking-wider text-gray-500 dark:border-gray-700 dark:bg-gray-900/60 dark:text-gray-400">
                                <th class="px-6 py-4">Tahun Ajaran</th>
                                <th class="px-6 py-4">Semester</th>
                                <th class="px-6 py-4">Status Sistem</th>
                                <th class="w-36 px-6 py-4 text-center">Aksi</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100 text-sm text-gray-700 dark:divide-gray-700 dark:text-gray-300">
                            <tr
                                v-for="item in tahunAjaranList?.data"
                                :key="item.id"
                                class="transition-colors hover:bg-gray-50 dark:hover:bg-gray-700/40"
                            >
                                <td class="px-6 py-4 font-semibold text-gray-900 dark:text-white">
                                    <div class="flex items-center gap-2">
                                        <span
                                            class="h-2 w-2 rounded-full"
                                            :class="item.is_active ? 'bg-emerald-500' : 'bg-gray-300 dark:bg-gray-600'"
                                        ></span>
                                        {{ item.nama }}
                                    </div>
                                </td>

                                <td class="px-6 py-4">
                                    <span class="rounded-lg bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                                        {{ item.semester }}
                                    </span>
                                </td>

                                <td class="px-6 py-4">
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold"
                                        :class="item.is_active
                                            ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-400'
                                            : 'border-gray-200 bg-gray-50 text-gray-500 dark:border-gray-600 dark:bg-gray-700/50 dark:text-gray-400'"
                                    >
                                        <span
                                            class="h-1.5 w-1.5 rounded-full"
                                            :class="item.is_active ? 'bg-emerald-500 animate-pulse' : 'bg-gray-400'"
                                        ></span>
                                        {{ item.is_active ? 'Aktif Berjalan' : 'Tidak Aktif' }}
                                    </span>
                                </td>

                                <td class="space-x-1.5 px-6 py-4 text-center">
                                    <button
                                        @click="openEditModal(item)"
                                        class="rounded-lg bg-amber-50 px-3 py-1.5 text-xs font-medium text-amber-700 transition hover:bg-amber-100 dark:bg-amber-900/30 dark:text-amber-400 dark:hover:bg-amber-900/50"
                                    >
                                        Edit
                                    </button>

                                    <button
                                        @click="deleteData(item.id)"
                                        class="rounded-lg bg-rose-50 px-3 py-1.5 text-xs font-medium text-rose-700 transition hover:bg-rose-100 dark:bg-rose-900/30 dark:text-rose-400 dark:hover:bg-rose-900/50"
                                    >
                                        Hapus
                                    </button>
                                </td>
                            </tr>

                            <tr v-if="!tahunAjaranList?.data || tahunAjaranList.data.length === 0">
                                <td colspan="4" class="px-6 py-12 text-center italic text-gray-400 dark:text-gray-500">
                                    Belum ada data tahun ajaran yang terdaftar.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div
                    v-if="tahunAjaranList?.links && tahunAjaranList.data.length > 0"
                    class="flex flex-col items-center justify-between gap-3 border-t border-gray-200 bg-gray-50/70 p-4 sm:flex-row dark:border-gray-700 dark:bg-gray-900/30"
                >
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Menampilkan
                        <span class="font-semibold text-gray-700 dark:text-gray-200">{{ tahunAjaranList.from }}</span>
                        sampai
                        <span class="font-semibold text-gray-700 dark:text-gray-200">{{ tahunAjaranList.to }}</span>
                        dari
                        <span class="font-semibold text-gray-700 dark:text-gray-200">{{ tahunAjaranList.total }}</span>
                        data
                    </p>

                    <div class="flex flex-wrap justify-center gap-1">
                        <template v-for="(link, index) in tahunAjaranList.links" :key="index">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                v-html="link.label"
                                class="rounded-lg border px-3 py-1.5 text-xs font-medium transition"
                                :class="link.active
                                    ? 'border-indigo-600 bg-indigo-600 text-white'
                                    : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-100 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700'"
                            />

                            <span
                                v-else
                                v-html="link.label"
                                class="cursor-not-allowed rounded-lg border border-gray-200 bg-gray-100 px-3 py-1.5 text-xs font-medium text-gray-400 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-600"
                            />
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal -->
        <Teleport to="body">
            <div
                v-if="showModal"
                class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 p-4 backdrop-blur-sm"
                @click.self="closeModal"
            >
                <div class="w-full max-w-md overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl dark:border-gray-700 dark:bg-gray-800">

                    <!-- Modal Header -->
                    <div class="flex items-center justify-between border-b border-gray-200 bg-gray-50 px-6 py-4 dark:border-gray-700 dark:bg-gray-900/50">
                        <h3 class="text-base font-bold text-gray-800 dark:text-white">
                            {{ isEdit ? 'Edit Tahun Ajaran' : 'Tambah Tahun Ajaran Baru' }}
                        </h3>

                        <button
                            @click="closeModal"
                            class="text-xl font-bold text-gray-400 transition hover:text-gray-700 dark:hover:text-white"
                        >
                            &times;
                        </button>
                    </div>

                    <!-- Form -->
                    <form @submit.prevent="submitForm" class="space-y-4 p-6">
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                Nama Tahun Ajaran *
                            </label>

                            <input
                                v-model="form.nama"
                                type="text"
                                placeholder="Contoh: 2026/2027"
                                class="w-full rounded-xl border bg-gray-50/50 px-4 py-2.5 text-sm text-gray-900 outline-none transition placeholder:text-gray-400 focus:border-indigo-600 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 dark:bg-gray-900 dark:text-white dark:placeholder:text-gray-500 dark:focus:bg-gray-900"
                                :class="form.errors.nama ? 'border-rose-500' : 'border-gray-200 dark:border-gray-600'"
                            />

                            <p v-if="form.errors.nama" class="mt-1 text-xs font-medium text-rose-500">
                                {{ form.errors.nama }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                Semester *
                            </label>

                            <select
                                v-model="form.semester"
                                class="w-full rounded-xl border bg-gray-50/50 px-4 py-2.5 text-sm text-gray-900 outline-none transition focus:border-indigo-600 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 dark:border-gray-600 dark:bg-gray-900 dark:text-white dark:focus:bg-gray-900"
                                :class="form.errors.semester ? 'border-rose-500' : 'border-gray-200'"
                            >
                                <option value="Ganjil">Ganjil</option>
                                <option value="Genap">Genap</option>
                            </select>

                            <p v-if="form.errors.semester" class="mt-1 text-xs font-medium text-rose-500">
                                {{ form.errors.semester }}
                            </p>
                        </div>

                        <!-- Active Checkbox -->
                        <div class="flex items-center gap-3 rounded-xl border border-indigo-100 bg-indigo-50/40 p-3 dark:border-indigo-900/60 dark:bg-indigo-950/30">
                            <input
                                type="checkbox"
                                v-model="form.is_active"
                                id="is_active"
                                class="h-4 w-4 cursor-pointer rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-900"
                            />

                            <label for="is_active" class="cursor-pointer select-none text-xs font-semibold text-gray-800 dark:text-gray-200">
                                Set sebagai Tahun Ajaran Aktif Berjalan (Sistem Utama)
                            </label>
                        </div>

                        <!-- Modal Footer -->
                        <div class="flex justify-end gap-2.5 border-t border-gray-200 pt-4 dark:border-gray-700">
                            <button
                                type="button"
                                @click="closeModal"
                                class="rounded-xl border border-gray-200 px-4 py-2.5 text-sm font-semibold text-gray-600 transition hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700"
                            >
                                Batal
                            </button>

                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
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
