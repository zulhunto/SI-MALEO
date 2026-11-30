<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import FilterDropdown from '@/Components/FilterDropdown.vue';
import { Users, ShieldCheck, UserCheck, GraduationCap, Award, BookOpen, User, Headset, CheckCircle2 } from 'lucide-vue-next';
import { showConfirm } from '@/Utils/alert';
import { useToast } from '@/Composables/useToast';

const { addToast } = useToast();

const search = ref('');
const filterState = ref({ role: '', status: '' });

const filterOptions = [
    { 
        key: 'role', 
        label: 'Role', 
        items: [
            { value: 'admin', label: 'Administrator' },
            { value: 'waka', label: 'Waka Sarpras' },
            { value: 'kepsek', label: 'Kepala Sekolah' },
            { value: 'kaprog', label: 'Kepala Program Keahlian' },
            { value: 'guru', label: 'Guru' },
            { value: 'operator', label: 'Operator' },
        ] 
    },
    { key: 'status', label: 'Status', items: ['Aktif', 'Nonaktif'] },
];

const props = defineProps({ usersProp: { type: Array, default: () => [] } });
const users = ref([...(props.usersProp || [])]);

// Sinkronkan data lokal ketika props dari server diperbarui (misal setelah aksi Inertia)
watch(() => props.usersProp, (newVal) => {
    users.value = [...(newVal || [])];
}, { deep: true });


const roleConfig = {
    'admin': { label: 'Administrator', bg: '#f3fbee', color: '#499a13' },
    'waka':  { label: 'Waka Sarpras', bg: '#eff6ff', color: '#3b82f6' },
    'kepsek':{ label: 'Kepala Sekolah', bg: '#eff6ff', color: '#3b82f6' },
    'kaprog':{ label: 'Kepala Program Keahlian', bg: '#fefbeb', color: '#d6b200' },
    'koordinator_mapel': { label: 'Koordinator Mapel', bg: '#f0fdf4', color: '#16a34a' },
    'guru':  { label: 'Guru', bg: '#f0f9ff', color: '#0284c7' },
    'operator': { label: 'Operator', bg: '#eff6ff', color: '#2563eb' },
};

const statusConfig = {
    'Aktif': { bg: '#f0fdf4', color: '#15803d', dot: '#22c55e' },
    'Nonaktif': { bg: '#fef2f2', color: '#dc2626', dot: '#ef4444' },
};

const rolePriority = {
    'admin': 1,
    'waka': 2,
    'sarpras': 3,
    'kepsek': 4,
    'kaprog': 5,
    'guru': 6,
    'operator': 7,
};

const filtered = computed(() => {
    return users.value
        .filter(u => {
            const matchSearch = u.nama.toLowerCase().includes(search.value.toLowerCase()) || 
                                u.username.toLowerCase().includes(search.value.toLowerCase());
            const matchRole   = !filterState.value.role   || u.role   === filterState.value.role;
            const matchStatus = !filterState.value.status || u.status === filterState.value.status;
            return matchSearch && matchRole && matchStatus;
        })
        .sort((a, b) => {
            const orderA = rolePriority[a.role] ?? 99;
            const orderB = rolePriority[b.role] ?? 99;
            if (orderA !== orderB) {
                return orderA - orderB;
            }
            return a.nama.localeCompare(b.nama, 'id', { sensitivity: 'base' });
        });
});

const toggleStatus = async (u) => {
    const isAktif = u.status === 'Aktif';
    const actionText = isAktif ? 'menonaktifkan' : 'mengaktifkan';
    const result = await showConfirm({
        title: `Konfirmasi ${isAktif ? 'Nonaktifkan' : 'Aktifkan'} User`,
        text: `Apakah Anda yakin ingin ${actionText} akun user "${u.nama}"?`,
        icon: 'warning',
        confirmText: `Ya, ${isAktif ? 'Nonaktifkan' : 'Aktifkan'}`,
        cancelText: 'Batal',
        confirmButtonColor: isAktif ? '#ef4444' : '#499a13',
        isDanger: isAktif,
    });

    if (result.isConfirmed) {
        // Optimistic update status langsung di UI tanpa refresh
        const originalStatus = u.status;
        u.status = isAktif ? 'Nonaktif' : 'Aktif';

        router.patch(`/user/${u.id}/toggle-status`, {}, {
            preserveScroll: true,
            onError: (errors) => {
                u.status = originalStatus;
                const firstErr = Object.values(errors)[0] || 'Gagal mengubah status user.';
                addToast(firstErr, 'error');
            }
        });
    }
};

