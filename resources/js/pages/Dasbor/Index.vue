<script setup>
import { computed } from 'vue'
import { Head } from '@inertiajs/vue3'
import { Bar, Line } from 'vue-chartjs'
import {
    Chart as ChartJS,
    Title,
    Tooltip,
    Legend,
    BarElement,
    LineElement,
    PointElement,
    CategoryScale,
    LinearScale,
    Filler,
} from 'chart.js'

ChartJS.register(
    Title,
    Tooltip,
    Legend,
    BarElement,
    LineElement,
    PointElement,
    CategoryScale,
    LinearScale,
    Filler
)

const props = defineProps({
    statistik: {
        type: Object,
        default: () => ({}),
    },
    isIctAdmin: {
        type: Boolean,
        default: false,
    },
    grafikStatusSiswa: {
        type: Array,
        default: () => [],
    },
    grafikAbsensiHarian: {
        type: Array,
        default: () => [],
    },
})

const formatAngka = (value) =>
    Number(value ?? 0).toLocaleString('id-ID')

const tanggalHariIni = new Intl.DateTimeFormat('id-ID', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
}).format(new Date())

// Persentase statistik absensi
const totalAbsensi = computed(() =>
    Number(props.statistik.total_masuk ?? 0)
)

const persentase = (value) => {
    if (!totalAbsensi.value) return '0%'

    return (
        (Number(value ?? 0) / totalAbsensi.value) * 100
    ).toFixed(1) + '%'
}

// Kartu statistik absensi
const kartuStatistik = computed(() => [
    {
        label: 'Total Absensi',
        value: props.statistik.total_masuk,
        description: 'Catatan absensi hari ini',
        icon: '\u{1F465}',
        color: 'blue',
    },
    {
        label: 'Hadir Tepat Waktu',
        value: props.statistik.hadir_tepat_waktu,
        description: `${persentase(props.statistik.hadir_tepat_waktu)} dari total`,
        icon: '\u2713',
        color: 'green',
    },
    {
        label: 'Terlambat',
        value: props.statistik.terlambat,
        description: `${persentase(props.statistik.terlambat)} dari total`,
        icon: '\u25F7',
        color: 'amber',
    },
    {
        label: 'Izin',
        value: props.statistik.izin,
        description: `${persentase(props.statistik.izin)} dari total`,
        icon: '\u2709',
        color: 'sky',
    },
    {
        label: 'Sakit',
        value: props.statistik.sakit,
        description: `${persentase(props.statistik.sakit)} dari total`,
        icon: '+',
        color: 'violet',
    },
    {
        label: 'Alpa',
        value: props.statistik.alpa,
        description: `${persentase(props.statistik.alpa)} dari total`,
        icon: '!',
        color: 'rose',
    },
    {
        label: 'Sudah Pulang',
        value: props.statistik.sudah_pulang,
        description: 'Sudah melakukan absensi pulang',
        icon: '\u2197',
        color: 'teal',
    },
    {
        label: 'Belum Pulang',
        value: props.statistik.belum_pulang,
        description: 'Belum melakukan absensi pulang',
        icon: '\u231B',
        color: 'orange',
    },
])

const colorCard = {
    blue: 'bg-blue-50 text-blue-600 dark:bg-blue-500/20 dark:text-blue-400',
    green: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/20 dark:text-emerald-400',
    amber: 'bg-amber-50 text-amber-600 dark:bg-amber-500/20 dark:text-amber-400',
    sky: 'bg-sky-50 text-sky-600 dark:bg-sky-500/20 dark:text-sky-400',
    violet: 'bg-violet-50 text-violet-600 dark:bg-violet-500/20 dark:text-violet-400',
    rose: 'bg-rose-50 text-rose-600 dark:bg-rose-500/20 dark:text-rose-400',
    teal: 'bg-teal-50 text-teal-600 dark:bg-teal-500/20 dark:text-teal-400',
    orange: 'bg-orange-50 text-orange-600 dark:bg-orange-500/20 dark:text-orange-400',
}

