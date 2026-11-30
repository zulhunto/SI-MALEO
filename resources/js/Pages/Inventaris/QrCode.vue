<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed, watch, onMounted } from 'vue';
import QRCode from 'qrcode';

const props = defineProps({
    assetsProp: {
        type: Array,
        default: () => []
    }
});

const allAssets = computed(() => props.assetsProp);
const selectedIds = ref(props.assetsProp.slice(0, 3).map(a => a.id));
const labelSize = ref('medium');
const showBorder = ref(true);

const selectedAssets = computed(() => allAssets.value.filter(a => selectedIds.value.includes(a.id)));

const qrMap = ref({});

const generateQr = async (asset) => {
    if (!asset || qrMap.value[asset.id]) return;
    const val = asset.qr_code || asset.kode || String(asset.id);
    try {
        qrMap.value[asset.id] = await QRCode.toDataURL(val, {
            width: 300,
            margin: 1,
            color: {
                dark: '#000000',
                light: '#ffffff'
            }
        });
    } catch (e) {
        console.error('Error generating QR code for asset:', asset.id, e);
    }
};

watch(selectedAssets, (assets) => {
    assets.forEach(generateQr);
}, { immediate: true });

onMounted(() => {
    selectedAssets.value.forEach(generateQr);
});

function toggleAsset(id) {
    const idx = selectedIds.value.indexOf(id);
    if (idx === -1) selectedIds.value.push(id);
    else selectedIds.value.splice(idx, 1);
}

function selectAll() { selectedIds.value = allAssets.value.map(a => a.id); }
function clearAll() { selectedIds.value = []; }

function printLabels() { window.print(); }

const sizeMap = {
    small: { size: '80px', font: '7px', subFont: '6px', qrSize: '50px' },
    medium: { size: '110px', font: '9px', subFont: '7px', qrSize: '70px' },
    large: { size: '150px', font: '11px', subFont: '9px', qrSize: '96px' },
};
</script>

