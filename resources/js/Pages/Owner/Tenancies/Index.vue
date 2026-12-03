<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import OwnerWorkspaceLayout from '@/Layouts/OwnerWorkspaceLayout.vue';
import StatusBadge from '@/Components/Owner/StatusBadge.vue';
import WorkspaceIcon from '@/Components/WorkspaceIcon.vue';
import WorkspacePagination from '@/Components/Owner/WorkspacePagination.vue';
import { formatDate, formatRupiah } from '@/formatters';
import { useKostRealtime } from '@/useKostRealtime';

const props = defineProps({ tenancies: { type: Object, required: true } });
useKostRealtime('owners', ['tenancy', 'room'], ['tenancies']);
const search = ref('');
const statusFilter = ref('all');
const tenancies = computed(() => (props.tenancies.data ?? []).filter((tenancy) => {
    const query = search.value.trim().toLowerCase();
    const matchesText = !query || `${tenancy.user.name} ${tenancy.user.email} ${tenancy.room.room_number}`.toLowerCase().includes(query);
    const matchesStatus = statusFilter.value === 'all' || tenancy.status === statusFilter.value;

    return matchesText && matchesStatus;
}));
const activeCount = computed(() => (props.tenancies.data ?? []).filter((tenancy) => tenancy.status === 'active').length);
</script>

