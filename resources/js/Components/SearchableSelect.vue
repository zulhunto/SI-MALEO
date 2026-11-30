<script setup>
import { ref, computed, watch, onMounted, onBeforeUnmount, nextTick } from 'vue';
import { Search, ChevronDown, Check, X, Plus } from 'lucide-vue-next';

const props = defineProps({
    modelValue: {
        type: [String, Number],
        default: ''
    },
    options: {
        type: Array,
        default: () => []
    },
    labelKey: {
        type: String,
        default: 'label'
    },
    valueKey: {
        type: String,
        default: 'value'
    },
    sublabelKey: {
        type: String,
        default: ''
    },
    placeholder: {
        type: String,
        default: 'Pilih atau cari...'
    },
    searchPlaceholder: {
        type: String,
        default: 'Ketik untuk mencari...'
    },
    allowCustom: {
        type: Boolean,
        default: false
    },
    disabled: {
        type: Boolean,
        default: false
    },
    clearable: {
        type: Boolean,
        default: true
    },
    error: {
        type: String,
        default: ''
    }
});

const emit = defineEmits(['update:modelValue', 'change']);

const isOpen = ref(false);
const openUpwards = ref(false);
const searchQuery = ref('');
const rootRef = ref(null);
const searchInputRef = ref(null);

function updatePlacement() {
    if (!rootRef.value) return;
    const rect = rootRef.value.getBoundingClientRect();
    const spaceBelow = window.innerHeight - rect.bottom;
    const spaceAbove = rect.top;
    const estimatedHeight = 260;
    
    // Jika ruang di bawah kurang dari 260px dan ruang di atas lebih leluasa
    if (spaceBelow < estimatedHeight && spaceAbove > spaceBelow) {
        openUpwards.value = true;
    } else {
        openUpwards.value = false;
    }
}

function toggleDropdown() {
    if (props.disabled) return;
    isOpen.value = !isOpen.value;
    if (isOpen.value) {
        searchQuery.value = '';
        updatePlacement();
        nextTick(() => {
            if (searchInputRef.value) searchInputRef.value.focus();
        });
    }
}
const normalizedOptions = computed(() => {
    return props.options.map(opt => {
        if (typeof opt === 'object' && opt !== null) {
            const val = opt[props.valueKey] !== undefined ? opt[props.valueKey] : opt.id;
            const lbl = opt[props.labelKey] !== undefined ? opt[props.labelKey] : (opt.nama || opt.name || String(val));
            const sub = props.sublabelKey && opt[props.sublabelKey] ? opt[props.sublabelKey] : (opt.nip || opt.kode || opt.kode_ruangan || '');
            return {
                label: String(lbl ?? ''),
                value: val,
                sublabel: sub ? String(sub) : '',
                raw: opt
            };
        }
        return {
            label: String(opt),
            value: opt,
            sublabel: '',
            raw: opt
        };
    });
});

// Opsi terpilih saat ini
const selectedOption = computed(() => {
    if (props.modelValue === '' || props.modelValue === null || props.modelValue === undefined) return null;
    const found = normalizedOptions.value.find(opt => String(opt.value) === String(props.modelValue));
    if (found) return found;
    // Jika allowCustom dan bernilai kustom
    if (props.allowCustom && props.modelValue) {
        return {
            label: String(props.modelValue),
            value: props.modelValue,
            sublabel: '',
            raw: null
        };
    }
    return null;
});

// Filter opsi berdasarkan searchQuery
const filteredOptions = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return normalizedOptions.value;
    return normalizedOptions.value.filter(opt => {
        const matchLabel = opt.label.toLowerCase().includes(q);
        const matchSub = opt.sublabel ? opt.sublabel.toLowerCase().includes(q) : false;
        return matchLabel || matchSub;
    });
});

const isExactMatch = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return normalizedOptions.value.some(opt => opt.label.toLowerCase() === q);
});

function selectOption(option) {
    emit('update:modelValue', option.value);
    emit('change', option.raw);
    isOpen.value = false;
    searchQuery.value = '';
}

function selectCustom(customVal) {
    if (!customVal) return;
    emit('update:modelValue', customVal);
    emit('change', customVal);
    isOpen.value = false;
    searchQuery.value = '';
}

function clearSelection(e) {
    e.stopPropagation();
    emit('update:modelValue', '');
    emit('change', null);
    searchQuery.value = '';
}

function handleClickOutside(e) {
    if (rootRef.value && !rootRef.value.contains(e.target)) {
        isOpen.value = false;
    }
}

onMounted(() => {
    document.addEventListener('click', handleClickOutside);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', handleClickOutside);
});
</script>

