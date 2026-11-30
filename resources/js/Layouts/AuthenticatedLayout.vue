<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import Sidebar from '@/Components/Authenticated/Sidebar.vue';
import Navbar from '@/Components/Authenticated/Navbar.vue';
import BottomNavigation from '@/Components/Authenticated/BottomNavigation.vue';
import ToastList from '@/Components/ToastList.vue';
import { useToast } from '@/Composables/useToast';

defineProps({
    pageTitle: {
        type: String,
        default: '',
    },
});

const sidebarCollapsed = ref(false);
const mobileSidebarOpen = ref(false);
const isMobile = ref(typeof window !== 'undefined' ? window.innerWidth < 1024 : false);

const page = usePage();
const role = computed(() => page.props.auth.user?.role ?? 'user');

const { addToast } = useToast();

watch(() => page.props.flash?.success, (successMsg) => {
    if (successMsg) {
        addToast(successMsg, 'success', 3500);
    }
}, { immediate: true });

watch(() => page.props.flash?.error, (errorMsg) => {
    if (errorMsg) {
        addToast(errorMsg, 'error', 4000);
    }
}, { immediate: true });

const checkScreen = () => {
    if (typeof window !== 'undefined') {
        isMobile.value = window.innerWidth < 1024;
        if (isMobile.value) {
            sidebarCollapsed.value = false;
        }
    }
};

onMounted(() => {
    // Restore dark mode preference for authenticated user
    try {
        const theme = localStorage.getItem('maleo_theme');
        if (theme === 'dark') {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    } catch (e) {}

    checkScreen();
    window.addEventListener('resize', checkScreen);
});

onUnmounted(() => {
    window.removeEventListener('resize', checkScreen);
});

const toggleSidebar = () => {
    if (isMobile.value) {
        mobileSidebarOpen.value = !mobileSidebarOpen.value;
    } else {
        sidebarCollapsed.value = !sidebarCollapsed.value;
    }
};
</script>

<template>
    <div class="flex h-screen overflow-hidden bg-slate-50 dark:bg-[#0b0f19] text-slate-800 dark:text-slate-100 transition-colors duration-200">

        <!-- Mobile Sidebar Backdrop (Only if not user on mobile) -->
        <div v-if="mobileSidebarOpen && !(isMobile && ['user', 'guru', 'kaprog', 'koordinator_mapel', 'kepsek', 'operator'].includes(role))" @click="mobileSidebarOpen = false" class="fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-sm lg:hidden transition-opacity"></div>

        <!-- Sidebar (Hidden on mobile if role is user/guru/kaprog/koordinator_mapel/pj) -->
        <Sidebar v-if="!(isMobile && ['user', 'guru', 'kaprog', 'koordinator_mapel', 'kepsek', 'operator'].includes(role))" :collapsed="sidebarCollapsed" :mobile-open="mobileSidebarOpen" @close-mobile="mobileSidebarOpen = false" />

        <!-- Main area -->
        <div class="flex flex-col flex-1 min-w-0 overflow-hidden">

            <!-- Top Navbar -->
            <Navbar
                :collapsed="sidebarCollapsed"
                :page-title="pageTitle"
                :is-mobile="isMobile"
                @toggle-sidebar="toggleSidebar"
            />

            <!-- Page Content -->
            <main class="flex-1 overflow-y-auto p-6" :style="(isMobile && ['user', 'guru', 'kaprog', 'koordinator_mapel', 'kepsek', 'operator'].includes(role)) ? 'padding-bottom: 110px;' : ''">
                <slot />
            </main>
        </div>

        <!-- Bottom Navigation (Only on mobile if role is user/guru/kaprog/koordinator_mapel/pj) -->
        <BottomNavigation v-if="isMobile && ['user', 'guru', 'kaprog', 'koordinator_mapel', 'kepsek', 'operator'].includes(role)" />
        
        <!-- Global Toast Notification System -->
        <ToastList />
    </div>
</template>
