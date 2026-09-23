<script setup>
import { ref } from 'vue'
import { useForm, Head } from '@inertiajs/vue3'

const props = defineProps({
    roles: {
        type: Array,
        default: () => []
    },
    permissions: {
        type: Array,
        default: () => []
    }
})

// State UI
const showModal = ref(false)
const isEdit = ref(false)
const selectedRoleId = ref(null)

// Form State (Inertia useForm)
const form = useForm({
    name: '',
    permissions: []
})

// Modal Open Handlers
const openCreateModal = () => {
    isEdit.value = false
    selectedRoleId.value = null
    form.reset()
    form.clearErrors()
    showModal.value = true
}

const openEditModal = (role) => {
    isEdit.value = true
    selectedRoleId.value = role.id
    form.clearErrors()
    form.name = role.name
    // Ambil permission name array dari prop role
    form.permissions = Array.from(role.permissions || [])
    showModal.value = true
}

const closeModal = () => {
    showModal.value = false
    form.reset()
    form.clearErrors()
}

// Toggle Checkbox Permission
const togglePermission = (permName) => {
    const index = form.permissions.indexOf(permName)
    if (index > -1) {
        form.permissions.splice(index, 1)
    } else {
        form.permissions.push(permName)
    }
}

// Submit Form (Menggunakan Direct URL Path /role sesuai routes/web.php)
const submitForm = () => {
    if (isEdit.value) {
        form.put(`/role/${selectedRoleId.value}`, {
            onSuccess: () => closeModal()
        })
    } else {
        form.post('/role', {
            onSuccess: () => closeModal()
        })
    }
}

// Delete Role Action
const deleteRole = (roleId) => {
    if (confirm('Apakah Anda yakin ingin menghapus role ini?')) {
        form.delete(`/role/${roleId}`)
    }
}
</script>

<template>
    <Head title="Kelola Role & Permission" />

    <div class="p-6 max-w-7xl mx-auto">
        <!-- Header -->
        <div class="flex justify-between items-center mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Manajemen Role & Permission</h1>
                <p class="text-sm text-gray-500">Kelola peran pengguna dan hak akses fitur dalam sistem</p>
            </div>
            <button
                @click="openCreateModal"
                class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg text-sm shadow transition"
            >
                + Tambah Role Baru
            </button>
        </div>

        <!-- Role Table -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-xs font-semibold text-gray-600 uppercase tracking-wider">
                        <th class="py-3 px-4">Nama Role</th>
                        <th class="py-3 px-4">Hak Akses (Permissions)</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-sm">
                    <tr v-for="role in roles" :key="role.id" class="hover:bg-gray-50/50">
                        <td class="py-3 px-4 font-semibold text-gray-800">
                            {{ role.name }}
                        </td>
                        <td class="py-3 px-4">
                            <div class="flex flex-wrap gap-1.5">
                                <span
                                    v-for="perm in role.permissions"
                                    :key="perm"
                                    class="inline-block px-2.5 py-0.5 text-xs font-medium bg-indigo-50 text-indigo-700 rounded-full border border-indigo-100"
                                >
                                    {{ perm }}
                                </span>
                                <span v-if="!role.permissions || role.permissions.length === 0" class="text-xs text-gray-400 italic">
                                    Tidak ada permission
                                </span>
                            </div>
                        </td>
                        <td class="py-3 px-4 text-center space-x-2">
                            <button
                                @click="openEditModal(role)"
                                class="px-3 py-1 bg-amber-50 text-amber-600 hover:bg-amber-100 font-medium rounded text-xs transition"
                            >
                                Edit
                            </button>
                            <button
                                v-if="!['superadmin', 'admin_ict'].includes(role.name)"
                                @click="deleteRole(role.id)"
                                class="px-3 py-1 bg-rose-50 text-rose-600 hover:bg-rose-100 font-medium rounded text-xs transition"
                            >
                                Hapus
                            </button>
                        </td>
                    </tr>
                    <tr v-if="roles.length === 0">
                        <td colspan="3" class="py-6 text-center text-gray-500">
                            Belum ada data role.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Modal Dialog (Disimpan di luar tabel untuk menghindari Hydration Mismatch) -->
        <Teleport to="body">
            <div
                v-if="showModal"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            >
                <div class="bg-white rounded-xl shadow-xl w-full max-w-lg overflow-hidden transition-all">
                    <!-- Modal Header -->
                    <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
                        <h3 class="text-lg font-bold text-gray-800">
                            {{ isEdit ? 'Edit Role' : 'Tambah Role Baru' }}
                        </h3>
                        <button @click="closeModal" class="text-gray-400 hover:text-gray-600">
                            &times;
                        </button>
                    </div>

                    <!-- Modal Form -->
                    <form @submit.prevent="submitForm" class="p-6">
                        <!-- Input Nama Role -->
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Nama Role</label>
                            <input
                                v-model="form.name"
                                type="text"
                                placeholder="Contoh: kesiswaan"
                                class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                :class="{ 'border-rose-500': form.errors.name }"
                            />
                            <p v-if="form.errors.name" class="mt-1 text-xs text-rose-500">
                                {{ form.errors.name }}
                            </p>
                        </div>

                        <!-- Daftar Checkbox Permissions -->
                        <div class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Pilih Permissions</label>
                            <div class="grid grid-cols-2 gap-2 max-h-48 overflow-y-auto border p-3 rounded-lg bg-gray-50">
                                <label
                                    v-for="perm in permissions"
                                    :key="perm.id"
                                    class="flex items-center space-x-2 text-xs text-gray-700 cursor-pointer hover:text-indigo-600"
                                >
                                    <input
                                        type="checkbox"
                                        :value="perm.name"
                                        :checked="form.permissions.includes(perm.name)"
                                        @change="togglePermission(perm.name)"
                                        class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                    />
                                    <span>{{ perm.name }}</span>
                                </label>
                            </div>
                            <p v-if="form.errors.permissions" class="mt-1 text-xs text-rose-500">
                                {{ form.errors.permissions }}
                            </p>
                        </div>

                        <!-- Action Buttons -->
                        <div class="flex justify-end gap-3">
                            <button
                                type="button"
                                @click="closeModal"
                                class="px-4 py-2 border border-gray-300 rounded-lg text-sm text-gray-700 hover:bg-gray-50 font-medium"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium transition disabled:opacity-50"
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