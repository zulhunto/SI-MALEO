<script setup>
import { useToast } from '@/Composables/useToast';

const { toasts, removeToast } = useToast();

const getIcon = (type) => {
    switch (type) {
        case 'success':
            return '<svg class="w-5 h-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>';
        case 'error':
        case 'danger':
            return '<svg class="w-5 h-5 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>';
        case 'warning':
            return '<svg class="w-5 h-5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>';
        default:
            return '<svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>';
    }
};

const getBackground = (type) => {
    if (type === 'error' || type === 'danger') return 'bg-white border-l-4 border-rose-500';
    if (type === 'warning') return 'bg-white border-l-4 border-amber-500';
    if (type === 'success') return 'bg-white border-l-4 border-emerald-500';
    return 'bg-white border-l-4 border-blue-500';
};
</script>

<template>
    <div class="fixed bottom-6 right-6 z-[100] flex flex-col gap-3 pointer-events-none w-80 max-w-full">
        <TransitionGroup 
            name="toast" 
            tag="div"
            class="flex flex-col gap-3"
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="transform translate-y-4 opacity-0"
            enter-to-class="transform translate-y-0 opacity-100"
            leave-active-class="transition duration-200 ease-in absolute w-full"
            leave-from-class="transform translate-y-0 opacity-100"
            leave-to-class="transform scale-95 opacity-0"
            move-active-class="transition duration-300 ease-out"
        >
            <div 
                v-for="toast in toasts" 
                :key="toast.id"
                class="pointer-events-auto rounded-lg shadow-lg flex items-center p-4 gap-3 bg-white"
                :class="getBackground(toast.type)"
            >
                <!-- Icon -->
                <div v-html="getIcon(toast.type)" class="flex-shrink-0"></div>
                
                <!-- Message -->
                <p class="text-sm font-medium text-slate-700 flex-1 break-words">
                    {{ toast.message }}
                </p>

                <!-- Close btn -->
                <button 
                    @click="removeToast(toast.id)"
                    class="flex-shrink-0 text-slate-400 hover:text-slate-600 transition-colors bg-slate-50 hover:bg-slate-100 p-1.5 rounded-md"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
        </TransitionGroup>
    </div>
</template>
