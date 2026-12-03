<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import OwnerWorkspaceLayout from '@/Layouts/OwnerWorkspaceLayout.vue';
import TenantLedgerLayout from '@/Layouts/TenantLedgerLayout.vue';
import WorkspaceIcon from '@/Components/WorkspaceIcon.vue';
import { formatDate as formatTenantDate, formatRupiah, utcTimestamp, whatsappLink } from '@/formatters';
import { useKostRealtime } from '@/useKostRealtime';

const props = defineProps({
    role: { type: String, default: 'tenant' },
    property: { type: Object, default: null },
    summary: { type: Object, default: () => ({}) },
    attentionItems: { type: Array, default: () => [] },
    recentActivity: { type: Array, default: () => [] },
});
const page = usePage();

useKostRealtime(
    props.role === 'owner' ? 'owners' : 'tenants',
    props.role === 'owner' ? ['room', 'tenancy', 'invoice', 'payment', 'ticket'] : ['tenancy', 'invoice', 'payment', 'ticket'],
    props.role === 'owner' ? ['summary', 'attentionItems', 'recentActivity', 'property'] : ['summary'],
);

const activeFilter = ref('all');
const search = ref('');
const selectedKey = ref('');
const stampedStatus = ref('');
const stampTimer = ref(null);

const paymentForm = useForm({
    invoice_id: '',
    amount: '',
    payment_method: 'bank_transfer',
    paid_at: utcTimestamp(),
});

const ticketForm = useForm({
    status: '',
    urgency_level: 'normal',
    resolution_notes: '',
});

const filteredItems = computed(() => {
    const searchValue = search.value.trim().toLowerCase();

    return props.attentionItems.filter((item) => {
        const matchesFilter = activeFilter.value === 'all'
            || (activeFilter.value === 'tickets' && item.kind === 'ticket')
            || (activeFilter.value === 'invoices' && item.kind === 'invoice')
            || (activeFilter.value === 'tenancies' && item.kind === 'tenancy');
        const matchesSearch = !searchValue
            || `${item.title} ${item.subtitle} ${item.code}`.toLowerCase().includes(searchValue);

        return matchesFilter && matchesSearch;
    });
});

const selectedItem = computed(() => filteredItems.value.find((item) => `${item.kind}-${item.recordId}` === selectedKey.value)
    ?? filteredItems.value[0]
    ?? null);

const urgentCount = computed(() => props.attentionItems.filter((item) => ['urgent', 'high', 'overdue'].includes(item.priority)).length);
const quickActions = computed(() => props.attentionItems.filter((item) => item.priority === 'urgent' || item.priority === 'overdue').slice(0, 3));
const nextUnpaidInvoice = computed(() => props.summary.invoices?.find((invoice) => ['unpaid', 'partial'].includes(invoice.status)) ?? null);

watch(filteredItems, (items) => {
    if (!items.some((item) => `${item.kind}-${item.recordId}` === selectedKey.value)) {
        selectedKey.value = items[0] ? `${items[0].kind}-${items[0].recordId}` : '';
    }
}, { immediate: true });

watch(selectedItem, (item) => {
    stampedStatus.value = '';
    ticketForm.clearErrors();
    paymentForm.clearErrors();

    if (item?.kind === 'invoice') {
        paymentForm.invoice_id = item.recordId;
        paymentForm.amount = item.remainingAmount;
    }

    if (item?.kind === 'ticket') {
        ticketForm.urgency_level = item.priority ?? 'normal';
        ticketForm.resolution_notes = item.resolutionNotes ?? '';
    }
}, { immediate: true });

function formatMoney(value) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(value ?? 0));
}

function formatDate(value) {
    if (!value) {
        return '—';
    }

    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(new Date(value));
}

function tenantWhatsAppHref(invoice) {
    const contactPhone = props.summary.ownerPhone
        ?? props.summary.tenancy?.room?.property?.phone
        ?? props.summary.tenancy?.room?.property?.owner?.phone;

    return whatsappLink(contactPhone, `Halo Ibu Kos, saya ${page.props.auth.user.name} dari kamar ${props.summary.tenancy?.room?.room_number ?? '-'} ingin konfirmasi pembayaran tagihan ${invoice.period_month?.slice(0, 7) ?? ''} sebesar ${formatRupiah(invoice.total_amount)}.`);
}

function selectItem(item) {
    selectedKey.value = `${item.kind}-${item.recordId}`;
}

function displayStamp(label) {
    stampedStatus.value = label;
    window.clearTimeout(stampTimer.value);
    stampTimer.value = window.setTimeout(() => {
        stampedStatus.value = '';
    }, 1300);
}

function updateTicket(status) {
    if (!selectedItem.value || selectedItem.value.kind !== 'ticket') {
        return;
    }

    ticketForm.status = status;
    ticketForm.patch(route('owner.maintenance-tickets.update', selectedItem.value.recordId), {
        preserveScroll: true,
        onSuccess: () => displayStamp(status === 'resolved' ? 'SELESAI' : 'DIPROSES'),
    });
}

function recordPayment() {
    if (!selectedItem.value || selectedItem.value.kind !== 'invoice') {
        return;
    }

    paymentForm.paid_at = utcTimestamp();
    paymentForm.post(route('owner.payments.store'), {
        preserveScroll: true,
        onSuccess: () => displayStamp('TERCATAT'),
    });
}

function detailHref(item) {
    if (item.kind === 'ticket') {
        return route('owner.maintenance-tickets.show', item.recordId);
    }

    if (item.kind === 'invoice') {
        return route('owner.invoices.show', item.recordId);
    }

    return route('owner.tenancies.show', item.recordId);
}

function statusLabel(status) {
    return ({
        open: 'BARU',
        in_progress: 'DIPROSES',
        resolved: 'SELESAI',
        unpaid: 'BELUM BAYAR',
        partial: 'SEBAGIAN',
        overdue: 'TERLAMBAT',
        ending_soon: 'AKAN BERAKHIR',
        high: 'TINGGI',
        low: 'RENDAH',
        normal: 'NORMAL',
        urgent: 'URGENT',
        overdue: 'TERLAMBAT',
    })[status] ?? String(status ?? '').replaceAll('_', ' ').toUpperCase();
}

