<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { 
    X, ChevronLeft, ChevronRight, Download, 
    ZoomIn, ZoomOut, RotateCcw, Image as ImageIcon 
} from 'lucide-vue-next';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    images: {
        type: [Array, String],
        default: () => [],
    },
    initialIndex: {
        type: Number,
        default: 0,
    },
    title: {
        type: String,
        default: 'Pratinjau Foto',
    },
});

const emit = defineEmits(['close', 'update:show']);

// Normalize images into array of strings
const imageList = computed(() => {
    if (!props.images) return [];
    if (typeof props.images === 'string') {
        return props.images.trim() ? [props.images] : [];
    }
    if (Array.isArray(props.images)) {
        return props.images.filter(Boolean);
    }
    return [];
});

const currentIndex = ref(0);
const zoomScale = ref(1);
const isDownloading = ref(false);
const isImageLoaded = ref(false);

const currentImage = computed(() => {
    if (imageList.value.length === 0) return '';
    const safeIdx = Math.max(0, Math.min(currentIndex.value, imageList.value.length - 1));
    return imageList.value[safeIdx] || '';
});

const hasMultiple = computed(() => imageList.value.length > 1);

watch(() => props.show, (newVal) => {
    if (newVal) {
        document.body.style.overflow = 'hidden';
        currentIndex.value = Math.max(0, Math.min(props.initialIndex, imageList.value.length - 1));
        zoomScale.value = 1;
        isImageLoaded.value = false;
    } else {
        document.body.style.overflow = '';
        zoomScale.value = 1;
    }
});

watch(() => props.initialIndex, (newVal) => {
    currentIndex.value = Math.max(0, Math.min(newVal, imageList.value.length - 1));
});

watch(currentIndex, () => {
    zoomScale.value = 1;
    isImageLoaded.value = false;
});

const close = () => {
    emit('close');
    emit('update:show', false);
};

const prev = () => {
    if (currentIndex.value > 0) {
        currentIndex.value--;
    } else {
        currentIndex.value = imageList.value.length - 1; // loop
    }
};

const next = () => {
    if (currentIndex.value < imageList.value.length - 1) {
        currentIndex.value++;
    } else {
        currentIndex.value = 0; // loop
    }
};

const selectImage = (index) => {
    currentIndex.value = index;
};

const zoomIn = () => {
    if (zoomScale.value < 3) {
        zoomScale.value = +(zoomScale.value + 0.35).toFixed(2);
    }
};

const zoomOut = () => {
    if (zoomScale.value > 0.6) {
        zoomScale.value = +(zoomScale.value - 0.35).toFixed(2);
    }
};

const resetZoom = () => {
    zoomScale.value = 1;
};

const downloadCurrentImage = async () => {
    const url = currentImage.value;
    if (!url || isDownloading.value) return;

    isDownloading.value = true;
    try {
        const response = await fetch(url, { mode: 'cors' });
        const blob = await response.blob();
        const blobUrl = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = blobUrl;
        
        // Clean filename
        const cleanName = url.split('/').pop()?.split('?')[0] || `foto-${Date.now()}.jpg`;
        a.download = cleanName;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        window.URL.revokeObjectURL(blobUrl);
    } catch (e) {
        // Fallback standard download
        const a = document.createElement('a');
        a.href = url;
        a.setAttribute('download', '');
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
    } finally {
        isDownloading.value = false;
    }
};

const handleKeyDown = (e) => {
    if (!props.show) return;

    if (e.key === 'Escape') {
        e.preventDefault();
        close();
    } else if (e.key === 'ArrowLeft') {
        e.preventDefault();
        prev();
    } else if (e.key === 'ArrowRight') {
        e.preventDefault();
        next();
    } else if (e.key === '+' || e.key === '=') {
        e.preventDefault();
        zoomIn();
    } else if (e.key === '-') {
        e.preventDefault();
        zoomOut();
    } else if (e.key === '0') {
        e.preventDefault();
        resetZoom();
    }
};

