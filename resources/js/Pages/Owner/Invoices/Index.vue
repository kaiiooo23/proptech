<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import OwnerWorkspaceLayout from '@/Layouts/OwnerWorkspaceLayout.vue';
import StatusBadge from '@/Components/Owner/StatusBadge.vue';
import WorkspaceIcon from '@/Components/WorkspaceIcon.vue';
import WorkspacePagination from '@/Components/Owner/WorkspacePagination.vue';
import { formatDate, formatRupiah } from '@/formatters';
import { useKostRealtime } from '@/useKostRealtime';

const props = defineProps({ invoices: { type: Object, required: true } });
useKostRealtime('owners', ['invoice', 'payment', 'tenancy'], ['invoices']);
const search = ref('');
const statusFilter = ref('all');
const invoices = computed(() => (props.invoices.data ?? []).filter((invoice) => {
    const query = search.value.trim().toLowerCase();
    const matchesText = !query || `${invoice.tenancy.user.name} ${invoice.tenancy.room.room_number} ${invoice.period_month}`.toLowerCase().includes(query);
    const matchesStatus = statusFilter.value === 'all' || invoice.status === statusFilter.value;

    return matchesText && matchesStatus;
}));
const outstanding = computed(() => (props.invoices.data ?? []).filter((invoice) => ['unpaid', 'partial'].includes(invoice.status)).reduce((sum, invoice) => sum + Number(invoice.total_amount) - invoice.payments.reduce((paid, payment) => paid + Number(payment.amount), 0), 0));
const paidCount = computed(() => (props.invoices.data ?? []).filter((invoice) => invoice.status === 'paid').length);
</script>

