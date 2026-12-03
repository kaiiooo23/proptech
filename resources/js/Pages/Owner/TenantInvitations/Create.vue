<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import OwnerWorkspaceLayout from '@/Layouts/OwnerWorkspaceLayout.vue';
import WorkspaceIcon from '@/Components/WorkspaceIcon.vue';
import { localDateInput } from '@/formatters';
import { useKostRealtime } from '@/useKostRealtime';

defineProps({ rooms: { type: Array, default: () => [] } });
useKostRealtime('owners', ['room', 'tenancy'], ['rooms']);
const form = useForm({ email: '', room_id: '', start_date: localDateInput(), end_date: '' });

function submit() {
    form.post(route('owner.tenant-invitations.store'));
}
</script>

<template>
    <Head title="Undang penghuni" />
    <OwnerWorkspaceLayout active-section="tenants" title="Undang penghuni" eyebrow="TENANCY REGISTER · ONBOARDING" description="Link aman berlaku 48 jam dan hanya dapat digunakan satu kali.">
        <template #actions><Link :href="route('owner.tenant-invitations.index')" class="brutal-button inline-flex min-h-10 items-center gap-2 bg-white px-3 text-xs font-bold"><WorkspaceIcon name="arrowRight" class="h-4 w-4 rotate-180" /> Daftar undangan</Link></template>
        <div class="mx-auto grid max-w-5xl gap-5 lg:grid-cols-[minmax(0,1.2fr)_minmax(260px,.8fr)]">
            <form class="brutal-border-heavy brutal-shadow-lg space-y-5 bg-kost-paper p-5 sm:p-7" @submit.prevent="submit">
                <div class="border-b-[3px] border-kost-ink pb-4"><div class="font-data text-[9px] tracking-[.16em] opacity-50">TENANT INVITATION · NEW</div><h2 class="font-display mt-1 text-2xl font-black">Kirim undangan</h2></div>
                <label class="block text-xs font-bold">Email calon penghuni<span class="text-kost-red"> *</span><input v-model="form.email" type="email" required maxlength="255" autocomplete="email" placeholder="nama@email.com" class="brutal-border mt-1.5 min-h-11 w-full bg-white px-3 text-sm focus:ring-2 focus:ring-kost-green" /><span v-if="form.errors.email" class="mt-1 block text-[10px] text-kost-red">{{ form.errors.email }}</span></label>
                <label class="block text-xs font-bold">Kamar yang dipesan<span class="text-kost-red"> *</span><select v-model="form.room_id" required class="brutal-border mt-1.5 min-h-11 w-full bg-white px-3 text-sm focus:ring-2 focus:ring-kost-green"><option value="" disabled>Pilih kamar tersedia</option><option v-for="room in rooms" :key="room.id" :value="room.id">{{ room.room_number }} · {{ room.type }} · Rp {{ new Intl.NumberFormat('id-ID').format(room.monthly_price) }}</option></select><span v-if="form.errors.room_id" class="mt-1 block text-[10px] text-kost-red">{{ form.errors.room_id }}</span></label>
                <div class="grid gap-4 sm:grid-cols-2"><label class="block text-xs font-bold">Mulai sewa<span class="text-kost-red"> *</span><input v-model="form.start_date" type="date" required :max="localDateInput()" class="brutal-border mt-1.5 min-h-11 w-full bg-white px-3 text-sm focus:ring-2 focus:ring-kost-green" /><span v-if="form.errors.start_date" class="mt-1 block text-[10px] text-kost-red">{{ form.errors.start_date }}</span></label><label class="block text-xs font-bold">Akhir sewa (opsional)<input v-model="form.end_date" type="date" :min="form.start_date" class="brutal-border mt-1.5 min-h-11 w-full bg-white px-3 text-sm focus:ring-2 focus:ring-kost-green" /><span v-if="form.errors.end_date" class="mt-1 block text-[10px] text-kost-red">{{ form.errors.end_date }}</span></label></div>
                <div class="flex flex-col-reverse gap-3 border-t-2 border-kost-ink/20 pt-4 sm:flex-row sm:justify-end"><Link :href="route('owner.tenant-invitations.index')" class="brutal-button inline-flex min-h-11 items-center justify-center bg-white px-5 text-xs font-bold">Batal</Link><button type="submit" class="brutal-button inline-flex min-h-11 items-center justify-center gap-2 bg-kost-green px-5 font-display text-xs font-black uppercase text-white" :disabled="form.processing || !rooms.length"><WorkspaceIcon name="send" class="h-4 w-4" />{{ form.processing ? 'MENGIRIM…' : 'KIRIM UNDANGAN' }}</button></div>
            </form>
            <aside class="brutal-border-heavy brutal-shadow h-fit bg-kost-ink p-5 text-white"><div class="font-data text-[9px] tracking-[.16em] opacity-55">SECURE ONBOARDING</div><h3 class="font-display mt-2 text-xl font-black">Link unik, sekali pakai.</h3><p class="mt-2 text-xs leading-relaxed opacity-75">Calon penghuni membuat kata sandi sendiri. Setelah undangan diterima, penyewaan dicatat dan kamar otomatis menjadi terisi.</p><div class="mt-4 border-t border-white/25 pt-3 font-data text-[9px] opacity-65">TOKEN HASHED · TTL 48H · SIGNED URL</div></aside>
        </div>
    </OwnerWorkspaceLayout>
</template>
