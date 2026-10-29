<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { ShieldCheck, Plus, Pencil, Trash2, CheckSquare, Square } from 'lucide-vue-next';

interface PermissionItem {
    id: number;
    name: string;
    label?: string;
    group?: string;
    description?: string;
}

interface RoleItem {
    id: number;
    name: string;
    permissions: string[];
}

const props = defineProps<{
    roles: RoleItem[];
    permissions: PermissionItem[];
}>();

const page = usePage();
const flashSuccess = computed(() => (page.props.flash as any)?.success);
const flashError = computed(() => (page.props.flash as any)?.error);

// Kamus Label Nama Role yang Ramah bagi Pihak Sekolah
const roleDisplayNames: Record<string, { title: string; subtitle: string }> = {
    superadmin: {
        title: 'Super Admin',
        subtitle: 'Akses penuh tanpa batas ke seluruh modul dan konfigurasi sistem.',
    },
    admin_ict: {
        title: 'Admin ICT Sekolah',
        subtitle: 'Pengelola operasional teknis, data master, pegawai, dan pengaturan sistem.',
    },
    kesiswaan: {
        title: 'Waka Kesiswaan / TU',
        subtitle: 'Pemantau kehadiran seluruh kelas dan pengelola data master siswa.',
    },
    bk: {
        title: 'Guru Bimbingan Konseling (BK)',
        subtitle: 'Pemantau kehadiran dan catatan ketidakdisiplinan siswa seluruh tingkat.',
    },
    kaprog: {
        title: 'Ketua Program Keahlian (Kaprog)',
        subtitle: 'Memantau seluruh kelas & konsentrasi di bawah Program Keahliannya.',
    },
    ketua_konsentrasi: {
        title: 'Ketua Konsentrasi Keahlian',
        subtitle: 'Memantau seluruh kelas pada Konsentrasi Keahlian (Jurusan) yang diampunya.',
    },
    wali_kelas: {
        title: 'Wali Kelas',
        subtitle: 'Memantau dan mengubah status izin/sakit/dispensasi siswa di kelas binaannya.',
    },
    operator: {
        title: 'Petugas / Operator Gerbang',
        subtitle: 'Mengoperasikan layar pemindai kartu pelajar di gerbang sekolah.',
    },
};

const getRoleTitle = (slug: string): string => {
    return (
        roleDisplayNames[slug]?.title ||
        slug
            .replace(/[-_]/g, ' ')
            .replace(/\b\w/g, (l) => l.toUpperCase())
    );
};

const getRoleSubtitle = (slug: string): string => {
    return (
        roleDisplayNames[slug]?.subtitle ||
        'Peran kustom yang dibuat sesuai kebutuhan operasional sekolah.'
    );
};

const isProtectedRole = (slug: string): boolean => {
    return ['superadmin', 'admin_ict', 'kaprog', 'ketua_konsentrasi', 'wali_kelas'].includes(slug);
};

// Map cepat slug -> label Bahasa Indonesia
const permissionLabelMap = computed(() => {
    const map: Record<string, string> = {};
    for (const p of props.permissions || []) {
        map[p.name] = p.label || p.name;
    }
    return map;
});

// Kelompokkan permissions berdasarkan properti `group`
const groupedPermissions = computed(() => {
    const groups: Record<string, PermissionItem[]> = {};
    for (const perm of props.permissions || []) {
        const groupName = perm.group || 'Izin Sistem Lainnya';
        if (!groups[groupName]) {
            groups[groupName] = [];
        }
        groups[groupName].push(perm);
    }
    return groups;
});

// Modal & Form State
const showModal = ref(false);
const isEdit = ref(false);
const selectedRoleId = ref<number | null>(null);

const form = useForm({
    name: '',
    permissions: [] as string[],
});

const openCreateModal = () => {
    isEdit.value = false;
    selectedRoleId.value = null;
    form.reset();
    form.clearErrors();
    showModal.value = true;
};

const openEditModal = (role: RoleItem) => {
    isEdit.value = true;
    selectedRoleId.value = role.id;
    form.name = role.name;
    form.permissions = [...(role.permissions || [])];
    form.clearErrors();
    showModal.value = true;
};

const closeModal = () => {
    showModal.value = false;
    form.reset();
    form.clearErrors();
};

const togglePermission = (permName: string) => {
    const idx = form.permissions.indexOf(permName);
    if (idx === -1) {
        form.permissions.push(permName);
    } else {
        form.permissions.splice(idx, 1);
    }
};

const isGroupAllSelected = (items: PermissionItem[]): boolean => {
    return items.every((item) => form.permissions.includes(item.name));
};

