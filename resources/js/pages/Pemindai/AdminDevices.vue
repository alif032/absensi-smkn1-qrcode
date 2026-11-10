<script setup>
import { Head, Link, router } from '@inertiajs/vue3';

defineProps({
    devices: Object,
});

const formatDate = (dateString) => {
    if (!dateString) return '-';
    return new Date(dateString).toLocaleDateString('id-ID', { 
        day: '2-digit', month: 'short', year: 'numeric', 
        hour: '2-digit', minute: '2-digit', hour12: false 
    });
};

const approveDevice = (id) => {
    router.post(`/manajemen-perangkat/${id}/setujui`);
};

const rejectDevice = (id) => {
    if (confirm('Yakin ingin mencabut/menolak akses perangkat ini?')) {
        router.post(`/manajemen-perangkat/${id}/tolak`);
    }
};

const deleteDevice = (id) => {
    if (confirm('Yakin ingin menghapus perangkat ini dari database? Akses pemindai akan terputus total.')) {
        router.delete(`/manajemen-perangkat/${id}`);
    }
};
</script>

<template>
    <Head title="Manajemen Perangkat Scanner" />

    <div class="p-6 transition-colors duration-200">
        <div class="mb-6 flex items-center justify-between">
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Manajemen Perangkat Pemindai Absensi</h1>
        </div>

        <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-900/5 dark:bg-gray-900 dark:ring-white/10">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">
                <thead class="bg-gray-50 dark:bg-gray-800/50">
                    <tr>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Nama Perangkat</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">ID / Token Browser</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Status</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Waktu Daftar</th>
                        <th class="px-6 py-3.5 text-right text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white dark:divide-gray-800 dark:bg-gray-900">
                    <tr v-for="device in devices?.data" :key="device.id" class="transition-colors hover:bg-gray-50/50 dark:hover:bg-gray-800/50">
                        <td class="px-6 py-4 text-sm font-medium text-gray-900 dark:text-white">{{ device.name }}</td>
                        <td class="px-6 py-4 text-xs font-mono text-gray-500 dark:text-gray-400">
                            {{ device.token ? device.token.substring(0, 16) + '...' : '-' }}
                        </td>
                        <td class="px-6 py-4 text-sm">
                            <span :class="{
                                'px-2.5 py-1 text-xs font-semibold rounded-full': true,
                                'bg-yellow-100 text-yellow-800 dark:bg-yellow-500/20 dark:text-yellow-400': device.status === 'pending',
                                'bg-green-100 text-green-800 dark:bg-green-500/20 dark:text-green-400': device.status === 'approved',
                                'bg-red-100 text-red-800 dark:bg-red-500/20 dark:text-red-400': device.status === 'rejected'
                            }">
                                {{ device.status.toUpperCase() }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-400">{{ formatDate(device.created_at) }}</td>
                        <td class="px-6 py-4 text-right text-sm font-medium space-x-2">
                            <button 
                                v-if="device.status !== 'approved'"
                                @click="approveDevice(device.id)"
                                class="rounded-lg bg-green-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-green-500 transition focus:outline-none focus:ring-2 focus:ring-green-600 cursor-pointer"
                            >
                                Setujui
                            </button>
                            
                            <button 
                                v-if="device.status === 'approved'"
                                @click="rejectDevice(device.id)"
                                class="rounded-lg bg-amber-500 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-amber-400 transition focus:outline-none focus:ring-2 focus:ring-amber-500 cursor-pointer"
                            >
                                Cabut Akses
                            </button>

                            <button 
                                @click="deleteDevice(device.id)"
                                class="rounded-lg bg-red-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-red-500 transition focus:outline-none focus:ring-2 focus:ring-red-600 cursor-pointer"
                            >
                                Hapus
                            </button>
                        </td>
                    </tr>
                    <tr v-if="!devices?.data || devices.data.length === 0">
                        <td colspan="5" class="px-6 py-8 text-center text-sm text-gray-500 dark:text-gray-400">Belum ada perangkat yang mendaftar.</td>
                    </tr>
                </tbody>
            </table>

            <!-- Pagination Bar Perangkat Scanner -->
            <div
                v-if="devices?.links && devices.data.length > 0"
                class="flex flex-col items-center justify-between gap-3 border-t border-gray-200 bg-gray-50/70 px-6 py-4 dark:border-gray-800 dark:bg-gray-900/50 sm:flex-row"
            >
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    Menampilkan
                    <span class="font-semibold text-gray-700 dark:text-gray-200">{{ devices.from || 0 }}</span>
                    sampai
                    <span class="font-semibold text-gray-700 dark:text-gray-200">{{ devices.to || 0 }}</span>
                    dari
                    <span class="font-semibold text-gray-700 dark:text-gray-200">{{ devices.total || 0 }}</span>
                    perangkat
                </p>

                <div class="flex flex-wrap justify-center gap-1">
                    <template v-for="(link, index) in devices.links" :key="index">
                        <component
                            :is="link.url ? Link : 'span'"
                            :href="link.url || undefined"
                            v-html="link.label"
                            preserve-scroll
                            class="rounded-lg border px-3 py-1.5 text-xs font-medium transition"
                            :class="{
                                'border-indigo-600 bg-indigo-600 text-white': link.active,
                                'border-gray-200 bg-white text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700':
                                    link.url && !link.active,
                                'cursor-not-allowed border-gray-200 bg-gray-100 text-gray-400 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-600':
                                    !link.url,
                            }"
                        />
                    </template>
                </div>
            </div>
        </div>
    </div>
</template>