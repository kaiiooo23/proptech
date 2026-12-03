<script setup>
import { Head, Link } from '@inertiajs/vue3';
import OwnerWorkspaceLayout from '@/Layouts/OwnerWorkspaceLayout.vue';
import StatusBadge from '@/Components/Owner/StatusBadge.vue';
import WorkspaceIcon from '@/Components/WorkspaceIcon.vue';
import { formatDate, formatRupiah } from '@/formatters';
import { useKostRealtime } from '@/useKostRealtime';

defineProps({ room: { type: Object, required: true } });
useKostRealtime('owners', ['room', 'tenancy'], ['room']);
</script>

<template>
    <Head :title="`Kamar ${room.room_number}`" />
    <OwnerWorkspaceLayout active-section="rooms" :title="`Kamar ${room.room_number}`" eyebrow="INVENTARIS · DETAIL UNIT" description="Detail kamar dan riwayat penyewaan.">
        <template #actions><Link :href="route('owner.rooms.edit', room.id)" class="brutal-button inline-flex min-h-10 items-center gap-2 bg-kost-ink px-3 font-display text-[10px] font-black uppercase text-white"><WorkspaceIcon name="edit" class="h-4 w-4" /> Edit kamar</Link></template>
        <div class="grid gap-5 lg:grid-cols-[minmax(0,.9fr)_minmax(0,1.1fr)]">
            <section class="brutal-border-heavy brutal-shadow-lg bg-kost-paper p-5 sm:p-7">
                <div class="flex items-start justify-between gap-3 border-b-[3px] border-kost-ink pb-4"><div><div class="font-data text-[9px] tracking-[.16em] opacity-50">ROOM / {{ String(room.id).padStart(4, '0') }}</div><h2 class="font-display mt-1 text-3xl font-black">{{ room.room_number }}</h2></div><StatusBadge :status="room.status" /></div>
                <div class="mt-5 grid grid-cols-2 gap-4">
                    <div class="border-b border-kost-ink/20 pb-3"><div class="font-data text-[9px] opacity-50">TIPE UNIT</div><div class="mt-1 text-sm font-bold">{{ room.type }}</div></div>
                    <div class="border-b border-kost-ink/20 pb-3"><div class="font-data text-[9px] opacity-50">HARGA / BULAN</div><div class="font-data mt-1 text-sm font-bold">{{ formatRupiah(room.monthly_price) }}</div></div>
                </div>
                <div class="mt-5 flex items-center gap-2"><WorkspaceIcon name="building" class="h-4 w-4" /><span class="text-xs">{{ room.property.name }}</span></div>
                <div class="mt-1 ml-6 text-[11px] opacity-60">{{ room.property.address }}</div>
            </section>

            <section class="brutal-border-heavy brutal-shadow-lg bg-kost-paper">
                <div class="flex items-center justify-between border-b-[3px] border-kost-ink bg-kost-mint p-4"><div><div class="font-data text-[9px] tracking-[.15em] opacity-50">TENANCY LOG</div><h2 class="font-display mt-1 text-lg font-black">Riwayat penghuni</h2></div><span class="font-data text-xs font-bold">{{ room.tenancies.length }} RECORD</span></div>
                <div v-if="room.tenancies.length" class="divide-y divide-kost-ink/15">
                    <Link v-for="tenancy in room.tenancies" :key="tenancy.id" :href="route('owner.tenancies.show', tenancy.id)" class="flex items-center justify-between gap-3 p-4 transition hover:bg-kost-mint/40">
                        <div class="flex min-w-0 items-center gap-3"><div class="brutal-border flex h-9 w-9 shrink-0 items-center justify-center bg-white font-display text-xs font-black">{{ tenancy.user.name.slice(0, 1).toUpperCase() }}</div><div class="min-w-0"><div class="truncate text-sm font-bold">{{ tenancy.user.name }}</div><div class="font-data mt-1 text-[9px] opacity-55">{{ formatDate(tenancy.start_date) }} — {{ formatDate(tenancy.end_date) }}</div></div></div><StatusBadge :status="tenancy.status" />
                    </Link>
                </div>
                <div v-else class="p-8 text-center text-sm opacity-60">Belum ada riwayat penyewaan untuk kamar ini.</div>
            </section>
        </div>
    </OwnerWorkspaceLayout>
</template>
