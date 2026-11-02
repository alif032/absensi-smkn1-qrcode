
<script setup>
import { ref, watch } from 'vue';
import { useForm, router, Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    users: Object,
    roles: Array,
    filters: Object,
});

// Search Filter
const search = ref(props.filters?.search || '');

watch(search, (value) => {
    router.get(
        '/user',
        { search: value },
        { preserveState: true, replace: true }
    );
});

// Modal & Form State
const isModalOpen = ref(false);
const isEdit = ref(false);
const selectedUserId = ref(null);

const form = useForm({
    name: '',
    email: '',
    password: '',
    role: '',
});

const openCreateModal = () => {
    isEdit.value = false;
    selectedUserId.value = null;
    form.reset();
    form.clearErrors();
    isModalOpen.value = true;
};

const openEditModal = (user) => {
    isEdit.value = true;
    selectedUserId.value = user.id;
    form.clearErrors();

    form.name = user.name;
    form.email = user.email;
    form.password = '';
    form.role = user.roles?.length > 0 ? user.roles[0].name : '';

    isModalOpen.value = true;
};

const closeModal = () => {
    isModalOpen.value = false;
    form.reset();
    form.clearErrors();
};

const submitForm = () => {
    if (isEdit.value) {
        form.put(`/user/${selectedUserId.value}`, {
            onSuccess: () => closeModal(),
        });
    } else {
        form.post('/user', {
            onSuccess: () => closeModal(),
        });
    }
};

const deleteUser = (user) => {
    if (confirm(`Apakah Anda yakin ingin menghapus user ${user.name}?`)) {
        router.delete(`/user/${user.id}`);
    }
};
</script>

