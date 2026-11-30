<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref, watch, computed } from 'vue';
import { useToast } from '@/Composables/useToast';
import { ShieldCheck, Eye, EyeOff } from 'lucide-vue-next';

const { addToast } = useToast();

const roleSummaryList = [
    { key: 'admin', label: 'Administrator', desc: 'Data Master, Manajemen User, Log & Pengaturan Sistem' },
    { key: 'waka', label: 'Waka Sarpras', desc: 'Review RKA & persetujuan' },
    { key: 'kepsek', label: 'Kepala Sekolah', desc: 'Laporan & disposisi pengesahan' },
    { key: 'kaprog', label: 'Kepala Program Keahlian', desc: 'Pengajuan RKA kejuruan per jurusan' },
    { key: 'koordinator_mapel', label: 'Koordinator Mapel', desc: 'Pengajuan RKA mata pelajaran' },
    { key: 'guru', label: 'Guru', desc: 'Peminjaman aset & lapor kerusakan' },
    { key: 'operator', label: 'Operator', desc: 'Hak akses menu sesuai tipe operator' },
];

const props = defineProps({
    id: [String, Number],
    userProp: {
        type: Object,
        default: () => ({})
    },
    programKeahliansProp: {
        type: Array,
        default: () => []
    },
    tipeUsersProp: {
        type: Array,
        default: () => []
    },
    gurusProp: {
        type: Array,
        default: () => []
    }
});

const koordinatorMapelOptions = [
    { value: 'Koord. Mapel Budi Pekerti', label: 'Koord. Mapel Budi Pekerti' },
    { value: 'Koord. Mapel Matematika', label: 'Koord. Mapel Matematika' },
    { value: 'Koord. Mapel Bahasa Inggris', label: 'Koord. Mapel Bahasa Inggris' },
    { value: 'Koord. Mapel Informatika', label: 'Koord. Mapel Informatika' },
    { value: 'Koord. Mapel IPAS', label: 'Koord. Mapel IPAS' },
    { value: 'Koord. Mapel KKA', label: 'Koord. Mapel KKA' },
    { value: 'Koord. Mapel Mulok & Seni Budaya', label: 'Koord. Mapel Mulok & Seni Budaya' },
    { value: 'Koordinator Mapel Kejuruan BR', label: 'Koordinator Mapel Kejuruan BR' },
    { value: 'Koordinator Mapel Kejuruan RPL', label: 'Koordinator Mapel Kejuruan RPL' },
    { value: 'Koordinator Mapel Kejuruan BP', label: 'Koordinator Mapel Kejuruan BP' },
    { value: 'Koordinator Mapel Kejuruan ULW', label: 'Koordinator Mapel Kejuruan ULW' },
    { value: 'Koordinator Mapel Kejuruan DKV', label: 'Koordinator Mapel Kejuruan DKV' },
    { value: 'Koordinator Mapel Kejuruan MP', label: 'Koordinator Mapel Kejuruan MP' },
    { value: 'Koordinator Mapel Kejuruan AKL', label: 'Koordinator Mapel Kejuruan AKL' },
    { value: 'Koordinator Mapel PKN', label: 'Koordinator Mapel PKN' },
    { value: 'Koordinator Mapel KIK', label: 'Koordinator Mapel KIK' },
];

const isKoordinatorMapelSelected = computed(() => {
    if (form.role === 'koordinator_mapel') return true;
    if (!form.tipe_user_id) return false;
    const tipe = props.tipeUsersProp.find(t => t.id === form.tipe_user_id);
    return tipe && tipe.nama_tipe === 'Koordinator Mapel';
});

const form = useForm({
    nama: props.userProp.name || '',
    username: props.userProp.username || (props.userProp.email ? props.userProp.email.split('@')[0] : ''),
    email: props.userProp.email || '',
    password: '',
    password_confirmation: '',
    role: props.userProp.role || 'guru',
    status: props.userProp.is_active ? 'Aktif' : 'Nonaktif',
    tipe_user_id: props.userProp.tipe_user_id || '',
    program_keahlian_id: props.userProp.program_keahlian_id || '',
    mapel: props.userProp.mapel || '',
});

