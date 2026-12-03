<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import TenantLedgerLayout from '@/Layouts/TenantLedgerLayout.vue';
import { formatDate, formatRupiah } from '@/formatters';
import { useKostRealtime } from '@/useKostRealtime';
import WorkspacePagination from '@/Components/Owner/WorkspacePagination.vue';

const props = defineProps({ invoices: { type: Object, required: true } });
useKostRealtime('tenants', ['invoice', 'payment', 'tenancy'], ['invoices']);

const search = ref('');
const filter = ref('all');
const invoices = computed(() => (props.invoices.data ?? []).filter((invoice) => {
    const query = search.value.trim().toLowerCase();
    const matchesText = !query || `${invoice.period_month} ${invoice.tenancy.room.room_number}`.toLowerCase().includes(query);
    const matchesStatus = filter.value === 'all' || invoice.status === filter.value;

    return matchesText && matchesStatus;
}));

function paidAmount(invoice) {
    return invoice.payments.reduce((sum, payment) => sum + Number(payment.amount), 0);
}

function outstanding(invoice) {
    return Math.max(0, Number(invoice.total_amount) - paidAmount(invoice));
}
</script>

<template>
    <Head title="Tagihan saya" />
    <TenantLedgerLayout active-section="invoices" title="Tagihan saya" description="Rincian sewa, utilitas, dan riwayat pembayaran Anda.">
        <section class="grid gap-4 md:grid-cols-3">
            <article class="ledger-cell bg-[#ECE0CB] p-5"><div class="font-ledger-label dot text-[9px] text-[#8A6818]">SISA TAGIHAN</div><div class="font-ledger-mono mt-4 text-2xl font-bold">{{ formatRupiah(props.invoices.data.filter((invoice) => ['unpaid', 'partial'].includes(invoice.status)).reduce((sum, invoice) => sum + outstanding(invoice), 0)) }}</div><div class="mt-2 text-[10px] text-[#0A0A0A]/55">akumulasi invoice belum lunas</div></article>
            <article class="ledger-cell bg-[#E6F0EA] p-5"><div class="font-ledger-label dot text-[9px] text-[#2A7A4A]">INVOICE LUNAS</div><div class="font-ledger-display mt-3 text-4xl font-bold">{{ props.invoices.data.filter((invoice) => invoice.status === 'paid').length }}</div><div class="mt-2 text-[10px] text-[#0A0A0A]/55">di halaman ini</div></article>
            <article class="ledger-cell bg-[#DCE6E6] p-5"><div class="font-ledger-label dot text-[9px] text-[#1F4A4E]">KAMAR</div><div class="font-ledger-display mt-3 text-3xl font-bold">{{ props.invoices.data[0]?.tenancy?.room?.room_number ?? '—' }}</div><div class="mt-2 text-[10px] text-[#0A0A0A]/55">{{ props.invoices.data[0]?.tenancy?.room?.type ?? 'Belum ada tagihan' }}</div></article>
        </section>

        <section class="mt-7">
            <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div><div class="font-ledger-label text-[9px] text-[#0A0A0A]/50">PAYMENT HISTORY</div><h2 class="font-ledger-display mt-1 text-2xl font-bold">Ledger pembayaran</h2></div>
                <div class="flex gap-2">
                    <label class="flex min-h-10 items-center gap-2 rounded-[8px] border-2 border-[#0A0A0A] bg-white px-3 sm:w-56"><span class="sr-only">Cari periode</span><input v-model="search" class="min-w-0 flex-1 border-0 bg-transparent p-0 text-xs focus:ring-0" placeholder="Cari periode / kamar…" /></label>
                    <select v-model="filter" class="rounded-[8px] border-2 border-[#0A0A0A] bg-white px-2 text-xs font-bold"><option value="all">Semua status</option><option value="unpaid">Belum dibayar</option><option value="partial">Sebagian</option><option value="paid">Lunas</option></select>
                </div>
            </div>

            <div class="overflow-x-auto border-y-2 border-[#0A0A0A]">
                <div class="grid min-w-[610px] grid-cols-[120px_1fr_130px_120px_110px] gap-3 border-b-2 border-[#0A0A0A] px-3 py-3 font-ledger-label text-[8px] text-[#0A0A0A]/55 sm:grid-cols-[140px_1fr_150px_140px_120px]">
                    <span>PERIODE</span><span>RINCIAN</span><span>JATUH TEMPO</span><span class="text-right">SISA</span><span class="text-right">STATUS</span>
                </div>
                <Link v-for="invoice in invoices" :key="invoice.id" :href="route('tenant.invoices.show', invoice.id)" class="grid min-w-[610px] grid-cols-[120px_1fr_130px_120px_110px] items-center gap-3 border-b border-[#0A0A0A]/15 px-3 py-4 transition hover:bg-[#E8C6B8]/35 sm:grid-cols-[140px_1fr_150px_140px_120px]">
                    <span class="font-ledger-mono text-[10px]">{{ formatDate(invoice.period_month, { day: undefined, month: 'short', year: 'numeric' }) }}</span>
                    <span><span class="block font-ledger-display text-sm font-semibold">Sewa kamar + utilitas</span><span class="font-ledger-mono mt-1 block text-[8px] text-[#0A0A0A]/50">KAMAR {{ invoice.tenancy.room.room_number }}</span></span>
                    <span class="font-ledger-mono text-[9px]">{{ formatDate(invoice.due_date) }}</span>
                    <span class="font-ledger-mono text-right text-xs font-bold">{{ formatRupiah(outstanding(invoice)) }}</span>
                    <span class="font-ledger-label text-right text-[8px]" :class="invoice.status === 'paid' ? 'text-[#2A7A4A]' : invoice.status === 'partial' ? 'text-[#8A6818]' : 'text-[#1F4A4E]'">{{ invoice.status === 'paid' ? 'LUNAS' : invoice.status === 'partial' ? 'SEBAGIAN' : 'MENUNGGU' }}</span>
                </Link>
                <div v-if="!invoices.length" class="p-10 text-center text-sm text-[#0A0A0A]/55">Tidak ada tagihan yang cocok.</div>
            </div>
            <div class="mt-3 flex justify-end"><WorkspacePagination :links="props.invoices.links" /></div>
        </section>
    </TenantLedgerLayout>
</template>
