<script setup>
import { ref, computed, onMounted } from 'vue';
import { Head, Link, usePage, router } from '@inertiajs/vue3';

// Enforce pristine light theme on Welcome page before login
onMounted(() => {
    document.documentElement.classList.remove('dark');
});
import {
    ArrowRightIcon,
    QrCodeIcon,
    ClipboardDocumentCheckIcon,
    ShoppingCartIcon,
    WrenchScrewdriverIcon,
    ArrowsRightLeftIcon,
    ChartBarIcon,
    ClockIcon,
    PencilSquareIcon,
    BookOpenIcon,
    BuildingOffice2Icon,
    XMarkIcon,
    MapPinIcon,
    UsersIcon,
    ComputerDesktopIcon,
    TagIcon,
    ArrowPathIcon,
} from '@heroicons/vue/24/outline';
import Navbar from '@/Components/Public/Navbar.vue';
import Footer from '@/Components/Public/Footer.vue';

const page = usePage();
const selectedAset = ref(null);
const showModal = ref(false);
const showLoginConfirm = ref(false);
const pinjamTarget = ref(null);

// Interactive 3D Flip Card: Logo Sekolah & Logo MALEO <-> Foto Tim Magang (Zulkarnain Huntu & Galang Tolinggi)
const isFlipped = ref(false);
const toggleFlip = () => {
    isFlipped.value = !isFlipped.value;
};

const openDetail = (item) => {
    selectedAset.value = item;
    showModal.value = true;
};

const closeModal = () => {
    showModal.value = false;
    setTimeout(() => { selectedAset.value = null; }, 300);
};

const openPinjam = (item) => {
    if (!page.props.auth?.user) {
        pinjamTarget.value = item;
        showLoginConfirm.value = true;
        return;
    }
    router.visit(route('aset'));
};

const closeLoginConfirm = () => {
    showLoginConfirm.value = false;
    setTimeout(() => { pinjamTarget.value = null; }, 300);
};

const props = defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
    ruangansProp: {
        type: Array,
        default: () => []
    },
    stats: {
        type: Object,
        default: () => ({
            totalAset: 0,
            asetTersedia: 0,
            totalRuangan: 0,
            modul: 6,
            digital: '100%',
        })
    }
});

const asets = computed(() => usePage().props.ruangansProp);

const panduan = [
    { 
        icon: PencilSquareIcon, 
        title: 'Pengajuan & Booking Jadwal', 
        desc: 'Peminjaman sarana dengan opsi Pinjam Langsung atau Booking Terencana, didukung validasi bentrok jadwal otomatis.' 
    },
    { 
        icon: ClipboardDocumentCheckIcon, 
        title: 'Validasi Petugas Sarpras', 
        desc: 'Petugas Sarpras meninjau jadwal dan kelaikan. Pengajuan yang disetujui otomatis mengunci status aset di inventaris.' 
    },
    { 
        icon: BookOpenIcon, 
        title: 'Pengembalian & Pemeriksaan', 
        desc: 'Peminjam mengembalikan fasilitas tepat waktu; kendala atau kerusakan fisik langsung diteruskan ke modul Pemeliharaan.' 
    },
];
</script>

