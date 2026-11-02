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
    jenis_kelamin: props.alumni.jenis_kelamin || 'L',
    tempat_lahir: props.alumni.tempat_lahir || '',
    tanggal_lahir: props.alumni.tanggal_lahir
        ? String(props.alumni.tanggal_lahir).substring(0, 10)
        : '',
    agama: props.alumni.agama || '',
    no_hp_ortu: props.alumni.no_hp_ortu || '',
});

const submitUpdate = () => {
    form.put(`/akademik/alumni/${props.alumni.id}`, {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head :title="`Detail Alumni - ${alumni.nama}`" />

    <div class="py-8 px-6 max-w-5xl mx-auto space-y-6">
        <div class="flex justify-between items-center bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
            <div>
                <h1 class="text-xl font-extrabold text-gray-900">Profil & Edit Data Alumni</h1>
                <p class="text-xs text-gray-500 mt-0.5">NISN: {{ alumni.nisn }} &bull; NIS: {{ alumni.nis || '-' }}</p>
            </div>
            <Link href="/akademik/alumni" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold rounded-xl text-xs transition">
                &larr; Kembali ke Daftar Alumni
            </Link>
        </div>

        <div
            v-if="flashSuccess"
            class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800"
        >
            {{ flashSuccess }}
        </div>

        <!-- Form Edit Data Alumni -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
            <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wider mb-4">Form Perubahan Data</h3>
            <form @submit.prevent="submitUpdate" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Nama Lengkap *</label>
                        <input v-model="form.nama" type="text" class="w-full px-4 py-2 border rounded-xl text-sm" required />
                        <p v-if="form.errors.nama" class="mt-1 text-xs text-rose-500">{{ form.errors.nama }}</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">NISN (Maks 10 Karakter) *</label>
                        <input v-model="form.nisn" type="text" maxlength="10" class="w-full px-4 py-2 border rounded-xl text-sm font-mono" required />
                        <p v-if="form.errors.nisn" class="mt-1 text-xs text-rose-500">{{ form.errors.nisn }}</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">NIS (Opsional)</label>
                        <input v-model="form.nis" type="text" maxlength="10" class="w-full px-4 py-2 border rounded-xl text-sm font-mono" />
                        <p v-if="form.errors.nis" class="mt-1 text-xs text-rose-500">{{ form.errors.nis }}</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">No. HP Orang Tua / Kontak</label>
                        <input v-model="form.no_hp_ortu" type="text" placeholder="Contoh: 081234567890" class="w-full px-4 py-2 border rounded-xl text-sm font-mono" />
                        <p v-if="form.errors.no_hp_ortu" class="mt-1 text-xs text-rose-500">{{ form.errors.no_hp_ortu }}</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Jenis Kelamin *</label>
                        <select v-model="form.jenis_kelamin" class="w-full px-4 py-2 border rounded-xl text-sm">
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Agama *</label>
                        <input v-model="form.agama" type="text" class="w-full px-4 py-2 border rounded-xl text-sm" required />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Tempat Lahir *</label>
                        <input v-model="form.tempat_lahir" type="text" class="w-full px-4 py-2 border rounded-xl text-sm" required />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Tanggal Lahir *</label>
                        <input v-model="form.tanggal_lahir" type="date" class="w-full px-4 py-2 border rounded-xl text-sm" required />
                    </div>
                </div>
                <div class="flex justify-end pt-4">
                    <button type="submit" :disabled="form.processing" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-xl text-sm transition cursor-pointer">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Rekam Jejak / Riwayat Akademik -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 space-y-3">
            <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wider">Rekam Jejak Akademik</h3>
            <div class="border rounded-xl overflow-hidden">
                <table class="w-full text-left text-xs">
                    <thead class="bg-gray-50 text-gray-500 uppercase">
                        <tr>
                            <th class="py-3 px-4">Tahun Ajaran</th>
                            <th class="py-3 px-4">Kelas</th>
                            <th class="py-3 px-4">Status Pembelajaran</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="riwayat in alumni.riwayat_kelas" :key="riwayat.id">
                            <td class="py-3 px-4 font-medium">{{ riwayat.tahun_ajaran?.nama }} ({{ riwayat.tahun_ajaran?.semester }})</td>
                            <td class="py-3 px-4">{{ riwayat.kelas?.tingkat }} - {{ riwayat.kelas?.nama }}</td>
                            <td class="py-3 px-4 uppercase font-semibold text-indigo-600">{{ riwayat.status_pembelajaran }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>