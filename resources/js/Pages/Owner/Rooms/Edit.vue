<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import OwnerWorkspaceLayout from '@/Layouts/OwnerWorkspaceLayout.vue';
import StatusBadge from '@/Components/Owner/StatusBadge.vue';
import WorkspaceIcon from '@/Components/WorkspaceIcon.vue';

const props = defineProps({ room: { type: Object, required: true } });
const form = useForm({
    room_number: props.room.room_number,
    type: props.room.type,
    monthly_price: props.room.monthly_price,
    status: props.room.status === 'occupied' ? '' : props.room.status,
});

function submit() {
    form.transform((data) => {
        const payload = { ...data };

        if (!payload.status) {
            delete payload.status;
        }

        return payload;
    }).patch(route('owner.rooms.update', props.room.id));
}
</script>

<template>
    <Head :title="`Edit ${room.room_number}`" />
    <OwnerWorkspaceLayout active-section="rooms" :title="`Edit kamar ${room.room_number}`" eyebrow="INVENTARIS · UPDATE UNIT" description="Perbarui tipe, harga, atau status perawatan kamar.">
        <template #actions><Link :href="route('owner.rooms.show', room.id)" class="brutal-button inline-flex min-h-10 items-center gap-2 bg-white px-3 text-xs font-bold"><WorkspaceIcon name="arrowRight" class="h-4 w-4 rotate-180" /> Detail kamar</Link></template>
        <form class="brutal-border-heavy brutal-shadow-lg mx-auto max-w-3xl space-y-5 bg-kost-paper p-5 sm:p-7" @submit.prevent="submit">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b-[3px] border-kost-ink pb-4"><div><div class="font-data text-[9px] tracking-[.16em] opacity-50">ROOM REGISTER · UPDATE</div><h2 class="font-display mt-1 text-2xl font-black">{{ room.room_number }}</h2></div><StatusBadge :status="room.status" /></div>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block text-xs font-bold">Nomor kamar<input v-model="form.room_number" required maxlength="50" class="brutal-border mt-1.5 min-h-11 w-full bg-white px-3 text-sm focus:ring-2 focus:ring-kost-green" /><span v-if="form.errors.room_number" class="mt-1 block text-[10px] text-kost-red">{{ form.errors.room_number }}</span></label>
                <label class="block text-xs font-bold">Tipe kamar<select v-model="form.type" required class="brutal-border mt-1.5 min-h-11 w-full bg-white px-3 text-sm focus:ring-2 focus:ring-kost-green"><option value="Standard">Standard</option><option value="Deluxe">Deluxe</option></select><span v-if="form.errors.type" class="mt-1 block text-[10px] text-kost-red">{{ form.errors.type }}</span></label>
            </div>
            <label class="block max-w-sm text-xs font-bold">Harga sewa per bulan (Rp)<input v-model="form.monthly_price" type="number" min="0" required class="brutal-border mt-1.5 min-h-11 w-full bg-white px-3 font-data text-sm focus:ring-2 focus:ring-kost-green" /><span v-if="form.errors.monthly_price" class="mt-1 block text-[10px] text-kost-red">{{ form.errors.monthly_price }}</span></label>
            <div v-if="room.status === 'occupied'" class="block max-w-sm text-xs font-bold">Status kamar<div class="mt-2"><StatusBadge :status="room.status" /></div><div class="mt-2 text-[10px] font-normal opacity-60">Status berubah otomatis saat penyewaan dimulai atau diakhiri.</div></div>
            <label v-else class="block max-w-sm text-xs font-bold">Status kamar<select v-model="form.status" class="brutal-border mt-1.5 min-h-11 w-full bg-white px-3 text-sm focus:ring-2 focus:ring-kost-green"><option value="available">Tersedia</option><option value="maintenance">Perawatan</option></select><span v-if="form.errors.status" class="mt-1 block text-[10px] text-kost-red">{{ form.errors.status }}</span></label>
            <div class="flex flex-col-reverse gap-3 border-t-2 border-kost-ink/20 pt-4 sm:flex-row sm:justify-end"><Link :href="route('owner.rooms.index')" class="brutal-button inline-flex min-h-11 items-center justify-center bg-white px-5 text-xs font-bold">Batal</Link><button type="submit" class="brutal-button inline-flex min-h-11 items-center justify-center gap-2 bg-kost-green px-5 font-display text-xs font-black uppercase text-white" :disabled="form.processing"><WorkspaceIcon name="check" class="h-4 w-4" />Simpan perubahan</button></div>
        </form>
    </OwnerWorkspaceLayout>
</template>