<template>
    <Head title="Beranda" />

    <div class="relative min-h-screen overflow-hidden bg-slate-50">
        <!-- Soft background decorations -->
        <div class="hidden md:block pointer-events-none select-none">
            <!-- Soft blobs: slate + indigo, very subtle -->
            <div class="absolute -top-40 -right-40 h-[480px] w-[480px] rounded-full bg-gradient-to-br from-slate-200/40 to-indigo-100/30 blur-3xl"></div>
            <div class="absolute top-1/3 -left-32 h-80 w-80 rounded-full bg-gradient-to-br from-slate-100/50 to-sky-100/30 blur-3xl"></div>
            <div class="absolute bottom-20 right-1/4 h-64 w-64 rounded-full bg-gradient-to-br from-indigo-50/40 to-slate-100/30 blur-2xl"></div>
            <!-- Dot grid accent top-left -->
            <svg class="absolute top-24 left-10 opacity-[0.07]" width="120" height="120" viewBox="0 0 120 120">
                <defs><pattern id="dots-tl" x="0" y="0" width="12" height="12" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1.5" fill="#64748b"/></pattern></defs>
                <rect width="120" height="120" fill="url(#dots-tl)"/>
            </svg>
            <!-- Dot grid accent bottom-right -->
            <svg class="absolute bottom-32 right-12 opacity-[0.07]" width="100" height="100" viewBox="0 0 100 100">
                <defs><pattern id="dots-br" x="0" y="0" width="12" height="12" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1.5" fill="#64748b"/></pattern></defs>
                <rect width="100" height="100" fill="url(#dots-br)"/>
            </svg>
            <!-- Thin ring accent -->
            <svg class="absolute top-1/2 right-16 opacity-[0.06]" width="200" height="200" viewBox="0 0 200 200">
                <circle cx="100" cy="100" r="90" stroke="#94a3b8" stroke-width="1.5" fill="none"/>
                <circle cx="100" cy="100" r="60" stroke="#94a3b8" stroke-width="1" fill="none"/>
            </svg>
        </div>

        <Navbar :canLogin="canLogin" :canRegister="canRegister" />

        <!-- Hero -->
        <main id="beranda" class="relative z-10 flex flex-col items-center justify-between min-h-screen scroll-mt-24 text-center px-6 pt-28 pb-10 lg:pt-44">
            <div class="w-full max-w-2xl mx-auto flex flex-col items-center">
                <h1 class="text-xl font-bold leading-snug text-emerald-900 sm:text-2xl">
                    Selamat Datang di Sistem Informasi Manajemen Aset, Layanan, dan Evaluasi Operasional
                </h1>
                <p class="mt-2 text-xl font-bold leading-snug text-emerald-900 sm:text-2xl">
                    SMK Negeri 1 Gorontalo
                </p>

                <!-- Logo Sekolah & Logo Aplikasi / Klik untuk Ganti ke Foto Tim Magang (Tanpa Transisi) -->
                <div class="my-6 flex items-center justify-center">
                    <div 
                        @click="toggleFlip"
                        role="button"
                        tabindex="0"
                        @keydown.enter="toggleFlip"
                        @keydown.space.prevent="toggleFlip"
                        class="cursor-pointer select-none"
                    >
                        <!-- TAMPILAN 1: LOGO SEKOLAH & LOGO APLIKASI MALEO -->
                        <div 
                            v-if="!isFlipped" 
                            class="flex items-center justify-center gap-5 sm:gap-6 py-2"
                        >
                            <img
                                src="/kop-surat/images/logo-smk.png"
                                alt="Logo SMK Negeri 1 Gorontalo"
                                class="h-14 sm:h-16 w-auto object-contain shrink-0"
                            />
                            <img
                                :src="$page.props.appSetting?.logo ? '/storage/' + $page.props.appSetting.logo : '/logo aplikasi/MALEO_LOGO_CLEAN.png'"
                                alt="Logo MALEO"
                                class="h-14 sm:h-16 w-auto object-contain"
                            />
                        </div>

                        <!-- TAMPILAN 2: FOTO TIM MAGANG (ZUL & GALANG) -->
                        <div 
                            v-else 
                            class="flex items-center justify-center gap-7 sm:gap-10 py-1"
                        >
                            <!-- Foto Zul (Posisi Kiri - Menggantikan Logo Sekolah) -->
                            <div class="flex flex-col items-center text-center">
                                <img
                                    src="/gambar_tim_magang/foto_zul.png"
                                    alt="Zulkarnain Huntu"
                                    class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl object-cover object-top shadow-md ring-2 ring-[#499a13] ring-offset-2 bg-slate-100"
                                />
                                <span class="mt-2 text-xs sm:text-sm font-extrabold text-slate-800 tracking-tight leading-none">
                                    Zulkarnain Huntu
                                </span>
                            </div>

                            <!-- Foto Galang (Posisi Kanan - Menggantikan Logo MALEO) -->
                            <div class="flex flex-col items-center text-center">
                                <img
                                    src="/gambar_tim_magang/foto_galang.png"
                                    alt="Galang Tolinggi"
                                    class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl object-cover object-top shadow-md ring-2 ring-[#499a13] ring-offset-2 bg-slate-100"
                                />
                                <span class="mt-2 text-xs sm:text-sm font-extrabold text-slate-800 tracking-tight leading-none">
                                    Galang Tolinggi
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <p class="mx-auto max-w-xl text-sm leading-relaxed text-slate-500 sm:text-[15px]">
                    MALEO hadir untuk mendigitalisasikan pengelolaan sarana dan prasarana Bagian Sarpras SMK Negeri 1 Gorontalo, mulai dari inventarisasi aset hingga peminjaman, pemeliharaan, dan pelaporan.
                </p>

                <!-- Mobile: 3-col tile buttons | Desktop: horizontal pills -->
                <div class="mt-8 grid grid-cols-3 gap-3 sm:flex sm:flex-wrap sm:items-center sm:justify-center sm:gap-4">
                    <Link
                        :href="route('aset')"
                        class="flex flex-col items-center justify-between gap-2 rounded-xl bg-orange-500 px-3 py-4 text-center text-[11px] font-semibold leading-tight text-white shadow transition hover:bg-orange-600 sm:flex-row sm:rounded-lg sm:px-5 sm:py-2.5 sm:text-[13px]"
                    >
                        <span class="leading-snug">Lihat<br class="sm:hidden" /> Aset</span>
                        <ArrowRightIcon class="h-3.5 w-3.5 shrink-0 sm:h-4 sm:w-4" />
                    </Link>
                    <Link
                        v-if="$page.props.auth?.user"
                        :href="route('dashboard')"
                        class="flex flex-col items-center justify-between gap-2 rounded-xl bg-emerald-500 px-3 py-4 text-center text-[11px] font-semibold leading-tight text-white shadow transition hover:bg-emerald-600 sm:flex-row sm:rounded-lg sm:px-5 sm:py-2.5 sm:text-[13px]"
                    >
                        <span class="leading-snug">Ke<br class="sm:hidden" /> Dashboard</span>
                        <ArrowRightIcon class="h-3.5 w-3.5 shrink-0 sm:h-4 sm:w-4" />
                    </Link>
                    <Link
                        v-else-if="canLogin"
                        :href="route('login')"
                        class="flex flex-col items-center justify-between gap-2 rounded-xl bg-emerald-500 px-3 py-4 text-center text-[11px] font-semibold leading-tight text-white shadow transition hover:bg-emerald-600 sm:flex-row sm:rounded-lg sm:px-5 sm:py-2.5 sm:text-[13px]"
                    >
                        <span class="leading-snug">Masuk ke<br class="sm:hidden" /> Sistem</span>
                        <ArrowRightIcon class="h-3.5 w-3.5 shrink-0 sm:h-4 sm:w-4" />
                    </Link>
                    <Link
                        :href="route('panduan')"
                        class="flex flex-col items-center justify-between gap-2 rounded-xl bg-amber-400 px-3 py-4 text-center text-[11px] font-semibold leading-tight text-white shadow transition hover:bg-amber-500 sm:flex-row sm:rounded-lg sm:px-5 sm:py-2.5 sm:text-[13px]"
                    >
                        <span class="leading-snug">Panduan<br class="sm:hidden" /> Penggunaan</span>
                        <ArrowRightIcon class="h-3.5 w-3.5 shrink-0 sm:h-4 sm:w-4" />
                    </Link>
                </div>

                <!-- Stats -->
                <div class="mt-12 hidden sm:flex flex-wrap items-center justify-center gap-10">
                    <div class="flex flex-col items-center">
                        <span class="text-2xl font-extrabold text-emerald-700">{{ stats?.totalAset ?? 0 }}</span>
                        <span class="mt-0.5 text-xs text-slate-500">Aset Tercatat</span>
                    </div>
                    <div class="h-8 w-px bg-slate-200 hidden sm:block"></div>
                    <div class="flex flex-col items-center">
                        <span class="text-2xl font-extrabold text-emerald-700">{{ stats?.asetTersedia ?? 0 }}</span>
                        <span class="mt-0.5 text-xs text-slate-500">Aset Tersedia</span>
                    </div>
                    <div class="h-8 w-px bg-slate-200 hidden sm:block"></div>
                    <div class="flex flex-col items-center">
                        <span class="text-2xl font-extrabold text-emerald-700">{{ stats?.modul ?? 6 }}</span>
                        <span class="mt-0.5 text-xs text-slate-500">Modul Terintegrasi</span>
                    </div>
                    <div class="h-8 w-px bg-slate-200 hidden sm:block"></div>
                    <div class="flex flex-col items-center">
                        <span class="text-2xl font-extrabold text-emerald-700">{{ stats?.digital ?? '100%' }}</span>
                        <span class="mt-0.5 text-xs text-slate-500">Berbasis Digital</span>
                    </div>
                </div>
            </div>

            <!-- Scroll indicator -->
            <a href="#aset" class="hidden sm:flex flex-col items-center gap-1.5 text-slate-400 transition hover:text-emerald-600 animate-bounce">
                <span class="text-[11px] font-medium tracking-wide uppercase">Scroll</span>
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </a>
        </main>

        <!-- Ketersediaan Aset -->
        <section id="aset" class="relative z-10 scroll-mt-24 bg-transparent py-16">
            <div class="mx-auto max-w-6xl px-6">
                <div class="mx-auto max-w-2xl text-center">
                    <h2 class="text-2xl font-bold text-emerald-900 sm:text-3xl">Ketersediaan Aset</h2>
                    <p class="mt-3 text-sm text-slate-500">Pantau status aset barang modal sebelum mengajukan peminjaman.</p>
                </div>

                <div class="mt-12 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <div v-for="item in asets" :key="item.nama" class="flex flex-col overflow-hidden rounded-2xl bg-white shadow-sm transition hover:shadow-md">
                        <div class="relative h-40 w-full shrink-0 bg-slate-100">
                            <div class="absolute inset-0 flex items-center justify-center text-slate-300">
                                <BuildingOffice2Icon v-if="item.jenis === 'ruangan'" class="h-10 w-10" />
                                <ComputerDesktopIcon v-else class="h-10 w-10" />
                            </div>
                            <img
                                :src="item.foto"
                                :alt="item.nama"
                                class="relative h-full w-full object-cover"
                                loading="lazy"
                                @error="$event.target.style.display = 'none'"
                            />
                        </div>
                        <div class="flex flex-1 flex-col p-5">
                            <div>
                                <p class="text-sm font-semibold text-slate-800">{{ item.nama }}</p>
                                <span
                                    :class="item.status === 'tersedia' ? 'bg-emerald-50 text-emerald-700' : 'bg-orange-50 text-orange-600'"
                                    class="mt-3 inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-medium"
                                >
                                    <span :class="item.status === 'tersedia' ? 'bg-emerald-500' : 'bg-orange-500'" class="h-1.5 w-1.5 rounded-full"></span>
                                    {{ item.status === 'tersedia' ? 'Tersedia' : 'Sedang Dipinjam' }}
                                </span>
                                <p v-if="item.status !== 'tersedia'" class="mt-2 flex items-center gap-1 text-xs text-slate-500">
                                    <ClockIcon class="h-3.5 w-3.5 shrink-0" />
                                    {{ item.jamMulai }} – {{ item.jamSelesai }} · {{ item.peminjam }}
                                </p>
                            </div>
                            
                            <!-- Action Buttons -->
                            <div class="mt-auto pt-5">
                                <div class="grid grid-cols-2 gap-2 border-t border-slate-100 pt-4">
                                    <button 
                                        @click="openDetail(item)"
                                        class="flex items-center justify-center rounded-lg border border-slate-200 bg-white py-2 text-[11px] font-semibold text-slate-600 transition hover:bg-slate-50 hover:text-emerald-700"
                                    >
                                        Detail Aset
                                    </button>
                                    <button
                                        @click="openPinjam(item)"
                                        class="flex items-center justify-center rounded-lg bg-emerald-500 py-2 text-[11px] font-semibold text-white shadow-sm transition hover:bg-emerald-600"
                                    >
                                        Pinjam Aset
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-8 text-center">
                    <Link :href="route('aset')" class="inline-flex items-center gap-1.5 text-sm font-medium text-emerald-600 hover:text-emerald-800">
                        Lihat Semua Aset <ArrowRightIcon class="h-4 w-4" />
                    </Link>
                </div>
            </div>
        </section>



        <!-- Panduan -->
        <section id="panduan" class="relative z-10 scroll-mt-24 bg-transparent py-16">
            <div class="mx-auto max-w-5xl px-6 text-center">
                <h2 class="text-2xl font-bold text-emerald-900 sm:text-3xl">Bagaimana Sistem Bekerja?</h2>
                <p class="mx-auto mt-3 max-w-2xl text-sm leading-relaxed text-slate-500">
                    Alur terintegrasi layanan peminjaman fasilitas sarana prasarana dan perencanaan usulan RKA secara digital.
                </p>

                <div class="mt-16 flex flex-col items-center gap-12 sm:flex-row sm:items-start sm:justify-center sm:gap-2">
                    <template v-for="(item, index) in panduan" :key="item.title">
                        <div class="flex w-full max-w-[220px] flex-col items-center text-center">
                            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-white shadow-sm">
                                <component :is="item.icon" class="h-7 w-7 text-emerald-600" />
                            </div>
                            <p class="mt-5 text-base font-semibold text-slate-800">{{ item.title }}</p>
                            <p class="mt-2 text-sm leading-relaxed text-slate-500">{{ item.desc }}</p>
                        </div>

                        <div v-if="index < panduan.length - 1" class="hidden shrink-0 items-start pt-6 sm:flex">
                            <svg class="h-8 w-16 text-slate-300 lg:w-24" viewBox="0 0 100 40" fill="none">
                                <path d="M2 32C30 6 70 6 98 32" stroke="currentColor" stroke-width="2" stroke-dasharray="5 5" />
                                <path d="M90 24L98 32L88 36" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </div>
                    </template>
                </div>

                <div class="mt-10">
                    <Link :href="route('panduan')" class="inline-flex items-center gap-1.5 text-sm font-medium text-emerald-600 hover:text-emerald-800">
                        Baca Panduan Lengkap <ArrowRightIcon class="h-4 w-4" />
                    </Link>
                </div>
            </div>
        </section>

        <Footer :canLogin="canLogin" :canRegister="canRegister" />

        <!-- Aset Detail Modal -->
        <Transition
            enter-active-class="transition-all duration-300 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-all duration-200 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center p-4" @click.self="closeModal">
                <!-- Backdrop -->
                <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" @click="closeModal"></div>

                <!-- Modal Panel -->
                <Transition
                    enter-active-class="transition-all duration-300 ease-out"
                    enter-from-class="opacity-0 scale-95 translate-y-4"
                    enter-to-class="opacity-100 scale-100 translate-y-0"
                    leave-active-class="transition-all duration-200 ease-in"
                    leave-from-class="opacity-100 scale-100 translate-y-0"
                    leave-to-class="opacity-0 scale-95 translate-y-4"
                >
                    <div v-if="selectedAset" class="relative z-10 w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl">
                        <!-- Image Header -->
                        <div class="relative h-48 w-full bg-slate-100">
                            <div class="absolute inset-0 flex items-center justify-center text-slate-300">
                                <BuildingOffice2Icon v-if="selectedAset.jenis === 'ruangan'" class="h-16 w-16" />
                                <ComputerDesktopIcon v-else class="h-16 w-16" />
                            </div>
                            <img
                                :src="selectedAset.foto"
                                :alt="selectedAset.nama"
                                class="relative h-full w-full object-cover"
                                @error="$event.target.style.display = 'none'"
                            />
                            <!-- Status badge overlay -->
                            <div class="absolute bottom-3 left-4">
                                <span
                                    :class="selectedAset.status === 'tersedia' ? 'bg-emerald-500' : 'bg-orange-500'"
                                    class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold text-white shadow"
                                >
                                    <span class="h-1.5 w-1.5 rounded-full bg-white/70"></span>
                                    {{ selectedAset.status === 'tersedia' ? 'Tersedia' : 'Sedang Dipinjam' }}
                                </span>
                            </div>
                            <!-- Close button -->
                            <button
                                @click="closeModal"
                                class="absolute right-3 top-3 flex h-8 w-8 items-center justify-center rounded-full bg-black/30 text-white backdrop-blur-sm transition hover:bg-black/50"
                            >
                                <XMarkIcon class="h-4 w-4" />
                            </button>
                        </div>

                        <!-- Content -->
                        <div class="p-6">
                            <h3 class="text-xl font-extrabold text-slate-900">{{ selectedAset.nama }}</h3>

                            <div class="mt-5 space-y-3">
                                <div class="flex items-start gap-3">
                                    <MapPinIcon class="mt-0.5 h-4 w-4 shrink-0 text-emerald-500" />
                                    <div>
                                        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Lokasi</p>
                                        <p class="text-sm text-slate-700">{{ selectedAset.lokasi }}</p>
                                    </div>
                                </div>
                                <template v-if="selectedAset.jenis === 'ruangan'">
                                    <div class="flex items-start gap-3">
                                        <UsersIcon class="mt-0.5 h-4 w-4 shrink-0 text-emerald-500" />
                                        <div>
                                            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Kapasitas</p>
                                            <p class="text-sm text-slate-700">{{ selectedAset.kapasitas }}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-start gap-3">
                                        <BuildingOffice2Icon class="mt-0.5 h-4 w-4 shrink-0 text-emerald-500" />
                                        <div>
                                            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Fasilitas</p>
                                            <p class="text-sm text-slate-700">{{ selectedAset.fasilitas }}</p>
                                        </div>
                                    </div>
                                </template>
                                <template v-else>
                                    <div class="flex items-start gap-3">
                                        <TagIcon class="mt-0.5 h-4 w-4 shrink-0 text-emerald-500" />
                                        <div>
                                            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Kategori</p>
                                            <p class="text-sm text-slate-700">{{ selectedAset.kategori }}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-start gap-3">
                                        <WrenchScrewdriverIcon class="mt-0.5 h-4 w-4 shrink-0 text-emerald-500" />
                                        <div>
                                            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Spesifikasi</p>
                                            <p class="text-sm text-slate-700">{{ selectedAset.spesifikasi }}</p>
                                        </div>
                                    </div>
                                </template>
                                <div v-if="selectedAset.status !== 'tersedia'" class="flex items-start gap-3">
                                    <CalendarDaysIcon class="mt-0.5 h-4 w-4 shrink-0 text-orange-500" />
                                    <div>
                                        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Jadwal Pinjam Aktif</p>
                                        <p class="text-sm text-slate-700">{{ selectedAset.jamMulai }} – {{ selectedAset.jamSelesai }} &bull; {{ selectedAset.peminjam }}</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Footer Actions -->
                            <div class="mt-6 flex gap-3">
                                <button
                                    @click="closeModal"
                                    class="flex-1 rounded-lg border border-slate-200 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                                >
                                    Tutup
                                </button>
                                <Link
                                    :href="route('aset')"
                                    class="flex-1 rounded-lg bg-emerald-500 py-2.5 text-center text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-600"
                                >
                                    Pinjam Aset
                                </Link>
                            </div>
                        </div>
                    </div>
                </Transition>
            </div>
        </Transition>

        <!-- Login Confirmation Modal -->
        <Transition
            enter-active-class="transition-all duration-300 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-all duration-200 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div v-if="showLoginConfirm" class="fixed inset-0 z-50 flex items-center justify-center p-4" @click.self="closeLoginConfirm">
                <!-- Backdrop -->
                <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" @click="closeLoginConfirm"></div>

                <Transition
                    enter-active-class="transition-all duration-300 ease-out"
                    enter-from-class="opacity-0 scale-95 translate-y-4"
                    enter-to-class="opacity-100 scale-100 translate-y-0"
                    leave-active-class="transition-all duration-200 ease-in"
                    leave-from-class="opacity-100 scale-100 translate-y-0"
                    leave-to-class="opacity-0 scale-95 translate-y-4"
                >
                    <div v-if="showLoginConfirm" class="relative z-10 w-full max-w-sm overflow-hidden rounded-2xl bg-white shadow-2xl">
                        <!-- Top accent bar -->
                        <div class="h-1.5 w-full bg-gradient-to-r from-emerald-400 to-emerald-600"></div>

                        <div class="p-7">
                            <!-- Icon -->
                            <div class="flex justify-center">
                                <div class="flex h-16 w-16 items-center justify-center rounded-full bg-emerald-50">
                                    <BuildingOffice2Icon v-if="pinjamTarget?.jenis === 'ruangan'" class="h-8 w-8 text-emerald-500" />
                                    <ComputerDesktopIcon v-else class="h-8 w-8 text-emerald-500" />
                                </div>
                            </div>

                            <!-- Text -->
                            <div class="mt-5 text-center">
                                <h3 class="text-lg font-extrabold text-slate-900">Masuk Terlebih Dahulu</h3>
                                <p class="mt-2 text-sm leading-relaxed text-slate-500">
                                    Untuk meminjam <span class="font-semibold text-slate-700">{{ pinjamTarget?.nama }}</span>, Anda perlu masuk ke akun SI MALEO terlebih dahulu.
                                </p>
                            </div>

                            <!-- Actions -->
                            <div class="mt-7 flex flex-col gap-3">
                                <Link
                                    :href="route('login')"
                                    class="flex w-full items-center justify-center rounded-xl bg-emerald-500 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-600"
                                >
                                    Masuk Sekarang
                                </Link>
                                <Link
                                    :href="route('register')"
                                    class="flex w-full items-center justify-center rounded-xl border border-slate-200 bg-white py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                                >
                                    Daftar Akun Baru
                                </Link>
                                <button
                                    @click="closeLoginConfirm"
                                    class="w-full py-2.5 text-sm font-medium text-slate-400 transition hover:text-slate-600"
                                >
                                    Batal
                                </button>
                            </div>
                        </div>
                    </div>
                </Transition>
            </div>
        </Transition>
    </div>
</template>