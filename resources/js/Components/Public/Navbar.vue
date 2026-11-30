<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { BuildingOffice2Icon, Bars3Icon, XMarkIcon } from '@heroicons/vue/24/outline';

const page = usePage();
const mainLogo = computed(() => page.props.appSetting?.logo ? `/storage/${page.props.appSetting.logo}` : '/logo aplikasi/MALEO_LOGO_CLEAN.png');

defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
});

const isScrolled = ref(false);
const isMobileMenuOpen = ref(false);

const handleScroll = () => {
    isScrolled.value = window.scrollY > 24;
};

onMounted(() => {
    handleScroll();
    window.addEventListener('scroll', handleScroll);
});
onUnmounted(() => window.removeEventListener('scroll', handleScroll));

const navItems = [
    { label: 'Beranda', name: 'welcome' },
    { label: 'Aset', name: 'aset' },
    { label: 'Panduan', name: 'panduan' },
];

const isActive = (name) => route().current(name);

const toggleMobileMenu = () => {
    isMobileMenuOpen.value = !isMobileMenuOpen.value;
};
</script>

<template>
    <header class="fixed inset-x-0 top-0 z-50">
        <!-- Mobile navbar: always white with shadow -->
        <div class="md:hidden bg-white shadow-sm">
            <nav class="flex h-20 items-center justify-between px-5 overflow-visible">
                <Link :href="route('welcome')" class="flex items-center">
                    <img :src="mainLogo" alt="Logo MALEO" class="h-10 w-auto object-contain" />
                </Link>
                <button @click="toggleMobileMenu" class="rounded-md border-2 border-slate-700 p-1 text-slate-700 transition hover:bg-slate-100 focus:outline-none">
                    <component :is="isMobileMenuOpen ? XMarkIcon : Bars3Icon" class="h-6 w-6" />
                </button>
            </nav>

            <!-- Mobile dropdown menu -->
            <div v-show="isMobileMenuOpen" class="border-t border-slate-100 bg-white px-5 py-4">
                <div class="flex flex-col space-y-1">
                    <Link
                        v-for="item in navItems"
                        :key="item.name"
                        :href="route(item.name)"
                        @click="isMobileMenuOpen = false"
                        class="block rounded-lg px-3 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 hover:text-emerald-900"
                        :class="isActive(item.name) ? 'bg-emerald-50 text-emerald-700' : ''"
                    >
                        {{ item.label }}
                    </Link>
                    <div class="mt-3 flex flex-col gap-2.5 border-t border-slate-100 pt-3">
                        <Link
                            v-if="$page.props.auth?.user"
                            :href="route('dashboard')"
                            @click="isMobileMenuOpen = false"
                            class="block w-full rounded-lg bg-emerald-500 py-3 text-center text-sm font-semibold text-white shadow-sm hover:bg-emerald-600"
                        >
                            Ke Dashboard
                        </Link>
                        <template v-else>
                            <Link
                                v-if="canLogin"
                                :href="route('login')"
                                @click="isMobileMenuOpen = false"
                                class="block w-full rounded-lg bg-emerald-500 py-3 text-center text-sm font-semibold text-white shadow-sm hover:bg-emerald-600"
                            >
                                Masuk
                            </Link>
                            <Link
                                v-if="canRegister"
                                :href="route('register')"
                                @click="isMobileMenuOpen = false"
                                class="block w-full rounded-lg bg-orange-500 py-3 text-center text-sm font-semibold text-white shadow-sm hover:bg-orange-600"
                            >
                                Daftar
                            </Link>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- Desktop navbar: transparent → white on scroll -->
        <div
            class="hidden md:block transition-colors duration-300 overflow-visible"
            :class="isScrolled ? 'border-b border-slate-100 bg-white/95 shadow-sm backdrop-blur' : 'bg-transparent'"
        >
            <nav class="relative mx-auto flex h-20 max-w-6xl items-center justify-between overflow-visible px-6 lg:px-10">
                <Link :href="route('welcome')" class="flex items-center">
                    <img :src="mainLogo" alt="Logo MALEO" class="h-12 w-auto object-contain" />
                </Link>

                <div class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 flex items-center gap-8 text-sm font-semibold text-slate-600">
                    <Link
                        v-for="item in navItems"
                        :key="item.name"
                        :href="route(item.name)"
                        class="transition hover:text-emerald-900"
                        :class="isActive(item.name) ? 'text-emerald-600' : ''"
                    >
                        {{ item.label }}
                    </Link>
                </div>

                <div class="flex items-center gap-3">
                    <Link v-if="$page.props.auth?.user" :href="route('dashboard')" class="rounded-lg bg-emerald-500 px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-600">
                        Ke Dashboard
                    </Link>
                    <template v-else>
                        <Link v-if="canLogin" :href="route('login')" class="rounded-lg bg-emerald-500 px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-600">
                            Masuk
                        </Link>
                        <Link v-if="canRegister" :href="route('register')" class="rounded-lg bg-orange-500 px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-600">
                            Daftar
                        </Link>
                    </template>
                </div>
            </nav>
        </div>
    </header>
</template>