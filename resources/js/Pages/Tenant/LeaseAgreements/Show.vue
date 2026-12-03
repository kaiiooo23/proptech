<script setup>
import { Head, Link } from '@inertiajs/vue3';
import TenantLedgerLayout from '@/Layouts/TenantLedgerLayout.vue';
import StatusBadge from '@/Components/Owner/StatusBadge.vue';
import WorkspaceIcon from '@/Components/WorkspaceIcon.vue';
import { formatDate } from '@/formatters';
import { useKostRealtime } from '@/useKostRealtime';

const props = defineProps({ agreement: { type: Object, required: true } });
useKostRealtime('tenants', ['lease', 'tenancy'], ['agreement']);
</script>

<template>
    <Head title="Detail perjanjian" />
    <TenantLedgerLayout active-section="leases" title="Detail perjanjian" :description="`${agreement.tenancy.room.property.name} · Kamar ${agreement.tenancy.room.room_number}`">
        <template #actions><Link :href="route('tenant.lease-agreements.index')" class="flex min-h-10 items-center gap-2 rounded-[8px] border-2 border-[#0A0A0A] bg-white px-3 font-ledger-display text-[10px] font-bold uppercase"><WorkspaceIcon name="arrowRight" class="h-4 w-4 rotate-180" /> Semua perjanjian</Link></template>
        <article class="ledger-cell mx-auto max-w-4xl bg-[#F5EFE6] p-5 sm:p-8">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b-2 border-[#0A0A0A] pb-5"><div><div class="font-ledger-label text-[9px] text-[#0A0A0A]/50">LEASE AGREEMENT · {{ String(agreement.id).padStart(4, '0') }}</div><h2 class="font-ledger-display mt-1 text-2xl font-bold">Perjanjian kamar {{ agreement.tenancy.room.room_number }}</h2><p class="mt-1 text-xs text-[#0A0A0A]/60">{{ agreement.tenancy.user.name }}</p></div><StatusBadge :status="agreement.status" /></div>
            <div class="mt-5 grid gap-4 sm:grid-cols-3"><div class="rounded-[8px] border-2 border-[#0A0A0A] bg-[#E6F0EA] p-3"><div class="font-ledger-label text-[8px] text-[#0A0A0A]/50">MULAI</div><div class="font-ledger-mono mt-1 text-xs font-semibold">{{ formatDate(agreement.start_date) }}</div></div><div class="rounded-[8px] border-2 border-[#0A0A0A] bg-white p-3"><div class="font-ledger-label text-[8px] text-[#0A0A0A]/50">AKHIR</div><div class="font-ledger-mono mt-1 text-xs font-semibold">{{ formatDate(agreement.end_date) }}</div></div><div class="rounded-[8px] border-2 border-[#0A0A0A] bg-[#DCE6E6] p-3"><div class="font-ledger-label text-[8px] text-[#0A0A0A]/50">DIBUAT</div><div class="font-ledger-mono mt-1 text-xs font-semibold">{{ formatDate(agreement.created_at) }}</div></div></div>
            <section class="mt-7"><div class="font-ledger-label text-[9px] text-[#0A0A0A]/50">ATURAN SEWA</div><div class="mt-3 grid gap-2 sm:grid-cols-2"><div v-for="(enabled, rule) in agreement.rules_json" :key="rule" class="flex items-center gap-2 rounded-[8px] border-2 border-[#0A0A0A] p-3" :class="enabled ? 'bg-[#E6F0EA]' : 'bg-white opacity-60'"><span class="flex h-5 w-5 items-center justify-center rounded-full border border-[#0A0A0A]" :class="enabled ? 'bg-[#2A7A4A] text-white' : ''"><WorkspaceIcon v-if="enabled" name="check" class="h-3 w-3" /></span><span class="text-xs font-semibold">{{ String(rule).replaceAll('_', ' ') }}</span></div><div v-if="!Object.keys(agreement.rules_json ?? {}).length" class="text-xs text-[#0A0A0A]/55">Tidak ada aturan terstruktur yang dicantumkan.</div></div></section>
            <section v-if="agreement.generated_clause" class="mt-7 border-t-2 border-[#0A0A0A] pt-5"><div class="font-ledger-label text-[9px] text-[#0A0A0A]/50">ISI PERJANJIAN</div><p class="mt-3 whitespace-pre-line text-sm leading-relaxed">{{ agreement.generated_clause }}</p></section>
            <div class="mt-7 flex flex-wrap gap-3 border-t-2 border-[#0A0A0A] pt-5"><a v-if="agreement.file_path" :href="route('tenant.lease-agreements.file', agreement.id)" class="flex min-h-11 items-center gap-2 rounded-[8px] border-2 border-[#0A0A0A] bg-[#1F4A4E] px-4 font-ledger-display text-[10px] font-bold uppercase text-white"><WorkspaceIcon name="download" class="h-4 w-4" />Unduh PDF</a><div v-else class="flex items-center gap-2 text-xs text-[#0A0A0A]/55"><WorkspaceIcon name="file" class="h-4 w-4" />Belum ada file PDF.</div></div>
        </article>
    </TenantLedgerLayout>
</template>
