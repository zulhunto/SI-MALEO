<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ShieldCheckIcon, EyeIcon, EyeSlashIcon } from '@heroicons/vue/24/outline';
import AuthAside from '@/Components/Auth/AuthAside.vue';

const form = useForm({
    password: '',
});

const showPassword = ref(false);

const submit = () => {
    form.post(route('password.confirm'), {
        onFinish: () => form.reset(),
    });
};
</script>

<template>
    <Head title="Konfirmasi Password" />

    <div class="flex min-h-screen bg-slate-50">
        <AuthAside
            quote="Beberapa halaman menyimpan data penting, jadi kami pastikan dulu itu benar-benar Anda."
            name="Tim Magang Berdampak 2026"
            role="Universitas Negeri Gorontalo"
        />

        <div class="flex w-full flex-col items-center justify-center px-6 py-12 lg:w-1/2">
            <div class="w-full max-w-sm">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-slate-100">
                    <ShieldCheckIcon class="h-7 w-7 text-slate-600" />
                </div>
                <h1 class="mt-5 text-center text-2xl font-extrabold text-slate-900">Konfirmasi Password</h1>
                <p class="mt-2 text-center text-sm text-slate-500">
                    Ini adalah area aman aplikasi. Mohon konfirmasi password Anda sebelum melanjutkan.
                </p>

                <form @submit.prevent="submit" class="mt-8 space-y-5">
                    <div>
                        <label for="password" class="text-sm font-semibold text-slate-700">Password</label>
                        <div class="relative mt-1.5">
                            <input
                                id="password"
                                v-model="form.password"
                                :type="showPassword ? 'text' : 'password'"
                                autofocus
                                autocomplete="current-password"
                                placeholder="••••••••••"
                                class="w-full rounded-lg border border-slate-200 px-4 py-2.5 pr-10 text-sm text-slate-800 placeholder:text-slate-400 focus:border-slate-400 focus:outline-none focus:ring-1 focus:ring-slate-400"
                            />
                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600"
                            >
                                <component :is="showPassword ? EyeSlashIcon : EyeIcon" class="h-4.5 w-4.5" />
                            </button>
                        </div>
                        <p v-if="form.errors.password" class="mt-1.5 text-xs text-red-500">{{ form.errors.password }}</p>
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full rounded-lg bg-slate-700 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800 disabled:opacity-60"
                    >
                        Konfirmasi
                    </button>

                    <div class="pt-2 text-center">
                        <Link href="/dashboard" class="text-xs font-semibold text-slate-500 hover:text-slate-700 transition">
                            ← Batal dan Kembali ke Dashboard
                        </Link>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>