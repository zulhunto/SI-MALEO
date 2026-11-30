<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { useToast } from '@/Composables/useToast';
import {
    ArrowLeft,
    User,
    Mail,
    Lock,
    KeyRound,
    ShieldCheck,
    Eye,
    EyeOff,
    Save,
    CheckCircle2,
    Calendar,
    BadgeCheck,
    Check,
    Info
} from 'lucide-vue-next';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user || {});
const { addToast } = useToast();

// Password visibility state
const showCurrentPassword = ref(false);
const showNewPassword = ref(false);
const showConfirmPassword = ref(false);

// --- Form Profil ---
const profileForm = useForm({
    email: user.value.email || '',
});

function updateProfile() {
    profileForm.patch(route('profile.update'), {
        preserveScroll: true,
        onSuccess: () => {
            addToast('Informasi profil berhasil diperbarui.', 'success');
        },
        onError: () => {
            addToast('Gagal memperbarui profil. Periksa data Anda.', 'error');
        }
    });
}

// --- Form Password ---
const passwordInput = ref(null);
const currentPasswordInput = ref(null);

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const updatePassword = () => {
    passwordForm.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => {
            passwordForm.reset();
            showCurrentPassword.value = false;
            showNewPassword.value = false;
            showConfirmPassword.value = false;
            addToast('Kata sandi berhasil diperbarui dengan aman.', 'success');
        },
        onError: () => {
            addToast('Gagal memperbarui kata sandi. Periksa kembali isian Anda.', 'error');
            if (passwordForm.errors.password) {
                passwordForm.reset('password', 'password_confirmation');
                passwordInput.value?.focus();
            }
            if (passwordForm.errors.current_password) {
                passwordForm.reset('current_password');
                currentPasswordInput.value?.focus();
            }
        },
    });
};

// Formatted Date
function formatDate(dateStr) {
    if (!dateStr) return '-';
    try {
        const d = new Date(dateStr);
        return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
    } catch {
        return dateStr;
    }
}

// Initials for avatar
const initials = computed(() => {
    const n = user.value.name || 'User';
    return n.split(' ').slice(0, 2).map(part => part[0]).join('').toUpperCase();
});

