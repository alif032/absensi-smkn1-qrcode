
<script setup lang="ts">
import { ref, watch } from 'vue'
import { Head, Link, useForm, router } from '@inertiajs/vue3'

interface Siswa {
    id: number
    nama: string
    nisn: string
}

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
    links?: {
        url: string | null
        label: string
        active: boolean
    }[]
    current_page?: number
    last_page?: number
    from?: number | null
    to?: number | null
    total?: number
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

// Filter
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

    router.get('/absensi', query, {
        preserveState: true,
        replace: true
    })
}

// Export Excel
const modalExport = ref(false)

const exportForm = ref({
    start_date: new Date().toLocaleDateString('en-CA'),
    end_date: new Date().toLocaleDateString('en-CA')
})

const submitExport = () => {
    const params = new URLSearchParams({
        start_date: exportForm.value.start_date,
        end_date: exportForm.value.end_date
    })

    window.location.href = `/absensi/export-excel?${params.toString()}`
    modalExport.value = false
}

// Edit Status
const modalEdit = ref(false)
const selectedSiswaNama = ref('')
const canPulangAwal = ref(false)

const formStatus = useForm({
    siswa_id: null as number | null,
    status: 'hadir' as 'hadir' | 'terlambat' | 'izin' | 'sakit' | 'alpa',
    alasan: '',
    pulang_awal: false,
})

const openModalEdit = (row: AbsensiItem) => {
    formStatus.clearErrors()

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
    formStatus.post('/absensi/perbarui-status', {
        preserveScroll: true,
        onSuccess: () => {
            modalEdit.value = false
            formStatus.reset()
        }
    })
}

// Format waktu
const formatWaktu = (datetime?: string | null) => {
    if (!datetime) return '-'

    const date = new Date(datetime)

    if (isNaN(date.getTime())) return '-'

    return date.toLocaleTimeString('id-ID', {
        hour: '2-digit',
        minute: '2-digit'
    })
}

// Status badge
const getStatusBadgeClass = (status?: string | null) => {
    switch (status) {
        case 'hadir':
            return 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-800'

        case 'terlambat':
            return 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-900/30 dark:text-amber-400 dark:border-amber-800'

        case 'izin':
            return 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-800'

        case 'sakit':
            return 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-900/30 dark:text-purple-400 dark:border-purple-800'

        case 'alpa':
            return 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-900/30 dark:text-rose-400 dark:border-rose-800'

        default:
            return 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700'
    }
}

const getStatusLabel = (status?: string | null) => {
    if (!status) return 'Belum Absen'
    return status.charAt(0).toUpperCase() + status.slice(1)
}
</script>

