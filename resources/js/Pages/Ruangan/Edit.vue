<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useToast } from '@/Composables/useToast';
import { 
    ArrowLeft, 
    Save, 
    Building2, 
    Users, 
    Layers, 
    Info 
} from 'lucide-vue-next';

const { addToast } = useToast();

const props = defineProps({
    id: [String, Number],
    ruanganProp: {
        type: Object,
        required: true,
    },
    programKeahliansProp: {
        type: Array,
        default: () => [],
    },
    gurusProp: {
        type: Array,
        default: () => [],
    },
});

function strContains(str, substr) {
    return str ? str.includes(substr) : false;
}

const form = useForm({
    nama: props.ruanganProp.nama_ruangan || '',
    kode: props.ruanganProp.kode_ruangan || '',
    jenis_ruangan: strContains(props.ruanganProp.kode_ruangan, '-LAB-') ? 'Lab' : 
                   strContains(props.ruanganProp.kode_ruangan, '-KEL-') ? 'Kelas' :
                   strContains(props.ruanganProp.kode_ruangan, '-BEN-') ? 'Bengkel' : 'Umum',
    program_keahlian_id: props.ruanganProp.program_keahlian_id || '',
    guru_id: props.ruanganProp.guru_id || '',
    kapasitas: props.ruanganProp.kapasitas || '',
    lantai: props.ruanganProp.lantai || 'Lantai 1',
    fasilitas: [],
});

const lantaiList = ['Lantai 1', 'Lantai 2'];

const belongsToProgramKeahlian = computed(() => {
    const jenis = form.jenis_ruangan;
    return jenis === 'Kelas' || jenis === 'Lab' || jenis === 'Bengkel';
});

function submit() {
    form.put(`/ruangan/${props.id}`, {
        onError: (errors) => {
            const firstErr = Object.values(errors)[0] || 'Gagal memperbarui data ruangan.';
            addToast(firstErr, 'error');
        }
    });
}
</script>