onMounted(() => {
    window.addEventListener('keydown', handleKeyDown);
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleKeyDown);
    document.body.style.overflow = '';
});
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div 
                v-if="show && imageList.length > 0" 
                class="fixed inset-0 z-[9999] flex flex-col justify-between bg-black/90 backdrop-blur-md select-none"
                tabindex="-1"
            >
                <!-- TOP BAR -->
                <div class="h-14 px-4 sm:px-6 flex items-center justify-between bg-black/40 border-b border-white/10 z-20 shrink-0">
                    <!-- Title & Counter -->
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-8 h-8 rounded-lg bg-white/10 flex items-center justify-center text-white/80 shrink-0">
                            <ImageIcon class="w-4 h-4 text-emerald-400" />
                        </div>
                        <div class="min-w-0">
                            <h4 class="text-sm font-bold text-white truncate m-0 leading-tight">
                                {{ title }}
                            </h4>
                            <div v-if="hasMultiple" class="flex items-center gap-1.5 text-[11px] text-white/60">
                                <span>Foto {{ currentIndex + 1 }} dari {{ imageList.length }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Toolbar Actions -->
                    <div class="flex items-center gap-1 sm:gap-2">
                        <!-- Zoom Controls -->
                        <div class="hidden sm:flex items-center bg-white/10 rounded-xl p-0.5 border border-white/10 mr-1">
                            <button 
                                type="button" 
                                @click="zoomOut" 
                                :disabled="zoomScale <= 0.6"
                                class="p-1.5 rounded-lg text-white/80 hover:text-white hover:bg-white/10 disabled:opacity-40 disabled:hover:bg-transparent transition cursor-pointer"
                                title="Perkecil (-)"
                            >
                                <ZoomOut class="w-4 h-4" />
                            </button>
                            <span class="text-[11px] font-mono font-semibold text-white/90 px-2 min-w-11 text-center">
                                {{ Math.round(zoomScale * 100) }}%
                            </span>
                            <button 
                                type="button" 
                                @click="zoomIn" 
                                :disabled="zoomScale >= 3"
                                class="p-1.5 rounded-lg text-white/80 hover:text-white hover:bg-white/10 disabled:opacity-40 disabled:hover:bg-transparent transition cursor-pointer"
                                title="Perbesar (+)"
                            >
                                <ZoomIn class="w-4 h-4" />
                            </button>
                            <button 
                                v-if="zoomScale !== 1" 
                                type="button" 
                                @click="resetZoom" 
                                class="p-1.5 rounded-lg text-white/80 hover:text-white hover:bg-white/10 transition cursor-pointer"
                                title="Reset Zoom (0)"
                            >
                                <RotateCcw class="w-3.5 h-3.5" />
                            </button>
                        </div>

                        <!-- Download Button -->
                        <button 
                            type="button" 
                            @click="downloadCurrentImage" 
                            :disabled="isDownloading"
                            class="px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 border border-white/10 text-white text-xs font-semibold flex items-center gap-1.5 transition cursor-pointer"
                            title="Unduh foto asli ke perangkat"
                        >
                            <Download class="w-3.5 h-3.5 text-emerald-400" />
                            <span class="hidden md:inline">{{ isDownloading ? 'Mengunduh...' : 'Unduh Foto' }}</span>
                        </button>

                        <!-- Close Button -->
                        <button 
                            type="button" 
                            @click="close" 
                            class="p-2 rounded-xl bg-white/10 hover:bg-rose-500/80 border border-white/10 text-white/90 hover:text-white transition cursor-pointer"
                            title="Tutup (ESC)"
                        >
                            <X class="w-5 h-5" />
                        </button>
                    </div>
                </div>

                <!-- MAIN IMAGE VIEWPORT -->
                <div 
                    class="relative flex-1 flex items-center justify-center p-2 sm:p-6 overflow-hidden cursor-zoom-out"
                    @click.self="close"
                >
                    <!-- Nav Prev Button (Floating) -->
                    <button 
                        v-if="hasMultiple" 
                        type="button" 
                        @click.stop="prev"
                        class="absolute left-3 sm:left-6 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-black/60 hover:bg-black/90 border border-white/20 text-white flex items-center justify-center backdrop-blur-md transition z-20 cursor-pointer shadow-lg hover:scale-105"
                        title="Foto Sebelumnya (Panah Kiri)"
                    >
                        <ChevronLeft class="w-6 h-6" />
                    </button>

                    <!-- Nav Next Button (Floating) -->
                    <button 
                        v-if="hasMultiple" 
                        type="button" 
                        @click.stop="next"
                        class="absolute right-3 sm:right-6 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-black/60 hover:bg-black/90 border border-white/20 text-white flex items-center justify-center backdrop-blur-md transition z-20 cursor-pointer shadow-lg hover:scale-105"
                        title="Foto Selanjutnya (Panah Kanan)"
                    >
                        <ChevronRight class="w-6 h-6" />
                    </button>

                    <!-- Image with Smooth Zoom Transition -->
                    <div 
                        class="relative max-h-full max-w-full flex items-center justify-center transition-transform duration-200 cursor-default"
                        :style="{ transform: `scale(${zoomScale})` }"
                        @click.stop
                    >
                        <img 
                            :key="currentImage"
                            :src="currentImage" 
                            :alt="title" 
                            @load="isImageLoaded = true"
                            class="max-h-[75vh] sm:max-h-[82vh] max-w-[92vw] sm:max-w-[85vw] object-contain rounded-xl shadow-2xl transition-opacity duration-300"
                            :class="isImageLoaded ? 'opacity-100' : 'opacity-20'"
                        />
                    </div>
                </div>

                <!-- BOTTOM THUMBNAIL STRIP (jika lebih dari 1 foto) -->
                <div v-if="hasMultiple" class="h-16 px-4 py-2 flex items-center justify-center gap-2 bg-black/50 border-t border-white/10 z-20 overflow-x-auto shrink-0">
                    <button 
                        v-for="(url, idx) in imageList" 
                        :key="idx" 
                        type="button"
                        @click="selectImage(idx)"
                        class="relative w-12 h-12 rounded-lg overflow-hidden border-2 transition shrink-0 cursor-pointer"
                        :class="currentIndex === idx ? 'border-[#499a13] scale-105 shadow-md' : 'border-white/20 opacity-60 hover:opacity-100'"
                    >
                        <img :src="url" alt="Thumbnail" class="w-full h-full object-cover" />
                    </button>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

