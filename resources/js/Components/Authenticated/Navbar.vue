<script setup>
import { ref, computed, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Menu, ChevronRight, Bell, ChevronDown, User, LogOut, Sun, Moon, Download } from 'lucide-vue-next';
import axios from 'axios';
import { useDarkMode } from '@/Composables/useDarkMode';
import { usePwa } from '@/Composables/usePwa';

const props = defineProps({
    collapsed: { type: Boolean, default: false },
    pageTitle: { type: String, default: '' },
    isMobile: { type: Boolean, default: false },
});
const emit = defineEmits(['toggle-sidebar']);

const page = usePage();
const user = computed(() => page.props.auth.user);
const role = computed(() => user.value?.role ?? 'user');
const roleLabel = computed(() => ({ admin: 'Administrator', waka: 'Waka Sarpras', user: 'Pengguna' })[role.value] ?? 'Pengguna');
const initials = computed(() => (user.value?.name ?? 'U').split(' ').slice(0, 2).map(n => n[0]).join('').toUpperCase());
const appSetting = computed(() => page.props.appSetting);
const appName = computed(() => appSetting.value?.nama_sistem || 'MALEO');

const notifOpen = ref(false);
const userOpen = ref(false);
const showLogoutModal = ref(false);
const isMarkingRead = ref(false);

const { isInstallable, isInstalled, installPwa } = usePwa();

const localNotifications = ref([]);
const localUnreadCount = ref(0);

const updateFromProps = () => {
    const list = page.props.auth?.notifications ?? [];
    localNotifications.value = list.map(n => ({
        id: n.id,
        title: n.judul,
        message: n.pesan,
        time: n.created_at ? new Date(n.created_at).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }) : 'Baru saja',
        unread: !n.dibaca,
        link: n.link,
    }));
    localUnreadCount.value = page.props.auth?.unreadNotificationsCount ?? 0;
};

watch(() => [page.props.auth?.notifications, page.props.auth?.unreadNotificationsCount], () => {
    updateFromProps();
}, { immediate: true, deep: true });

const resolveNotificationLink = (rawLink, currentRole) => {
    if (!rawLink) return '/dashboard';
    const link = rawLink.trim();

    // 1. Laporan Kerusakan links
    if (link.startsWith('/laporan-kerusakan')) {
        if (currentRole === 'guru') return '/guru/riwayat-laporan';
        if (currentRole === 'kaprog') return '/program-keahlian/riwayat-laporan';
        if (['waka', 'admin', 'sarpras', 'operator'].includes(currentRole)) return '/pemeliharaan?tab=laporan';
        return '/riwayat-laporan';
    }

    // 2. Pemeliharaan links (pelapor melihat status perbaikan)
    if (link.startsWith('/pemeliharaan')) {
        if (currentRole === 'guru') return '/guru/riwayat-laporan';
        if (currentRole === 'kaprog') return '/program-keahlian/riwayat-laporan';
        if (currentRole === 'user') return '/riwayat-laporan';
    }

    // 3. Waka RKA review links
    if (link.startsWith('/waka/rka') || link.includes('/review')) {
        if (!['waka', 'kepsek', 'sarpras', 'admin'].includes(currentRole)) {
            return '/rka/histori';
        }
    }

    // 4. Operator RKA Kertas Kerja links
    if (link.startsWith('/operator/rka')) {
        if (!['operator', 'admin'].includes(currentRole)) {
            return '/rka/histori';
        }
    }

    // 5. Inventaris Modal links
    if (link === '/inventaris/modal' && currentRole === 'kaprog') {
        return '/program-keahlian/inventaris/modal';
    }

    // 6. Inventaris Habis Pakai links (Kaprog tidak boleh akses BHP)
    if (link.startsWith('/inventaris/habis-pakai') && currentRole === 'kaprog') {
        return '/program-keahlian/inventaris/modal';
    }

    // 7. Peminjaman links
    if (link === '/peminjaman') {
        if (currentRole === 'guru') return '/guru/peminjaman';
        if (currentRole === 'user') return '/pinjam-aset';
    }

    // 8. Riwayat Peminjaman
    if (link === '/riwayat-peminjaman') {
        if (currentRole === 'guru') return '/guru/riwayat-peminjaman';
        if (currentRole === 'user') return '/riwayat-peminjaman';
    }

    // 9. Mutasi Aset links
    if (link.startsWith('/mutasi')) {
        if (['guru', 'kaprog', 'user'].includes(currentRole)) {
            return '/dashboard';
        }
    }

    // 10. Penghapusan Aset links
    if (link.startsWith('/waka/penghapusan-aset')) {
        if (!['waka', 'admin', 'sarpras'].includes(currentRole)) {
            return '/dashboard';
        }
    }

    // 11. Old riwayat-laporan-kerusakan link backward compatibility
    if (link.includes('riwayat-laporan-kerusakan')) {
        if (currentRole === 'guru') return '/guru/riwayat-laporan';
        if (currentRole === 'kaprog') return '/program-keahlian/riwayat-laporan';
        return '/riwayat-laporan';
    }

    return link;
};

