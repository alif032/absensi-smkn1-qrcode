<script setup>
import { useForm, Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    alumni: Object,
});

const form = useForm({
    nama: props.alumni.nama || '',
    nisn: props.alumni.nisn || '',
    nis: props.alumni.nis || '',
    jenis_kelamin: props.alumni.jenis_kelamin || 'L',
    tempat_lahir: props.alumni.tempat_lahir || '',
    tanggal_lahir: props.alumni.tanggal_lahir || '',
    agama: props.alumni.agama || '',
    no_hp_ortu: props.alumni.no_hp_ortu || '',
});

const submitUpdate = () => {
    form.put(`/akademik/alumni/${props.alumni.id}`, {
        onSuccess: () => alert('Data alumni berhasil diperbarui!'),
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
                        NISN: {{ alumni.nisn }}
                    </p>
                </div>

                <Link
                    href="/akademik/alumni"
                    class="inline-flex items-center justify-center px-4 py-2 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 font-semibold rounded-xl text-xs transition"
                >
                    &larr; Kembali ke Daftar Alumni
                </Link>
            </div>

            <!-- Form Edit Data Alumni -->
            <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700">
                <h3 class="text-sm font-bold text-gray-800 dark:text-gray-100 uppercase tracking-wider mb-5">
                    Form Perubahan Data
                </h3>

                <form @submit.prevent="submitUpdate" class="space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">

                        <!-- Nama Lengkap -->
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-2">
                                Nama Lengkap
                            </label>
                            <input
                                v-model="form.nama"
                                type="text"
                                class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-xl text-sm bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 placeholder-gray-400 dark:placeholder-gray-500 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition"
                                required
                            />
                            <p v-if="form.errors.nama" class="text-xs text-red-500 mt-1">
                                {{ form.errors.nama }}
                            </p>
                        </div>

                        <!-- NISN -->
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-2">
                                NISN
                            </label>
                            <input
                                v-model="form.nisn"
                                type="text"
                                class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-xl text-sm bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 placeholder-gray-400 dark:placeholder-gray-500 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition"
                                required
                            />
                            <p v-if="form.errors.nisn" class="text-xs text-red-500 mt-1">
                                {{ form.errors.nisn }}
                            </p>
                        </div>

                        <!-- Jenis Kelamin -->
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-2">
                                Jenis Kelamin
                            </label>
                            <select
                                v-model="form.jenis_kelamin"
                                class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-xl text-sm bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition"
                            >
                                <option value="L">Laki-laki</option>
                                <option value="P">Perempuan</option>
                            </select>
                        </div>

                        <!-- Agama -->
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-2">
                                Agama
                            </label>
                            <input
                                v-model="form.agama"
                                type="text"
                                class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-xl text-sm bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition"
                                required
                            />
                        </div>

                        <!-- Tempat Lahir -->
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-2">
                                Tempat Lahir
                            </label>
                            <input
                                v-model="form.tempat_lahir"
                                type="text"
                                class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-xl text-sm bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition"
                                required
                            />
                        </div>

                        <!-- Tanggal Lahir -->
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-2">
                                Tanggal Lahir
                            </label>
                            <input
                                v-model="form.tanggal_lahir"
                                type="date"
                                class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-xl text-sm bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition"
                                required
                            />
                        </div>
                    </div>

                    <!-- Tombol Simpan -->
                    <div class="flex justify-end pt-4 border-t border-gray-100 dark:border-gray-700">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 disabled:bg-indigo-400 dark:disabled:bg-indigo-800 text-white font-semibold rounded-xl text-sm transition shadow-sm disabled:cursor-not-allowed"
                        >
                            {{ form.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
                        </button>
                    </div>
                </form>
            </div>

            <!-- Rekam Jejak / Riwayat Akademik -->
            <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 space-y-4">
                <div>
                    <h3 class="text-sm font-bold text-gray-800 dark:text-gray-100 uppercase tracking-wider">
                        Rekam Jejak Akademik
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                        Riwayat tahun ajaran dan kelas yang pernah diikuti alumni.
                    </p>
                </div>

                <div class="border border-gray-200 dark:border-gray-700 rounded-xl overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-gray-50 dark:bg-gray-900/70 text-gray-500 dark:text-gray-400 uppercase">
                            <tr>
                                <th class="py-3 px-4 font-bold whitespace-nowrap">
                                    Tahun Ajaran
                                </th>
                                <th class="py-3 px-4 font-bold whitespace-nowrap">
                                    Kelas
                                </th>
                                <th class="py-3 px-4 font-bold whitespace-nowrap">
                                    Status Pembelajaran
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            <tr
                                v-for="riwayat in alumni.riwayat_kelas"
                                :key="riwayat.id"
                                class="hover:bg-gray-50 dark:hover:bg-gray-700/40 transition"
                            >
                                <td class="py-3 px-4 font-medium text-gray-700 dark:text-gray-200 whitespace-nowrap">
                                    {{ riwayat.tahun_ajaran?.nama }}
                                    ({{ riwayat.tahun_ajaran?.semester }})
                                </td>

                                <td class="py-3 px-4 text-gray-600 dark:text-gray-300 whitespace-nowrap">
                                    {{ riwayat.kelas?.tingkat }} - {{ riwayat.kelas?.nama }}
                                </td>

                                <td class="py-3 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-indigo-50 dark:bg-indigo-900/40 text-indigo-700 dark:text-indigo-300">
                                        {{ riwayat.status_pembelajaran }}
                                    </span>
                                </td>
                            </tr>

                            <tr v-if="!alumni.riwayat_kelas || alumni.riwayat_kelas.length === 0">
                                <td colspan="3" class="py-8 text-center text-gray-500 dark:text-gray-400">
                                    Belum ada riwayat akademik.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</template>