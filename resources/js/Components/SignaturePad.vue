<script setup>
import { ref, onMounted, onBeforeUnmount, watch } from 'vue';
import { RotateCcw, PenTool } from 'lucide-vue-next';

const props = defineProps({
    modelValue: {
        type: String,
        default: ''
    },
    height: {
        type: Number,
        default: 150
    },
    placeholder: {
        type: String,
        default: 'Gunakan jari, stylus, atau kursor mouse untuk menandatangani di area ini...'
    },
    disabled: {
        type: Boolean,
        default: false
    }
});

const emit = defineEmits(['update:modelValue', 'change']);

const canvasRef = ref(null);
const containerRef = ref(null);
const isDrawing = ref(false);
const hasDrawn = ref(false);
let lastX = 0;
let lastY = 0;

function setupCanvas(preserveCurrent = false) {
    const canvas = canvasRef.value;
    const container = containerRef.value;
    if (!canvas || !container) return;

    let savedData = null;
    if (preserveCurrent && hasDrawn.value) {
        try {
            savedData = canvas.toDataURL('image/png');
        } catch (e) {}
    }

    const rect = container.getBoundingClientRect();
    let width = rect.width;
    if (!width || width < 50) {
        width = container.parentElement ? container.parentElement.getBoundingClientRect().width : 360;
    }
    width = Math.max(width || 360, 200);
    const height = props.height;
    const dpr = window.devicePixelRatio || 1;

    canvas.width = width * dpr;
    canvas.height = height * dpr;
    canvas.style.width = width + 'px';
    canvas.style.height = height + 'px';

    const ctx = canvas.getContext('2d');
    ctx.scale(dpr, dpr);
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    ctx.strokeStyle = '#0f172a';
    ctx.lineWidth = 2.4;

    const imageSource = savedData || props.modelValue;
    if (imageSource && imageSource.startsWith('data:image')) {
        const img = new Image();
        img.onload = () => {
            ctx.drawImage(img, 0, 0, width, height);
            hasDrawn.value = true;
        };
        img.src = imageSource;
    } else if (!preserveCurrent) {
        hasDrawn.value = false;
    }
}

function getPos(e) {
    const canvas = canvasRef.value;
    const rect = canvas.getBoundingClientRect();
    return {
        x: e.clientX - rect.left,
        y: e.clientY - rect.top
    };
}

function onPointerDown(e) {
    if (props.disabled) return;
    isDrawing.value = true;
    try {
        canvasRef.value.setPointerCapture(e.pointerId);
    } catch (err) {}

    const pos = getPos(e);
    lastX = pos.x;
    lastY = pos.y;

    const ctx = canvasRef.value.getContext('2d');
    ctx.beginPath();
    ctx.arc(lastX, lastY, 1.2, 0, Math.PI * 2);
    ctx.fillStyle = '#0f172a';
    ctx.fill();
    hasDrawn.value = true;
}

function onPointerMove(e) {
    if (!isDrawing.value || props.disabled) return;
    const ctx = canvasRef.value.getContext('2d');
    const pos = getPos(e);

    ctx.beginPath();
    ctx.moveTo(lastX, lastY);
    ctx.lineTo(pos.x, pos.y);
    ctx.stroke();

    lastX = pos.x;
    lastY = pos.y;
    hasDrawn.value = true;
}

function onPointerUp(e) {
    if (!isDrawing.value) return;
    isDrawing.value = false;
    try {
        canvasRef.value.releasePointerCapture(e.pointerId);
    } catch (err) {}
    emitValue();
}

function clear() {
    const canvas = canvasRef.value;
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    ctx.save();
    ctx.setTransform(1, 0, 0, 1, 0, 0);
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    ctx.restore();
    hasDrawn.value = false;
    emit('update:modelValue', '');
    emit('change', '');
}

function emitValue() {
    const canvas = canvasRef.value;
    if (!canvas || !hasDrawn.value) return;
    const dataUrl = canvas.toDataURL('image/png');
    emit('update:modelValue', dataUrl);
    emit('change', dataUrl);
}

let resizeTimer = null;
function handleResize() {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(() => {
        setupCanvas(true);
    }, 200);
}

let resizeObserver = null;
onMounted(() => {
    // Delay slightly so container has laid out in modals
    setTimeout(() => {
        setupCanvas();
    }, 60);
    setTimeout(() => {
        setupCanvas(true);
    }, 280);
    window.addEventListener('resize', handleResize);

    if (typeof ResizeObserver !== 'undefined' && containerRef.value) {
        resizeObserver = new ResizeObserver(() => {
            handleResize();
        });
        resizeObserver.observe(containerRef.value);
    }
});

onBeforeUnmount(() => {
    window.removeEventListener('resize', handleResize);
    if (resizeObserver) {
        resizeObserver.disconnect();
    }
});

watch(() => props.modelValue, (newVal) => {
    if (!newVal && hasDrawn.value) {
        clear();
    } else if (newVal && !hasDrawn.value) {
        setupCanvas();
    }
});

defineExpose({
    clear,
    isEmpty: () => !hasDrawn.value,
    refresh: () => setupCanvas(true)
});
</script>

<template>
    <div ref="containerRef" class="w-full select-none">
        <div class="relative w-full rounded-xl border-2 border-dashed border-slate-200 dark:border-slate-700 bg-white dark:bg-[#162032] overflow-hidden group transition-colors focus-within:border-[#499a13]">
            <!-- Canvas Drawing Area -->
            <canvas
                ref="canvasRef"
                class="block w-full cursor-crosshair"
                style="touch-action: none;"
                @pointerdown="onPointerDown"
                @pointermove="onPointerMove"
                @pointerup="onPointerUp"
                @pointercancel="onPointerUp"
            ></canvas>

            <!-- Placeholder Hint (Shown only before drawing) -->
            <div 
                v-if="!hasDrawn"
                class="absolute inset-0 pointer-events-none flex flex-col items-center justify-center p-4 text-center text-slate-400 dark:text-slate-500"
            >
                <PenTool class="w-6 h-6 mb-1 opacity-40 text-slate-400" />
                <span class="text-xs font-medium">{{ placeholder }}</span>
            </div>

            <!-- Clear Button Toolbar -->
            <div class="absolute right-2.5 bottom-2.5 flex items-center gap-1.5 z-10">
                <button
                    v-if="hasDrawn && !disabled"
                    type="button"
                    @click="clear"
                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-rose-50 text-slate-600 hover:text-rose-600 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-rose-950/60 dark:hover:text-rose-400 text-[11px] font-bold border border-slate-200 dark:border-slate-700 transition cursor-pointer shadow-2xs"
                    title="Hapus dan Ulangi Tanda Tangan"
                >
                    <RotateCcw class="w-3 h-3" />
                    <span>Ulangi TTD</span>
                </button>
            </div>
        </div>

        <div class="flex items-center justify-between mt-1 px-1 text-[11px] text-slate-400 dark:text-slate-500">
            <span>Tanda Tangan Digital Pihak Kedua</span>
            <span v-if="hasDrawn" class="text-emerald-600 dark:text-emerald-400 font-semibold flex items-center gap-1">
                ● Tanda tangan siap disimpan
            </span>
            <span v-else class="italic">Opsional</span>
        </div>
    </div>
</template>

