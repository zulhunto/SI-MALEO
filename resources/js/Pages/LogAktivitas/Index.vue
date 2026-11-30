<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({ logsProp: { type: Array, default: () => [] } });
const logs = ref(props.logsProp);

</script>

<template>
    <Head title="Log Aktivitas" />
    <AuthenticatedLayout page-title="Log Aktivitas">

        <div class="mb-6">
            <h2 class="text-xl font-extrabold text-slate-900 dark:text-slate-100 mb-0.5">Log Aktivitas Sistem</h2>
            <p class="text-[13px] text-slate-500 dark:text-slate-400">Pantau riwayat aktivitas seluruh pengguna dalam SI MALEO.</p>
        </div>

        <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-sm overflow-hidden transition-colors">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-[13px]">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-[#162032] border-b border-slate-200 dark:border-[#1f293d] text-slate-500 dark:text-slate-400">
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">WAKTU</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">PENGGUNA</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">MODUL / AKSI</th>
                            <th class="p-3 px-4 text-left text-[11px] font-bold tracking-wider">DESKRIPSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="log in logs" :key="log.id" class="border-b border-slate-100 dark:border-[#1f293d] hover:bg-slate-50 dark:hover:bg-[#162032]/70 transition-colors">
                            <td class="p-3 px-4 text-slate-600 dark:text-slate-400 whitespace-nowrap font-mono text-xs">{{ log.waktu }}</td>
                            <td class="p-3 px-4">
                                <p class="font-bold text-slate-900 dark:text-slate-100 m-0 mb-0.5">{{ log.user }}</p>
                                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded uppercase"
                                    :class="log.role==='admin' ? 'bg-emerald-50 dark:bg-emerald-950/40 text-[#499a13] border border-emerald-200 dark:border-emerald-800/40' : (log.role==='waka' ? 'bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400 border border-blue-200 dark:border-blue-800/40' : 'bg-slate-100 dark:bg-[#162032] text-slate-600 dark:text-slate-400 border border-slate-200 dark:border-[#1f293d]')">
                                    {{ log.role }}
                                </span>
                            </td>
                            <td class="p-3 px-4">
                                <span class="font-semibold text-slate-700 dark:text-slate-300">{{ log.modul }}</span>
                                <span class="text-slate-400 dark:text-slate-500 mx-1">—</span>
                                <span class="text-[11px] font-semibold text-[#499a13]">{{ log.aksi }}</span>
                            </td>
                            <td class="p-3 px-4 text-slate-600 dark:text-slate-400">{{ log.deskripsi }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <!-- Pagination Placeholder -->
            <div class="p-3.5 sm:px-5 border-t border-slate-100 dark:border-[#1f293d] flex items-center justify-between bg-white dark:bg-[#111827] transition-colors">
                <p class="text-xs text-slate-400 dark:text-slate-500 m-0">Menampilkan <strong class="text-slate-700 dark:text-slate-200">{{ logs.length }}</strong> dari <strong class="text-slate-700 dark:text-slate-200">{{ logs.length }}</strong> catatan</p>
            </div>
        </div>

    </AuthenticatedLayout>
</template>