const colorDot = {
    blue: 'bg-blue-500',
    green: 'bg-emerald-500',
    amber: 'bg-amber-500',
    sky: 'bg-sky-500',
    violet: 'bg-violet-500',
    rose: 'bg-rose-500',
    teal: 'bg-teal-500',
    orange: 'bg-orange-500',
}

// Data status tahun ajaran pertama untuk ringkasan
const statusPertama = computed(() =>
    props.grafikStatusSiswa[0] ?? {
        tahun_ajaran: 'Belum ada tahun ajaran',
        aktif: 0,
        pkl: 0,
        pindah: 0,
        mengundurkan_diri: 0,
        keluar: 0,
        total_lulus: 0,
    }
)

// Total siswa tanpa kategori lulus
const totalSiswa = computed(() => {
    const data = statusPertama.value

    return (
        Number(data.aktif ?? 0) +
        Number(data.pkl ?? 0) +
        Number(data.pindah ?? 0) +
        Number(data.mengundurkan_diri ?? 0) +
        Number(data.keluar ?? 0)
    )
})

// Rincian status siswa sesuai controller terbaru
const rincianStatus = computed(() => {
    const data = statusPertama.value

    return [
        {
            label: 'Aktif',
            value: Number(data.aktif ?? 0),
            color: 'bg-blue-500',
        },
        {
            label: 'PKL',
            value: Number(data.pkl ?? 0),
            color: 'bg-cyan-500',
        },
        {
            label: 'Pindah',
            value: Number(data.pindah ?? 0),
            color: 'bg-amber-400',
        },
        {
            label: 'Mengundurkan Diri',
            value: Number(data.mengundurkan_diri ?? 0),
            color: 'bg-orange-400',
        },
        {
            label: 'Keluar / DO',
            value: Number(data.keluar ?? 0),
            color: 'bg-rose-500',
        },
    ]
})

// Grafik status siswa: tanpa kategori Lulus
const statusChartData = computed(() => ({
    labels: props.grafikStatusSiswa.map(
        item => item.tahun_ajaran
    ),

    datasets: [
        {
            label: 'Aktif',
            data: props.grafikStatusSiswa.map(i => Number(i.aktif ?? 0)),
            backgroundColor: '#3B82F6',
            borderRadius: 5,
        },
        {
            label: 'PKL',
            data: props.grafikStatusSiswa.map(i => Number(i.pkl ?? 0)),
            backgroundColor: '#06B6D4',
            borderRadius: 5,
        },
        {
            label: 'Pindah',
            data: props.grafikStatusSiswa.map(i => Number(i.pindah ?? 0)),
            backgroundColor: '#FBBF24',
            borderRadius: 5,
        },
        {
            label: 'Mengundurkan Diri',
            data: props.grafikStatusSiswa.map(i => Number(i.mengundurkan_diri ?? 0)),
            backgroundColor: '#FB923C',
            borderRadius: 5,
        },
        {
            label: 'Keluar / DO',
            data: props.grafikStatusSiswa.map(i => Number(i.keluar ?? 0)),
            backgroundColor: '#F43F5E',
            borderRadius: 5,
        },
    ],
}))

const chartOptionsBase = {
    responsive: true,
    maintainAspectRatio: false,

    interaction: {
        intersect: false,
        mode: 'index',
    },

    plugins: {
        legend: {
            position: 'bottom',
            labels: {
                usePointStyle: true,
                pointStyle: 'circle',
                boxWidth: 7,
                boxHeight: 7,
                padding: 16,
                color: '#64748B',
                font: {
                    size: 10,
                    family: 'Inter, sans-serif',
                },
            },
        },

        tooltip: {
            backgroundColor: '#1E3A5F',
            titleColor: '#FFFFFF',
            bodyColor: '#E2E8F0',
            padding: 12,
            cornerRadius: 10,
        },
    },

    scales: {
        x: {
            grid: {
                display: false,
            },
            border: {
                display: false,
            },
            ticks: {
                color: '#94A3B8',
                font: {
                    size: 10,
                },
            },
        },

        y: {
            beginAtZero: true,
            grid: {
                color: 'rgba(239, 246, 255, 0.6)',
                drawTicks: false,
            },
            border: {
                display: false,
            },
            ticks: {
                precision: 0,
                color: '#94A3B8',
                padding: 9,
                font: {
                    size: 10,
                },
            },
        },
    },
}

