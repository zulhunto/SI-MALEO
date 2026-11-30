<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    EyeIcon,
    EyeSlashIcon,
    EnvelopeIcon,
    UserIcon,
    BriefcaseIcon,
    LockClosedIcon,
} from '@heroicons/vue/24/outline';
import AuthAside from '@/Components/Auth/AuthAside.vue';

const props = defineProps({
    email: String,
    name: String,
    role: {
        type: String,
        default: 'user',
    },
});

const form = useForm({
    name: props.name || '',
    role: props.role || 'user',
    password: '',
    password_confirmation: '',
});

const showPassword = ref(false);
const showConfirm = ref(false);

const submit = () => {
    form.post(route('register.complete'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head title="Selesaikan Pendaftaran" />

    <div class="flex min-h-screen bg-white">
        <AuthAside
            quote="Selangkah lagi untuk mulai kelola inventaris serta ruangan sekolah secara digital bersama MALEO."
            name="Tim Magang Berdampak 2026"
            role="Universitas Negeri Gorontalo"
        />

        <!-- Form side -->
        <div class="relative flex min-h-screen w-full flex-col justify-center items-center px-4 py-10 lg:w-1/2 lg:px-8 bg-gradient-to-br from-slate-50 via-slate-100/70 to-orange-50/20 overflow-hidden">
            <!-- Decorative Ambient Blurs -->
            <div class="pointer-events-none absolute -top-24 -right-24 h-72 w-72 rounded-full bg-orange-400/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 -left-24 h-72 w-72 rounded-full bg-emerald-400/10 blur-3xl"></div>

            <!-- Complete Registration Card -->
            <div class="relative z-10 mx-auto w-full max-w-[440px] rounded-2xl bg-white p-7 sm:p-9 shadow-xl shadow-slate-200/60 border border-slate-100">
                <!-- Header & Logo -->
                <div class="flex flex-col items-center mb-6">
                    <Link :href="route('welcome')" class="group mb-4 inline-flex items-center justify-center transition-transform hover:scale-105">
                        <img
                            :src="$page.props.appSetting?.logo ? '/storage/' + $page.props.appSetting.logo : '/logo aplikasi/MALEO_LOGO_CLEAN.png'"
                            alt="Logo MALEO"
                            class="h-14 w-auto object-contain"
                        />
                    </Link>
                    <div class="text-center">
                        <h3 class="text-xl font-bold text-slate-800">Selesaikan Pendaftaran</h3>
                        <p class="text-xs mt-1.5 text-slate-500 px-2 leading-relaxed">
                            Buat password untuk akun Anda supaya bisa login langsung tanpa Google nantinya.
                        </p>
                    </div>
                </div>

                <form @submit.prevent="submit" class="space-y-4">
                    <!-- Email Akun Google (Read Only) -->
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">
                            Email Akun Google
                        </label>
                        <div class="relative">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                <EnvelopeIcon class="h-4 w-4" />
                            </div>
                            <input
                                :value="email"
                                type="text"
                                disabled
                                class="block w-full rounded-xl border border-slate-200 bg-slate-100/80 pl-10 pr-4 py-2.5 text-sm text-slate-600 cursor-not-allowed font-medium select-none"
                            />
                        </div>
                    </div>

                    <!-- Nama Lengkap -->
                    <div>
                        <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">
                            Nama Lengkap
                        </label>
                        <div class="relative">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                <UserIcon class="h-4 w-4" />
                            </div>
                            <input
                                id="name"
                                v-model="form.name"
                                type="text"
                                autofocus
                                autocomplete="name"
                                placeholder="Nama lengkap Anda"
                                class="block w-full rounded-xl border border-slate-200 bg-slate-50/50 pl-10 pr-4 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 transition-all focus:border-orange-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-orange-500/10"
                            />
                        </div>
                        <p v-if="form.errors.name" class="mt-1.5 text-xs text-red-500">{{ form.errors.name }}</p>
                    </div>

                    <!-- Daftar sebagai -->
                    <div>
                        <label for="role" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">
                            Daftar sebagai
                        </label>
                        <div class="relative">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                <BriefcaseIcon class="h-4 w-4" />
                            </div>
                            <select
                                id="role"
                                v-model="form.role"
                                class="block w-full rounded-xl border border-slate-200 bg-slate-50/50 pl-10 pr-4 py-2.5 text-sm text-slate-800 transition-all focus:border-orange-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-orange-500/10 cursor-pointer"
                            >
                                <option value="user">Pengguna Umum / Siswa</option>
                                <option value="guru">Guru / Tenaga Pendidik</option>
                            </select>
                        </div>
                        <p v-if="form.errors.role" class="mt-1.5 text-xs text-red-500">{{ form.errors.role }}</p>
                    </div>

                    <!-- Buat Password -->
                    <div>
                        <label for="reg-password" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">
                            Buat Password
                        </label>
                        <div class="relative">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                <LockClosedIcon class="h-4 w-4" />
                            </div>
                            <input
                                id="reg-password"
                                v-model="form.password"
                                :type="showPassword ? 'text' : 'password'"
                                autocomplete="new-password"
                                placeholder="Minimal 8 karakter"
                                class="block w-full rounded-xl border border-slate-200 bg-slate-50/50 pl-10 pr-10 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 transition-all focus:border-orange-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-orange-500/10"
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

                    <!-- Konfirmasi Password -->
                    <div>
                        <label for="password_confirmation" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">
                            Konfirmasi Password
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
                                placeholder="Ulangi password"
                                class="block w-full rounded-xl border border-slate-200 bg-slate-50/50 pl-10 pr-10 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 transition-all focus:border-orange-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-orange-500/10"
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
                    <div class="pt-2 space-y-3">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-orange-500 py-2.5 px-4 text-sm font-bold text-white shadow-md shadow-orange-500/20 hover:bg-orange-600 hover:shadow-lg hover:shadow-orange-500/30 active:scale-[0.99] transition-all disabled:opacity-60 cursor-pointer uppercase tracking-wider"
                        >
                            <svg v-if="form.processing" class="h-4 w-4 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>{{ form.processing ? 'Menyimpan...' : 'SIMPAN & MASUK' }}</span>
                        </button>

                        <!-- Clean Cancel Button -->
                        <div class="flex justify-center pt-1">
                            <Link
                                :href="route('register')"
                                class="inline-flex items-center justify-center rounded-full border border-slate-200/90 bg-white px-8 py-2 text-xs sm:text-sm font-semibold text-slate-600 shadow-sm hover:shadow-md hover:border-slate-300 hover:text-slate-900 hover:bg-slate-50 active:scale-95 transition-all cursor-pointer"
                            >
                                Batalkan
                            </Link>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
