<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import OwnerWorkspaceLayout from '@/Layouts/OwnerWorkspaceLayout.vue';
import WorkspaceIcon from '@/Components/WorkspaceIcon.vue';
import StatusBadge from '@/Components/Owner/StatusBadge.vue';
import WorkspacePagination from '@/Components/Owner/WorkspacePagination.vue';
import { formatRupiah } from '@/formatters';
import { useKostRealtime } from '@/useKostRealtime';

const props = defineProps({ rooms: { type: Object, required: true } });
useKostRealtime('owners', ['room', 'tenancy'], ['rooms']);
const search = ref('');
const activeFilter = ref('all');
const rooms = computed(() => (props.rooms.data ?? []).filter((room) => {
    const query = search.value.trim().toLowerCase();
    const matchesQuery = !query || `${room.room_number} ${room.type} ${room.active_tenancy?.user?.name ?? ''}`.toLowerCase().includes(query);
    const matchesStatus = activeFilter.value === 'all' || room.status === activeFilter.value;

    return matchesQuery && matchesStatus;
}));
const availableCount = computed(() => (props.rooms.data ?? []).filter((room) => room.status === 'available').length);
const occupiedCount = computed(() => (props.rooms.data ?? []).filter((room) => room.status === 'occupied').length);
const maintenanceCount = computed(() => (props.rooms.data ?? []).filter((room) => room.status === 'maintenance').length);
</script>