const statusChartOptions = {
    ...chartOptionsBase,
    datasets: {
        bar: {
            categoryPercentage: 0.68,
            barPercentage: 0.82,
        },
    },
}

// Grafik tren absensi harian
const attendanceChartData = computed(() => ({
    labels: props.grafikAbsensiHarian.map(item => {
        const date = new Date(`${item.tanggal}T00:00:00`)

        return Number.isNaN(date.getTime())
            ? item.tanggal
            : new Intl.DateTimeFormat('id-ID', {
                day: 'numeric',
                month: 'short',
            }).format(date)
    }),

    datasets: [
        {
            label: 'Hadir',
            data: props.grafikAbsensiHarian.map(i => Number(i.hadir ?? 0)),
            borderColor: '#3B82F6',
            backgroundColor: 'rgba(59,130,246,0.10)',
            fill: true,
            tension: 0.38,
            borderWidth: 2.5,
            pointRadius: 3,
            pointBackgroundColor: '#FFFFFF',
            pointBorderColor: '#3B82F6',
            pointBorderWidth: 2,
        },
        {
            label: 'Terlambat',
            data: props.grafikAbsensiHarian.map(i => Number(i.terlambat ?? 0)),
            borderColor: '#F59E0B',
            tension: 0.38,
            borderWidth: 2,
            pointRadius: 2.5,
        },
        {
            label: 'Izin',
            data: props.grafikAbsensiHarian.map(i => Number(i.izin ?? 0)),
            borderColor: '#0EA5E9',
            tension: 0.38,
            borderWidth: 2,
            pointRadius: 2.5,
        },
        {
            label: 'Sakit',
            data: props.grafikAbsensiHarian.map(i => Number(i.sakit ?? 0)),
            borderColor: '#8B5CF6',
            tension: 0.38,
            borderWidth: 2,
            pointRadius: 2.5,
        },
        {
            label: 'Alpa',
            data: props.grafikAbsensiHarian.map(i => Number(i.alpa ?? 0)),
            borderColor: '#F43F5E',
            tension: 0.38,
            borderWidth: 2,
            pointRadius: 2.5,
        },
    ],
}))

const attendanceChartOptions = {
    ...chartOptionsBase,
}
</script>

