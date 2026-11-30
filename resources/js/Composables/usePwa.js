import { ref, onMounted, onUnmounted } from 'vue';

const deferredPrompt = ref(null);
const isInstallable = ref(false);
const isInstalled = ref(false);
const isOnline = ref(typeof navigator !== 'undefined' ? navigator.onLine : true);

export function usePwa() {
    const checkInstalled = () => {
        if (typeof window !== 'undefined') {
            const isStandalone = window.matchMedia('(display-mode: standalone)').matches 
                || window.navigator.standalone 
                || document.referrer.includes('android-app://');
            isInstalled.value = !!isStandalone;
        }
    };

    const handleBeforeInstallPrompt = (e) => {
        // Prevent default browser mini-infobar on mobile
        e.preventDefault();
        deferredPrompt.value = e;
        isInstallable.value = true;
    };

    const handleAppInstalled = () => {
        isInstalled.value = true;
        isInstallable.value = false;
        deferredPrompt.value = null;
        console.log('SI MALEO PWA successfully installed');
    };

    const handleOnline = () => {
        isOnline.value = true;
    };

    const handleOffline = () => {
        isOnline.value = false;
    };

    const installPwa = async () => {
        if (!deferredPrompt.value) {
            // Jika browser tidak mendukung event langsung, beri petunjuk
            alert('Untuk menginstal SI MALEO, gunakan menu peramban (ikon titik tiga atau tombol bagikan) dan pilih "Tambahkan ke Layar Utama" / "Instal Aplikasi".');
            return false;
        }

        try {
            deferredPrompt.value.prompt();
            const { outcome } = await deferredPrompt.value.userChoice;
            if (outcome === 'accepted') {
                isInstallable.value = false;
                deferredPrompt.value = null;
                return true;
            }
        } catch (err) {
            console.error('Error during PWA installation:', err);
        }
        return false;
    };

    onMounted(() => {
        checkInstalled();

        if (typeof window !== 'undefined') {
            window.addEventListener('beforeinstallprompt', handleBeforeInstallPrompt);
            window.addEventListener('appinstalled', handleAppInstalled);
            window.addEventListener('online', handleOnline);
            window.addEventListener('offline', handleOffline);
        }
    });

    onUnmounted(() => {
        if (typeof window !== 'undefined') {
            window.removeEventListener('beforeinstallprompt', handleBeforeInstallPrompt);
            window.removeEventListener('appinstalled', handleAppInstalled);
            window.removeEventListener('online', handleOnline);
            window.removeEventListener('offline', handleOffline);
        }
    });

    return {
        isInstallable,
        isInstalled,
        isOnline,
        installPwa,
    };
}