function statusClass(status) {
    if (['urgent', 'high', 'overdue'].includes(status)) {
        return 'bg-kost-red text-white';
    }

    if (['in_progress', 'partial', 'ending_soon'].includes(status)) {
        return 'bg-kost-amber text-kost-ink';
    }

    if (['resolved', 'paid', 'available'].includes(status)) {
        return 'bg-kost-green text-white';
    }

    return 'bg-white text-kost-ink';
}
</script>

<template>
    <Head :title="role === 'owner' ? 'Ringkasan Kost' : 'Ringkasan penghuni'" />

    <OwnerWorkspaceLayout
        v-if="role === 'owner'"
        active-section="dashboard"
        title="Meja operasional"
        eyebrow="OWNER INBOX · 01 / KOST"
        :description="property?.name ?? 'Ringkasan operasional kost hari ini'"
        :property-name="property?.name ?? 'Property belum disiapkan'"
    >
        <template #actions>
            <Link
                :href="route('owner.rooms.create')"
                class="brutal-button hidden min-h-10 items-center gap-2 bg-kost-ink px-3 font-display text-[11px] font-black uppercase tracking-[.08em] text-white sm:inline-flex sm:px-4"
            >
                <WorkspaceIcon name="plus" class="h-4 w-4" />
                Kamar baru
            </Link>
        </template>

        <section class="mb-5 grid grid-cols-2 gap-3 xl:grid-cols-4" aria-label="Ringkasan kost">
            <article class="brutal-card stagger-enter p-4" style="--stagger-delay: 0ms">
                <div class="flex items-start justify-between gap-2">
                    <div class="font-data text-[9px] tracking-[.14em] opacity-55">KAMAR TERISI</div>
                    <WorkspaceIcon name="building" class="h-4 w-4 opacity-60" />
                </div>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="font-display text-3xl font-black">{{ summary.occupiedRooms ?? 0 }}</span>
                    <span class="font-data text-[10px] opacity-55">/ {{ summary.rooms ?? 0 }} TOTAL</span>
                </div>
                <div class="mt-3 h-2 overflow-hidden border border-kost-ink bg-kost-mint">
                    <div class="h-full bg-kost-green transition-[width] duration-700" :style="{ width: `${summary.occupancyRate ?? 0}%` }" />
                </div>
                <div class="mt-1 font-data text-[9px] opacity-55">{{ summary.occupancyRate ?? 0 }}% TERISI</div>
            </article>

            <article class="brutal-card stagger-enter bg-kost-green p-4 text-white" style="--stagger-delay: 55ms">
                <div class="flex items-start justify-between gap-2">
                    <div class="font-data text-[9px] tracking-[.14em] opacity-75">PEMASUKAN BULAN INI</div>
                    <WorkspaceIcon name="wallet" class="h-4 w-4" />
                </div>
                <div class="mt-2 truncate font-display text-2xl font-black sm:text-3xl">{{ formatMoney(summary.collectedThisMonth) }}</div>
                <div class="mt-3 border-t border-white/40 pt-2 text-[10px] opacity-80">Tercatat dari pembayaran penghuni</div>
            </article>

            <article class="brutal-card stagger-enter p-4" style="--stagger-delay: 110ms">
                <div class="flex items-start justify-between gap-2">
                    <div class="font-data text-[9px] tracking-[.14em] opacity-55">SISA TAGIHAN</div>
                    <WorkspaceIcon name="receipt" class="h-4 w-4 opacity-60" />
                </div>
                <div class="mt-2 truncate font-display text-2xl font-black sm:text-3xl">{{ formatMoney(summary.pendingBalance) }}</div>
                <div class="mt-3 flex items-center gap-2 border-t border-kost-ink/15 pt-2 text-[10px]">
                    <span class="font-data font-bold">{{ summary.unpaidInvoices ?? 0 }} TAGIHAN</span>
                    <span v-if="summary.overdueInvoices" class="border border-kost-ink bg-kost-amber px-1.5 py-0.5 font-data text-[9px] font-bold">{{ summary.overdueInvoices }} TERLAMBAT</span>
                </div>
            </article>

            <article class="brutal-card stagger-enter p-4" style="--stagger-delay: 165ms">
                <div class="flex items-start justify-between gap-2">
                    <div class="font-data text-[9px] tracking-[.14em] opacity-55">KOMPLAIN AKTIF</div>
                    <WorkspaceIcon name="wrench" class="h-4 w-4 opacity-60" />
                </div>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="font-display text-3xl font-black">{{ summary.openTickets ?? 0 }}</span>
                    <span v-if="summary.urgentTickets" class="border-2 border-kost-ink bg-kost-red px-1.5 py-0.5 font-data text-[9px] font-bold text-white">{{ summary.urgentTickets }} URGENT</span>
                </div>
                <div class="mt-3 border-t border-kost-ink/15 pt-2 text-[10px]">Perlu ditindaklanjuti</div>
            </article>
        </section>

        <section class="mb-4 flex flex-wrap items-end justify-between gap-3">
            <div>
                <div class="font-data text-[9px] tracking-[.2em] opacity-50">WORK QUEUE · {{ attentionItems.length }} ITEM</div>
                <h2 class="font-display mt-1 text-xl font-black sm:text-2xl">Perlu perhatian</h2>
            </div>
            <div class="flex w-full gap-2 sm:w-auto">
                <label class="brutal-border flex min-h-10 min-w-0 flex-1 items-center gap-2 bg-white px-3 sm:w-64 sm:flex-none">
                    <WorkspaceIcon name="search" class="h-4 w-4 opacity-50" />
                    <span class="sr-only">Cari antrean</span>
                    <input v-model="search" class="min-w-0 flex-1 border-0 bg-transparent p-0 text-xs placeholder:text-kost-ink/45 focus:ring-0" placeholder="Cari nama, kamar, tagihan…" />
                </label>
                <Link :href="route('owner.tenant-invitations.create')" class="brutal-button inline-flex min-h-10 shrink-0 items-center gap-2 bg-kost-amber px-3 font-display text-[10px] font-black uppercase sm:hidden">
                    <WorkspaceIcon name="plus" class="h-4 w-4" />
                    Undang
                </Link>
            </div>
        </section>

        <section class="grid min-w-0 gap-5 2xl:grid-cols-[minmax(330px,.88fr)_minmax(0,1.62fr)]" aria-label="Antrean dan detail">
            <div class="min-w-0 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b-[3px] border-kost-ink pb-2">
                    <div class="flex flex-wrap gap-1">
                        <button v-for="filter in [
                            { key: 'all', label: 'SEMUA' },
                            { key: 'tickets', label: 'KOMPLAIN' },
                            { key: 'invoices', label: 'TAGIHAN' },
                            { key: 'tenancies', label: 'SEWA' },
                        ]" :key="filter.key" type="button" class="px-2 py-1 font-data text-[9px] font-bold transition" :class="activeFilter === filter.key ? 'brutal-border bg-kost-ink text-white' : 'opacity-55 hover:opacity-100'" @click="activeFilter = filter.key">
                            {{ filter.label }}
                        </button>
                    </div>
                    <span class="font-data text-[9px] opacity-50">{{ filteredItems.length }} DITAMPILKAN</span>
                </div>

                <div v-if="filteredItems.length" class="space-y-3">
                    <button
                        v-for="(item, index) in filteredItems"
                        :key="`${item.kind}-${item.recordId}`"
                        type="button"
                        class="brutal-card stagger-enter relative block w-full p-3 text-left focus-visible:outline"
                        :class="selectedItem?.recordId === item.recordId && selectedItem?.kind === item.kind ? 'ring-2 ring-kost-green ring-offset-2 ring-offset-kost-mint' : ''"
                        :style="{ '--stagger-delay': `${index * 55}ms` }"
                        :aria-pressed="selectedItem?.recordId === item.recordId && selectedItem?.kind === item.kind"
                        @click="selectItem(item)"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="font-data text-[9px] font-bold tracking-[.08em]">{{ item.code }}</span>
                                    <span class="border border-kost-ink px-1.5 py-0.5 font-data text-[8px] font-bold" :class="statusClass(item.priority)">{{ statusLabel(item.priority ?? item.status) }}</span>
                                </div>
                                <h3 class="font-display mt-2 line-clamp-1 text-base font-black leading-tight">{{ item.title }}</h3>
                                <p class="mt-1 truncate text-[11px] opacity-65">{{ item.subtitle }}</p>
                            </div>
                            <div v-if="item.amount" class="font-data shrink-0 text-right text-xs font-bold">{{ formatMoney(item.amount) }}<div v-if="item.kind === 'invoice'" class="mt-1 text-[9px] font-normal opacity-55">SISA {{ formatMoney(item.remainingAmount) }}</div></div>
                            <WorkspaceIcon v-else :name="item.kind === 'ticket' ? 'wrench' : 'calendar'" class="mt-1 h-4 w-4 shrink-0 opacity-45" />
                        </div>
                        <div class="mt-3 flex items-center justify-between border-t border-kost-ink/15 pt-2">
                            <span class="font-data text-[9px] opacity-55">{{ item.kind === 'invoice' ? `JATUH TEMPO ${formatDate(item.dueDate)}` : item.createdAtLabel }}</span>
                            <span class="flex items-center gap-1" aria-hidden="true">
                                <span v-for="step in 3" :key="step" class="h-2.5 w-2.5 rounded-full border border-kost-ink" :class="step === 1 ? (item.priority === 'urgent' || item.priority === 'overdue' ? 'bg-kost-red' : 'bg-kost-green') : (item.kind === 'ticket' && item.status === 'in_progress' && step === 2 ? 'bg-kost-amber' : 'bg-white')" />
                            </span>
                        </div>
                    </button>
                </div>

                <div v-else class="brutal-border brutal-shadow bg-kost-paper px-5 py-10 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center border-2 border-kost-ink bg-kost-mint"><WorkspaceIcon name="check" class="h-6 w-6" /></div>
                    <h3 class="font-display mt-4 text-lg font-black">Antrean bersih</h3>
                    <p class="mx-auto mt-1 max-w-xs text-xs opacity-60">Tidak ada item yang cocok dengan filter saat ini.</p>
                </div>
            </div>

            <div class="min-w-0">
                <Transition name="detail-swap" mode="out-in">
                    <article v-if="selectedItem" :key="`${selectedItem.kind}-${selectedItem.recordId}`" class="brutal-border-heavy brutal-shadow-lg relative overflow-hidden bg-kost-paper">
                        <div class="paper-grid p-3 sm:p-5">
                            <div class="grid gap-4 xl:grid-cols-[minmax(0,1fr)_174px]">
                                <div class="brutal-border-heavy relative min-w-0 overflow-hidden bg-kost-paper p-4 sm:p-6">
                                    <div class="flex items-start justify-between gap-3 border-b-[3px] border-kost-ink pb-4">
                                        <div class="min-w-0">
                                            <div class="font-display text-[10px] font-black tracking-[.18em]">{{ selectedItem.kind === 'ticket' ? 'LAPORAN PERAWATAN' : selectedItem.kind === 'invoice' ? 'RINCIAN TAGIHAN' : 'RINGKASAN PENYEWAAN' }}</div>
                                            <div class="font-data mt-1 text-[10px] opacity-55">{{ selectedItem.code }} · {{ selectedItem.createdAtLabel }}</div>
                                        </div>
                                        <span class="border-2 border-kost-ink px-2 py-1 font-data text-[9px] font-bold" :class="statusClass(selectedItem.status)">{{ statusLabel(selectedItem.status) }}</span>
                                    </div>

                                    <div class="mt-4 grid gap-3 sm:grid-cols-3">
                                        <div>
                                            <div class="font-data text-[8px] tracking-[.14em] opacity-50">PENGHUNI</div>
                                            <div class="mt-1 font-display text-sm font-bold">{{ selectedItem.subtitle.split(' · ').at(-1) }}</div>
                                        </div>
                                        <div>
                                            <div class="font-data text-[8px] tracking-[.14em] opacity-50">KAMAR</div>
                                            <div class="mt-1 font-display text-sm font-bold">{{ selectedItem.subtitle.split(' · ')[0] }}</div>
                                        </div>
                                        <div>
                                            <div class="font-data text-[8px] tracking-[.14em] opacity-50">PRIORITAS / TENGGAT</div>
                                            <div class="mt-1 font-display text-sm font-bold">{{ selectedItem.kind === 'invoice' ? formatDate(selectedItem.dueDate) : statusLabel(selectedItem.priority) }}</div>
                                        </div>
                                    </div>

                                    <template v-if="selectedItem.kind === 'ticket'">
                                        <div class="mt-5 border-y-[3px] border-kost-ink py-4">
                                            <div class="font-data text-[9px] tracking-[.15em] opacity-50">DESKRIPSI KERUSAKAN</div>
                                            <p class="mt-2 whitespace-pre-line text-sm leading-relaxed">{{ selectedItem.title }}</p>
                                        </div>
                                        <div v-if="selectedItem.photoUrl" class="mt-4">
                                            <div class="font-data mb-2 text-[9px] tracking-[.15em] opacity-50">FOTO PENDUKUNG</div>
                                            <a :href="selectedItem.photoUrl" target="_blank" rel="noreferrer" class="block overflow-hidden border-2 border-kost-ink bg-kost-mint">
                                                <img :src="selectedItem.photoUrl" alt="Foto komplain penghuni" class="max-h-56 w-full object-cover transition duration-300 hover:scale-[1.02]" />
                                            </a>
                                        </div>
                                        <div class="mt-5 border-t-2 border-kost-ink/20 pt-4">
                                            <div class="font-data text-[9px] tracking-[.15em] opacity-50">CATATAN PENYELESAIAN</div>
                                            <p class="mt-2 min-h-8 text-xs">{{ selectedItem.resolutionNotes || 'Belum ada catatan penyelesaian.' }}</p>
                                        </div>
                                    </template>

                                    <template v-else-if="selectedItem.kind === 'invoice'">
                                        <div class="mt-5 overflow-hidden border-y-[3px] border-kost-ink font-data text-xs">
                                            <div class="flex justify-between gap-3 border-b border-kost-ink/20 py-3"><span>SEWA KAMAR</span><span>{{ formatMoney(selectedItem.roomFee) }}</span></div>
                                            <div class="flex justify-between gap-3 border-b border-kost-ink/20 py-3"><span>UTILITAS · LISTRIK / AIR</span><span>{{ formatMoney(selectedItem.utilityFee) }}</span></div>
                                            <div class="flex justify-between gap-3 py-3 font-bold"><span>TOTAL TAGIHAN</span><span>{{ formatMoney(selectedItem.amount) }}</span></div>
                                        </div>
                                        <div class="mt-4 flex flex-wrap items-end justify-between gap-3">
                                            <div>
                                                <div class="font-data text-[9px] tracking-[.14em] opacity-50">TELAH DIBAYAR</div>
                                                <div class="font-display mt-1 text-xl font-black">{{ formatMoney(selectedItem.paidAmount) }}</div>
                                            </div>
                                            <div class="text-right">
                                                <div class="font-data text-[9px] tracking-[.14em] opacity-50">SISA TAGIHAN</div>
                                                <div class="font-display mt-1 text-xl font-black text-kost-red">{{ formatMoney(selectedItem.remainingAmount) }}</div>
                                            </div>
                                        </div>
                                        <div v-if="selectedItem.payments?.length" class="mt-4 border-t-2 border-kost-ink/20 pt-3">
                                            <div class="font-data mb-2 text-[9px] tracking-[.14em] opacity-50">PEMBAYARAN TERAKHIR</div>
                                            <div v-for="payment in selectedItem.payments.slice(0, 3)" :key="payment.id" class="flex justify-between gap-3 py-1 text-[11px]">
                                                <span>{{ formatDate(payment.paidAt) }} · {{ payment.methodLabel }}</span>
                                                <span class="font-data font-bold">{{ formatMoney(payment.amount) }}</span>
                                            </div>
                                        </div>
                                    </template>

                                    <template v-else>
                                        <div class="mt-5 border-y-[3px] border-kost-ink py-4">
                                            <div class="font-data text-[9px] tracking-[.14em] opacity-50">TANGGAL AKHIR SEWA</div>
                                            <div class="font-display mt-2 text-3xl font-black">{{ formatDate(selectedItem.endDate) }}</div>
                                            <div class="mt-1 text-xs opacity-60">Masa sewa akan berakhir {{ selectedItem.createdAtLabel }}.</div>
                                        </div>
                                    </template>

                                    <Link :href="detailHref(selectedItem)" class="mt-5 inline-flex items-center gap-2 font-data text-[9px] font-bold underline decoration-2 underline-offset-4">
                                        BUKA RINCIAN LENGKAP
                                        <WorkspaceIcon name="arrowRight" class="h-3.5 w-3.5" />
                                    </Link>

                                    <Transition name="detail-swap">
                                        <div v-if="stampedStatus" class="pointer-events-none absolute right-5 top-24 z-10 rotate-[-7deg] border-[5px] border-kost-green bg-kost-paper/90 px-4 py-2 font-display text-lg font-black tracking-[.12em] text-kost-green stamp-pop sm:right-10 sm:text-2xl">
                                            {{ stampedStatus }}
                                        </div>
                                    </Transition>
                                </div>

                                <aside class="space-y-3" aria-label="Aksi item">
                                    <div class="font-data text-[9px] font-bold tracking-[.18em] opacity-50">TINDAKAN</div>

                                    <template v-if="selectedItem.kind === 'ticket'">
                                        <button v-if="selectedItem.status === 'open'" type="button" class="brutal-button flex min-h-[76px] w-full flex-col items-center justify-center gap-1 bg-kost-amber px-2 py-3 font-display text-[10px] font-black tracking-[.08em]" :disabled="ticketForm.processing" @click="updateTicket('in_progress')">
                                            <WorkspaceIcon name="wrench" class="h-6 w-6" />
                                            MULAI TANGANI
                                        </button>
                                        <button v-if="selectedItem.status !== 'resolved'" type="button" class="brutal-button flex min-h-[76px] w-full flex-col items-center justify-center gap-1 bg-kost-green px-2 py-3 font-display text-[10px] font-black tracking-[.08em] text-white" :disabled="ticketForm.processing" @click="updateTicket('resolved')">
                                            <WorkspaceIcon name="check" class="h-6 w-6" />
                                            SELESAIKAN
                                        </button>
                                        <div v-if="ticketForm.errors.status" class="text-[10px] font-bold text-kost-red" role="alert">{{ ticketForm.errors.status }}</div>
                                        <div class="brutal-border brutal-shadow bg-white p-3">
                                            <div class="font-data text-[8px] tracking-[.14em] opacity-50">PEMERIKSAAN</div>
                                            <div class="mt-2 flex justify-between gap-2 text-[10px]"><span>Penghuni aktif</span><span class="font-bold text-kost-green">VALID</span></div>
                                            <div class="mt-1 flex justify-between gap-2 text-[10px]"><span>Urgensi</span><span class="font-bold">{{ statusLabel(selectedItem.priority) }}</span></div>
                                            <div class="mt-1 flex justify-between gap-2 text-[10px]"><span>Masuk</span><span class="font-data">{{ selectedItem.createdAtLabel }}</span></div>
                                        </div>
                                    </template>

                                    <template v-else-if="selectedItem.kind === 'invoice'">
                                        <form class="brutal-border brutal-shadow space-y-3 bg-white p-3" @submit.prevent="recordPayment">
                                            <div class="font-data text-[8px] font-bold tracking-[.14em] opacity-50">CATAT PEMBAYARAN</div>
                                            <label class="block text-[10px] font-bold" for="payment-amount">Nominal diterima</label>
                                            <input id="payment-amount" v-model="paymentForm.amount" type="number" min="1" :max="selectedItem.remainingAmount" required class="w-full border-2 border-kost-ink bg-kost-paper px-2 py-2 font-data text-xs focus:ring-2 focus:ring-kost-green" />
                                            <label class="block text-[10px] font-bold" for="payment-method">Metode</label>
                                            <select id="payment-method" v-model="paymentForm.payment_method" class="w-full border-2 border-kost-ink bg-kost-paper px-2 py-2 text-xs focus:ring-2 focus:ring-kost-green">
                                                <option value="bank_transfer">Transfer bank</option>
                                                <option value="cash">Tunai</option>
                                                <option value="e_wallet">E-wallet</option>
                                                <option value="other">Lainnya</option>
                                            </select>
                                            <div v-if="paymentForm.errors.amount" class="text-[10px] font-bold text-kost-red" role="alert">{{ paymentForm.errors.amount }}</div>
                                            <button type="submit" class="brutal-button flex min-h-10 w-full items-center justify-center gap-2 bg-kost-green px-2 font-display text-[9px] font-black uppercase text-white" :disabled="paymentForm.processing">
                                                <WorkspaceIcon name="check" class="h-4 w-4" />
                                                {{ paymentForm.processing ? 'MENYIMPAN…' : 'SIMPAN PEMBAYARAN' }}
                                            </button>
                                        </form>
                                        <div class="brutal-border brutal-shadow bg-kost-mint p-3">
                                            <div class="font-data text-[8px] tracking-[.14em] opacity-55">KONTROL TAGIHAN</div>
                                            <div class="mt-2 flex justify-between gap-2 text-[10px]"><span>Periode</span><span class="font-data font-bold">{{ selectedItem.periodMonth }}</span></div>
                                            <div class="mt-1 flex justify-between gap-2 text-[10px]"><span>Jatuh tempo</span><span class="font-data font-bold">{{ formatDate(selectedItem.dueDate) }}</span></div>
                                            <div class="mt-1 flex justify-between gap-2 text-[10px]"><span>Status</span><span class="font-bold">{{ statusLabel(selectedItem.status) }}</span></div>
                                        </div>
                                    </template>

                                    <template v-else>
                                        <Link :href="detailHref(selectedItem)" class="brutal-button flex min-h-[76px] w-full flex-col items-center justify-center gap-1 bg-kost-ink px-2 py-3 text-center font-display text-[10px] font-black tracking-[.08em] text-white">
                                            <WorkspaceIcon name="file" class="h-6 w-6" />
                                            LIHAT PENYEWAAN
                                        </Link>
                                        <Link :href="route('owner.tenancies.index')" class="brutal-button flex min-h-[52px] w-full items-center justify-center gap-2 bg-white px-2 py-3 font-display text-[9px] font-black tracking-[.06em]">
                                            <WorkspaceIcon name="calendar" class="h-4 w-4" />
                                            KELOLA MASA SEWA
                                        </Link>
                                    </template>
                                </aside>
                            </div>
                        </div>
                    </article>

                    <article v-else key="empty-detail" class="brutal-border-heavy brutal-shadow-lg paper-grid flex min-h-[360px] flex-col items-center justify-center bg-kost-paper p-8 text-center">
                        <div class="brutal-border flex h-14 w-14 items-center justify-center bg-kost-green text-white"><WorkspaceIcon name="check" class="h-7 w-7" /></div>
                        <h2 class="font-display mt-4 text-2xl font-black">Tidak ada yang mendesak.</h2>
                        <p class="mt-2 max-w-sm text-sm opacity-60">Kamar, tagihan, dan komplain yang membutuhkan perhatian akan muncul di sini.</p>
                    </article>
                </Transition>
            </div>
        </section>

        <section class="mt-6 grid gap-5 xl:grid-cols-[minmax(0,1.1fr)_minmax(280px,.9fr)]">
            <article class="brutal-border-heavy brutal-shadow bg-kost-ink p-4 text-white sm:p-5">
                <div class="mb-3 flex items-center justify-between gap-3 border-b-2 border-white/30 pb-3">
                    <div class="flex items-center gap-2 font-display text-lg font-black"><WorkspaceIcon name="inbox" /> AKTIVITAS TERBARU</div>
                    <span class="font-data text-[8px] tracking-[.12em] opacity-55">JEJAK OPERASIONAL</span>
                </div>
                <div v-if="recentActivity.length" class="divide-y divide-white/15">
                    <div v-for="(activity, index) in recentActivity" :key="`${activity.kind}-${activity.occurredAt}-${index}`" class="flex items-center justify-between gap-3 py-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <div class="flex h-8 w-8 shrink-0 items-center justify-center border border-white/50" :class="activity.kind === 'payment' ? 'bg-kost-green' : activity.kind === 'ticket' ? 'bg-kost-amber text-kost-ink' : 'bg-white text-kost-ink'">
                                <WorkspaceIcon :name="activity.kind === 'payment' ? 'wallet' : activity.kind === 'ticket' ? 'wrench' : 'users'" class="h-4 w-4" />
                            </div>
                            <div class="min-w-0">
                                <div class="truncate text-xs font-bold">{{ activity.title }}</div>
                                <div class="truncate text-[10px] opacity-60">{{ activity.subtitle }}</div>
                            </div>
                        </div>
                        <div class="shrink-0 text-right">
                            <div v-if="activity.amount" class="font-data text-[10px] font-bold">{{ formatMoney(activity.amount) }}</div>
                            <div class="font-data mt-1 text-[8px] opacity-50">{{ activity.occurredAtLabel }}</div>
                        </div>
                    </div>
                </div>
                <div v-else class="py-8 text-center text-xs opacity-60">Belum ada aktivitas tercatat.</div>
            </article>

            <article class="brutal-border-heavy brutal-shadow overflow-hidden bg-kost-paper">
                <div class="border-b-[3px] border-kost-ink px-4 py-3">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <div class="font-data text-[9px] tracking-[.16em] opacity-50">ESKALASI · HARI INI</div>
                            <h2 class="font-display mt-1 text-lg font-black">Butuh perhatian cepat</h2>
                        </div>
                        <div class="brutal-border flex h-9 w-9 items-center justify-center bg-kost-amber"><WorkspaceIcon name="alert" /></div>
                    </div>
                </div>
                <div v-if="quickActions.length" class="divide-y divide-kost-ink/20">
                    <button v-for="item in quickActions" :key="`${item.kind}-${item.recordId}`" type="button" class="flex w-full items-center justify-between gap-3 px-4 py-3 text-left transition hover:bg-kost-mint/60" @click="selectItem(item)">
                        <span class="min-w-0">
                            <span class="block truncate font-display text-sm font-bold">{{ item.kind === 'invoice' ? 'Tagihan terlambat' : item.kind === 'ticket' ? 'Komplain prioritas' : 'Masa sewa' }}</span>
                            <span class="mt-0.5 block truncate text-[10px] opacity-60">{{ item.subtitle }}</span>
                        </span>
                        <span class="font-data shrink-0 text-[9px] font-bold" :class="item.priority === 'urgent' || item.priority === 'overdue' ? 'text-kost-red' : 'text-kost-ink'">{{ item.priority === 'overdue' ? 'TERLAMBAT' : statusLabel(item.priority) }}</span>
                    </button>
                </div>
                <div v-else class="p-5 text-center text-xs opacity-60">Semua masih dalam kendali.</div>
                <Link :href="route('owner.maintenance-tickets.index')" class="flex items-center justify-between border-t-[3px] border-kost-ink bg-kost-mint px-4 py-3 font-data text-[9px] font-bold tracking-[.08em] hover:bg-kost-green hover:text-white">
                    BUKA SEMUA KOMPLAIN
                    <WorkspaceIcon name="arrowRight" class="h-4 w-4" />
                </Link>
            </article>
        </section>
    </OwnerWorkspaceLayout>

    <TenantLedgerLayout
        v-else
        active-section="dashboard"
        title="Ringkasan sewa"
        :description="summary.tenancy ? `${summary.tenancy.room.property.name} · Kamar ${summary.tenancy.room.room_number}` : 'Informasi hunian Anda'"
        :property-name="summary.tenancy?.room?.property?.name ?? 'Portal penghuni'"
    >
        <template #actions>
            <Link :href="route('tenant.maintenance-tickets.create')" class="flex min-h-10 items-center gap-2 rounded-[10px] border-2 border-[#0A0A0A] bg-[#1F4A4E] px-3 font-ledger-display text-[10px] font-bold uppercase tracking-wider text-[#F5EFE6] hover:bg-[#2A7A4A]">
                <WorkspaceIcon name="plus" class="h-4 w-4" /> Buat komplain
            </Link>
        </template>

        <template v-if="summary.tenancy">
            <section class="grid gap-4 xl:grid-cols-6 xl:grid-rows-[160px_160px]">
                <article class="ledger-cell col-span-2 row-span-2 flex flex-col justify-between bg-[#E6F0EA] p-5 sm:p-6">
                    <div class="flex items-start justify-between gap-3">
                        <div><div class="font-ledger-label dot text-[10px] text-[#2A7A4A]">SEWA AKTIF</div><div class="mt-2 text-xs text-[#0A0A0A]/60">Unit dan status hunian</div></div>
                        <span class="rounded-[8px] border-2 border-[#2A7A4A] bg-[#2A7A4A] px-2 py-1 font-ledger-mono text-[9px] font-bold text-white">AKTIF</span>
                    </div>
                    <div>
                        <div class="font-ledger-display text-5xl font-bold tracking-tight">{{ summary.tenancy.room.room_number }}</div>
                        <div class="font-ledger-display mt-1 text-lg font-semibold">{{ summary.tenancy.room.type }}</div>
                        <div class="font-ledger-mono mt-3 text-[10px] text-[#0A0A0A]/55">MULAI {{ formatTenantDate(summary.tenancy.start_date) }}<span v-if="summary.tenancy.end_date"> · AKHIR {{ formatTenantDate(summary.tenancy.end_date) }}</span></div>
                    </div>
                    <div class="flex items-end justify-between border-t-2 border-[#0A0A0A]/20 pt-3">
                        <div><div class="font-ledger-label text-[9px] text-[#0A0A0A]/50">SEWA / BULAN</div><div class="font-ledger-mono mt-1 text-sm font-bold">{{ formatMoney(summary.tenancy.room.monthly_price) }}</div></div>
                        <WorkspaceIcon name="building" class="h-6 w-6 text-[#1F4A4E]" />
                    </div>
                </article>

                <article class="ledger-cell col-span-2 flex flex-col justify-between bg-[#ECE0CB] p-4 sm:p-5">
                    <div class="flex items-start justify-between"><div><div class="font-ledger-label dot text-[9px] text-[#8A6818]">TAGIHAN BERIKUTNYA</div><div class="mt-1 text-[10px] text-[#0A0A0A]/60">{{ nextUnpaidInvoice ? `Jatuh tempo ${formatTenantDate(nextUnpaidInvoice.due_date)}` : 'Semua tagihan tercatat' }}</div></div><WorkspaceIcon name="receipt" class="h-4 w-4 text-[#8A6818]" /></div>
                    <div class="flex items-end justify-between gap-2"><div class="font-ledger-mono text-[9px] text-[#0A0A0A]/55">{{ nextUnpaidInvoice ? formatTenantDate(nextUnpaidInvoice.period_month, { month: 'long', year: 'numeric' }) : 'TERIMA KASIH' }}</div><div class="font-ledger-mono text-2xl font-bold">{{ nextUnpaidInvoice ? formatMoney(nextUnpaidInvoice.total_amount) : '—' }}</div></div>
                </article>

                <article class="ledger-cell col-span-2 flex flex-col justify-between bg-[#E8C6B8] p-4 sm:p-5">
                    <div class="flex items-start justify-between"><div><div class="font-ledger-label dot text-[9px]">SISA TAGIHAN</div><div class="mt-1 text-[10px] text-[#0A0A0A]/60">Belum tercatat lunas</div></div><WorkspaceIcon name="wallet" class="h-4 w-4" /></div>
                    <div class="flex items-end justify-between gap-2"><div class="font-ledger-mono text-[10px] text-[#0A0A0A]/55">{{ summary.unpaidInvoices ?? 0 }} INVOICE</div><div class="font-ledger-mono text-2xl font-bold">{{ formatMoney(summary.invoices.filter((invoice) => ['unpaid', 'partial'].includes(invoice.status)).reduce((sum, invoice) => sum + Number(invoice.total_amount) - invoice.payments.reduce((paid, payment) => paid + Number(payment.amount), 0), 0)) }}</div></div>
                </article>

                <article class="ledger-cell col-span-2 flex flex-col justify-between bg-[#DCE6E6] p-4 sm:p-5">
                    <div class="flex items-start justify-between"><div><div class="font-ledger-label dot text-[9px] text-[#1F4A4E]">KOMPLAIN AKTIF</div><div class="mt-1 text-[10px] text-[#0A0A0A]/60">Status laporan perawatan</div></div><WorkspaceIcon name="wrench" class="h-4 w-4 text-[#1F4A4E]" /></div>
                    <div class="flex items-end justify-between"><div class="font-ledger-display text-4xl font-bold">{{ summary.openTickets ?? 0 }}</div><Link :href="route('tenant.maintenance-tickets.index')" class="font-ledger-label text-[9px] underline underline-offset-4">LIHAT →</Link></div>
                </article>

                <article class="ledger-cell col-span-2 flex flex-col justify-between bg-[#F5EFE6] p-4 sm:p-5">
                    <div><div class="font-ledger-label text-[9px] text-[#0A0A0A]/50">RINGKASAN PERIODE</div><div class="mt-1 text-[10px] text-[#0A0A0A]/60">Riwayat dan detail pembayaran</div></div>
                    <div class="flex items-end justify-between"><div><div class="font-ledger-mono text-2xl font-bold">{{ summary.invoices.length }}</div><div class="font-ledger-label text-[8px] text-[#0A0A0A]/50">TAGIHAN</div></div><Link :href="route('tenant.invoices.index')" class="rounded-[8px] border-2 border-[#0A0A0A] px-3 py-2 font-ledger-display text-[9px] font-bold uppercase hover:bg-[#E8C6B8]">Buka ledger</Link></div>
                </article>
            </section>

            <section class="mt-6 grid gap-4 xl:grid-cols-[minmax(0,1.35fr)_minmax(280px,.65fr)]">
                <article class="overflow-hidden border-y-2 border-[#0A0A0A]">
                    <div class="mb-3 flex flex-wrap items-end justify-between gap-3"><div><div class="font-ledger-label text-[9px] text-[#0A0A0A]/50">RIWAYAT SEWA</div><h2 class="font-ledger-display mt-1 text-2xl font-bold">Tagihan <span class="text-[#0A0A0A]/30">/ Ledger</span></h2></div><Link :href="route('tenant.invoices.index')" class="font-ledger-label text-[9px] underline underline-offset-4">LIHAT SEMUA →</Link></div>
                    <div class="grid grid-cols-[minmax(90px,.7fr)_minmax(0,1.4fr)_minmax(90px,.7fr)_auto] gap-2 border-b-2 border-[#0A0A0A] px-2 py-2 font-ledger-label text-[8px] text-[#0A0A0A]/55 sm:grid-cols-[120px_1fr_140px_120px] sm:gap-3 sm:px-3">
                        <span>PERIODE</span><span>RINCIAN</span><span class="text-right">TOTAL</span><span class="text-right">STATUS</span>
                    </div>
                    <div v-if="summary.invoices.length">
                        <Link v-for="invoice in summary.invoices" :key="invoice.id" :href="route('tenant.invoices.show', invoice.id)" class="grid grid-cols-[minmax(90px,.7fr)_minmax(0,1.4fr)_minmax(90px,.7fr)_auto] items-center gap-2 border-b border-[#0A0A0A]/15 px-2 py-4 transition hover:bg-[#E8C6B8]/30 sm:grid-cols-[120px_1fr_140px_120px] sm:gap-3 sm:px-3">
                            <span class="font-ledger-mono text-[9px] sm:text-xs">{{ formatTenantDate(invoice.period_month, { month: 'short', year: 'numeric' }) }}</span>
                            <span><span class="block font-ledger-display text-xs font-semibold">Sewa kamar + utilitas</span><span class="font-ledger-mono mt-1 block text-[8px] text-[#0A0A0A]/50">TEMPO {{ formatTenantDate(invoice.due_date) }}</span></span>
                            <span class="font-ledger-mono text-right text-[9px] font-bold sm:text-xs">{{ formatMoney(invoice.total_amount) }}</span>
                            <span class="font-ledger-label text-right text-[8px]" :class="invoice.status === 'paid' ? 'text-[#2A7A4A]' : invoice.status === 'partial' ? 'text-[#8A6818]' : 'text-[#1F4A4E]'">{{ invoice.status === 'paid' ? 'LUNAS' : invoice.status === 'partial' ? 'SEBAGIAN' : 'MENUNGGU' }}</span>
                        </Link>
                    </div>
                    <div v-else class="p-6 text-center text-xs text-[#0A0A0A]/55">Belum ada tagihan untuk penyewaan ini.</div>
                </article>

                <article class="ledger-cell tint-cream flex flex-col justify-between p-5">
                    <div><div class="font-ledger-label dot text-[9px] text-[#1F4A4E]">KONTAK PEMILIK</div><h2 class="font-ledger-display mt-2 text-xl font-bold">Butuh bantuan?</h2><p class="mt-1 text-xs text-[#0A0A0A]/60">Konfirmasi pembayaran langsung kepada Ibu Kos lewat WhatsApp.</p></div>
                    <a v-if="summary.ownerPhone && nextUnpaidInvoice" :href="tenantWhatsAppHref(nextUnpaidInvoice)" target="_blank" rel="noopener noreferrer" class="mt-5 flex min-h-11 items-center justify-center gap-2 rounded-[9px] border-2 border-[#0A0A0A] bg-[#1F4A4E] px-3 font-ledger-display text-[10px] font-bold uppercase tracking-wider text-[#F5EFE6] transition hover:bg-[#2A7A4A]"><WorkspaceIcon name="send" class="h-4 w-4" />Konfirmasi via WhatsApp</a>
                    <div v-else class="mt-5 border-t-2 border-dashed border-[#0A0A0A]/20 pt-3 font-ledger-mono text-[9px] text-[#0A0A0A]/55">{{ summary.ownerPhone ? 'Tidak ada tagihan tertunda.' : 'Nomor WhatsApp pemilik belum tersedia.' }}</div>
                    <div class="mt-4 border-t-2 border-dashed border-[#0A0A0A]/20 pt-3"><Link :href="route('tenant.maintenance-tickets.create')" class="font-ledger-label text-[9px] underline underline-offset-4">LAPORKAN KERUSAKAN →</Link></div>
                </article>
            </section>

            <section class="mt-6 grid gap-4 md:grid-cols-2">
                <article class="ledger-cell bg-[#DCE6E6] p-5">
                    <div class="flex items-start justify-between"><div><div class="font-ledger-label text-[9px] text-[#1F4A4E]">PERAWATAN</div><h2 class="font-ledger-display mt-1 text-xl font-bold">Komplain saya</h2></div><Link :href="route('tenant.maintenance-tickets.index')" class="font-ledger-label text-[8px] underline underline-offset-4">SEMUA →</Link></div>
                    <div v-if="summary.tickets.length" class="mt-4 space-y-2"><Link v-for="ticket in summary.tickets.slice(0, 3)" :key="ticket.id" :href="route('tenant.maintenance-tickets.show', ticket.id)" class="flex items-center justify-between gap-3 border-t border-[#0A0A0A]/20 py-2 text-xs hover:text-[#1F4A4E]"><span class="line-clamp-1 font-medium">{{ ticket.description }}</span><span class="font-ledger-label shrink-0 text-[8px]">{{ ticket.status === 'resolved' ? 'SELESAI' : ticket.status === 'in_progress' ? 'DIPROSES' : 'BARU' }}</span></Link></div>
                    <div v-else class="mt-4 border-t border-[#0A0A0A]/20 pt-3 text-xs text-[#0A0A0A]/55">Belum ada komplain aktif.</div>
                </article>
                <article class="ledger-cell bg-[#E6F0EA] p-5">
                    <div class="font-ledger-label text-[9px] text-[#2A7A4A]">MASA SEWA</div><h2 class="font-ledger-display mt-1 text-xl font-bold">Informasi penyewaan</h2>
                    <div class="mt-4 grid grid-cols-2 gap-3 border-t-2 border-[#0A0A0A]/20 pt-3"><div><div class="font-ledger-label text-[8px] text-[#0A0A0A]/50">CHECK-IN</div><div class="font-ledger-mono mt-1 text-xs font-semibold">{{ formatTenantDate(summary.tenancy.start_date) }}</div></div><div><div class="font-ledger-label text-[8px] text-[#0A0A0A]/50">AKHIR SEWA</div><div class="font-ledger-mono mt-1 text-xs font-semibold">{{ formatTenantDate(summary.tenancy.end_date) }}</div></div></div>
                    <Link :href="route('tenant.lease-agreements.index')" class="mt-4 inline-flex items-center gap-2 font-ledger-label text-[9px] underline underline-offset-4">LIHAT PERJANJIAN <WorkspaceIcon name="arrowRight" class="h-3.5 w-3.5" /></Link>
                </article>
            </section>
        </template>

        <section v-else class="ledger-cell bg-[#F5EFE6] p-8 text-center"><div class="font-ledger-label text-[9px] text-[#0A0A0A]/50">AKUN PENGHUNI</div><h2 class="font-ledger-display mt-2 text-2xl font-bold">Belum ada penyewaan aktif</h2><p class="mx-auto mt-2 max-w-lg text-sm text-[#0A0A0A]/60">Hubungi Ibu Kos untuk mengaktifkan data kamar Anda.</p></section>
    </TenantLedgerLayout>
</template>
