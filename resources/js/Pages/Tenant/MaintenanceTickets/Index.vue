<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import TenantLedgerLayout from '@/Layouts/TenantLedgerLayout.vue';
import StatusBadge from '@/Components/Owner/StatusBadge.vue';
import WorkspaceIcon from '@/Components/WorkspaceIcon.vue';
import WorkspacePagination from '@/Components/Owner/WorkspacePagination.vue';
import { formatDate } from '@/formatters';
import { useKostRealtime } from '@/useKostRealtime';

const props = defineProps({ tickets: { type: Object, required: true } });
useKostRealtime('tenants', ['ticket', 'tenancy'], ['tickets']);

const search = ref('');
const filter = ref('all');
const tickets = computed(() => (props.tickets.data ?? []).filter((ticket) => {
    const query = search.value.trim().toLowerCase();
    const matchesText = !query || `${ticket.description} ${ticket.tenancy.room.room_number}`.toLowerCase().includes(query);
    const matchesStatus = filter.value === 'all' || ticket.status === filter.value;

    return matchesText && matchesStatus;
}));
</script>

<template>
    <Head title="Komplain saya" />
    <TenantLedgerLayout active-section="tickets" title="Komplain saya" description="Kirim laporan kerusakan dan pantau progres penanganan.">
        <template #actions><Link :href="route('tenant.maintenance-tickets.create')" class="flex min-h-10 items-center gap-2 rounded-[9px] border-2 border-[#0A0A0A] bg-[#1F4A4E] px-3 font-ledger-display text-[10px] font-bold uppercase text-[#F5EFE6] hover:bg-[#2A7A4A]"><WorkspaceIcon name="plus" class="h-4 w-4" /> Lapor kerusakan</Link></template>
        <section class="grid gap-4 sm:grid-cols-3">
            <article class="ledger-cell bg-[#DCE6E6] p-4"><div class="font-ledger-label text-[8px] text-[#1F4A4E]">TOTAL LAPORAN</div><div class="font-ledger-display mt-2 text-3xl font-bold">{{ props.tickets.total ?? props.tickets.data.length }}</div></article>
            <article class="ledger-cell bg-[#ECE0CB] p-4"><div class="font-ledger-label text-[8px] text-[#8A6818]">SEDANG DIPROSES</div><div class="font-ledger-display mt-2 text-3xl font-bold">{{ props.tickets.data.filter((ticket) => ticket.status === 'in_progress').length }}</div></article>
            <article class="ledger-cell bg-[#E6F0EA] p-4"><div class="font-ledger-label text-[8px] text-[#2A7A4A]">SELESAI</div><div class="font-ledger-display mt-2 text-3xl font-bold">{{ props.tickets.data.filter((ticket) => ticket.status === 'resolved').length }}</div></article>
        </section>

        <section class="mt-7">
            <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"><div><div class="font-ledger-label text-[9px] text-[#0A0A0A]/50">MAINTENANCE HISTORY</div><h2 class="font-ledger-display mt-1 text-2xl font-bold">Laporan perawatan</h2></div><div class="flex gap-2"><label class="flex min-h-10 items-center gap-2 rounded-[8px] border-2 border-[#0A0A0A] bg-white px-3 sm:w-56"><span class="sr-only">Cari laporan</span><input v-model="search" class="min-w-0 flex-1 border-0 bg-transparent p-0 text-xs focus:ring-0" placeholder="Cari isi laporan…" /></label><select v-model="filter" class="min-h-10 rounded-[8px] border-2 border-[#0A0A0A] bg-white px-2 text-xs"><option value="all">Semua</option><option value="open">Baru</option><option value="in_progress">Diproses</option><option value="resolved">Selesai</option></select></div></div>
            <div class="overflow-x-auto border-y-2 border-[#0A0A0A]"><div class="grid min-w-[570px] grid-cols-[minmax(0,1fr)_110px_120px_110px] gap-3 border-b-2 border-[#0A0A0A] bg-[#F5EFE6] px-3 py-3 font-ledger-label text-[8px] text-[#0A0A0A]/55 sm:grid-cols-[minmax(0,1fr)_130px_140px_120px]"><span>LAPORAN</span><span>KAMAR</span><span>TANGGAL</span><span class="text-right">STATUS</span></div>
                <Link v-for="ticket in tickets" :key="ticket.id" :href="route('tenant.maintenance-tickets.show', ticket.id)" class="grid min-w-[570px] grid-cols-[minmax(0,1fr)_110px_120px_110px] items-center gap-3 border-b border-[#0A0A0A]/15 px-3 py-4 transition hover:bg-[#E8C6B8]/25 sm:grid-cols-[minmax(0,1fr)_130px_140px_120px]"><span><span class="block line-clamp-1 font-ledger-display text-sm font-semibold">{{ ticket.description }}</span><span v-if="ticket.photo_path" class="font-ledger-label mt-1 block text-[8px] text-[#1F4A4E]">FOTO TERLAMPIR</span></span><span class="font-ledger-mono text-[10px]">{{ ticket.tenancy.room.room_number }}</span><span class="font-ledger-mono text-[9px]">{{ formatDate(ticket.created_at) }}</span><span class="text-right"><StatusBadge :status="ticket.status" /></span></Link>
                <div v-if="!tickets.length" class="p-10 text-center"><div class="font-ledger-display text-lg font-bold">Belum ada laporan.</div><p class="mt-1 text-xs text-[#0A0A0A]/55">Jika ada kerusakan, kirim laporan agar Ibu Kos dapat menindaklanjuti.</p></div>
            </div>
            <div class="mt-3 flex justify-end"><WorkspacePagination :links="props.tickets.links" /></div>
        </section>
    </TenantLedgerLayout>
</template>
