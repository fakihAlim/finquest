import { ref, onMounted, onUnmounted } from 'vue';

const deferredPrompt = ref(null);
const canInstall = ref(false);
const isInstalled = ref(false);

export function usePwaInstall() {
    const checkInstalled = () => {
        if (typeof window === 'undefined') return;
        isInstalled.value =
            window.matchMedia?.('(display-mode: standalone)').matches ||
            window.navigator.standalone === true;
    };

    const onBeforeInstall = (event) => {
        event.preventDefault();
        deferredPrompt.value = event;
        canInstall.value = true;
    };

    const onAppInstalled = () => {
        deferredPrompt.value = null;
        canInstall.value = false;
        isInstalled.value = true;
    };

    onMounted(() => {
        checkInstalled();
        window.addEventListener('beforeinstallprompt', onBeforeInstall);
        window.addEventListener('appinstalled', onAppInstalled);
    });

    onUnmounted(() => {
        window.removeEventListener('beforeinstallprompt', onBeforeInstall);
        window.removeEventListener('appinstalled', onAppInstalled);
    });

    const promptInstall = async () => {
        if (!deferredPrompt.value) return false;
        deferredPrompt.value.prompt();
        const { outcome } = await deferredPrompt.value.userChoice;
        deferredPrompt.value = null;
        canInstall.value = false;
        return outcome === 'accepted';
    };

    return {
        canInstall,
        isInstalled,
        promptInstall,
    };
}
