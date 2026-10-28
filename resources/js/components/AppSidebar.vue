<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { usePermission } from '@/composables/usePermission';
import AppLogo from '@/components/AppLogo.vue';
import NavUser from '@/components/NavUser.vue';
import {
    LayoutDashboard,
    Activity,
    ScanBarcode,
    CalendarCheck,
    ClipboardX,
    Users,
    GraduationCap,
    UserCog,
    Settings,
    ShieldCheck,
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

// Item Navigasi Datar + Ikon + Badge Opsional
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

        // --- Operasional Pemindai ---
        {
            key: 'pemindai',
            title: 'Pemindai Barcode',
            href: '/pemindai',
            icon: ScanBarcode,
            active: isActive('/pemindai'),
            show: hasPermission('scan.operate'),
            badge: 'Live',
            badgeColor: 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20',
        },

        // --- Fitur Presensi & Data Master ---
        {
            key: 'absensi',
            title: 'Kelola Absensi',
            href: '/absensi',
            icon: CalendarCheck,
            active: isActive('/absensi'),
            show: hasPermission('attendance.view') || hasPermission('attendance.edit'),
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
            key: 'kelas-jurusan',
            title: 'Kelas & Jurusan',
            href: '/kelas-jurusan',
            icon: GraduationCap,
            active: isActive('/kelas-jurusan'),
            show: hasPermission('classes.manage'),
            badge: null,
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
                    <SidebarMenuItem v-for="item in navigationItems" :key="item.key">
                        <SidebarMenuButton 
                            :is-active="item.active" 
                            as-child
                            :tooltip="item.title"
                            class="transition-all duration-200 group relative flex items-center justify-between rounded-lg px-3 py-2 text-sm font-medium hover:bg-sidebar-accent hover:text-sidebar-accent-foreground data-[active=true]:bg-sidebar-primary data-[active=true]:text-sidebar-primary-foreground data-[active=true]:shadow-sm"
                        >
                            <Link :href="item.href" class="flex w-full items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <component 
                                        :is="item.icon" 
                                        class="h-4 w-4 shrink-0 transition-transform duration-200 group-hover:scale-110" 
                                    />
                                    <span class="truncate">{{ item.title }}</span>
                                </div>
                                
                                <!-- Badge Status Jika Ada -->
                                <span 
                                    v-if="item.badge" 
                                    class="ml-auto flex items-center rounded-full border px-2 py-0.5 text-[10px] font-semibold tracking-wide transition-colors"
                                    :class="item.badgeColor"
                                >
                                    {{ item.badge }}
                                </span>
                            </Link>
                        </SidebarMenuButton>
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