<template>
    <Head title="Tagihan" />
    <OwnerWorkspaceLayout active-section="invoices" title="Tagihan" eyebrow="BILLING DESK · 04 / KOST" description="Buat tagihan bulanan dan catat pembayaran penghuni.">
        <template #actions><Link :href="route('owner.invoices.create')" class="brutal-button inline-flex min-h-10 items-center gap-2 bg-kost-ink px-3 font-display text-[10px] font-black uppercase text-white sm:px-4"><WorkspaceIcon name="plus" class="h-4 w-4" /> Buat tagihan</Link></template>
        <section class="grid gap-3 sm:grid-cols-3">
            <div class="brutal-card p-4"><div class="font-data text-[9px] tracking-[.13em] opacity-50">TOTAL TAGIHAN</div><div class="font-display mt-1 text-3xl font-black">{{ props.invoices.total ?? props.invoices.data.length }}</div><div class="mt-1 text-[10px] opacity-55">riwayat semua periode</div></div>
            <div class="brutal-card bg-kost-amber p-4"><div class="font-data text-[9px] tracking-[.13em] opacity-60">SISA BELUM DIBAYAR</div><div class="font-display mt-1 truncate text-2xl font-black">{{ formatRupiah(outstanding) }}</div><div class="mt-1 text-[10px] opacity-65">dari halaman ini</div></div>
            <div class="brutal-card bg-kost-green p-4 text-white"><div class="font-data text-[9px] tracking-[.13em] opacity-75">LUNAS · HALAMAN INI</div><div class="font-display mt-1 text-3xl font-black">{{ paidCount }}</div><div class="mt-1 text-[10px] opacity-75">tagihan terselesaikan</div></div>
        </section>

        <section class="brutal-border-heavy brutal-shadow mt-5 bg-kost-paper">
            <div class="flex flex-col gap-3 border-b-[3px] border-kost-ink p-4 sm:flex-row sm:items-center sm:justify-between"><div><div class="font-data text-[9px] tracking-[.15em] opacity-50">BILLING LEDGER · {{ props.invoices.total ?? props.invoices.data.length }} RECORD</div><h2 class="font-display mt-1 text-lg font-black">Tagihan per periode</h2></div><div class="flex gap-2"><label class="brutal-border flex min-h-10 flex-1 items-center gap-2 bg-white px-3 sm:w-56 sm:flex-none"><WorkspaceIcon name="search" class="h-4 w-4 opacity-50" /><span class="sr-only">Cari tagihan</span><input v-model="search" class="min-w-0 flex-1 border-0 bg-transparent p-0 text-xs focus:ring-0" placeholder="Nama / kamar…" /></label><select v-model="statusFilter" class="brutal-border min-h-10 bg-white px-2 text-xs font-bold"><option value="all">Semua</option><option value="unpaid">Belum bayar</option><option value="partial">Sebagian</option><option value="paid">Lunas</option></select></div></div>
            <div class="hidden overflow-x-auto md:block"><table class="w-full min-w-[800px] text-left"><thead class="border-b-[3px] border-kost-ink bg-kost-mint font-data text-[9px] tracking-[.13em]"><tr><th class="px-4 py-3">PERIODE</th><th class="px-4 py-3">PENGHUNI / KAMAR</th><th class="px-4 py-3">JATUH TEMPO</th><th class="px-4 py-3">TOTAL</th><th class="px-4 py-3">DIBAYAR</th><th class="px-4 py-3">STATUS</th><th class="px-4 py-3 text-right">AKSI</th></tr></thead><tbody>
                <tr v-for="invoice in invoices" :key="invoice.id" class="border-b border-kost-ink/15 transition hover:bg-kost-mint/40"><td class="px-4 py-3.5"><Link :href="route('owner.invoices.show', invoice.id)" class="font-data text-xs font-bold underline decoration-transparent underline-offset-4 hover:decoration-kost-ink">{{ formatDate(invoice.period_month, { month: 'long', year: 'numeric' }) }}</Link></td><td class="px-4 py-3.5"><div class="text-xs font-bold">{{ invoice.tenancy.user.name }}</div><div class="font-data mt-1 text-[9px] opacity-55">KAMAR {{ invoice.tenancy.room.room_number }}</div></td><td class="px-4 py-3.5 text-xs">{{ formatDate(invoice.due_date) }}</td><td class="font-data px-4 py-3.5 text-xs font-bold">{{ formatRupiah(invoice.total_amount) }}</td><td class="font-data px-4 py-3.5 text-xs">{{ formatRupiah(invoice.payments.reduce((sum, payment) => sum + Number(payment.amount), 0)) }}</td><td class="px-4 py-3.5"><StatusBadge :status="invoice.status" /></td><td class="px-4 py-3.5 text-right"><Link :href="route('owner.invoices.show', invoice.id)" class="font-data text-[9px] font-bold underline underline-offset-4">BUKA →</Link></td></tr>
                <tr v-if="!invoices.length"><td colspan="7" class="px-4 py-12 text-center text-sm opacity-60">Tidak ada tagihan yang cocok.</td></tr>
            </tbody></table></div>
            <div class="space-y-3 p-3 md:hidden"><Link v-for="invoice in invoices" :key="invoice.id" :href="route('owner.invoices.show', invoice.id)" class="brutal-card block p-3"><div class="flex items-start justify-between gap-3"><div><div class="font-data text-[9px] opacity-55">{{ formatDate(invoice.period_month, { month: 'long', year: 'numeric' }) }}</div><div class="font-display mt-1 text-sm font-bold">{{ invoice.tenancy.user.name }}</div><div class="text-[10px] opacity-60">Kamar {{ invoice.tenancy.room.room_number }}</div></div><StatusBadge :status="invoice.status" /></div><div class="mt-3 flex justify-between border-t border-kost-ink/15 pt-2"><span class="font-data text-xs font-bold">{{ formatRupiah(invoice.total_amount) }}</span><span class="font-data text-[9px] opacity-55">TEMPO {{ formatDate(invoice.due_date) }}</span></div></Link><div v-if="!invoices.length" class="py-8 text-center text-sm opacity-60">Belum ada tagihan.</div></div>
            <div class="flex justify-end border-t-2 border-kost-ink p-3"><WorkspacePagination :links="props.invoices.links" /></div>
        </section>
    </OwnerWorkspaceLayout>
</template>
