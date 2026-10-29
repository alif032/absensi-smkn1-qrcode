<script setup>
import { ref, watch } from 'vue';
import { useForm, router, Head } from '@inertiajs/vue3';

const props = defineProps({
    siswaList: {
        type: Object,
        default: () => ({ data: [], links: [] }),
    },
    filters: {
        type: Object,
        default: () => ({ search: '', kelas_id: '' }),
    },
    kelases: {
        type: Array,
        default: () => [],
    },
    konsentrasiKeahlians: {
        type: Array,
        default: () => [],
    },
});

// Filter State
const search = ref(props.filters.search || '');
const selectedKelas = ref(props.filters.kelas_id || '');

// Modal & Form State
const showModal = ref(false);
const isEdit = ref(false);
const selectedSiswaId = ref(null);

const form = useForm({
    nisn: '',
    nis: '',
    nama: '',
    kelas_id: '',
    jenis_kelamin: 'L',
    tempat_lahir: '',
    tanggal_lahir: '',
    agama: 'Islam',
    no_hp_ortu: '',
    status: 'aktif',
});

// Apply Filter Direct Request to Route GET /siswa
const applyFilters = () => {
    router.get(
        '/siswa',
        {
            search: search.value,
            kelas_id: selectedKelas.value,
        },
        {
            preserveState: true,
            replace: true,
        },
    );
};

// Watch filters with debounce for search
let searchTimeout = null;
watch(search, () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        applyFilters();
    }, 400);
});

watch(selectedKelas, () => {
    applyFilters();
});

// Reset Filters
const resetFilters = () => {
    search.value = '';
    selectedKelas.value = '';
    router.get('/siswa', {}, { preserveState: true, replace: true });
};

// Modal Handlers
const openCreateModal = () => {
    isEdit.value = false;
    selectedSiswaId.value = null;
    form.reset();
    form.clearErrors();
    showModal.value = true;
};

const openEditModal = (siswa) => {
    isEdit.value = true;
    selectedSiswaId.value = siswa.id;
    form.clearErrors();

    form.nisn = siswa.nisn || '';
    form.nis = siswa.nis || '';
    form.nama = siswa.nama || '';
    form.kelas_id = siswa.kelas_id || '';
    form.jenis_kelamin = siswa.jenis_kelamin || 'L';
    form.tempat_lahir = siswa.tempat_lahir || '';
    form.tanggal_lahir = siswa.tanggal_lahir
        ? siswa.tanggal_lahir.substring(0, 10)
        : '';
    form.agama = siswa.agama || 'Islam';
    form.no_hp_ortu = siswa.no_hp_ortu || '';
    form.status = siswa.status || 'aktif';

    showModal.value = true;
};

const closeModal = () => {
    showModal.value = false;
    form.reset();
    form.clearErrors();
};

// Form Actions
const submitForm = () => {
    if (isEdit.value) {
        form.put(`/siswa/perbarui/${selectedSiswaId.value}`, {
            onSuccess: () => closeModal(),
        });
    } else {
        form.post('/siswa/simpan', {
            onSuccess: () => closeModal(),
        });
    }
};

const deleteSiswa = (id) => {
    if (confirm('Apakah Anda yakin ingin menghapus data siswa ini?')) {
        router.delete(`/siswa/hapus/${id}`);
    }
};

// Export Excel Trigger
const exportExcel = () => {
    const params = new URLSearchParams({
        search: search.value,
        kelas_id: selectedKelas.value,
    }).toString();

    window.location.href = `/siswa/export-excel?${params}`;
};
</script>

