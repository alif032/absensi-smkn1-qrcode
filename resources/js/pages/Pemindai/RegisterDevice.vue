<script setup>
import { useForm } from '@inertiajs/vue3';

defineProps({
    device: Object,
});

const form = useForm({
    name: '',
    registration_code: '',
});

const submit = () => {
    form.post('/perangkat-scanner/daftar');
};
</script>

<template>
    <div class="flex min-h-screen items-center justify-center bg-gray-50 px-4 dark:bg-gray-950 transition-colors duration-200">
        <div class="w-full max-w-md rounded-2xl bg-white p-8 shadow-xl ring-1 ring-gray-900/5 dark:bg-gray-900 dark:ring-white/10">
            <div class="mb-6 text-center">
                <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-blue-100 text-blue-600 dark:bg-blue-500/20 dark:text-blue-400">
                    <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                </div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Registrasi Perangkat Scanner</h1>
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                    Halaman ini dikhususkan untuk perangkat pos scanner. Masukkan nama pos dan kode akses rahasia dari Admin.
                </p>
            </div>

            <form @submit.prevent="submit" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Nama / Lokasi Perangkat</label>
                    <input 
                        v-model="form.name" 
                        type="text" 
                        required 
                        placeholder="Misal: Pos Satpam Utama"
                        class="mt-1 block w-full rounded-lg border-gray-300 bg-white px-3.5 py-2.5 text-gray-900 shadow-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white dark:placeholder-gray-500 sm:text-sm"
                    />
                    <div v-if="form.errors.name" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ form.errors.name }}</div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Kode Akses Pendaftaran (PIN Khusus)</label>
                    <input 
                        v-model="form.registration_code" 
                        type="password" 
                        required 
                        placeholder="Masukkan kode rahasia dari admin"
                        class="mt-1 block w-full rounded-lg border-gray-300 bg-white px-3.5 py-2.5 text-gray-900 shadow-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white dark:placeholder-gray-500 sm:text-sm"
                    />
                    <div v-if="form.errors.registration_code" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ form.errors.registration_code }}</div>
                </div>

                <button 
                    type="submit" 
                    :disabled="form.processing"
                    class="w-full rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-md hover:bg-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 disabled:opacity-50 dark:focus:ring-offset-gray-900 transition"
                >
                    Daftarkan Perangkat Ini
                </button>
            </form>
        </div>
    </div>
</template>