<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LockClosedIcon, EnvelopeIcon, EyeIcon, EyeSlashIcon } from '@heroicons/vue/24/outline';
import AuthAside from '@/Components/Auth/AuthAside.vue';

const props = defineProps({
    email: { type: String, required: true },
    token: { type: String, required: true },
});

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

const showPassword = ref(false);
const showConfirm = ref(false);

const submit = () => {
    form.post(route('password.store'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head title="Reset Password" />

    <div class="flex min-h-screen bg-white">
        <AuthAside
            quote="Buat password baru yang kuat agar data aset dan ruangan sekolah tetap aman."
            name="Tim Magang Berdampak 2026"
            role="Universitas Negeri Gorontalo"
        />

        <!-- Form side -->
        <div class="relative flex min-h-screen w-full flex-col justify-center items-center px-4 py-10 lg:w-1/2 lg:px-8 bg-gradient-to-br from-slate-50 via-slate-100/70 to-emerald-50/20 overflow-hidden">
            <!-- Decorative Ambient Blurs -->
            <div class="pointer-events-none absolute -top-24 -right-24 h-72 w-72 rounded-full bg-emerald-400/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 -left-24 h-72 w-72 rounded-full bg-orange-400/10 blur-3xl"></div>

            <!-- Card -->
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
                        <h3 class="text-lg font-semibold text-slate-700">Reset Password</h3>
                        <p class="text-xs mt-1 text-slate-500 px-2 leading-relaxed">
                            Buat password baru untuk akun Anda.
                        </p>
                    </div>
                </div>

                <form @submit.prevent="submit" class="space-y-4">
                    <!-- Email -->
                    <div>
                        <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">
                            Email
                        </label>
                        <div class="relative">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                <EnvelopeIcon class="h-4 w-4" />
                            </div>
                            <input
                                id="email"
                                v-model="form.email"
                                type="email"
                                readonly
                                autocomplete="username"
                                class="block w-full rounded-xl border border-slate-200 bg-slate-100/80 pl-10 pr-4 py-2.5 text-sm text-slate-600 cursor-not-allowed font-medium select-none"
                            />
                        </div>
                        <p v-if="form.errors.email" class="mt-1.5 text-xs text-red-500">{{ form.errors.email }}</p>
                    </div>

                    <!-- Password -->
                    <div>
                        <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">
                            Password Baru
                        </label>
                        <div class="relative">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                <LockClosedIcon class="h-4 w-4" />
                            </div>
                            <input
                                id="password"
                                v-model="form.password"
                                :type="showPassword ? 'text' : 'password'"
                                autofocus
                                autocomplete="new-password"
                                placeholder="Minimal 8 karakter"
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

                    <!-- Confirm Password -->
                    <div>
                        <label for="password_confirmation" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">
                            Konfirmasi Password Baru
                        </label>
                        <div class="relative">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                <LockClosedIcon class="h-4 w-4" />
                            </div>
                            <input
                                id="password_confirmation"
                                v-model="form.password_confirmation"
                                :type="showConfirm ? 'text' : 'password'"
                                autocomplete="new-password"
                                placeholder="Ulangi password baru"
                                class="block w-full rounded-xl border border-slate-200 bg-slate-50/50 pl-10 pr-10 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 transition-all focus:border-emerald-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-emerald-500/10"
                            />
                            <button
                                type="button"
                                @click="showConfirm = !showConfirm"
                                class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-slate-600 transition"
                                tabindex="-1"
                            >
                                <component :is="showConfirm ? EyeSlashIcon : EyeIcon" class="h-4 w-4" />
                            </button>
                        </div>
                        <p v-if="form.errors.password_confirmation" class="mt-1.5 text-xs text-red-500">{{ form.errors.password_confirmation }}</p>
                    </div>

                    <!-- Actions -->
                    <div class="pt-2">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-500 py-2.5 px-4 text-sm font-bold text-white shadow-md shadow-emerald-500/20 hover:bg-emerald-600 hover:shadow-lg hover:shadow-emerald-500/30 active:scale-[0.99] transition-all disabled:opacity-60 cursor-pointer"
                        >
                            <svg v-if="form.processing" class="h-4 w-4 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>{{ form.processing ? 'Menyimpan...' : 'Simpan Password Baru' }}</span>
                        </button>
                    </div>
                </form>

                <!-- Back to login -->
                <div class="mt-6 pt-4 border-t border-slate-100 text-center text-xs sm:text-sm text-slate-500">
                    <Link :href="route('login')" class="font-semibold text-emerald-600 hover:text-emerald-700 hover:underline transition">
                        Kembali ke Masuk
                    </Link>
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
