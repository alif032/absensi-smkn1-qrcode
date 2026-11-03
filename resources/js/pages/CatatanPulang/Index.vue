<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Calendar,
    Clock,
    Play,
    RotateCcw,
    Search,
    ShieldAlert,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import type { BreadcrumbItem } from '@/types';

interface KonsentrasiKeahlian {
    id: number;
    kode: string;
    nama: string;
}

interface Kelas {
    id: number;
    tingkat: string;
    nama: string;
    konsentrasi_keahlian?: KonsentrasiKeahlian;
}

interface Siswa {
    id: number;
    nisn: string;
    nama: string;
    kelas?: Kelas;
}

interface Absensi {
    id: number;
    waktu_masuk?: string | null;
    waktu_pulang?: string | null;
    status: 'hadir' | 'terlambat' | 'izin' | 'sakit' | 'alpa';
    menit_terlambat?: number;
}

interface CatatanItem {
    id: number;
    siswa_id: number;
    absensi_id?: number | null;
    jenis_pelanggaran: string;
    poin: number;
    catatan?: string | null;
    created_at: string;
    siswa?: Siswa;
    absensi?: Absensi;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface PaginatedCatatan {
    data: CatatanItem[];
    links: PaginationLink[];
    from?: number | null;
    to?: number | null;
    total: number;
}

interface Filters {
    search?: string;
    tanggal?: string;
    kelas_id?: string;
}

const props = defineProps<{
    catatanList: PaginatedCatatan;
    kelases: Kelas[];
    filters?: Filters;
}>();

const page = usePage();
const flashSuccess = computed(() => (page.props.flash as any)?.success);
const flashError = computed(() => (page.props.flash as any)?.error);

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Catatan Tidak Absen Pulang',
                href: '/catatan-pulang',
            },
        ] as BreadcrumbItem[],
    },
});

const search = ref(props.filters?.search || '');
const selectedTanggal = ref(props.filters?.tanggal || '');
const selectedKelas = ref(props.filters?.kelas_id || '');

const applyFilters = () => {
    const query: Record<string, string> = {};

    if (search.value.trim()) {
        query.search = search.value.trim();
    }

    if (selectedTanggal.value) {
        query.tanggal = selectedTanggal.value;
    }

    if (selectedKelas.value) {
        query.kelas_id = selectedKelas.value;
    }

    router.get('/catatan-pulang', query, {
        preserveState: true,
        replace: true,
    });
};

const resetFilters = () => {
    search.value = '';
    selectedTanggal.value = '';
    selectedKelas.value = '';

    router.get('/catatan-pulang', {}, {
        preserveState: true,
        replace: true,
    });
};

const todayString = new Date().toISOString().split('T')[0];

const formEvaluasi = useForm({
    tanggal: selectedTanggal.value || todayString,
});

const jalankanEvaluasiManual = () => {
    formEvaluasi.tanggal = selectedTanggal.value || todayString;

    formEvaluasi.post('/catatan-pulang/evaluasi', {
        preserveScroll: true,
    });
};

const totalCatatan = computed(() => props.catatanList?.total ?? 0);

const formatTanggal = (datetime?: string | null) => {
    if (!datetime) {
        return '-';
    }

    const date = new Date(datetime);

    if (isNaN(date.getTime())) {
        return datetime;
    }

    return date.toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
};

const formatWaktu = (datetime?: string | null) => {
    if (!datetime) {
        return '-';
    }

    const date = new Date(datetime);

    if (isNaN(date.getTime())) {
        return '-';
    }

    return date.toLocaleTimeString('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
    });
};
</script>