const toggleGroup = (items: PermissionItem[]) => {
    const allSelected = isGroupAllSelected(items);
    if (allSelected) {
        const toRemove = new Set(items.map((i) => i.name));
        form.permissions = form.permissions.filter((name) => !toRemove.has(name));
    } else {
        const current = new Set(form.permissions);
        for (const item of items) {
            current.add(item.name);
        }
        form.permissions = Array.from(current);
    }
};

const submitForm = () => {
    if (isEdit.value && selectedRoleId.value) {
        form.put(`/role/${selectedRoleId.value}`, {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    } else {
        form.post('/role', {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    }
};

const deleteRole = (role: RoleItem) => {
    if (confirm(`Apakah Anda yakin ingin menghapus peran "${getRoleTitle(role.name)}"?`)) {
        router.delete(`/role/${role.id}`, { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Kelola Peran & Hak Akses" />

    <div class="p-4 sm:p-6 max-w-7xl mx-auto space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white">
                    Manajemen Peran (Role) & Hak Akses Fitur
                </h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    Atur kewenangan fitur untuk setiap jabatan di sekolah dengan bahasa yang mudah dipahami.
                </p>
            </div>
            <button
                type="button"
                @click="openCreateModal"
                class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-xl text-xs shadow cursor-pointer"
            >
                <Plus class="size-4" />
                <span>Tambah Peran Baru</span>
            </button>
        </div>

        <!-- Flash Notifications -->
        <div
            v-if="flashSuccess"
            class="rounded-xl border border-emerald-200 bg-emerald-50 dark:bg-emerald-950/40 dark:border-emerald-800 px-4 py-3 text-xs font-semibold text-emerald-800 dark:text-emerald-300"
        >
            {{ flashSuccess }}
        </div>
        <div
            v-if="flashError"
            class="rounded-xl border border-rose-200 bg-rose-50 dark:bg-rose-950/40 dark:border-rose-800 px-4 py-3 text-xs font-semibold text-rose-800 dark:text-rose-300"
        >
            {{ flashError }}
        </div>

        <!-- Daftar Role Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div
                v-for="role in roles"
                :key="role.id"
                class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs flex flex-col justify-between gap-4"
            >
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3">
                            <div class="rounded-xl bg-indigo-500/10 p-2.5 text-indigo-600 dark:text-indigo-400 shrink-0 mt-0.5">
                                <ShieldCheck class="size-5" />
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="font-bold text-base text-slate-900 dark:text-white">
                                        {{ getRoleTitle(role.name) }}
                                    </h2>
                                    <span class="rounded-md bg-slate-100 dark:bg-slate-800 px-2 py-0.5 font-mono text-[10px] font-semibold text-slate-500">
                                        {{ role.name }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 leading-relaxed">
                                    {{ getRoleSubtitle(role.name) }}
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0">
                            <button
                                type="button"
                                @click="openEditModal(role)"
                                class="inline-flex items-center gap-1 rounded-lg bg-amber-50 hover:bg-amber-100 dark:bg-amber-950/50 px-2.5 py-1.5 text-xs font-semibold text-amber-700 dark:text-amber-300 transition cursor-pointer"
                            >
                                <Pencil class="size-3.5" />
                                <span>Atur Izin</span>
                            </button>
                            <button
                                v-if="!isProtectedRole(role.name)"
                                type="button"
                                @click="deleteRole(role)"
                                class="inline-flex items-center rounded-lg bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/50 p-1.5 text-rose-600 dark:text-rose-400 transition cursor-pointer"
                                title="Hapus Peran"
                            >
                                <Trash2 class="size-3.5" />
                            </button>
                        </div>
                    </div>

                    <!-- Daftar Badge Izin dalam Bahasa Indonesia -->
                    <div class="border-t border-slate-100 dark:border-slate-800 pt-3">
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-2">
                            Hak Akses Aktif ({{ role.permissions?.length || 0 }} Fitur):
                        </div>
                        <div v-if="role.permissions?.length" class="flex flex-wrap gap-1.5">
                            <span
                                v-for="perm in role.permissions"
                                :key="perm"
                                class="inline-flex items-center rounded-lg border border-indigo-200/70 dark:border-indigo-900/60 bg-indigo-50/70 dark:bg-indigo-950/30 px-2.5 py-1 text-[11px] font-medium text-indigo-800 dark:text-indigo-300"
                            >
                                {{ permissionLabelMap[perm] || perm }}
                            </span>
                        </div>
                        <p v-else class="text-xs italic text-slate-400">
                            Belum ada hak akses fitur yang diaktifkan untuk peran ini.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Tambah / Edit Role dengan Checklist Ramah Pengguna -->
        <Teleport to="body">
            <div
                v-if="showModal"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-xs"
            >
                <div class="flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl">
                    <!-- Modal Header -->
                    <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 px-6 py-4">
                        <div>
                            <h3 class="text-lg font-bold text-slate-900 dark:text-white">
                                {{ isEdit ? `Atur Hak Akses: ${getRoleTitle(form.name)}` : 'Tambah Peran (Role) Baru' }}
                            </h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Centang fitur-fitur yang boleh diakses oleh peran ini.
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="closeModal"
                            class="text-xl leading-none text-slate-400 hover:text-slate-600 cursor-pointer"
                        >
                            &times;
                        </button>
                    </div>

                    <!-- Modal Form Body -->
                    <form @submit.prevent="submitForm" class="flex-1 overflow-y-auto p-6 space-y-5">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                                Kode / Nama Peran *
                            </label>
                            <input
                                v-model="form.name"
                                type="text"
                                :readonly="isEdit && isProtectedRole(form.name)"
                                placeholder="Contoh: petugas_piket"
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-transparent px-3.5 py-2 text-sm dark:text-white focus:border-indigo-500 focus:outline-none read-only:bg-slate-100 dark:read-only:bg-slate-800 read-only:text-slate-500"
                                required
                            />
                            <p v-if="form.errors.name" class="mt-1 text-xs text-rose-500">
                                {{ form.errors.name }}
                            </p>
                        </div>

                        <!-- Grouped Human-Readable Permissions -->
                        <div class="space-y-4">
                            <div
                                v-for="(groupItems, groupTitle) in groupedPermissions"
                                :key="groupTitle"
                                class="rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden"
                            >
                                <!-- Group Header -->
                                <div class="flex items-center justify-between bg-slate-50 dark:bg-slate-800/60 px-4 py-2.5 border-b border-slate-200 dark:border-slate-800">
                                    <span class="text-xs font-bold text-slate-800 dark:text-slate-200">
                                        {{ groupTitle }}
                                    </span>
                                    <button
                                        type="button"
                                        @click="toggleGroup(groupItems)"
                                        class="inline-flex items-center gap-1 text-[11px] font-semibold text-indigo-600 dark:text-indigo-400 hover:underline cursor-pointer"
                                    >
                                        <component
                                            :is="isGroupAllSelected(groupItems) ? CheckSquare : Square"
                                            class="size-3.5"
                                        />
                                        <span>
                                            {{ isGroupAllSelected(groupItems) ? 'Batalkan Semua Modul Ini' : 'Pilih Semua Modul Ini' }}
                                        </span>
                                    </button>
                                </div>

                                <!-- Group Items -->
                                <div class="divide-y divide-slate-100 dark:divide-slate-800/60 p-2 grid grid-cols-1 gap-1">
                                    <label
                                        v-for="perm in groupItems"
                                        :key="perm.id"
                                        class="flex items-start gap-3 rounded-lg p-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/40 transition cursor-pointer"
                                    >
                                        <input
                                            type="checkbox"
                                            :checked="form.permissions.includes(perm.name)"
                                            @change="togglePermission(perm.name)"
                                            class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                        />
                                        <div class="flex-1 min-w-0">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <span class="text-xs font-bold text-slate-900 dark:text-white">
                                                    {{ perm.label || perm.name }}
                                                </span>
                                                <code class="text-[10px] font-mono text-slate-400 bg-slate-100 dark:bg-slate-800 px-1.5 py-0.5 rounded">
                                                    {{ perm.name }}
                                                </code>
                                            </div>
                                            <p v-if="perm.description" class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 leading-relaxed">
                                                {{ perm.description }}
                                            </p>
                                        </div>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </form>

                    <!-- Modal Footer -->
                    <div class="flex items-center justify-between border-t border-slate-100 dark:border-slate-800 px-6 py-4 bg-slate-50/50 dark:bg-slate-900">
                        <span class="text-xs font-semibold text-slate-500">
                            Terpilih: <strong>{{ form.permissions.length }}</strong> izin fitur
                        </span>
                        <div class="flex gap-2">
                            <button
                                type="button"
                                @click="closeModal"
                                class="rounded-xl border border-slate-300 dark:border-slate-700 px-4 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300 cursor-pointer"
                            >
                                Batal
                            </button>
                            <button
                                type="button"
                                :disabled="form.processing"
                                @click="submitForm"
                                class="rounded-xl bg-indigo-600 hover:bg-indigo-700 px-5 py-2 text-xs font-bold text-white shadow-sm disabled:opacity-50 cursor-pointer"
                            >
                                {{ form.processing ? 'Menyimpan...' : 'Simpan Peran & Izin' }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </Teleport>
    </div>
</template>