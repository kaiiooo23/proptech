<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import OwnerWorkspaceLayout from '@/Layouts/OwnerWorkspaceLayout.vue';
import StatusBadge from '@/Components/Owner/StatusBadge.vue';
import WorkspaceIcon from '@/Components/WorkspaceIcon.vue';
import { formatDate } from '@/formatters';
import { useKostRealtime } from '@/useKostRealtime';

const props = defineProps({ ticket: { type: Object, required: true } });
useKostRealtime('owners', ['ticket'], ['ticket']);
const form = useForm({ status: props.ticket.status, urgency_level: props.ticket.urgency_level, technician_category: props.ticket.technician_category ?? 'general', resolution_notes: props.ticket.resolution_notes ?? '' });

function submit() {
    form.patch(route('owner.maintenance-tickets.update', props.ticket.id));
}
</script>

<template>
    <Head title="Detail komplain" />
    <OwnerWorkspaceLayout active-section="tickets" title="Detail komplain" eyebrow="MAINTENANCE INBOX · CASE FILE" :description="`${ticket.tenancy.user.name} · Kamar ${ticket.tenancy.room.room_number}`">
        <template #actions><Link :href="route('owner.maintenance-tickets.index')" class="brutal-button inline-flex min-h-10 items-center gap-2 bg-white px-3 text-xs font-bold"><WorkspaceIcon name="arrowRight" class="h-4 w-4 rotate-180" /> Antrean komplain</Link></template>
        <div class="grid gap-5 xl:grid-cols-[minmax(0,1.2fr)_minmax(300px,.8fr)]">
            <article class="brutal-border-heavy brutal-shadow-lg bg-kost-paper p-5 sm:p-7">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b-[3px] border-kost-ink pb-4"><div><div class="font-data text-[9px] tracking-[.16em] opacity-50">COM-{{ String(ticket.id).padStart(4, '0') }} · {{ formatDate(ticket.created_at) }}</div><h2 class="font-display mt-2 text-xl font-black">Laporan kerusakan</h2></div><StatusBadge :status="ticket.status" /></div>
                <div class="mt-5 grid gap-3 sm:grid-cols-3"><div class="brutal-border bg-kost-mint p-3"><div class="font-data text-[8px] opacity-50">PENGHUNI</div><div class="mt-1 truncate text-xs font-bold">{{ ticket.tenancy.user.name }}</div></div><div class="brutal-border bg-white p-3"><div class="font-data text-[8px] opacity-50">KAMAR</div><div class="font-display mt-1 text-lg font-black">{{ ticket.tenancy.room.room_number }}</div></div><div class="brutal-border bg-white p-3"><div class="font-data text-[8px] opacity-50">URGENSI</div><div class="mt-1"><StatusBadge :status="ticket.urgency_level" /></div></div></div>
                <div class="mt-5 border-y-[3px] border-kost-ink py-4"><div class="font-data text-[9px] tracking-[.14em] opacity-50">DESKRIPSI PENGHUNI</div><p class="mt-2 whitespace-pre-line text-sm leading-relaxed">{{ ticket.description }}</p></div>
                <div v-if="ticket.photo_path" class="mt-5"><div class="font-data mb-2 text-[9px] tracking-[.14em] opacity-50">FOTO PENDUKUNG · PRIVATE FILE</div><a :href="route('owner.maintenance-tickets.photo', ticket.id)" target="_blank" rel="noreferrer" class="block overflow-hidden border-[3px] border-kost-ink bg-kost-mint"><img :src="route('owner.maintenance-tickets.photo', ticket.id)" alt="Foto kerusakan yang dilaporkan penghuni" class="max-h-[420px] w-full object-contain transition-transform duration-300 hover:scale-[1.015]" /></a></div>
                <div class="mt-5 grid gap-3 sm:grid-cols-3"><div class="border-t-2 border-kost-ink/20 pt-2"><div class="font-data text-[8px] opacity-50">DIBUAT</div><div class="mt-1 text-[11px] font-bold">{{ formatDate(ticket.created_at) }}</div></div><div class="border-t-2 border-kost-ink/20 pt-2"><div class="font-data text-[8px] opacity-50">TEKNISI</div><div class="mt-1 text-[11px] font-bold">{{ ticket.technician_category ?? 'Belum dipilih' }}</div></div><div class="border-t-2 border-kost-ink/20 pt-2"><div class="font-data text-[8px] opacity-50">SELESAI</div><div class="mt-1 text-[11px] font-bold">{{ formatDate(ticket.resolved_at) }}</div></div></div>
            </article>

            <form class="brutal-border-heavy brutal-shadow-lg h-fit space-y-4 bg-white p-4 sm:p-5" @submit.prevent="submit">
                <div class="border-b-[3px] border-kost-ink pb-3"><div class="font-data text-[9px] tracking-[.15em] opacity-50">ACTION RAIL</div><h2 class="font-display mt-1 text-xl font-black">Tindak lanjuti</h2></div>
                <label class="block text-xs font-bold">Status penanganan<select v-model="form.status" class="brutal-border mt-1.5 min-h-11 w-full bg-kost-paper px-3 text-sm focus:ring-2 focus:ring-kost-green"><option value="open">Baru</option><option value="in_progress">Sedang diproses</option><option value="resolved">Selesai</option></select><span v-if="form.errors.status" class="mt-1 block text-[10px] text-kost-red">{{ form.errors.status }}</span></label>
                <label class="block text-xs font-bold">Prioritas<select v-model="form.urgency_level" class="brutal-border mt-1.5 min-h-11 w-full bg-kost-paper px-3 text-sm focus:ring-2 focus:ring-kost-green"><option value="low">Rendah</option><option value="normal">Normal</option><option value="high">Tinggi</option><option value="urgent">Urgent</option></select></label>
                <label class="block text-xs font-bold">Kategori teknisi<select v-model="form.technician_category" class="brutal-border mt-1.5 min-h-11 w-full bg-kost-paper px-3 text-sm focus:ring-2 focus:ring-kost-green"><option value="plumbing">Plumbing</option><option value="electrical">Kelistrikan</option><option value="furniture">Furnitur</option><option value="general">Umum</option><option value="other">Lainnya</option></select></label>
                <label class="block text-xs font-bold">Catatan penanganan<textarea v-model="form.resolution_notes" rows="4" maxlength="5000" placeholder="Contoh: Teknisi dijadwalkan besok pukul 09.00…" class="brutal-border mt-1.5 w-full resize-y bg-kost-paper px-3 py-2 text-sm focus:ring-2 focus:ring-kost-green" /><span v-if="form.errors.resolution_notes" class="mt-1 block text-[10px] text-kost-red">{{ form.errors.resolution_notes }}</span></label>
                <div class="brutal-border bg-kost-mint p-3"><div class="font-data text-[8px] tracking-[.12em] opacity-55">NOTIFIKASI</div><div class="mt-1 text-[10px]">Penghuni menerima email dan notifikasi saat status diperbarui.</div></div>
                <button type="submit" class="brutal-button flex min-h-12 w-full items-center justify-center gap-2 bg-kost-green px-3 font-display text-xs font-black uppercase text-white" :disabled="form.processing"><WorkspaceIcon name="check" class="h-4 w-4" />{{ form.processing ? 'MENYIMPAN…' : 'SIMPAN PERUBAHAN' }}</button>
            </form>
        </div>
    </OwnerWorkspaceLayout>
</template>