<template>
    <Head title="Cetak Label QR Code" />
    <AuthenticatedLayout page-title="Cetak Label QR Code">

        <!-- Header & Tombol Kembali (hidden when printing) -->
        <div class="no-print" style="display:flex;align-items:center;gap:12px;margin-bottom:20px;">
            <Link href="/inventaris" style="width:36px;height:36px;border-radius:10px;background:#fff;border:1.5px solid #e8ecf0;display:inline-flex;align-items:center;justify-content:center;text-decoration:none;transition:all 0.2s;" title="Kembali ke Inventaris">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="#475569" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            </Link>
            <div>
                <h2 style="font-size:20px;font-weight:800;color:#0f172a;margin-bottom:2px;">Cetak Label QR Code</h2>
                <p style="font-size:13px;color:#64748b;margin:0;">Generate dan cetak label barcode/QR untuk inventaris aset</p>
            </div>
        </div>

        <div class="no-print" style="display:grid;grid-template-columns:280px 1fr;gap:20px;align-items:start;">

            <!-- Left: Controls -->
            <div style="display:flex;flex-direction:column;gap:14px;position:sticky;top:80px;">
                <!-- Select Assets -->
                <div style="background:#F9FAFB;border-radius:14px;border:1px solid #E5E7EB;padding:18px;">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
                        <h4 style="font-size:13px;font-weight:700;color:#1F2937;margin:0;">Pilih Aset</h4>
                        <div style="display:flex;gap:8px;">
                            <button @click="selectAll" style="font-size:11px;font-weight:600;color:#374151;background:none;border:none;cursor:pointer;padding:0;">Semua</button>
                            <span style="color:#E5E7EB;">|</span>
                            <button @click="clearAll" style="font-size:11px;font-weight:600;color:#6B7280;background:none;border:none;cursor:pointer;padding:0;">Hapus</button>
                        </div>
                    </div>
                    <div v-if="allAssets.length > 0" style="display:flex;flex-direction:column;gap:6px;max-height:220px;overflow-y:auto;">
                        <label v-for="asset in allAssets" :key="asset.id"
                            style="display:flex;align-items:center;gap:10px;padding:8px 10px;border-radius:8px;cursor:pointer;transition:background 0.1s;border:1.5px solid;"
                            :style="selectedIds.includes(asset.id) ? 'background:#F3F4F6;border-color:#D1D5DB;' : 'background:#FFFFFF;border-color:transparent;'"
                            @click="toggleAsset(asset.id)">
                            <input type="checkbox" :checked="selectedIds.includes(asset.id)" style="accent-color:#374151;width:14px;height:14px;" @click.stop />
                            <div style="flex:1;min-width:0;">
                                <p style="font-size:11px;font-weight:700;color:#374151;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ asset.nama }}</p>
                                <p style="font-size:10px;font-family:monospace;color:#6B7280;">{{ asset.kode }}</p>
                            </div>
                        </label>
                    </div>
                    <div v-else style="padding:16px 8px;text-align:center;font-size:12px;color:#9ca3af;">
                        Belum ada aset terdaftar
                    </div>
                    <div style="margin-top:10px;padding-top:10px;border-top:1px solid #E5E7EB;font-size:11px;color:#6B7280;text-align:center;">
                        <strong style="color:#1F2937;">{{ selectedIds.length }}</strong> aset dipilih
                    </div>
                </div>

                <!-- Label Options -->
                <div style="background:#F9FAFB;border-radius:14px;border:1px solid #E5E7EB;padding:18px;">
                    <h4 style="font-size:13px;font-weight:700;color:#1F2937;margin:0 0 12px;">Pengaturan Label</h4>
                    <div style="margin-bottom:12px;">
                        <label style="font-size:12px;font-weight:600;color:#374151;display:block;margin-bottom:8px;">Ukuran Label</label>
                        <div style="display:flex;gap:6px;">
                            <button v-for="s in [{id:'small',label:'Kecil'},{id:'medium',label:'Sedang'},{id:'large',label:'Besar'}]" :key="s.id"
                                @click="labelSize=s.id"
                                style="flex:1;padding:6px 8px;border-radius:8px;border:1.5px solid;font-size:11px;font-weight:600;cursor:pointer;"
                                :style="labelSize===s.id?'border-color:#374151;color:#1F2937;background:#F3F4F6;':'border-color:#E5E7EB;color:#6B7280;background:#FFFFFF;'">
                                {{ s.label }}
                            </button>
                        </div>
                    </div>
                    <div style="display:flex;align-items:center;justify-content:space-between;">
                        <label style="font-size:12px;font-weight:600;color:#374151;">Tampilkan Border</label>
                        <button @click="showBorder=!showBorder"
                            style="width:40px;height:22px;border-radius:11px;border:none;cursor:pointer;transition:all 0.2s;position:relative;flex-shrink:0;"
                            :style="showBorder?'background:#374151;':'background:#E5E7EB;'">
                            <span style="position:absolute;top:3px;width:16px;height:16px;border-radius:50%;background:#fff;transition:all 0.2s;" :style="showBorder?'left:21px;':'left:3px;'"></span>
                        </button>
                    </div>
                </div>

                <!-- Print Button -->
                <button @click="printLabels" :disabled="selectedIds.length===0"
                    style="width:100%;padding:13px;border-radius:12px;border:none;background:#374151;font-size:14px;font-weight:700;color:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:8px;transition:background 0.15s;"
                    :style="selectedIds.length===0?'opacity:0.5;cursor:not-allowed;':''"
                    @mouseover="selectedIds.length && ($event.currentTarget.style.background='#1F2937')"
                    @mouseleave="$event.currentTarget.style.background='#374151'">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    Cetak {{ selectedIds.length }} Label
                </button>
            </div>

            <!-- Right: Preview -->
            <div>
                <div style="background:#F9FAFB;border-radius:16px;border:1px solid #E5E7EB;padding:20px;">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;">
                        <h4 style="font-size:14px;font-weight:700;color:#1F2937;margin:0;">Preview Label</h4>
                        <span style="font-size:11px;color:#6B7280;background:#F3F4F6;border:1px solid #E5E7EB;padding:3px 10px;border-radius:6px;">Ukuran: {{ labelSize }}</span>
                    </div>

                    <!-- QR Label Grid - akan dicetak -->
                    <div id="print-area" style="display:flex;flex-wrap:wrap;gap:12px;padding:8px;">
                        <div v-if="selectedAssets.length === 0" style="width:100%;text-align:center;padding:40px;color:#6B7280;">
                            <p style="font-size:14px;font-weight:600;">Pilih aset untuk melihat preview</p>
                        </div>
                        <div v-for="asset in selectedAssets" :key="asset.id"
                            style="display:flex;flex-direction:column;align-items:center;justify-content:center;padding:8px;background:#FFFFFF;font-family:sans-serif;transition:all 0.2s;"
                            :style="`width:${sizeMap[labelSize].size};min-height:${sizeMap[labelSize].size};border-radius:8px;${showBorder?'border:1.5px solid #E5E7EB;':''}`">

                            <!-- QR Code Real Image -->
                            <div style="background:#FFFFFF;border:1px solid #E5E7EB;border-radius:6px;margin-bottom:5px;padding:3px;display:flex;align-items:center;justify-content:center;" :style="`width:${sizeMap[labelSize].qrSize};height:${sizeMap[labelSize].qrSize};`">
                                <img v-if="qrMap[asset.id]" :src="qrMap[asset.id]" :alt="`QR ${asset.kode}`" style="width:100%;height:100%;object-fit:contain;" />
                                <div v-else style="font-size:9px;color:#9ca3af;">...</div>
                            </div>

                            <!-- Label Text -->
                            <p style="font-weight:800;color:#1F2937;text-align:center;word-break:break-word;line-height:1.2;margin-bottom:2px;" :style="`font-size:${sizeMap[labelSize].font};`">{{ asset.nama }}</p>
                            <p style="font-family:monospace;font-weight:700;color:#374151;text-align:center;" :style="`font-size:${sizeMap[labelSize].subFont};`">{{ asset.qr_code || asset.kode }}</p>
                            <p style="color:#6B7280;text-align:center;" :style="`font-size:${sizeMap[labelSize].subFont};`">SMKN 1 GTL</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Print Styles & Print Area (only this is printed) -->
        <style>
        @media print {
            body * { visibility: hidden; }
            #print-area, #print-area * { visibility: visible; }
            #print-area {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                padding: 10mm;
                box-sizing: border-box;
            }
            .no-print { display: none !important; }
        }
        </style>
    </AuthenticatedLayout>
</template> 