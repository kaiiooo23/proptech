<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import OwnerWorkspaceLayout from '@/Layouts/OwnerWorkspaceLayout.vue';
import WorkspaceIcon from '@/Components/WorkspaceIcon.vue';
import { formatDate, localDateInput } from '@/formatters';

const props = defineProps({ tenancy: { type: Object, required: true } });
const form = useForm({ status: 'ended', end_date: localDateInput() });

function submit() {
    form.patch(route('owner.tenancies.update', props.tenancy.id));
}
</script>

<template>
    <Head title="Check-out penghuni" />
    <OwnerWorkspaceLayout active-section="tenants" title="Check-out penghuni" eyebrow="TENANCY FILE · CLOSE OUT" :description="`${tenancy.user.name} · Kamar ${tenancy.room.room_number}`">
        <div class="mx-auto grid max-w-4xl gap-5 lg:grid-cols-[minmax(0,1fr)_300px]">
            <form class="brutal-border-heavy brutal-shadow-lg space-y-5 bg-kost-paper p-5 sm:p-7" @submit.prevent="submit">
                <div class="border-b-[3px] border-kost-ink pb-4"><div class="font-data text-[9px] tracking-[.16em] opacity-50">CHECK-OUT RECORD</div><h2 class="font-display mt-1 text-2xl font-black">Akhiri masa sewa</h2><p class="mt-1 text-xs opacity-60">Status kamar akan otomatis kembali menjadi tersedia.</p></div>
                <div class="grid grid-cols-2 gap-3"><div class="brutal-border bg-kost-mint p-3"><div class="font-data text-[8px] opacity-55">PENGHUNI</div><div class="mt-1 text-xs font-bold">{{ tenancy.user.name }}</div></div><div class="brutal-border bg-white p-3"><div class="font-data text-[8px] opacity-55">KAMAR</div><div class="font-display mt-1 text-lg font-black">{{ tenancy.room.room_number }}</div></div></div>
                <label class="block max-w-sm text-xs font-bold">Tanggal check-out<input v-model="form.end_date" type="date" required :min="tenancy.start_date" :max="localDateInput()" class="brutal-border mt-1.5 min-h-11 w-full bg-white px-3 text-sm focus:ring-2 focus:ring-kost-green" /><span v-if="form.errors.end_date" class="mt-1 block text-[10px] text-kost-red">{{ form.errors.end_date }}</span></label>
                <div class="flex flex-col-reverse gap-3 border-t-2 border-kost-ink/20 pt-4 sm:flex-row sm:justify-end"><Link :href="route('owner.tenancies.show', tenancy.id)" class="brutal-button inline-flex min-h-11 items-center justify-center bg-white px-5 text-xs font-bold">Batal</Link><button type="submit" class="brutal-button inline-flex min-h-11 items-center justify-center gap-2 bg-kost-red px-5 font-display text-xs font-black uppercase text-white" :disabled="form.processing"><WorkspaceIcon name="close" class="h-4 w-4" />Konfirmasi check-out</button></div>
            </form>
            <aside class="brutal-border-heavy brutal-shadow h-fit bg-kost-amber p-5"><div class="font-data text-[9px] tracking-[.15em] opacity-60">SISTEM AKAN MEMPERBARUI</div><div class="mt-3 space-y-3 text-xs"><div class="flex items-center gap-2"><WorkspaceIcon name="check" class="h-4 w-4" />Riwayat penyewaan ditutup</div><div class="flex items-center gap-2"><WorkspaceIcon name="check" class="h-4 w-4" />Kamar menjadi tersedia</div><div class="flex items-center gap-2"><WorkspaceIcon name="check" class="h-4 w-4" />Tagihan lama tetap tersimpan</div></div><div class="font-data mt-4 border-t border-kost-ink/25 pt-3 text-[9px] opacity-65">MULAI {{ formatDate(tenancy.start_date) }}</div></aside>
        </div>
    </OwnerWorkspaceLayout>
</template>
