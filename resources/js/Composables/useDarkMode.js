import { ref } from 'vue';

const isDark = ref(false);
let isInitialized = false;

export function useDarkMode() {
    const applyTheme = (dark) => {
        isDark.value = dark;
        if (typeof document !== 'undefined') {
            if (dark) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        }
        if (typeof window !== 'undefined') {
            try {
                localStorage.setItem('maleo_theme', dark ? 'dark' : 'light');
            } catch (e) {
                console.warn('LocalStorage not available for dark mode persistence', e);
            }
        }
    };

    const initDarkMode = () => {
        if (typeof window === 'undefined') return;

        try {
            const savedTheme = localStorage.getItem('maleo_theme');
            // Strictly activate dark mode only if explicitly chosen by authenticated user
            if (savedTheme === 'dark') {
                applyTheme(true);
            } else {
                applyTheme(false);
            }
        } catch (e) {
            applyTheme(false);
        }
        isInitialized = true;
    };

    const toggleDarkMode = () => {
        applyTheme(!isDark.value);
    };

    const setDarkMode = (val) => {
        applyTheme(Boolean(val));
    };

    return {
        isDark,
        initDarkMode,
        toggleDarkMode,
        setDarkMode,
    };
}
