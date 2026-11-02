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
        tahun_ajaran_id: selectedTahun.value ? selectedTahun.value : undefined,
        search: searchQuery.value ? searchQuery.value : undefined,
    }, { 
        preserveState: true, 
        replace: true 
    });
}, 300);

watch([selectedTahun, searchQuery], () => {
    handleFilter();
});
</script>

<template>
    <Head title="Buku Induk Alumni" />

    <div class="py-8 px-6 max-w-7xl mx-auto space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
            <div>
                <h1 class="text-2xl font-extrabold text-gray-900 tracking-tight">Buku Induk Alumni</h1>
                <p class="text-sm text-gray-500 mt-1">Arsip resmi rekam jejak siswa yang telah menyelesaikan studi (Lulus).</p>
            </div>
            <div>
                <Link 
                    href="/akademik/riwayat-kelas" 
                    class="inline-flex items-center gap-2 px-4 py-2.5 bg-gray-50 border border-gray-200 hover:bg-gray-100 text-gray-700 font-semibold rounded-xl text-sm transition shadow-sm"
                >
                    &larr; Kelola Riwayat Kelas
                </Link>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="bg-white p-4 rounded-2xl shadow-sm border border-gray-100 flex flex-wrap gap-4 items-center justify-between">
            <div class="flex flex-wrap gap-3 w-full lg:w-auto items-center">
                <!-- Search Input -->
                <div class="relative w-full sm:w-72">
                    <input 
                        type="text" 
                        v-model="searchQuery" 
                        placeholder="Cari nama atau NISN alumni..." 
                        class="w-full pl-10 pr-4 py-2 bg-gray-50/50 border border-gray-200 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600 outline-none transition"
                    />
                    <span class="absolute left-3.5 top-2.5 text-gray-400 text-sm">&#128269;</span>
                </div>

                <!-- Dropdown Tahun Ajaran Kelulusan -->
                <select 
                    v-model="selectedTahun" 
                    class="w-full sm:w-64 px-4 py-2 bg-gray-50/50 border border-gray-200 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600 outline-none transition"
                >
                    <option value="">Semua Tahun Kelulusan</option>
                    <option v-for="t in tahunAjaranList" :key="t.id" :value="t.id">
                        {{ t.nama }} ({{ t.semester }})
                    </option>
                </select>
            </div>

            <div class="text-xs text-gray-500 font-medium">
                Total Alumni: <span class="font-bold text-gray-800">{{ alumniList?.total || 0 }} Orang</span>
            </div>
        </div>

        <!-- Tabel Alumni -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50/75 border-b border-gray-100 text-xs font-bold text-gray-500 uppercase tracking-wider">
                            <th class="py-4 px-6">Nama Lengkap & NISN</th>
                            <th class="py-4 px-6">Konsentrasi Keahlian</th>
                            <th class="py-4 px-6">Kelas Terakhir</th>
                            <th class="py-4 px-6 text-center">Status Kelulusan</th>
                            <th class="py-4 px-6 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm text-gray-700">
                        <tr v-for="alumni in alumniList?.data" :key="alumni.id" class="hover:bg-gray-50/60 transition-colors">
                            <td class="py-4 px-6">
                                <div class="font-bold text-gray-900">{{ alumni.nama }}</div>
                                <div class="text-xs text-gray-500 font-mono mt-0.5">NISN: {{ alumni.nisn || '-' }}</div>
                            </td>
                            <td class="py-4 px-6 font-medium text-gray-600">
                                {{ alumni.kelas?.konsentrasi_keahlian?.nama || '-' }}
                            </td>
                            <td class="py-4 px-6 font-medium text-gray-600">
                                {{ alumni.kelas?.tingkat }} - {{ alumni.kelas?.nama }}
                            </td>
                            <td class="py-4 px-6 text-center">
                                <span class="px-3 py-1 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    &bull; Lulus Resmi
                                </span>
                            </td>
                            <td class="py-4 px-6 text-center space-x-2">
                                <Link :href="`/akademik/alumni/${alumni.id}`" class="text-indigo-600 hover:text-indigo-800 font-semibold text-xs">
                                    Detail
                                </Link>
                            </td>
                        </tr>
                        <tr v-if="!alumniList?.data || alumniList.data.length === 0">
                            <td colspan="5" class="py-12 text-center text-gray-400 italic">
                                Belum ada data alumni yang terdaftar atau sesuai filter.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div v-if="alumniList?.links && alumniList.data.length > 0" class="p-4 bg-gray-50/50 border-t border-gray-100 flex items-center justify-between">
                <p class="text-xs text-gray-500">
                    Menampilkan <span class="font-semibold">{{ alumniList.from }}</span> sampai <span class="font-semibold">{{ alumniList.to }}</span> dari <span class="font-semibold">{{ alumniList.total }}</span> data
                </p>
                <div class="flex gap-1">
                    <template v-for="(link, index) in alumniList.links" :key="index">
                        <component 
                            :is="link.url ? Link : 'span'"
                            :href="link.url"
                            v-html="link.label"
                            class="px-3 py-1.5 text-xs rounded-lg border font-medium transition"
                            :class="{
                                'bg-indigo-600 text-white border-indigo-600': link.active,
                                'bg-white text-gray-700 hover:bg-gray-100 border-gray-200': link.url && !link.active,
                                'bg-gray-100 text-gray-400 border-gray-200 cursor-not-allowed': !link.url
                            }"
                        />
                    </template>
                </div>
            </div>
        </div>
    </div>
</template>