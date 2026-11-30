<script setup>
import { ref } from 'vue';
import { QrcodeStream } from 'vue-qrcode-reader';

const props = defineProps({
    show: { type: Boolean, default: false },
    title: { type: String, default: 'Scan QR Code' }
});

const emit = defineEmits(['close', 'scan']);

const error = ref('');

const onDetect = (detectedCodes) => {
    if (detectedCodes && detectedCodes.length > 0) {
        // Emit the first detected code's value
        emit('scan', detectedCodes[0].rawValue);
        emit('close');
    }
};

const onInit = async (promise) => {
    try {
        await promise;
    } catch (err) {
        if (err.name === 'NotAllowedError') {
            error.value = "Akses kamera ditolak. Mohon izinkan akses kamera di browser Anda.";
        } else if (err.name === 'NotFoundError') {
            error.value = "Tidak ada kamera yang ditemukan pada perangkat ini.";
        } else if (err.name === 'NotSupportedError') {
            error.value = "Koneksi tidak aman (butuh HTTPS) untuk mengakses kamera.";
        } else if (err.name === 'NotReadableError') {
            error.value = "Kamera sedang digunakan oleh aplikasi lain.";
        } else if (err.name === 'OverconstrainedError') {
            error.value = "Kamera tidak memenuhi kriteria yang diminta.";
        } else if (err.name === 'StreamApiNotSupportedError') {
            error.value = "Browser ini tidak mendukung fitur kamera.";
        } else {
            error.value = `Error kamera: ${err.message}`;
        }
    }
};
</script>

<template>
    <div v-if="show" style="position:fixed;inset:0;background:rgba(0,0,0,0.85);z-index:9999;display:flex;flex-direction:column;backdrop-filter:blur(4px);">
        
        <!-- Header -->
        <div style="display:flex;align-items:center;justify-content:space-between;padding:20px;background:rgba(0,0,0,0.5);color:white;">
            <h3 style="font-size:16px;font-weight:700;margin:0;">{{ title }}</h3>
            <button @click="emit('close')" style="background:transparent;border:none;color:white;cursor:pointer;padding:4px;">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <!-- Camera Area -->
        <div style="flex:1;position:relative;display:flex;align-items:center;justify-content:center;overflow:hidden;background:#000;">
            <div v-if="error" style="padding:24px;text-align:center;color:#f87171;">
                <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" style="margin:0 auto 12px;"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <p style="font-size:14px;line-height:1.5;">{{ error }}</p>
            </div>
            
            <qrcode-stream 
                v-else
                @detect="onDetect" 
                @camera-on="onInit"
                style="width:100%;height:100%;object-fit:cover;"
            ></qrcode-stream>

            <!-- Guide Overlay -->
            <div v-if="!error" style="position:absolute;inset:0;pointer-events:none;display:flex;align-items:center;justify-content:center;">
                <div style="width:250px;height:250px;border:3px solid rgba(255,255,255,0.5);border-radius:24px;position:relative;">
                    <div style="position:absolute;top:-3px;left:-3px;width:40px;height:40px;border-top:4px solid #499a13;border-left:4px solid #499a13;border-radius:24px 0 0 0;"></div>
                    <div style="position:absolute;top:-3px;right:-3px;width:40px;height:40px;border-top:4px solid #499a13;border-right:4px solid #499a13;border-radius:0 24px 0 0;"></div>
                    <div style="position:absolute;bottom:-3px;left:-3px;width:40px;height:40px;border-bottom:4px solid #499a13;border-left:4px solid #499a13;border-radius:0 0 0 24px;"></div>
                    <div style="position:absolute;bottom:-3px;right:-3px;width:40px;height:40px;border-bottom:4px solid #499a13;border-right:4px solid #499a13;border-radius:0 0 24px 0;"></div>
                </div>
            </div>
        </div>
        
        <div style="padding:20px;text-align:center;background:rgba(0,0,0,0.5);color:white;font-size:13px;">
            Arahkan kamera ke QR Code. Pemindaian akan terjadi secara otomatis.
        </div>
    </div>
</template>
