<script setup>
import { Head, Link } from '@inertiajs/vue3';
import TenantLedgerLayout from '@/Layouts/TenantLedgerLayout.vue';
import StatusBadge from '@/Components/Owner/StatusBadge.vue';
import WorkspaceIcon from '@/Components/WorkspaceIcon.vue';
import { formatDate, whatsappLink } from '@/formatters';
import { useKostRealtime } from '@/useKostRealtime';

const props = defineProps({ ticket: { type: Object, required: true } });
useKostRealtime('tenants', ['ticket'], ['ticket']);

const ownerPhone = props.ticket.tenancy.room.property.phone ?? props.ticket.tenancy.room.property.owner?.phone;
const contactUrl = whatsappLink(ownerPhone, `Halo Ibu Kos, saya ${props.ticket.tenancy.user.name} dari kamar ${props.ticket.tenancy.room.room_number} ingin menanyakan komplain perawatan saya.`);
</script>

<template>
    <Head title="Status komplain" />
    <TenantLedgerLayout active-section="tickets" title="Status komplain" :description="`${ticket.tenancy.room.property.name} · Kamar ${ticket.tenancy.room.room_number}`">
        <template #actions><Link :href="route('tenant.maintenance-tickets.index')" class="rounded-[8px] border-2 border-[#0A0A0A] bg-white px-3 py-2 font-ledger-display text-[10px] font-bold uppercase">Semua laporan</Link></template>
        <div class="grid gap-5 lg:grid-cols-[minmax(0,1.15fr)_minmax(260px,.85fr)]">
            <article class="ledger-cell bg-[#F5EFE6] p-5 sm:p-7">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b-2 border-[#0A0A0A] pb-4"><div><div class="font-ledger-label text-[9px] text-[#0A0A0A]/50">COMPLAINT · {{ String(ticket.id).padStart(4, '0') }}</div><h2 class="font-ledger-display mt-1 text-2xl font-bold">Laporan kerusakan</h2></div><StatusBadge :status="ticket.status" /></div>
                <div class="mt-5 grid grid-cols-2 gap-4"><div><div class="font-ledger-label text-[8px] text-[#0A0A0A]/50">DILAPORKAN</div><div class="font-ledger-mono mt-1 text-xs">{{ formatDate(ticket.created_at) }}</div></div><div><div class="font-ledger-label text-[8px] text-[#0A0A0A]/50">URGENSI</div><div class="mt-1"><StatusBadge :status="ticket.urgency_level" /></div></div></div>
                <div class="mt-5 border-y-2 border-[#0A0A0A] py-4"><div class="font-ledger-label text-[9px] text-[#0A0A0A]/50">DESKRIPSI</div><p class="mt-2 whitespace-pre-line text-sm leading-relaxed">{{ ticket.description }}</p></div>
                <div v-if="ticket.photo_path" class="mt-5"><div class="font-ledger-label mb-2 text-[9px] text-[#0A0A0A]/50">FOTO PENDUKUNG</div><a :href="route('tenant.maintenance-tickets.photo', ticket.id)" target="_blank" rel="noopener noreferrer" class="block overflow-hidden rounded-[8px] border-2 border-[#0A0A0A] bg-white"><img :src="route('tenant.maintenance-tickets.photo', ticket.id)" alt="Foto kerusakan yang dilaporkan" class="max-h-80 w-full object-contain" /></a></div>
                <div v-if="ticket.resolution_notes" class="mt-5 rounded-[8px] border-2 border-[#0A0A0A] bg-[#E6F0EA] p-4"><div class="font-ledger-label text-[9px] text-[#2A7A4A]">CATATAN DARI IBU KOS</div><p class="mt-2 whitespace-pre-line text-sm">{{ ticket.resolution_notes }}</p></div>
            </article>
            <aside class="space-y-4">
                <article class="ledger-cell bg-[#DCE6E6] p-5"><div class="font-ledger-label text-[9px] text-[#1F4A4E]">PROGRES PENANGANAN</div><div class="mt-4 flex items-center gap-2"><span class="flex h-8 w-8 items-center justify-center rounded-full border-2 border-[#0A0A0A] bg-[#2A7A4A] text-white"><WorkspaceIcon name="check" class="h-4 w-4" /></span><span class="h-0.5 flex-1 bg-[#0A0A0A]"></span><span class="flex h-8 w-8 items-center justify-center rounded-full border-2 border-[#0A0A0A]" :class="ticket.status !== 'open' ? 'bg-[#2A7A4A] text-white' : 'bg-white'"><WorkspaceIcon :name="ticket.status !== 'open' ? 'check' : 'clock'" class="h-4 w-4" /></span><span class="h-0.5 flex-1 bg-[#0A0A0A]"></span><span class="flex h-8 w-8 items-center justify-center rounded-full border-2 border-[#0A0A0A]" :class="ticket.status === 'resolved' ? 'bg-[#2A7A4A] text-white' : 'bg-white'"><WorkspaceIcon :name="ticket.status === 'resolved' ? 'check' : 'wrench'" class="h-4 w-4" /></span></div><div class="mt-3 grid grid-cols-3 text-center font-ledger-label text-[7px] text-[#0A0A0A]/60"><span>TERKIRIM</span><span>DIPROSES</span><span>SELESAI</span></div><div class="mt-4 border-t border-[#0A0A0A]/20 pt-3 text-xs">Status sekarang: <span class="font-bold">{{ ticket.status === 'open' ? 'Menunggu ditangani' : ticket.status === 'in_progress' ? 'Sedang diproses' : 'Selesai' }}</span></div></article>
                <a v-if="contactUrl" :href="contactUrl" target="_blank" rel="noopener noreferrer" class="flex min-h-11 items-center justify-center gap-2 rounded-[9px] border-2 border-[#0A0A0A] bg-[#1F4A4E] px-3 font-ledger-display text-[10px] font-bold uppercase tracking-wider text-[#F5EFE6] hover:bg-[#2A7A4A]"><WorkspaceIcon name="send" class="h-4 w-4" />Hubungi Ibu Kos via WhatsApp</a>
            </aside>
        </div>
    </TenantLedgerLayout>
</template>