<template>
    <Head title="Catatan Tidak Absen Pulang" />

    <div class="p-4 sm:p-6 max-w-7xl mx-auto space-y-5 sm:space-y-6">
        <!-- Flash Alert Notifikasi Hari Libur / Evaluasi -->
        <div
            v-if="flashSuccess"
            class="rounded-xl border border-emerald-200 bg-emerald-50 dark:bg-emerald-950/40 dark:border-emerald-800 px-4 py-3 text-xs font-semibold text-emerald-800 dark:text-emerald-300 shadow-sm"
        >
            {{ flashSuccess }}
        </div>
        <div
            v-if="flashError"
            class="rounded-xl border border-rose-200 bg-rose-50 dark:bg-rose-950/40 dark:border-rose-800 px-4 py-3 text-xs font-semibold text-rose-800 dark:text-rose-300 shadow-sm flex items-center gap-2"
        >
            <ShieldAlert class="size-4 shrink-0 text-rose-600 dark:text-rose-400" />
            <span>{{ flashError }}</span>
        </div>
        <!-- Header & Action Evaluasi Manual -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-foreground">
                    Catatan Siswa Tidak Absen Pulang
                </h1>
                <p class="mt-1 text-xs sm:text-sm text-muted-foreground">
                    Daftar siswa yang tercatat hadir pagi namun tidak melakukan scan pulang hingga batas jam operasional berakhir.
                </p>
            </div>

            <div class="flex items-center gap-2 w-full sm:w-auto">
                <Button
                    type="button"
                    variant="default"
                    :disabled="formEvaluasi.processing"
                    @click="jalankanEvaluasiManual"
                    class="w-full sm:w-auto cursor-pointer justify-center"
                >
                    <Spinner v-if="formEvaluasi.processing" />
                    <Play v-else class="size-4" />
                    <span>
                        {{
                            formEvaluasi.processing
                                ? 'Mengevaluasi...'
                                : `Evaluasi Tanggal (${selectedTanggal || 'Hari Ini'})`
                        }}
                    </span>
                </Button>
            </div>
        </div>

        <!-- Ringkasan Info Banner -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 sm:gap-4">
            <Card class="py-4">
                <CardContent class="flex items-center justify-between px-4 sm:px-5">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                            Total Catatan Terfilter
                        </p>
                        <p class="mt-1 text-2xl font-extrabold text-foreground">
                            {{ totalCatatan }}
                            <span class="text-xs font-normal text-muted-foreground">Kasus</span>
                        </p>
                    </div>
                    <div class="rounded-xl bg-amber-500/10 p-3 text-amber-600 dark:text-amber-400">
                        <AlertTriangle class="size-5" />
                    </div>
                </CardContent>
            </Card>

            <Card class="py-4 md:col-span-2">
                <CardContent class="flex items-start gap-3 px-4 sm:px-5">
                    <div class="rounded-xl bg-indigo-500/10 p-3 text-indigo-600 dark:text-indigo-400 shrink-0">
                        <Clock class="size-5" />
                    </div>
                    <div class="text-xs text-muted-foreground leading-relaxed">
                        <p class="font-semibold text-foreground text-sm">
                            Jadwal Evaluasi Otomatis Aktif (Dapat Diatur di Pengaturan Jam)
                        </p>
                        <p class="mt-0.5">
                            Sistem secara otomatis memeriksa daftar presensi setiap malam (kecuali Sabtu, Minggu, dan hari libur). Siswa yang sudah diberi izin/sakit oleh Wali Kelas atau tercatat izin pulang awal tidak akan dimasukkan ke daftar ini.
                        </p>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Filter Card Responsif -->
        <Card class="py-4">
            <CardContent class="px-4 sm:px-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
                    <div class="sm:col-span-2 lg:col-span-4 relative">
                        <Input
                            v-model="search"
                            type="text"
                            placeholder="Cari Nama atau NISN siswa..."
                            @keyup.enter="applyFilters"
                        />
                    </div>

                    <div class="lg:col-span-3">
                        <Input
                            v-model="selectedTanggal"
                            type="date"
                            @change="applyFilters"
                        />
                    </div>

                    <div class="lg:col-span-3">
                        <select
                            v-model="selectedKelas"
                            @change="applyFilters"
                            class="border-input dark:bg-input/30 text-foreground focus-visible:border-ring focus-visible:ring-ring/50 flex h-9 w-full rounded-md border bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:ring-[3px]"
                        >
                            <option value="" class="bg-background text-foreground">
                                Semua Kelas
                            </option>
                            <option
                                v-for="k in kelases"
                                :key="k.id"
                                :value="String(k.id)"
                                class="bg-background text-foreground"
                            >
                                {{ k.tingkat }} - {{ k.nama }}
                            </option>
                        </select>
                    </div>

                    <div class="sm:col-span-2 lg:col-span-2 flex items-center gap-2">
                        <Button
                            type="button"
                            variant="default"
                            class="flex-1 cursor-pointer"
                            @click="applyFilters"
                        >
                            <Search class="size-4" />
                            <span>Filter</span>
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            size="icon"
                            title="Reset Filter"
                            class="cursor-pointer shrink-0"
                            @click="resetFilters"
                        >
                            <RotateCcw class="size-4" />
                        </Button>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Data Container (Mobile Card View & Desktop Table View) -->
        <Card class="overflow-hidden py-0">
            <CardHeader class="border-b px-4 sm:px-6 py-4">
                <CardTitle class="text-base">Daftar Rekapitulasi Siswa Tidak Absen Pulang</CardTitle>
                <CardDescription class="text-xs sm:text-sm">
                    Menampilkan identitas siswa, kelas, jam masuk pagi, dan rincian catatan evaluasi sistem.
                </CardDescription>
            </CardHeader>

            <CardContent class="p-0">
                <!-- 1. Tampilan Mobile (Layar Kecil < 768px) -->
                <div class="divide-y divide-border md:hidden">
                    <div
                        v-for="item in catatanList?.data"
                        :key="`mobile-${item.id}`"
                        class="p-4 space-y-3 hover:bg-muted/20 transition-colors"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="font-bold text-foreground text-sm">
                                    {{ item.siswa?.nama || '-' }}
                                </div>
                                <div class="text-xs font-mono text-muted-foreground">
                                    NISN: {{ item.siswa?.nisn || '-' }}
                                </div>
                            </div>
                            <Badge
                                :variant="
                                    item.absensi?.status === 'terlambat'
                                        ? 'destructive'
                                        : 'secondary'
                                "
                                class="capitalize text-[10px] shrink-0"
                            >
                                {{ item.absensi?.status || 'hadir' }} ({{ formatWaktu(item.absensi?.waktu_masuk) }})
                            </Badge>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-muted-foreground">
                            <span class="font-medium text-foreground">
                                Kelas: {{ item.siswa?.kelas?.nama || '-' }}
                                <span v-if="item.siswa?.kelas?.konsentrasi_keahlian" class="text-muted-foreground">
                                    ({{ item.siswa.kelas.konsentrasi_keahlian.kode || item.siswa.kelas.konsentrasi_keahlian.nama }})
                                </span>
                            </span>
                            <span class="inline-flex items-center gap-1">
                                <Calendar class="size-3.5" />
                                {{ formatTanggal(item.absensi?.waktu_masuk || item.created_at) }}
                            </span>
                        </div>

                        <div class="flex items-start gap-2 rounded-lg border border-rose-500/20 bg-rose-500/5 p-2.5 text-xs text-foreground">
                            <ShieldAlert class="size-4 text-rose-500 shrink-0 mt-0.5" />
                            <span class="leading-relaxed">
                                {{ item.catatan || 'Tidak melakukan presensi pulang.' }}
                            </span>
                        </div>
                    </div>

                    <div v-if="!catatanList?.data?.length" class="px-4 py-10 text-center text-muted-foreground">
                        <div class="flex flex-col items-center justify-center gap-2">
                            <AlertTriangle class="size-8 opacity-40" />
                            <p class="text-xs font-medium">
                                Belum ada catatan siswa yang tidak absen pulang pada filter ini.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- 2. Tampilan Tablet & Desktop (Layar >= 768px dengan overflow-x-auto) -->
                <div class="hidden md:block w-full overflow-x-auto">
                    <table class="w-full min-w-[720px] text-left text-sm">
                        <thead class="bg-muted/50 text-xs uppercase tracking-wider text-muted-foreground border-b">
                            <tr>
                                <th class="px-6 py-3.5 font-semibold">Tanggal</th>
                                <th class="px-6 py-3.5 font-semibold">Identitas Siswa</th>
                                <th class="px-6 py-3.5 font-semibold">Kelas & Konsentrasi</th>
                                <th class="px-6 py-3.5 font-semibold">Absen Pagi</th>
                                <th class="px-6 py-3.5 font-semibold">Catatan Sistem</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr
                                v-for="item in catatanList?.data"
                                :key="item.id"
                                class="hover:bg-muted/30 transition-colors"
                            >
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5 font-medium text-foreground text-xs">
                                        <Calendar class="size-3.5 text-muted-foreground" />
                                        {{ formatTanggal(item.absensi?.waktu_masuk || item.created_at) }}
                                    </div>
                                </td>

                                <td class="px-6 py-4">
                                    <div class="font-semibold text-foreground">
                                        {{ item.siswa?.nama || '-' }}
                                    </div>
                                    <div class="text-xs font-mono text-muted-foreground">
                                        NISN: {{ item.siswa?.nisn || '-' }}
                                    </div>
                                </td>

                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="font-medium text-foreground">
                                        {{ item.siswa?.kelas?.nama || '-' }}
                                    </div>
                                    <div class="text-xs text-muted-foreground">
                                        {{ item.siswa?.kelas?.konsentrasi_keahlian?.kode || item.siswa?.kelas?.konsentrasi_keahlian?.nama || '-' }}
                                    </div>
                                </td>

                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex flex-col gap-1 items-start">
                                        <span class="font-mono text-xs font-semibold text-foreground">
                                            Pukul {{ formatWaktu(item.absensi?.waktu_masuk) }}
                                        </span>
                                        <Badge
                                            :variant="
                                                item.absensi?.status === 'terlambat'
                                                    ? 'destructive'
                                                    : 'secondary'
                                            "
                                            class="capitalize text-[10px]"
                                        >
                                            {{ item.absensi?.status || 'hadir' }}
                                        </Badge>
                                    </div>
                                </td>

                                <td class="px-6 py-4 max-w-md">
                                    <div class="flex items-start gap-2 rounded-lg border border-rose-500/20 bg-rose-500/5 p-2.5 text-xs text-foreground">
                                        <ShieldAlert class="size-4 text-rose-500 shrink-0 mt-0.5" />
                                        <span class="leading-relaxed">
                                            {{ item.catatan || 'Tidak melakukan presensi pulang.' }}
                                        </span>
                                    </div>
                                </td>
                            </tr>

                            <tr v-if="!catatanList?.data?.length">
                                <td colspan="5" class="px-6 py-12 text-center text-muted-foreground">
                                    <div class="flex flex-col items-center justify-center gap-2">
                                        <AlertTriangle class="size-8 opacity-40" />
                                        <p class="text-sm font-medium">
                                            Belum ada catatan siswa yang tidak absen pulang pada filter ini.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination Responsif -->
                <div
                    v-if="catatanList?.links && catatanList.links.length > 3"
                    class="flex flex-col sm:flex-row items-center justify-between gap-3 border-t px-4 sm:px-6 py-4 text-xs text-muted-foreground"
                >
                    <div class="text-center sm:text-left">
                        Menampilkan {{ catatanList.from || 0 }} - {{ catatanList.to || 0 }} dari {{ catatanList.total }} catatan
                    </div>
                    <div class="flex flex-wrap justify-center gap-1">
                        <Button
                            v-for="(link, idx) in catatanList.links"
                            :key="idx"
                            type="button"
                            size="sm"
                            :variant="link.active ? 'default' : 'outline'"
                            :disabled="!link.url"
                            class="h-8 px-2.5 text-xs cursor-pointer"
                            @click="link.url && router.get(link.url, {}, { preserveState: true, replace: true })"
                        >
                            <span v-html="link.label" />
                        </Button>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>