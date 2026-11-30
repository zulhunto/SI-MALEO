<script setup>
import { ref, computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import QRScanHandler from '@/Components/Authenticated/QRScanHandler.vue';
import { 
    Home, Users, Package, Building, ArrowRightLeft, Wrench, ArrowLeftRight, PlusCircle, Trash2, Clock, AlertTriangle, BarChart3, Settings, Scan, X, QrCode, DollarSign, FileText, ClipboardList, Boxes, Shield, Database, HardDrive
} from 'lucide-vue-next';

const iconMap = {
    'home': Home,
    'users': Users,
    'cube': Package,
    'building': Building,
    'switch': ArrowRightLeft,
    'wrench': Wrench,
    'arrows': ArrowLeftRight,
    'plus-circle': PlusCircle,
    'trash': Trash2,
    'clock': Clock,
    'warning': AlertTriangle,
    'chart-bar': BarChart3,
    'cog': Settings,
    'currency': DollarSign,
    'document-text': FileText,
    'clipboard-list': ClipboardList,
    'boxes': Boxes,
    'shield': Shield,
    'database': Database,
    'hard-drive': HardDrive,
    'check-circle': QrCode // fallback or update
};

defineProps({ 
    collapsed: { type: Boolean, default: false },
    mobileOpen: { type: Boolean, default: false },
});
const emit = defineEmits(['close-mobile']);

const scanHandlerRef = ref(null);

const page = usePage();
const user = computed(() => page.props.auth?.user);
const role = computed(() => user.value?.role ?? 'user');
const namaTipe = computed(() => user.value?.tipe_user?.nama_tipe || user.value?.tipeUser?.nama_tipe || '');
const isOperatorSarpras = computed(() => role.value === 'operator' && namaTipe.value.toLowerCase().includes('sarpras'));
const canScan = computed(() => ['guru', 'kaprog', 'user'].includes(role.value) || isOperatorSarpras.value);
const appSetting = computed(() => page.props.appSetting);
const appLogo = computed(() => appSetting.value?.logo ? `/storage/${appSetting.value.logo}` : '/logo aplikasi/MALEO_LOGO_CLEAN.png');
const sidebarLogo = computed(() => appSetting.value?.logo_sidebar ? `/storage/${appSetting.value.logo_sidebar}` : '/logo aplikasi/SIDEBAR_LOGO_CROPPED.png');
const appName = computed(() => appSetting.value?.nama_sistem || 'SI MALEO');
const appDesc = computed(() => appSetting.value?.deskripsi || 'SMK Negeri 1 Gorontalo');


const menuGroups = computed(() => {
    const r = role.value;
    if (r === 'admin') return [
        { label: 'UTAMA', items: [
            { label: 'Dashboard', href: '/dashboard', icon: 'home' },
        ]},
        { label: 'DATA MASTER', items: [
            { label: 'Data Master', href: '/data-master', icon: 'database' },
        ]},
        { label: 'SISTEM', items: [
            { label: 'Manajemen User', href: '/user', icon: 'users' },
            { label: 'Tipe User', href: '/tipe-user', icon: 'shield' },
            { label: 'Log Aktivitas', href: '/log-aktivitas', icon: 'chart-bar' },
            { label: 'Pengaturan Sistem', href: '/pengaturan-sistem', icon: 'cog' },
            { label: 'Backup & Restore', href: '/backup-restore', icon: 'hard-drive' },
        ]},
    ];
    if (r === 'sarpras') return [
        { label: 'UTAMA', items: [
            { label: 'Dashboard', href: '/dashboard', icon: 'home' },
        ]},
        { label: 'MANAJEMEN ASET', items: [
            { label: 'Inventaris Modal', href: '/inventaris/modal', icon: 'cube' },
            { label: 'Inventaris Habis Pakai', href: '/inventaris/habis-pakai', icon: 'boxes' },
            { label: 'Pengeluaran BHP', href: '/operator/pengeluaran-bhp', icon: 'clipboard-list' },
            { label: 'Mutasi Aset', href: '/mutasi', icon: 'switch' },
            { label: 'Ruangan', href: '/ruangan', icon: 'building' },
            { label: 'Distribusi Aset', href: '/distribusi', icon: 'boxes' },
            { label: 'Pemeliharaan', href: '/pemeliharaan', icon: 'wrench' },
        ]},
        { label: 'LAYANAN', items: [
            { label: 'Peminjaman', href: '/peminjaman', icon: 'arrows' },
        ]},
        { label: 'LAPORAN', items: [
            { label: 'Laporan', href: '/laporan', icon: 'chart-bar' },
        ]},
    ];
    if (r === 'waka') {
        const groups = [
            { label: 'UTAMA', items: [
                { label: 'Dashboard', href: '/dashboard', icon: 'home' },
            ]},
            { label: 'MANAJEMEN ASET', items: [
                { label: 'Inventaris Modal', href: '/inventaris/modal', icon: 'cube' },
                { label: 'Inventaris Habis Pakai', href: '/inventaris/habis-pakai', icon: 'boxes' },
                { label: 'Mutasi Aset', href: '/mutasi', icon: 'switch' },
                { label: 'Ruangan', href: '/ruangan', icon: 'building' },
                { label: 'Distribusi Aset', href: '/distribusi', icon: 'boxes' },
                { label: 'Pemeliharaan', href: '/pemeliharaan', icon: 'wrench' },
                { label: 'Penghapusan Aset', href: '/waka/penghapusan-aset', icon: 'trash' },
            ]},
            { label: 'LAYANAN', items: [
                { label: 'Peminjaman', href: '/peminjaman', icon: 'arrows' },
                { label: 'RKA (Review)', href: '/waka/rka', icon: 'document-text' },
                { label: 'Histori Review RKA', href: '/waka/rka/histori', icon: 'clock' },
            ]},
            { label: 'LAPORAN & ANGGARAN', items: [
                { label: 'Anggaran Pemeliharaan', href: '/waka/anggaran-pemeliharaan', icon: 'clipboard-list' },
                { label: 'Laporan', href: '/laporan', icon: 'chart-bar' },
            ]},
        ];

        // Jika Waka ingin mengajukan RKA juga (misal tipe waka kesiswaan/kurikulum)
        const isWakaPengaju = user.value?.tipe_user?.permissions?.includes('rka_pengajuan') || user.value?.tipeUser?.permissions?.includes('rka_pengajuan');
        if (isWakaPengaju || !user.value?.tipe_user) {
             groups.splice(2, 0, {
                 label: 'PERENCANAAN (USULAN)', items: [
                    { label: 'Pengajuan RKA', href: '/rka/pengajuan', icon: 'plus-circle' },
                    { label: 'Histori Pengajuan RKA', href: '/rka/histori', icon: 'clock' },
                 ]
             });
        }
        return groups;
    }
    if (r === 'kepsek') return [
        { label: 'UTAMA', items: [
            { label: 'Dashboard', href: '/dashboard', icon: 'home' },
        ]},
        { label: 'LAPORAN', items: [
            { label: 'Pusat Laporan', href: '/laporan', icon: 'chart-bar' },
            { label: 'KIB (Inventaris Modal)', href: '/laporan/kib', icon: 'cube' },
            { label: 'KIR (Inventaris Ruangan)', href: '/laporan/kir', icon: 'building' },
            { label: 'Rekapitulasi Kondisi', href: '/laporan/rekapitulasi', icon: 'database' },
            { label: 'Pengeluaran BHP', href: '/laporan/pengeluaran-bhp', icon: 'clipboard-list' },
            { label: 'Berita Acara', href: '/laporan/berita-acara', icon: 'document-text' },
        ]},
    ];
    if (r === 'kaprog') return [
        { label: 'UTAMA', items: [
            { label: 'Dashboard', href: '/dashboard', icon: 'home' },
        ]},
        { label: 'MANAJEMEN ASET', items: [
            { label: 'Inventaris Modal', href: '/program-keahlian/inventaris/modal', icon: 'cube' },
        ]},
        { label: 'PERENCANAAN & ANGGARAN', items: [
            { label: 'Pengajuan RKA', href: '/rka/pengajuan', icon: 'plus-circle' },
            { label: 'Histori Pengajuan RKA', href: '/rka/histori', icon: 'clock' },
        ]},
        { label: 'PELAPORAN', items: [
            { label: 'Lapor Kerusakan', href: '/program-keahlian/lapor-kerusakan', icon: 'warning' },
            { label: 'Riwayat Laporan', href: '/program-keahlian/riwayat-laporan', icon: 'clipboard-list' },
        ]},
    ];
    if (r === 'guru' || r === 'koordinator_mapel') {
        const perms = user.value?.tipe_user?.permissions || user.value?.tipeUser?.permissions || [];
        const isPengusulRKA = r === 'koordinator_mapel' || (Array.isArray(perms) && (perms.includes('rka_pengajuan') || perms.includes('*')));
        
        const groups = [
            { label: 'UTAMA', items: [
                { label: 'Dashboard', href: '/dashboard', icon: 'home' },
            ]},
        ];

        if (isPengusulRKA) {
            groups.push({
                label: 'PERENCANAAN & ANGGARAN', items: [
                    { label: 'Pengajuan RKA', href: '/rka/pengajuan', icon: 'plus-circle' },
                    { label: 'Histori Pengajuan RKA', href: '/rka/histori', icon: 'clock' },
                ]
            });
        }

        groups.push({
            label: 'LAYANAN', items: [
                { label: 'Pinjam Ruangan', href: '/guru/peminjaman', icon: 'building' },
                { label: 'Lapor Kerusakan', href: '/guru/lapor-kerusakan', icon: 'warning' },
            ]
        });

        groups.push({
            label: 'RIWAYAT', items: [
                { label: 'Riwayat Peminjaman', href: '/guru/riwayat-peminjaman', icon: 'clock' },
                { label: 'Riwayat Laporan', href: '/guru/riwayat-laporan', icon: 'clipboard-list' },
            ]
        });

        return groups;
    }
    if (r === 'operator') {
        const rawPerms = user.value?.tipe_user?.permissions || user.value?.tipeUser?.permissions;
        const perms = Array.isArray(rawPerms) ? rawPerms : null;
        const has = (key) => {
            if (!perms) return true;
            if (perms.includes(key) || perms.includes('*')) return true;
            if (key === 'inventaris_modal' && perms.includes('inventaris_modal_kelola')) return true;
            if (key === 'inventaris_habis_pakai' && perms.includes('inventaris_habis_pakai_kelola')) return true;
            return false;
        };

        const allOperatorGroups = [
            {
                label: 'UTAMA',
                items: [
                    { label: 'Dashboard', href: '/dashboard', icon: 'home' },
                ]
            },
            {
                label: 'MANAJEMEN ASET',
                items: [
                    { key: 'inventaris_modal', label: 'Inventaris Modal', href: '/inventaris/modal', icon: 'cube' },
                    { key: 'inventaris_habis_pakai', label: 'Inventaris Habis Pakai', href: '/inventaris/habis-pakai', icon: 'boxes' },
                    { key: 'histori_penerimaan_bhp', label: 'Histori Penerimaan BHP', href: '/operator/penerimaan-bhp', icon: 'clock' },
                    { key: 'mutasi_aset', label: 'Mutasi Aset', href: '/mutasi', icon: 'switch' },
                    { key: 'ruangan', label: 'Ruangan', href: '/ruangan', icon: 'building' },
                    { key: 'distribusi_aset', label: 'Distribusi Aset', href: '/distribusi', icon: 'boxes' },
                    { key: 'pengeluaran_bhp', label: 'Pengeluaran BHP', href: '/operator/pengeluaran-bhp', icon: 'clipboard-list' },
                    { key: 'pemeliharaan', label: 'Pemeliharaan', href: '/pemeliharaan', icon: 'wrench' },
                ].filter(i => has(i.key))
            },
            {
                label: 'PERENCANAAN & ANGGARAN',
                items: [
                    { key: 'kertas_kerja_rka', label: 'Kertas Kerja RKA', href: '/operator/rka', icon: 'document-text' },
                    { key: 'anggaran_pemeliharaan', label: 'Anggaran Pemeliharaan', href: '/operator/anggaran-pemeliharaan', icon: 'clipboard-list' },
                ].filter(i => has(i.key))
            },
            {
                label: 'LAYANAN',
                items: [
                    { key: 'peminjaman', label: 'Peminjaman', href: '/peminjaman', icon: 'arrows' },
                ].filter(i => has(i.key))
            },
            {
                label: 'LAPORAN',
                items: [
                    { key: 'laporan', label: 'Laporan', href: '/laporan', icon: 'chart-bar' },
                ].filter(i => has(i.key))
            }
        ];

        return allOperatorGroups.filter(g => g.items.length > 0);
    }
    // Guru — peminjaman gabungan + lapor kerusakan
    if (r === 'guru') return [
        { label: 'UTAMA', items: [
            { label: 'Dashboard', href: '/dashboard', icon: 'home' },
        ]},
        { label: 'PEMINJAMAN', items: [
            { label: 'Pinjam Ruangan', href: '/guru/peminjaman', icon: 'building' },
            { label: 'Riwayat Peminjaman', href: '/guru/riwayat-peminjaman', icon: 'clock' },
        ]},
        { label: 'PELAPORAN', items: [
            { label: 'Lapor Kerusakan', href: '/guru/lapor-kerusakan', icon: 'warning' },
        ]},
    ];

    // Fallback default
    return [
        { label: 'UTAMA', items: [
            { label: 'Dashboard', href: '/dashboard', icon: 'home' },
        ]},
    ];
});

const isActive = (href) => {
    const current = window.location.pathname;
    if (current === href) return true;
    if (href === '/waka/rka') {
        return current.startsWith('/waka/rka/') && !current.startsWith('/waka/rka/histori');
    }
    if (href === '/laporan') {
        return current === '/laporan';
    }
    return current.startsWith(href + '/');
};
</script>

<template>
    <aside
        :class="['fixed inset-y-0 left-0 z-50 lg:relative lg:translate-x-0 transition-transform duration-300 ease-in-out bg-white dark:bg-[#111827] border-r border-[#e8ecf0] dark:border-[#1f293d]', mobileOpen ? 'translate-x-0' : '-translate-x-full']"
        :style="`width:${collapsed ? '70px' : '235px'}; display:flex; flex-direction:column; height:100%; flex-shrink:0; box-shadow:2px 0 8px rgba(0,0,0,0.04);`"
    >
        <!-- Logo -->
        <div 
            class="border-b border-[#e8ecf0] dark:border-[#1f293d]"
            :style="`position:relative;display:flex;align-items:center;${collapsed ? 'justify-content:center;padding:0 8px;' : 'justify-content:space-between;padding:0 16px;'}height:65px;min-height:0;box-sizing:border-box;flex-shrink:0;z-index:5;`"
        >
            <Link 
                href="/dashboard" 
                :style="`display:flex;align-items:center;gap:11px;text-decoration:none;${collapsed ? 'justify-content:center;width:100%;' : 'min-width:0;'}`"
                title="SI MALEO - Dashboard"
            >
                <div 
                    class="bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700"
                    :style="`width:${collapsed ? '44px' : '42px'};height:${collapsed ? '44px' : '42px'};border-radius:11px;display:flex;align-items:center;justify-content:center;flex-shrink:0;box-shadow:0 1px 3px rgba(0,0,0,0.04);`"
                >
                    <img 
                        :src="sidebarLogo" 
                        alt="Logo SI MALEO" 
                        :style="`height:${collapsed ? '35px' : '33px'};width:auto;object-fit:contain;display:block;`" 
                    />
                </div>
                <div v-if="!collapsed" style="display:flex;flex-direction:column;justify-content:center;min-width:0;">
                    <span class="text-slate-900 dark:text-slate-100" style="font-size:16.5px;font-weight:800;letter-spacing:-0.2px;font-family:'Poppins', sans-serif;line-height:1.2;">
                        SI MALEO
                    </span>
                    <span class="text-emerald-700 dark:text-emerald-400" style="font-size:9.5px;font-weight:700;letter-spacing:0.4px;text-transform:uppercase;margin-top:2px;font-family:'Poppins', sans-serif;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                        SMK Negeri 1 Gorontalo
                    </span>
                </div>
            </Link>

            <button 
                v-if="!collapsed"
                @click="emit('close-mobile')" 
                class="lg:hidden text-slate-400 hover:text-slate-600 dark:text-slate-500 dark:hover:text-slate-300" 
                style="background:transparent;border:none;cursor:pointer;padding:4px;flex-shrink:0;margin-left:8px;"
            >
                <X class="w-6 h-6" />
            </button>
        </div>


        <!-- Navigation -->
        <nav style="flex:1;overflow-y:auto;padding:8px 10px;scrollbar-width:thin;scrollbar-color:#e2e8f0 transparent;">
            <template v-for="(group, index) in menuGroups" :key="index">
                
                <!-- Group with exactly 1 item (Standalone) -->
                <template v-if="group.items.length === 1">
                    <div v-if="collapsed && index > 0" style="height:1px;background:#f1f5f9;margin:6px 8px;"></div>
                    
                    <transition name="fade">
                        <p v-if="!collapsed && group.label" style="font-size:10px;font-weight:700;letter-spacing:1.2px;color:#94a3b8;padding:10px 8px 4px;text-transform:uppercase;">{{ group.label }}</p>
                    </transition>
                    
                    <Link
                        :href="group.items[0].href"
                        class="nav-item"
                        :style="`display:flex;align-items:center;gap:10px;border-radius:10px;padding:9px 10px;text-decoration:none;font-size:13px;font-weight:600;margin-bottom:2px;position:relative;transition:all 0.15s;justify-content:${collapsed ? 'center' : 'flex-start'};${isActive(group.items[0].href) ? 'background:#f1f5f9;color:#334155;' : 'color:#5b6b79;'}`"
                    >
                        <span v-if="isActive(group.items[0].href) && !collapsed" style="position:absolute;left:0;top:50%;transform:translateY(-50%);width:3px;height:20px;background:#334155;border-radius:0 3px 3px 0;"></span>
                        
                        <span style="flex-shrink:0;display:flex;" :style="isActive(group.items[0].href) ? 'color:#334155' : 'color:#8c9eab'">
                            <component :is="iconMap[group.items[0].icon]" class="w-[18px] h-[18px]" stroke-width="2" />
                        </span>

                        <transition name="fade">
                            <span v-if="!collapsed" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ group.items[0].label }}</span>
                        </transition>

                        <div v-if="collapsed" class="sidebar-tooltip" style="position:absolute;left:calc(100% + 12px);top:50%;transform:translateY(-50%);background:#1e293b;color:white;font-size:12px;padding:4px 10px;border-radius:6px;white-space:nowrap;opacity:0;pointer-events:none;transition:opacity 0.15s;z-index:99;">
                            {{ group.items[0].label }}
                        </div>
                    </Link>
                </template>

                <!-- Group with >1 item -->
                <template v-else>
                    <div v-if="collapsed && index > 0" style="height:1px;background:#f1f5f9;margin:6px 8px;"></div>

                    <transition name="fade">
                        <p v-if="!collapsed" style="font-size:10px;font-weight:700;letter-spacing:1.2px;color:#94a3b8;padding:10px 8px 4px;">{{ group.label }}</p>
                    </transition>
                    <template v-for="item in group.items" :key="item.href">
                        <Link
                            :href="item.href"
                            class="nav-item"
                            :style="`display:flex;align-items:center;gap:10px;border-radius:10px;padding:9px 10px;text-decoration:none;font-size:13px;font-weight:600;margin-bottom:2px;position:relative;transition:all 0.15s;justify-content:${collapsed ? 'center' : 'flex-start'};${isActive(item.href) ? 'background:#f1f5f9;color:#334155;' : 'color:#5b6b79;'}`"
                        >
                            <span v-if="isActive(item.href) && !collapsed" style="position:absolute;left:0;top:50%;transform:translateY(-50%);width:3px;height:20px;background:#334155;border-radius:0 3px 3px 0;"></span>
                            <span style="flex-shrink:0;display:flex;" :style="isActive(item.href) ? 'color:#334155' : 'color:#8c9eab'">
                                <component :is="iconMap[item.icon]" class="w-[18px] h-[18px]" stroke-width="2" />
                            </span>
                            <transition name="fade">
                                <span v-if="!collapsed" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ item.label }}</span>
                            </transition>

                            <!-- Badge Pending Counter -->
                            <span v-if="!collapsed && item.badge > 0" style="margin-left:auto;background:#ef4444;color:#fff;font-size:10px;font-weight:700;padding:1px 6px;border-radius:999px;line-height:1.4;">
                                {{ item.badge }}
                            </span>
                            <span v-if="collapsed && item.badge > 0" style="position:absolute;top:6px;right:6px;width:7px;height:7px;background:#ef4444;border-radius:50%;border:1.5px solid #fff;"></span>

                            <div v-if="collapsed" class="sidebar-tooltip" style="position:absolute;left:calc(100% + 12px);top:50%;transform:translateY(-50%);background:#1e293b;color:white;font-size:12px;padding:4px 10px;border-radius:6px;white-space:nowrap;opacity:0;pointer-events:none;transition:opacity 0.15s;z-index:99;">
                                {{ item.label }} {{ item.badge > 0 ? `(${item.badge} pending)` : '' }}
                            </div>
                        </Link>
                    </template>
                </template>
            </template>
        </nav>

        <!-- Pindai QR Button (only for guru, kaprog, user, and operator Sarpras) -->
        <div v-if="canScan" style="padding:12px 10px;border-top:1px solid #f1f5f9;">
            <button
                @click="scanHandlerRef?.open()"
                :style="`width:100%;display:flex;align-items:center;gap:10px;border-radius:10px;padding:10px;border:none;cursor:pointer;font-size:13px;font-weight:700;transition:all 0.2s;justify-content:${collapsed ? 'center' : 'flex-start'};background:linear-gradient(135deg,#3a7c0e,#499a13);color:#fff;box-shadow:0 4px 12px rgba(73,154,19,0.3);`"
                @mouseover="$event.currentTarget.style.boxShadow='0 6px 16px rgba(73,154,19,0.45)';$event.currentTarget.style.transform='translateY(-1px)'"
                @mouseleave="$event.currentTarget.style.boxShadow='0 4px 12px rgba(73,154,19,0.3)';$event.currentTarget.style.transform='translateY(0)'"
            >
                <Scan class="w-[18px] h-[18px] shrink-0" />
                <transition name="fade">
                    <span v-if="!collapsed">Pindai QR</span>
                </transition>
            </button>
        </div>

        <!-- App Info Footer -->
        <div class="border-t border-slate-100 dark:border-[#1f293d]" style="padding:12px 16px;">
            <transition name="fade">
                <div v-if="!collapsed">
                    <p class="text-xs font-semibold text-slate-800 dark:text-slate-100 m-0 mb-0.5">{{ appName }}</p>
                    <p class="text-[10px] text-slate-400 dark:text-slate-500 m-0 mb-1 leading-normal">{{ appDesc }}</p>
                    <p class="text-[10px] text-slate-400 dark:text-slate-600 m-0">Versi 1.0.0</p>
                </div>
            </transition>
            <transition name="fade">
                <div v-if="collapsed" style="text-align:center;">
                    <p class="text-[9px] text-slate-400 dark:text-slate-600 m-0">v1.0</p>
                </div>
            </transition>
        </div>
    </aside>

    <!-- Unified QR Scanner & Action Handler -->
    <QRScanHandler ref="scanHandlerRef" />
</template>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 0.15s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
.nav-item:hover .sidebar-tooltip { opacity: 1 !important; }
nav::-webkit-scrollbar { width: 3px; }
nav::-webkit-scrollbar-track { background: transparent; }
nav::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 3px; }

@keyframes popIn {
    from { opacity: 0; transform: scale(0.9); }
    to   { opacity: 1; transform: scale(1); }
}
</style>