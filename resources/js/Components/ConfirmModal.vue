<script setup>
import { computed } from 'vue';
import Modal from '@/Components/Modal.vue';
import { AlertTriangle, AlertCircle, CheckCircle2, Info } from 'lucide-vue-next';

const props = defineProps({
    show: Boolean,
    type: { 
        type: String, 
        default: 'danger', // 'danger' | 'warning' | 'success' | 'info' | 'primary'
        validator: (val) => ['danger', 'warning', 'success', 'info', 'primary'].includes(val)
    },
    title: { type: String, default: 'Konfirmasi' },
    message: { type: String, default: 'Apakah Anda yakin ingin melanjutkan aksi ini?' },
    confirmText: { type: String, default: '' },
    cancelText: { type: String, default: 'Batal' },
    maxWidth: { type: String, default: 'sm' },
    loading: { type: Boolean, default: false }
});

const emit = defineEmits(['close', 'confirm']);

const onConfirm = () => emit('confirm');
const onClose = () => emit('close');

const resolvedConfirmText = computed(() => {
    if (props.confirmText) return props.confirmText;
    if (props.type === 'danger') return 'Hapus';
    if (props.type === 'warning') return 'Lanjutkan';
    if (props.type === 'success' || props.type === 'primary') return 'Selesai';
    return 'Konfirmasi';
});

const typeConfig = computed(() => {
    switch (props.type) {
        case 'warning':
            return {
                bgIcon: 'bg-amber-100 dark:bg-amber-950/60 border border-amber-200 dark:border-amber-800/60',
                colorIcon: 'text-amber-600 dark:text-amber-400',
                btnConfirm: 'bg-amber-500 hover:bg-amber-600 text-white shadow-xs focus:ring-2 focus:ring-amber-500/20'
            };
        case 'success':
        case 'primary':
            return {
                bgIcon: 'bg-emerald-100 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800/60',
                colorIcon: 'text-[#499a13] dark:text-emerald-400',
                btnConfirm: 'bg-[#499a13] hover:bg-[#3d8210] text-white shadow-xs focus:ring-2 focus:ring-[#499a13]/20'
            };
        case 'info':
            return {
                bgIcon: 'bg-blue-100 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800/60',
                colorIcon: 'text-blue-600 dark:text-blue-400',
                btnConfirm: 'bg-blue-600 hover:bg-blue-700 text-white shadow-xs focus:ring-2 focus:ring-blue-500/20'
            };
        case 'danger':
        default:
            return {
                bgIcon: 'bg-rose-100 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-900/50',
                colorIcon: 'text-rose-600 dark:text-rose-400',
                btnConfirm: 'bg-rose-600 hover:bg-rose-700 text-white shadow-xs focus:ring-2 focus:ring-rose-500/20'
            };
    }
});
</script>

<template>
    <Modal :show="show" @close="onClose" :maxWidth="maxWidth" center>
        <div class="p-6 text-center">
            <!-- Icon -->
            <div 
                class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl mb-4 transition-transform animate-in zoom-in-95"
                :class="typeConfig.bgIcon"
            >
                <AlertTriangle v-if="type === 'warning'" class="h-7 w-7" :class="typeConfig.colorIcon" />
                <CheckCircle2 v-else-if="type === 'success' || type === 'primary'" class="h-7 w-7" :class="typeConfig.colorIcon" />
                <Info v-else-if="type === 'info'" class="h-7 w-7" :class="typeConfig.colorIcon" />
                <AlertCircle v-else class="h-7 w-7" :class="typeConfig.colorIcon" />
            </div>
            
            <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 mb-1.5">{{ title }}</h3>
            <p v-if="message" class="text-xs text-slate-500 dark:text-slate-400 mb-4 px-2 leading-relaxed">{{ message }}</p>

            <!-- Custom content / metadata slot -->
            <slot />
            
            <div class="flex justify-center gap-3 mt-6">
                <button 
                    @click="onClose" 
                    type="button" 
                    class="px-4 py-2.5 bg-white dark:bg-[#162032] border border-slate-200 dark:border-[#1f293d] rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-[#1f293d] transition-colors w-full cursor-pointer"
                >
                    {{ cancelText }}
                </button>
                <button 
                    @click="onConfirm" 
                    type="button" 
                    :disabled="loading"
                    class="px-4 py-2.5 rounded-xl text-xs font-bold transition-all w-full cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed inline-flex items-center justify-center gap-1.5"
                    :class="typeConfig.btnConfirm"
                >
                    <span v-if="loading" class="w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                    <span>{{ resolvedConfirmText }}</span>
                </button>
            </div>
        </div>
    </Modal>
</template>