function submit() {
    form.put(route('user.update', props.id), {
        onSuccess: () => {
            addToast('Perubahan berhasil disimpan!', 'success');
        },
    });
}

watch(() => form.role, (newRole) => {
    if (newRole !== 'kaprog') {
        form.program_keahlian_id = '';
    }
    if (!['guru', 'operator'].includes(newRole)) {
        form.tipe_user_id = '';
    }
    if (newRole !== 'guru') {
        form.mapel = '';
    }
});

const showPassword = ref(false);
const showConfirmPassword = ref(false);
const changePassword = ref(false);
</script>

<template>
    <Head :title="`Edit User - ${props.userProp.name || ''}`" />
    <AuthenticatedLayout page-title="Manajemen User">

        <div style="display:flex;align-items:center;gap:12px;margin-bottom:24px;">
            <Link href="/user" style="width:36px;height:36px;border-radius:10px;background:#fff;border:1.5px solid #e8ecf0;display:inline-flex;align-items:center;justify-content:center;text-decoration:none;transition:all 0.2s;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="#475569" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            </Link>
            <div>
                <h2 style="font-size:20px;font-weight:800;color:#0f172a;margin-bottom:2px;">Edit User: {{ props.userProp.name }}</h2>
                <p style="font-size:13px;color:#64748b;">Ubah informasi akun, hak akses, dan peruntukan modul</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_300px]" style="gap:24px;align-items:start;">
            <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200/80 dark:border-[#1f293d] shadow-xs">
                <div class="p-5 sm:px-6 border-b border-slate-100 dark:border-[#1f293d] rounded-t-2xl">
                    <h3 class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100">Informasi Akun</h3>
                </div>
                <div class="p-5 sm:p-6 flex flex-col gap-4.5">
                    <div>
                        <label style="display:block;font-size:13px;font-weight:600;color:#374151;margin-bottom:6px;">Nama Lengkap <span style="color:#ef4444;">*</span></label>
                        <SearchableSelect
                            v-model="form.nama"
                            :options="gurusProp"
                            label-key="nama"
                            value-key="nama"
                            placeholder="Pilih atau cari dari data guru..."
                            search-placeholder="Ketik nama guru untuk mencari..."
                            :allow-custom="true"
                            :error="form.errors.nama"
                        />
                        <p v-if="form.errors.nama" class="mt-1 text-xs text-red-500">{{ form.errors.nama }}</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[13px] font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Username <span class="text-rose-500">*</span></label>
                            <input
                                v-model="form.username"
                                type="text"
                                name="edit_user_username"
                                autocomplete="off"
                                placeholder="username_login"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] text-[13px] text-slate-800 dark:text-slate-200 bg-white dark:bg-[#111827] outline-none focus:border-[#499a13]"
                            />
                            <p v-if="form.errors.username" class="mt-1 text-xs text-rose-500">{{ form.errors.username }}</p>
                        </div>
                        <div>
                            <label class="block text-[13px] font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Email <span class="text-rose-500">*</span></label>
                            <input
                                v-model="form.email"
                                type="email"
                                name="edit_user_email"
                                autocomplete="off"
                                placeholder="email@sekolah.sch.id"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] text-[13px] text-slate-800 dark:text-slate-200 bg-white dark:bg-[#111827] outline-none focus:border-[#499a13]"
                            />
                            <p v-if="form.errors.email" class="mt-1 text-xs text-rose-500">{{ form.errors.email }}</p>
                        </div>
                    </div>

                    <!-- Role Selection -->
                    <div>
                        <div class="flex justify-between items-center mb-2">
                            <label class="block text-[13px] font-semibold text-slate-700 dark:text-slate-200 m-0">Role / Hak Akses <span class="text-rose-500">*</span></label>
                            <span v-if="['admin', 'waka', 'sarpras'].includes(userProp.role)" class="text-[11px] font-bold text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-950/50 px-2 py-0.5 rounded-md border border-rose-200 dark:border-rose-900/60">Paten (Tidak bisa diubah)</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3" :class="['admin', 'waka', 'sarpras'].includes(userProp.role) ? 'pointer-events-none opacity-70' : ''">
                            <!-- Administrator -->
                            <div 
                                @click="form.role='admin'"
                                class="p-3.5 rounded-xl border-2 transition-all cursor-pointer flex items-center gap-3"
                                :class="form.role === 'admin' 
                                    ? 'border-emerald-500 bg-emerald-50/80 dark:bg-emerald-950/40 shadow-xs' 
                                    : 'border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#111827] hover:border-slate-300 dark:hover:border-slate-700'"
                            >
                                <div 
                                    class="w-4 h-4 rounded-full border-4 shrink-0 transition-colors"
                                    :class="form.role === 'admin' ? 'border-emerald-500 bg-white dark:bg-[#111827]' : 'border-slate-300 dark:border-slate-600 bg-white dark:bg-[#111827]'"
                                ></div>
                                <div class="min-w-0">
                                    <p class="text-[13px] font-bold mb-0.5 truncate transition-colors"
                                        :class="form.role === 'admin' ? 'text-emerald-900 dark:text-emerald-300' : 'text-slate-800 dark:text-slate-200'">
                                        Administrator
                                    </p>
                                    <p class="text-[11px] mb-0 truncate transition-colors"
                                        :class="form.role === 'admin' ? 'text-emerald-700 dark:text-emerald-400/90' : 'text-slate-500 dark:text-slate-400'">
                                        Data Master &amp; Sistem
                                    </p>
                                </div>
                            </div>

                            <!-- Waka Sarpras -->
                            <div 
                                @click="form.role='waka'"
                                class="p-3.5 rounded-xl border-2 transition-all cursor-pointer flex items-center gap-3"
                                :class="form.role === 'waka' 
                                    ? 'border-blue-500 bg-blue-50/80 dark:bg-blue-950/40 shadow-xs' 
                                    : 'border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#111827] hover:border-slate-300 dark:hover:border-slate-700'"
                            >
                                <div 
                                    class="w-4 h-4 rounded-full border-4 shrink-0 transition-colors"
                                    :class="form.role === 'waka' ? 'border-blue-500 bg-white dark:bg-[#111827]' : 'border-slate-300 dark:border-slate-600 bg-white dark:bg-[#111827]'"
                                ></div>
                                <div class="min-w-0">
                                    <p class="text-[13px] font-bold mb-0.5 truncate transition-colors"
                                        :class="form.role === 'waka' ? 'text-blue-900 dark:text-blue-300' : 'text-slate-800 dark:text-slate-200'">
                                        Waka Sarpras
                                    </p>
                                    <p class="text-[11px] mb-0 truncate transition-colors"
                                        :class="form.role === 'waka' ? 'text-blue-700 dark:text-blue-400/90' : 'text-slate-500 dark:text-slate-400'">
                                        Review RKA &amp; Persetujuan
                                    </p>
                                </div>
                            </div>

                            <!-- Kepala Sekolah -->
                            <div 
                                @click="form.role='kepsek'"
                                class="p-3.5 rounded-xl border-2 transition-all cursor-pointer flex items-center gap-3"
                                :class="form.role === 'kepsek' 
                                    ? 'border-indigo-500 bg-indigo-50/80 dark:bg-indigo-950/40 shadow-xs' 
                                    : 'border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#111827] hover:border-slate-300 dark:hover:border-slate-700'"
                            >
                                <div 
                                    class="w-4 h-4 rounded-full border-4 shrink-0 transition-colors"
                                    :class="form.role === 'kepsek' ? 'border-indigo-500 bg-white dark:bg-[#111827]' : 'border-slate-300 dark:border-slate-600 bg-white dark:bg-[#111827]'"
                                ></div>
                                <div class="min-w-0">
                                    <p class="text-[13px] font-bold mb-0.5 truncate transition-colors"
                                        :class="form.role === 'kepsek' ? 'text-indigo-900 dark:text-indigo-300' : 'text-slate-800 dark:text-slate-200'">
                                        Kepala Sekolah
                                    </p>
                                    <p class="text-[11px] mb-0 truncate transition-colors"
                                        :class="form.role === 'kepsek' ? 'text-indigo-700 dark:text-indigo-400/90' : 'text-slate-500 dark:text-slate-400'">
                                        Laporan &amp; Pengesahan
                                    </p>
                                </div>
                            </div>

                            <!-- Kepala Program Keahlian -->
                            <div 
                                @click="form.role='kaprog'"
                                class="p-3.5 rounded-xl border-2 transition-all cursor-pointer flex items-center gap-3"
                                :class="form.role === 'kaprog' 
                                    ? 'border-amber-500 bg-amber-50/80 dark:bg-amber-950/40 shadow-xs' 
                                    : 'border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#111827] hover:border-slate-300 dark:hover:border-slate-700'"
                            >
                                <div 
                                    class="w-4 h-4 rounded-full border-4 shrink-0 transition-colors"
                                    :class="form.role === 'kaprog' ? 'border-amber-500 bg-white dark:bg-[#111827]' : 'border-slate-300 dark:border-slate-600 bg-white dark:bg-[#111827]'"
                                ></div>
                                <div class="min-w-0">
                                    <p class="text-[13px] font-bold mb-0.5 truncate transition-colors"
                                        :class="form.role === 'kaprog' ? 'text-amber-900 dark:text-amber-300' : 'text-slate-800 dark:text-slate-200'">
                                        Kepala Program Keahlian
                                    </p>
                                    <p class="text-[11px] mb-0 truncate transition-colors"
                                        :class="form.role === 'kaprog' ? 'text-amber-700 dark:text-amber-400/90' : 'text-slate-500 dark:text-slate-400'">
                                        Pengajuan RKA Kejuruan
                                    </p>
                                </div>
                            </div>

                            <!-- Guru -->
                            <div 
                                @click="form.role='guru'"
                                class="p-3.5 rounded-xl border-2 transition-all cursor-pointer flex items-center gap-3"
                                :class="form.role === 'guru' 
                                    ? 'border-sky-500 bg-sky-50/80 dark:bg-sky-950/40 shadow-xs' 
                                    : 'border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#111827] hover:border-slate-300 dark:hover:border-slate-700'"
                            >
                                <div 
                                    class="w-4 h-4 rounded-full border-4 shrink-0 transition-colors"
                                    :class="form.role === 'guru' ? 'border-sky-500 bg-white dark:bg-[#111827]' : 'border-slate-300 dark:border-slate-600 bg-white dark:bg-[#111827]'"
                                ></div>
                                <div class="min-w-0">
                                    <p class="text-[13px] font-bold mb-0.5 truncate transition-colors"
                                        :class="form.role === 'guru' ? 'text-sky-900 dark:text-sky-300' : 'text-slate-800 dark:text-slate-200'">
                                        Guru
                                    </p>
                                    <p class="text-[11px] mb-0 truncate transition-colors"
                                        :class="form.role === 'guru' ? 'text-sky-700 dark:text-sky-400/90' : 'text-slate-500 dark:text-slate-400'">
                                        Peminjaman &amp; Lapor Kerusakan
                                    </p>
                                </div>
                            </div>

                            <!-- Operator -->
                            <div 
                                @click="form.role='operator'"
                                class="p-3.5 rounded-xl border-2 transition-all cursor-pointer flex items-center gap-3"
                                :class="form.role === 'operator' 
                                    ? 'border-emerald-600 bg-emerald-50/80 dark:bg-emerald-950/40 shadow-xs' 
                                    : 'border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#111827] hover:border-slate-300 dark:hover:border-slate-700'"
                            >
                                <div 
                                    class="w-4 h-4 rounded-full border-4 shrink-0 transition-colors"
                                    :class="form.role === 'operator' ? 'border-emerald-600 bg-white dark:bg-[#111827]' : 'border-slate-300 dark:border-slate-600 bg-white dark:bg-[#111827]'"
                                ></div>
                                <div class="min-w-0">
                                    <p class="text-[13px] font-bold mb-0.5 truncate transition-colors"
                                        :class="form.role === 'operator' ? 'text-emerald-900 dark:text-emerald-300' : 'text-slate-800 dark:text-slate-200'">
                                        Operator
                                    </p>
                                    <p class="text-[11px] mb-0 truncate transition-colors"
                                        :class="form.role === 'operator' ? 'text-emerald-700 dark:text-emerald-400/90' : 'text-slate-500 dark:text-slate-400'">
                                        Hak akses sesuai tipe
                                    </p>
                                </div>
                            </div>
                        </div>
                        <p v-if="form.errors.role" class="mt-1 text-xs text-rose-500">{{ form.errors.role }}</p>
                    </div>

                    <!-- Detail Role (Operator) -->
                    <div v-if="form.role === 'operator'" class="grid grid-cols-1 md:grid-cols-2 gap-4 bg-slate-50/80 dark:bg-[#162032] p-4 rounded-xl border border-slate-200 dark:border-[#1f293d] mt-2">
                        <div>
                            <label class="block text-[13px] font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Pilih Tipe Operator <span class="text-rose-500">*</span></label>
                            <select v-model="form.tipe_user_id" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] text-[13px] text-slate-800 dark:text-slate-200 bg-white dark:bg-[#111827] outline-none focus:border-[#499a13]">
                                <option value="" disabled>-- Pilih Tipe Operator --</option>
                                <option v-for="t in tipeUsersProp.filter(x => x.role_utama === 'operator')" :key="t.id" :value="t.id">
                                    {{ t.nama_tipe }} ({{ (t.permissions || []).length }} menu diizinkan)
                                </option>
                            </select>
                            <p v-if="form.errors.tipe_user_id" class="mt-1 text-xs text-rose-500">{{ form.errors.tipe_user_id }}</p>
                        </div>
                        <div v-if="form.tipe_user_id" class="flex flex-col justify-center">
                            <span class="text-xs font-semibold text-slate-600 dark:text-slate-300 mb-0.5">Keterangan Tipe:</span>
                            <span class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">{{ tipeUsersProp.find(t => t.id === form.tipe_user_id)?.deskripsi || 'Tidak ada deskripsi' }}</span>
                        </div>
                    </div>

                    <!-- Detail Role (Kaprog / PJ) -->
                    <div v-if="form.role === 'kaprog'" class="grid grid-cols-1 md:grid-cols-2 gap-4 bg-slate-50/80 dark:bg-[#162032] p-4 rounded-xl border border-slate-200 dark:border-[#1f293d] mt-2">
                        <div>
                            <label class="block text-[13px] font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Pilih Program Keahlian <span class="text-rose-500">*</span></label>
                            <SearchableSelect
                                v-model="form.program_keahlian_id"
                                :options="programKeahliansProp"
                                label-key="nama_program_keahlian"
                                value-key="id"
                                placeholder="Pilih program keahlian..."
                                search-placeholder="Ketik nama program keahlian..."
                                :error="form.errors.program_keahlian_id"
                            />
                            <p v-if="form.errors.program_keahlian_id" class="mt-1 text-xs text-rose-500">{{ form.errors.program_keahlian_id }}</p>
                        </div>
                        <div v-if="form.program_keahlian_id" class="flex flex-col justify-center">
                            <span class="text-xs font-semibold text-slate-600 dark:text-slate-300 mb-0.5">Program Keahlian Terpilih:</span>
                            <span class="text-xs text-[#499a13] dark:text-emerald-400 font-bold leading-relaxed">
                                {{ programKeahliansProp.find(p => p.id === form.program_keahlian_id)?.nama_program_keahlian }}
                            </span>
                            <span v-if="programKeahliansProp.find(p => p.id === form.program_keahlian_id)?.kode" class="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5">
                                Kode: {{ programKeahliansProp.find(p => p.id === form.program_keahlian_id)?.kode }}
                            </span>
                        </div>
                    </div>

                    <!-- Tipe User (Guru) -->
                    <div v-if="form.role === 'guru'" class="grid grid-cols-1 md:grid-cols-2 gap-4 bg-slate-50/80 dark:bg-[#162032] p-4 rounded-xl border border-slate-200 dark:border-[#1f293d] mt-2">
                        <div>
                            <label class="block text-[13px] font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Pilih Tugas Tambahan / Tipe User</label>
                            <select v-model="form.tipe_user_id" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] text-[13px] text-slate-800 dark:text-slate-200 bg-white dark:bg-[#111827] outline-none focus:border-[#499a13]">
                                <option value="">-- Tidak ada tugas tambahan --</option>
                                <option v-for="t in tipeUsersProp.filter(x => x.role_utama === 'guru')" :key="t.id" :value="t.id">
                                    {{ t.nama_tipe }}
                                </option>
                            </select>
                            <p v-if="form.errors.tipe_user_id" class="mt-1 text-xs text-rose-500">{{ form.errors.tipe_user_id }}</p>
                        </div>
                        <div v-if="isKoordinatorMapelSelected">
                            <label class="block text-[13px] font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Bidang Koordinator Mapel <span class="text-rose-500">*</span></label>
                            <SearchableSelect
                                v-model="form.mapel"
                                :options="koordinatorMapelOptions"
                                label-key="label"
                                value-key="value"
                                placeholder="Pilih koordinator mapel..."
                                search-placeholder="Ketik untuk mencari dari 16 koordinator mapel..."
                                :allow-custom="true"
                                :error="form.errors.mapel"
                            />
                            <p v-if="form.errors.mapel" class="mt-1 text-xs text-rose-500">{{ form.errors.mapel }}</p>
                        </div>
                    </div>

                    <!-- Status -->
                    <div>
                        <label class="block text-[13px] font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Status Akun</label>
                        <select v-model="form.status" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] text-[13px] text-slate-800 dark:text-slate-200 bg-white dark:bg-[#111827] outline-none focus:border-[#499a13]">
                            <option>Aktif</option>
                            <option>Nonaktif</option>
                        </select>
                    </div>

                    <!-- Change Password Toggle -->
                    <div class="border-t border-slate-100 dark:border-[#1f293d] pt-4">
                        <label class="flex items-center gap-2.5 cursor-pointer">
                            <input type="checkbox" v-model="changePassword" class="w-4 h-4 accent-[#499a13] rounded" />
                            <span class="text-[13px] font-semibold text-slate-700 dark:text-slate-200">Ubah Password</span>
                        </label>
                        <div v-if="changePassword" class="mt-3.5 flex flex-col gap-3.5">
                            <div>
                                <label class="block text-[13px] font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Password Baru</label>
                                <div class="relative">
                                    <input
                                        v-model="form.password"
                                        :type="showPassword ? 'text' : 'password'"
                                        name="edit_user_password"
                                        autocomplete="new-password"
                                        placeholder="Minimal 8 karakter"
                                        class="w-full px-3.5 py-2.5 pr-10 rounded-xl border border-slate-200 dark:border-[#1f293d] text-[13px] text-slate-800 dark:text-slate-200 bg-white dark:bg-[#111827] outline-none focus:border-[#499a13]"
                                    />
                                    <button
                                        type="button"
                                        @click="showPassword = !showPassword"
                                        class="absolute right-3 top-1/2 -translate-y-1/2 bg-transparent border-none cursor-pointer text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 flex items-center justify-center p-1"
                                        :title="showPassword ? 'Sembunyikan password' : 'Lihat password'"
                                    >
                                        <EyeOff v-if="showPassword" class="w-4 h-4" />
                                        <Eye v-else class="w-4 h-4" />
                                    </button>
                                </div>
                                <p v-if="form.errors.password" class="mt-1 text-xs text-rose-500">{{ form.errors.password }}</p>
                            </div>
                            <div>
                                <label class="block text-[13px] font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Konfirmasi Password Baru</label>
                                <div class="relative">
                                    <input
                                        v-model="form.password_confirmation"
                                        :type="showConfirmPassword ? 'text' : 'password'"
                                        name="edit_user_password_confirmation"
                                        autocomplete="new-password"
                                        placeholder="Ulangi password baru"
                                        class="w-full px-3.5 py-2.5 pr-10 rounded-xl border border-slate-200 dark:border-[#1f293d] text-[13px] text-slate-800 dark:text-slate-200 bg-white dark:bg-[#111827] outline-none focus:border-[#499a13]"
                                    />
                                    <button
                                        type="button"
                                        @click="showConfirmPassword = !showConfirmPassword"
                                        class="absolute right-3 top-1/2 -translate-y-1/2 bg-transparent border-none cursor-pointer text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 flex items-center justify-center p-1"
                                        :title="showConfirmPassword ? 'Sembunyikan password' : 'Lihat password'"
                                    >
                                        <EyeOff v-if="showConfirmPassword" class="w-4 h-4" />
                                        <Eye v-else class="w-4 h-4" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="p-4 sm:px-6 border-t border-slate-100 dark:border-[#1f293d] flex justify-end gap-2.5 rounded-b-2xl bg-slate-50/50 dark:bg-[#162032]/50">
                    <Link href="/user" class="px-5 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#111827] text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-[#162032] transition-colors">Batal</Link>
                    <button @click="submit" :disabled="form.processing" class="px-6 py-2.5 rounded-xl bg-[#499a13] hover:bg-[#3d8210] text-white text-xs font-bold shadow-md shadow-emerald-600/20 active:scale-[0.98] transition-all flex items-center gap-2">
                        <span v-if="form.processing" class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin inline-block"></span>
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
                    </button>
                </div>
            </div>

            <!-- Info Sidebar -->
            <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] p-5 shadow-sm">
                <div class="flex items-center gap-2 mb-3 pb-3 border-b border-slate-100 dark:border-[#1f293d]">
                    <ShieldCheck class="w-4 h-4 text-emerald-600 dark:text-emerald-400" />
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 m-0">Ringkasan Role</h3>
                </div>
                <div class="divide-y divide-slate-100 dark:divide-[#1f293d]">
                    <div
                        v-for="r in roleSummaryList"
                        :key="r.key"
                        class="py-2.5 first:pt-1 last:pb-1 flex items-start justify-between gap-3 transition-colors"
                        :class="form.role === r.key ? 'bg-slate-50/80 dark:bg-slate-800/40 -mx-2 px-2 rounded-lg' : ''"
                    >
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-1.5">
                                <span
                                    class="text-xs font-semibold"
                                    :class="form.role === r.key ? 'text-emerald-700 dark:text-emerald-400 font-bold' : 'text-slate-800 dark:text-slate-200'"
                                >
                                    {{ r.label }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 m-0 mt-0.5 leading-relaxed">
                                {{ r.desc }}
                            </p>
                        </div>
                        <span
                            v-if="form.role === r.key"
                            class="text-[10px] font-semibold text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800/60 px-2 py-0.5 rounded-full flex-shrink-0 self-center"
                        >
                            Dipilih
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
/* Sembunyikan ikon mata bawaan Microsoft Edge agar tidak dobel */
input::-ms-reveal,
input::-ms-clear {
    display: none !important;
    width: 0 !important;
    height: 0 !important;
}
</style>

