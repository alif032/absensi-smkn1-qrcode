<script setup>
import { Head, useForm, router } from '@inertiajs/vue3'

defineProps({
    kelasList: Array,
    jurusanList: Array
})

const formJurusan = useForm({
    nama: '',
    kode: ''
})

const formKelas = useForm({
    nama: '',
    tingkat: 'X',
    jurusan_id: ''
})

const submitJurusan = () => {
    // Menggunakan URL string langsung sesuai web.php
    formJurusan.post('/kelas-jurusan/jurusan', {
        onSuccess: () => formJurusan.reset()
    })
}

const submitKelas = () => {
    // Menggunakan URL string langsung sesuai web.php
    formKelas.post('/kelas-jurusan/kelas', {
        onSuccess: () => formKelas.reset()
    })
}

const deleteKelas = (id) => {
    if (confirm('Apakah Anda yakin ingin menghapus kelas ini?')) {
        // Template literal untuk URL dinamis id
        router.delete(`/kelas-jurusan/kelas/${id}`)
    }
}
</script>

<template>
    <Head title="Kelas & Jurusan" />

    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Kelola Kelas & Jurusan</h1>
            <p class="mt-1 text-sm text-slate-500">Manajemen struktur akademik dan pengelompokan tingkatan siswa.</p>
        </div>

        <div class="grid grid-cols-1 gap-8 lg:grid-cols-2">
            <!-- Jurusan Section -->
            <div class="space-y-4">
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="font-bold text-slate-900">Tambah Jurusan Baru</h3>
                    <form @submit.prevent="submitJurusan" class="mt-4 space-y-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-700">Nama Jurusan</label>
                            <input v-model="formJurusan.nama" type="text" placeholder="Contoh: Rekayasa Perangkat Lunak" class="mt-1 w-full rounded-lg border border-slate-300 p-2 text-sm focus:border-indigo-500 focus:outline-none" required />
                            <span v-if="formJurusan.errors.nama" class="text-xs text-rose-600">{{ formJurusan.errors.nama }}</span>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700">Kode Jurusan</label>
                            <input v-model="formJurusan.kode" type="text" placeholder="Contoh: RPL" class="mt-1 w-full rounded-lg border border-slate-300 p-2 text-sm focus:border-indigo-500 focus:outline-none" required />
                            <span v-if="formJurusan.errors.kode" class="text-xs text-rose-600">{{ formJurusan.errors.kode }}</span>
                        </div>
                        <button type="submit" :disabled="formJurusan.processing" class="w-full rounded-lg bg-indigo-600 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-50">
                            {{ formJurusan.processing ? 'Menyimpan...' : 'Simpan Jurusan' }}
                        </button>
                    </form>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                    <table class="w-full text-left text-sm text-slate-600">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Kode</th>
                                <th class="px-4 py-3">Nama Jurusan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="j in jurusanList" :key="j.id" class="hover:bg-slate-50/50">
                                <td class="px-4 py-3 font-mono font-bold text-indigo-600">{{ j.kode }}</td>
                                <td class="px-4 py-3 font-medium text-slate-800">{{ j.nama }}</td>
                            </tr>
                            <tr v-if="!jurusanList?.length">
                                <td colspan="2" class="px-4 py-6 text-center text-slate-400">Belum ada jurusan.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Kelas Section -->
            <div class="space-y-4">
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="font-bold text-slate-900">Tambah Kelas Baru</h3>
                    <form @submit.prevent="submitKelas" class="mt-4 space-y-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-700">Tingkat</label>
                            <select v-model="formKelas.tingkat" class="mt-1 w-full rounded-lg border border-slate-300 p-2 text-sm focus:border-indigo-500 focus:outline-none" required>
                                <option value="X">X</option>
                                <option value="XI">XI</option>
                                <option value="XII">XII</option>
                            </select>
                            <span v-if="formKelas.errors.tingkat" class="text-xs text-rose-600">{{ formKelas.errors.tingkat }}</span>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700">Nama Kelas</label>
                            <input v-model="formKelas.nama" type="text" placeholder="Contoh: XII RPL 1" class="mt-1 w-full rounded-lg border border-slate-300 p-2 text-sm focus:border-indigo-500 focus:outline-none" required />
                            <span v-if="formKelas.errors.nama" class="text-xs text-rose-600">{{ formKelas.errors.nama }}</span>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700">Jurusan</label>
                            <select v-model="formKelas.jurusan_id" class="mt-1 w-full rounded-lg border border-slate-300 p-2 text-sm focus:border-indigo-500 focus:outline-none" required>
                                <option value="" disabled selected>Pilih Jurusan</option>
                                <option v-for="j in jurusanList" :key="j.id" :value="j.id">{{ j.nama }} ({{ j.kode }})</option>
                            </select>
                            <span v-if="formKelas.errors.jurusan_id" class="text-xs text-rose-600">{{ formKelas.errors.jurusan_id }}</span>
                        </div>
                        <button type="submit" :disabled="formKelas.processing" class="w-full rounded-lg bg-indigo-600 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-50">
                            {{ formKelas.processing ? 'Menyimpan...' : 'Simpan Kelas' }}
                        </button>
                    </form>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                    <table class="w-full text-left text-sm text-slate-600">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Nama Kelas</th>
                                <th class="px-4 py-3">Tingkat</th>
                                <th class="px-4 py-3">Jurusan</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="k in kelasList" :key="k.id" class="hover:bg-slate-50/50">
                                <td class="px-4 py-3 font-semibold text-slate-800">{{ k.nama }}</td>
                                <td class="px-4 py-3 font-medium text-slate-600">{{ k.tingkat }}</td>
                                <td class="px-4 py-3 text-slate-500">{{ k.jurusan?.kode ?? '-' }}</td>
                                <td class="px-4 py-3 text-right">
                                    <button @click="deleteKelas(k.id)" class="text-xs font-semibold text-rose-600 hover:text-rose-900">Hapus</button>
                                </td>
                            </tr>
                            <tr v-if="!kelasList?.length">
                                <td colspan="4" class="px-4 py-6 text-center text-slate-400">Belum ada kelas.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</template>