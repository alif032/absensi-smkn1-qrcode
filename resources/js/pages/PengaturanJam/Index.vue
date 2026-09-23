<script setup>
import { Head, useForm, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'

const props = defineProps({
    pengaturan: Object
})

const page = usePage()
const flashSuccess = computed(() => page.props.flash?.success)

const form = useForm({
    jam_masuk: props.pengaturan?.jam_masuk || '07:00',
    jam_pulang: props.pengaturan?.jam_pulang || '15:30',
    jam_batas_pulang: props.pengaturan?.jam_batas_pulang || '18:00', // <-- Tambahkan ini
    toleransi_terlambat_menit: props.pengaturan?.toleransi_terlambat_menit ?? 0
})

const submit = () => {
    form.post('/pengaturan-jam/perbarui', {
        preserveScroll: true,
    })
}
</script>

<template>
    <Head title="Pengaturan Jam" />

    <div class="max-w-3xl space-y-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Pengaturan Jam Operasional</h1>
            <p class="mt-1 text-sm text-slate-500">Konfigurasi jadwal waktu presensi masuk, jam pulang, dan batas toleransi keterlambatan.</p>
        </div>

        <div v-if="flashSuccess" class="rounded-lg bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
            {{ flashSuccess }}
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <form @submit.prevent="submit" class="space-y-6">
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <!-- Jam Masuk -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-700">Jam Batas Masuk</label>
                        <input 
                            v-model="form.jam_masuk" 
                            type="time" 
                            :class="[
                                'mt-2 w-full rounded-lg border p-2.5 text-sm font-mono focus:outline-none',
                                form.errors.jam_masuk ? 'border-rose-500 focus:border-rose-500' : 'border-slate-300 focus:border-indigo-500'
                            ]" 
                            required 
                        />
                        <p v-if="form.errors.jam_masuk" class="mt-1 text-xs text-rose-500">{{ form.errors.jam_masuk }}</p>
                        <p v-else class="mt-1.5 text-xs text-slate-500">Scan setelah jam ini dicatat sebagai <strong>Terlambat</strong>.</p>
                    </div>

                    <!-- Jam Pulang -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-700">Jam Buka Absen Pulang</label>
                        <input 
                            v-model="form.jam_pulang" 
                            type="time" 
                            :class="[
                                'mt-2 w-full rounded-lg border p-2.5 text-sm font-mono focus:outline-none',
                                form.errors.jam_pulang ? 'border-rose-500 focus:border-rose-500' : 'border-slate-300 focus:border-indigo-500'
                            ]" 
                            required 
                        />
                        <p v-if="form.errors.jam_pulang" class="mt-1 text-xs text-rose-500">{{ form.errors.jam_pulang }}</p>
                        <p v-else class="mt-1.5 text-xs text-slate-500">Scan pulang tidak diizinkan sebelum waktu ini.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <!-- Jam Batas Akhir Pulang (Baru Ditambahkan) -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-700">Jam Batas Akhir Pulang</label>
                        <input 
                            v-model="form.jam_batas_pulang" 
                            type="time" 
                            :class="[
                                'mt-2 w-full rounded-lg border p-2.5 text-sm font-mono focus:outline-none',
                                form.errors.jam_batas_pulang ? 'border-rose-500 focus:border-rose-500' : 'border-slate-300 focus:border-indigo-500'
                            ]" 
                            required 
                        />
                        <p v-if="form.errors.jam_batas_pulang" class="mt-1 text-xs text-rose-500">{{ form.errors.jam_batas_pulang }}</p>
                        <p v-else class="mt-1.5 text-xs text-slate-500">Batas maksimal sistem menerima absen pulang.</p>
                    </div>

                    <!-- Toleransi -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-700">Toleransi Keterlambatan (Menit)</label>
                        <div class="relative mt-2">
                            <input 
                                v-model="form.toleransi_terlambat_menit" 
                                type="number" 
                                min="0" 
                                :class="[
                                    'w-full rounded-lg border p-2.5 text-sm focus:outline-none',
                                    form.errors.toleransi_terlambat_menit ? 'border-rose-500 focus:border-rose-500' : 'border-slate-300 focus:border-indigo-500'
                                ]" 
                                required 
                            />
                            <span class="absolute inset-y-0 right-3 flex items-center text-xs text-slate-400 font-semibold">Menit</span>
                        </div>
                        <p v-if="form.errors.toleransi_terlambat_menit" class="mt-1 text-xs text-rose-500">{{ form.errors.toleransi_terlambat_menit }}</p>
                    </div>
                </div>

                <!-- Actions -->
                <div class="border-t border-slate-100 pt-4 flex justify-end">
                    <button 
                        type="submit" 
                        :disabled="form.processing" 
                        class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 disabled:opacity-50 transition-colors"
                    >
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>