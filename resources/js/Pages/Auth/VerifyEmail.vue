<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { EnvelopeIcon } from '@heroicons/vue/24/outline';
import AuthAside from '@/Components/Auth/AuthAside.vue';

const props = defineProps({
    status: { type: String, default: '' },
});

const form = useForm({});

const submit = () => {
    form.post(route('verification.send'));
};

const verificationLinkSent = computed(() => props.status === 'verification-link-sent');
</script>

<template>
    <Head title="Verifikasi Email" />

    <div class="flex min-h-screen bg-slate-50">
        <AuthAside
            quote="Satu langkah lagi sebelum akun Anda aktif sepenuhnya dan siap mengelola aset sekolah."
            name="Tim Magang Berdampak 2026"
            role="Universitas Negeri Gorontalo"
        />

        <div class="flex w-full flex-col items-center justify-center px-6 py-12 lg:w-1/2">
            <div class="w-full max-w-sm">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-slate-100">
                    <EnvelopeIcon class="h-7 w-7 text-slate-600" />
                </div>
                <h1 class="mt-5 text-center text-2xl font-extrabold text-slate-900">Verifikasi Email Anda</h1>
                <p class="mt-2 text-center text-sm leading-relaxed text-slate-500">
                    Terima kasih telah mendaftar! Sebelum memulai, mohon verifikasi email Anda dengan mengklik link yang telah kami kirimkan.
                </p>

                <div v-if="verificationLinkSent" class="mt-5 rounded-lg bg-slate-100 px-4 py-2.5 text-center text-sm font-medium text-slate-700">
                    Link verifikasi baru telah dikirim ke alamat email yang Anda daftarkan.
                </div>

                <form @submit.prevent="submit" class="mt-8 space-y-4">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full rounded-lg bg-slate-700 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800 disabled:opacity-60"
                    >
                        Kirim Ulang Email Verifikasi
                    </button>

                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="w-full rounded-lg border border-slate-200 py-3 text-center text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                    >
                        Keluar
                    </Link>
                </form>

                <div class="mt-4 text-center">
                    <Link
                        href="/login"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-slate-800 transition"
                    >
                        &larr; Kembali ke Halaman Login
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>