<template>
    <Head title="Kelola Absensi" />

    <div class="min-h-screen space-y-6 bg-slate-50 p-4 transition-colors duration-200 dark:bg-slate-950 sm:p-6">

        <!-- HEADER -->
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                    Kelola Presensi Siswa
                </h1>

                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    Monitoring seluruh catatan presensi dan ubah status jika diperlukan.
                </p>
            </div>

            <button
                type="button"
                @click="modalExport = true"
                class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 dark:focus:ring-offset-slate-950"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m-8 7h10a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v13a2 2 0 002 2z" />
                </svg>
                Ekspor Excel
            </button>
        </div>

        <!-- FILTER -->
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm transition-colors dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center">

                <div class="relative flex-1">
                    <svg xmlns="http://www.w3.org/2000/svg" class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35" />
                    </svg>

                    <input
                        v-model="search"
                        @keyup.enter="handleFilter"
                        type="text"
                        placeholder="Cari NISN atau Nama..."
                        class="w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-3 text-sm text-slate-900 placeholder:text-slate-400 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:placeholder:text-slate-500"
                    />
                </div>

                <select
                    v-if="kelases && kelases.length > 0"
                    v-model="selectedKelas"
                    @change="handleFilter"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-indigo-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                >
                    <option value="">Semua Kelas ({{ kelases.length }})</option>
                    <option v-for="k in kelases" :key="k.id" :value="String(k.id)">
                        {{ k.nama }}
                    </option>
                </select>

                <select
                    v-model="selectedStatus"
                    @change="handleFilter"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-indigo-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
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
                    class="rounded-lg bg-slate-800 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-700 dark:bg-indigo-600 dark:hover:bg-indigo-500"
                >
                    Filter
                </button>
            </div>
        </div>

        <!-- TABLE -->
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm transition-colors dark:border-slate-800 dark:bg-slate-900">

            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                <div>
                    <h2 class="font-semibold text-slate-900 dark:text-white">
                        Data Presensi
                    </h2>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                        Daftar presensi seluruh siswa
                    </p>
                </div>

                <span class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    Total: {{ absensiList?.total ?? absensiList?.data?.length ?? 0 }} Siswa
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[850px] text-left text-sm">

                    <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wider text-slate-500 dark:border-slate-800 dark:bg-slate-800/70 dark:text-slate-400">
                        <tr>
                            <th class="px-6 py-4 font-semibold">Siswa</th>
                            <th class="px-6 py-4 font-semibold">Waktu Masuk</th>
                            <th class="px-6 py-4 font-semibold">Waktu Pulang</th>
                            <th class="px-6 py-4 font-semibold">Keterlambatan</th>
                            <th class="px-6 py-4 font-semibold">Status</th>
                            <th class="px-6 py-4 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">

                        <tr
                            v-for="row in absensiList?.data"
                            :key="row.id"
                            class="transition hover:bg-slate-50 dark:hover:bg-slate-800/50"
                        >
                            <td class="px-6 py-4">
                                <div class="font-semibold text-slate-900 dark:text-slate-100">
                                    {{ row.nama || row.siswa?.nama || '-' }}
                                </div>

                                <div class="mt-1 text-xs text-slate-400 dark:text-slate-500">
                                    NISN: {{ row.nisn || row.siswa?.nisn || '-' }}
                                </div>
                            </td>

                            <td class="px-6 py-4 font-mono text-xs font-medium text-slate-700 dark:text-slate-300">
                                {{ formatWaktu(row.absensi_hari_ini?.waktu_masuk || row.waktu_masuk) }}
                            </td>

                            <td class="px-6 py-4 font-mono text-xs font-medium text-slate-700 dark:text-slate-300">
                                {{ formatWaktu(row.absensi_hari_ini?.waktu_pulang || row.waktu_pulang) }}
                            </td>

                            <td class="px-6 py-4 text-xs font-semibold text-amber-600 dark:text-amber-400">
                                {{
                                    (row.absensi_hari_ini?.menit_terlambat || row.menit_terlambat || 0) > 0
                                    ? `${row.absensi_hari_ini?.menit_terlambat || row.menit_terlambat} Menit`
                                    : '-'
                                }}
                            </td>

                            <td class="px-6 py-4">
                                <span
                                    :class="getStatusBadgeClass(row.absensi_hari_ini?.status || row.status)"
                                    class="inline-flex rounded-full border px-3 py-1 text-xs font-semibold"
                                >
                                    {{ getStatusLabel(row.absensi_hari_ini?.status || row.status) }}
                                </span>
                            </td>

                            <td class="px-6 py-4 text-right">
                                <button
                                    type="button"
                                    @click="openModalEdit(row)"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-indigo-200 px-3 py-2 text-xs font-semibold text-indigo-600 transition hover:bg-indigo-50 dark:border-indigo-800 dark:text-indigo-400 dark:hover:bg-indigo-900/30"
                                >
                                    Ubah Status
                                </button>
                            </td>
                        </tr>

                        <tr v-if="!absensiList?.data?.length">
                            <td colspan="6" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center gap-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 text-slate-300 dark:text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l4.414 4.414A1 1 0 0118 8.414V19a2 2 0 01-2 2z" />
                                    </svg>

                                    <p class="text-sm font-medium text-slate-500 dark:text-slate-400">
                                        Data presensi tidak ditemukan.
                                    </p>
                                </div>
                            </td>
                        </tr>

                    </tbody>
                </table>
            </div>

            <!-- PAGINATION BAR KELOLA PRESENSI -->
            <div
                v-if="absensiList?.links && absensiList.data.length > 0"
                class="flex flex-col items-center justify-between gap-3 border-t border-slate-200 bg-slate-50/70 px-5 py-4 dark:border-slate-800 dark:bg-slate-900/50 sm:flex-row"
            >
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Menampilkan
                    <span class="font-semibold text-slate-700 dark:text-slate-200">{{ absensiList.from || 0 }}</span>
                    sampai
                    <span class="font-semibold text-slate-700 dark:text-slate-200">{{ absensiList.to || 0 }}</span>
                    dari
                    <span class="font-semibold text-slate-700 dark:text-slate-200">{{ absensiList.total || 0 }}</span>
                    data presensi siswa
                </p>

                <div class="flex flex-wrap justify-center gap-1">
                    <template v-for="(link, index) in absensiList.links" :key="index">
                        <component
                            :is="link.url ? Link : 'span'"
                            :href="link.url || undefined"
                            v-html="link.label"
                            preserve-scroll
                            preserve-state
                            class="rounded-lg border px-3 py-1.5 text-xs font-medium transition"
                            :class="{
                                'border-indigo-600 bg-indigo-600 text-white shadow-xs': link.active,
                                'border-slate-200 bg-white text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700':
                                    link.url && !link.active,
                                'cursor-not-allowed border-slate-200 bg-slate-100 text-slate-400 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-600':
                                    !link.url,
                            }"
                        />
                    </template>
                </div>
            </div>
        </div>

        <!-- MODAL EXPORT -->
        <div
            v-if="modalExport"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm"
            @click.self="modalExport = false"
        >
            <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl dark:border-slate-700 dark:bg-slate-900">

                <div class="mb-5 flex items-start justify-between">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">
                            Ekspor Rekap Presensi
                        </h3>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            Pilih rentang tanggal data yang ingin diunduh.
                        </p>
                    </div>

                    <button
                        type="button"
                        @click="modalExport = false"
                        class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-white"
                    >
                        ✕
                    </button>
                </div>

                <form @submit.prevent="submitExport" class="space-y-4">

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">
                            Tanggal Mulai
                        </label>
                        <input
                            v-model="exportForm.start_date"
                            type="date"
                            required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        />
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">
                            Tanggal Selesai
                        </label>
                        <input
                            v-model="exportForm.end_date"
                            type="date"
                            required
                            :min="exportForm.start_date"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        />
                    </div>

                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-4 dark:border-slate-800">
                        <button
                            type="button"
                            @click="modalExport = false"
                            class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                        >
                            Batal
                        </button>

                        <button
                            type="submit"
                            class="rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700"
                        >
                            Unduh Excel
                        </button>
                    </div>

                </form>
            </div>
        </div>

        <!-- MODAL EDIT STATUS -->
        <div
            v-if="modalEdit"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm"
            @click.self="modalEdit = false"
        >
            <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl dark:border-slate-700 dark:bg-slate-900">

                <div class="mb-5 flex items-start justify-between">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">
                            Ubah Status Presensi
                        </h3>

                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            Siswa:
                            <span class="font-semibold text-slate-800 dark:text-slate-200">
                                {{ selectedSiswaNama }}
                            </span>
                        </p>
                    </div>

                    <button
                        type="button"
                        @click="modalEdit = false"
                        class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-white"
                    >
                        ✕
                    </button>
                </div>

                <form @submit.prevent="submitStatus" class="space-y-4">

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">
                            Status Absen
                        </label>

                        <select
                            v-model="formStatus.status"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        >
                            <option value="hadir">Hadir</option>
                            <option value="terlambat">Terlambat</option>
                            <option value="izin">Izin</option>
                            <option value="sakit">Sakit</option>
                            <option value="alpa">Alpa</option>
                        </select>

                        <span v-if="formStatus.errors.status" class="mt-1 block text-xs text-rose-500">
                            {{ formStatus.errors.status }}
                        </span>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">
                            Catatan / Alasan
                        </label>

                        <textarea
                            v-model="formStatus.alasan"
                            rows="3"
                            placeholder="Masukkan alasan jika izin/sakit/perubahan..."
                            class="w-full resize-none rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:placeholder:text-slate-500"
                        ></textarea>

                        <span v-if="formStatus.errors.alasan" class="mt-1 block text-xs text-rose-500">
                            {{ formStatus.errors.alasan }}
                        </span>
                    </div>

                    <!-- PULANG AWAL -->
                    <div
                        v-if="canPulangAwal"
                        class="rounded-xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-800 dark:bg-amber-900/20"
                    >
                        <label class="flex cursor-pointer items-start gap-3">

                            <input
                                v-model="formStatus.pulang_awal"
                                type="checkbox"
                                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-800"
                            />

                            <span class="text-xs leading-relaxed text-slate-700 dark:text-slate-300">
                                <strong class="mb-1 block font-semibold text-slate-900 dark:text-amber-300">
                                    Izin Pulang Lebih Awal (Sakit di Sekolah / Lomba)
                                </strong>

                                Catat jam pulang siswa sekarang agar tidak ditandai bolos oleh evaluasi otomatis malam hari.
                            </span>

                        </label>
                    </div>

                    <!-- BUTTON -->
                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-4 dark:border-slate-800">

                        <button
                            type="button"
                            @click="modalEdit = false"
                            class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                        >
                            Batal
                        </button>

                        <button
                            type="submit"
                            :disabled="formStatus.processing"
                            class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {{ formStatus.processing ? 'Menyimpan...' : 'Simpan Status' }}
                        </button>

                    </div>

                </form>
            </div>
        </div>

    </div>
</template>
