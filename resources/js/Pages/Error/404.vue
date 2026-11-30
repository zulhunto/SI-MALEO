<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { FileQuestion, ArrowLeft, Home } from 'lucide-vue-next';

function goBack() {
    if (typeof window !== 'undefined' && window.history.length > 1) {
        window.history.back();
    } else {
        window.location.href = '/dashboard';
    }
}
</script>

<template>
    <Head title="404 - Halaman Tidak Ditemukan" />

    <div class="min-h-screen bg-slate-50 flex items-center justify-center p-6">
        <div class="max-w-md w-full text-center">
            <div class="w-16 h-16 rounded-2xl bg-rose-50 border border-rose-200 text-rose-600 flex items-center justify-center mx-auto mb-5 shadow-xs">
                <FileQuestion class="w-8 h-8" />
            </div>

            <span class="inline-block px-3 py-1 rounded-full bg-slate-200 text-slate-700 text-xs font-bold tracking-wider uppercase mb-3">
                Error 404
            </span>

            <h1 class="text-2xl font-extrabold text-slate-900 mb-2">
                Halaman Tidak Ditemukan
            </h1>
            <p class="text-sm text-slate-500 mb-8 leading-relaxed">
                Tautan yang Anda tuju mungkin salah, telah dipindahkan, atau tidak lagi tersedia di dalam sistem MALEO.
            </p>

            <div class="flex flex-col sm:flex-row items-center justify-center gap-3">
                <button
                    type="button"
                    @click="goBack"
                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 text-sm font-bold transition shadow-2xs cursor-pointer"
                >
                    <ArrowLeft class="w-4 h-4" />
                    Halaman Sebelumnya
                </button>
                <Link
                    href="/dashboard"
                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold transition shadow-xs"
                >
                    <Home class="w-4 h-4" />
                    Kembali ke Dashboard
                </Link>
            </div>
        </div>
    </div>
</template>
