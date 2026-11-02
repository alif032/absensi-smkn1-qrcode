
<script setup>
import { ref } from 'vue';
import { useForm, router, Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    programList: Object,
    bidangList: Array,
});

const showModal = ref(false);
const isEdit = ref(false);
const selectedId = ref(null);

const form = useForm({
    bidang_keahlian_id: '',
    kode: '',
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
    form.bidang_keahlian_id = item.bidang_keahlian_id;
    form.kode = item.kode;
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
        form.put(`/akademik/program-keahlian/${selectedId.value}`, {
            onSuccess: closeModal,
        });
    } else {
        form.post('/akademik/program-keahlian', {
            onSuccess: closeModal,
        });
    }
};

const deleteData = (id) => {
    if (confirm('Apakah Anda yakin ingin menghapus program keahlian ini?')) {
        router.delete(`/akademik/program-keahlian/${id}`);
    }
};
</script>

<template>
    <Head title="Manajemen Program Keahlian" />

    <div class="min-h-screen px-4 py-8 sm:px-6">
        <div class="mx-auto max-w-6xl space-y-6">

            <!-- Header -->
            <div class="flex flex-col items-start justify-between gap-4 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm sm:flex-row sm:items-center dark:border-gray-700 dark:bg-gray-800">
                <div>
                    <h1 class="text-2xl font-extrabold tracking-tight text-gray-900 dark:text-white">
                        Program Keahlian
                    </h1>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Kelola program keahlian berdasarkan bidang keahlian.
                    </p>
                </div>

                <button
                    @click="openCreateModal"
                    class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 active:scale-95"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z" clip-rule="evenodd" />
                    </svg>
                    Tambah Program
                </button>
            </div>

            <!-- Table -->
            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr class="border-b border-gray-200 bg-gray-50 text-xs font-bold uppercase tracking-wider text-gray-500 dark:border-gray-700 dark:bg-gray-900/60 dark:text-gray-400">
                                <th class="px-6 py-4">Kode</th>
                                <th class="px-6 py-4">Nama Program Keahlian</th>
                                <th class="px-6 py-4">Bidang Keahlian</th>
                                <th class="w-36 px-6 py-4 text-center">Aksi</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100 text-sm text-gray-700 dark:divide-gray-700 dark:text-gray-300">
                            <tr
                                v-for="item in programList?.data"
                                :key="item.id"
                                class="transition-colors hover:bg-gray-50 dark:hover:bg-gray-700/40"
                            >
                                <td class="px-6 py-4 font-mono font-semibold text-indigo-600 dark:text-indigo-400">
                                    {{ item.kode }}
                                </td>

                                <td class="px-6 py-4 font-semibold text-gray-900 dark:text-white">
                                    {{ item.nama }}
                                </td>

                                <td class="px-6 py-4 text-gray-600 dark:text-gray-400">
                                    {{ item.bidang_keahlian?.nama || '-' }}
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

                            <tr v-if="!programList?.data || programList.data.length === 0">
                                <td colspan="4" class="px-6 py-12 text-center text-gray-400 dark:text-gray-500">
                                    Belum ada data program keahlian.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div
                    v-if="programList?.links && programList.data.length > 0"
                    class="flex flex-col items-center justify-between gap-3 border-t border-gray-200 bg-gray-50/70 p-4 sm:flex-row dark:border-gray-700 dark:bg-gray-900/30"
                >
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Menampilkan
                        <span class="font-semibold text-gray-700 dark:text-gray-200">{{ programList.from }}</span>
                        sampai
                        <span class="font-semibold text-gray-700 dark:text-gray-200">{{ programList.to }}</span>
                        dari
                        <span class="font-semibold text-gray-700 dark:text-gray-200">{{ programList.total }}</span>
                        data
                    </p>

                    <div class="flex flex-wrap justify-center gap-1">
                        <template v-for="(link, index) in programList.links" :key="index">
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
                <div class="w-full max-w-lg overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl dark:border-gray-700 dark:bg-gray-800">

                    <!-- Modal Header -->
                    <div class="flex items-center justify-between border-b border-gray-200 bg-gray-50 px-6 py-4 dark:border-gray-700 dark:bg-gray-900/50">
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                {{ isEdit ? 'Edit Program Keahlian' : 'Tambah Program Keahlian' }}
                            </h3>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                Lengkapi informasi program keahlian.
                            </p>
                        </div>

                        <button
                            @click="closeModal"
                            class="text-xl font-bold text-gray-400 transition hover:text-gray-700 dark:hover:text-white"
                        >
                            &times;
                        </button>
                    </div>

                    <!-- Form -->
                    <form @submit.prevent="submitForm" class="space-y-5 p-6">

                        <!-- Bidang Keahlian -->
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                Bidang Keahlian *
                            </label>

                            <select
                                v-model="form.bidang_keahlian_id"
                                class="w-full rounded-xl border bg-gray-50/50 px-4 py-2.5 text-sm text-gray-900 outline-none transition focus:border-indigo-600 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 dark:border-gray-600 dark:bg-gray-900 dark:text-white dark:focus:bg-gray-900"
                                :class="form.errors.bidang_keahlian_id ? 'border-rose-500' : 'border-gray-200'"
                            >
                                <option value="" disabled>Pilih Bidang Keahlian</option>
                                <option
                                    v-for="b in bidangList"
                                    :key="b.id"
                                    :value="b.id"
                                >
                                    {{ b.nama }}
                                </option>
                            </select>

                            <p v-if="form.errors.bidang_keahlian_id" class="mt-1 text-xs font-medium text-rose-500">
                                {{ form.errors.bidang_keahlian_id }}
                            </p>
                        </div>

                        <!-- Kode dan Nama -->
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                    Kode *
                                </label>

                                <input
                                    v-model="form.kode"
                                    type="text"
                                    placeholder="Contoh: TJKT"
                                    class="w-full rounded-xl border bg-gray-50/50 px-4 py-2.5 text-sm uppercase text-gray-900 outline-none transition placeholder:normal-case placeholder:text-gray-400 focus:border-indigo-600 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 dark:bg-gray-900 dark:text-white dark:placeholder:text-gray-500 dark:focus:bg-gray-900"
                                    :class="form.errors.kode ? 'border-rose-500' : 'border-gray-200 dark:border-gray-600'"
                                />

                                <p v-if="form.errors.kode" class="mt-1 text-xs font-medium text-rose-500">
                                    {{ form.errors.kode }}
                                </p>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                    Nama Program *
                                </label>

                                <input
                                    v-model="form.nama"
                                    type="text"
                                    placeholder="Contoh: Teknik Komputer"
                                    class="w-full rounded-xl border bg-gray-50/50 px-4 py-2.5 text-sm text-gray-900 outline-none transition placeholder:text-gray-400 focus:border-indigo-600 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 dark:bg-gray-900 dark:text-white dark:placeholder:text-gray-500 dark:focus:bg-gray-900"
                                    :class="form.errors.nama ? 'border-rose-500' : 'border-gray-200 dark:border-gray-600'"
                                />

                                <p v-if="form.errors.nama" class="mt-1 text-xs font-medium text-rose-500">
                                    {{ form.errors.nama }}
                                </p>
                            </div>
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
