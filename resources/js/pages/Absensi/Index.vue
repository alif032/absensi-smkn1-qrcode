<script setup lang="ts">
import { ref, watch } from 'vue'
import { Head, useForm, router } from '@inertiajs/vue3'

interface Siswa {
    id: number
    nama: string
    nisn: string
}

// Perbarui interface AbsensiItem agar mengenali properti tambahan & relasi baru
interface AbsensiItem {
    id?: number
    siswa_id?: number
    nama?: string                
    nisn?: string                
    siswa?: Siswa
    waktu_masuk?: string | null
    waktu_pulang?: string | null
    menit_terlambat?: number
    status?: 'hadir' | 'terlambat' | 'izin' | 'sakit' | 'alpa' | null
    alasan?: string | null
    absensi_hari_ini?: {         
        id?: number
        waktu_masuk?: string | null
        waktu_pulang?: string | null
        menit_terlambat?: number
        status?: 'hadir' | 'terlambat' | 'izin' | 'sakit' | 'alpa' | null
        alasan?: string | null
    } | null
}

interface PaginatedAbsensi {
    data: AbsensiItem[]
    links?: any[]
    current_page?: number
    last_page?: number
}

interface Filters {
    search?: string
    status?: string
    kelas_id?: string
}

interface KelasOption {
    id: number
    nama: string
    tingkat: string
}

const props = defineProps<{
    absensiList?: PaginatedAbsensi
    kelases?: KelasOption[]
    filters?: Filters
}>()

// Sync local filter states dengan props dari Controller
const search = ref(props.filters?.search || '')
const selectedStatus = ref(props.filters?.status || '')
const selectedKelas = ref(props.filters?.kelas_id || '')

watch(() => props.filters, (newFilters) => {
    search.value = newFilters?.search || ''
    selectedStatus.value = newFilters?.status || ''
    selectedKelas.value = newFilters?.kelas_id || ''
}, { deep: true })

const handleFilter = () => {
    const query: Record<string, string> = {}
    if (search.value.trim()) query.search = search.value.trim()
    if (selectedStatus.value) query.status = selectedStatus.value
    if (selectedKelas.value) query.kelas_id = selectedKelas.value

    // Menggunakan URL string langsung tanpa Ziggy
    router.get('/absensi', query, { 
        preserveState: true,
        replace: true 
    })
}

// Export Modal & Submit
const modalExport = ref(false)
const exportForm = ref({
    start_date: new Date().toISOString().split('T')[0],
    end_date: new Date().toISOString().split('T')[0]
})

const submitExport = () => {
    const params = new URLSearchParams({
        start_date: exportForm.value.start_date,
        end_date: exportForm.value.end_date
    })
    
    window.location.href = `/absensi/export-excel?${params.toString()}`
    modalExport.value = false
}

// Edit Status Modal & Form Handling
const modalEdit = ref(false)
const selectedSiswaNama = ref('')
const canPulangAwal = ref(false)
const formStatus = useForm({
    siswa_id: null as number | null,
    status: 'hadir' as 'hadir' | 'terlambat' | 'izin' | 'sakit' | 'alpa',
    alasan: '',
    pulang_awal: false,
})

const openModalEdit = (row: any) => {
    formStatus.clearErrors()
    
    // Karena menggunakan pendekatan Siswa-centric, ID siswa ada di row.id (jika dari model Siswa) atau row.siswa_id
    formStatus.siswa_id = row.id || row.siswa_id || null
    formStatus.status = row.absensi_hari_ini?.status || row.status || 'hadir'
    formStatus.alasan = row.absensi_hari_ini?.alasan || row.alasan || ''
    formStatus.pulang_awal = false

    const waktuMasuk = row.absensi_hari_ini?.waktu_masuk || row.waktu_masuk
    const waktuPulang = row.absensi_hari_ini?.waktu_pulang || row.waktu_pulang
    canPulangAwal.value = Boolean(waktuMasuk && !waktuPulang)
    
    selectedSiswaNama.value = row.nama || row.siswa?.nama || 'Siswa'
    modalEdit.value = true
}