// Role metadata
const roleConfig = computed(() => {
    const r = user.value.role || 'user';
    const map = {
        admin: { label: 'Super Administrator', class: 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-400 dark:border-emerald-800/60' },
        waka: { label: 'Waka Sarpras', class: 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-950/50 dark:text-indigo-400 dark:border-indigo-800/60' },
        sarpras: { label: 'Staf Sarpras', class: 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/50 dark:text-blue-400 dark:border-blue-800/60' },
        operator: { label: 'Operator', class: 'bg-cyan-50 text-cyan-700 border-cyan-200 dark:bg-cyan-950/50 dark:text-cyan-400 dark:border-cyan-800/60' },
        guru: { label: 'Guru / Pengajar', class: 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/50 dark:text-amber-400 dark:border-amber-800/60' },
        kaprog: { label: 'Ketua Program Keahlian', class: 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-950/50 dark:text-purple-400 dark:border-purple-800/60' },
        koordinator_mapel: { label: 'Koordinator Mapel', class: 'bg-teal-50 text-teal-700 border-teal-200 dark:bg-teal-950/50 dark:text-teal-400 dark:border-teal-800/60' },
        kepsek: { label: 'Kepala Sekolah', class: 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/50 dark:text-rose-400 dark:border-rose-800/60' },
        user: { label: 'Pengguna', class: 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-[#162032] dark:text-slate-300 dark:border-[#1f293d]' },
    };
    return map[r] || map.user;
});

// Password strength calculation
const passwordScore = computed(() => {
    const val = passwordForm.password || '';
    if (!val) return 0;
    let score = 0;
    if (val.length >= 8) score++;
    if (val.length >= 10) score++;
    if (/[A-Z]/.test(val) && /[a-z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;
    return score;
});

const passwordStrength = computed(() => {
    const s = passwordScore.value;
    if (!passwordForm.password) return null;
    if (s <= 2) return { text: 'Lemah', color: 'bg-rose-500', width: '30%', textClass: 'text-rose-600 dark:text-rose-400' };
    if (s <= 3) return { text: 'Sedang', color: 'bg-amber-500', width: '65%', textClass: 'text-amber-600 dark:text-amber-400' };
    return { text: 'Sangat Kuat', color: 'bg-emerald-500', width: '100%', textClass: 'text-emerald-600 dark:text-emerald-400' };
});
</script>

<template>
    <Head title="Profil Saya - MALEO" />

    <AuthenticatedLayout page-title="Profil Saya">
        <div class="max-w-5xl mx-auto space-y-6">

            <!-- Top Header & Navigation -->
            <div class="flex items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <Link
                        href="/dashboard"
                        class="w-10 h-10 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#111827] hover:bg-slate-50 dark:hover:bg-[#162032] flex items-center justify-center text-slate-600 dark:text-slate-300 transition-colors shadow-2xs group"
                        title="Kembali ke Dashboard"
                    >
                        <ArrowLeft class="w-4 h-4 transition-transform group-hover:-translate-x-0.5" />
                    </Link>
                    <div>
                        <h2 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight">
                            Profil Saya
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                            Kelola kredensial akun, identitas personal, dan keamanan kata sandi Anda.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Profile Identity Card (Ultra-Clean, Modern & Elegant) -->
            <div class="rounded-2xl border border-slate-200/80 dark:border-[#1f293d] bg-white dark:bg-[#111827] p-5 sm:p-6 shadow-xs">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-5">
                    <!-- Avatar & User Info -->
                    <div class="flex items-center gap-4 sm:gap-5">
                        <div class="relative shrink-0">
                            <div class="w-16 h-16 sm:w-18 sm:h-18 rounded-2xl bg-gradient-to-br from-[#499a13] to-[#2d600b] text-white flex items-center justify-center font-black text-xl sm:text-2xl shadow-md shadow-[#499a13]/20 ring-2 ring-emerald-500/25">
                                {{ initials }}
                            </div>
                            <div class="absolute -bottom-1 -right-1 w-5 h-5 rounded-full bg-emerald-500 ring-2 ring-white dark:ring-[#111827] flex items-center justify-center text-white shadow-2xs" title="Akun Aktif">
                                <Check class="w-3 h-3 stroke-[3]" />
                            </div>
                        </div>

                        <div class="space-y-1">
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <h3 class="text-lg sm:text-xl font-black text-slate-900 dark:text-white tracking-tight">
                                    {{ user.name || 'Pengguna' }}
                                </h3>
                                <span :class="roleConfig.class" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold border">
                                    <BadgeCheck class="w-3.5 h-3.5" />
                                    {{ roleConfig.label }}
                                </span>
                            </div>
                            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 font-medium flex items-center gap-1.5">
                                <Mail class="w-3.5 h-3.5 text-slate-400" />
                                {{ user.email }}
                            </p>
                        </div>
                    </div>

                    <!-- Meta Info Pill -->
                    <div class="flex items-center gap-3 text-xs text-slate-500 dark:text-slate-400 bg-slate-50 dark:bg-[#162032] border border-slate-200/80 dark:border-[#1f293d] rounded-xl px-4 py-2.5 self-start sm:self-center">
                        <div class="flex items-center gap-1.5">
                            <Calendar class="w-3.5 h-3.5 text-slate-400" />
                            <span>Bergabung: <strong class="text-slate-700 dark:text-slate-200 font-semibold">{{ formatDate(user.created_at) }}</strong></span>
                        </div>
                        <span class="text-slate-300 dark:text-slate-600">•</span>
                        <div class="flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            <span class="text-emerald-700 dark:text-emerald-400 font-semibold">Online</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Two Column Form Grid: Profile Data & Password Security -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

                <!-- Left Column (5 Cols): Informasi Profil -->
                <div class="lg:col-span-5 space-y-6">
                    <div class="rounded-2xl border border-slate-200/80 dark:border-[#1f293d] bg-white dark:bg-[#111827] shadow-xs overflow-hidden">
                        
                        <!-- Card Header -->
                        <div class="p-5 border-b border-slate-100 dark:border-[#1f293d] flex items-center gap-3 bg-slate-50/50 dark:bg-[#162032]/40">
                            <div class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-[#499a13] flex items-center justify-center shrink-0 border border-emerald-100 dark:border-emerald-900/40">
                                <User class="w-4 h-4" />
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                                    Informasi Profil
                                </h3>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                    Kelola alamat email akun Anda. Nama akun dikelola terpusat oleh Administrator.
                                </p>
                            </div>
                        </div>

                        <!-- Card Body -->
                        <div class="p-5 sm:p-6">
                            <form @submit.prevent="updateProfile" class="space-y-4">
                                
                                <!-- Field: Nama Lengkap (Read-only) -->
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                        Nama Lengkap
                                    </label>
                                    <div class="relative">
                                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                            <User class="w-4 h-4" />
                                        </div>
                                        <input
                                            :value="user.name"
                                            type="text"
                                            disabled
                                            readonly
                                            class="w-full pl-10 pr-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-slate-100/80 dark:bg-[#162032]/60 text-xs sm:text-sm text-slate-600 dark:text-slate-300 cursor-not-allowed select-none outline-none shadow-xs"
                                        />
                                    </div>
                                    <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-1 flex items-center gap-1">
                                        <Info class="w-3 h-3 text-slate-400 shrink-0" />
                                        Penggantian nama akun hanya dapat dilakukan oleh Administrator melalui Manajemen User.
                                    </p>
                                </div>

                                <!-- Field: Alamat Email -->
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                        Alamat Email <span class="text-rose-500">*</span>
                                    </label>
                                    <div class="relative">
                                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                            <Mail class="w-4 h-4" />
                                        </div>
                                        <input
                                            v-model="profileForm.email"
                                            type="email"
                                            required
                                            placeholder="contoh@sekolah.sch.id"
                                            class="w-full pl-10 pr-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs sm:text-sm text-slate-900 dark:text-white placeholder-slate-400 focus:ring-2 focus:ring-[#499a13]/20 focus:border-[#499a13] outline-none transition-all shadow-xs"
                                        />
                                    </div>
                                    <p v-if="profileForm.errors.email" class="text-xs text-rose-500 font-medium mt-1">
                                        {{ profileForm.errors.email }}
                                    </p>
                                    <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-1 flex items-center gap-1">
                                        <Info class="w-3 h-3 shrink-0" />
                                        Email ini digunakan untuk autentikasi masuk ke sistem.
                                    </p>
                                </div>

                                <!-- Verification Status Banner -->
                                <div v-if="mustVerifyEmail && user.email_verified_at === null" class="p-3 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-800/40 text-xs">
                                    <p class="text-amber-800 dark:text-amber-300 font-semibold mb-1">
                                        Alamat email Anda belum terverifikasi.
                                    </p>
                                    <Link
                                        :href="route('verification.send')"
                                        method="post"
                                        as="button"
                                        class="text-[#499a13] dark:text-emerald-400 font-bold hover:underline cursor-pointer"
                                    >
                                        Kirim ulang tautan verifikasi
                                    </Link>
                                    <p v-if="status === 'verification-link-sent'" class="text-emerald-700 dark:text-emerald-400 font-semibold mt-1">
                                        Tautan verifikasi baru telah dikirim ke email Anda.
                                    </p>
                                </div>

                                <!-- Action Button & Feedback -->
                                <div class="pt-2 flex items-center justify-between gap-3 border-t border-slate-100 dark:border-[#1f293d]">
                                    <button
                                        type="submit"
                                        :disabled="profileForm.processing"
                                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#499a13] hover:bg-[#3d850f] active:scale-[0.98] text-white text-xs sm:text-sm font-bold shadow-md shadow-[#499a13]/20 transition-all cursor-pointer disabled:opacity-50"
                                    >
                                        <Save class="w-4 h-4" />
                                        <span>{{ profileForm.processing ? 'Menyimpan...' : 'Simpan Profil' }}</span>
                                    </button>

                                    <Transition enter-active-class="transition ease-out duration-300" enter-from-class="opacity-0 translate-y-1" leave-active-class="transition ease-in duration-200" leave-to-class="opacity-0">
                                        <span v-if="profileForm.recentlySuccessful" class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                                            <CheckCircle2 class="w-4 h-4" />
                                            Tersimpan
                                        </span>
                                    </Transition>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Clean Security Tip Card -->
                    <div class="p-4 rounded-2xl border border-slate-200/80 dark:border-[#1f293d] bg-slate-50/70 dark:bg-[#111827] text-xs space-y-2">
                        <div class="flex items-center gap-2 font-bold text-slate-800 dark:text-slate-200">
                            <ShieldCheck class="w-4 h-4 text-[#499a13]" />
                            <span>Keamanan Data Akun</span>
                        </div>
                        <p class="text-slate-500 dark:text-slate-400 leading-relaxed text-[11px]">
                            Akun Anda memiliki akses resmi ke sistem inventaris sekolah. Selalu gunakan kombinasi sandi yang unik dan hindari penggunaan komputer bersama tanpa keluar akun (*logout*).
                        </p>
                    </div>
                </div>

                <!-- Right Column (7 Cols): Ubah Password dengan Toggle Icon Hide/Show -->
                <div class="lg:col-span-7">
                    <div class="rounded-2xl border border-slate-200/80 dark:border-[#1f293d] bg-white dark:bg-[#111827] shadow-xs overflow-hidden">
                        
                        <!-- Card Header -->
                        <div class="p-5 border-b border-slate-100 dark:border-[#1f293d] flex items-center justify-between gap-3 bg-slate-50/50 dark:bg-[#162032]/40">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-xl bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0 border border-blue-100 dark:border-blue-900/40">
                                    <KeyRound class="w-4 h-4" />
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                                        Perbarui Kata Sandi
                                    </h3>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                        Gunakan kata sandi yang kuat dan aman untuk melindungi hak akses Anda.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Card Body -->
                        <div class="p-5 sm:p-6">
                            <form @submit.prevent="updatePassword" class="space-y-4">

                                <!-- Field: Password Saat Ini (dengan Eye Icon Toggle) -->
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                        Kata Sandi Saat Ini <span class="text-rose-500">*</span>
                                    </label>
                                    <div class="relative">
                                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                            <Lock class="w-4 h-4" />
                                        </div>
                                        <input
                                            ref="currentPasswordInput"
                                            v-model="passwordForm.current_password"
                                            :type="showCurrentPassword ? 'text' : 'password'"
                                            required
                                            autocomplete="current-password"
                                            placeholder="Masukkan kata sandi saat ini"
                                            class="w-full pl-10 pr-11 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs sm:text-sm text-slate-900 dark:text-white placeholder-slate-400 focus:ring-2 focus:ring-[#499a13]/20 focus:border-[#499a13] outline-none transition-all shadow-xs"
                                        />
                                        <!-- Eye / Eye-off Toggle Button -->
                                        <button
                                            type="button"
                                            @click="showCurrentPassword = !showCurrentPassword"
                                            class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 transition-colors cursor-pointer"
                                            :title="showCurrentPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                            tabindex="-1"
                                        >
                                            <EyeOff v-if="showCurrentPassword" class="w-4 h-4" />
                                            <Eye v-else class="w-4 h-4" />
                                        </button>
                                    </div>
                                    <p v-if="passwordForm.errors.current_password" class="text-xs text-rose-500 font-medium mt-1">
                                        {{ passwordForm.errors.current_password }}
                                    </p>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <!-- Field: Password Baru (dengan Eye Icon Toggle) -->
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                            Kata Sandi Baru <span class="text-rose-500">*</span>
                                        </label>
                                        <div class="relative">
                                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                                <KeyRound class="w-4 h-4" />
                                            </div>
                                            <input
                                                ref="passwordInput"
                                                v-model="passwordForm.password"
                                                :type="showNewPassword ? 'text' : 'password'"
                                                required
                                                autocomplete="new-password"
                                                placeholder="Minimal 8 karakter"
                                                class="w-full pl-10 pr-11 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs sm:text-sm text-slate-900 dark:text-white placeholder-slate-400 focus:ring-2 focus:ring-[#499a13]/20 focus:border-[#499a13] outline-none transition-all shadow-xs"
                                            />
                                            <button
                                                type="button"
                                                @click="showNewPassword = !showNewPassword"
                                                class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 transition-colors cursor-pointer"
                                                :title="showNewPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                                tabindex="-1"
                                            >
                                                <EyeOff v-if="showNewPassword" class="w-4 h-4" />
                                                <Eye v-else class="w-4 h-4" />
                                            </button>
                                        </div>
                                        <p v-if="passwordForm.errors.password" class="text-xs text-rose-500 font-medium mt-1">
                                            {{ passwordForm.errors.password }}
                                        </p>
                                    </div>

                                    <!-- Field: Konfirmasi Password Baru (dengan Eye Icon Toggle) -->
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                            Ulangi Kata Sandi Baru <span class="text-rose-500">*</span>
                                        </label>
                                        <div class="relative">
                                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                                <CheckCircle2 class="w-4 h-4" />
                                            </div>
                                            <input
                                                v-model="passwordForm.password_confirmation"
                                                :type="showConfirmPassword ? 'text' : 'password'"
                                                required
                                                autocomplete="new-password"
                                                placeholder="Ulangi kata sandi baru"
                                                class="w-full pl-10 pr-11 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs sm:text-sm text-slate-900 dark:text-white placeholder-slate-400 focus:ring-2 focus:ring-[#499a13]/20 focus:border-[#499a13] outline-none transition-all shadow-xs"
                                            />
                                            <button
                                                type="button"
                                                @click="showConfirmPassword = !showConfirmPassword"
                                                class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 transition-colors cursor-pointer"
                                                :title="showConfirmPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                                tabindex="-1"
                                            >
                                                <EyeOff v-if="showConfirmPassword" class="w-4 h-4" />
                                                <Eye v-else class="w-4 h-4" />
                                            </button>
                                        </div>
                                        <p v-if="passwordForm.errors.password_confirmation" class="text-xs text-rose-500 font-medium mt-1">
                                            {{ passwordForm.errors.password_confirmation }}
                                        </p>
                                    </div>
                                </div>

                                <!-- Password Strength Meter -->
                                <div v-if="passwordForm.password" class="p-3 rounded-xl bg-slate-50 dark:bg-[#162032] border border-slate-100 dark:border-[#1f293d] space-y-1.5">
                                    <div class="flex items-center justify-between text-[11px]">
                                        <span class="text-slate-500 dark:text-slate-400 font-medium">Kekuatan Kata Sandi:</span>
                                        <span class="font-bold" :class="passwordStrength.textClass">{{ passwordStrength.text }}</span>
                                    </div>
                                    <div class="w-full h-1.5 bg-slate-200 dark:bg-slate-700 rounded-full overflow-hidden">
                                        <div class="h-full transition-all duration-300 rounded-full" :class="passwordStrength.color" :style="{ width: passwordStrength.width }"></div>
                                    </div>
                                    <p class="text-[10px] text-slate-400 dark:text-slate-500 pt-0.5">
                                        Tips: Gunakan kombinasi huruf besar, huruf kecil, angka, dan simbol untuk keamanan maksimal.
                                    </p>
                                </div>

                                <!-- Password Matching Indicator -->
                                <div v-if="passwordForm.password && passwordForm.password_confirmation" class="text-[11px] font-medium flex items-center gap-1.5">
                                    <template v-if="passwordForm.password === passwordForm.password_confirmation">
                                        <CheckCircle2 class="w-3.5 h-3.5 text-emerald-500 shrink-0" />
                                        <span class="text-emerald-600 dark:text-emerald-400 font-semibold">Konfirmasi kata sandi cocok.</span>
                                    </template>
                                    <template v-else>
                                        <Info class="w-3.5 h-3.5 text-amber-500 shrink-0" />
                                        <span class="text-amber-600 dark:text-amber-400">Konfirmasi kata sandi belum sama.</span>
                                    </template>
                                </div>

                                <!-- Action Button & Feedback -->
                                <div class="pt-2 flex items-center justify-between gap-3 border-t border-slate-100 dark:border-[#1f293d]">
                                    <button
                                        type="submit"
                                        :disabled="passwordForm.processing"
                                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 dark:bg-emerald-600 dark:hover:bg-emerald-700 active:scale-[0.98] text-white text-xs sm:text-sm font-bold shadow-md transition-all cursor-pointer disabled:opacity-50"
                                    >
                                        <ShieldCheck class="w-4 h-4" />
                                        <span>{{ passwordForm.processing ? 'Menyimpan...' : 'Perbarui Kata Sandi' }}</span>
                                    </button>

                                    <Transition enter-active-class="transition ease-out duration-300" enter-from-class="opacity-0 translate-y-1" leave-active-class="transition ease-in duration-200" leave-to-class="opacity-0">
                                        <span v-if="passwordForm.recentlySuccessful" class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                                            <CheckCircle2 class="w-4 h-4" />
                                            Kata Sandi Diperbarui
                                        </span>
                                    </Transition>
                                </div>

                            </form>
                        </div>
                    </div>
                </div>

            </div>

        </div>
    </AuthenticatedLayout>
</template>
