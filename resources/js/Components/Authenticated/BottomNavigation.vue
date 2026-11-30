<script setup>
import { ref, computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import QRScanHandler from '@/Components/Authenticated/QRScanHandler.vue';

const isActive = (href) => {
    if (!href) return false;
    const current = window.location.pathname;
    if (href === '/laporan') return current === '/laporan';
    return current === href || current.startsWith(href + '/');
};

const page = usePage();
const user = computed(() => page.props.auth?.user);
const role = computed(() => user.value?.role ?? 'user');
const namaTipe = computed(() => user.value?.tipe_user?.nama_tipe || user.value?.tipeUser?.nama_tipe || '');
const isOperatorSarpras = computed(() => role.value === 'operator' && namaTipe.value.toLowerCase().includes('sarpras'));
const canScan = computed(() => ['guru', 'kaprog', 'user'].includes(role.value) || isOperatorSarpras.value);

const scanHandlerRef = ref(null);

const items = computed(() => {
    if (role.value === 'kepsek') {
        return [
            { label: 'Beranda',   href: '/dashboard',            icon: 'home'        },
            { label: 'Laporan',   href: '/laporan',              icon: 'chart-bar'   },
            { label: 'KIB',       href: '/laporan/kib',          icon: 'cube'        },
            { label: 'KIR',       href: '/laporan/kir',          icon: 'building'    },
        ];
    }

    if (role.value === 'kaprog') {
        return [
            { label: 'Beranda', href: '/dashboard', icon: 'home' },
            { label: 'Modal', href: '/program-keahlian/inventaris/modal', icon: 'cube' },
            { label: 'Pindai QR', action: 'scan', icon: 'qrcode', isMiddle: true },
            { label: 'RKA', href: '/rka/pengajuan', icon: 'plus-circle' },
            { label: 'Lapor', href: '/program-keahlian/lapor-kerusakan', icon: 'warning' },
        ];
    }

    if (role.value === 'koordinator_mapel') {
        return [
            { label: 'Beranda', href: '/dashboard', icon: 'home' },
            { label: 'RKA', href: '/rka/pengajuan', icon: 'plus-circle' },
            { label: 'Histori', href: '/rka/histori', icon: 'clock' },
        ];
    }

    if (role.value === 'operator') {
        if (isOperatorSarpras.value) {
            return [
                { label: 'Beranda', href: '/dashboard', icon: 'home' },
                { label: 'Distribusi', href: '/distribusi', icon: 'boxes' },
                { label: 'Pindai QR', action: 'scan', icon: 'qrcode', isMiddle: true },
                { label: 'Modal', href: '/inventaris/modal', icon: 'cube' },
            ];
        } else {
            return [
                { label: 'Beranda', href: '/dashboard', icon: 'home' },
                { label: 'Distribusi', href: '/distribusi', icon: 'boxes' },
                { label: 'Modal', href: '/inventaris/modal', icon: 'cube' },
            ];
        }
    }

    // Guru — hanya peminjaman ruangan + lapor kerusakan
    if (role.value === 'guru') {
        return [
            { label: 'Beranda',    href: '/dashboard',              icon: 'home'     },
            { label: 'Ruangan',    href: '/guru/peminjaman',         icon: 'building' },
            { label: 'Pindai QR', action: 'scan', icon: 'qrcode',  isMiddle: true   },
            { label: 'Riwayat',   href: '/guru/riwayat-peminjaman', icon: 'clock'    },
            { label: 'Lapor',     href: '/guru/lapor-kerusakan',    icon: 'warning'  },
        ];
    }

    // Default user — peminjaman saja
    return [
        { label: 'Beranda', href: '/dashboard', icon: 'home' },
        { label: 'Aset', href: '/pinjam-aset', icon: 'cube' },
        { label: 'Pindai QR', action: 'scan', icon: 'qrcode', isMiddle: true },
        { label: 'Ruang', href: '/pinjam-ruangan', icon: 'building' },
        { label: 'Riwayat', href: '/riwayat-peminjaman', icon: 'clock' },
    ];
});
</script>

<template>
    <div 
        class="fixed bottom-0 left-0 right-0 z-50 bg-white/95 dark:bg-[#111827]/95 backdrop-blur-md border-t border-slate-200 dark:border-[#1f293d] shadow-[0_-4px_24px_rgba(0,0,0,0.04)] lg:hidden"
        style="padding-bottom: env(safe-area-inset-bottom);"
    >
        <div style="display:flex;align-items:flex-end;justify-content:space-around;padding:10px 8px;position:relative;">
            <template v-for="(item, index) in items" :key="index">
                
                <!-- Normal Nav Item -->
                <Link
                    v-if="!item.isMiddle"
                    :href="item.href"
                    class="flex flex-col items-center gap-1 no-underline flex-1 relative py-1.5 active:scale-95 transition-transform duration-150 select-none"
                >
                    <div 
                        class="w-12 h-7 rounded-2xl flex items-center justify-center transition-all duration-200"
                        :class="isActive(item.href) ? 'bg-[#f3fbee] dark:bg-emerald-950/60 text-[#499a13] dark:text-emerald-400 font-bold' : 'bg-transparent text-slate-400 dark:text-slate-500'"
                    >
                        <svg v-if="item.icon==='home'" xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        <svg v-if="item.icon==='arrows'" xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                        <svg v-if="item.icon==='cube'" xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                        <svg v-if="item.icon==='building'" xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        <svg v-if="item.icon==='plus-circle'" xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <svg v-if="item.icon==='clock'" xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <svg v-if="item.icon==='warning'" xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <svg v-if="item.icon==='chart-bar'" xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                        <svg v-if="item.icon==='currency'" xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <svg v-if="item.icon==='boxes'" xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.97 12.92A2 2 0 0 0 2 14.63v3.24a2 2 0 0 0 .97 1.71l3 1.8a2 2 0 0 0 2.06 0L12 19v-5.5l-5-3-4.03 2.42Z"/><path d="m7 16.5-4.74-2.85"/><path d="m7 16.5 5-3"/><path d="M7 16.5v5.17"/><path d="M12 13.5V19l3.97 2.38a2 2 0 0 0 2.06 0l3-1.8a2 2 0 0 0 .97-1.71v-3.24a2 2 0 0 0-.97-1.71L17 10.5l-5 3Z"/><path d="m17 16.5-5-3"/><path d="m17 16.5 4.74-2.85"/><path d="M17 16.5v5.17"/><path d="M7.97 4.42A2 2 0 0 0 7 6.13v4.37l5 3 5-3V6.13a2 2 0 0 0-.97-1.71l-3-1.8a2 2 0 0 0-2.06 0l-3 1.8Z"/><path d="M12 8 7.26 5.15"/><path d="m12 8 4.74-2.85"/><path d="M12 13.5V8"/></svg>
                    </div>
                    <span 
                        class="text-[10px] font-bold tracking-tight whitespace-nowrap truncate max-w-[62px] text-center transition-colors duration-200"
                        :class="isActive(item.href) ? 'text-[#499a13] dark:text-emerald-400 font-extrabold' : 'text-slate-400 dark:text-slate-500'"
                    >
                        {{ item.label }}
                    </span>
                </Link>

                <!-- Middle Button (Scan QR) -->
                <div v-else-if="canScan" class="flex-1 flex flex-col items-center relative -mt-6 pb-1.5 select-none">
                    <button 
                        type="button"
                        @click="scanHandlerRef?.open()"
                        class="w-13 h-13 rounded-full bg-[#499a13] hover:bg-[#3d8210] active:scale-90 text-white flex items-center justify-center border-none shadow-[0_4px_16px_rgba(73,154,19,0.45)] cursor-pointer mb-1.5 transition-transform duration-150"
                        style="width:52px;height:52px;"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm14 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                    </button>
                    <span class="text-[10px] font-bold text-slate-500 dark:text-slate-400 tracking-tight whitespace-nowrap">
                        {{ item.label }}
                    </span>
                </div>

            </template>
        </div>

        <!-- Unified QR Scanner & Action Handler -->
        <QRScanHandler ref="scanHandlerRef" />
    </div>
</template>

<style scoped>
@keyframes slideUp {
    from { transform: translateY(100%); }
    to { transform: translateY(0); }
}
</style>
