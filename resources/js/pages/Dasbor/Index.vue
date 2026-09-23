<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import { computed } from 'vue'

interface Kelas {
    id: number
    tingkat?: string
    nama: string 
}

interface Jurusan {
    id: number
    kode: string 
    nama: string
}

interface Siswa {
    id: number
    nama: string
    nisn?: string
    kelas?: Kelas
    jurusan?: Jurusan
}

interface LogAbsensi {
    id: number
    waktu_masuk?: string | null
    waktu_pulang?: string | null
    status: 'hadir' | 'terlambat' | 'izin' | 'sakit' | 'alpa'
    siswa?: Siswa
}

interface Statistik {
    total_masuk?: number
    hadir_tepat_waktu?: number
    terlambat?: number
    izin?: number
    sakit?: number
    alpa?: number
    sudah_pulang?: number
    belum_pulang?: number
}

const props = defineProps<{
    statistik?: Statistik
    logTerbaru?: LogAbsensi[]
    isIctAdmin?: boolean
}>()

const totalMasuk = computed(() => props.statistik?.total_masuk || 0)

const calculatePct = (val?: number) => {
    if (!totalMasuk.value) return 0
    return Math.round(((val || 0) / totalMasuk.value) * 100)
}

const tepatWaktuPct = computed(() => calculatePct(props.statistik?.hadir_tepat_waktu))
const terlambatPct = computed(() => calculatePct(props.statistik?.terlambat))
const izinPct = computed(() => calculatePct(props.statistik?.izin))
const sakitPct = computed(() => calculatePct(props.statistik?.sakit))
const alpaPct = computed(() => calculatePct(props.statistik?.alpa))

const formatWaktu = (datetime?: string | null) => {
    if (!datetime) return '-'
    const date = new Date(datetime)
    if (isNaN(date.getTime())) return datetime
    return date.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
}

const formatTanggal = (datetime?: string | null) => {
    if (!datetime) return '-'
    const date = new Date(datetime)
    if (isNaN(date.getTime())) return ''
    return date.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' })
}
</script>

