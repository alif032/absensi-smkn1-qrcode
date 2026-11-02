
<script setup>
import { ref, watch } from 'vue';
import { Head, router, Link } from '@inertiajs/vue3';
import debounce from 'lodash/debounce';

const props = defineProps({
    alumniList: Object,
    tahunAjaranList: Array,
    filters: Object,
});

const selectedTahun = ref(props.filters?.tahun_ajaran_id || '');
const searchQuery = ref(props.filters?.search || '');

// Handler Filter
const handleFilter = debounce(() => {
    router.get('/akademik/alumni', {
        tahun_ajaran_id: selectedTahun.value || undefined,
        search: searchQuery.value || undefined,
    }, {
        preserveState: true,
        replace: true,
    });
}, 300);

watch([selectedTahun, searchQuery], () => {
    handleFilter();
});
</script>

<template>
    <Head title="Buku Induk Alumni" />

    <div class="min-h-screen bg-gray-50 px-4 py-6 text-gray-900 transition-colors dark:bg-gray-900 dark:text-gray-100 sm:px-6 sm:py-8">
        <div class="mx-auto max-w-7xl space-y-6">

            <!-- Header -->
            <div class="flex flex-col items-start justify-between gap-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:flex-row sm:items-center sm:p-6">
                <div>
                    <h1 class="text-xl font-extrabold tracking-tight text-gray-900 dark:text-white sm:text-2xl">
                        Buku Induk Alumni
                    </h1>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Arsip resmi rekam jejak siswa yang telah menyelesaikan studi (Lulus).
                    </p>
                </div>

                <div class="w-full sm:w-auto">
                    <Link
                        href="/akademik/riwayat-kelas"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm font-semibold text-gray-700 shadow-sm transition hover:bg-gray-100 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600 sm:w-auto"
                    >
                        ← Kelola Riwayat Kelas
                    </Link>
                </div>
            </div>

            <!-- Filter Bar -->
            <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="flex w-full flex-wrap items-center gap-3 lg:w-auto">

                    <!-- Search Input -->
                    <div class="relative w-full sm:w-72">
                        <span class="absolute left-3.5 top-2.5 text-sm text-gray-400">
                            🔍
                        </span>

                        <input
                            type="text"
                            v-model="searchQuery"
                            placeholder="Cari nama atau NISN alumni..."
                            class="w-full rounded-xl border border-gray-200 bg-gray-50 py-2.5 pl-10 pr-4 text-sm text-gray-800 outline-none transition placeholder:text-gray-400 focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200 dark:placeholder:text-gray-500 dark:focus:bg-gray-900"
                        />
                    </div>

                    <!-- Filter Tahun Ajaran -->
                    <select
                        v-model="selectedTahun"
                        class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-800 outline-none transition focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200 dark:focus:bg-gray-900 sm:w-64"
                    >
                        <option value="">Semua Tahun Kelulusan</option>

                        <option
                            v-for="t in tahunAjaranList"
                            :key="t.id"
                            :value="t.id"
                        >
                            {{ t.nama }} ({{ t.semester }})
                        </option>
                    </select>
                </div>

                <!-- Total Alumni -->
                <div class="text-xs font-medium text-gray-500 dark:text-gray-400">
                    Total Alumni:
                    <span class="font-bold text-gray-800 dark:text-gray-200">
                        {{ alumniList?.total || 0 }} Orang
                    </span>
                </div>
            </div>

            <!-- Tabel Alumni -->
            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr class="border-b border-gray-200 bg-gray-50/80 text-xs font-bold uppercase tracking-wider text-gray-500 dark:border-gray-700 dark:bg-gray-900/60 dark:text-gray-400">
                                <th class="whitespace-nowrap px-6 py-4">
                                    Nama Lengkap & NISN
                                </th>
                                <th class="whitespace-nowrap px-6 py-4">
                                    Konsentrasi Keahlian
                                </th>
                                <th class="whitespace-nowrap px-6 py-4">
                                    Kelas Terakhir
                                </th>
                                <th class="whitespace-nowrap px-6 py-4 text-center">
                                    Status Kelulusan
                                </th>
                                <th class="whitespace-nowrap px-6 py-4 text-center">
                                    Aksi
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100 text-sm text-gray-700 dark:divide-gray-700 dark:text-gray-300">
                            <tr
                                v-for="alumni in alumniList?.data"
                                :key="alumni.id"
                                class="transition-colors hover:bg-gray-50 dark:hover:bg-gray-700/40"
                            >
                                <!-- Nama dan NISN -->
                                <td class="px-6 py-4">
                                    <div class="font-bold text-gray-900 dark:text-white">
                                        {{ alumni.nama }}
                                    </div>

                                    <div class="mt-0.5 font-mono text-xs text-gray-500 dark:text-gray-400">
                                        NISN: {{ alumni.nisn || '-' }}
                                    </div>
                                </td>

                                <!-- Konsentrasi -->
                                <td class="px-6 py-4 font-medium text-gray-600 dark:text-gray-300">
                                    {{ alumni.kelas?.konsentrasi_keahlian?.nama || '-' }}
                                </td>

                                <!-- Kelas Terakhir -->
                                <td class="whitespace-nowrap px-6 py-4 font-medium text-gray-600 dark:text-gray-300">
                                    {{ alumni.kelas?.tingkat }} - {{ alumni.kelas?.nama }}
                                </td>

                                <!-- Status Kelulusan -->
                                <td class="px-6 py-4 text-center">
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-400">
                                        <span>•</span>
                                        Lulus Resmi
                                    </span>
                                </td>

                                <!-- Aksi -->
                                <td class="px-6 py-4 text-center">
                                    <Link
                                        :href="`/akademik/alumni/${alumni.id}`"
                                        class="inline-flex items-center rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100 dark:bg-indigo-500/10 dark:text-indigo-400 dark:hover:bg-indigo-500/20"
                                    >
                                        Detail
                                    </Link>
                                </td>
                            </tr>

                            <!-- Data Kosong -->
                            <tr v-if="!alumniList?.data || alumniList.data.length === 0">
                                <td colspan="5" class="px-6 py-12 text-center">
                                    <div class="flex flex-col items-center gap-2">
                                        <span class="text-3xl">🎓</span>

                                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">
                                            Belum ada data alumni yang terdaftar atau sesuai filter.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div
                    v-if="alumniList?.links && alumniList.data.length > 0"
                    class="flex flex-col items-center justify-between gap-3 border-t border-gray-200 bg-gray-50/50 p-4 dark:border-gray-700 dark:bg-gray-900/40 sm:flex-row"
                >
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Menampilkan
                        <span class="font-semibold text-gray-800 dark:text-gray-200">
                            {{ alumniList.from }}
                        </span>
                        sampai
                        <span class="font-semibold text-gray-800 dark:text-gray-200">
                            {{ alumniList.to }}
                        </span>
                        dari
                        <span class="font-semibold text-gray-800 dark:text-gray-200">
                            {{ alumniList.total }}
                        </span>
                        data
                    </p>

                    <div class="flex flex-wrap justify-center gap-1">
                        <template v-for="(link, index) in alumniList.links" :key="index">
                            <component
                                :is="link.url ? Link : 'span'"
                                :href="link.url"
                                v-html="link.label"
                                class="rounded-lg border px-3 py-1.5 text-xs font-medium transition"
                                :class="{
                                    'border-indigo-600 bg-indigo-600 text-white': link.active,
                                    'border-gray-200 bg-white text-gray-700 hover:bg-gray-100 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700': link.url && !link.active,
                                    'cursor-not-allowed border-gray-200 bg-gray-100 text-gray-400 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-600': !link.url
                                }"
                            />
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