const handleNotifClick = async (n) => {
    if (n.unread && n.id) {
        n.unread = false;
        if (localUnreadCount.value > 0) {
            localUnreadCount.value--;
        }
        try {
            await axios.post(`/notifikasi/${n.id}/read`);
            router.reload({ only: ['auth'] });
        } catch (err) {
            console.error('Gagal menandai notifikasi dibaca:', err);
        }
    }
    if (n.link) {
        notifOpen.value = false;
        const targetLink = resolveNotificationLink(n.link, role.value);
        router.visit(targetLink);
    }
};

const markAllRead = async () => {
    if (localUnreadCount.value === 0 || isMarkingRead.value) return;
    isMarkingRead.value = true;

    // Optimistic UI update: semua item langsung dibaca dan badge hilang seketika
    localNotifications.value.forEach(n => { n.unread = false; });
    localUnreadCount.value = 0;

    try {
        await axios.post('/notifikasi/read-all');
        router.reload({ only: ['auth'] });
    } catch (err) {
        console.error('Gagal menandai semua notifikasi:', err);
    } finally {
        isMarkingRead.value = false;
    }
};

const { isDark, toggleDarkMode } = useDarkMode();

const logout = () => router.post(route('logout'));

const closeAll = () => { notifOpen.value = false; userOpen.value = false; };
</script>