const submitStatus = () => {
    // Menggunakan URL string langsung tanpa Ziggy
    formStatus.post('/absensi/perbarui-status', {
        preserveScroll: true,
        onSuccess: () => { 
            modalEdit.value = false 
            formStatus.reset()
        }
    })
}

const formatWaktu = (datetime?: string | null) => {
    if (!datetime) return '-'
    const date = new Date(datetime)
    if (isNaN(date.getTime())) return '-'
    return date.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
}

const getStatusBadgeClass = (status?: string | null) => {
    switch (status) {
        case 'hadir':
            return 'bg-emerald-50 text-emerald-700 border-emerald-200'
        case 'terlambat':
            return 'bg-amber-50 text-amber-700 border-amber-200'
        case 'izin':
            return 'bg-blue-50 text-blue-700 border-blue-200'
        case 'sakit':
            return 'bg-purple-50 text-purple-700 border-purple-200'
        case 'alpa':
            return 'bg-rose-50 text-rose-700 border-rose-200'
        default:
            return 'bg-slate-100 text-slate-600 border-slate-200'
    }
}
</script>

<template>
    <Head title="Kelola Absensi" />

    <div class="space-y-6">
        <!-- Page Header -->
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Kelola Presensi Siswa</h1>
                <p class="mt-1 text-sm text-slate-500">Monitoring seluruh catatan presensi dan ubah status jika diperlukan.</p>
            </div>
            <button 
                type="button"
                @click="modalExport = true" 
                class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 transition shadow-sm"
            >
                Ekspor Excel
            </button>
        </div>

        <!-- Filter Bar -->
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex flex-1 flex-wrap items-center gap-3">
                <input 
                    v-model="search" 
                    @keyup.enter="handleFilter" 
                    type="text" 
                    placeholder="Cari NISN atau Nama..." 
                    class="w-full sm:w-64 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                />
                <select 
                    v-if="kelases && kelases.length > 0"
                    v-model="selectedKelas" 
                    @change="handleFilter" 
                    class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                >
                    <option value="">Semua Kelas ({{ kelases.length }})</option>
                    <option v-for="k in kelases" :key="k.id" :value="String(k.id)">
                        {{ k.nama }}
                    </option>
                </select>
                <select 
                    v-model="selectedStatus" 
                    @change="handleFilter" 
                    class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                >
                    <option value="">Semua Status</option>
                    <option value="belum_absen">Belum Absen</option>
                    <option value="hadir">Hadir</option>
                    <option value="terlambat">Terlambat</option>
                    <option value="izin">Izin</option>
                    <option value="sakit">Sakit</option>
                    <option value="alpa">Alpa</option>
                </select>
                <button 
                    type="button"
                    @click="handleFilter" 
                    class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700 transition"
                >
                    Filter
                </button>
            </div>
        </div>

        <!-- Data Table -->
        <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-3">Siswa</th>
                            <th class="px-6 py-3">Waktu Masuk</th>
                            <th class="px-6 py-3">Waktu Pulang</th>
                            <th class="px-6 py-3">Keterlambatan</th>
                            <th class="px-6 py-3">Status</th>
                            <th class="px-6 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="row in absensiList?.data" :key="row.id" class="hover:bg-slate-50/50">
                            <td class="px-6 py-4">
                                <div class="font-medium text-slate-900">{{ row.nama || row.siswa?.nama || '-' }}</div>
                                <div class="text-xs text-slate-400">NISN: {{ row.nisn || row.siswa?.nisn || '-' }}</div>
                            </td>
                            <td class="px-6 py-4 font-mono text-xs font-semibold text-slate-700">
                                {{ formatWaktu(row.absensi_hari_ini?.waktu_masuk || row.waktu_masuk) }}
                            </td>
                            <td class="px-6 py-4 font-mono text-xs font-semibold text-slate-700">
                                {{ formatWaktu(row.absensi_hari_ini?.waktu_pulang || row.waktu_pulang) }}
                            </td>
                            <td class="px-6 py-4 text-xs font-semibold text-amber-600">
                                {{ (row.absensi_hari_ini?.menit_terlambat || row.menit_terlambat || 0) > 0 ? `${row.absensi_hari_ini?.menit_terlambat || row.menit_terlambat} Menit` : '-' }}
                            </td>
                            <td class="px-6 py-4">
                                <span :class="getStatusBadgeClass(row.absensi_hari_ini?.status || row.status)" class="rounded-full border px-2.5 py-0.5 text-xs font-semibold capitalize">
                                    {{ row.absensi_hari_ini?.status || row.status || 'Belum Absen' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <button 
                                    type="button"
                                    @click="openModalEdit(row)" 
                                    class="text-xs font-semibold text-indigo-600 hover:text-indigo-900 transition"
                                >
                                    Ubah Status
                                </button>
                            </td>
                        </tr>
                        <tr v-if="!absensiList?.data?.length">
                            <td colspan="6" class="px-6 py-8 text-center text-slate-400">Data presensi tidak ditemukan.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Ekspor Excel -->
        <div v-if="modalExport" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-lg font-bold text-slate-900">Ekspor Rekap Presensi</h3>
                <form @submit.prevent="submitExport" class="mt-4 space-y-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700">Tanggal Mulai</label>
                        <input v-model="exportForm.start_date" type="date" class="mt-1 w-full rounded-lg border border-slate-300 p-2 text-sm focus:outline-none focus:ring-1 focus:ring-indigo-500" required />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700">Tanggal Selesai</label>
                        <input v-model="exportForm.end_date" type="date" class="mt-1 w-full rounded-lg border border-slate-300 p-2 text-sm focus:outline-none focus:ring-1 focus:ring-indigo-500" required />
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalExport = false" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Batal</button>
                        <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Unduh Excel</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit Status Modal -->
        <div v-if="modalEdit" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-lg font-bold text-slate-900">Ubah Status Presensi</h3>
                <p class="text-xs text-slate-500 mt-0.5">Siswa: <span class="font-semibold text-slate-800">{{ selectedSiswaNama }}</span></p>

                <form @submit.prevent="submitStatus" class="mt-4 space-y-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700">Status Absen</label>
                        <select v-model="formStatus.status" class="mt-1 w-full rounded-lg border border-slate-300 p-2 text-sm focus:border-indigo-500 focus:outline-none">
                            <option value="hadir">Hadir</option>
                            <option value="terlambat">Terlambat</option>
                            <option value="izin">Izin</option>
                            <option value="sakit">Sakit</option>
                            <option value="alpa">Alpa</option>
                        </select>
                        <span v-if="formStatus.errors.status" class="text-xs text-rose-500 mt-1 block">{{ formStatus.errors.status }}</span>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700">Catatan / Alasan</label>
                        <textarea v-model="formStatus.alasan" rows="3" class="mt-1 w-full rounded-lg border border-slate-300 p-2 text-sm focus:border-indigo-500 focus:outline-none" placeholder="Masukkan alasan jika izin/sakit/perubahan..."></textarea>
                        <span v-if="formStatus.errors.alasan" class="text-xs text-rose-500 mt-1 block">{{ formStatus.errors.alasan }}</span>
                    </div>

                    <div v-if="canPulangAwal" class="rounded-lg border border-amber-200 bg-amber-50/70 p-3">
                        <label class="flex items-start gap-2.5 cursor-pointer">
                            <input
                                v-model="formStatus.pulang_awal"
                                type="checkbox"
                                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                            />
                            <span class="text-xs text-slate-700 leading-relaxed">
                                <strong class="font-semibold text-slate-900 block">Izin Pulang Lebih Awal (Sakit di Sekolah / Lomba)</strong>
                                Catat jam pulang siswa sekarang agar tidak ditandai bolos oleh evaluasi otomatis malam hari.
                            </span>
                        </label>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalEdit = false" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Batal</button>
                        <button type="submit" :disabled="formStatus.processing" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-50">
                            {{ formStatus.processing ? 'Menyimpan...' : 'Simpan Status' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>