<script setup>
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthAside from '@/Components/Auth/AuthAside.vue';

const props = defineProps({
    error:  { type: String, default: null },
    status: { type: String, default: null },
});

// ── OTP Boxes ──────────────────────────────────────────────
const digits     = ref(['', '', '', '']);
const inputs     = ref([]);
const submitting = ref(false);
const localError = ref(props.error);

// Keep localError synced with server-side props (on re-render)
watch(() => props.error, (val) => { localError.value = val; });

const otp = computed(() => digits.value.join(''));

// Auto-move focus on digit entry
const handleInput = (index, event) => {
    const val = event.target.value.replace(/\D/g, '').slice(-1);
    digits.value[index] = val;
    if (val && index < 3) {
        inputs.value[index + 1]?.focus();
    }
    // Auto-submit when 4th digit is filled
    if (digits.value.join('').length === 4) {
        setTimeout(submit, 80);
    }
};

const handleKeydown = (index, event) => {
    if (event.key === 'Backspace' && !digits.value[index] && index > 0) {
        inputs.value[index - 1]?.focus();
    }
};

// ── Submit ──────────────────────────────────────────────────
const submit = () => {
    if (submitting.value || otp.value.length !== 4) return;
    submitting.value = true;
    localError.value = null;

    router.post('/verify-otp', { otp: otp.value }, {
        onError: (errors) => {
            localError.value = errors.otp || 'Verifikasi gagal. Coba lagi.';
            digits.value = ['', '', '', ''];
            submitting.value = false;
            setTimeout(() => inputs.value[0]?.focus(), 50);
        },
        onFinish: () => {
            submitting.value = false;
        },
    });
};

onMounted(() => {
    inputs.value[0]?.focus();
});

// ── Resend Countdown ────────────────────────────────────────
const countdown = ref(60);
const resending  = ref(false);
let timer        = null;

const startCountdown = () => {
    countdown.value = 60;
    clearInterval(timer);
    timer = setInterval(() => {
        if (--countdown.value <= 0) clearInterval(timer);
    }, 1000);
};

onMounted(startCountdown);
onBeforeUnmount(() => clearInterval(timer));

const resend = () => {
    if (countdown.value > 0 || resending.value) return;
    resending.value = true;
    router.post('/verify-otp/resend', {}, {
        onFinish: () => {
            resending.value = false;
            startCountdown();
        },
    });
};
</script>