<template>
    <header class="navbar-header bg-white dark:bg-[#111827] border-b border-[#e8ecf0] dark:border-[#1f293d] transition-colors duration-200" style="display:flex;align-items:center;justify-content:space-between;padding:0 20px;height:65px;flex-shrink:0;z-index:20;box-shadow:0 1px 4px rgba(0,0,0,0.04);">
        <!-- Left -->
        <div class="flex items-center gap-2 sm:gap-3 min-w-0 flex-1">
            <!-- Toggle Sidebar -->
            <button
                v-if="!(isMobile && role === 'user')"
                @click="emit('toggle-sidebar')"
                style="width:34px;height:34px;border-radius:8px;border:none;background:transparent;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:background 0.15s;"
                class="text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-100 hover:bg-slate-100 dark:hover:bg-slate-800 shrink-0 active:scale-90"
            >
                <Menu class="w-5 h-5" />
            </button>


            <!-- Breadcrumb -->
            <div v-if="pageTitle" class="flex items-center gap-1.5 min-w-0 overflow-hidden">
                <span class="hidden sm:inline text-xs text-slate-400 dark:text-slate-500 shrink-0">{{ appName }}</span>
                <ChevronRight class="hidden sm:inline w-3.5 h-3.5 text-slate-300 dark:text-slate-600 shrink-0" stroke-width="2.5" />
                <span class="text-[13px] sm:text-sm font-bold text-slate-800 dark:text-slate-100 truncate whitespace-nowrap">{{ pageTitle }}</span>
            </div>
        </div>

        <!-- Right -->
        <div style="display:flex;align-items:center;gap:6px;">
            <!-- PWA Install Button (Header) -->
            <button
                v-if="isInstallable && !isInstalled"
                type="button"
                @click="installPwa"
                title="Install SI MALEO ke Perangkat"
                class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-[#499a13] dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800/50 hover:bg-emerald-100 dark:hover:bg-emerald-900/50 text-xs font-bold transition-all cursor-pointer shadow-xs"
            >
                <Download class="w-3.5 h-3.5" />
                <span>Install App</span>
            </button>

            <!-- Dark Mode Toggle Button (di samping Notifikasi) -->
            <button
                type="button"
                @click="toggleDarkMode"
                :title="isDark ? 'Beralih ke Mode Terang' : 'Beralih ke Mode Gelap'"
                style="width:36px;height:36px;border-radius:10px;border:none;background:transparent;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:all 0.15s;"
                class="hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-500 hover:text-slate-800 dark:text-slate-300 dark:hover:text-amber-400"
            >
                <Sun v-if="isDark" class="w-5 h-5 text-amber-400 transition-transform duration-200 hover:rotate-45" />
                <Moon v-else class="w-5 h-5 text-slate-600 dark:text-slate-400 transition-transform duration-200 hover:-rotate-12" />
            </button>

            <!-- Notifikasi -->
            <div style="position:relative;">
                <button
                    @click="notifOpen = !notifOpen; userOpen = false"
                    style="width:36px;height:36px;border-radius:10px;border:none;background:transparent;cursor:pointer;display:flex;align-items:center;justify-content:center;position:relative;transition:all 0.15s;"
                    class="text-slate-500 hover:text-slate-800 dark:text-slate-300 dark:hover:text-slate-100 hover:bg-slate-100 dark:hover:bg-slate-800"
                >
                    <Bell class="w-5 h-5" />
                    <!-- Tanda Notifikasi Radar Ripple (Sesuai Referensi) -->
                    <span
                        v-if="localUnreadCount > 0"
                        class="absolute top-0.5 right-0.5 flex items-center justify-center pointer-events-none select-none"
                    >
                        <!-- Radar Ripple / Ping Aura Bulat di Belakang Badge -->
                        <span class="absolute inline-flex w-full h-full rounded-full bg-red-500 notif-radar"></span>
                        
                        <!-- Solid Badge (Tetap Tajam & Solid di Depan) -->
                        <span class="relative z-10 min-w-[18px] h-[18px] px-1 flex items-center justify-center rounded-full bg-red-500 text-white text-[10px] font-bold leading-none border-2 border-white dark:border-[#111827] shadow-xs">
                            {{ localUnreadCount > 99 ? '99+' : localUnreadCount }}
                        </span>
                    </span>
                </button>

                <!-- Notif Dropdown -->
                <transition name="dropdown">
                    <div v-if="notifOpen" class="w-[300px] sm:w-[320px] -right-[65px] sm:right-0 bg-white dark:bg-[#111827] text-slate-800 dark:text-slate-100 border border-[#e8ecf0] dark:border-[#1f293d]" style="position:absolute;top:calc(100% + 8px);border-radius:14px;box-shadow:0 10px 40px rgba(0,0,0,0.12);z-index:50;overflow:hidden;">
                        <div class="border-b border-slate-100 dark:border-slate-800" style="display:flex;align-items:center;justify-content:space-between;padding:14px 16px;">
                            <div style="display:flex;align-items:center;gap:6px;">
                                <span class="text-sm font-bold text-slate-800 dark:text-slate-100">Notifikasi</span>
                                <span v-if="localUnreadCount > 0" class="bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800" style="font-size:10px;font-weight:700;padding:1px 6px;border-radius:10px;">
                                    {{ localUnreadCount }} baru
                                </span>
                            </div>
                            <button
                                type="button"
                                @click.stop="markAllRead"
                                :disabled="localUnreadCount === 0 || isMarkingRead"
                                style="font-size:11px;font-weight:600;border:none;background:transparent;padding:2px 6px;border-radius:6px;transition:all 0.15s;"
                                :style="localUnreadCount > 0 ? 'color:#499a13;cursor:pointer;' : 'color:#94a3b8;cursor:default;'"
                                class="hover:underline disabled:hover:no-underline"
                            >
                                <span v-if="isMarkingRead" style="display:inline-flex;align-items:center;gap:4px;">
                                    <span style="display:inline-block;width:10px;height:10px;border:2px solid #499a13;border-top-color:transparent;border-radius:50%;animation:spin 0.6s linear infinite;"></span>
                                    Memproses...
                                </span>
                                <span v-else>Tandai dibaca</span>
                            </button>
                        </div>
                        <div style="max-height:280px;overflow-y:auto;">
                            <div v-if="localNotifications.length === 0" style="padding:28px 16px;text-align:center;">
                                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 m-0">Tidak ada notifikasi</p>
                                <p class="text-xs text-slate-400 dark:text-slate-500 mt-1 mb-0">Anda belum memiliki riwayat notifikasi baru.</p>
                            </div>
                            <div v-else
                                v-for="n in localNotifications" :key="n.id"
                                @click="handleNotifClick(n)"
                                class="border-b border-slate-100 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800/60 transition-colors"
                                :class="n.unread ? 'bg-slate-50/60 dark:bg-slate-800/40' : 'bg-white dark:bg-[#111827]'"
                                style="display:flex;align-items:flex-start;gap:10px;padding:12px 16px;cursor:pointer;"
                            >
                                <div style="margin-top:4px;width:8px;height:8px;border-radius:50%;flex-shrink:0;" :style="n.unread ? 'background:#499a13;' : 'background:#94a3b8;'"></div>
                                <div style="flex:1;">
                                    <p class="text-xs text-slate-700 dark:text-slate-200 m-0" :class="n.unread ? 'font-semibold' : 'font-normal'" style="line-height:1.5;">
                                        {{ n.message }}
                                    </p>
                                    <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5 mb-0">{{ n.time }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="border-t border-slate-100 dark:border-slate-800 bg-slate-50 dark:bg-[#0b0f19]" style="padding:10px 16px;text-align:center;">
                            <span class="text-[11px] text-slate-400 dark:text-slate-500">
                                Menampilkan riwayat notifikasi sistem
                            </span>
                        </div>
                    </div>
                </transition>
            </div>

            <!-- Divider -->
            <div class="w-px h-6 bg-slate-200 dark:bg-slate-800 mx-1"></div>

            <!-- User -->
            <div style="position:relative;">
                <button
                    @click="userOpen = !userOpen; notifOpen = false"
                    style="display:flex;align-items:center;gap:8px;border-radius:10px;border:none;background:transparent;cursor:pointer;padding:4px 8px;transition:background 0.15s;"
                    class="hover:bg-slate-100 dark:hover:bg-slate-800"
                >
                    <div style="width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,#499a13 0%,#6b9fff 100%);display:flex;align-items:center;justify-content:center;color:white;font-size:12px;font-weight:700;">
                        {{ initials }}
                    </div>
                    <div style="text-align:left;display:none;" class="sm-show">
                        <p class="text-sm font-semibold text-slate-800 dark:text-slate-100 leading-tight m-0">{{ user?.name }}</p>
                        <p class="text-xs text-slate-400 dark:text-slate-400 m-0">{{ roleLabel }}</p>
                    </div>
                    <ChevronDown class="w-4 h-4 text-slate-400" stroke-width="2.5" />
                </button>

                <!-- User Dropdown -->
                <transition name="dropdown">
                    <div v-if="userOpen" class="bg-white dark:bg-[#111827] text-slate-800 dark:text-slate-100 border border-[#e8ecf0] dark:border-[#1f293d]" style="position:absolute;right:0;top:calc(100% + 8px);width:220px;border-radius:14px;box-shadow:0 10px 40px rgba(0,0,0,0.12);z-index:50;overflow:hidden;">
                        <div class="border-b border-slate-100 dark:border-slate-800" style="padding:14px 16px;">
                            <p class="text-sm font-bold text-slate-800 dark:text-slate-100 m-0">{{ user?.name }}</p>
                            <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5 m-0 overflow-hidden text-ellipsis whitespace-nowrap">{{ user?.email }}</p>
                        </div>
                        <div v-if="!isInstalled" style="padding:6px 6px 0;">
                            <button 
                                type="button" 
                                @click="installPwa(); userOpen = false" 
                                class="w-full text-[#499a13] dark:text-emerald-400 bg-emerald-50/70 dark:bg-emerald-950/40 hover:bg-emerald-100/70 dark:hover:bg-emerald-900/40 border border-emerald-200/60 dark:border-emerald-800/40" 
                                style="display:flex;align-items:center;gap:10px;padding:8px 10px;border-radius:8px;font-size:12.5px;font-weight:600;text-align:left;cursor:pointer;transition:all 0.15s;"
                            >
                                <Download class="w-4 h-4 text-[#499a13] shrink-0" />
                                <span>Install SI MALEO</span>
                            </button>
                        </div>
                        <div style="padding:6px;">
                            <Link :href="route('profile.edit')" class="text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800" style="display:flex;align-items:center;gap:10px;padding:8px 10px;border-radius:8px;font-size:13px;text-decoration:none;transition:background 0.1s;">
                                <User class="w-4 h-4" />
                                Profil Saya
                            </Link>
                        </div>
                        <div class="border-t border-slate-100 dark:border-slate-800" style="padding:6px;">
                            <button @click="showLogoutModal = true; userOpen = false" class="hover:bg-rose-50 dark:hover:bg-rose-950/40 text-rose-500" style="display:flex;align-items:center;gap:10px;padding:8px 10px;border-radius:8px;font-size:13px;width:100%;text-align:left;border:none;background:transparent;cursor:pointer;transition:background 0.1s;">
                                <LogOut class="w-4 h-4" />
                                Keluar
                            </button>
                        </div>
                    </div>
                </transition>
            </div>
        </div>

    </header>

    <!-- Logout Modal (Teleported to body to cover entire screen including sidebar) -->
    <Teleport to="body">
        <transition name="modal">
            <div v-if="showLogoutModal" style="position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(15,23,42,0.6);backdrop-filter:blur(4px);display:flex;align-items:center;justify-content:center;z-index:9999;">
                <div class="modal-box bg-white dark:bg-[#111827] text-slate-800 dark:text-slate-100 border border-transparent dark:border-slate-800" style="width:100%;max-width:360px;border-radius:16px;box-shadow:0 20px 25px -5px rgba(0,0,0,0.25);overflow:hidden;margin:0 20px;">
                    <div style="padding:24px;text-align:center;">
                        <div class="bg-red-100 dark:bg-red-950/60" style="width:48px;height:48px;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
                            <LogOut class="w-6 h-6 text-red-600 dark:text-red-400" />
                        </div>
                        <h3 class="text-base font-bold text-slate-800 dark:text-slate-100" style="margin:0 0 8px;">Konfirmasi Keluar</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400" style="margin:0;line-height:1.5;">Apakah Anda yakin ingin keluar dari aplikasi? Sesi Anda akan diakhiri.</p>
                    </div>
                    <div class="bg-slate-50 dark:bg-[#0b0f19] border-t border-slate-100 dark:border-slate-800" style="padding:16px 24px;display:flex;gap:12px;">
                        <button @click="showLogoutModal = false" class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700" style="flex:1;padding:10px;border-radius:10px;font-size:13px;font-weight:600;cursor:pointer;transition:all 0.15s;">Batal</button>
                        <button @click="logout" style="flex:1;padding:10px;border-radius:10px;border:none;background:#ef4444;color:#fff;font-size:13px;font-weight:600;cursor:pointer;transition:all 0.15s;box-shadow:0 4px 6px -1px rgba(239,68,68,0.2);">Ya, Keluar</button>
                    </div>
                </div>
            </div>
        </transition>
    </Teleport>
</template>

<style scoped>
.dropdown-enter-active, .dropdown-leave-active { transition: opacity 0.15s ease, transform 0.15s ease; }
.dropdown-enter-from, .dropdown-leave-to { opacity: 0; transform: translateY(-6px) scale(0.97); }

.modal-enter-active, .modal-leave-active { transition: opacity 0.2s ease; }
.modal-enter-from, .modal-leave-to { opacity: 0; }
.modal-enter-active .modal-box, .modal-leave-active .modal-box { transition: transform 0.2s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
.modal-enter-from .modal-box, .modal-leave-to .modal-box { transform: scale(0.9); }

@keyframes notif-radar {
    0% {
        transform: scale(1);
        opacity: 0.75;
    }
    70%, 100% {
        transform: scale(2.15);
        opacity: 0;
    }
}
.notif-radar {
    animation: notif-radar 1.8s cubic-bezier(0, 0, 0.2, 1) infinite;
    pointer-events: none;
    transform-origin: center;
}

@media (prefers-reduced-motion: reduce) {
    .notif-radar {
        animation: none;
        display: none;
    }
}

@media (min-width: 640px) { .sm-show { display: block !important; } }
</style>