<template>
    <Head :title="isIctAdmin ? 'Dasbor Utama ICT' : 'Dasbor Monitoring'" />

    <div class="space-y-6 pb-8">
        <!-- Page Header -->
        <div class="flex flex-col justify-between gap-4 rounded-2xl bg-gradient-to-r from-indigo-900 via-indigo-800 to-slate-900 p-6 text-white shadow-lg sm:flex-row sm:items-center">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">{{ isIctAdmin ? 'Dasbor Utama ICT' : 'Dasbor Monitoring' }}</h1>
                <p class="mt-1 text-sm text-indigo-200">Sistem Monitoring Presensi Siswa Berbasis Barcode secara Real-time.</p>
            </div>
            <div class="flex items-center gap-3">
                <Link href="/absensi" class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-4 py-2.5 text-xs font-semibold text-white backdrop-blur-md transition hover:bg-white/20">
                    <span>Kelola Presensi</span>
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </Link>
            </div>
        </div>

        <!-- Metric Cards Grid -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <!-- Total Masuk -->
            <div class="relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition-all hover:shadow-md">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Masuk</span>
                    <div class="rounded-xl bg-indigo-50 p-2.5 text-indigo-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    </div>
                </div>
                <div class="mt-4 flex items-baseline gap-2">
                    <span class="text-3xl font-extrabold tracking-tight text-slate-900">{{ statistik?.total_masuk ?? 0 }}</span>
                    <span class="text-xs font-medium text-slate-500">Siswa</span>
                </div>
            </div>

            <!-- Tepat Waktu -->
            <div class="relative overflow-hidden rounded-2xl border border-emerald-100 bg-white p-5 shadow-sm transition-all hover:shadow-md">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-emerald-600">Tepat Waktu</span>
                    <div class="rounded-xl bg-emerald-50 p-2.5 text-emerald-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                </div>
                <div class="mt-4 flex items-baseline gap-2">
                    <span class="text-3xl font-extrabold tracking-tight text-emerald-700">{{ statistik?.hadir_tepat_waktu ?? 0 }}</span>
                    <span class="text-xs font-semibold text-emerald-600">({{ tepatWaktuPct }}%)</span>
                </div>
            </div>

            <!-- Terlambat -->
            <div class="relative overflow-hidden rounded-2xl border border-amber-100 bg-white p-5 shadow-sm transition-all hover:shadow-md">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-amber-600">Terlambat</span>
                    <div class="rounded-xl bg-amber-50 p-2.5 text-amber-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                </div>
                <div class="mt-4 flex items-baseline gap-2">
                    <span class="text-3xl font-extrabold tracking-tight text-amber-700">{{ statistik?.terlambat ?? 0 }}</span>
                    <span class="text-xs font-semibold text-amber-600">({{ terlambatPct }}%)</span>
                </div>
            </div>

            <!-- Izin -->
            <div class="relative overflow-hidden rounded-2xl border border-blue-100 bg-white p-5 shadow-sm transition-all hover:shadow-md">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-blue-600">Izin</span>
                    <div class="rounded-xl bg-blue-50 p-2.5 text-blue-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                </div>
                <div class="mt-4 flex items-baseline gap-2">
                    <span class="text-3xl font-extrabold tracking-tight text-blue-700">{{ statistik?.izin ?? 0 }}</span>
                    <span class="text-xs font-semibold text-blue-600">({{ izinPct }}%)</span>
                </div>
            </div>

            <!-- Sakit -->
            <div class="relative overflow-hidden rounded-2xl border border-purple-100 bg-white p-5 shadow-sm transition-all hover:shadow-md">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-purple-600">Sakit</span>
                    <div class="rounded-xl bg-purple-50 p-2.5 text-purple-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/></svg>
                    </div>
                </div>
                <div class="mt-4 flex items-baseline gap-2">
                    <span class="text-3xl font-extrabold tracking-tight text-purple-700">{{ statistik?.sakit ?? 0 }}</span>
                    <span class="text-xs font-semibold text-purple-600">({{ sakitPct }}%)</span>
                </div>
            </div>

            <!-- Alpa -->
            <div class="relative overflow-hidden rounded-2xl border border-rose-100 bg-white p-5 shadow-sm transition-all hover:shadow-md">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-rose-600">Alpa</span>
                    <div class="rounded-xl bg-rose-50 p-2.5 text-rose-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                </div>
                <div class="mt-4 flex items-baseline gap-2">
                    <span class="text-3xl font-extrabold tracking-tight text-rose-700">{{ statistik?.alpa ?? 0 }}</span>
                    <span class="text-xs font-semibold text-rose-600">({{ alpaPct }}%)</span>
                </div>
            </div>

            <!-- Sudah Pulang -->
            <div class="relative overflow-hidden rounded-2xl border border-sky-100 bg-white p-5 shadow-sm transition-all hover:shadow-md">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-sky-600">Sudah Pulang</span>
                    <div class="rounded-xl bg-sky-50 p-2.5 text-sky-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    </div>
                </div>
                <div class="mt-4 flex items-baseline gap-2">
                    <span class="text-3xl font-extrabold tracking-tight text-sky-700">{{ statistik?.sudah_pulang ?? 0 }}</span>
                    <span class="text-xs font-medium text-slate-500">Siswa</span>
                </div>
            </div>

            <!-- Belum Pulang -->
            <div class="relative overflow-hidden rounded-2xl border border-orange-100 bg-white p-5 shadow-sm transition-all hover:shadow-md">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-orange-600">Belum Pulang</span>
                    <div class="rounded-xl bg-orange-50 p-2.5 text-orange-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                </div>
                <div class="mt-4 flex items-baseline gap-2">
                    <span class="text-3xl font-extrabold tracking-tight text-orange-700">{{ statistik?.belum_pulang ?? 0 }}</span>
                    <span class="text-xs font-medium text-slate-500">Siswa</span>
                </div>
            </div>
        </div>

        <!-- Activity Table Card -->
        <div class="rounded-2xl border border-slate-200/80 bg-white shadow-sm overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 class="font-bold text-slate-800">Log Presensi Terbaru Hari Ini</h3>
                <Link href="/absensi" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 transition">Lihat Semua →</Link>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="bg-slate-50/70 text-xs uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-6 py-3">Tanggal / Waktu Masuk</th>
                            <th class="px-6 py-3">Waktu Pulang</th>
                            <th class="px-6 py-3">NISN</th>
                            <th class="px-6 py-3">Nama Siswa</th>
                            <th class="px-6 py-3">Kelas & Jurusan</th>
                            <th class="px-6 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="log in logTerbaru" :key="log.id" class="hover:bg-slate-50/50 transition">
                            <!-- Tanggal & Waktu Masuk -->
                            <td class="px-6 py-4">
                                <div class="font-mono text-xs font-semibold text-slate-700">
                                    {{ formatWaktu(log.waktu_masuk) }}
                                </div>
                                <div class="text-[11px] text-slate-400">
                                    {{ formatTanggal(log.waktu_masuk) }}
                                </div>
                            </td>
                            <!-- Waktu Pulang -->
                            <td class="px-6 py-4">
                                <div v-if="log.waktu_pulang">
                                    <div class="font-mono text-xs font-semibold text-sky-700">
                                        {{ formatWaktu(log.waktu_pulang) }}
                                    </div>
                                    <div class="text-[11px] text-slate-400">
                                        {{ formatTanggal(log.waktu_pulang) }}
                                    </div>
                                </div>
                                <span v-else class="inline-flex items-center rounded-md bg-orange-50 px-2 py-1 text-[11px] font-medium text-orange-600 ring-1 ring-inset ring-orange-500/10">
                                    Belum Pulang
                                </span>
                            </td>
                            <td class="px-6 py-4 font-mono text-xs text-slate-500">
                                {{ log.siswa?.nisn || '-' }}
                            </td>
                            <td class="px-6 py-4 font-medium text-slate-900">
                                {{ log.siswa?.nama || '-' }}
                            </td>
                            <td class="px-6 py-4 text-slate-500">
                                <template v-if="log.siswa?.kelas || log.siswa?.jurusan">
                                    <span class="font-medium text-slate-700">{{ log.siswa?.kelas?.nama || '-' }}</span>
                                    <span class="mx-1.5 text-slate-300">•</span>
                                    <span class="text-slate-500">{{ log.siswa?.jurusan?.kode || '-' }}</span>
                                </template>
                                <template v-else>-</template>
                            </td>
                            <td class="px-6 py-4">
                                <span 
                                    :class="{
                                        'bg-emerald-50 text-emerald-700 border-emerald-200': log.status === 'hadir',
                                        'bg-amber-50 text-amber-700 border-amber-200': log.status === 'terlambat',
                                        'bg-blue-50 text-blue-700 border-blue-200': log.status === 'izin',
                                        'bg-purple-50 text-purple-700 border-purple-200': log.status === 'sakit',
                                        'bg-rose-50 text-rose-700 border-rose-200': log.status === 'alpa'
                                    }"
                                    class="inline-flex rounded-full border px-3 py-1 text-xs font-semibold capitalize shadow-2xs"
                                >
                                    {{ log.status }}
                                </span>
                            </td>
                        </tr>
                        <tr v-if="!logTerbaru?.length">
                            <td colspan="6" class="px-6 py-12 text-center text-slate-400">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <svg class="h-8 w-8 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <p class="text-sm font-medium">Belum ada aktivitas presensi terdeteksi hari ini.</p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>