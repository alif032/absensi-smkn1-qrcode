<script setup>
import { router } from '@inertiajs/vue3';

defineProps({
    device: Object,
});

setInterval(() => {
    router.reload({ only: ['device'] });
}, 10000);
</script>

<template>
    <div class="flex min-h-screen items-center justify-center bg-gray-50 px-4 dark:bg-gray-950 transition-colors duration-200">
        <div class="w-full max-w-md rounded-2xl bg-white p-8 text-center shadow-xl ring-1 ring-gray-900/5 dark:bg-gray-900 dark:ring-white/10">
            <div class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-full bg-amber-100 text-amber-600 animate-pulse dark:bg-amber-500/20 dark:text-amber-400">
                <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Menunggu Persetujuan</h1>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                Perangkat <span class="font-semibold text-gray-900 dark:text-white">"{{ device?.name }}"</span> berhasil didaftarkan dan sedang menunggu verifikasi dari Admin/ICT.
            </p>

            <div class="mt-6 rounded-xl bg-amber-50 p-4 text-xs text-amber-800 dark:bg-amber-500/10 dark:text-amber-300">
                Halaman ini akan otomatis beralih ke menu pemindai setelah admin menyetujui perangkat ini.
            </div>

            <button 
                @click="router.reload()" 
                class="mt-6 text-sm font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300 transition"
            >
                Cek Status Sekarang
            </button>
        </div>
    </div>
</template>