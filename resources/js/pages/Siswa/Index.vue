<script setup>
import { ref, watch } from 'vue'
import { useForm, router, Head } from '@inertiajs/vue3'

const props = defineProps({
    siswaList: {
        type: Object,
        default: () => ({ data: [], links: [] })
    },
    filters: {
        type: Object,
        default: () => ({ search: '', kelas_id: '', jurusan_id: '' })
    },
    kelases: {
        type: Array,
        default: () => []
    },
    jurusans: {
        type: Array,
        default: () => []
    }
})

// Filter State
const search = ref(props.filters.search || '')
const selectedKelas = ref(props.filters.kelas_id || '')
const selectedJurusan = ref(props.filters.jurusan_id || '')

// Modal & Form State
const showModal = ref(false)
const isEdit = ref(false)
const selectedSiswaId = ref(null)

const form = useForm({
    nisn: '',
    nis: '',
    nama: '',
    kelas_id: '',
    jurusan_id: '',
    jenis_kelamin: 'L',
    no_hp_ortu: '',
    status: 'aktif',
    barcode_code: ''
})

// Apply Filter Direct Request to Route GET /siswa
const applyFilters = () => {
    router.get('/siswa', {
        search: search.value,
        kelas_id: selectedKelas.value,
        jurusan_id: selectedJurusan.value
    }, {
        preserveState: true,
        replace: true
    })
}

// Watch filters with debounce for search
let searchTimeout = null
watch(search, () => {
    clearTimeout(searchTimeout)
    searchTimeout = setTimeout(() => {
        applyFilters()
    }, 400)
})

watch([selectedKelas, selectedJurusan], () => {
    applyFilters()
})

// Reset Filters
const resetFilters = () => {
    search.value = ''
    selectedKelas.value = ''
    selectedJurusan.value = ''
    router.get('/siswa', {}, { preserveState: true, replace: true })
}

// Modal Handlers
const openCreateModal = () => {
    isEdit.value = false
    selectedSiswaId.value = null
    form.reset()
    form.clearErrors()
    showModal.value = true
}

const openEditModal = (siswa) => {
    isEdit.value = true
    selectedSiswaId.value = siswa.id
    form.clearErrors()
    
    form.nisn = siswa.nisn || ''
    form.nis = siswa.nis || ''
    form.nama = siswa.nama || ''
    form.kelas_id = siswa.kelas_id || ''
    form.jurusan_id = siswa.jurusan_id || ''
    form.jenis_kelamin = siswa.jenis_kelamin || 'L'
    form.no_hp_ortu = siswa.no_hp_ortu || ''
    form.status = siswa.status || 'aktif'
    form.barcode_code = siswa.barcode_code || ''
    
    showModal.value = true
}

const closeModal = () => {
    showModal.value = false
    form.reset()
    form.clearErrors()
}

// Form Actions (Direct Endpoint Matching routes/web.php)
const submitForm = () => {
    if (isEdit.value) {
        form.put(`/siswa/perbarui/${selectedSiswaId.value}`, {
            onSuccess: () => closeModal()
        })
    } else {
        form.post('/siswa/simpan', {
            onSuccess: () => closeModal()
        })
    }
}

const deleteSiswa = (id) => {
    if (confirm('Apakah Anda yakin ingin menghapus data siswa ini?')) {
        router.delete(`/siswa/hapus/${id}`)
    }
}

// Export Excel Trigger
const exportExcel = () => {
    const params = new URLSearchParams({
        search: search.value,
        kelas_id: selectedKelas.value,
        jurusan_id: selectedJurusan.value
    }).toString()
    
    window.location.href = `/siswa/export-excel?${params}`
}
</script>