<template>
    <Head title="Verifikasi OTP" />

    <div class="flex min-h-screen bg-slate-50">
        <AuthAside
            quote="Masukkan kode 4 digit yang telah dikirimkan ke email Anda untuk menyelesaikan pendaftaran."
            name="Tim Magang Berdampak 2026"
            role="Universitas Negeri Gorontalo"
        />

        <!-- Form Side -->
        <div class="flex w-full flex-col items-center justify-center px-8 py-12 lg:w-1/2 lg:px-16" style="background-color: #f7f6f2;">
            <!-- Floating Card matching reference -->
            <div class="w-full max-w-md bg-white rounded-[32px] p-10 shadow-[0_20px_50px_rgba(0,0,0,0.05)] text-center relative border border-slate-100">
                
                <!-- Close icon (decorative, top right) -->
                <button class="absolute top-6 right-6 text-slate-300 hover:text-slate-500">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>

                <!-- Header Icon (Orange Envelope with Key) -->
                <div class="flex justify-center mb-6">
                    <div class="relative inline-flex">
                        <!-- Simple Envelope Shape -->
                        <svg class="h-20 w-24 text-orange-400" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z"/>
                            <path d="M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z"/>
                        </svg>
                        <!-- Decorative Key and Stars (using clean SVG icon) -->
                        <div class="absolute -left-2 top-2 p-1.5 rounded-lg bg-orange-100 text-orange-600 shadow-sm">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                            </svg>
                        </div>
                        <div class="absolute -right-2 bottom-2 bg-slate-100 rounded text-xs px-2 py-1 font-mono tracking-widest text-slate-600 border border-slate-200">
                            ******
                        </div>
                    </div>
                </div>

                <h1 class="text-2xl font-bold text-slate-900 mb-3">Verifikasi Email Anda</h1>
                <p class="text-sm text-slate-400 leading-relaxed max-w-sm mx-auto mb-8 px-4">
                    Kami telah mengirimkan kode 4 digit ke email Anda. Kode berlaku selama <strong>10 menit</strong>.
                </p>

                <!-- Status & Error -->
                <div v-if="status" class="mb-5 rounded-xl bg-orange-50 px-4 py-3 text-sm font-medium text-orange-600">
                    {{ status }}
                </div>
                <div v-if="localError" class="mb-5 rounded-xl bg-red-50 px-4 py-3 text-sm font-medium text-red-600">
                    {{ localError }}
                </div>

                <!-- OTP Boxes -->
                <div class="flex justify-center gap-3 mb-6">
                    <input
                        v-for="(_, i) in digits"
                        :key="i"
                        :ref="el => inputs[i] = el"
                        type="text"
                        inputmode="numeric"
                        maxlength="1"
                        :value="digits[i]"
                        @input="handleInput(i, $event)"
                        @keydown="handleKeydown(i, $event)"
                        :disabled="submitting"
                        class="h-14 w-12 rounded-xl text-center text-xl font-extrabold text-slate-800 transition-all duration-200 focus:outline-none disabled:opacity-50 select-none border-2"
                        :class="digits[i]
                            ? 'bg-white border-orange-400 focus:border-orange-500 focus:shadow-[0_4px_10px_rgba(251,146,60,0.2)]'
                            : 'bg-slate-100 border-transparent focus:bg-white focus:border-orange-400 focus:shadow-[0_4px_10px_rgba(251,146,60,0.2)]'"
                        autocomplete="one-time-code"
                    />
                </div>

                <!-- Submit Button -->
                <button
                    type="button"
                    @click="submit"
                    :disabled="otp.length !== 4 || submitting"
                    class="w-full max-w-[240px] mx-auto rounded-full bg-[#f89321] py-3.5 mt-2 text-sm font-bold text-white shadow-[0_8px_20px_rgba(248,147,33,0.3)] transition hover:bg-[#e0831c] hover:shadow-[0_8px_25px_rgba(248,147,33,0.4)] disabled:opacity-60 disabled:shadow-none"
                >
                    <span v-if="submitting" class="flex items-center justify-center gap-2">
                        <svg class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                        </svg>
                        Memverifikasi...
                    </span>
                    <span v-else>Verifikasi Email</span>
                </button>

                <!-- Resend -->
                <div class="mt-6 text-sm text-slate-500 font-medium">
                    <button
                        type="button"
                        @click="resend"
                        :disabled="countdown > 0 || resending"
                        class="transition-colors underline underline-offset-4"
                        :class="countdown > 0 ? 'text-slate-400 cursor-not-allowed' : 'text-slate-700 hover:text-orange-500'"
                    >
                        <span v-if="resending">Mengirim...</span>
                        <span v-else-if="countdown > 0">Tunggu ({{ countdown }}d)</span>
                        <span v-else>Kirim Ulang Kode</span>
                    </button>
                </div>

                <!-- Kembali ke Login -->
                <div class="mt-6 pt-5 border-t border-slate-100 text-center">
                    <Link href="/login" class="text-xs font-semibold text-slate-500 hover:text-slate-800 transition inline-flex items-center gap-1.5">
                        <span>← Kembali ke Halaman Login</span>
                    </Link>
                </div>

            </div>
        </div>
    </div>
</template>

<style scoped>
/* Remove input number spinners */
input::-webkit-inner-spin-button,
input::-webkit-outer-spin-button {
    -webkit-appearance: none;
    margin: 0;
}
input[type=number] {
    -moz-appearance: textfield;
}
</style>
