<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { KeyIcon, EnvelopeIcon, ArrowLeftIcon } from '@heroicons/vue/24/outline';
import AuthAside from '@/Components/Auth/AuthAside.vue';

defineProps({
    status: { type: String, default: '' },
});

const form = useForm({
    email: '',
});

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <Head title="Lupa Password" />

    <div class="flex min-h-screen bg-white">
        <AuthAside
            quote="Password Anda hilang bukan berarti akses ke aset sekolah ikut hilang. Kami bantu pulihkan dengan aman."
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
                <!-- Header -->
                <div class="flex flex-col items-center text-center mb-6 pt-1">
                    <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 border border-emerald-200/60 shadow-xs">
                        <KeyIcon class="h-7 w-7" />
                    </div>
                    <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight">
                        Lupa Password?
                    </h1>
                    <p class="mt-1 text-xs text-slate-500 max-w-xs leading-relaxed">
                        Masukkan email akun Anda, kami akan kirimkan link untuk reset password.
                    </p>
                </div>

                <!-- Status message -->
                <div v-if="status" class="mb-4 rounded-xl bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800 border border-emerald-200 space-y-1 text-left">
                    <p class="font-bold text-emerald-900">{{ status }}</p>
                    <p class="text-[11px] text-emerald-700 leading-relaxed">
                        Tips: Jika email belum muncul di tab Utama Kotak Masuk dalam 1–2 menit, silakan periksa folder <strong>Spam</strong> atau <strong>Promosi/Sosial</strong> di aplikasi email Anda.
                    </p>
                </div>

                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">
                            Email Akun
                        </label>
                        <div class="relative">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                <EnvelopeIcon class="h-4 w-4" />
                            </div>
                            <input
                                id="email"
                                v-model="form.email"
                                type="email"
                                autofocus
                                autocomplete="username"
                                placeholder="nama@email.com"
                                class="block w-full rounded-xl border border-slate-200 bg-slate-50/50 pl-10 pr-4 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 transition-all focus:border-emerald-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-emerald-500/10"
                            />
                        </div>
                        <p v-if="form.errors.email" class="mt-1.5 text-xs text-red-500">{{ form.errors.email }}</p>
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-500 py-2.5 px-4 text-sm font-bold text-white shadow-md shadow-emerald-500/20 hover:bg-emerald-600 hover:shadow-lg hover:shadow-emerald-500/30 active:scale-[0.99] transition-all disabled:opacity-60 cursor-pointer"
                    >
                        <svg v-if="form.processing" class="h-4 w-4 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span>{{ form.processing ? 'Mengirim...' : 'Kirim Link Reset' }}</span>
                    </button>
                </form>

                <!-- Back to Login link -->
                <div class="mt-6 pt-4 border-t border-slate-100 text-center text-xs sm:text-sm text-slate-500">
                    Ingat password Anda?
                    <Link :href="route('login')" class="font-semibold text-emerald-600 hover:text-emerald-700 hover:underline transition ml-1">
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
