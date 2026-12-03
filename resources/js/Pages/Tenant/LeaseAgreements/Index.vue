<script setup>
import { Head, Link } from '@inertiajs/vue3';
import TenantLedgerLayout from '@/Layouts/TenantLedgerLayout.vue';
import StatusBadge from '@/Components/Owner/StatusBadge.vue';
import WorkspaceIcon from '@/Components/WorkspaceIcon.vue';
import WorkspacePagination from '@/Components/Owner/WorkspacePagination.vue';
import { formatDate } from '@/formatters';
import { useKostRealtime } from '@/useKostRealtime';

const props = defineProps({ agreements: { type: Object, required: true } });
useKostRealtime('tenants', ['lease', 'tenancy'], ['agreements']);
</script>

<template>
    <Head title="Perjanjian sewa" />
    <TenantLedgerLayout active-section="leases" title="Perjanjian sewa" description="Dokumen dan ketentuan penyewaan kamar Anda.">
        <section class="grid gap-4 sm:grid-cols-3">
            <article class="ledger-cell bg-[#E6F0EA] p-4"><div class="font-ledger-label text-[8px] text-[#2A7A4A]">DOKUMEN</div><div class="font-ledger-display mt-2 text-3xl font-bold">{{ agreements.total ?? agreements.data.length }}</div><div class="mt-1 text-[10px] text-[#0A0A0A]/55">terhubung dengan masa sewa</div></article>
            <article class="ledger-cell bg-[#DCE6E6] p-4"><div class="font-ledger-label text-[8px] text-[#1F4A4E]">KAMAR</div><div class="font-ledger-display mt-2 text-3xl font-bold">{{ agreements.data[0]?.tenancy?.room?.room_number ?? '—' }}</div><div class="mt-1 text-[10px] text-[#0A0A0A]/55">penyewaan aktif</div></article>
            <article class="ledger-cell bg-[#F5EFE6] p-4"><div class="font-ledger-label text-[8px] text-[#0A0A0A]/50">AKSES</div><div class="font-ledger-display mt-2 text-xl font-bold">Pribadi</div><div class="mt-1 text-[10px] text-[#0A0A0A]/55">hanya akun Anda</div></article>
        </section>
        <section class="mt-7">
            <div class="mb-4"><div class="font-ledger-label text-[9px] text-[#0A0A0A]/50">LEASE ARCHIVE</div><h2 class="font-ledger-display mt-1 text-2xl font-bold">Dokumen perjanjian</h2></div>
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <article v-for="agreement in agreements.data" :key="agreement.id" class="ledger-cell flex flex-col bg-[#F5EFE6] p-4 transition hover:-translate-y-1 hover:shadow-[0_8px_20px_rgba(10,10,10,.08)]">
                    <div class="flex items-start justify-between"><div class="flex h-10 w-10 items-center justify-center rounded-[8px] border-2 border-[#0A0A0A] bg-[#E8C6B8]"><WorkspaceIcon name="file" /></div><StatusBadge :status="agreement.status" /></div>
                    <div class="font-ledger-label mt-4 text-[8px] text-[#0A0A0A]/50">PERJANJIAN · {{ String(agreement.id).padStart(4, '0') }}</div>
                    <h3 class="font-ledger-display mt-1 text-lg font-bold">Kamar {{ agreement.tenancy.room.room_number }}</h3>
                    <p class="mt-1 text-xs text-[#0A0A0A]/60">{{ formatDate(agreement.start_date) }} — {{ formatDate(agreement.end_date) }}</p>
                    <div class="mt-4 flex flex-wrap gap-1.5">
                        <template v-for="(enabled, rule) in agreement.rules_json" :key="rule"><span v-if="enabled" class="rounded-full border border-[#0A0A0A] px-2 py-1 font-ledger-label text-[7px]">{{ String(rule).replaceAll('_', ' ') }}</span></template>
                    </div>
                    <div class="mt-auto flex gap-2 pt-5">
                        <Link :href="route('tenant.lease-agreements.show', agreement.id)" class="flex min-h-10 flex-1 items-center justify-center gap-1.5 rounded-[8px] border-2 border-[#0A0A0A] bg-white font-ledger-display text-[9px] font-bold uppercase hover:bg-[#E8C6B8]"><WorkspaceIcon name="file" class="h-4 w-4" /> Rincian</Link>
                        <a v-if="agreement.file_path" :href="route('tenant.lease-agreements.file', agreement.id)" class="flex min-h-10 items-center justify-center rounded-[8px] border-2 border-[#0A0A0A] bg-[#1F4A4E] px-3 text-white hover:bg-[#2A7A4A]" :aria-label="`Unduh perjanjian kamar ${agreement.tenancy.room.room_number}`"><WorkspaceIcon name="download" class="h-4 w-4" /></a>
                    </div>
                </article>
                <div v-if="!agreements.data.length" class="ledger-cell flex min-h-56 flex-col items-center justify-center bg-[#F5EFE6] p-8 text-center md:col-span-2 xl:col-span-3"><WorkspaceIcon name="file" class="h-8 w-8 text-[#1F4A4E]" /><h3 class="font-ledger-display mt-3 text-lg font-bold">Belum ada perjanjian tersimpan</h3><p class="mt-1 max-w-sm text-xs text-[#0A0A0A]/55">Perjanjian sewa akan muncul di sini setelah dibuat dan dihubungkan dengan penyewaan Anda.</p></div>
            </div>
            <div class="mt-4 flex justify-end"><WorkspacePagination :links="agreements.links" /></div>
        </section>
    </TenantLedgerLayout>
</template>
