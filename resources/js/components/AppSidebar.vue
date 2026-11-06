<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { usePermission } from '@/composables/usePermission';
import AppLogo from '@/components/AppLogo.vue';
import NavUser from '@/components/NavUser.vue';
import {
    LayoutDashboard,
    Activity,
    CalendarCheck,
    CalendarOff,
    ClipboardX,
    Users,
    GraduationCap,
    UserCog,
    Settings,
    ShieldCheck,
    ChevronDown,
    ChevronUp,
    BookOpen,
    Layers,
    GitBranch,
    History,
    FileSpreadsheet,
    CalendarRange,
} from 'lucide-vue-next';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuItem,
    SidebarMenuButton,
    SidebarGroup,
    SidebarGroupLabel,
} from '@/components/ui/sidebar';

const { hasRole, hasPermission } = usePermission();
const page = usePage();

const isActive = (path: string) => page.url.startsWith(path);

// Otomatis buka dropdown Akademik jika berada di rute /akademik atau /tahun-ajaran
const isAkademikActive = computed(
    () => isActive('/akademik') || isActive('/tahun-ajaran'),
);
const isAkademikOpen = ref(isAkademikActive.value);

// 1. GRUP MENU: MONITORING & PRESENSI HARIAN
const presensiItems = computed(() => {
    const isIctAdmin = hasRole(['admin_ict', 'superadmin']);

    const items = [
        {
            key: 'dasbor',
            title: isIctAdmin ? 'Dasbor ICT' : 'Dasbor Monitoring',
            href: '/dasbor',
            icon: isIctAdmin ? LayoutDashboard : Activity,
            active: isActive('/dasbor'),
            show: hasPermission('monitoring.view'),
            badge: null,
        },
        {
            key: 'absensi',
            title: 'Kelola Absensi',
            href: '/absensi',
            icon: CalendarCheck,
            active: isActive('/absensi'),
            show:
                hasPermission('attendance.view') ||
                hasPermission('attendance.edit'),
            badge: null,
        },
        {
            key: 'catatan-pulang',
            title: 'Catatan Tidak Pulang',
            href: '/catatan-pulang',
            icon: ClipboardX,
            active: isActive('/catatan-pulang'),
            show: hasPermission('checkout_violation.view'),
            badge: null,
        },
    ];

    return items.filter((item) => item.show);
});

// 2. GRUP MENU: DATA MASTER & AKADEMIK
const masterDataItems = computed(() => {
    const items = [
        {
            key: 'siswa',
            title: 'Data Siswa',
            href: '/siswa',
            icon: Users,
            active: isActive('/siswa'),
            show: hasPermission('students.manage'),
            badge: null,
        },
        {
            key: 'master-impor',
            title: 'Impor Data Master',
            href: '/master-impor',
            icon: FileSpreadsheet,
            active: isActive('/master-impor'),
            show: hasPermission('students.manage'),
            badge: 'Excel',
        },
        {
            key: 'manajemen-perangkat',
            title: 'Perangkat Scanner',
            href: '/manajemen-perangkat',
            icon: ShieldCheck, 
            active: isActive('/manajemen-perangkat'),
            show: hasPermission('devices.manage'),
            badge: null,
        },
    ];

    return items.filter((item) => item.show);
});

// Sub-Menu Akademik & Kelas (Termasuk Tahun Ajaran agar satu kesatuan domain)
const akademikSubMenus = computed(() => [
    {
        title: 'Tahun Ajaran & Semester',
        href: '/tahun-ajaran',
        icon: CalendarRange,
        show: hasPermission('tahun-ajaran.manage'),
    },
    {
        title: 'Bidang Keahlian',
        href: '/akademik/bidang-keahlian',
        icon: BookOpen,
        show: hasPermission('bidang-keahlian.manage'),
    },
    {
        title: 'Program Keahlian',
        href: '/akademik/program-keahlian',
        icon: Layers,
        show: hasPermission('program-keahlian.manage'),
    },
    {
        title: 'Konsentrasi Keahlian',
        href: '/akademik/konsentrasi-keahlian',
        icon: GitBranch,
        show: hasPermission('konsentrasi-keahlian.manage'),
    },
    {
        title: 'Daftar Kelas / Rombel',
        href: '/akademik/kelas',
        icon: GraduationCap,
        show: hasPermission('kelas.manage'),
    },
    {
        title: 'Riwayat & Kenaikan Kelas',
        href: '/akademik/riwayat-kelas',
        icon: History,
        show: hasPermission('riwayat-kelas.manage'),
    },
    {
        title: 'PKL (Praktik Kerja Lapangan)',
        href: '/akademik/pkl',
        icon: FileSpreadsheet,
        show: hasPermission('pkl.manage'),
    },
    {
        title: 'Alumni (Siswa Lulus)',
        href: '/akademik/alumni',
        icon: Users,
        show: hasPermission('alumni.manage'),
    },
    {
        title: 'Pegawai & Penugasan',
        href: '/akademik/pegawai',
        icon: UserCog,
        show: hasPermission('pegawai.manage'),
    },
]);

