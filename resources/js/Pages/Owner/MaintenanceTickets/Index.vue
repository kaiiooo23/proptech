<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import OwnerWorkspaceLayout from '@/Layouts/OwnerWorkspaceLayout.vue';
import StatusBadge from '@/Components/Owner/StatusBadge.vue';
import WorkspaceIcon from '@/Components/WorkspaceIcon.vue';
import WorkspacePagination from '@/Components/Owner/WorkspacePagination.vue';
import { formatDate } from '@/formatters';
import { useKostRealtime } from '@/useKostRealtime';

const props = defineProps({ tickets: { type: Object, required: true } });
useKostRealtime('owners', ['ticket', 'tenancy'], ['tickets']);
const search = ref('');
const filter = ref('active');
const tickets = computed(() => (props.tickets.data ?? []).filter((ticket) => {
    const query = search.value.trim().toLowerCase();
    const matchesText = !query || `${ticket.description} ${ticket.tenancy.user.name} ${ticket.tenancy.room.room_number}`.toLowerCase().includes(query);
    const matchesFilter = filter.value === 'all' || (filter.value === 'active' ? ticket.status !== 'resolved' : ticket.status === filter.value);

    return matchesText && matchesFilter;
}));
const urgentCount = computed(() => (props.tickets.data ?? []).filter((ticket) => ['urgent', 'high'].includes(ticket.urgency_level) && ticket.status !== 'resolved').length);
</script>

<template>
    <Head title="Komplain perawatan" />
    <OwnerWorkspaceLayout active-section="tickets" title="Komplain perawatan" eyebrow="MAINTENANCE INBOX · 05 / KOST" description="Pantau urgensi, tindak lanjuti, dan tutup laporan penghuni.">
        <section class="grid grid-cols-2 gap-3 sm:grid-cols-3">
            <div class="brutal-card p-4"><div class="font-data text-[9px] tracking-[.13em] opacity-50">ANTREAN AKTIF</div><div class="font-display mt-1 text-3xl font-black">{{ props.tickets.data.filter((ticket) => ticket.status !== 'resolved').length }}</div><div class="mt-1 text-[10px] opacity-55">di halaman ini</div></div>
            <div class="brutal-card bg-kost-red p-4 text-white"><div class="font-data text-[9px] tracking-[.13em] opacity-75">URGENT / HIGH</div><div class="font-display mt-1 text-3xl font-black">{{ urgentCount }}</div><div class="mt-1 text-[10px] opacity-75">butuh perhatian cepat</div></div>
            <div class="brutal-card hidden bg-kost-green p-4 text-white sm:block"><div class="font-data text-[9px] tracking-[.13em] opacity-75">SELESAI</div><div class="font-display mt-1 text-3xl font-black">{{ props.tickets.data.filter((ticket) => ticket.status === 'resolved').length }}</div><div class="mt-1 text-[10px] opacity-75">di halaman ini</div></div>
        </section>

        <section class="brutal-border-heavy brutal-shadow mt-5 bg-kost-paper">
            <div class="flex flex-col gap-3 border-b-[3px] border-kost-ink p-4 sm:flex-row sm:items-center sm:justify-between"><div><div class="font-data text-[9px] tracking-[.15em] opacity-50">REPAIR QUEUE · {{ props.tickets.total ?? props.tickets.data.length }} REPORT</div><h2 class="font-display mt-1 text-lg font-black">Laporan penghuni</h2></div><div class="flex gap-2"><label class="brutal-border flex min-h-10 flex-1 items-center gap-2 bg-white px-3 sm:w-56 sm:flex-none"><WorkspaceIcon name="search" class="h-4 w-4 opacity-50" /><span class="sr-only">Cari laporan</span><input v-model="search" class="min-w-0 flex-1 border-0 bg-transparent p-0 text-xs focus:ring-0" placeholder="Penghuni / kamar…" /></label><select v-model="filter" class="brutal-border min-h-10 bg-white px-2 text-xs font-bold"><option value="active">Aktif</option><option value="all">Semua status</option><option value="open">Baru</option><option value="in_progress">Diproses</option><option value="resolved">Selesai</option></select></div></div>
            <div class="hidden overflow-x-auto md:block"><table class="w-full min-w-[800px] text-left"><thead class="border-b-[3px] border-kost-ink bg-kost-mint font-data text-[9px] tracking-[.13em]"><tr><th class="px-4 py-3">LAPORAN</th><th class="px-4 py-3">PENGHUNI / KAMAR</th><th class="px-4 py-3">URGENSI</th><th class="px-4 py-3">DILAPORKAN</th><th class="px-4 py-3">STATUS</th><th class="px-4 py-3 text-right">AKSI</th></tr></thead><tbody>
                <tr v-for="ticket in tickets" :key="ticket.id" class="border-b border-kost-ink/15 transition hover:bg-kost-mint/40"><td class="max-w-[320px] px-4 py-3.5"><Link :href="route('owner.maintenance-tickets.show', ticket.id)" class="line-clamp-2 text-xs font-bold underline decoration-transparent underline-offset-4 hover:decoration-kost-ink">{{ ticket.description }}</Link><div v-if="ticket.photo_path" class="font-data mt-1 text-[8px] font-bold tracking-[.08em] text-kost-green">▣ FOTO TERLAMPIR</div></td><td class="px-4 py-3.5"><div class="text-xs font-bold">{{ ticket.tenancy.user.name }}</div><div class="font-data mt-1 text-[9px] opacity-55">KAMAR {{ ticket.tenancy.room.room_number }}</div></td><td class="px-4 py-3.5"><StatusBadge :status="ticket.urgency_level" /></td><td class="px-4 py-3.5 text-xs">{{ formatDate(ticket.created_at) }}</td><td class="px-4 py-3.5"><StatusBadge :status="ticket.status" /></td><td class="px-4 py-3.5 text-right"><Link :href="route('owner.maintenance-tickets.show', ticket.id)" class="font-data text-[9px] font-bold underline underline-offset-4">TINDAK →</Link></td></tr>
                <tr v-if="!tickets.length"><td colspan="6" class="px-4 py-12 text-center text-sm opacity-60">Tidak ada laporan untuk filter ini.</td></tr>
            </tbody></table></div>
            <div class="space-y-3 p-3 md:hidden"><Link v-for="ticket in tickets" :key="ticket.id" :href="route('owner.maintenance-tickets.show', ticket.id)" class="brutal-card block p-3"><div class="flex items-start justify-between gap-2"><div class="min-w-0"><div class="line-clamp-2 text-xs font-bold">{{ ticket.description }}</div><div class="mt-1 truncate text-[10px] opacity-60">{{ ticket.tenancy.user.name }} · Kamar {{ ticket.tenancy.room.room_number }}</div></div><StatusBadge :status="ticket.urgency_level" /></div><div class="mt-3 flex items-center justify-between border-t border-kost-ink/15 pt-2"><span class="font-data text-[9px] opacity-55">{{ formatDate(ticket.created_at) }}</span><StatusBadge :status="ticket.status" /></div></Link><div v-if="!tickets.length" class="py-8 text-center text-sm opacity-60">Tidak ada laporan.</div></div>
            <div class="flex justify-end border-t-2 border-kost-ink p-3"><WorkspacePagination :links="props.tickets.links" /></div>
        </section>
    </OwnerWorkspaceLayout>
</template>
