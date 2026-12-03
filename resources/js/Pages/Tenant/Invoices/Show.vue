<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import TenantLedgerLayout from '@/Layouts/TenantLedgerLayout.vue';
import WorkspaceIcon from '@/Components/WorkspaceIcon.vue';
import StatusBadge from '@/Components/Owner/StatusBadge.vue';
import { formatDate, formatRupiah, whatsappLink } from '@/formatters';
import { useKostRealtime } from '@/useKostRealtime';

const props = defineProps({ invoice: { type: Object, required: true } });
useKostRealtime('tenants', ['invoice', 'payment'], ['invoice']);

const paidAmount = computed(() => props.invoice.payments.reduce((sum, payment) => sum + Number(payment.amount), 0));
const remainingAmount = computed(() => Math.max(0, Number(props.invoice.total_amount) - paidAmount.value));
const ownerPhone = computed(() => props.invoice.tenancy.room.property.phone ?? props.invoice.tenancy.room.property.owner?.phone ?? null);
const whatsappUrl = computed(() => whatsappLink(
    ownerPhone.value,
    `Halo Ibu Kos, saya ${props.invoice.tenancy.user.name} dari kamar ${props.invoice.tenancy.room.room_number} ingin konfirmasi pembayaran tagihan ${formatDate(props.invoice.period_month, { day: undefined, month: 'long', year: 'numeric' })} sebesar ${formatRupiah(remainingAmount.value)}.`,
));
</script>

