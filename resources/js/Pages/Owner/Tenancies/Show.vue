<script setup>
import { Head, Link } from '@inertiajs/vue3';
import OwnerWorkspaceLayout from '@/Layouts/OwnerWorkspaceLayout.vue';
import StatusBadge from '@/Components/Owner/StatusBadge.vue';
import WorkspaceIcon from '@/Components/WorkspaceIcon.vue';
import { formatDate, formatRupiah } from '@/formatters';
import { useKostRealtime } from '@/useKostRealtime';

defineProps({ tenancy: { type: Object, required: true } });
useKostRealtime('owners', ['tenancy', 'invoice', 'payment', 'ticket'], ['tenancy']);
</script>

<template>
    <Head :title="`Penyewaan ${tenancy.user.name}`" />
    <OwnerWorkspaceLayout active-section="tenants" :title="tenancy.user.name" eyebrow="TENANCY FILE · DETAIL PENGHUNI" :description="`${tenancy.user.email} · Kamar ${tenancy.room.room_number}`">
        <template #actions><Link v-if="tenancy.status === 'active'" :href="route('owner.tenancies.edit', tenancy.id)" class="brutal-button inline-flex min-h-10 items-center gap-2 bg-kost-red px-3 font-display text-[10px] font-black uppercase text-white"><WorkspaceIcon name="close" class="h-4 w-4" /> Check-out</Link></template>
        <div class="grid gap-5 xl:grid-cols-[minmax(0,.85fr)_minmax(0,1.15fr)]">
            <section class="brutal-border-heavy brutal-shadow-lg bg-kost-paper p-5 sm:p-7">
                <div class="flex items-start justify-between gap-3 border-b-[3px] border-kost-ink pb-4"><div><div class="font-data text-[9px] tracking-[.16em] opacity-50">TENANCY / {{ String(tenancy.id).padStart(4, '0') }}</div><h2 class="font-display mt-1 text-2xl font-black">Informasi sewa</h2></div><StatusBadge :status="tenancy.status" /></div>
                <div class="mt-5 grid grid-cols-2 gap-4">
                    <div class="border-b border-kost-ink/20 pb-3"><div class="font-data text-[9px] opacity-50">PENGHUNI</div><div class="mt-1 text-sm font-bold">{{ tenancy.user.name }}</div><div class="mt-1 text-[10px] opacity-60">{{ tenancy.user.email }}</div><div v-if="tenancy.tenant_phone" class="mt-1 text-[10px] opacity-60">{{ tenancy.tenant_phone }}</div></div>
                    <div class="border-b border-kost-ink/20 pb-3"><div class="font-data text-[9px] opacity-50">UNIT</div><div class="mt-1 font-display text-xl font-black">{{ tenancy.room.room_number }}</div><div class="mt-1 text-[10px] opacity-60">{{ tenancy.room.type }}</div></div>
                    <div class="border-b border-kost-ink/20 pb-3"><div class="font-data text-[9px] opacity-50">MASA SEWA</div><div class="mt-1 text-xs font-bold">{{ formatDate(tenancy.start_date) }} — {{ formatDate(tenancy.end_date) }}</div></div>
                    <div class="border-b border-kost-ink/20 pb-3"><div class="font-data text-[9px] opacity-50">HARGA / BULAN</div><div class="font-data mt-1 text-sm font-bold">{{ formatRupiah(tenancy.room.monthly_price) }}</div></div>
                </div>
                <div class="mt-5 flex flex-wrap gap-2"><Link :href="route('owner.invoices.create', { tenancy_id: tenancy.id })" class="brutal-button inline-flex min-h-10 items-center gap-2 bg-kost-green px-3 font-display text-[10px] font-black uppercase text-white"><WorkspaceIcon name="receipt" class="h-4 w-4" /> Buat tagihan</Link></div>
            </section>

            <section class="space-y-5">
                <article class="brutal-border-heavy brutal-shadow bg-kost-paper">
                    <div class="flex items-center justify-between border-b-[3px] border-kost-ink bg-kost-mint p-4"><div><div class="font-data text-[9px] tracking-[.15em] opacity-50">BILLING HISTORY</div><h2 class="font-display mt-1 text-lg font-black">Tagihan penghuni</h2></div><span class="font-data text-xs font-bold">{{ tenancy.invoices.length }}</span></div>
                    <div v-if="tenancy.invoices.length" class="divide-y divide-kost-ink/15">
                        <Link v-for="invoice in tenancy.invoices" :key="invoice.id" :href="route('owner.invoices.show', invoice.id)" class="flex items-center justify-between gap-3 p-4 hover:bg-kost-mint/40"><div><div class="font-display text-sm font-bold">{{ formatDate(invoice.period_month) }}</div><div class="font-data mt-1 text-[9px] opacity-55">JATUH TEMPO {{ formatDate(invoice.due_date) }}</div></div><div class="text-right"><div class="font-data text-xs font-bold">{{ formatRupiah(invoice.total_amount) }}</div><div class="mt-1"><StatusBadge :status="invoice.status" /></div></div></Link>
                    </div>
                    <div v-else class="p-5 text-center text-xs opacity-60">Belum ada tagihan.</div>
                </article>
                <article class="brutal-border-heavy brutal-shadow bg-kost-paper">
                    <div class="flex items-center justify-between border-b-[3px] border-kost-ink bg-kost-amber p-4"><div><div class="font-data text-[9px] tracking-[.15em] opacity-55">MAINTENANCE HISTORY</div><h2 class="font-display mt-1 text-lg font-black">Komplain</h2></div><span class="font-data text-xs font-bold">{{ tenancy.maintenance_tickets.length }}</span></div>
                    <div v-if="tenancy.maintenance_tickets.length" class="divide-y divide-kost-ink/15"><div v-for="ticket in tenancy.maintenance_tickets" :key="ticket.id" class="flex items-center justify-between gap-3 p-4"><div class="min-w-0"><div class="truncate text-xs font-bold">{{ ticket.description }}</div><div class="font-data mt-1 text-[9px] opacity-55">{{ formatDate(ticket.created_at) }}</div></div><StatusBadge :status="ticket.status" /></div></div>
                    <div v-else class="p-5 text-center text-xs opacity-60">Belum ada komplain.</div>
                </article>
            </section>
        </div>
    </OwnerWorkspaceLayout>
</template>
