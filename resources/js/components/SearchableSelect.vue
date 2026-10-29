<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted, nextTick } from 'vue';
import { ChevronDown, Search, X, Check } from 'lucide-vue-next';

export interface SelectOption {
    id: number;
    kode_pegawai: string;
    nama: string;
    tipe_pegawai?: string;
}

const props = withDefaults(
    defineProps<{
        modelValue: number | null | undefined;
        options: SelectOption[];
        placeholder?: string;
        emptyText?: string;
    }>(),
    {
        placeholder: '-- Pilih Pegawai / Guru --',
        emptyText: '-- Belum Ditentukan (Kosongkan) --',
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: number | null): void;
    (e: 'change', value: number | null): void;
}>();

const isOpen = ref(false);
const searchQuery = ref('');
const highlightedIndex = ref(0);
const containerRef = ref<HTMLElement | null>(null);
const searchInputRef = ref<HTMLInputElement | null>(null);

const selectedOption = computed(() => {
    if (!props.modelValue) return null;
    return props.options.find((opt) => Number(opt.id) === Number(props.modelValue)) || null;
});

const filteredOptions = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return props.options;

    return props.options.filter(
        (opt) =>
            opt.nama.toLowerCase().includes(q) ||
            opt.kode_pegawai.toLowerCase().includes(q) ||
            (opt.tipe_pegawai || '').toLowerCase().includes(q),
    );
});

const openDropdown = async () => {
    isOpen.value = true;
    searchQuery.value = '';
    highlightedIndex.value = 0;
    await nextTick();
    searchInputRef.value?.focus();
};

const closeDropdown = () => {
    isOpen.value = false;
    searchQuery.value = '';
};

const toggleDropdown = () => {
    if (isOpen.value) {
        closeDropdown();
    } else {
        openDropdown();
    }
};

const selectOption = (value: number | null) => {
    const currentVal = props.modelValue ? Number(props.modelValue) : null;
    closeDropdown();

    if (currentVal !== value) {
        emit('update:modelValue', value);
        emit('change', value);
    }
};

const handleKeydown = (e: KeyboardEvent) => {
    if (!isOpen.value) return;

    const maxIdx = filteredOptions.value.length - 1;

    if (e.key === 'ArrowDown') {
        e.preventDefault();
        highlightedIndex.value = highlightedIndex.value < maxIdx ? highlightedIndex.value + 1 : 0;
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        highlightedIndex.value = highlightedIndex.value > 0 ? highlightedIndex.value - 1 : maxIdx;
    } else if (e.key === 'Enter') {
        e.preventDefault();
        const chosen = filteredOptions.value[highlightedIndex.value];
        if (chosen) {
            selectOption(chosen.id);
        }
    } else if (e.key === 'Escape') {
        e.preventDefault();
        closeDropdown();
    }
};

const handleClickOutside = (e: MouseEvent) => {
    if (containerRef.value && !containerRef.value.contains(e.target as Node)) {
        closeDropdown();
    }
};

onMounted(() => {
    document.addEventListener('mousedown', handleClickOutside);
});

onUnmounted(() => {
    document.removeEventListener('mousedown', handleClickOutside);
});
</script>