<template>
    <Head title="Kamar" />
    <OwnerWorkspaceLayout active-section="rooms" title="Kamar" eyebrow="INVENTARIS · 02 / KOST" description="Pantau ketersediaan, penghuni aktif, dan harga sewa kamar.">
        <template #actions>
            <Link :href="route('owner.rooms.create')" class="brutal-button inline-flex min-h-10 items-center gap-2 bg-kost-ink px-3 font-display text-[10px] font-black uppercase tracking-[.08em] text-white sm:px-4">
                <WorkspaceIcon name="plus" class="h-4 w-4" />
                <span class="hidden sm:inline">Tambah kamar</span>
                <span class="sm:hidden">Tambah</span>
            </Link>
        </template>

        <section class="grid grid-cols-3 gap-3">
            <div class="brutal-card p-3 sm:p-4"><div class="font-data text-[8px] tracking-[.12em] opacity-50 sm:text-[9px]">TERSEDIA</div><div class="font-display mt-1 text-2xl font-black">{{ availableCount }}</div><div class="mt-1 text-[9px] opacity-55">siap ditempati</div></div>
            <div class="brutal-card bg-kost-ink p-3 text-white sm:p-4"><div class="font-data text-[8px] tracking-[.12em] opacity-65 sm:text-[9px]">TERISI</div><div class="font-display mt-1 text-2xl font-black">{{ occupiedCount }}</div><div class="mt-1 text-[9px] opacity-65">penghuni aktif</div></div>
            <div class="brutal-card bg-kost-amber p-3 sm:p-4"><div class="font-data text-[8px] tracking-[.12em] opacity-65 sm:text-[9px]">PERAWATAN</div><div class="font-display mt-1 text-2xl font-black">{{ maintenanceCount }}</div><div class="mt-1 text-[9px] opacity-65">tidak tersedia</div></div>
        </section>

        <section class="brutal-border-heavy brutal-shadow mt-5 bg-kost-paper">
            <div class="flex flex-col gap-3 border-b-[3px] border-kost-ink p-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="font-data text-[9px] tracking-[.16em] opacity-50">ROOM REGISTER · {{ props.rooms.total ?? props.rooms.data.length }} RECORD</div>
                    <h2 class="font-display mt-1 text-lg font-black">Daftar kamar</h2>
                </div>
                <div class="flex flex-col gap-2 sm:flex-row">
                    <label class="brutal-border flex min-h-10 items-center gap-2 bg-white px-3 sm:w-56">
                        <WorkspaceIcon name="search" class="h-4 w-4 opacity-50" />
                        <span class="sr-only">Cari kamar</span>
                        <input v-model="search" class="min-w-0 flex-1 border-0 bg-transparent p-0 text-xs focus:ring-0" placeholder="Nomor kamar / penghuni" />
                    </label>
                    <select v-model="activeFilter" class="brutal-border min-h-10 bg-white px-3 text-xs font-bold focus:ring-2 focus:ring-kost-green">
                        <option value="all">Semua status</option>
                        <option value="available">Tersedia</option>
                        <option value="occupied">Terisi</option>
                        <option value="maintenance">Perawatan</option>
                    </select>
                </div>
            </div>

            <div class="hidden overflow-x-auto md:block">
                <table class="w-full min-w-[760px] text-left">
                    <thead class="border-b-[3px] border-kost-ink bg-kost-mint font-data text-[9px] tracking-[.13em]">
                        <tr><th class="px-4 py-3">KAMAR</th><th class="px-4 py-3">TIPE</th><th class="px-4 py-3">PENGHUNI</th><th class="px-4 py-3">HARGA / BULAN</th><th class="px-4 py-3">STATUS</th><th class="px-4 py-3 text-right">AKSI</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="(room, index) in rooms" :key="room.id" class="border-b border-kost-ink/15 transition-colors hover:bg-kost-mint/40" :style="{ animationDelay: `${index * 45}ms` }">
                            <td class="px-4 py-3.5"><Link :href="route('owner.rooms.show', room.id)" class="font-display font-black underline decoration-transparent underline-offset-4 hover:decoration-kost-ink">{{ room.room_number }}</Link></td>
                            <td class="px-4 py-3.5 text-xs">{{ room.type }}</td>
                            <td class="px-4 py-3.5 text-xs">{{ room.active_tenancy?.user?.name ?? '—' }}</td>
                            <td class="font-data px-4 py-3.5 text-xs font-bold">{{ formatRupiah(room.monthly_price) }}</td>
                            <td class="px-4 py-3.5"><StatusBadge :status="room.status" /></td>
                            <td class="px-4 py-3.5 text-right"><Link :href="route('owner.rooms.edit', room.id)" class="inline-flex items-center gap-1 border-b border-kost-ink pb-0.5 text-[10px] font-bold"><WorkspaceIcon name="edit" class="h-3.5 w-3.5" /> Edit</Link></td>
                        </tr>
                        <tr v-if="!rooms.length"><td colspan="6" class="px-4 py-12 text-center text-sm opacity-60">Tidak ada kamar yang sesuai filter.</td></tr>
                    </tbody>
                </table>
            </div>

            <div class="space-y-3 p-3 md:hidden">
                <article v-for="room in rooms" :key="room.id" class="brutal-card p-3">
                    <div class="flex items-start justify-between gap-3">
                        <div><Link :href="route('owner.rooms.show', room.id)" class="font-display text-lg font-black">{{ room.room_number }}</Link><div class="text-xs opacity-60">{{ room.type }}</div></div>
                        <StatusBadge :status="room.status" />
                    </div>
                    <div class="mt-3 flex items-end justify-between border-t border-kost-ink/15 pt-3">
                        <div><div class="font-data text-[8px] opacity-50">HARGA / BULAN</div><div class="font-data mt-1 text-xs font-bold">{{ formatRupiah(room.monthly_price) }}</div></div>
                        <Link :href="route('owner.rooms.edit', room.id)" class="brutal-button flex min-h-9 items-center gap-1 bg-white px-2 text-[10px] font-bold"><WorkspaceIcon name="edit" class="h-3.5 w-3.5" /> Edit</Link>
                    </div>
                </article>
                <div v-if="!rooms.length" class="py-10 text-center text-sm opacity-60">Tidak ada kamar yang sesuai filter.</div>
            </div>

            <div class="flex justify-end border-t-2 border-kost-ink p-3"><WorkspacePagination :links="props.rooms.links" /></div>
        </section>
    </OwnerWorkspaceLayout>
</template>
