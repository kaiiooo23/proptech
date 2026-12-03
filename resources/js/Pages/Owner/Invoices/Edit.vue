<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import OwnerWorkspaceLayout from '@/Layouts/OwnerWorkspaceLayout.vue';
import WorkspaceIcon from '@/Components/WorkspaceIcon.vue';
import { formatRupiah } from '@/formatters';

const props = defineProps({ invoice: { type: Object, required: true } });
const form = useForm({ room_fee: props.invoice.room_fee, utility_fee: props.invoice.utility_fee, due_date: props.invoice.due_date });

function submit() {
    form.patch(route('owner.invoices.update', props.invoice.id));
}
</script>

<template>
    <Head title="Edit tagihan" />
    <OwnerWorkspaceLayout active-section="invoices" title="Edit tagihan" eyebrow="BILLING LEDGER · UPDATE" :description="`${invoice.tenancy.user.name} · Kamar ${invoice.tenancy.room.room_number}`">
        <form class="brutal-border-heavy brutal-shadow-lg mx-auto max-w-3xl space-y-5 bg-kost-paper p-5 sm:p-7" @submit.prevent="submit">
            <div class="border-b-[3px] border-kost-ink pb-4"><div class="font-data text-[9px] tracking-[.16em] opacity-50">TAG-{{ String(invoice.id).padStart(4, '0') }}</div><h2 class="font-display mt-1 text-2xl font-black">Perbarui rincian</h2><p class="mt-1 text-xs opacity-60">Nilai dapat diperbarui sebelum pembayaran pertama dicatat.</p></div>
            <div class="grid gap-4 sm:grid-cols-2"><label class="block text-xs font-bold">Biaya kamar (Rp)<input v-model="form.room_fee" type="number" min="0" required class="brutal-border mt-1.5 min-h-11 w-full bg-white px-3 font-data text-sm focus:ring-2 focus:ring-kost-green" /><span v-if="form.errors.room_fee" class="mt-1 block text-[10px] text-kost-red">{{ form.errors.room_fee }}</span></label><label class="block text-xs font-bold">Utilitas (Rp)<input v-model="form.utility_fee" type="number" min="0" required class="brutal-border mt-1.5 min-h-11 w-full bg-white px-3 font-data text-sm focus:ring-2 focus:ring-kost-green" /><span v-if="form.errors.utility_fee" class="mt-1 block text-[10px] text-kost-red">{{ form.errors.utility_fee }}</span></label></div>
            <label class="block max-w-sm text-xs font-bold">Jatuh tempo<input v-model="form.due_date" type="date" required class="brutal-border mt-1.5 min-h-11 w-full bg-white px-3 text-sm focus:ring-2 focus:ring-kost-green" /><span v-if="form.errors.due_date" class="mt-1 block text-[10px] text-kost-red">{{ form.errors.due_date }}</span></label>
            <div class="brutal-border flex items-center justify-between gap-3 bg-kost-mint p-4"><span class="font-display font-black">TOTAL BARU</span><span class="font-data text-lg font-bold">{{ formatRupiah(Number(form.room_fee || 0) + Number(form.utility_fee || 0)) }}</span></div>
            <div class="flex flex-col-reverse gap-3 border-t-2 border-kost-ink/20 pt-4 sm:flex-row sm:justify-end"><Link :href="route('owner.invoices.show', invoice.id)" class="brutal-button inline-flex min-h-11 items-center justify-center bg-white px-5 text-xs font-bold">Batal</Link><button type="submit" class="brutal-button inline-flex min-h-11 items-center justify-center gap-2 bg-kost-green px-5 font-display text-xs font-black uppercase text-white" :disabled="form.processing"><WorkspaceIcon name="check" class="h-4 w-4" />Simpan perubahan</button></div>
        </form>
    </OwnerWorkspaceLayout>
</template>