<template>
    <div ref="containerRef" class="relative w-full">
        <!-- Trigger Button -->
        <div
            @click="toggleDropdown"
            class="flex items-center justify-between gap-2 w-full rounded-xl border px-3 py-2 text-xs transition cursor-pointer select-none"
            :class="[
                isOpen
                    ? 'border-indigo-500 ring-2 ring-indigo-500/20 bg-white dark:bg-slate-900'
                    : 'border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:border-slate-400 dark:hover:border-slate-600',
            ]"
        >
            <div class="truncate flex items-center gap-1.5 min-w-0">
                <template v-if="selectedOption">
                    <span class="font-mono font-bold text-[11px] text-indigo-600 dark:text-indigo-400 shrink-0">
                        {{ selectedOption.kode_pegawai }}
                    </span>
                    <span class="text-slate-400">-</span>
                    <span class="font-semibold text-slate-900 dark:text-white truncate">
                        {{ selectedOption.nama }}
                    </span>
                </template>
                <span v-else class="text-slate-400 dark:text-slate-500 italic">
                    {{ placeholder }}
                </span>
            </div>

            <div class="flex items-center gap-1 shrink-0">
                <button
                    v-if="selectedOption"
                    type="button"
                    @click.stop="selectOption(null)"
                    class="rounded p-0.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/50 transition cursor-pointer"
                    title="Kosongkan / Cabut Penugasan"
                >
                    <X class="size-3.5" />
                </button>
                <ChevronDown
                    class="size-3.5 text-slate-400 transition-transform duration-150"
                    :class="{ 'rotate-180': isOpen }"
                />
            </div>
        </div>

        <!-- Popover Dropdown dengan Input Pencarian -->
        <div
            v-if="isOpen"
            class="absolute right-0 left-0 z-50 mt-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-2xl overflow-hidden"
        >
            <!-- Search Bar Input -->
            <div class="p-2 border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/50">
                <div class="relative flex items-center">
                    <Search class="size-3.5 text-slate-400 absolute left-2.5 pointer-events-none" />
                    <input
                        ref="searchInputRef"
                        v-model="searchQuery"
                        @keydown="handleKeydown"
                        type="text"
                        placeholder="Ketik nama atau kode pegawai..."
                        class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 pl-8 pr-7 py-1.5 text-xs text-slate-900 dark:text-white placeholder-slate-400 focus:border-indigo-500 focus:outline-none"
                    />
                    <button
                        v-if="searchQuery"
                        type="button"
                        @click="searchQuery = ''; searchInputRef?.focus()"
                        class="absolute right-2 text-slate-400 hover:text-slate-600 cursor-pointer"
                    >
                        <X class="size-3" />
                    </button>
                </div>
            </div>

            <!-- Options List -->
            <ul class="max-h-56 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800/60 text-xs">
                <!-- Opsi Kosongkan Jabatan -->
                <li
                    @click="selectOption(null)"
                    class="px-3 py-2 text-slate-500 dark:text-slate-400 hover:bg-rose-50/60 dark:hover:bg-rose-950/30 hover:text-rose-600 cursor-pointer flex items-center justify-between"
                >
                    <span class="italic">{{ emptyText }}</span>
                    <Check v-if="!selectedOption" class="size-3.5 text-indigo-600" />
                </li>

                <!-- Daftar Guru Hasil Filter -->
                <li
                    v-for="(opt, idx) in filteredOptions"
                    :key="opt.id"
                    @click="selectOption(opt.id)"
                    @mouseenter="highlightedIndex = idx"
                    class="px-3 py-2 cursor-pointer flex items-center justify-between gap-2 transition-colors"
                    :class="[
                        idx === highlightedIndex
                            ? 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-900 dark:text-indigo-200'
                            : 'text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800/60',
                        Number(modelValue) === Number(opt.id) ? 'font-bold bg-indigo-50/40 dark:bg-indigo-950/30' : '',
                    ]"
                >
                    <div class="truncate">
                        <span class="font-mono font-bold text-indigo-600 dark:text-indigo-400 mr-1.5">
                            {{ opt.kode_pegawai }}
                        </span>
                        <span>{{ opt.nama }}</span>
                    </div>
                    <Check
                        v-if="Number(modelValue) === Number(opt.id)"
                        class="size-3.5 text-emerald-600 dark:text-emerald-400 shrink-0"
                    />
                </li>

                <li
                    v-if="filteredOptions.length === 0"
                    class="px-3 py-6 text-center text-slate-400 text-xs"
                >
                    Tidak ditemukan pegawai dengan kata kunci "<strong>{{ searchQuery }}</strong>"
                </li>
            </ul>
        </div>
    </div>
</template>