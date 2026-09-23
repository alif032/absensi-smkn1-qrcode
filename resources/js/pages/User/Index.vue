<script setup>
import { ref, watch } from 'vue';
import { useForm, router, Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    users: Object,
    roles: Array,
    filters: Object,
});

// --- Search Filter ---
const search = ref(props.filters.search || '');

watch(search, (value) => {
    router.get(
        '/user', // Direct URL pengganti route('user.index')
        { search: value },
        { preserveState: true, replace: true }
    );
});

// --- Modal & Form State ---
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
    form.role = user.roles.length > 0 ? user.roles[0].name : '';
    isModalOpen.value = true;
};

const closeModal = () => {
    isModalOpen.value = false;
    form.reset();
    form.clearErrors();
};

const submitForm = () => {
    if (isEdit.value) {
        // Direct URL menggantikan route('user.update', id)
        form.put(`/user/${selectedUserId.value}`, {
            onSuccess: () => closeModal(),
        });
    } else {
        // Direct URL menggantikan route('user.store')
        form.post('/user', {
            onSuccess: () => closeModal(),
        });
    }
};

const deleteUser = (user) => {
    if (confirm(`Apakah Anda yakin ingin menghapus user ${user.name}?`)) {
        // Direct URL menggantikan route('user.destroy', id)
        router.delete(`/user/${user.id}`);
    }
};
</script>

<template>
    <Head title="Manajemen User" />

    <div class="p-6 bg-gray-50 min-h-screen">
        <div class="max-w-7xl mx-auto space-y-6">
            
            <!-- Header & Action -->
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-gray-800">Kelola User</h1>
                    <p class="text-sm text-gray-600">Manajemen akun pengguna dan penetapan role akses.</p>
                </div>
                <button
                    @click="openCreateModal"
                    class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg text-sm font-medium shadow transition"
                >
                    + Tambah User
                </button>
            </div>

            <!-- Table & Search Box -->
            <div class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
                <div class="p-4 border-b border-gray-100 bg-white">
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Cari nama atau email..."
                        class="w-full md:w-72 px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    />
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-gray-600">
                        <thead class="bg-gray-50 text-gray-700 uppercase text-xs font-semibold">
                            <tr>
                                <th class="px-6 py-3">Nama</th>
                                <th class="px-6 py-3">Email</th>
                                <th class="px-6 py-3">Role</th>
                                <th class="px-6 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="user in users.data" :key="user.id" class="hover:bg-gray-50/50">
                                <td class="px-6 py-4 font-medium text-gray-900">{{ user.name }}</td>
                                <td class="px-6 py-4">{{ user.email }}</td>
                                <td class="px-6 py-4">
                                    <span 
                                        v-for="role in user.roles" 
                                        :key="role.id"
                                        class="inline-block bg-indigo-50 text-indigo-700 text-xs px-2.5 py-1 rounded-full font-semibold border border-indigo-100"
                                    >
                                        {{ role.name }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right space-x-2">
                                    <button
                                        @click="openEditModal(user)"
                                        class="text-indigo-600 hover:text-indigo-900 font-medium text-xs"
                                    >
                                        Edit
                                    </button>
                                    <button
                                        @click="deleteUser(user)"
                                        class="text-red-600 hover:text-red-900 font-medium text-xs"
                                    >
                                        Hapus
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="users.data.length === 0">
                                <td colspan="4" class="px-6 py-8 text-center text-gray-400">
                                    Data user tidak ditemukan.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="p-4 border-t border-gray-100 flex justify-between items-center text-xs text-gray-500">
                    <span>Menampilkan {{ users.from || 0 }} - {{ users.to || 0 }} dari {{ users.total }} data</span>
                    <div class="flex space-x-1">
                        <Component
                            :is="link.url ? Link : 'span'"
                            v-for="(link, key) in users.links"
                            :key="key"
                            :href="link.url"
                            v-html="link.label"
                            class="px-3 py-1.5 rounded-md"
                            :class="{
                                'bg-indigo-600 text-white': link.active,
                                'text-gray-600 hover:bg-gray-100': link.url && !link.active,
                                'text-gray-300': !link.url
                            }"
                        />
                    </div>
                </div>
            </div>

        </div>

        <!-- Modal Form (Tambah / Edit) -->
        <div v-if="isModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-sm">
            <div class="bg-white rounded-xl shadow-lg w-full max-w-md p-6 relative">
                <h3 class="text-lg font-bold text-gray-800 mb-4">
                    {{ isEdit ? 'Edit User' : 'Tambah User Baru' }}
                </h3>

                <form @submit.prevent="submitForm" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Nama</label>
                        <input
                            v-model="form.name"
                            type="text"
                            class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 outline-none"
                            :class="form.errors.name ? 'border-red-500' : 'border-gray-300'"
                        />
                        <span v-if="form.errors.name" class="text-xs text-red-500 mt-1 block">{{ form.errors.name }}</span>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Email</label>
                        <input
                            v-model="form.email"
                            type="email"
                            class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 outline-none"
                            :class="form.errors.email ? 'border-red-500' : 'border-gray-300'"
                        />
                        <span v-if="form.errors.email" class="text-xs text-red-500 mt-1 block">{{ form.errors.email }}</span>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">
                            Password <span v-if="isEdit" class="text-gray-400 font-normal lowercase">(kosongkan jika tidak diubah)</span>
                        </label>
                        <input
                            v-model="form.password"
                            type="password"
                            class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 outline-none"
                            :class="form.errors.password ? 'border-red-500' : 'border-gray-300'"
                        />
                        <span v-if="form.errors.password" class="text-xs text-red-500 mt-1 block">{{ form.errors.password }}</span>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Role Akses</label>
                        <select
                            v-model="form.role"
                            class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 outline-none bg-white"
                            :class="form.errors.role ? 'border-red-500' : 'border-gray-300'"
                        >
                            <option value="" disabled>Pilih Role</option>
                            <option v-for="role in roles" :key="role.id" :value="role.name">
                                {{ role.name }}
                            </option>
                        </select>
                        <span v-if="form.errors.role" class="text-xs text-red-500 mt-1 block">{{ form.errors.role }}</span>
                    </div>

                    <div class="flex justify-end space-x-2 pt-4 border-t">
                        <button
                            type="button"
                            @click="closeModal"
                            class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg font-medium"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="px-4 py-2 text-sm bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-medium shadow disabled:opacity-50"
                        >
                            {{ isEdit ? 'Simpan Perubahan' : 'Simpan User' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</template>