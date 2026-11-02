
<script setup>
import { ref } from 'vue';
import { useForm, router, Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    konsentrasiList: Object,
    programList: Array,
});

const showModal = ref(false);
const isEdit = ref(false);
const selectedId = ref(null);

const form = useForm({
    program_keahlian_id: '',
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
    form.program_keahlian_id = item.program_keahlian_id;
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
        form.put(`/akademik/konsentrasi-keahlian/${selectedId.value}`, {
            onSuccess: () => closeModal(),
        });
    } else {
        form.post('/akademik/konsentrasi-keahlian', {
            onSuccess: () => closeModal(),
        });
    }
};

const deleteData = (id) => {
    if (confirm('Apakah Anda yakin ingin menghapus konsentrasi keahlian ini?')) {
        router.delete(`/akademik/konsentrasi-keahlian/${id}`);
    }
};
</script>

<template>
    <Head title="Manajemen Konsentrasi Keahlian" />

    <div class="min-h-screen bg-gray-50 p-4 text-gray-900 transition-colors dark:bg-gray-900 dark:text-gray-100 sm:p-6">
        <div class="mx-auto max-w-6xl space-y-6">

            <!-- Header -->
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 class="text-2xl font-bold text-gray-800 dark:text-white">
                        Konsentrasi Keahlian (Jurusan)
                    </h1>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Kelola spesialisasi jurusan keahlian siswa
                    </p>
                </div>

                <button
                    @click="openCreateModal"
                    class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-900"
                >
                    <span class="mr-2 text-lg">+</span>
                    Tambah Konsentrasi
                </button>
            </div>

            <!-- Table -->
            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr class="border-b border-gray-200 bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-600 dark:border-gray-700 dark:bg-gray-900/60 dark:text-gray-300">
                                <th class="whitespace-nowrap px-4 py-4">Kode</th>
                                <th class="whitespace-nowrap px-4 py-4">Nama Konsentrasi</th>
                                <th class="whitespace-nowrap px-4 py-4">Program Keahlian</th>
                                <th class="w-32 whitespace-nowrap px-4 py-4 text-center">Aksi</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-200 text-sm dark:divide-gray-700">
                            <tr
                                v-for="item in konsentrasiList.data"
                                :key="item.id"
                                class="transition hover:bg-gray-50 dark:hover:bg-gray-700/40"
                            >
                                <td class="whitespace-nowrap px-4 py-3.5 font-mono font-semibold text-indigo-600 dark:text-indigo-400">
                                    {{ item.kode }}
                                </td>

                                <td class="px-4 py-3.5 font-medium text-gray-800 dark:text-gray-200">
                                    {{ item.nama }}
                                </td>

                                <td class="px-4 py-3.5 text-gray-600 dark:text-gray-400">
                                    {{ item.program_keahlian?.nama || '-' }}
                                </td>

                                <td class="whitespace-nowrap px-4 py-3.5 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <button
                                            @click="openEditModal(item)"
                                            class="rounded-md bg-amber-50 px-3 py-1.5 text-xs font-medium text-amber-700 transition hover:bg-amber-100 dark:bg-amber-500/10 dark:text-amber-400 dark:hover:bg-amber-500/20"
                                        >
                                            Edit
                                        </button>

                                        <button
                                            @click="deleteData(item.id)"
                                            class="rounded-md bg-rose-50 px-3 py-1.5 text-xs font-medium text-rose-700 transition hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-400 dark:hover:bg-rose-500/20"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr v-if="konsentrasiList.data.length === 0">
                                <td colspan="4" class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                    <div class="flex flex-col items-center gap-2">
                                        <span class="text-3xl">📋</span>
                                        <span>Belum ada data konsentrasi keahlian.</span>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div
                    v-if="konsentrasiList.links"
                    class="flex flex-col items-center justify-between gap-3 border-t border-gray-200 px-4 py-4 dark:border-gray-700 sm:flex-row"
                >
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        Menampilkan
                        <span class="font-medium text-gray-800 dark:text-gray-200">{{ konsentrasiList.from || 0 }}</span>
                        sampai
                        <span class="font-medium text-gray-800 dark:text-gray-200">{{ konsentrasiList.to || 0 }}</span>
                        dari
                        <span class="font-medium text-gray-800 dark:text-gray-200">{{ konsentrasiList.total }}</span>
                        data
                    </p>

                    <div class="flex flex-wrap items-center justify-center gap-1">
                        <template v-for="(link, index) in konsentrasiList.links" :key="index">
                            <span
                                v-if="!link.url"
                                class="cursor-not-allowed rounded-md border border-gray-200 px-3 py-2 text-xs text-gray-400 dark:border-gray-700 dark:text-gray-600"
                                v-html="link.label"
                            ></span>

                            <Link
                                v-else
                                :href="link.url"
                                class="rounded-md border px-3 py-2 text-xs transition"
                                :class="link.active
                                    ? 'border-indigo-600 bg-indigo-600 text-white'
                                    : 'border-gray-200 bg-white text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700'"
                                v-html="link.label"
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
                class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-gray-900/60 p-4 backdrop-blur-sm"
                @click.self="closeModal"
            >
                <div class="my-auto w-full max-w-lg space-y-5 rounded-xl border border-gray-200 bg-white p-6 shadow-xl dark:border-gray-700 dark:bg-gray-800">

                    <!-- Modal Header -->
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-bold text-gray-800 dark:text-white">
                                {{ isEdit ? 'Edit Konsentrasi' : 'Tambah Konsentrasi' }}
                            </h3>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                Lengkapi informasi konsentrasi keahlian.
                            </p>
                        </div>

                        <button
                            type="button"
                            @click="closeModal"
                            class="rounded-lg p-2 text-gray-400 transition hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-700 dark:hover:text-gray-200"
                        >
                            ✕
                        </button>
                    </div>

                    <!-- Form -->
                    <form @submit.prevent="submitForm" class="space-y-4">

                        <!-- Program Keahlian -->
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
                                Program Keahlian <span class="text-rose-500">*</span>
                            </label>

                            <select
                                v-model="form.program_keahlian_id"
                                class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-800 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200"
                            >
                                <option value="" disabled>Pilih Program Keahlian</option>
                                <option
                                    v-for="p in programList"
                                    :key="p.id"
                                    :value="p.id"
                                >
                                    {{ p.kode }} - {{ p.nama }}
                                </option>
                            </select>

                            <p v-if="form.errors.program_keahlian_id" class="mt-1 text-xs text-rose-500">
                                {{ form.errors.program_keahlian_id }}
                            </p>
                        </div>

                        <!-- Kode dan Nama -->
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Kode <span class="text-rose-500">*</span>
                                </label>

                                <input
                                    v-model="form.kode"
                                    type="text"
                                    placeholder="Masukkan kode"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm uppercase text-gray-800 outline-none transition placeholder:text-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200 dark:placeholder:text-gray-500"
                                />

                                <p v-if="form.errors.kode" class="mt-1 text-xs text-rose-500">
                                    {{ form.errors.kode }}
                                </p>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Nama Konsentrasi <span class="text-rose-500">*</span>
                                </label>

                                <input
                                    v-model="form.nama"
                                    type="text"
                                    placeholder="Masukkan nama"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-800 outline-none transition placeholder:text-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200 dark:placeholder:text-gray-500"
                                />

                                <p v-if="form.errors.nama" class="mt-1 text-xs text-rose-500">
                                    {{ form.errors.nama }}
                                </p>
                            </div>
                        </div>

                        <!-- Modal Actions -->
                        <div class="flex justify-end gap-2 border-t border-gray-200 pt-4 dark:border-gray-700">
                            <button
                                type="button"
                                @click="closeModal"
                                class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700"
                            >
                                Batal
                            </button>

                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>
    </div>
</template>
