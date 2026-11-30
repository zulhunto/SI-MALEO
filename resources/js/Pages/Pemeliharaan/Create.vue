<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Wrench, Box, MapPin, Info, ArrowLeft, Check } from 'lucide-vue-next';
import { useToast } from '@/Composables/useToast';

const props = defineProps({
    asetsProp: { type: Array, default: () => [] },
    ruangansProp: { type: Array, default: () => [] },
});

const { addToast } = useToast();

const form = useForm({
    sumber: 'mandiri',
    target_tipe: 'aset', // 'aset' atau 'ruangan'
    aset_id: '',
    ruangan_id: '',
    jenis_pemeliharaan: 'preventif',
    deskripsi_pekerjaan: '',
    biaya: '',
    sumber_dana: '',
    catatan_anggaran: '',
    tanggal_mulai: new Date().toISOString().split('T')[0],
});

const submit = () => {
    form.post('/pemeliharaan', {
        onSuccess: () => {
            addToast('Jadwal pemeliharaan mandiri berhasil dibuat', 'success');
        },
        onError: (errors) => {
            console.log(errors);
            addToast('Terjadi kesalahan, pastikan field wajib diisi.', 'error');
        }
    });
};
</script>

<template>
    <Head title="Jadwalkan Pemeliharaan" />
    <AuthenticatedLayout page-title="Pemeliharaan">

        <!-- Header -->
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:24px;">
            <Link href="/pemeliharaan" style="width:36px;height:36px;border-radius:10px;background:#fff;border:1.5px solid #e8ecf0;display:inline-flex;align-items:center;justify-content:center;text-decoration:none;transition:all 0.15s;"
                @mouseover="$event.currentTarget.style.background='#f8fafc'"
                @mouseleave="$event.currentTarget.style.background='#fff'">
                <ArrowLeft class="w-4 h-4 text-slate-600" />
            </Link>
            <div>
                <h2 style="font-size:20px;font-weight:800;color:#0f172a;margin-bottom:2px;">Jadwalkan Pemeliharaan / Servis Mandiri</h2>
                <p style="font-size:13px;color:#64748b;margin:0;">Catat agenda perawatan berkala atau tindakan servis mandiri untuk aset dan ruangan.</p>
            </div>
        </div>

        <form @submit.prevent="submit" class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_320px]" style="gap:24px;align-items:start;">
            
            <!-- Left Form Card -->
            <div style="background:#fff;border-radius:16px;border:1px solid #e8ecf0;box-shadow:0 2px 8px rgba(0,0,0,0.04);overflow:hidden;">
                
                <div style="padding:24px;display:flex;flex-direction:column;gap:20px;">
                    
                    <!-- Target Selection -->
                    <div>
                        <label style="display:block;font-size:13px;font-weight:700;color:#0f172a;margin-bottom:10px;">
                            Target Pemeliharaan <span style="color:#ef4444;">*</span>
                        </label>
                        
                        <div class="grid grid-cols-2 gap-3" style="margin-bottom:14px;">
                            <!-- Option 1: Aset Fisik -->
                            <div @click="form.target_tipe = 'aset'; form.ruangan_id = ''"
                                style="border-radius:12px;padding:14px;cursor:pointer;border:1.5px solid;transition:all 0.15s;display:flex;align-items:center;gap:10px;"
                                :style="form.target_tipe === 'aset' ? 'border-color:#499a13;background:#f3fbee;' : 'border-color:#e8ecf0;background:#fff;'">
                                <div style="width:34px;height:34px;border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0;"
                                    :style="form.target_tipe === 'aset' ? 'background:#e2f5d5;color:#2d600b;' : 'background:#f1f5f9;color:#64748b;'">
                                    <Box class="w-4 h-4" />
                                </div>
                                <div style="flex:1;">
                                    <p style="font-size:13px;font-weight:700;margin:0;" :style="form.target_tipe === 'aset' ? 'color:#166534;' : 'color:#0f172a;'">Aset Fisik</p>
                                    <p style="font-size:11px;color:#64748b;margin:0;">Peralatan, mesin, elektronik</p>
                                </div>
                                <div v-if="form.target_tipe === 'aset'" style="width:18px;height:18px;border-radius:50%;background:#499a13;display:flex;align-items:center;justify-content:center;">
                                    <Check class="w-3 h-3 text-white" stroke-width="3" />
                                </div>
                            </div>

                            <!-- Option 2: Fasilitas Ruangan -->
                            <div @click="form.target_tipe = 'ruangan'; form.aset_id = ''"
                                style="border-radius:12px;padding:14px;cursor:pointer;border:1.5px solid;transition:all 0.15s;display:flex;align-items:center;gap:10px;"
                                :style="form.target_tipe === 'ruangan' ? 'border-color:#499a13;background:#f3fbee;' : 'border-color:#e8ecf0;background:#fff;'">
                                <div style="width:34px;height:34px;border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0;"
                                    :style="form.target_tipe === 'ruangan' ? 'background:#e2f5d5;color:#2d600b;' : 'background:#f1f5f9;color:#64748b;'">
                                    <MapPin class="w-4 h-4" />
                                </div>
                                <div style="flex:1;">
                                    <p style="font-size:13px;font-weight:700;margin:0;" :style="form.target_tipe === 'ruangan' ? 'color:#166534;' : 'color:#0f172a;'">Fasilitas Ruangan</p>
                                    <p style="font-size:11px;color:#64748b;margin:0;">Kelas, lab, kantor, gedung</p>
                                </div>
                                <div v-if="form.target_tipe === 'ruangan'" style="width:18px;height:18px;border-radius:50%;background:#499a13;display:flex;align-items:center;justify-content:center;">
                                    <Check class="w-3 h-3 text-white" stroke-width="3" />
                                </div>
                            </div>
                        </div>

                        <!-- Dropdown Aset -->
                        <div v-if="form.target_tipe === 'aset'">
                            <label style="display:block;font-size:12px;font-weight:600;color:#475569;margin-bottom:6px;">Pilih Aset <span style="color:#ef4444;">*</span></label>
                            <select v-model="form.aset_id" :required="form.target_tipe === 'aset'" style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#334155;outline:none;background:#fff;transition:border-color 0.15s;">
                                <option value="">-- Pilih Aset yang Akan Dipelihara --</option>
                                <option v-for="a in asetsProp" :key="a.id" :value="a.id">{{ a.kode }} - {{ a.nama }} ({{ a.kondisi }})</option>
                            </select>
                            <div v-if="form.errors.aset_id" class="text-red-500 text-xs mt-1">{{ form.errors.aset_id }}</div>
                        </div>

                        <!-- Dropdown Ruangan -->
                        <div v-if="form.target_tipe === 'ruangan'">
                            <label style="display:block;font-size:12px;font-weight:600;color:#475569;margin-bottom:6px;">Pilih Ruangan <span style="color:#ef4444;">*</span></label>
                            <select v-model="form.ruangan_id" :required="form.target_tipe === 'ruangan'" style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#334155;outline:none;background:#fff;transition:border-color 0.15s;">
                                <option value="">-- Pilih Ruangan yang Akan Dipelihara --</option>
                                <option v-for="r in ruangansProp" :key="r.id" :value="r.id">{{ r.kode }} - {{ r.nama }} ({{ r.kondisi }})</option>
                            </select>
                            <div v-if="form.errors.ruangan_id" class="text-red-500 text-xs mt-1">{{ form.errors.ruangan_id }}</div>
                        </div>
                    </div>

                    <!-- Jenis Pemeliharaan & Tanggal Mulai -->
                    <div class="grid grid-cols-1 md:grid-cols-2" style="gap:16px;">
                        <div>
                            <label style="display:block;font-size:13px;font-weight:600;color:#374151;margin-bottom:6px;">Jenis Pemeliharaan <span style="color:#ef4444;">*</span></label>
                            <select v-model="form.jenis_pemeliharaan" required style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#334155;outline:none;background:#fff;transition:border-color 0.15s;">
                                <option value="preventif">Preventif (Perawatan Rutin / Terjadwal)</option>
                                <option value="korektif">Korektif (Tindakan Perbaikan Kerusakan)</option>
                            </select>
                        </div>
                        <div>
                            <label style="display:block;font-size:13px;font-weight:600;color:#374151;margin-bottom:6px;">Tanggal Mulai <span style="color:#ef4444;">*</span></label>
                            <input v-model="form.tanggal_mulai" required type="date" style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#334155;outline:none;box-sizing:border-box;transition:border-color 0.15s;" />
                        </div>
                    </div>

                    <!-- Deskripsi Pekerjaan -->
                    <div>
                        <label style="display:block;font-size:13px;font-weight:600;color:#374151;margin-bottom:6px;">Deskripsi Pekerjaan <span style="color:#ef4444;">*</span></label>
                        <textarea v-model="form.deskripsi_pekerjaan" required rows="3" placeholder="Sebutkan detail perbaikan atau perawatan yang akan dilakukan..." style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#334155;outline:none;resize:vertical;font-family:inherit;box-sizing:border-box;transition:border-color 0.15s;"></textarea>
                    </div>

                    <!-- Informasi Anggaran -->
                    <div style="background:#f8fafc;padding:20px;border-radius:12px;display:flex;flex-direction:column;gap:16px;border:1px solid #e2e8f0;">
                        <h4 style="font-size:14px;font-weight:700;color:#0f172a;margin:0;">Informasi Anggaran</h4>
                        <div class="grid grid-cols-1 md:grid-cols-2" style="gap:16px;">
                            <div>
                                <label style="display:block;font-size:13px;font-weight:600;color:#475569;margin-bottom:6px;">Estimasi Biaya (Rp)</label>
                                <input v-model="form.biaya" type="number" min="0" placeholder="0" style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #cbd5e1;font-size:13px;color:#334155;outline:none;box-sizing:border-box;background:#fff;" />
                            </div>
                            <div>
                                <label style="display:block;font-size:13px;font-weight:600;color:#475569;margin-bottom:6px;">Sumber Dana</label>
                                <select v-model="form.sumber_dana" style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #cbd5e1;font-size:13px;color:#334155;outline:none;background:#fff;">
                                    <option value="">-- Pilih Sumber Dana --</option>
                                    <option value="BOS">BOS (Bantuan Operasional Sekolah)</option>
                                    <option value="APBN">APBN</option>
                                    <option value="APBD">APBD</option>
                                    <option value="Lainnya">Lainnya...</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label style="display:block;font-size:13px;font-weight:600;color:#475569;margin-bottom:6px;">Catatan Anggaran</label>
                            <input v-model="form.catatan_anggaran" type="text" placeholder="Detail mata anggaran, invoice, atau kuitansi referensi..." style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #cbd5e1;font-size:13px;color:#334155;outline:none;box-sizing:border-box;background:#fff;" />
                        </div>
                    </div>

                </div>

                <!-- Footer Buttons -->
                <div style="padding:16px 24px;border-top:1px solid #f1f5f9;display:flex;justify-content:flex-end;gap:10px;background:#f8fafc;">
                    <Link href="/pemeliharaan" style="padding:10px 20px;border-radius:10px;border:1.5px solid #e8ecf0;background:#fff;font-size:13px;font-weight:600;color:#475569;text-decoration:none;transition:background 0.15s;"
                        @mouseover="$event.currentTarget.style.background='#f1f5f9'"
                        @mouseleave="$event.currentTarget.style.background='#fff'">Batal</Link>
                    <button type="submit" :disabled="form.processing" style="padding:10px 24px;border-radius:10px;background:#499a13;color:#fff;font-size:13px;font-weight:700;border:none;cursor:pointer;box-shadow:0 4px 12px rgba(73,154,19,0.25);transition:background 0.15s;"
                        @mouseover="$event.currentTarget.style.background='#2d600b'"
                        @mouseleave="$event.currentTarget.style.background='#499a13'">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Jadwal' }}
                    </button>
                </div>
            </div>

            <!-- Right Guidance Panel -->
            <div style="display:flex;flex-direction:column;gap:16px;">
                <div style="background:#fff;border-radius:14px;border:1px solid #e8ecf0;padding:20px;box-shadow:0 1px 3px rgba(15,23,42,0.04);">
                    <div style="display:flex;align-items:center;gap:8px;margin-bottom:12px;">
                        <Wrench class="w-4 h-4 text-emerald-600" />
                        <h3 style="font-size:14px;font-weight:700;color:#0f172a;margin:0;">Panduan Pemeliharaan Mandiri</h3>
                    </div>
                    <ul style="font-size:12px;color:#64748b;line-height:1.6;padding-left:16px;margin:0;display:flex;flex-direction:column;gap:10px;">
                        <li>Gunakan form ini untuk merencanakan <strong>jadwal berkala</strong> atau servis mandiri sarana dan prasarana.</li>
                        <li>Pilih <strong>Aset Fisik</strong> untuk pemeliharaan unit/perangkat, atau <strong>Fasilitas Ruangan</strong> untuk perbaikan area gedung.</li>
                        <li>Untuk penanganan <strong>laporan kerusakan masuk</strong> dari pengguna, lakukan langsung melalui menu <span style="color:#0f172a;font-weight:600;">Laporan Masuk</span>.</li>
                        <li>Pastikan mencatat sumber dana dan estimasi biaya untuk integrasi laporan anggaran.</li>
                    </ul>
                </div>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
