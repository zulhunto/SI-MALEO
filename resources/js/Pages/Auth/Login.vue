<script setup>
import { ref, onMounted } from 'vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';

// Enforce pristine light theme on Login page before login
onMounted(() => {
    document.documentElement.classList.remove('dark');
});
import {
    EyeIcon,
    EyeSlashIcon,
    EnvelopeIcon,
    LockClosedIcon,
    ArrowLeftIcon,
} from '@heroicons/vue/24/outline';
import AuthAside from '@/Components/Auth/AuthAside.vue';

defineProps({
    canResetPassword: { type: Boolean },
    status: { type: String, default: '' },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const showPassword = ref(false);

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};

const resending = ref(false);
const resendVerification = () => {
    if (!form.errors.unverified_email) return;
    resending.value = true;
    router.post('/verify-otp/resend', { email: form.errors.unverified_email }, {
        onFinish: () => resending.value = false,
    });
};

const loginWithGoogle = () => {
    window.location.href = '/auth/google/redirect?intent=login';
};
</script>

<template>
    <Head title="Masuk" />

    <div class="flex min-h-screen bg-white">
        <AuthAside
            quote="Dengan MALEO, pengelolaan aset dan ruangan sekolah menjadi lebih mudah, transparan, dan terukur."
            name="Tim Magang Berdampak 2026"
            role="Universitas Negeri Gorontalo"
        />

        <!-- Form side -->
        <div class="relative flex min-h-screen w-full flex-col justify-center items-center px-4 py-10 lg:w-1/2 lg:px-8 bg-gradient-to-br from-slate-50 via-slate-100/70 to-emerald-50/20 overflow-hidden">
            <!-- Decorative Ambient Blurs -->
            <div class="pointer-events-none absolute -top-24 -right-24 h-72 w-72 rounded-full bg-emerald-400/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 -left-24 h-72 w-72 rounded-full bg-orange-400/10 blur-3xl"></div>

            <!-- Login Card -->
            <div class="relative z-10 mx-auto w-full max-w-[420px] rounded-2xl bg-white p-7 sm:p-9 shadow-xl shadow-slate-200/60 border border-slate-100">
                <!-- Header & Logo -->
                <div class="flex flex-col items-center mb-6">
                    <Link :href="route('welcome')" class="group mb-4 inline-flex items-center justify-center transition-transform hover:scale-105">
                        <img
                            :src="$page.props.appSetting?.logo ? '/storage/' + $page.props.appSetting.logo : '/logo aplikasi/MALEO_LOGO_CLEAN.png'"
                            alt="Logo MALEO"
                            class="h-14 w-auto object-contain"
                        />
                    </Link>
                    <div class="text-center mb-4">
                        <h2 class="text-xl font-bold text-slate-800 text-center tracking-wide">SELAMAT DATANG</h2>
                        <p class="text-xs mt-1 text-slate-500 px-2 leading-relaxed">Sistem Informasi Manajemen Aset, Layanan, dan Evaluasi Operasional</p>
                    </div>
                    <div class="text-center">
                        <h3 class="text-lg font-semibold text-slate-700">Masuk ke Akun Anda</h3>
                    </div>
                </div>

                <!-- Status message -->
                <div v-if="status" class="mb-4 rounded-xl bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-700 text-center border border-emerald-200">
                    {{ status }}
                </div>

                <form @submit.prevent="submit" class="space-y-4">
                    <!-- Username atau Email -->
                    <div>
                        <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">
                            Username atau Email
                        </label>
                        <div class="relative">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                <EnvelopeIcon class="h-4 w-4" />
                            </div>
                            <input
                                id="email"
                                v-model="form.email"
                                type="text"
                                autofocus
                                autocomplete="username"
                                placeholder="Username atau email Anda"
                                class="block w-full rounded-xl border border-slate-200 bg-slate-50/50 pl-10 pr-4 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 transition-all focus:border-emerald-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-emerald-500/10"
                            />
                        </div>
                        <div v-if="form.errors.email" class="mt-1.5 text-xs text-red-500 flex flex-col gap-1">
                            <span>{{ form.errors.email }}</span>
                            <div v-if="form.errors.unverified_email" class="mt-1 text-center">
                                <button
                                    type="button"
                                    @click="resendVerification"
                                    :disabled="resending"
                                    class="text-xs font-semibold text-orange-500 hover:text-orange-600 underline"
                                >
                                    {{ resending ? 'Mengirim...' : 'Kirim Ulang Kode OTP' }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Password -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-600">
                                Password
                            </label>
                            <Link
                                v-if="canResetPassword"
                                :href="route('password.request')"
                                class="text-xs font-medium text-slate-500 hover:text-emerald-700 transition"
                            >
                                Lupa Password?
                            </Link>
                        </div>
                        <div class="relative">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                <LockClosedIcon class="h-4 w-4" />
                            </div>
                            <input
                                id="password"
                                v-model="form.password"
                                :type="showPassword ? 'text' : 'password'"
                                autocomplete="current-password"
                                placeholder="••••••••"
                                class="block w-full rounded-xl border border-slate-200 bg-slate-50/50 pl-10 pr-10 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 transition-all focus:border-emerald-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-emerald-500/10"
                            />
                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-slate-600 transition"
                                tabindex="-1"
                            >
                                <component :is="showPassword ? EyeSlashIcon : EyeIcon" class="h-4 w-4" />
                            </button>
                        </div>
                        <p v-if="form.errors.password" class="mt-1.5 text-xs text-red-500">{{ form.errors.password }}</p>
                    </div>

                    <!-- Remember me -->
                    <div class="flex items-center justify-between text-xs pt-0.5">
                        <label class="flex cursor-pointer items-center gap-2 select-none text-slate-600">
                            <input
                                v-model="form.remember"
                                type="checkbox"
                                class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500/30"
                            />
                            <span>Ingat saya</span>
                        </label>
                    </div>

                    <!-- Actions -->
                    <div class="pt-2 space-y-3">
                        <!-- Primary Login Button -->
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-500 py-2.5 px-4 text-sm font-bold text-white shadow-md shadow-emerald-500/20 hover:bg-emerald-600 hover:shadow-lg hover:shadow-emerald-500/30 active:scale-[0.99] transition-all disabled:opacity-60 cursor-pointer"
                        >
                            <svg v-if="form.processing" class="h-4 w-4 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>{{ form.processing ? 'Memproses...' : 'Masuk ke Akun' }}</span>
                        </button>

                        <!-- Divider -->
                        <div class="relative my-3 flex items-center justify-center">
                            <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-slate-200/80"></div></div>
                            <span class="relative bg-white px-3 text-[11px] font-medium tracking-wider uppercase text-slate-400">atau</span>
                        </div>

                        <!-- Google Login Button -->
                        <button
                            type="button"
                            @click="loginWithGoogle"
                            class="w-full inline-flex items-center justify-center gap-2.5 rounded-xl border border-slate-200/90 bg-white py-2.5 px-4 text-xs sm:text-sm font-semibold text-slate-700 shadow-2xs hover:bg-slate-50 hover:border-slate-300 active:scale-[0.99] transition-all cursor-pointer"
                        >
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24">
                                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                            </svg>
                            <span>Masuk dengan Google</span>
                        </button>
                    </div>
                </form>

                <!-- Info Pendaftaran -->
                <div class="mt-6 pt-4 border-t border-slate-100 text-center text-xs text-slate-400">
                    Belum memiliki akun? Hubungi Admin Sarpras untuk pembuatan akun.
                </div>
            </div>

            <!-- Back to home -->
            <div class="relative z-10 mt-8 flex justify-center items-center gap-1 text-[13px] md:text-sm">
                <span class="text-slate-500">Kembali ke halaman</span>
                <Link
                    :href="route('welcome')"
                    class="underline font-medium text-emerald-600 hover:text-emerald-700 transition"
                >
                    Beranda
                </Link>
            </div>
        </div>
    </div>
</template>
