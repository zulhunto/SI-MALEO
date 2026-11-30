<script setup>
import { ref, computed, onMounted, onBeforeUnmount, watch } from 'vue';
import { Filter, ChevronRight, ChevronLeft, Check, X } from 'lucide-vue-next';

const props = defineProps({
    modelValue: {
        type: Object,
        required: true
    },
    options: {
        type: Array,
        required: true
        // format: [ { key: 'kategori', label: 'Kategori', items: ['Elektronik', 'Furnitur'] }, ... ]
    },
    align: {
        type: String,
        default: 'left', // 'left' or 'right'
    },
    count: {
        type: Number,
        default: null
    }
});

const emit = defineEmits(['update:modelValue', 'apply', 'reset']);

const isOpen = ref(false);
const activeCategory = ref(null);
const localFilters = ref({});
const dropdownRef = ref(null);
const isAutoRight = ref(false);

onMounted(() => {
    localFilters.value = { ...props.modelValue };
    document.addEventListener('click', handleClickOutside);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', handleClickOutside);
});

watch(() => props.modelValue, (newVal) => {
    localFilters.value = { ...newVal };
}, { deep: true });

const handleClickOutside = (event) => {
    if (dropdownRef.value && !event.composedPath().includes(dropdownRef.value)) {
        isOpen.value = false;
    }
};

const activeFilterCount = computed(() => {
    if (props.count !== null && props.count !== undefined) {
        return props.count;
    }
    return Object.values(props.modelValue).filter(v => v !== '' && v !== null && v !== undefined).length;
});

const isCategoryActive = (opt) => {
    if (typeof opt.isActive === 'function') {
        return opt.isActive(props.modelValue);
    }
    if (opt.isActive !== undefined) {
        return Boolean(opt.isActive);
    }
    if (opt.keys && Array.isArray(opt.keys)) {
        return opt.keys.some(k => Boolean(props.modelValue[k] || localFilters.value[k]));
    }
    return Boolean(props.modelValue[opt.key] || localFilters.value[opt.key]);
};

const toggleDropdown = () => {
    isOpen.value = !isOpen.value;
    if (isOpen.value) {
        activeCategory.value = null;
        localFilters.value = { ...props.modelValue };
        if (dropdownRef.value) {
            const rect = dropdownRef.value.getBoundingClientRect();
            // Jika jarak ke kanan kurang dari 320px, posisikan ke kanan agar tidak terpotong
            isAutoRight.value = (window.innerWidth - rect.left) < 320;
        }
    }
};

const selectCategory = (category) => {
    activeCategory.value = category;
};

const goBack = () => {
    activeCategory.value = null;
};

const toggleValue = (key, value) => {
    if (localFilters.value[key] === value) {
        localFilters.value[key] = '';
    } else {
        localFilters.value[key] = value;
    }
    applyFilters();
};

const applyFilters = () => {
    emit('update:modelValue', { ...localFilters.value });
    emit('apply');
};

const resetFilters = () => {
    for (let key in localFilters.value) {
        localFilters.value[key] = '';
    }
    applyFilters();
    emit('reset');
    isOpen.value = false;
};
</script>

