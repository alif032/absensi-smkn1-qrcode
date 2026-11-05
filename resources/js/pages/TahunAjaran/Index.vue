<script setup>
import { ref, computed } from 'vue';
import { useForm, usePage, router, Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    tahunAjaranList: Object,
});

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success);
const flashError = computed(() => page.props.flash?.error);

const showModal = ref(false);
const isEdit = ref(false);
const editingId = ref(null);

// State Modal Konfirmasi Hapus (Menggantikan window.confirm bawaan browser)
const showDeleteModal = ref(false);
const itemToDelete = ref(null);

const form = useForm({
    nama: '',
    is_active: false,
});

const openCreateModal = () => {
    isEdit.value = false;
    editingId.value = null;
    form.reset();
    form.clearErrors();
    showModal.value = true;
};

const openEditModal = (item) => {
    isEdit.value = true;
    editingId.value = item.id;
    form.nama = item.nama || '';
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
    if (isEdit.value && editingId.value) {
        form.put(`/tahun-ajaran/${editingId.value}`, {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    } else {
        form.post('/tahun-ajaran', {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    }
};

const confirmDelete = (item) => {
    itemToDelete.value = item;
    showDeleteModal.value = true;
};

const executeDelete = () => {
    if (!itemToDelete.value) return;
    router.delete(`/tahun-ajaran/${itemToDelete.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            showDeleteModal.value = false;
            itemToDelete.value = null;
        },
    });
};
</script>

<template>
    <Head title="Manajemen Tahun Ajaran" />

    <div class="min-h-screen px-4 py-8 sm:px-6">
        <div class="mx-auto max-w-5xl space-y-6">

            <!-- Header -->
            <div class="flex flex-col items-start justify-between gap-4 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm sm:flex-row sm:items-center dark:border-gray-700 dark:bg-gray-800">
                <div>
                    <h1 class="text-xl font-extrabold tracking-tight text-gray-900 dark:text-white sm:text-2xl">
                        Manajemen Tahun Ajaran
                    </h1>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Atur periode Tahun Ajaran aktif sebagai acuan tunggal penguncian angkatan, kenaikan kelas, dan histori siswa.
                    </p>
                </div>

                <button
                    type="button"
                    @click="openCreateModal"
                    class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 cursor-pointer"
                >
                    + Tambah Tahun Ajaran
                </button>
            </div>

            <!-- Flash Notifications -->
            <div
                v-if="flashSuccess"
                class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300"
            >
                {{ flashSuccess }}
            </div>
            <div
                v-if="flashError"
                class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-800 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300"
            >
                {{ flashError }}
            </div>

            <!-- Table -->
            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr class="border-b border-gray-200 bg-gray-50 text-xs font-bold uppercase tracking-wider text-gray-500 dark:border-gray-700 dark:bg-gray-900/60 dark:text-gray-400">
                                <th class="px-6 py-4">Tahun Ajaran</th>
                                <th class="px-6 py-4">Status Sistem</th>
                                <th class="w-40 px-6 py-4 text-center">Aksi</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100 text-sm text-gray-700 dark:divide-gray-700 dark:text-gray-300">
                            <tr
                                v-for="item in tahunAjaranList?.data"
                                :key="item.id"
                                class="transition-colors hover:bg-gray-50 dark:hover:bg-gray-700/40"
                            >
                                <td class="px-6 py-4 font-semibold text-gray-900 dark:text-white">
                                    <div class="flex items-center gap-2.5">
                                        <span
                                            class="h-2.5 w-2.5 rounded-full"
                                            :class="item.is_active ? 'bg-emerald-500' : 'bg-gray-300 dark:bg-gray-600'"
                                        ></span>
                                        <span class="font-mono text-base font-extrabold">{{ item.nama }}</span>
                                    </div>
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
                                        {{ item.is_active ? 'Aktif Berjalan (Acuan Sistem)' : 'Tidak Aktif (Arsip)' }}
                                    </span>
                                </td>

                                <td class="space-x-1.5 px-6 py-4 text-center">
                                    <button
                                        type="button"
                                        @click="openEditModal(item)"
                                        class="rounded-lg bg-amber-50 px-3 py-1.5 text-xs font-medium text-amber-700 transition hover:bg-amber-100 dark:bg-amber-900/30 dark:text-amber-400 dark:hover:bg-amber-900/50 cursor-pointer"
                                    >
                                        Edit
                                    </button>

                                    <button
                                        type="button"
                                        @click="confirmDelete(item)"
                                        class="rounded-lg bg-rose-50 px-3 py-1.5 text-xs font-medium text-rose-700 transition hover:bg-rose-100 dark:bg-rose-900/30 dark:text-rose-400 dark:hover:bg-rose-900/50 cursor-pointer"
                                    >
                                        Hapus
                                    </button>
                                </td>
                            </tr>

                            <tr v-if="!tahunAjaranList?.data || tahunAjaranList.data.length === 0">
                                <td colspan="3" class="px-6 py-12 text-center italic text-gray-400 dark:text-gray-500">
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

        <!-- Modal Tambah / Edit Tahun Ajaran -->
        <Teleport to="body">
            <div
                v-if="showModal"
                class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 p-4 backdrop-blur-xs"
                @click.self="closeModal"
            >
                <div class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-6 shadow-2xl dark:border-gray-700 dark:bg-gray-800 space-y-5">
                    <div class="flex items-center justify-between border-b border-gray-100 pb-3 dark:border-gray-700">
                        <h3 class="text-base font-extrabold text-gray-900 dark:text-white">
                            {{ isEdit ? 'Edit Tahun Ajaran' : 'Tambah Tahun Ajaran Baru' }}
                        </h3>
                        <button
                            type="button"
                            @click="closeModal"
                            class="flex h-7 w-7 items-center justify-center rounded-full bg-gray-100 text-gray-500 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 cursor-pointer"
                        >
                            &times;
                        </button>
                    </div>

                    <form @submit.prevent="submitForm" class="space-y-4">
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                Nama Tahun Ajaran (Format YYYY/YYYY) *
                            </label>
                            <input
                                v-model="form.nama"
                                type="text"
                                placeholder="Contoh: 2026/2027"
                                class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 font-mono text-sm font-bold text-gray-900 outline-none transition focus:border-indigo-600 focus:bg-white dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                required
                            />
                            <p v-if="form.errors.nama" class="mt-1 text-xs text-rose-500">{{ form.errors.nama }}</p>
                        </div>

                        <label class="flex items-center gap-3 rounded-xl border border-gray-200 bg-gray-50/70 p-3.5 cursor-pointer dark:border-gray-700 dark:bg-gray-900/50">
                            <input
                                type="checkbox"
                                v-model="form.is_active"
                                class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                            />
                            <div class="text-xs">
                                <span class="font-bold text-gray-900 dark:text-white block">
                                    Jadikan sebagai Tahun Ajaran Aktif Berjalan
                                </span>
                                <span class="text-gray-500 dark:text-gray-400">
                                    Tahun ajaran lain akan otomatis dinonaktifkan.
                                </span>
                            </div>
                        </label>

                        <div class="flex justify-end gap-2 pt-2">
                            <button
                                type="button"
                                @click="closeModal"
                                class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-600 dark:border-gray-700 dark:text-gray-300 cursor-pointer"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="rounded-xl bg-indigo-600 px-5 py-2 text-xs font-bold text-white hover:bg-indigo-700 disabled:opacity-50 cursor-pointer"
                            >
                                {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>

        <!-- Modal Konfirmasi Hapus Tahun Ajaran (Tanpa Alert Browser) -->
        <Teleport to="body">
            <div
                v-if="showDeleteModal"
                class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 p-4 backdrop-blur-xs"
                @click.self="showDeleteModal = false"
            >
                <div class="w-full max-w-sm rounded-2xl border border-gray-200 bg-white p-6 shadow-2xl dark:border-gray-700 dark:bg-gray-800 space-y-4">
                    <h3 class="text-base font-extrabold text-rose-600 dark:text-rose-400">
                        Hapus Tahun Ajaran {{ itemToDelete?.nama }}?
                    </h3>
                    <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                        Apakah Anda yakin ingin menghapus Tahun Ajaran <strong>{{ itemToDelete?.nama }}</strong>? Pastikan tidak ada riwayat aktif yang masih bergantung pada periode ini.
                    </p>
                    <div class="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            @click="showDeleteModal = false"
                            class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-600 dark:border-gray-700 dark:text-gray-300 cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            @click="executeDelete"
                            class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-bold text-white hover:bg-rose-700 cursor-pointer"
                        >
                            Ya, Hapus
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>
    </div>
</template>