<template>
    <div ref="rootRef" class="searchable-select-root relative w-full select-none" :class="{ 'z-40': isOpen }">
        <!-- Trigger Input Area -->
        <div
            @click="toggleDropdown"
            class="w-full min-h-[42px] px-3 py-2 rounded-xl flex items-center justify-between box-border transition-all gap-2 bg-white dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] text-slate-800 dark:text-slate-100"
            :class="[
                error ? 'border-rose-500 dark:border-rose-500' : isOpen ? 'border-[#499a13] ring-2 ring-[#499a13]/20' : '',
                disabled ? 'bg-slate-50 dark:bg-[#0b0f19] cursor-not-allowed opacity-75' : 'cursor-pointer hover:border-slate-300 dark:hover:border-slate-700'
            ]"
        >
            <!-- Tampilan Label Terpilih atau Placeholder -->
            <div class="flex-1 overflow-hidden text-ellipsis whitespace-nowrap text-[13px]">
                <template v-if="selectedOption">
                    <span class="font-semibold text-slate-900 dark:text-slate-100">{{ selectedOption.label }}</span>
                    <span v-if="selectedOption.sublabel" class="text-[11px] text-slate-400 dark:text-slate-500 ml-1.5">
                        ({{ selectedOption.sublabel }})
                    </span>
                </template>
                <template v-else>
                    <span class="text-slate-400 dark:text-slate-500">{{ placeholder }}</span>
                </template>
            </div>

            <!-- Tombol Clear & Caret -->
            <div class="flex items-center gap-1.5 shrink-0">
                <button
                    v-if="clearable && selectedOption && !disabled"
                    type="button"
                    @click="clearSelection"
                    title="Kosongkan pilihan"
                    class="bg-transparent border-none cursor-pointer p-0.5 flex items-center justify-center text-slate-400 hover:text-rose-500 rounded transition-colors"
                >
                    <X class="w-3.5 h-3.5" />
                </button>
                <ChevronDown
                    class="w-4 h-4 text-slate-400 dark:text-slate-500 transition-transform duration-200"
                    :class="isOpen ? 'rotate-180 text-[#499a13] dark:text-[#499a13]' : ''"
                />
            </div>
        </div>

        <!-- Dropdown Menu List -->
        <transition name="fade">
            <div
                v-if="isOpen"
                class="absolute left-0 right-0 bg-white dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] rounded-xl shadow-2xl z-50 overflow-hidden max-h-[280px] flex flex-col transition-colors"
                :class="openUpwards ? 'bottom-[calc(100%+4px)]' : 'top-[calc(100%+4px)]'"
            >
                <!-- Search Input Field inside Dropdown -->
                <div class="p-2 border-b border-slate-100 dark:border-[#1f293d] bg-slate-50/70 dark:bg-[#111827]">
                    <div class="relative flex items-center">
                        <Search class="w-3.5 h-3.5 absolute left-2.5 text-slate-400 dark:text-slate-500 pointer-events-none" />
                        <input
                            ref="searchInputRef"
                            v-model="searchQuery"
                            type="text"
                            :placeholder="searchPlaceholder"
                            class="w-full py-1.5 pl-8 pr-2.5 rounded-lg border border-slate-200 dark:border-[#1f293d] text-xs text-slate-800 dark:text-slate-100 bg-white dark:bg-[#162032] outline-none focus:border-[#499a13] dark:focus:border-[#499a13] transition-colors"
                            @keydown.esc="isOpen = false"
                            @keydown.enter.prevent="filteredOptions.length > 0 ? selectOption(filteredOptions[0]) : (allowCustom && searchQuery ? selectCustom(searchQuery) : null)"
                        />
                    </div>
                </div>

                <!-- List of Options -->
                <div class="overflow-y-auto max-h-[220px] p-1.5 scrollbar-thin">
                    <!-- Custom option button jika diperbolehkan dan belum ada yang sama persis -->
                    <div
                        v-if="allowCustom && searchQuery.trim() && !isExactMatch"
                        @click="selectCustom(searchQuery.trim())"
                        class="p-2 rounded-lg flex items-center gap-2 cursor-pointer text-xs text-[#499a13] dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/40 hover:bg-emerald-100 dark:hover:bg-emerald-900/50 mb-1 font-semibold transition-colors"
                    >
                        <Plus class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" />
                        <span>Gunakan "<strong>{{ searchQuery.trim() }}</strong>"</span>
                    </div>

                    <!-- Items -->
                    <template v-if="filteredOptions.length > 0">
                        <div
                            v-for="opt in filteredOptions"
                            :key="String(opt.value)"
                            @click="selectOption(opt)"
                            class="p-2 rounded-lg flex items-center justify-between cursor-pointer text-[13px] transition-colors mb-0.5"
                            :class="String(modelValue) === String(opt.value) 
                                ? 'bg-[#f3fbee] dark:bg-emerald-950/50 text-[#499a13] dark:text-emerald-400 font-bold' 
                                : 'text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-[#1f293d] font-normal'"
                        >
                            <div class="flex flex-col gap-0.5 overflow-hidden">
                                <span class="whitespace-nowrap overflow-hidden text-ellipsis">{{ opt.label }}</span>
                                <span v-if="opt.sublabel" class="text-[11px] text-slate-400 dark:text-slate-500 font-normal">
                                    {{ opt.sublabel }}
                                </span>
                            </div>
                            <Check
                                v-if="String(modelValue) === String(opt.value)"
                                class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0"
                            />
                        </div>
                    </template>

                    <!-- Empty state -->
                    <div
                        v-else-if="!allowCustom || !searchQuery.trim()"
                        class="py-5 px-3 text-center text-xs text-slate-400 dark:text-slate-500"
                    >
                        Tidak ada data yang cocok dengan pencarian
                    </div>
                </div>
            </div>
        </transition>
    </div>
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.15s ease, transform 0.15s ease;
}
.fade-enter-from,
.fade-leave-to {
    opacity: 0;
    transform: translateY(-4px);
}
</style>