<template>
    <Head title="Data Master Siswa" />

    <div class="p-6 max-w-7xl mx-auto space-y-6">
        <!-- Page Title & Primary Actions -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Data Master Siswa</h1>
                <p class="text-sm text-gray-500">Kelola informasi siswa, barcode, dan data wali murid</p>
            </div>
            <div class="flex gap-2">
                <button
                    @click="exportExcel"
                    class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-medium rounded-lg text-sm shadow transition flex items-center gap-2"
                >
                    <span>Export Excel</span>
                </button>
                <button
                    @click="openCreateModal"
                    class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg text-sm shadow transition"
                >
                    + Tambah Siswa
                </button>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-200 grid grid-cols-1 sm:grid-cols-4 gap-3">
            <div>
                <input
                    v-model="search"
                    type="text"
                    placeholder="Cari Nama, NISN, NIS, Barcode..."
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                />
            </div>
            <div>
                <select
                    v-model="selectedKelas"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                >
                    <option value="">Semua Kelas</option>
                    <option v-for="k in kelases" :key="k.id" :value="k.id">
                        {{ k.tingkat }} - {{ k.nama }}
                    </option>
                </select>
            </div>
            <div>
                <select
                    v-model="selectedJurusan"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                >
                    <option value="">Semua Jurusan</option>
                    <option v-for="j in jurusans" :key="j.id" :value="j.id">
                        {{ j.kode }} - {{ j.nama }}
                    </option>
                </select>
            </div>
            <div class="flex items-center">
                <button
                    @click="resetFilters"
                    class="w-full py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg transition"
                >
                    Reset Filter
                </button>
            </div>
        </div>

        <!-- Data Table -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-200 text-xs font-semibold text-gray-600 uppercase tracking-wider">
                            <th class="py-3 px-4">Identitas</th>
                            <th class="py-3 px-4">Kelas & Jurusan</th>
                            <th class="py-3 px-4">Gender</th>
                            <th class="py-3 px-4">No. HP Ortu</th>
                            <th class="py-3 px-4">Barcode</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 text-sm">
                        <tr v-for="s in siswaList.data" :key="s.id" class="hover:bg-gray-50/50">
                            <td class="py-3 px-4">
                                <div class="font-bold text-gray-800">{{ s.nama }}</div>
                                <div class="text-xs text-gray-500">NISN: {{ s.nisn }} | NIS: {{ s.nis || '-' }}</div>
                            </td>
                            <td class="py-3 px-4">
                                <div class="text-gray-800 font-medium">{{ s.kelas?.nama || '-' }}</div>
                                <div class="text-xs text-gray-500">{{ s.jurusan?.kode || '-' }}</div>
                            </td>
                            <td class="py-3 px-4">
                                <span :class="s.jenis_kelamin === 'L' ? 'text-blue-600' : 'text-pink-600'" class="font-semibold">
                                    {{ s.jenis_kelamin === 'L' ? 'Laki-Laki' : 'Perempuan' }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-gray-600">
                                {{ s.no_hp_ortu || '-' }}
                            </td>
                            <td class="py-3 px-4 font-mono text-xs bg-gray-50 rounded">
                                {{ s.barcode_code || s.nisn }}
                            </td>
                            <td class="py-3 px-4">
                                <span
                                    class="px-2.5 py-0.5 text-xs font-medium rounded-full capitalize"
                                    :class="{
                                        'bg-emerald-100 text-emerald-800': s.status === 'aktif',
                                        'bg-blue-100 text-blue-800': s.status === 'lulus',
                                        'bg-amber-100 text-amber-800': s.status === 'pindah',
                                        'bg-rose-100 text-rose-800': s.status === 'do'
                                    }"
                                >
                                    {{ s.status }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center space-x-2 whitespace-nowrap">
                                <button
                                    @click="openEditModal(s)"
                                    class="px-3 py-1 bg-amber-50 text-amber-600 hover:bg-amber-100 font-medium rounded text-xs transition"
                                >
                                    Edit
                                </button>
                                <button
                                    @click="deleteSiswa(s.id)"
                                    class="px-3 py-1 bg-rose-50 text-rose-600 hover:bg-rose-100 font-medium rounded text-xs transition"
                                >
                                    Hapus
                                </button>
                            </td>
                        </tr>
                        <tr v-if="!siswaList.data || siswaList.data.length === 0">
                            <td colspan="7" class="py-6 text-center text-gray-500">
                                Tidak ada data siswa ditemukan.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Container -->
            <div v-if="siswaList.links && siswaList.links.length > 3" class="p-4 border-t border-gray-200 flex justify-between items-center text-sm">
                <div class="text-gray-500">
                    Menampilkan {{ siswaList.from || 0 }} - {{ siswaList.to || 0 }} dari {{ siswaList.total }} data
                </div>
                <div class="flex gap-1">
                    <button
                        v-for="(link, idx) in siswaList.links"
                        :key="idx"
                        @click="link.url && router.get(link.url, {}, { preserveState: true, replace: true })"
                        v-html="link.label"
                        :disabled="!link.url"
                        class="px-3 py-1 text-xs rounded border transition"
                        :class="{
                            'bg-indigo-600 text-white border-indigo-600': link.active,
                            'bg-white text-gray-700 hover:bg-gray-50 border-gray-300': !link.active && link.url,
                            'text-gray-400 border-gray-200 cursor-not-allowed': !link.url
                        }"
                    />
                </div>
            </div>
        </div>

        <!-- Form Modal -->
        <Teleport to="body">
            <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="bg-white rounded-xl shadow-xl w-full max-w-2xl overflow-hidden max-h-[90vh] flex flex-col">
                    <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
                        <h3 class="text-lg font-bold text-gray-800">
                            {{ isEdit ? 'Edit Data Siswa' : 'Tambah Siswa Baru' }}
                        </h3>
                        <button @click="closeModal" class="text-gray-400 hover:text-gray-600 text-xl leading-none">&times;</button>
                    </div>

                    <form @submit.prevent="submitForm" class="p-6 overflow-y-auto space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- NISN -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">NISN (10 Digit) *</label>
                                <input
                                    v-model="form.nisn"
                                    type="text"
                                    maxlength="10"
                                    class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-indigo-500"
                                    :class="{ 'border-rose-500': form.errors.nisn }"
                                />
                                <p v-if="form.errors.nisn" class="mt-1 text-xs text-rose-500">{{ form.errors.nisn }}</p>
                            </div>

                            <!-- NIS -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">NIS (Opsional)</label>
                                <input
                                    v-model="form.nis"
                                    type="text"
                                    class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-indigo-500"
                                    :class="{ 'border-rose-500': form.errors.nis }"
                                />
                                <p v-if="form.errors.nis" class="mt-1 text-xs text-rose-500">{{ form.errors.nis }}</p>
                            </div>
                        </div>

                        <!-- Nama -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Nama Lengkap *</label>
                            <input
                                v-model="form.nama"
                                type="text"
                                class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-indigo-500"
                                :class="{ 'border-rose-500': form.errors.nama }"
                            />
                            <p v-if="form.errors.nama" class="mt-1 text-xs text-rose-500">{{ form.errors.nama }}</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- Kelas -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Kelas *</label>
                                <select
                                    v-model="form.kelas_id"
                                    class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-indigo-500"
                                    :class="{ 'border-rose-500': form.errors.kelas_id }"
                                >
                                    <option value="" disabled>Pilih Kelas</option>
                                    <option v-for="k in kelases" :key="k.id" :value="k.id">
                                        {{ k.tingkat }} - {{ k.nama }}
                                    </option>
                                </select>
                                <p v-if="form.errors.kelas_id" class="mt-1 text-xs text-rose-500">{{ form.errors.kelas_id }}</p>
                            </div>

                            <!-- Jurusan -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Jurusan *</label>
                                <select
                                    v-model="form.jurusan_id"
                                    class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-indigo-500"
                                    :class="{ 'border-rose-500': form.errors.jurusan_id }"
                                >
                                    <option value="" disabled>Pilih Jurusan</option>
                                    <option v-for="j in jurusans" :key="j.id" :value="j.id">
                                        {{ j.kode }} - {{ j.nama }}
                                    </option>
                                </select>
                                <p v-if="form.errors.jurusan_id" class="mt-1 text-xs text-rose-500">{{ form.errors.jurusan_id }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- Jenis Kelamin -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Jenis Kelamin *</label>
                                <select
                                    v-model="form.jenis_kelamin"
                                    class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-indigo-500"
                                    :class="{ 'border-rose-500': form.errors.jenis_kelamin }"
                                >
                                    <option value="L">Laki-Laki</option>
                                    <option value="P">Perempuan</option>
                                </select>
                                <p v-if="form.errors.jenis_kelamin" class="mt-1 text-xs text-rose-500">{{ form.errors.jenis_kelamin }}</p>
                            </div>

                            <!-- Status -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Status Siswa *</label>
                                <select
                                    v-model="form.status"
                                    class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-indigo-500"
                                    :class="{ 'border-rose-500': form.errors.status }"
                                >
                                    <option value="aktif">Aktif</option>
                                    <option value="lulus">Lulus</option>
                                    <option value="pindah">Pindah</option>
                                    <option value="do">Drop Out (DO)</option>
                                </select>
                                <p v-if="form.errors.status" class="mt-1 text-xs text-rose-500">{{ form.errors.status }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- No. HP Ortu -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">No. HP Orang Tua / Wali</label>
                                <input
                                    v-model="form.no_hp_ortu"
                                    type="text"
                                    placeholder="081234567890"
                                    class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-indigo-500"
                                    :class="{ 'border-rose-500': form.errors.no_hp_ortu }"
                                />
                                <p v-if="form.errors.no_hp_ortu" class="mt-1 text-xs text-rose-500">{{ form.errors.no_hp_ortu }}</p>
                            </div>

                            <!-- Barcode Code -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Kode Barcode (Default = NISN)</label>
                                <input
                                    v-model="form.barcode_code"
                                    type="text"
                                    placeholder="Kosongkan jika samakan NISN"
                                    class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-indigo-500"
                                    :class="{ 'border-rose-500': form.errors.barcode_code }"
                                />
                                <p v-if="form.errors.barcode_code" class="mt-1 text-xs text-rose-500">{{ form.errors.barcode_code }}</p>
                            </div>
                        </div>

                        <!-- Modal Actions -->
                        <div class="flex justify-end gap-3 pt-4 border-t border-gray-100">
                            <button
                                type="button"
                                @click="closeModal"
                                class="px-4 py-2 border border-gray-300 rounded-lg text-sm text-gray-700 hover:bg-gray-50 font-medium"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium transition disabled:opacity-50"
                            >
                                {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>
    </div>
</template>