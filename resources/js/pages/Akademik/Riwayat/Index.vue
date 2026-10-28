<script setup>
import { ref } from 'vue';
import { useForm, router, Head } from '@inertiajs/vue3';

const props = defineProps({
    tahunAjaranList: Array,
    tahunAktif: Object,
    kelasList: Array,
    riwayatList: Object,
});

const filterForm = ref({
    tahun_ajaran_id: props.tahunAktif?.id || '',
    kelas_id: '',
});

const applyFilter = () => {
    router.get('/akademik/riwayat-kelas', filterForm.value, {
        preserveState: true,
        replace: true,
    });
};
</script>

<template>
    <Head title="Riwayat Kelas Siswa" />

    <div class="p-6 max-w-7xl mx-auto space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Riwayat Kelas Siswa</h1>
            <p class="text-sm text-gray-500">Pantau rekam jejak perpindahan dan kenaikan kelas siswa per tahun ajaran</p>
        </div>

        <!-- Filter Bar -->
        <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-200 grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Tahun Ajaran</label>
                <select v-model="filterForm.tahun_ajaran_id" @change="applyFilter" class="w-full px-3 py-2 border rounded-lg text-sm">
                    <option value="">Semua Tahun Ajaran</option>
                    <option v-for="t in tahunAjaranList" :key="t.id" :value="t.id">
                        {{ t.nama }} ({{ t.semester }})
                    </option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Kelas</label>
                <select v-model="filterForm.kelas_id" @change="applyFilter" class="w-full px-3 py-2 border rounded-lg text-sm">
                    <option value="">Semua Kelas</option>
                    <option v-for="k in kelasList" :key="k.id" :value="k.id">
                        {{ k.tingkat }} - {{ k.nama }}
                    </option>
                </select>
            </div>
        </div>

        <!-- Tabel Riwayat -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-xs font-semibold text-gray-600 uppercase">
                        <th class="py-3 px-4">Nama Siswa</th>
                        <th class="py-3 px-4">NISN</th>
                        <th class="py-3 px-4">Kelas</th>
                        <th class="py-3 px-4">Tahun Ajaran</th>
                        <th class="py-3 px-4">Status Semester</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-sm">
                    <tr v-for="item in riwayatList.data" :key="item.id" class="hover:bg-gray-50/50">
                        <td class="py-3 px-4 font-medium text-gray-800">{{ item.siswa?.nama || '-' }}</td>
                        <td class="py-3 px-4 font-mono text-gray-600">{{ item.siswa?.nisn || '-' }}</td>
                        <td class="py-3 px-4 text-gray-700">{{ item.kelas?.tingkat }} - {{ item.kelas?.nama }}</td>
                        <td class="py-3 px-4 text-gray-600">{{ item.tahun_ajaran?.nama }} ({{ item.tahun_ajaran?.semester }})</td>
                        <td class="py-3 px-4">
                            <span class="px-2.5 py-0.5 text-xs font-medium rounded-full bg-emerald-100 text-emerald-800 uppercase">
                                {{ item.status_semester }}
                            </span>
                        </td>
                    </tr>
                    <tr v-if="riwayatList.data.length === 0">
                        <td colspan="5" class="py-6 text-center text-gray-500">Tidak ada data riwayat kelas ditemukan.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>