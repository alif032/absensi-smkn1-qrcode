<script setup>
import { computed } from 'vue';
import { useForm, usePage, Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    alumni: Object,
});

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success);

const form = useForm({
    nama: props.alumni.nama || '',
    nisn: props.alumni.nisn || '',
    nis: props.alumni.nis || '',
    angkatan: props.alumni.angkatan || '',
    jenis_kelamin: props.alumni.jenis_kelamin || 'L',
    tempat_lahir: props.alumni.tempat_lahir || '',
    tanggal_lahir: props.alumni.tanggal_lahir
        ? String(props.alumni.tanggal_lahir).substring(0, 10)
        : '',
    agama: props.alumni.agama || '',
    no_hp_ortu: props.alumni.no_hp_ortu || '',
    catatan_mutasi: props.alumni.catatan_mutasi || '',
});

const submitUpdate = () => {
    form.put(`/akademik/alumni/${props.alumni.id}`, {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head :title="`Detail Alumni - ${alumni.nama}`" />

    <div class="min-h-screen bg-gray-50 dark:bg-gray-900 py-8 px-4 sm:px-6 transition-colors duration-300">
        <div class="max-w-5xl mx-auto space-y-6">

            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4 bg-white dark:bg-gray-800 p-6 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700">
                <div>
                    <h1 class="text-xl font-extrabold text-gray-900 dark:text-white">
                        Profil & Edit Data Alumni
                    </h1>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                        NISN: {{ alumni.nisn }} &bull; NIS: {{ alumni.nis || '-' }}
                    </p>
                </div>

                <Link
                    href="/akademik/alumni"
                    class="inline-flex items-center justify-center px-4 py-2 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 font-semibold rounded-xl text-xs transition"
                >
                    &larr; Kembali ke Daftar Alumni
                </Link>
            </div>

            <!-- Flash Notification -->
            <div
                v-if="flashSuccess"
                class="rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/40 px-4 py-3 text-xs font-semibold text-emerald-800 dark:text-emerald-300"
            >
                {{ flashSuccess }}
            </div>

            <!-- Form Edit Data Alumni -->
            <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700">
                <h3 class="text-sm font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wider mb-4">
                    Form Perubahan Data
                </h3>
                <form @submit.prevent="submitUpdate" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-1">
                                Nama Lengkap *
                            </label>
                            <input
                                v-model="form.nama"
                                type="text"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white rounded-xl text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600 outline-none transition"
                                required
                            />
                            <p v-if="form.errors.nama" class="mt-1 text-xs text-rose-500">{{ form.errors.nama }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-1">
                                NISN (Maks 10 Karakter) *
                            </label>
                            <input
                                v-model="form.nisn"
                                type="text"
                                maxlength="10"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white rounded-xl text-sm font-mono focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600 outline-none transition"
                                required
                            />
                            <p v-if="form.errors.nisn" class="mt-1 text-xs text-rose-500">{{ form.errors.nisn }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-1">
                                NIS (Opsional)
                            </label>
                            <input
                                v-model="form.nis"
                                type="text"
                                maxlength="10"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white rounded-xl text-sm font-mono focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600 outline-none transition"
                            />
                            <p v-if="form.errors.nis" class="mt-1 text-xs text-rose-500">{{ form.errors.nis }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-1">
                                No. HP Orang Tua / Kontak
                            </label>
                            <input
                                v-model="form.no_hp_ortu"
                                type="text"
                                placeholder="Contoh: 081234567890"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white rounded-xl text-sm font-mono focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600 outline-none transition"
                            />
                            <p v-if="form.errors.no_hp_ortu" class="mt-1 text-xs text-rose-500">{{ form.errors.no_hp_ortu }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-1">
                                Jenis Kelamin *
                            </label>
                            <select
                                v-model="form.jenis_kelamin"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white rounded-xl text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600 outline-none transition"
                            >
                                <option value="L">Laki-laki</option>
                                <option value="P">Perempuan</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-1">
                                Agama *
                            </label>
                            <input
                                v-model="form.agama"
                                type="text"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white rounded-xl text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600 outline-none transition"
                                required
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-1">
                                Tempat Lahir *
                            </label>
                            <input
                                v-model="form.tempat_lahir"
                                type="text"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white rounded-xl text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600 outline-none transition"
                                required
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-1">
                                Tanggal Lahir *
                            </label>
                            <input
                                v-model="form.tanggal_lahir"
                                type="date"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white rounded-xl text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600 outline-none transition"
                                required
                            />
                        </div>
                    </div>

                    <div class="flex justify-end pt-4">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-xl text-sm transition cursor-pointer disabled:opacity-50"
                        >
                            {{ form.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
                        </button>
                    </div>
                </form>
            </div>

            <!-- Rekam Jejak / Riwayat Akademik (Snapshot Kelas & Wali Kelas) -->
            <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wider">
                        Rekam Jejak Akademik &amp; Riwayat Wali Kelas
                    </h3>
                    <span class="text-xs font-semibold text-indigo-600 dark:text-indigo-400">
                        Angkatan Masuk: {{ alumni.angkatan || '-' }}
                    </span>
                </div>
                <div class="border border-gray-200 dark:border-gray-700 rounded-xl overflow-hidden">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-gray-50 dark:bg-gray-900/60 text-gray-500 dark:text-gray-400 uppercase">
                            <tr>
                                <th class="py-3 px-4">Tahun Ajaran</th>
                                <th class="py-3 px-4">Kelas (Snapshot)</th>
                                <th class="py-3 px-4">Wali Kelas Saat Itu</th>
                                <th class="py-3 px-4">Status Pembelajaran</th>
                                <th class="py-3 px-4">Catatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700 text-gray-700 dark:text-gray-300">
                            <tr v-for="riwayat in alumni.riwayat_kelas" :key="riwayat.id">
                                <td class="py-3 px-4 font-mono font-bold text-indigo-600 dark:text-indigo-400">
                                    {{ riwayat.tahun_ajaran?.nama || '-' }}
                                </td>
                                <td class="py-3 px-4 font-bold">
                                    {{ riwayat.tingkat_snapshot || riwayat.kelas?.tingkat }} -
                                    {{ riwayat.nama_kelas_snapshot || riwayat.kelas?.nama || 'Kelas Dihapus' }}
                                </td>
                                <td class="py-3 px-4">
                                    {{ riwayat.nama_wali_kelas_snapshot || riwayat.wali_kelas?.nama || '-' }}
                                </td>
                                <td class="py-3 px-4 uppercase font-semibold text-indigo-600 dark:text-indigo-400">
                                    {{ riwayat.status_pembelajaran }}
                                </td>
                                <td class="py-3 px-4 text-gray-500 dark:text-gray-400">
                                    {{ riwayat.catatan || '-' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</template>