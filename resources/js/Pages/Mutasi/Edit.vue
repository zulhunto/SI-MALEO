<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ArrowLeft, Save, Box, Building2, User, Calendar, Info, Layers } from 'lucide-vue-next';

const props = defineProps({
    mutasi: { type: Object, required: true },
    ruangans: { type: Array, default: () => [] },
    programKeahlians: { type: Array, default: () => [] },
    gurus: { type: Array, default: () => [] },
});

const form = useForm({
    ke_ruangan_id: props.mutasi.ke_ruangan_id || '',
    ke_program_keahlian_id: props.mutasi.ke_program_keahlian_id || '',
    penanggung_jawab_baru: props.mutasi.penanggung_jawab_baru || '',
    tanggal_mutasi: props.mutasi.tanggal_mutasi || '',
    alasan: props.mutasi.alasan || '',
});

function submit() {
    form.put(`/mutasi/${props.mutasi.id}`);
}
</script>

<template>
    <Head :title="`Edit Mutasi - ${mutasi.kode_mutasi}`" />
    <AuthenticatedLayout page-title="Edit Mutasi Aset">

        <!-- Header -->
        <div class="flex items-center justify-between mb-6 flex-wrap gap-4">
            <div class="flex items-center gap-3">
                <Link href="/mutasi" 
                    class="w-10 h-10 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1f293d] flex items-center justify-center text-slate-600 dark:text-slate-300 no-underline transition-colors shadow-sm shrink-0"
                    title="Kembali ke Daftar Mutasi">
                    <ArrowLeft class="w-4 h-4" />
                </Link>
                <div>
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <h2 class="text-xl font-extrabold text-slate-900 dark:text-slate-100 m-0">
                            Edit Mutasi Aset
                        </h2>
                        <span class="font-mono text-xs font-bold text-blue-600 dark:text-blue-400 bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800/50 px-2.5 py-0.5 rounded-md">
                            {{ mutasi.kode_mutasi }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 mb-0">
                        Sesuaikan data ruangan tujuan, penanggung jawab baru, atau alasan pemindahan.
                    </p>
                </div>
            </div>
        </div>

        <div class="max-w-4xl">
            <!-- Ringkasan Aset yang Dimutasi (Read-only) -->
            <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] p-5 shadow-sm mb-6 transition-colors">
                <div class="flex items-center justify-between pb-3 mb-3 border-b border-slate-100 dark:border-[#1f293d] flex-wrap gap-2">
                    <span class="text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider flex items-center gap-1.5">
                        <Box class="w-4 h-4 text-[#499a13]" />
                        Aset yang Dimutasi
                    </span>
                    <span class="text-xs text-slate-400 dark:text-slate-500">
                        Aset tidak dapat diubah (hanya parameter mutasi)
                    </span>
                </div>

                <!-- Tampilan Multi Aset (Jika > 1 Unit) -->
                <div v-if="mutasi.items && mutasi.items.length > 1" class="space-y-3">
                    <div class="flex items-center justify-between text-xs text-slate-600 dark:text-slate-300">
                        <span class="font-semibold">
                            Total Aset dalam Transaksi: <strong class="text-emerald-600 dark:text-emerald-400">{{ mutasi.total_items }} Unit</strong>
                        </span>
                        <span>Ruangan Asal: <strong>{{ mutasi.dari_ruangan_nama }}</strong></span>
                    </div>

                    <div class="max-h-56 overflow-y-auto border border-slate-100 dark:border-[#1f293d] rounded-xl divide-y divide-slate-100 dark:divide-[#1f293d]">
                        <div v-for="(item, idx) in mutasi.items" :key="item.id || idx"
                            class="p-2.5 flex items-center justify-between text-xs hover:bg-slate-50/60 dark:hover:bg-[#162032]/40 transition-colors">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="text-[11px] font-bold text-slate-400 w-5 text-center">{{ idx + 1 }}.</span>
                                <div class="min-w-0">
                                    <div class="font-bold text-slate-800 dark:text-slate-200 truncate">{{ item.nama_aset }}</div>
                                    <div class="text-[11px] text-slate-400 truncate">{{ item.merek_tipe }}</div>
                                </div>
                            </div>
                            <div class="flex items-center gap-3 shrink-0">
                                <span class="font-mono text-[11px] text-blue-600 dark:text-blue-400 bg-blue-50 dark:bg-blue-950/40 px-2 py-0.5 rounded border border-blue-200 dark:border-blue-800/40">
                                    {{ item.kode_aset }}
                                </span>
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400">
                                    {{ item.kondisi_barang || 'Baik' }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tampilan Single Aset -->
                <div v-else-if="mutasi.aset" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 text-xs">
                    <div>
                        <span class="text-slate-400 dark:text-slate-500 block">Nama Aset</span>
                        <p class="text-sm font-bold text-slate-800 dark:text-slate-200 m-0 mt-0.5 truncate">
                            {{ mutasi.aset.nama_aset }}
                        </p>
                    </div>

                    <div>
                        <span class="text-slate-400 dark:text-slate-500 block">Kode Aset</span>
                        <span class="font-mono text-xs font-semibold text-slate-700 dark:text-slate-300 block mt-0.5">
                            {{ mutasi.aset.kode_aset }}
                        </span>
                    </div>

                    <div>
                        <span class="text-slate-400 dark:text-slate-500 block">Ruangan Asal</span>
                        <p class="font-semibold text-slate-700 dark:text-slate-300 m-0 mt-0.5 truncate">
                            {{ mutasi.dari_ruangan_nama }}
                        </p>
                    </div>

                    <div>
                        <span class="text-slate-400 dark:text-slate-500 block">PJ Sebelumnya</span>
                        <p class="font-semibold text-slate-700 dark:text-slate-300 m-0 mt-0.5 truncate">
                            {{ mutasi.penanggung_jawab_sebelumnya || '-' }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Form Perubahan Mutasi -->
            <form @submit.prevent="submit" class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] p-6 shadow-sm space-y-5 transition-colors">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <!-- Ruangan Tujuan -->
                    <div>
                        <label class="block text-[13px] font-bold text-slate-700 dark:text-slate-300 mb-2">
                            Ruangan Tujuan <span class="text-rose-500">*</span>
                        </label>
                        <SearchableSelect
                            v-model="form.ke_ruangan_id"
                            :options="ruangans"
                            label-key="nama_ruangan"
                            value-key="id"
                            placeholder="Pilih atau cari ruangan tujuan..."
                            search-placeholder="Ketik nama ruangan..."
                            :error="form.errors.ke_ruangan_id"
                        />
                        <p v-if="form.errors.ke_ruangan_id" class="text-xs text-rose-500 mt-1">
                            {{ form.errors.ke_ruangan_id }}
                        </p>
                    </div>

                    <!-- Program Keahlian Tujuan -->
                    <div>
                        <label class="block text-[13px] font-bold text-slate-700 dark:text-slate-300 mb-2">
                            Program Keahlian Tujuan (Opsional)
                        </label>
                        <SearchableSelect
                            v-model="form.ke_program_keahlian_id"
                            :options="programKeahlians"
                            label-key="nama"
                            value-key="id"
                            placeholder="Pilih program keahlian tujuan..."
                            search-placeholder="Ketik nama program..."
                        />
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <!-- Penanggung Jawab Baru -->
                    <div>
                        <label class="block text-[13px] font-bold text-slate-700 dark:text-slate-300 mb-2">
                            Penanggung Jawab Baru <span class="text-rose-500">*</span>
                        </label>
                        <SearchableSelect
                            v-model="form.penanggung_jawab_baru"
                            :options="gurus"
                            label-key="nama"
                            value-key="nama"
                            placeholder="Pilih atau cari dari data guru..."
                            search-placeholder="Ketik nama guru PJ baru..."
                            :allow-custom="true"
                            :error="form.errors.penanggung_jawab_baru"
                        />
                        <p v-if="form.errors.penanggung_jawab_baru" class="text-xs text-rose-500 mt-1">
                            {{ form.errors.penanggung_jawab_baru }}
                        </p>
                    </div>

                    <!-- Tanggal Mutasi -->
                    <div>
                        <label class="block text-[13px] font-bold text-slate-700 dark:text-slate-300 mb-2">
                            Tanggal Mutasi <span class="text-rose-500">*</span>
                        </label>
                        <input v-model="form.tanggal_mutasi" type="date"
                            class="w-full py-2.5 px-3.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-[13px] text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13] dark:focus:border-[#499a13] transition-colors" />
                        <p v-if="form.errors.tanggal_mutasi" class="text-xs text-rose-500 mt-1">
                            {{ form.errors.tanggal_mutasi }}
                        </p>
                    </div>
                </div>

                <!-- Alasan Perpindahan -->
                <div>
                    <label class="block text-[13px] font-bold text-slate-700 dark:text-slate-300 mb-2">
                        Alasan Perpindahan <span class="text-rose-500">*</span>
                    </label>
                    <textarea v-model="form.alasan" rows="3"
                        placeholder="Contoh: Kebutuhan praktikum di Lab Multimedia baru, pemenuhan kuota komputer..."
                        class="w-full py-2.5 px-3.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-[13px] text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13] dark:focus:border-[#499a13] transition-colors"></textarea>
                    <p v-if="form.errors.alasan" class="text-xs text-rose-500 mt-1">
                        {{ form.errors.alasan }}
                    </p>
                </div>

                <!-- Tombol Aksi Form -->
                <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100 dark:border-[#1f293d]">
                    <Link href="/mutasi"
                        class="px-5 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1e293b] text-slate-700 dark:text-slate-300 text-[13px] font-bold transition-colors no-underline">
                        Batal
                    </Link>
                    <button type="submit" :disabled="form.processing"
                        class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-[#499a13] hover:bg-[#3d8210] disabled:opacity-50 text-white text-[13px] font-bold shadow-md shadow-emerald-900/10 transition-colors cursor-pointer">
                        <Save class="w-4 h-4" />
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
                    </button>
                </div>

            </form>
        </div>

    </AuthenticatedLayout>
</template>