<template>
    <Head title="Data Master Siswa" />

    <div class="mx-auto max-w-7xl space-y-6 p-6">
        <!-- Page Title & Primary Actions -->
        <div
            class="flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-2xl font-bold text-gray-800">
                    Data Master Siswa
                </h1>
                <p class="text-sm text-gray-500">
                    Kelola informasi siswa dan data akademik
                </p>
            </div>
            <div class="flex gap-2">
                <button
                    @click="exportExcel"
                    class="flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white shadow transition hover:bg-emerald-700"
                >
                    <span>Export Excel</span>
                </button>
                <button
                    @click="openCreateModal"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow transition hover:bg-indigo-700"
                >
                    + Tambah Siswa
                </button>
            </div>
        </div>

        <!-- Filter Bar -->
        <div
            class="grid grid-cols-1 gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:grid-cols-3"
        >
            <div>
                <input
                    v-model="search"
                    type="text"
                    placeholder="Cari Nama, NISN, NIS..."
                    class="w-full rounded-lg border px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                />
            </div>
            <div>
                <select
                    v-model="selectedKelas"
                    class="w-full rounded-lg border px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                >
                    <option value="">Semua Kelas</option>
                    <option v-for="k in kelases" :key="k.id" :value="k.id">
                        {{ k.tingkat }} - {{ k.nama }}
                    </option>
                </select>
            </div>
            <div class="flex items-center">
                <button
                    @click="resetFilters"
                    class="w-full rounded-lg bg-gray-100 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-200"
                >
                    Reset Filter
                </button>
            </div>
        </div>

        <!-- Data Table -->
        <div
            class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm"
        >
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr
                            class="border-b border-gray-200 bg-gray-50 text-xs font-semibold tracking-wider text-gray-600 uppercase"
                        >
                            <th class="px-4 py-3">Identitas</th>
                            <th class="px-4 py-3">Kelas</th>
                            <th class="px-4 py-3">Gender</th>
                            <th class="px-4 py-3">TTL</th>
                            <th class="px-4 py-3">No. HP Ortu</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 text-sm">
                        <tr
                            v-for="s in siswaList.data"
                            :key="s.id"
                            class="hover:bg-gray-50/50"
                        >
                            <td class="px-4 py-3">
                                <div class="font-bold text-gray-800">
                                    {{ s.nama }}
                                </div>
                                <div class="text-xs text-gray-500">
                                    NISN: {{ s.nisn }} | NIS: {{ s.nis || '-' }}
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-gray-800">
                                    {{ s.kelas?.nama || '-' }}
                                </div>
                                <div class="text-xs text-gray-500">
                                    Tingkat {{ s.kelas?.tingkat || '-' }}
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    :class="
                                        s.jenis_kelamin === 'L'
                                            ? 'text-blue-600'
                                            : 'text-pink-600'
                                    "
                                    class="font-semibold"
                                >
                                    {{
                                        s.jenis_kelamin === 'L'
                                            ? 'Laki-Laki'
                                            : 'Perempuan'
                                    }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-600">
                                {{ s.tempat_lahir }}, {{ s.tanggal_lahir }}
                            </td>
                            <td class="px-4 py-3 text-gray-600">
                                {{ s.no_hp_ortu || '-' }}
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    class="rounded-full px-2.5 py-0.5 text-xs font-medium capitalize"
                                    :class="{
                                        'bg-emerald-100 text-emerald-800':
                                            s.status === 'aktif',
                                        'bg-blue-100 text-blue-800':
                                            s.status === 'lulus',
                                        'bg-amber-100 text-amber-800':
                                            s.status === 'pindah',
                                        'bg-rose-100 text-rose-800':
                                            s.status === 'keluar' ||
                                            s.status === 'mengundurkan diri',
                                    }"
                                >
                                    {{ s.status }}
                                </span>
                            </td>
                            <td
                                class="space-x-2 px-4 py-3 text-center whitespace-nowrap"
                            >
                                <button
                                    @click="openEditModal(s)"
                                    class="rounded bg-amber-50 px-3 py-1 text-xs font-medium text-amber-600 transition hover:bg-amber-100"
                                >
                                    Edit
                                </button>
                                <button
                                    @click="deleteSiswa(s.id)"
                                    class="rounded bg-rose-50 px-3 py-1 text-xs font-medium text-rose-600 transition hover:bg-rose-100"
                                >
                                    Hapus
                                </button>
                            </td>
                        </tr>
                        <tr
                            v-if="
                                !siswaList.data || siswaList.data.length === 0
                            "
                        >
                            <td
                                colspan="7"
                                class="py-6 text-center text-gray-500"
                            >
                                Tidak ada data siswa ditemukan.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Container -->
            <div
                v-if="siswaList.links && siswaList.links.length > 3"
                class="flex items-center justify-between border-t border-gray-200 p-4 text-sm"
            >
                <div class="text-gray-500">
                    Menampilkan {{ siswaList.from || 0 }} -
                    {{ siswaList.to || 0 }} dari {{ siswaList.total }} data
                </div>
                <div class="flex gap-1">
                    <button
                        v-for="(link, idx) in siswaList.links"
                        :key="idx"
                        @click="
                            link.url &&
                            router.get(
                                link.url,
                                {},
                                { preserveState: true, replace: true },
                            )
                        "
                        v-html="link.label"
                        :disabled="!link.url"
                        class="rounded border px-3 py-1 text-xs transition"
                        :class="{
                            'border-indigo-600 bg-indigo-600 text-white':
                                link.active,
                            'border-gray-300 bg-white text-gray-700 hover:bg-gray-50':
                                !link.active && link.url,
                            'cursor-not-allowed border-gray-200 text-gray-400':
                                !link.url,
                        }"
                    />
                </div>
            </div>
        </div>

        <!-- Form Modal -->
        <Teleport to="body">
            <div
                v-if="showModal"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            >
                <div
                    class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-xl bg-white shadow-xl"
                >
                    <div
                        class="flex items-center justify-between border-b border-gray-100 px-6 py-4"
                    >
                        <h3 class="text-lg font-bold text-gray-800">
                            {{
                                isEdit ? 'Edit Data Siswa' : 'Tambah Siswa Baru'
                            }}
                        </h3>
                        <button
                            @click="closeModal"
                            class="text-xl leading-none text-gray-400 hover:text-gray-600"
                        >
                            &times;
                        </button>
                    </div>

                    <form
                        @submit.prevent="submitForm"
                        class="space-y-4 overflow-y-auto p-6"
                    >
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <!-- NISN -->
                            <div>
                                <label
                                    class="mb-1 block text-xs font-semibold text-gray-700"
                                    >NISN (10 Digit) *</label
                                >
                                <input
                                    v-model="form.nisn"
                                    type="text"
                                    maxlength="10"
                                    class="w-full rounded-lg border px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500"
                                    :class="{
                                        'border-rose-500': form.errors.nisn,
                                    }"
                                />
                                <p
                                    v-if="form.errors.nisn"
                                    class="mt-1 text-xs text-rose-500"
                                >
                                    {{ form.errors.nisn }}
                                </p>
                            </div>

                            <!-- NIS -->
                            <div>
                                <label
                                    class="mb-1 block text-xs font-semibold text-gray-700"
                                    >NIS (Opsional)</label
                                >
                                <input
                                    v-model="form.nis"
                                    type="text"
                                    class="w-full rounded-lg border px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500"
                                    :class="{
                                        'border-rose-500': form.errors.nis,
                                    }"
                                />
                                <p
                                    v-if="form.errors.nis"
                                    class="mt-1 text-xs text-rose-500"
                                >
                                    {{ form.errors.nis }}
                                </p>
                            </div>
                        </div>

                        <!-- Nama -->
                        <div>
                            <label
                                class="mb-1 block text-xs font-semibold text-gray-700"
                                >Nama Lengkap *</label
                            >
                            <input
                                v-model="form.nama"
                                type="text"
                                class="w-full rounded-lg border px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500"
                                :class="{ 'border-rose-500': form.errors.nama }"
                            />
                            <p
                                v-if="form.errors.nama"
                                class="mt-1 text-xs text-rose-500"
                            >
                                {{ form.errors.nama }}
                            </p>
                        </div>

                        <!-- Kelas -->
                        <div>
                            <label
                                class="mb-1 block text-xs font-semibold text-gray-700"
                                >Kelas *</label
                            >
                            <select
                                v-model="form.kelas_id"
                                class="w-full rounded-lg border px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500"
                                :class="{
                                    'border-rose-500': form.errors.kelas_id,
                                }"
                            >
                                <option value="" disabled>Pilih Kelas</option>
                                <option
                                    v-for="k in kelases"
                                    :key="k.id"
                                    :value="k.id"
                                >
                                    {{ k.tingkat }} - {{ k.nama }}
                                </option>
                            </select>
                            <p
                                v-if="form.errors.kelas_id"
                                class="mt-1 text-xs text-rose-500"
                            >
                                {{ form.errors.kelas_id }}
                            </p>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <!-- Tempat Lahir -->
                            <div>
                                <label
                                    class="mb-1 block text-xs font-semibold text-gray-700"
                                    >Tempat Lahir *</label
                                >
                                <input
                                    v-model="form.tempat_lahir"
                                    type="text"
                                    class="w-full rounded-lg border px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500"
                                    :class="{
                                        'border-rose-500':
                                            form.errors.tempat_lahir,
                                    }"
                                />
                                <p
                                    v-if="form.errors.tempat_lahir"
                                    class="mt-1 text-xs text-rose-500"
                                >
                                    {{ form.errors.tempat_lahir }}
                                </p>
                            </div>

                            <!-- Tanggal Lahir -->
                            <div>
                                <label
                                    class="mb-1 block text-xs font-semibold text-gray-700"
                                    >Tanggal Lahir *</label
                                >
                                <input
                                    v-model="form.tanggal_lahir"
                                    type="date"
                                    class="w-full rounded-lg border px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500"
                                    :class="{
                                        'border-rose-500':
                                            form.errors.tanggal_lahir,
                                    }"
                                />
                                <p
                                    v-if="form.errors.tanggal_lahir"
                                    class="mt-1 text-xs text-rose-500"
                                >
                                    {{ form.errors.tanggal_lahir }}
                                </p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <!-- Agama -->
                            <div>
                                <label
                                    class="mb-1 block text-xs font-semibold text-gray-700"
                                    >Agama *</label
                                >
                                <input
                                    v-model="form.agama"
                                    type="text"
                                    class="w-full rounded-lg border px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500"
                                    :class="{
                                        'border-rose-500': form.errors.agama,
                                    }"
                                />
                                <p
                                    v-if="form.errors.agama"
                                    class="mt-1 text-xs text-rose-500"
                                >
                                    {{ form.errors.agama }}
                                </p>
                            </div>

                            <!-- Jenis Kelamin -->
                            <div>
                                <label
                                    class="mb-1 block text-xs font-semibold text-gray-700"
                                    >Jenis Kelamin *</label
                                >
                                <select
                                    v-model="form.jenis_kelamin"
                                    class="w-full rounded-lg border px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500"
                                    :class="{
                                        'border-rose-500':
                                            form.errors.jenis_kelamin,
                                    }"
                                >
                                    <option value="L">Laki-Laki</option>
                                    <option value="P">Perempuan</option>
                                </select>
                                <p
                                    v-if="form.errors.jenis_kelamin"
                                    class="mt-1 text-xs text-rose-500"
                                >
                                    {{ form.errors.jenis_kelamin }}
                                </p>
                            </div>

                            <!-- Status -->
                            <div>
                                <label
                                    class="mb-1 block text-xs font-semibold text-gray-700"
                                    >Status Siswa *</label
                                >
                                <select
                                    v-model="form.status"
                                    class="w-full rounded-lg border px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500"
                                    :class="{
                                        'border-rose-500': form.errors.status,
                                    }"
                                >
                                    <option value="aktif">Aktif</option>
                                    <option value="lulus">Lulus</option>
                                    <option value="pindah">Pindah</option>
                                    <option value="mengundurkan diri">
                                        Mengundurkan Diri
                                    </option>
                                    <option value="keluar">Keluar</option>
                                </select>
                                <p
                                    v-if="form.errors.status"
                                    class="mt-1 text-xs text-rose-500"
                                >
                                    {{ form.errors.status }}
                                </p>
                            </div>
                        </div>

                        <!-- No. HP Ortu -->
                        <div>
                            <label
                                class="mb-1 block text-xs font-semibold text-gray-700"
                                >No. HP Orang Tua / Wali</label
                            >
                            <input
                                v-model="form.no_hp_ortu"
                                type="text"
                                placeholder="081234567890"
                                class="w-full rounded-lg border px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500"
                                :class="{
                                    'border-rose-500': form.errors.no_hp_ortu,
                                }"
                            />
                            <p
                                v-if="form.errors.no_hp_ortu"
                                class="mt-1 text-xs text-rose-500"
                            >
                                {{ form.errors.no_hp_ortu }}
                            </p>
                        </div>

                        <!-- Modal Actions -->
                        <div
                            class="flex justify-end gap-3 border-t border-gray-100 pt-4"
                        >
                            <button
                                type="button"
                                @click="closeModal"
                                class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700 disabled:opacity-50"
                            >
                                {{
                                    form.processing ? 'Menyimpan...' : 'Simpan'
                                }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>
    </div>
</template>
