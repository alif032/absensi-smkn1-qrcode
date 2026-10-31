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
} from '@/components/ui/sidebar';

const { hasRole, hasPermission } = usePermission();
const page = usePage();

const isActive = (path: string) => page.url.startsWith(path);

// State untuk mengontrol dropdown menu Akademik & Kelas
// Otomatis terbuka (true) jika salah satu sub-menu sedang aktif
const isAkademikOpen = ref(isActive('/akademik'));

// Item Navigasi Utama Datar + Ikon + Badge Opsional
const navigationItems = computed(() => {
    const isIctAdmin = hasRole(['admin_ict', 'superadmin']);

    const items = [
        // --- Dasbor Utama (Dinamis Judul & Ikon Sesuai Role) ---
        {
            key: 'dasbor',
            title: isIctAdmin ? 'Dasbor ICT' : 'Dasbor Monitoring',
            href: '/dasbor',
            icon: isIctAdmin ? LayoutDashboard : Activity,
            active: isActive('/dasbor'),
            show: hasPermission('monitoring.view'),
            badge: null,
        },

        // --- Fitur Presensi & Data Master ---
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
            badge: 'Baru',
        },

        // --- Pengaturan Sistem & Akses ---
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
            title: 'Kelola Role',
            href: '/role',
            icon: ShieldCheck,
            active: isActive('/role'),
            show: hasPermission('roles.manage'),
            badge: null,
        },
        {
            key: 'tahun-ajaran',
            title: 'Kelola Tahun Ajaran',
            href: '/tahun-ajaran',
            icon: CalendarCheck,
            active: isActive('/tahun-ajaran'),
            show: hasPermission('tahun-ajaran.manage'),
            badge: null,
        },
        {
            key: 'pengaturan-jam',
            title: 'Pengaturan Jam Operasional',
            href: '/pengaturan-jam',
            icon: Settings,
            active: isActive('/pengaturan-jam'),
            show: hasPermission('settings.manage'),
            badge: null,
        },
    ];

    return items.filter((item) => item.show);
});

// Konfigurasi Sub-Menu Akademik & Kelas beserta Permission-nya masing-masing
const akademikSubMenus = computed(() => [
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
        title: 'Riwayat Kelas Siswa',
        href: '/akademik/riwayat-kelas',
        icon: History,
        show: hasPermission('riwayat-kelas.manage'),
    },
    {
        title: 'Alumni (Siswa Lulus)',
        href: '/akademik/alumni',
        icon: Users,
        show: hasPermission('alumni.manage'),
    },
    {
        title: 'PKL (Praktik Kerja Lapangan)',
        href: '/akademik/pkl',
        icon: FileSpreadsheet,
        show: hasPermission('pkl.manage'),
    },
    {
        title: 'Pegawai & Penugasan',
        href: '/akademik/pegawai',
        icon: UserCog,
        show: hasPermission('pegawai.manage'),
    },
]);

// Cek apakah user memiliki hak akses minimal ke salah satu sub-menu akademik
const showAkademikGroup = computed(() => {
    return (
        hasPermission('classes.manage') ||
        akademikSubMenus.value.some((sub) => sub.show)
    );
});
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <!-- Header bawaan dengan AppLogo -->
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

        <!-- Content menu kustom dinamis & estetik -->
        <SidebarContent class="px-2 py-2">
            <SidebarGroup>
                <SidebarMenu class="space-y-1">
                    <!-- Render Menu Utama Datar (Dasbor, Absensi, Siswa, dll) -->
                    <SidebarMenuItem
                        v-for="item in navigationItems"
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
                                    <span class="truncate">{{
                                        item.title
                                    }}</span>
                                </div>

                                <!-- Badge Status Jika Ada -->
                                <span
                                    v-if="item.badge"
                                    class="ml-auto flex items-center rounded-full border border-emerald-500/20 bg-emerald-500/10 px-2 py-0.5 text-[10px] font-semibold tracking-wide text-emerald-600 transition-colors dark:text-emerald-400"
                                >
                                    {{ item.badge }}
                                </span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>

                    <!-- Dropdown Menu: Akademik & Kelas (Pembaruan dari Kelas & Jurusan) -->
                    <SidebarMenuItem v-if="showAkademikGroup">
                        <div class="space-y-1">
                            <button
                                @click="isAkademikOpen = !isAkademikOpen"
                                class="group relative flex w-full items-center justify-between rounded-lg px-3 py-2 text-sm font-medium transition-all duration-200 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground"
                                :class="{
                                    'bg-sidebar-accent text-sidebar-accent-foreground':
                                        isActive('/akademik'),
                                }"
                            >
                                <div class="flex items-center gap-3">
                                    <GraduationCap
                                        class="h-4 w-4 shrink-0 transition-transform duration-200 group-hover:scale-110"
                                    />
                                    <span class="truncate"
                                        >Akademik & Kelas</span
                                    >
                                </div>
                                <component
                                    :is="
                                        isAkademikOpen ? ChevronUp : ChevronDown
                                    "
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
                                            <span class="truncate">{{
                                                sub.title
                                            }}</span>
                                        </Link>
                                    </SidebarMenuButton>
                                </template>
                            </div>
                        </div>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarGroup>
        </SidebarContent>

        <!-- Footer bawaan dengan Profil Pengguna (NavUser) -->
        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