<template>
    <Head :title="`Edit Ruangan - ${ruanganProp.nama_ruangan}`" />
    <AuthenticatedLayout page-title="Edit Ruangan">

        <div class="max-w-4xl mx-auto space-y-6">

            <!-- Header Navigasi -->
            <div class="flex items-center gap-3">
                <Link href="/ruangan" 
                    class="w-9 h-9 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1f293d] flex items-center justify-center text-slate-600 dark:text-slate-300 no-underline transition-colors shadow-2xs shrink-0 cursor-pointer"
                    title="Kembali ke Daftar Ruangan">
                    <ArrowLeft class="w-4 h-4" />
                </Link>
                <div>
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <h2 class="text-lg sm:text-xl font-extrabold text-slate-900 dark:text-slate-100 m-0">
                            Edit Ruangan
                        </h2>
                        <span class="font-mono text-xs font-bold text-blue-600 dark:text-blue-400 bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800/50 px-2.5 py-0.5 rounded-md">
                            {{ ruanganProp.kode_ruangan }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 mb-0">
                        Perbarui informasi ruangan {{ ruanganProp.nama_ruangan }} pada sistem SI MALEO
                    </p>
                </div>
            </div>

            <!-- Form Card (Clean, Single-Column) -->
            <form @submit.prevent="submit" class="space-y-6">
                
                <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] p-6 sm:p-7 shadow-xs space-y-6 transition-colors">
                    
                    <!-- Section Header -->
                    <div class="flex items-center gap-3 pb-4 border-b border-slate-100 dark:border-[#1f293d]">
                        <div class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-100 dark:border-emerald-800/40 flex items-center justify-center text-[#499a13] shrink-0">
                            <Building2 class="w-4 h-4" />
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200 m-0">Detail Ruangan</h3>
                            <p class="text-xs text-slate-400 dark:text-slate-500 m-0">Sesuaikan identitas nama, kapasitas, dan penanggung jawab ruangan</p>
                        </div>
                    </div>

                    <!-- Grid Form Fields -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        
                        <!-- Nama Ruangan -->
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-2">
                                Nama Ruangan <span class="text-rose-500">*</span>
                            </label>
                            <input v-model="form.nama" type="text" required
                                class="w-full py-2.5 px-3.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13] dark:focus:border-[#499a13] focus:ring-1 focus:ring-[#499a13] transition-colors"
                                :class="{'border-rose-400 dark:border-rose-500': form.errors.nama}" />
                            <p v-if="form.errors.nama" class="text-xs text-rose-500 mt-1.5">{{ form.errors.nama }}</p>
                        </div>

                        <!-- Kode Ruangan (Read-Only) -->
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-2">
                                Kode Ruangan
                            </label>
                            <input :value="form.kode" type="text" readonly
                                class="w-full py-2.5 px-3.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-slate-50 dark:bg-[#162032]/60 text-xs text-slate-500 dark:text-slate-400 font-mono outline-none cursor-not-allowed select-none" />
                        </div>

                        <!-- Jenis Ruangan -->
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-2">
                                Jenis Ruangan <span class="text-rose-500">*</span>
                            </label>
                            <select v-model="form.jenis_ruangan" required
                                class="w-full py-2.5 px-3.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13] dark:focus:border-[#499a13] focus:ring-1 focus:ring-[#499a13] transition-colors cursor-pointer">
                                <option value="Kelas">Kelas</option>
                                <option value="Lab">Lab (Laboratorium)</option>
                                <option value="Bengkel">Bengkel / Ruang Praktek</option>
                                <option value="Umum">Umum / Kantor / Lainnya</option>
                            </select>
                        </div>

                        <!-- Kapasitas (orang) -->
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-2">
                                Kapasitas <span class="text-slate-400 font-normal">(Orang)</span>
                            </label>
                            <input v-model.number="form.kapasitas" type="number" min="1" placeholder="Contoh: 36"
                                class="w-full py-2.5 px-3.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13] dark:focus:border-[#499a13] focus:ring-1 focus:ring-[#499a13] transition-colors" />
                        </div>

                        <!-- Program Keahlian Naungan -->
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-2">
                                Program Keahlian Naungan
                            </label>
                            <SearchableSelect
                                v-model="form.program_keahlian_id"
                                :options="programKeahliansProp"
                                label-key="nama_program_keahlian"
                                value-key="id"
                                placeholder="Pilih program keahlian atau umum..."
                                search-placeholder="Ketik untuk mencari program..."
                                :error="form.errors.program_keahlian_id"
                            />
                        </div>

                        <!-- Penanggung Jawab (Guru) -->
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-2">
                                Penanggung Jawab (Guru)
                            </label>
                            <SearchableSelect
                                v-model="form.guru_id"
                                :options="gurusProp"
                                label-key="nama"
                                value-key="id"
                                placeholder="Pilih penanggung jawab..."
                                search-placeholder="Ketik nama guru..."
                                :error="form.errors.guru_id"
                            />
                        </div>

                        <!-- Lantai / Lokasi -->
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-2">
                                Lantai / Lokasi
                            </label>
                            <select v-model="form.lantai"
                                class="w-full py-2.5 px-3.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-xs text-slate-800 dark:text-slate-100 outline-none focus:border-[#499a13] dark:focus:border-[#499a13] focus:ring-1 focus:ring-[#499a13] transition-colors cursor-pointer">
                                <option value="">Pilih Lantai</option>
                                <option v-for="l in lantaiList" :key="l" :value="l">{{ l }}</option>
                            </select>
                        </div>

                    </div>

                </div>

                <!-- Footer Aksi -->
                <div class="p-4 sm:p-5 bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-xs flex items-center justify-between gap-4 flex-wrap transition-colors">
                    <div class="flex items-center gap-2.5 text-xs text-slate-500 dark:text-slate-400">
                        <div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-100 dark:border-emerald-800/40 flex items-center justify-center shrink-0">
                            <Info class="w-4 h-4 text-[#499a13]" />
                        </div>
                        <span>Perubahan data ruangan akan otomatis sinkron dengan seluruh modul inventaris & peminjaman.</span>
                    </div>
                    <div class="flex items-center gap-3 ml-auto">
                        <Link href="/ruangan"
                            class="px-5 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-700 dark:text-slate-300 text-xs font-bold hover:bg-slate-50 dark:hover:bg-[#1e293b] transition-colors no-underline">
                            Batal
                        </Link>
                        <button type="submit" :disabled="form.processing"
                            class="px-6 py-2.5 rounded-xl text-white text-xs font-bold shadow-md transition-colors cursor-pointer flex items-center gap-2 bg-[#499a13] hover:bg-[#3d8210] shadow-emerald-900/10 disabled:opacity-50">
                            <Save class="w-3.5 h-3.5" v-if="!form.processing" />
                            <span>{{ form.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}</span>
                        </button>
                    </div>
                </div>

            </form>

        </div>

    </AuthenticatedLayout>
</template>