<template>
    <div class="relative" ref="dropdownRef">
        <!-- Main Button -->
        <button @click="toggleDropdown"
            :disabled="options.length === 0"
            class="flex items-center justify-center gap-2 px-4 py-2 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1e293b] text-slate-700 dark:text-slate-200 transition-colors shadow-sm disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
            :class="{'border-emerald-600 dark:border-emerald-500 ring-1 ring-emerald-600 dark:ring-emerald-500': isOpen || activeFilterCount > 0}">
            <Filter class="w-4 h-4 text-slate-500 dark:text-slate-400 transition-colors" :class="{'text-emerald-600 dark:text-emerald-400': isOpen || activeFilterCount > 0}" />
            <span class="text-[13px] font-semibold text-slate-700 dark:text-slate-200">Filter by</span>
            <span v-if="activeFilterCount > 0" class="flex items-center justify-center bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 text-[10px] font-bold w-5 h-5 rounded-full ml-1">
                {{ activeFilterCount }}
            </span>
        </button>

        <!-- Popover -->
        <div v-if="isOpen" 
             class="absolute top-[110%] mt-1 min-w-[260px] max-w-[calc(100vw-32px)] bg-white dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] rounded-2xl shadow-2xl z-50 overflow-hidden flex flex-col transition-all"
             :class="[
                 (align === 'right' || isAutoRight) ? 'right-0' : 'left-0',
                 activeCategory?.width ? activeCategory.width : (activeCategory ? 'w-72 sm:w-80' : 'w-64')
             ]">
            <!-- Step 1: Category List -->
            <div v-if="!activeCategory" class="flex flex-col p-1">
                <div v-if="options.length === 0" class="px-3 py-4 text-center text-xs text-slate-500 dark:text-slate-400">
                    Tidak ada filter
                </div>
                <button type="button" v-for="opt in options" :key="opt.key" @click="selectCategory(opt)"
                    class="flex items-center justify-between px-3 py-2 text-[13px] font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-[#1e293b] rounded-lg w-full text-left transition-colors cursor-pointer">
                    <div class="flex items-center gap-2 min-w-0">
                        <component v-if="opt.icon" :is="opt.icon" class="w-4 h-4 text-slate-400 shrink-0" />
                        <span class="truncate">{{ opt.label }}</span>
                        <span v-if="isCategoryActive(opt)" class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <span v-if="opt.badge" class="text-[10px] font-semibold text-emerald-600 dark:text-emerald-400 max-w-[90px] truncate">
                            {{ opt.badge }}
                        </span>
                        <ChevronRight class="w-4 h-4 text-slate-400 dark:text-slate-500 shrink-0" />
                    </div>
                </button>
                
                <div v-if="activeFilterCount > 0" class="h-[1px] bg-slate-100 dark:bg-[#1f293d] my-1 mx-2"></div>
                <button type="button" v-if="activeFilterCount > 0" @click="resetFilters" 
                    class="flex items-center justify-center gap-2 px-3 py-2 text-[13px] font-semibold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 rounded-lg w-full transition-colors cursor-pointer">
                    <X class="w-4 h-4" /> Reset Filter
                </button>
            </div>

            <!-- Step 2: Value List or Custom Slot -->
            <div v-else class="flex flex-col max-h-[85vh]">
                <div class="flex items-center justify-between px-3 py-2.5 border-b border-slate-100 dark:border-[#1f293d] bg-slate-50 dark:bg-[#111827] shrink-0">
                    <div class="flex items-center min-w-0">
                        <button type="button" @click="goBack" class="p-1 hover:bg-slate-200 dark:hover:bg-[#1f293d] rounded-md text-slate-500 dark:text-slate-400 mr-1.5 transition-colors cursor-pointer" title="Kembali">
                            <ChevronLeft class="w-4 h-4" />
                        </button>
                        <span class="text-[13px] font-bold text-slate-800 dark:text-slate-100 truncate">{{ activeCategory.label }}</span>
                    </div>
                    <button type="button" @click="isOpen = false" class="p-1 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 rounded cursor-pointer" title="Tutup">
                        <X class="w-3.5 h-3.5" />
                    </button>
                </div>

                <div class="overflow-y-auto custom-filter-scrollbar flex-1">
                    <!-- Custom Slot for Category (e.g. #category-jadwal) -->
                    <slot 
                        v-if="$slots[`category-${activeCategory.key}`]" 
                        :name="`category-${activeCategory.key}`" 
                        :category="activeCategory" 
                        :goBack="goBack"
                        :close="() => isOpen = false"
                    ></slot>

                    <!-- Default Category Items (Options List) -->
                    <div v-else class="flex flex-col p-1 max-h-72">
                        <!-- Option to clear specific filter -->
                        <button type="button" @click="toggleValue(activeCategory.key, '')"
                            class="flex items-center justify-between px-3 py-2 text-[13px] text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-[#1e293b] rounded-lg w-full text-left font-medium transition-colors cursor-pointer">
                            <span class="truncate pr-2">Semua {{ activeCategory.label }}</span>
                            <Check v-if="!localFilters[activeCategory.key]" class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" />
                        </button>

                        <button type="button" v-for="(val, index) in activeCategory.items" :key="index" @click="toggleValue(activeCategory.key, typeof val === 'object' ? val.value : val)"
                            class="flex items-center justify-between px-3 py-2 text-[13px] text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-[#1e293b] rounded-lg w-full text-left font-medium transition-colors cursor-pointer">
                            <span class="truncate pr-2">{{ typeof val === 'object' ? val.label : val }}</span>
                            <Check v-if="localFilters[activeCategory.key] === (typeof val === 'object' ? val.value : val)" class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" />
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.custom-filter-scrollbar {
    scrollbar-width: thin;
    scrollbar-color: #cbd5e1 transparent;
}
.custom-filter-scrollbar::-webkit-scrollbar {
    width: 5px;
}
.custom-filter-scrollbar::-webkit-scrollbar-track {
    background: transparent;
}
.custom-filter-scrollbar::-webkit-scrollbar-thumb {
    background-color: #cbd5e1;
    border-radius: 9999px;
}
.custom-filter-scrollbar::-webkit-scrollbar-thumb:hover {
    background-color: #94a3b8;
}
</style>