<template>
    <Head title="Penghuni" />
    <OwnerWorkspaceLayout active-section="tenants" title="Penghuni" eyebrow="TENANCY REGISTER · 03 / KOST" description="Kelola check-in, riwayat sewa, dan undangan penghuni.">
        <template #actions>
            <Link :href="route('owner.tenant-invitations.create')" class="brutal-button inline-flex min-h-10 items-center gap-2 bg-kost-amber px-3 font-display text-[10px] font-black uppercase sm:px-4"><WorkspaceIcon name="send" class="h-4 w-4" /><span class="hidden sm:inline">Undang penghuni</span><span class="sm:hidden">Undang</span></Link>
            <Link :href="route('owner.tenancies.create')" class="brutal-button inline-flex min-h-10 items-center gap-2 bg-kost-ink px-3 font-display text-[10px] font-black uppercase text-white sm:px-4"><WorkspaceIcon name="plus" class="h-4 w-4" /><span class="hidden sm:inline">Check-in penghuni</span><span class="sm:hidden">Check-in</span></Link>
        </template>

        <section class="grid gap-3 sm:grid-cols-3">
            <div class="brutal-card p-4"><div class="font-data text-[9px] tracking-[.13em] opacity-50">PENGHUNI AKTIF</div><div class="font-display mt-1 text-3xl font-black">{{ activeCount }}</div><div class="mt-1 text-[10px] opacity-55">tinggal di kost saat ini</div></div>
            <div class="brutal-card bg-kost-green p-4 text-white"><div class="font-data text-[9px] tracking-[.13em] opacity-75">CHECK-IN TERBARU</div><div class="font-display mt-2 text-xl font-black">{{ props.tenancies.data?.[0]?.user?.name ?? 'Belum ada' }}</div><div class="mt-1 text-[10px] opacity-75">{{ props.tenancies.data?.[0] ? `Kamar ${props.tenancies.data[0].room.room_number}` : 'Data penghuni akan tampil di sini' }}</div></div>
            <Link :href="route('owner.tenant-invitations.index')" class="brutal-card flex items-center justify-between bg-kost-amber p-4 transition hover:-translate-y-1"><span><span class="font-data block text-[9px] tracking-[.13em] opacity-65">INVITATION DESK</span><span class="font-display mt-1 block text-lg font-black">Lihat undangan</span></span><WorkspaceIcon name="arrowRight" class="h-5 w-5" /></Link>
        </section>

        <section class="brutal-border-heavy brutal-shadow mt-5 bg-kost-paper">
            <div class="flex flex-col gap-3 border-b-[3px] border-kost-ink p-4 sm:flex-row sm:items-center sm:justify-between">
                <div><div class="font-data text-[9px] tracking-[.15em] opacity-50">TENANCY HISTORY · {{ props.tenancies.total ?? props.tenancies.data.length }} RECORD</div><h2 class="font-display mt-1 text-lg font-black">Daftar penyewaan</h2></div>
                <div class="flex gap-2">
                    <label class="brutal-border flex min-h-10 flex-1 items-center gap-2 bg-white px-3 sm:w-60 sm:flex-none"><WorkspaceIcon name="search" class="h-4 w-4 opacity-50" /><span class="sr-only">Cari penghuni</span><input v-model="search" class="min-w-0 flex-1 border-0 bg-transparent p-0 text-xs focus:ring-0" placeholder="Nama, email, kamar…" /></label>
                    <select v-model="statusFilter" class="brutal-border min-h-10 bg-white px-2 text-xs font-bold"><option value="all">Semua</option><option value="active">Aktif</option><option value="ended">Berakhir</option></select>
                </div>
            </div>
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full min-w-[760px] text-left">
                    <thead class="border-b-[3px] border-kost-ink bg-kost-mint font-data text-[9px] tracking-[.13em]"><tr><th class="px-4 py-3">PENGHUNI</th><th class="px-4 py-3">KAMAR</th><th class="px-4 py-3">MULAI</th><th class="px-4 py-3">AKHIR</th><th class="px-4 py-3">SEWA / BULAN</th><th class="px-4 py-3">STATUS</th><th class="px-4 py-3 text-right">DETAIL</th></tr></thead>
                    <tbody>
                        <tr v-for="tenancy in tenancies" :key="tenancy.id" class="border-b border-kost-ink/15 transition hover:bg-kost-mint/40">
                            <td class="px-4 py-3.5"><div class="font-display text-sm font-bold">{{ tenancy.user.name }}</div><div class="text-[10px] opacity-55">{{ tenancy.user.email }}</div></td>
                            <td class="px-4 py-3.5 font-data text-xs font-bold">{{ tenancy.room.room_number }}</td>
                            <td class="px-4 py-3.5 text-xs">{{ formatDate(tenancy.start_date) }}</td>
                            <td class="px-4 py-3.5 text-xs">{{ formatDate(tenancy.end_date) }}</td>
                            <td class="font-data px-4 py-3.5 text-xs font-bold">{{ formatRupiah(tenancy.room.monthly_price) }}</td>
                            <td class="px-4 py-3.5"><StatusBadge :status="tenancy.status" /></td>
                            <td class="px-4 py-3.5 text-right"><Link :href="route('owner.tenancies.show', tenancy.id)" class="font-data text-[9px] font-bold underline underline-offset-4">BUKA →</Link></td>
                        </tr>
                        <tr v-if="!tenancies.length"><td colspan="7" class="px-4 py-12 text-center text-sm opacity-60">Belum ada penyewaan yang cocok dengan filter.</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="space-y-3 p-3 md:hidden">
                <Link v-for="tenancy in tenancies" :key="tenancy.id" :href="route('owner.tenancies.show', tenancy.id)" class="brutal-card block p-3">
                    <div class="flex items-start justify-between gap-3"><div><div class="font-display font-bold">{{ tenancy.user.name }}</div><div class="font-data mt-1 text-[9px] opacity-55">{{ tenancy.user.email }}</div></div><StatusBadge :status="tenancy.status" /></div>
                    <div class="mt-3 flex justify-between border-t border-kost-ink/15 pt-2 text-[10px]"><span>Kamar <b>{{ tenancy.room.room_number }}</b></span><span class="font-data">{{ formatRupiah(tenancy.room.monthly_price) }}</span></div>
                </Link>
                <div v-if="!tenancies.length" class="py-10 text-center text-sm opacity-60">Belum ada penyewaan.</div>
            </div>
            <div class="flex justify-end border-t-2 border-kost-ink p-3"><WorkspacePagination :links="props.tenancies.links" /></div>
        </section>
    </OwnerWorkspaceLayout>
</template>