<template>
    <Head title="Rincian tagihan" />
    <TenantLedgerLayout active-section="invoices" title="Rincian tagihan" :description="`${invoice.tenancy.room.property.name} · Kamar ${invoice.tenancy.room.room_number}`">
        <template #actions><Link :href="route('tenant.invoices.index')" class="flex min-h-10 items-center gap-2 rounded-[8px] border-2 border-[#0A0A0A] bg-white px-3 font-ledger-display text-[10px] font-bold uppercase hover:bg-[#E8C6B8]"><WorkspaceIcon name="arrowRight" class="h-4 w-4 rotate-180" /> Semua tagihan</Link></template>
        <div class="grid gap-5 xl:grid-cols-[minmax(0,1.25fr)_minmax(270px,.75fr)]">
            <article class="ledger-cell bg-[#F5EFE6] p-5 sm:p-7">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b-2 border-[#0A0A0A] pb-4"><div><div class="font-ledger-label text-[9px] text-[#0A0A0A]/50">INVOICE · {{ String(invoice.id).padStart(4, '0') }}</div><h2 class="font-ledger-display mt-1 text-2xl font-bold">Tagihan {{ formatDate(invoice.period_month, { day: undefined, month: 'long', year: 'numeric' }) }}</h2></div><StatusBadge :status="invoice.status" /></div>
                <div class="mt-5 grid grid-cols-2 gap-4 sm:grid-cols-3"><div><div class="font-ledger-label text-[8px] text-[#0A0A0A]/50">PENGHUNI</div><div class="mt-1 text-xs font-semibold">{{ invoice.tenancy.user.name }}</div></div><div><div class="font-ledger-label text-[8px] text-[#0A0A0A]/50">KAMAR</div><div class="font-ledger-display mt-1 text-lg font-bold">{{ invoice.tenancy.room.room_number }}</div></div><div class="col-span-2 sm:col-span-1"><div class="font-ledger-label text-[8px] text-[#0A0A0A]/50">JATUH TEMPO</div><div class="font-ledger-mono mt-1 text-xs font-semibold">{{ formatDate(invoice.due_date) }}</div></div></div>
                <div class="mt-6 border-y-2 border-[#0A0A0A] font-ledger-mono text-xs"><div class="flex justify-between gap-3 border-b border-[#0A0A0A]/20 py-3"><span>SEWA KAMAR</span><span>{{ formatRupiah(invoice.room_fee) }}</span></div><div class="flex justify-between gap-3 border-b border-[#0A0A0A]/20 py-3"><span>UTILITAS · LISTRIK / AIR</span><span>{{ formatRupiah(invoice.utility_fee) }}</span></div><div class="flex justify-between gap-3 py-3 font-bold"><span>TOTAL TAGIHAN</span><span>{{ formatRupiah(invoice.total_amount) }}</span></div></div>
                <div class="mt-5 grid grid-cols-2 gap-3"><div class="ledger-cell bg-[#E6F0EA] p-3"><div class="font-ledger-label text-[8px] text-[#0A0A0A]/50">SUDAH DIBAYAR</div><div class="font-ledger-mono mt-1 text-sm font-bold">{{ formatRupiah(paidAmount) }}</div></div><div class="ledger-cell p-3" :class="remainingAmount ? 'bg-[#ECE0CB]' : 'bg-[#2A7A4A] text-white'"><div class="font-ledger-label text-[8px] opacity-70">SISA TAGIHAN</div><div class="font-ledger-mono mt-1 text-sm font-bold">{{ formatRupiah(remainingAmount) }}</div></div></div>
                <div class="mt-6 border-t-2 border-[#0A0A0A] pt-4"><div class="font-ledger-label text-[9px] text-[#0A0A0A]/50">RIWAYAT PEMBAYARAN</div><div v-if="invoice.payments.length" class="mt-2 divide-y divide-[#0A0A0A]/15"><div v-for="payment in invoice.payments" :key="payment.id" class="flex items-center justify-between gap-3 py-2 text-xs"><div><div class="font-semibold">{{ formatDate(payment.paid_at) }} · {{ payment.payment_method.replaceAll('_', ' ') }}</div><div class="font-ledger-mono mt-1 text-[8px] opacity-50">PEMBAYARAN TERCATAT</div></div><div class="font-ledger-mono font-bold">{{ formatRupiah(payment.amount) }}</div></div></div><p v-else class="mt-2 text-xs text-[#0A0A0A]/55">Belum ada pembayaran yang dicatat.</p></div>
            </article>

            <aside class="space-y-4">
                <div v-if="remainingAmount" class="ledger-cell bg-[#DCE6E6] p-5"><div class="font-ledger-label dot text-[9px] text-[#1F4A4E]">KONFIRMASI PEMBAYARAN</div><h2 class="font-ledger-display mt-2 text-xl font-bold">Sudah membayar?</h2><p class="mt-1 text-xs leading-relaxed text-[#0A0A0A]/60">Kirim konfirmasi langsung ke Ibu Kos. Status tagihan diperbarui setelah pembayaran dicatat.</p><a v-if="whatsappUrl" :href="whatsappUrl" target="_blank" rel="noopener noreferrer" class="mt-4 flex min-h-11 items-center justify-center gap-2 rounded-[9px] border-2 border-[#0A0A0A] bg-[#1F4A4E] px-3 font-ledger-display text-[10px] font-bold uppercase tracking-wider text-[#F5EFE6] hover:bg-[#2A7A4A]"><WorkspaceIcon name="send" class="h-4 w-4" />Hubungi Ibu Kos via WhatsApp</a><div v-else class="mt-4 border-t border-[#0A0A0A]/20 pt-3 text-[10px] text-[#0A0A0A]/55">Nomor WhatsApp pemilik belum tersedia. Silakan hubungi pemilik secara langsung.</div></div>
                <div v-else class="ledger-cell bg-[#E6F0EA] p-5"><div class="font-ledger-label dot text-[9px] text-[#2A7A4A]">LUNAS</div><h2 class="font-ledger-display mt-2 text-xl font-bold">Tagihan sudah beres.</h2><p class="mt-1 text-xs text-[#0A0A0A]/60">Terima kasih. Pembayaran penuh telah dicatat oleh Ibu Kos.</p></div>
                <div class="ledger-cell bg-[#F5EFE6] p-4"><div class="font-ledger-label text-[8px] text-[#0A0A0A]/50">STATUS AKUN</div><div class="mt-2 flex items-center gap-2 text-xs"><span class="h-2 w-2 rounded-full border border-[#0A0A0A] bg-[#2A7A4A]" /> Informasi ini diperbarui langsung dari sistem kost.</div></div>
            </aside>
        </div>
    </TenantLedgerLayout>
</template>