const showAkademikDropdown = computed(() => {
    return (
        hasPermission('classes.manage') ||
        akademikSubMenus.value.some((sub) => sub.show)
    );
});

const showMasterAkademikGroup = computed(() => {
    return masterDataItems.value.length > 0 || showAkademikDropdown.value;
});

// 3. GRUP MENU: PENGATURAN & KEAMANAN SISTEM
const systemItems = computed(() => {
    const items = [
        {
            key: 'hari-libur',
            title: 'Kalender Hari Libur',
            href: '/hari-libur',
            icon: CalendarOff,
            active: isActive('/hari-libur'),
            show: hasPermission('settings.manage'),
            badge: 'Baru',
        },
        {
            key: 'pengaturan-jam',
            title: 'Jam Operasional',
            href: '/pengaturan-jam',
            icon: Settings,
            active: isActive('/pengaturan-jam'),
            show: hasPermission('settings.manage'),
            badge: null,
        },
        {
            key: 'user',
            title: 'Kelola User',
            href: '/user',
            icon: UserCog,
            active: isActive('/user'),
            show: hasPermission('users.manage'),
            badge: null,
        },
        {
            key: 'role',
            title: 'Kelola Role & Akses',
            href: '/role',
            icon: ShieldCheck,
            active: isActive('/role'),
            show: hasPermission('roles.manage'),
            badge: null,
        },
    ];

    return items.filter((item) => item.show);
});
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <!-- Header dengan AppLogo -->
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link href="/">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <!-- Content Sidebar Terkelompok Secara Semantik -->
        <SidebarContent class="px-2 py-2 space-y-2">
            <!-- SEKSI 1: MONITORING & PRESENSI HARIAN -->
            <SidebarGroup v-if="presensiItems.length > 0">
                <SidebarGroupLabel class="px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                    Monitoring & Presensi
                </SidebarGroupLabel>
                <SidebarMenu class="space-y-1 mt-1">
                    <SidebarMenuItem
                        v-for="item in presensiItems"
                        :key="item.key"
                    >
                        <SidebarMenuButton
                            :is-active="item.active"
                            as-child
                            :tooltip="item.title"
                            class="group relative flex items-center justify-between rounded-lg px-3 py-2 text-sm font-medium transition-all duration-200 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground data-[active=true]:bg-sidebar-primary data-[active=true]:text-sidebar-primary-foreground data-[active=true]:shadow-sm"
                        >
                            <Link
                                :href="item.href"
                                class="flex w-full items-center justify-between"
                            >
                                <div class="flex items-center gap-3">
                                    <component
                                        :is="item.icon"
                                        class="h-4 w-4 shrink-0 transition-transform duration-200 group-hover:scale-110"
                                    />
                                    <span class="truncate">{{ item.title }}</span>
                                </div>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarGroup>

            <!-- SEKSI 2: DATA MASTER & AKADEMIK -->
            <SidebarGroup v-if="showMasterAkademikGroup">
                <SidebarGroupLabel class="px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                    Data Master & Akademik
                </SidebarGroupLabel>
                <SidebarMenu class="space-y-1 mt-1">
                    <SidebarMenuItem
                        v-for="item in masterDataItems"
                        :key="item.key"
                    >
                        <SidebarMenuButton
                            :is-active="item.active"
                            as-child
                            :tooltip="item.title"
                            class="group relative flex items-center justify-between rounded-lg px-3 py-2 text-sm font-medium transition-all duration-200 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground data-[active=true]:bg-sidebar-primary data-[active=true]:text-sidebar-primary-foreground data-[active=true]:shadow-sm"
                        >
                            <Link
                                :href="item.href"
                                class="flex w-full items-center justify-between"
                            >
                                <div class="flex items-center gap-3">
                                    <component
                                        :is="item.icon"
                                        class="h-4 w-4 shrink-0 transition-transform duration-200 group-hover:scale-110"
                                    />
                                    <span class="truncate">{{ item.title }}</span>
                                </div>
                                <span
                                    v-if="item.badge"
                                    class="ml-auto flex items-center rounded-full border border-indigo-500/20 bg-indigo-500/10 px-2 py-0.5 text-[10px] font-semibold tracking-wide text-indigo-600 dark:text-indigo-400"
                                >
                                    {{ item.badge }}
                                </span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>

                    <!-- Dropdown Menu: Akademik & Kelas -->
                    <SidebarMenuItem v-if="showAkademikDropdown">
                        <div class="space-y-1">
                            <button
                                type="button"
                                @click="isAkademikOpen = !isAkademikOpen"
                                class="group relative flex w-full items-center justify-between rounded-lg px-3 py-2 text-sm font-medium transition-all duration-200 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground cursor-pointer"
                                :class="{
                                    'bg-sidebar-accent text-sidebar-accent-foreground':
                                        isAkademikActive,
                                }"
                            >
                                <div class="flex items-center gap-3">
                                    <GraduationCap
                                        class="h-4 w-4 shrink-0 transition-transform duration-200 group-hover:scale-110"
                                    />
                                    <span class="truncate">Akademik & Kelas</span>
                                </div>
                                <component
                                    :is="isAkademikOpen ? ChevronUp : ChevronDown"
                                    class="h-4 w-4 shrink-0 text-gray-500 transition-transform duration-200"
                                />
                            </button>

                            <!-- Sub-Menu List -->
                            <div
                                v-show="isAkademikOpen"
                                class="ml-4 space-y-1 border-l border-sidebar-border pt-1 pl-3"
                            >
                                <template
                                    v-for="(sub, index) in akademikSubMenus"
                                    :key="index"
                                >
                                    <SidebarMenuButton
                                        v-if="sub.show"
                                        :is-active="isActive(sub.href)"
                                        as-child
                                        :tooltip="sub.title"
                                        class="group relative flex items-center rounded-md px-3 py-1.5 text-xs font-medium transition-all duration-200 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground data-[active=true]:bg-sidebar-primary data-[active=true]:text-sidebar-primary-foreground data-[active=true]:shadow-sm"
                                    >
                                        <Link
                                            :href="sub.href"
                                            class="flex w-full items-center gap-2.5"
                                        >
                                            <component
                                                :is="sub.icon"
                                                class="h-3.5 w-3.5 shrink-0 transition-transform duration-200 group-hover:scale-110"
                                            />
                                            <span class="truncate">{{ sub.title }}</span>
                                        </Link>
                                    </SidebarMenuButton>
                                </template>
                            </div>
                        </div>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarGroup>

            <!-- SEKSI 3: PENGATURAN & KEAMANAN SISTEM -->
            <SidebarGroup v-if="systemItems.length > 0">
                <SidebarGroupLabel class="px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                    Pengaturan & Sistem
                </SidebarGroupLabel>
                <SidebarMenu class="space-y-1 mt-1">
                    <SidebarMenuItem
                        v-for="item in systemItems"
                        :key="item.key"
                    >
                        <SidebarMenuButton
                            :is-active="item.active"
                            as-child
                            :tooltip="item.title"
                            class="group relative flex items-center justify-between rounded-lg px-3 py-2 text-sm font-medium transition-all duration-200 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground data-[active=true]:bg-sidebar-primary data-[active=true]:text-sidebar-primary-foreground data-[active=true]:shadow-sm"
                        >
                            <Link
                                :href="item.href"
                                class="flex w-full items-center justify-between"
                            >
                                <div class="flex items-center gap-3">
                                    <component
                                        :is="item.icon"
                                        class="h-4 w-4 shrink-0 transition-transform duration-200 group-hover:scale-110"
                                    />
                                    <span class="truncate">{{ item.title }}</span>
                                </div>
                                <span
                                    v-if="item.badge"
                                    class="ml-auto flex items-center rounded-full border border-emerald-500/20 bg-emerald-500/10 px-2 py-0.5 text-[10px] font-semibold tracking-wide text-emerald-600 dark:text-emerald-400"
                                >
                                    {{ item.badge }}
                                </span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarGroup>
        </SidebarContent>

        <!-- Footer dengan Profil Pengguna (NavUser) -->
        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>