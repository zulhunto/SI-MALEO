<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save, Wrench } from 'lucide-vue-next';
import { useToast } from '@/Composables/useToast';

const props = defineProps({
    pemeliharaan: { type: Object, required: true },
    asetsProp: { type: Array, default: () => [] },
    ruangansProp: { type: Array, default: () => [] },
});

const { addToast } = useToast();

const form = useForm({
    target_tipe: props.pemeliharaan.target_tipe || 'aset',
    aset_id: props.pemeliharaan.aset_id || '',
    ruangan_id: props.pemeliharaan.ruangan_id || '',
    jenis_pemeliharaan: props.pemeliharaan.jenis_pemeliharaan || 'preventif',
    deskripsi_pekerjaan: props.pemeliharaan.deskripsi_pekerjaan || '',
    biaya: props.pemeliharaan.biaya || 0,
    sumber_dana: props.pemeliharaan.sumber_dana || 'BOS',
    catatan_anggaran: props.pemeliharaan.catatan_anggaran || '',
    tanggal_mulai: props.pemeliharaan.tanggal_mulai || new Date().toISOString().split('T')[0],
    status: props.pemeliharaan.status || 'dijadwalkan',
    hasil_pemeliharaan: props.pemeliharaan.hasil_pemeliharaan || '',
    kondisi_setelah: props.pemeliharaan.kondisi_setelah || 'baik',
});

const submit = () => {
    form.put(`/pemeliharaan/${props.pemeliharaan.id}`, {
        onSuccess: () => {
            addToast('Data pemeliharaan berhasil diperbarui', 'success');
        },
        onError: () => {
            addToast('Gagal memperbarui data. Periksa kembali form isian.', 'error');
        }
    });
};
</script>

<template>
    <Head :title="`Edit Pemeliharaan - ${pemeliharaan.kode_pemeliharaan}`" />
    <AuthenticatedLayout page-title="Edit Pemeliharaan">
        <!-- Header -->
        <div class="flex items-center gap-3 mb-6">
            <Link :href="`/pemeliharaan/${pemeliharaan.id}`" class="w-9 h-9 rounded-xl bg-white border border-slate-200 flex items-center justify-center text-slate-600 hover:bg-slate-50 transition shadow-sm">
                <ArrowLeft class="w-4 h-4" />
            </Link>
            <div>
                <h2 class="text-xl font-bold text-slate-900">Perbarui Tindak Lanjut Pemeliharaan</h2>
                <p class="text-xs text-slate-500 mt-0.5">Kode: {{ pemeliharaan.kode_pemeliharaan }} &bull; Perbarui progres, biaya, dan hasil perbaikan.</p>
            </div>
        </div>

        <form @submit.prevent="submit" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left 2 Cols: Form Input -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Status & Hasil Card -->
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center gap-2">
                        <Wrench class="w-4 h-4 text-emerald-600" />
                        Status &amp; Hasil Penanganan
                    </h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Status Penanganan <span class="text-rose-500">*</span></label>
                            <select v-model="form.status" class="w-full text-xs rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="dijadwalkan">Dijadwalkan</option>
                                <option value="berlangsung">Sedang Berlangsung</option>
                                <option value="selesai">Selesai Ditangani</option>
                                <option value="dibatalkan">Dibatalkan</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kondisi Setelah Perbaikan</label>
                            <select v-model="form.kondisi_setelah" class="w-full text-xs rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="baik">Baik / Normal</option>
                                <option value="rusak_ringan">Masih Rusak Ringan</option>
                                <option value="rusak_berat">Rusak Berat / Afkir</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Catatan Hasil Pemeliharaan</label>
                        <textarea v-model="form.hasil_pemeliharaan" rows="3"
                            placeholder="Tuliskan komponen yang diganti, tindakan servis, atau keterangan teknisi..."
                            class="w-full text-xs rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                    </div>
                </div>

                <!-- Detail Pekerjaan Card -->
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Deskripsi Pekerjaan</h3>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Deskripsi Rencana / Kerusakan <span class="text-rose-500">*</span></label>
                        <textarea v-model="form.deskripsi_pekerjaan" rows="4"
                            class="w-full text-xs rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500" required></textarea>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tanggal Mulai</label>
                            <input type="date" v-model="form.tanggal_mulai" class="w-full text-xs rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500" required />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jenis Pemeliharaan</label>
                            <select v-model="form.jenis_pemeliharaan" class="w-full text-xs rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="preventif">Preventif (Rutin)</option>
                                <option value="korektif">Korektif (Perbaikan Kerusakan)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Target</label>
                            <input type="text" :value="form.target_tipe === 'ruangan' ? 'Gedung / Ruangan' : 'Aset / Barang'" disabled class="w-full text-xs rounded-xl bg-slate-100 border-slate-200 text-slate-500" />
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Col: Finansial & Action -->
            <div class="space-y-6">
                <!-- Finansial Card -->
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
                    <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Anggaran &amp; Biaya</h3>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Biaya Perbaikan (Rp)</label>
                        <input type="number" v-model="form.biaya" min="0" class="w-full text-xs rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Sumber Dana</label>
                        <select v-model="form.sumber_dana" class="w-full text-xs rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="BOS">BOS</option>
                            <option value="APBN">APBN</option>
                            <option value="APBD">APBD</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Catatan Anggaran</label>
                        <input type="text" v-model="form.catatan_anggaran" placeholder="Contoh: Pembelian suku cadang..." class="w-full text-xs rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500" />
                    </div>
                </div>

                <!-- Submit Button Card -->
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-3">
                    <button type="submit" :disabled="form.processing"
                        class="w-full py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition flex items-center justify-center gap-2 shadow-sm disabled:opacity-50">
                        <Save class="w-4 h-4" />
                        Simpan Perubahan
                    </button>
                    <Link :href="`/pemeliharaan/${pemeliharaan.id}`"
                        class="w-full py-2.5 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition flex items-center justify-center text-center">
                        Batal
                    </Link>
                </div>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