<template>
    <Head title="Dashboard Akademik" />

    <main class="min-h-screen bg-[#F0F7FF] px-4 py-5 font-sans text-slate-800 dark:bg-gray-950 dark:text-gray-100 sm:px-6 sm:py-7 lg:px-8 transition-colors duration-200">
        <div class="mx-auto max-w-[1600px] space-y-6">

            <!-- HEADER -->
            <header class="relative isolate overflow-hidden rounded-[26px] bg-gradient-to-br from-[#60A5FA] via-[#3B82F6] to-[#2563EB] px-5 py-6 text-white shadow-lg shadow-blue-200/60 dark:shadow-none sm:px-8 sm:py-8">
                <div class="absolute -right-16 -top-24 -z-10 h-72 w-72 rounded-full border-[42px] border-white/[0.10]"></div>
                <div class="absolute -bottom-28 right-1/4 -z-10 h-64 w-64 rounded-full bg-sky-200/20 blur-3xl"></div>

                <div class="flex flex-col justify-between gap-6 md:flex-row md:items-center">
                    <div class="max-w-2xl">
                        <div class="mb-4 flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-2 rounded-full border border-white/30 bg-white/15 px-3 py-1.5 text-[10px] font-bold uppercase tracking-[.16em] text-white">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span>
                                Sistem Monitoring Sekolah
                            </span>

                            <span
                                v-if="props.isIctAdmin"
                                class="rounded-full border border-white/30 bg-white/15 px-3 py-1.5 text-[10px] font-semibold text-white"
                            >
                                ICT Administrator
                            </span>
                        </div>

                        <h1 class="text-2xl font-bold tracking-tight sm:text-3xl lg:text-[34px]">
                            Dashboard Akademik
                        </h1>

                        <p class="mt-2 max-w-xl text-sm leading-6 text-blue-50">
                            Pusat informasi kehadiran dan perkembangan status pembelajaran siswa.
                            Pantau ringkasan data sekolah dengan lebih mudah.
                        </p>
                    </div>

                    <div class="flex w-fit items-center gap-3 rounded-2xl border border-white/25 bg-white/15 px-4 py-3 backdrop-blur-sm">
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/20 text-xl">
                            &#128197;
                        </div>

                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-[.14em] text-blue-100">
                                Hari Ini
                            </p>
                            <p class="mt-1 text-sm font-semibold capitalize text-white">
                                {{ tanggalHariIni }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="mt-7 grid grid-cols-2 gap-3 border-t border-white/25 pt-5 sm:flex sm:gap-8">
                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-blue-100">
                            Total Absensi
                        </p>
                        <p class="mt-1 text-2xl font-bold">
                            {{ formatAngka(props.statistik.total_masuk) }}
                        </p>
                    </div>

                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-blue-100">
                            Tepat Waktu
                        </p>
                        <p class="mt-1 text-2xl font-bold">
                            {{ formatAngka(props.statistik.hadir_tepat_waktu) }}
                        </p>
                    </div>

                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-blue-100">
                            Sudah Pulang
                        </p>
                        <p class="mt-1 text-2xl font-bold">
                            {{ formatAngka(props.statistik.sudah_pulang) }}
                        </p>
                    </div>
                </div>
            </header>

            <!-- STATISTIK ABSENSI -->
            <section>
                <div class="mb-4 flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-[.16em] text-blue-600 dark:text-blue-400">
                            Ringkasan Harian
                        </p>
                        <h2 class="mt-1 text-lg font-bold tracking-tight text-slate-900 dark:text-white">
                            Statistik Kehadiran
                        </h2>
                        <p class="mt-1 text-xs text-slate-500 dark:text-gray-400">
                            Rincian catatan absensi berdasarkan status dan waktu pulang.
                        </p>
                    </div>

                    <span class="mt-2 w-fit rounded-lg border border-blue-100 bg-white px-3 py-2 text-[11px] font-medium text-slate-500 shadow-sm dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 sm:mt-0">
                        Data hari ini
                    </span>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <article
                        v-for="card in kartuStatistik"
                        :key="card.label"
                        class="group rounded-2xl border border-blue-100/80 bg-white p-4 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-blue-200 hover:shadow-md hover:shadow-blue-100 dark:border-gray-800 dark:bg-gray-900 dark:hover:border-gray-700 dark:hover:shadow-none sm:p-5"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-xs font-semibold text-slate-500 dark:text-gray-400">
                                    {{ card.label }}
                                </p>
                                <p class="mt-2 text-[30px] font-bold leading-none tracking-tight text-slate-900 dark:text-white">
                                    {{ formatAngka(card.value) }}
                                </p>
                            </div>

                            <div
                                class="flex h-10 w-10 items-center justify-center rounded-xl text-lg font-bold transition group-hover:scale-105"
                                :class="colorCard[card.color]"
                            >
                                {{ card.icon }}
                            </div>
                        </div>

                        <div class="mt-4 flex items-center gap-2 border-t border-slate-100 pt-3 dark:border-gray-800">
                            <span
                                class="h-1.5 w-1.5 rounded-full"
                                :class="colorDot[card.color]"
                            ></span>
                            <p class="text-[11px] font-medium text-slate-400 dark:text-gray-500">
                                {{ card.description }}
                            </p>
                        </div>
                    </article>
                </div>
            </section>

            <!-- DEMOGRAFI SISWA -->
            <section class="grid grid-cols-1 gap-5 2xl:grid-cols-[minmax(0,1.55fr)_minmax(300px,.8fr)]">

                <!-- GRAFIK STATUS SISWA -->
                <article class="min-w-0 rounded-2xl border border-blue-100/80 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900 sm:p-6">
                    <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-[.15em] text-blue-600 dark:text-blue-400">
                                Data Siswa
                            </p>
                            <h2 class="mt-1 text-base font-bold text-slate-900 dark:text-white">
                                Demografi Status Siswa
                            </h2>
                            <p class="mt-1 text-xs leading-5 text-slate-500 dark:text-gray-400">
                                Jumlah siswa berdasarkan status pembelajaran pada tahun ajaran yang ditampilkan.
                            </p>
                        </div>

                        <span class="rounded-lg bg-blue-50 px-3 py-2 text-[10px] font-bold uppercase tracking-wide text-blue-600 dark:bg-blue-500/10 dark:text-blue-400">
                            {{ props.grafikStatusSiswa.length }} Tahun Ajaran
                        </span>
                    </div>

                    <div
                        v-if="props.grafikStatusSiswa.length"
                        class="relative h-[310px] w-full sm:h-[350px]"
                    >
                        <Bar
                            :data="statusChartData"
                            :options="statusChartOptions"
                        />
                    </div>

                    <div
                        v-else
                        class="flex h-[310px] flex-col items-center justify-center rounded-xl bg-blue-50/50 text-center dark:bg-gray-800/40"
                    >
                        <span class="text-3xl">&#128202;</span>
                        <p class="mt-3 text-sm font-semibold text-slate-600 dark:text-gray-300">
                            Data status siswa belum tersedia
                        </p>
                        <p class="mt-1 max-w-xs text-xs leading-5 text-slate-400 dark:text-gray-500">
                            Pastikan tahun ajaran sudah tersedia dan data siswa telah tercatat.
                        </p>
                    </div>
                </article>

                <!-- KOMPOSISI SISWA -->
                <article class="rounded-2xl border border-blue-100/80 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900 sm:p-6">
                    <p class="text-[10px] font-bold uppercase tracking-[.15em] text-blue-600 dark:text-blue-400">
                        Rincian Status
                    </p>

                    <h2 class="mt-1 text-base font-bold text-slate-900 dark:text-white">
                        Komposisi Siswa
                    </h2>

                    <p class="mt-1 text-xs leading-5 text-slate-500 dark:text-gray-400">
                        {{ statusPertama.tahun_ajaran }}
                    </p>

                    <div v-if="props.grafikStatusSiswa.length" class="mt-6">
                        <div class="flex items-end justify-between">
                            <div>
                                <p class="text-xs text-slate-400 dark:text-gray-500">
                                    Total kategori siswa (di luar lulus)
                                </p>
                                <p class="mt-1 text-3xl font-bold tracking-tight text-slate-900 dark:text-white">
                                    {{ formatAngka(totalSiswa) }}
                                </p>
                            </div>

                            <span class="rounded-lg bg-blue-50 px-2.5 py-1.5 text-[10px] font-semibold text-blue-600 dark:bg-blue-500/10 dark:text-blue-400">
                                Siswa
                            </span>
                        </div>

                        <!-- Progress komposisi -->
                        <div class="mt-5 flex h-2.5 overflow-hidden rounded-full bg-slate-100 dark:bg-gray-800">
                            <div
                                v-for="item in rincianStatus"
                                :key="item.label"
                                :style="{
                                    width: `${totalSiswa ? (item.value / totalSiswa) * 100 : 0}%`
                                }"
                                :class="item.color"
                                class="h-full transition-all"
                            ></div>
                        </div>

                        <!-- Rincian kategori -->
                        <div class="mt-6 space-y-4">
                            <div
                                v-for="item in rincianStatus"
                                :key="item.label"
                                class="flex items-center justify-between gap-3"
                            >
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <span
                                        class="h-2.5 w-2.5 shrink-0 rounded-full"
                                        :class="item.color"
                                    ></span>
                                    <span class="truncate text-xs font-medium text-slate-600 dark:text-gray-300">
                                        {{ item.label }}
                                    </span>
                                </div>

                                <span class="text-xs font-bold tabular-nums text-slate-900 dark:text-white">
                                    {{ formatAngka(item.value) }}
                                </span>
                            </div>
                        </div>

                        <!-- Total lulus dipisahkan -->
                        <div class="mt-6 border-t border-slate-100 pt-5 dark:border-gray-800">
                            <div class="flex items-center justify-between rounded-xl bg-emerald-50 p-4 dark:bg-emerald-500/10">
                                <div>
                                    <p class="text-sm font-semibold text-emerald-700 dark:text-emerald-400">
                                        Total Siswa Lulus
                                    </p>
                                    <p class="mt-1 text-xs text-emerald-600 dark:text-emerald-500">
                                        Lulus dan tamat
                                    </p>
                                </div>
                                <span class="text-2xl font-bold text-emerald-700 dark:text-emerald-400">
                                    {{ formatAngka(statusPertama.total_lulus) }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div
                        v-else
                        class="mt-6 rounded-xl bg-blue-50/50 px-4 py-8 text-center dark:bg-gray-800/40"
                    >
                        <p class="text-sm font-semibold text-slate-600 dark:text-gray-300">
                            Belum ada rincian siswa
                        </p>
                        <p class="mt-1 text-xs text-slate-400 dark:text-gray-500">
                            Rincian akan muncul setelah data tersedia.
                        </p>
                    </div>
                </article>
            </section>

            <!-- TREN ABSENSI -->
            <section>
                <article class="rounded-2xl border border-blue-100/80 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900 sm:p-6">
                    <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-[.15em] text-blue-600 dark:text-blue-400">
                                Pemantauan Kehadiran
                            </p>
                            <h2 class="mt-1 text-base font-bold text-slate-900 dark:text-white">
                                Tren Absensi Harian
                            </h2>
                            <p class="mt-1 text-xs leading-5 text-slate-500 dark:text-gray-400">
                                Perbandingan hadir, terlambat, izin, sakit, dan alpa selama tujuh hari terakhir.
                            </p>
                        </div>

                        <span class="rounded-lg bg-sky-50 px-3 py-2 text-[10px] font-bold uppercase tracking-wide text-sky-700 dark:bg-sky-500/10 dark:text-sky-300">
                            7 Hari Terakhir
                        </span>
                    </div>

                    <div
                        v-if="props.grafikAbsensiHarian.length"
                        class="relative h-[300px] w-full sm:h-[350px]"
                    >
                        <Line
                            :data="attendanceChartData"
                            :options="attendanceChartOptions"
                        />
                    </div>

                    <div
                        v-else
                        class="flex h-[300px] flex-col items-center justify-center rounded-xl bg-blue-50/50 text-center dark:bg-gray-800/40"
                    >
                        <span class="text-3xl">&#128200;</span>
                        <p class="mt-3 text-sm font-semibold text-slate-600 dark:text-gray-300">
                            Data tren absensi belum tersedia
                        </p>
                        <p class="mt-1 text-xs text-slate-400 dark:text-gray-500">
                            Grafik akan tampil setelah terdapat catatan absensi.
                        </p>
                    </div>
                </article>
            </section>

            <!-- FOOTER -->
            <footer class="flex flex-col items-center justify-between gap-2 border-t border-blue-100 pt-5 pb-2 text-[11px] text-slate-400 dark:border-gray-800 dark:text-gray-500 sm:flex-row">
                <span>
                    Dashboard Akademik &middot; Sistem Monitoring Sekolah
                </span>
                <span>
                    Informasi ditampilkan berdasarkan data dari sistem.
                </span>
            </footer>
        </div>
    </main>
</template>