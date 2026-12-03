<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import OwnerWorkspaceLayout from '@/Layouts/OwnerWorkspaceLayout.vue';
import StatusBadge from '@/Components/Owner/StatusBadge.vue';
import WorkspaceIcon from '@/Components/WorkspaceIcon.vue';
import WorkspacePagination from '@/Components/Owner/WorkspacePagination.vue';
import { formatDate } from '@/formatters';
import { useKostRealtime } from '@/useKostRealtime';

const props = defineProps({ invitations: { type: Object, required: true } });
useKostRealtime('owners', ['invitation'], ['invitations']);
const search = ref('');
const invitations = computed(() => (props.invitations.data ?? []).filter((invitation) => `${invitation.email} ${invitation.room?.room_number ?? ''}`.toLowerCase().includes(search.value.trim().toLowerCase())));

function statusFor(invitation) {
    if (invitation.accepted_at) return 'active';
    return new Date(invitation.expires_at) < new Date() ? 'ended' : 'pending';
}
</script>

<template>
    <Head title="Undangan penghuni" />
    <OwnerWorkspaceLayout active-section="tenants" title="Undangan penghuni" eyebrow="TENANCY REGISTER · INVITATIONS" description="Undang calon penghuni membuat akun dan mengaktifkan penyewaan.">
        <template #actions><Link :href="route('owner.tenant-invitations.create')" class="brutal-button inline-flex min-h-10 items-center gap-2 bg-kost-amber px-3 font-display text-[10px] font-black uppercase"><WorkspaceIcon name="plus" class="h-4 w-4" /> Buat undangan</Link></template>
        <section class="brutal-border-heavy brutal-shadow-lg bg-kost-paper">
            <div class="flex flex-col gap-3 border-b-[3px] border-kost-ink p-4 sm:flex-row sm:items-center sm:justify-between"><div><div class="font-data text-[9px] tracking-[.15em] opacity-50">INVITATION LOG · {{ props.invitations.total ?? props.invitations.data.length }} RECORD</div><h2 class="font-display mt-1 text-lg font-black">Undangan terkirim</h2></div><label class="brutal-border flex min-h-10 items-center gap-2 bg-white px-3 sm:w-64"><WorkspaceIcon name="search" class="h-4 w-4 opacity-50" /><span class="sr-only">Cari undangan</span><input v-model="search" class="min-w-0 flex-1 border-0 bg-transparent p-0 text-xs focus:ring-0" placeholder="Email atau kamar…" /></label></div>
            <div class="divide-y divide-kost-ink/15">
                <div v-for="invitation in invitations" :key="invitation.id" class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex min-w-0 items-center gap-3"><div class="brutal-border flex h-10 w-10 shrink-0 items-center justify-center bg-kost-mint"><WorkspaceIcon name="send" class="h-5 w-5" /></div><div class="min-w-0"><div class="truncate text-sm font-bold">{{ invitation.email }}</div><div class="font-data mt-1 text-[9px] opacity-55">KAMAR {{ invitation.room?.room_number ?? '—' }} · MULAI {{ formatDate(invitation.start_date) }}</div></div></div>
                    <div class="flex items-center justify-between gap-3 sm:justify-end"><span class="font-data text-[9px] opacity-55">{{ invitation.accepted_at ? `DITERIMA ${formatDate(invitation.accepted_at)}` : `KEDALUWARSA ${formatDate(invitation.expires_at)}` }}</span><StatusBadge :status="statusFor(invitation)" /></div>
                </div>
                <div v-if="!invitations.length" class="p-12 text-center"><div class="font-display text-lg font-black">Belum ada undangan.</div><p class="mt-1 text-xs opacity-60">Kirim link undangan 48 jam untuk onboarding penghuni baru.</p></div>
            </div>
            <div class="flex justify-end border-t-2 border-kost-ink p-3"><WorkspacePagination :links="props.invitations.links" /></div>
        </section>
    </OwnerWorkspaceLayout>
</template>