const hapusUser = async (u) => {
    const result = await showConfirm({
        title: 'Hapus User?',
        text: `Apakah Anda yakin ingin menghapus user "${u.nama}"? Tindakan ini tidak dapat dibatalkan.`,
        icon: 'warning',
        isDanger: true,
        confirmText: 'Ya, Hapus',
        cancelText: 'Batal'
    });

    if (result.isConfirmed) {
        // Hapus langsung dari list lokal untuk feedback instan (tanpa refresh)
        const previousUsers = [...users.value];
        users.value = users.value.filter(item => item.id !== u.id);

        router.delete(`/user/${u.id}`, {
            preserveScroll: true,
            onError: (errors) => {
                // Kembalikan ke state awal jika ada error dari server
                users.value = previousUsers;
                const firstErr = Object.values(errors)[0] || 'Gagal menghapus user.';
                addToast(firstErr, 'error');
            }
        });
    }
};
</script>

<template>
    <Head title="Manajemen User" />
    <AuthenticatedLayout page-title="Manajemen User">

        <div class="flex items-center justify-between mb-5 flex-wrap gap-3">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900 dark:text-slate-100 mb-0.5">Manajemen User & Hak Akses</h2>
                <p class="text-[13px] text-slate-500 dark:text-slate-400">Kelola akun pengguna dan tetapkan role (RBAC)</p>
            </div>
            <Link href="/user/create" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#499a13] hover:bg-[#3d8210] text-[13px] font-bold text-white no-underline shadow-md shadow-emerald-900/10 transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                Tambah User
            </Link>
        </div>

        <!-- Stats -->
        <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-4 gap-3 mb-5">
            <div v-for="stat in [
                { label:'Total Pengguna', value: users.length, sub: 'seluruh akun terdaftar', color:'#499a13', icon: Users, iconColor: 'text-emerald-500' },
                { label:'Pengguna Aktif', value: users.filter(u=>u.status==='Aktif').length, sub: 'akun dapat login', color:'#059669', icon: CheckCircle2, iconColor: 'text-emerald-500' },
                { label:'Administrator', value: users.filter(u=>u.role==='admin').length, sub: 'data master & sistem', color:'#1d4ed8', icon: ShieldCheck, iconColor: 'text-blue-500' },
                { label:'Waka Sarpras', value: users.filter(u=>u.role==='waka').length, sub: 'verifikator keputusan', color:'#4f46e5', icon: Award, iconColor: 'text-indigo-500' },
                { label:'Kepala Sekolah', value: users.filter(u=>u.role==='kepsek').length, sub: 'pengesahan akhir', color:'#7c3aed', icon: UserCheck, iconColor: 'text-purple-500' },
                { label:'Kepala Program Keahlian', value: users.filter(u=>u.role==='kaprog').length, sub: 'pengusul unit kejuruan', color:'#d97706', icon: GraduationCap, iconColor: 'text-amber-500' },
                { label:'Guru', value: users.filter(u=>u.role==='guru').length, sub: 'peminjam & pelapor sarpras', color:'#0284c7', icon: User, iconColor: 'text-sky-500' },
                { label:'Operator', value: users.filter(u=>u.role==='operator').length, sub: 'pengelola harian sistem', color:'#2563eb', icon: Headset, iconColor: 'text-blue-500' },
            ]" :key="stat.label" class="bg-white dark:bg-[#111827] rounded-xl p-3.5 sm:p-4 border border-slate-100 dark:border-[#1f293d] shadow-sm transition-colors">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[11px] text-slate-400 dark:text-slate-500 font-semibold uppercase tracking-wider m-0">{{ stat.label }}</p>
                    <component :is="stat.icon" class="w-4 h-4" :class="stat.iconColor" />
                </div>
                <p class="text-xl font-extrabold mb-0.5" :style="`color:${stat.color};`">{{ stat.value }}</p>
                <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0">{{ stat.sub }}</p>
            </div>
        </div>

        <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-sm overflow-hidden transition-colors">
            <div class="p-4 sm:px-5 border-b border-slate-100 dark:border-[#1f293d] flex items-center gap-3 flex-wrap">
                <div class="flex-1 min-w-[200px] relative">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="#94a3b8" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input v-model="search" type="text" placeholder="Cari nama atau username..." class="w-full py-2 pl-9 pr-3 rounded-lg border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-[13px] text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 outline-none focus:border-[#499a13] dark:focus:border-[#499a13] transition-colors" />
                </div>
                <FilterDropdown v-model="filterState" :options="filterOptions" align="right" />
            </div>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-[13px]">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-[#162032] border-b border-slate-200 dark:border-[#1f293d] text-slate-500 dark:text-slate-400">
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">PENGGUNA</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">USERNAME</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">ROLE (HAK AKSES)</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">TERAKHIR LOGIN</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">STATUS</th>
                            <th class="p-3 px-4 text-center text-[11px] font-bold tracking-wider">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="u in filtered" :key="u.id"
                            class="border-b border-slate-100 dark:border-[#1f293d] hover:bg-slate-50 dark:hover:bg-[#162032]/70 transition-colors">
                            <td class="p-3 px-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl bg-slate-200 dark:bg-[#1f293d] flex items-center justify-center text-slate-600 dark:text-slate-300 font-bold text-sm">
                                        {{ u.nama.charAt(0) }}
                                    </div>
                                    <div>
                                        <p class="font-bold text-slate-900 dark:text-slate-100 m-0 mb-0.5">{{ u.nama }}</p>
                                        <p class="text-[11px] text-slate-400 dark:text-slate-500 m-0">{{ u.email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="p-3 px-4 text-slate-700 dark:text-slate-300 font-medium">@{{ u.username }}</td>
                            <td class="p-3 px-4">
                                <div class="flex flex-col gap-1 items-start">
                                    <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">
                                        {{ (roleConfig[u.role] || { label: u.role }).label }}
                                        <span v-if="u.mapel" class="font-bold"> ({{ u.mapel }})</span>
                                    </span>
                                    <span v-if="u.tipe_user" class="text-[11px] font-medium text-slate-500 dark:text-slate-400">
                                        {{ u.tipe_user }}
                                    </span>
                                    <span v-else-if="u.role === 'operator'" class="text-[10px] text-slate-400 dark:text-slate-500 italic">
                                        (Belum ada tipe)
                                    </span>
                                </div>
                            </td>
                            <td class="p-3 px-4 text-slate-500 dark:text-slate-400 text-xs">{{ u.lastLogin }}</td>
                            <td class="p-3 px-4">
                                <span class="text-xs font-semibold whitespace-nowrap"
                                    :class="u.status === 'Aktif' ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400 dark:text-slate-500'">
                                    {{ u.status }}
                                </span>
                            </td>
                            <td class="p-3 px-4 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <Link :href="`/user/${u.id}/edit`" title="Edit" class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#162032] hover:bg-yellow-50 dark:hover:bg-yellow-950/40 text-yellow-600 dark:text-yellow-400 border border-slate-200 dark:border-[#1f293d] inline-flex items-center justify-center transition-colors">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </Link>
                                    <button v-if="!['admin', 'waka', 'sarpras'].includes(u.role)" :title="u.status === 'Aktif' ? 'Nonaktifkan User' : 'Aktifkan User'" type="button" class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#162032] hover:bg-emerald-50 dark:hover:bg-emerald-950/40 border border-slate-200 dark:border-[#1f293d] inline-flex items-center justify-center cursor-pointer transition-colors" @click="toggleStatus(u)">
                                        <!-- Gembok Terbuka (Aktif) -->
                                        <svg v-if="u.status === 'Aktif'" xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="#499a13" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"/></svg>
                                        <!-- Gembok Tertutup (Nonaktif) -->
                                        <svg v-else xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="#ef4444" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                    </button>
                                    <button v-if="!['admin', 'waka', 'sarpras'].includes(u.role)" type="button" title="Hapus" class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#162032] hover:bg-rose-50 dark:hover:bg-rose-950/40 text-rose-500 dark:text-rose-400 border border-slate-200 dark:border-[#1f293d] inline-flex items-center justify-center cursor-pointer transition-colors" @click="hapusUser(u)">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

