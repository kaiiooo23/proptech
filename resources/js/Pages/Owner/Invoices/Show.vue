<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import OwnerWorkspaceLayout from '@/Layouts/OwnerWorkspaceLayout.vue';
import StatusBadge from '@/Components/Owner/StatusBadge.vue';
import WorkspaceIcon from '@/Components/WorkspaceIcon.vue';
import { formatDate, formatRupiah, utcTimestamp } from '@/formatters';
import { useKostRealtime } from '@/useKostRealtime';

const props = defineProps({ invoice: { type: Object, required: true } });
useKostRealtime('owners', ['invoice', 'payment'], ['invoice']);
const paidAmount = props.invoice.payments.reduce((sum, payment) => sum + Number(payment.amount), 0);
const remainingAmount = Math.max(0, Number(props.invoice.total_amount) - paidAmount);
const paymentForm = useForm({ invoice_id: props.invoice.id, amount: remainingAmount, payment_method: 'bank_transfer', paid_at: utcTimestamp(), reference: '' });

function recordPayment() {
    paymentForm.paid_at = utcTimestamp();
    paymentForm.post(route('owner.payments.store'), { preserveScroll: true });
}
</script>

<template>
    <Head :title="`Tagihan ${formatDate(invoice.period_month, { month: 'long', year: 'numeric' })}`" />
    <OwnerWorkspaceLayout active-section="invoices" title="Rincian tagihan" eyebrow="BILLING LEDGER · DOCUMENT" :description="`${invoice.tenancy.user.name} · Kamar ${invoice.tenancy.room.room_number}`">
        <template #actions><Link v-if="!invoice.payments.length" :href="route('owner.invoices.edit', invoice.id)" class="brutal-button inline-flex min-h-10 items-center gap-2 bg-white px-3 text-xs font-bold"><WorkspaceIcon name="edit" class="h-4 w-4" /> Edit</Link></template>
        <div class="grid gap-5 xl:grid-cols-[minmax(0,1.5fr)_minmax(280px,.7fr)]">
            <article class="brutal-border-heavy brutal-shadow-lg relative overflow-hidden bg-kost-paper p-5 sm:p-7">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b-[3px] border-kost-ink pb-4"><div><div class="font-display text-2xl font-black sm:text-3xl">TAGIHAN SEWA</div><div class="font-data mt-1 text-[9px] opacity-55">TAG-{{ String(invoice.id).padStart(4, '0') }} · DIBUAT {{ formatDate(invoice.created_at) }}</div></div><StatusBadge :status="invoice.status" /></div>
                <div class="mt-5 grid gap-4 sm:grid-cols-3"><div><div class="font-data text-[8px] tracking-[.14em] opacity-50">PENGHUNI</div><div class="font-display mt-1 font-bold">{{ invoice.tenancy.user.name }}</div><div class="mt-1 text-[10px] opacity-60">{{ invoice.tenancy.user.email }}</div></div><div><div class="font-data text-[8px] tracking-[.14em] opacity-50">KAMAR</div><div class="font-display mt-1 font-bold">{{ invoice.tenancy.room.room_number }}</div><div class="mt-1 text-[10px] opacity-60">{{ invoice.tenancy.room.type }}</div></div><div><div class="font-data text-[8px] tracking-[.14em] opacity-50">PERIODE / TEMPO</div><div class="font-display mt-1 font-bold">{{ formatDate(invoice.period_month, { month: 'long', year: 'numeric' }) }}</div><div class="mt-1 text-[10px] opacity-60">{{ formatDate(invoice.due_date) }}</div></div></div>
                <table class="font-data mt-6 w-full text-xs"><thead><tr class="border-y-[3px] border-kost-ink text-[9px] tracking-[.12em]"><th class="py-3 text-left">RINCIAN</th><th class="py-3 text-right">NOMINAL</th></tr></thead><tbody><tr class="border-b border-kost-ink/20"><td class="py-3">Biaya sewa kamar</td><td class="py-3 text-right">{{ formatRupiah(invoice.room_fee) }}</td></tr><tr class="border-b border-kost-ink/20"><td class="py-3">Utilitas listrik / air</td><td class="py-3 text-right">{{ formatRupiah(invoice.utility_fee) }}</td></tr></tbody><tfoot><tr class="border-t-[3px] border-kost-ink"><td class="py-3 font-display font-black">TOTAL TAGIHAN</td><td class="py-3 text-right text-lg font-bold">{{ formatRupiah(invoice.total_amount) }}</td></tr></tfoot></table>
                <div class="mt-5 grid grid-cols-2 gap-3"><div class="brutal-border bg-kost-mint p-3"><div class="font-data text-[8px] tracking-[.12em] opacity-55">SUDAH DIBAYAR</div><div class="font-display mt-1 text-lg font-black">{{ formatRupiah(paidAmount) }}</div></div><div class="brutal-border p-3" :class="remainingAmount ? 'bg-kost-amber' : 'bg-kost-green text-white'"><div class="font-data text-[8px] tracking-[.12em] opacity-65">SISA TAGIHAN</div><div class="font-display mt-1 text-lg font-black">{{ formatRupiah(remainingAmount) }}</div></div></div>
                <div class="mt-6 border-t-[3px] border-kost-ink pt-4"><div class="font-data mb-2 text-[9px] tracking-[.14em] opacity-50">PAYMENT HISTORY · {{ invoice.payments.length }}</div><div v-if="invoice.payments.length" class="divide-y divide-kost-ink/15"><div v-for="payment in invoice.payments" :key="payment.id" class="flex flex-wrap items-center justify-between gap-2 py-2 text-xs"><div><div class="font-bold">{{ formatDate(payment.paid_at) }} · {{ payment.payment_method.replaceAll('_', ' ') }}</div><div class="mt-0.5 text-[10px] opacity-55">Dicatat oleh {{ payment.recorder?.name ?? 'Owner' }}</div></div><div class="font-data font-bold">{{ formatRupiah(payment.amount) }}</div></div></div><div v-else class="py-2 text-xs opacity-55">Belum ada pembayaran.</div></div>
            </article>

            <aside v-if="remainingAmount" class="h-fit space-y-4">
                <form class="brutal-border-heavy brutal-shadow-lg space-y-3 bg-white p-4" @submit.prevent="recordPayment"><div class="border-b-[3px] border-kost-ink pb-3"><div class="font-data text-[9px] tracking-[.15em] opacity-50">PAYMENT RAIL</div><h2 class="font-display mt-1 text-lg font-black">Catat pembayaran</h2></div><label class="block text-[10px] font-bold">Nominal (Rp)<input v-model="paymentForm.amount" type="number" min="1" :max="remainingAmount" required class="brutal-border mt-1.5 min-h-10 w-full bg-kost-paper px-2 font-data text-xs focus:ring-2 focus:ring-kost-green" /><span v-if="paymentForm.errors.amount" class="mt-1 block text-[10px] text-kost-red">{{ paymentForm.errors.amount }}</span></label><label class="block text-[10px] font-bold">Metode<select v-model="paymentForm.payment_method" class="brutal-border mt-1.5 min-h-10 w-full bg-kost-paper px-2 text-xs focus:ring-2 focus:ring-kost-green"><option value="bank_transfer">Transfer bank</option><option value="cash">Tunai</option><option value="e_wallet">E-wallet</option><option value="other">Lainnya</option></select></label><input v-model="paymentForm.paid_at" type="hidden" /><label class="block text-[10px] font-bold">Referensi (opsional)<input v-model="paymentForm.reference" maxlength="255" class="brutal-border mt-1.5 min-h-10 w-full bg-kost-paper px-2 text-xs focus:ring-2 focus:ring-kost-green" /></label><p class="text-[9px] opacity-55">Waktu pembayaran dicatat saat disimpan.</p><button type="submit" class="brutal-button flex min-h-11 w-full items-center justify-center gap-2 bg-kost-green px-3 font-display text-[10px] font-black uppercase text-white" :disabled="paymentForm.processing"><WorkspaceIcon name="check" class="h-4 w-4" />{{ paymentForm.processing ? 'MENYIMPAN…' : 'SIMPAN PEMBAYARAN' }}</button></form>
                <div class="brutal-border-heavy brutal-shadow bg-kost-amber p-4"><div class="font-data text-[9px] tracking-[.14em] opacity-55">INTEGRITY CHECK</div><div class="mt-2 flex justify-between gap-2 text-[10px]"><span>Jumlah diterima</span><span class="font-bold">Tidak melebihi sisa</span></div><div class="mt-1 flex justify-between gap-2 text-[10px]"><span>Total invoice</span><span class="font-bold">Dihitung otomatis</span></div></div>
            </aside>
            <aside v-else class="brutal-border-heavy brutal-shadow-lg flex h-fit flex-col items-center bg-kost-green p-6 text-center text-white"><WorkspaceIcon name="check" class="h-8 w-8" /><h2 class="font-display mt-3 text-xl font-black">Tagihan lunas</h2><p class="mt-1 text-xs opacity-80">Seluruh pembayaran sudah tercatat.</p></aside>
        </div>
    </OwnerWorkspaceLayout>
</template>