<template>
    <Head title="Manajemen User" />

    <div class="min-h-screen space-y-6 bg-slate-50 p-4 transition-colors duration-200 dark:bg-slate-950 sm:p-6">

        <div class="mx-auto max-w-7xl space-y-6">

            <!-- HEADER -->
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                        Kelola User
                    </h1>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        Manajemen akun pengguna dan penetapan role akses.
                    </p>
                </div>

                <button
                    type="button"
                    @click="openCreateModal"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-slate-950"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    Tambah User
                </button>
            </div>

            <!-- TABLE CARD -->
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm transition-colors dark:border-slate-800 dark:bg-slate-900">

                <!-- SEARCH -->
                <div class="border-b border-slate-200 p-4 dark:border-slate-800">
                    <div class="relative w-full sm:max-w-sm">
                        <svg xmlns="http://www.w3.org/2000/svg" class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="8" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35" />
                        </svg>

                        <input
                            v-model="search"
                            type="text"
                            placeholder="Cari nama atau email..."
                            class="w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-3 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:placeholder:text-slate-500"
                        />
                    </div>
                </div>

                <!-- TABLE -->
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[700px] text-left text-sm">

                        <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wider text-slate-500 dark:border-slate-800 dark:bg-slate-800/70 dark:text-slate-400">
                            <tr>
                                <th class="px-6 py-4 font-semibold">Nama</th>
                                <th class="px-6 py-4 font-semibold">Email</th>
                                <th class="px-6 py-4 font-semibold">Role</th>
                                <th class="px-6 py-4 text-right font-semibold">Aksi</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">

                            <tr
                                v-for="user in users.data"
                                :key="user.id"
                                class="transition hover:bg-slate-50 dark:hover:bg-slate-800/50"
                            >
                                <!-- NAMA -->
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-slate-900 dark:text-slate-100">
                                        {{ user.name }}
                                    </div>
                                    <div class="mt-1 text-xs text-slate-400 dark:text-slate-500">
                                        ID User: #{{ user.id }}
                                    </div>
                                </td>

                                <!-- EMAIL -->
                                <td class="px-6 py-4 text-slate-600 dark:text-slate-300">
                                    {{ user.email }}
                                </td>

                                <!-- ROLE -->
                                <td class="px-6 py-4">
                                    <div class="flex flex-wrap gap-1.5">
                                        <span
                                            v-for="role in user.roles"
                                            :key="role.id"
                                            class="inline-flex rounded-full border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700 dark:border-indigo-800 dark:bg-indigo-900/30 dark:text-indigo-400"
                                        >
                                            {{ role.name }}
                                        </span>

                                        <span
                                            v-if="!user.roles?.length"
                                            class="text-xs italic text-slate-400 dark:text-slate-500"
                                        >
                                            Belum memiliki role
                                        </span>
                                    </div>
                                </td>

                                <!-- ACTION -->
                                <td class="px-6 py-4">
                                    <div class="flex justify-end gap-2">
                                        <button
                                            type="button"
                                            @click="openEditModal(user)"
                                            class="rounded-lg border border-indigo-200 px-3 py-2 text-xs font-semibold text-indigo-600 transition hover:bg-indigo-50 dark:border-indigo-800 dark:text-indigo-400 dark:hover:bg-indigo-900/30"
                                        >
                                            Edit
                                        </button>

                                        <button
                                            type="button"
                                            @click="deleteUser(user)"
                                            class="rounded-lg border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-600 transition hover:bg-rose-50 dark:border-rose-900 dark:text-rose-400 dark:hover:bg-rose-900/30"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <!-- EMPTY STATE -->
                            <tr v-if="!users.data?.length">
                                <td colspan="4" class="px-6 py-12 text-center">
                                    <div class="flex flex-col items-center gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 text-slate-300 dark:text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l4.414 4.414A1 1 0 0118 8.414V19a2 2 0 01-2 2z" />
                                        </svg>

                                        <p class="text-sm font-medium text-slate-500 dark:text-slate-400">
                                            Data user tidak ditemukan.
                                        </p>
                                    </div>
                                </td>
                            </tr>

                        </tbody>
                    </table>
                </div>

                <!-- PAGINATION -->
                <div class="flex flex-col gap-3 border-t border-slate-200 p-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between">

                    <span class="text-xs text-slate-500 dark:text-slate-400">
                        Menampilkan
                        <span class="font-semibold text-slate-700 dark:text-slate-200">
                            {{ users.from || 0 }} - {{ users.to || 0 }}
                        </span>
                        dari
                        <span class="font-semibold text-slate-700 dark:text-slate-200">
                            {{ users.total || 0 }}
                        </span>
                        data
                    </span>

                    <div class="flex flex-wrap items-center gap-1">
                        <Component
                            :is="link.url ? Link : 'span'"
                            v-for="(link, key) in users.links"
                            :key="key"
                            :href="link.url"
                            v-html="link.label"
                            class="rounded-lg border px-3 py-2 text-xs font-medium transition"
                            :class="{
                                'border-indigo-600 bg-indigo-600 text-white': link.active,
                                'border-slate-200 text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800': link.url && !link.active,
                                'cursor-not-allowed border-slate-100 text-slate-300 dark:border-slate-800 dark:text-slate-600': !link.url
                            }"
                        />
                    </div>

                </div>
            </div>

        </div>

        <!-- MODAL CREATE / EDIT -->
        <div
            v-if="isModalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4 backdrop-blur-sm"
            @click.self="closeModal"
        >
            <div class="my-auto w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl dark:border-slate-700 dark:bg-slate-900">

                <!-- MODAL HEADER -->
                <div class="mb-5 flex items-start justify-between">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">
                            {{ isEdit ? 'Edit User' : 'Tambah User Baru' }}
                        </h3>

                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            {{ isEdit ? 'Perbarui informasi akun pengguna.' : 'Masukkan informasi akun pengguna baru.' }}
                        </p>
                    </div>

                    <button
                        type="button"
                        @click="closeModal"
                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-white"
                    >
                        ✕
                    </button>
                </div>

                <!-- FORM -->
                <form @submit.prevent="submitForm" class="space-y-4">

                    <!-- NAMA -->
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                            Nama Lengkap
                        </label>

                        <input
                            v-model="form.name"
                            type="text"
                            placeholder="Masukkan nama lengkap"
                            class="w-full rounded-lg border bg-white px-3 py-2.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:bg-slate-800 dark:text-white dark:placeholder:text-slate-500"
                            :class="form.errors.name ? 'border-rose-500' : 'border-slate-300 dark:border-slate-700'"
                        />

                        <span v-if="form.errors.name" class="mt-1 block text-xs text-rose-500">
                            {{ form.errors.name }}
                        </span>
                    </div>

                    <!-- EMAIL -->
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                            Email
                        </label>

                        <input
                            v-model="form.email"
                            type="email"
                            placeholder="contoh@email.com"
                            class="w-full rounded-lg border bg-white px-3 py-2.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:bg-slate-800 dark:text-white dark:placeholder:text-slate-500"
                            :class="form.errors.email ? 'border-rose-500' : 'border-slate-300 dark:border-slate-700'"
                        />

                        <span v-if="form.errors.email" class="mt-1 block text-xs text-rose-500">
                            {{ form.errors.email }}
                        </span>
                    </div>

                    <!-- PASSWORD -->
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                            Password
                            <span v-if="isEdit" class="font-normal normal-case text-slate-400">
                                (Kosongkan jika tidak diubah)
                            </span>
                        </label>

                        <input
                            v-model="form.password"
                            type="password"
                            :placeholder="isEdit ? 'Password baru (opsional)' : 'Masukkan password'"
                            class="w-full rounded-lg border bg-white px-3 py-2.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:bg-slate-800 dark:text-white dark:placeholder:text-slate-500"
                            :class="form.errors.password ? 'border-rose-500' : 'border-slate-300 dark:border-slate-700'"
                        />

                        <span v-if="form.errors.password" class="mt-1 block text-xs text-rose-500">
                            {{ form.errors.password }}
                        </span>
                    </div>

                    <!-- ROLE -->
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                            Role Akses
                        </label>

                        <select
                            v-model="form.role"
                            class="w-full rounded-lg border bg-white px-3 py-2.5 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:bg-slate-800 dark:text-white"
                            :class="form.errors.role ? 'border-rose-500' : 'border-slate-300 dark:border-slate-700'"
                        >
                            <option value="" disabled>Pilih Role</option>

                            <option
                                v-for="role in roles"
                                :key="role.id"
                                :value="role.name"
                            >
                                {{ role.name }}
                            </option>
                        </select>

                        <span v-if="form.errors.role" class="mt-1 block text-xs text-rose-500">
                            {{ form.errors.role }}
                        </span>
                    </div>

                    <!-- FOOTER -->
                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-4 dark:border-slate-800">

                        <button
                            type="button"
                            @click="closeModal"
                            class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                        >
                            Batal
                        </button>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {{ form.processing ? 'Menyimpan...' : (isEdit ? 'Simpan Perubahan' : 'Simpan User') }}
                        </button>

                    </div>

                </form>
            </div>
        </div>

    </div>
</template>
