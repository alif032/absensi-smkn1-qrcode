<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ShieldAlert, LogOut, Home, RefreshCw } from 'lucide-vue-next';
import { computed, ref } from 'vue';

defineOptions({ layout: undefined });

const page = usePage();
const user = computed(() => (page.props.auth as any)?.user);

const isLoggingOut = ref(false);
const isChecking = ref(false);

const handleLogout = () => {
    isLoggingOut.value = true;
    router.post(
        '/logout',
        {},
        {
            onFinish: () => {
                isLoggingOut.value = false;
            },
        },
    );
};

const checkStatusAgain = () => {
    isChecking.value = true;
    router.get(
        '/dashboard',
        {},
        {
            onFinish: () => {
                isChecking.value = false;
            },
        },
    );
};
</script>

<template>
    <Head title="Akses Belum Aktif" />

    <div class="min-h-screen w-full bg-slate-50 dark:bg-slate-950 flex items-center justify-center p-4">
        <div class="w-full max-w-md rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-6 sm:p-8 shadow-xl text-center space-y-6">
            <!-- Icon Warning -->
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-amber-500/10 border border-amber-500/20 text-amber-600 dark:text-amber-400">
                <ShieldAlert class="h-8 w-8" />
            </div>

            <!-- Text Info -->
            <div class="space-y-2">
                <span class="inline-block rounded-full bg-amber-100 dark:bg-amber-950/60 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-amber-700 dark:text-amber-300">
                    Akses Terbatas (403)
                </span>
                <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                    Peran / Jabatan Belum Aktif
                </h1>
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
                    Akun Anda saat ini tidak memiliki jabatan/peran aktif di sistem presensi. Silakan hubungi Administrator.
                </p>
            </div>

            <!-- Identitas Akun yang Sedang Login -->
            <div
                v-if="user"
                class="rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50 p-3.5 text-left text-xs space-y-1"
            >
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                    Sedang Masuk Sebagai:
                </div>
                <div class="font-bold text-slate-900 dark:text-white truncate">
                    {{ user.name }}
                </div>
                <div class="font-mono text-slate-500 dark:text-slate-400 truncate">
                    {{ user.email }}
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="space-y-2.5 pt-1">
                <button
                    type="button"
                    :disabled="isLoggingOut"
                    @click="handleLogout"
                    class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-rose-600 hover:bg-rose-700 px-5 py-3 text-xs sm:text-sm font-bold text-white shadow-md shadow-rose-600/20 transition disabled:opacity-50 cursor-pointer"
                >
                    <LogOut class="h-4 w-4" />
                    <span>{{ isLoggingOut ? 'Mengeluarkan Akun...' : 'Logout & Ganti Akun' }}</span>
                </button>

                <div class="grid grid-cols-2 gap-2.5">
                    <button
                        type="button"
                        :disabled="isChecking"
                        @click="checkStatusAgain"
                        class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 px-3 py-2.5 text-xs font-semibold text-slate-700 dark:text-slate-200 transition cursor-pointer"
                    >
                        <RefreshCw class="h-3.5 w-3.5" :class="{ 'animate-spin': isChecking }" />
                        <span>Cek Ulang Akses</span>
                    </button>

                    <Link
                        href="/"
                        class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 px-3 py-2.5 text-xs font-semibold text-slate-700 dark:text-slate-200 transition"
                    >
                        <Home class="h-3.5 w-3.5" />
                        <span>Ke Beranda</span>
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>