<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import OwnerWorkspaceLayout from '@/Layouts/OwnerWorkspaceLayout.vue';
import WorkspaceIcon from '@/Components/WorkspaceIcon.vue';
import { localDateInput } from '@/formatters';
import { useKostRealtime } from '@/useKostRealtime';

const props = defineProps({ rooms: { type: Array, default: () => [] }, tenants: { type: Array, default: () => [] } });
useKostRealtime('owners', ['room', 'tenancy'], ['rooms', 'tenants']);
const tenantMode = ref('new');
const form = useForm({ user_id: '', tenant_name: '', tenant_email: '', tenant_phone: '', room_id: '', start_date: localDateInput(), end_date: '' });

function setTenantMode(mode) {
    tenantMode.value = mode;
    form.user_id = '';
    form.tenant_name = '';
    form.tenant_email = '';
    form.tenant_phone = '';
    form.clearErrors();
}

function submit() {
    if (tenantMode.value === 'new') {
        form.user_id = '';
    } else {
        form.tenant_name = '';
        form.tenant_email = '';
        form.tenant_phone = '';
    }

    form.post(route('owner.tenancies.store'));
}
</script>

<template>
    <Head title="Check-in penghuni" />
    <OwnerWorkspaceLayout active-section="tenants" title="Check-in penghuni" eyebrow="TENANCY REGISTER · NEW" description="Pasangkan akun penghuni dengan kamar yang tersedia.">
        <template #actions><Link :href="route('owner.tenancies.index')" class="brutal-button inline-flex min-h-10 items-center gap-2 bg-white px-3 text-xs font-bold"><WorkspaceIcon name="arrowRight" class="h-4 w-4 rotate-180" /> Kembali</Link></template>
        <div class="mx-auto grid max-w-5xl gap-5 lg:grid-cols-[minmax(0,1.2fr)_minmax(260px,.8fr)]">
            <form class="brutal-border-heavy brutal-shadow-lg space-y-5 bg-kost-paper p-5 sm:p-7" @submit.prevent="submit">
                <div class="border-b-[3px] border-kost-ink pb-4"><div class="font-data text-[9px] tracking-[.16em] opacity-50">MOVE-IN RECORD · NEW</div><h2 class="font-display mt-1 text-2xl font-black">Detail penyewaan</h2></div>
                <div>
                    <div class="mb-2 font-data text-[9px] tracking-[.14em] opacity-55">PENGHUNI · PILIH CARA CHECK-IN</div>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" class="brutal-button min-h-10 px-2 font-display text-[10px] font-black uppercase" :class="tenantMode === 'new' ? 'bg-kost-ink text-white' : 'bg-white'" :aria-pressed="tenantMode === 'new'" @click="setTenantMode('new')">Penghuni baru</button>
                        <button type="button" class="brutal-button min-h-10 px-2 font-display text-[10px] font-black uppercase" :class="tenantMode === 'existing' ? 'bg-kost-ink text-white' : 'bg-white'" :aria-pressed="tenantMode === 'existing'" @click="setTenantMode('existing')">Akun sudah ada</button>
                    </div>
                </div>
                <div v-if="tenantMode === 'new'" class="space-y-4 border-l-[3px] border-kost-green pl-4">
                    <label class="block text-xs font-bold">Nama penghuni<span class="text-kost-red"> *</span><input v-model="form.tenant_name" required maxlength="255" autocomplete="name" placeholder="Nama lengkap penghuni" class="brutal-border mt-1.5 min-h-11 w-full bg-white px-3 text-sm focus:ring-2 focus:ring-kost-green" /><span v-if="form.errors.tenant_name" class="mt-1 block text-[10px] text-kost-red">{{ form.errors.tenant_name }}</span></label>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block text-xs font-bold">Email untuk akun<span class="text-kost-red"> *</span><input v-model="form.tenant_email" type="email" required maxlength="255" autocomplete="email" placeholder="nama@email.com" class="brutal-border mt-1.5 min-h-11 w-full bg-white px-3 text-sm focus:ring-2 focus:ring-kost-green" /><span v-if="form.errors.tenant_email" class="mt-1 block text-[10px] text-kost-red">{{ form.errors.tenant_email }}</span></label>
                        <label class="block text-xs font-bold">Nomor telepon<input v-model="form.tenant_phone" type="tel" maxlength="30" autocomplete="tel" placeholder="08…" class="brutal-border mt-1.5 min-h-11 w-full bg-white px-3 text-sm focus:ring-2 focus:ring-kost-green" /><span v-if="form.errors.tenant_phone" class="mt-1 block text-[10px] text-kost-red">{{ form.errors.tenant_phone }}</span></label>
                    </div>
                    <div class="flex items-start gap-2 border-2 border-kost-ink/20 bg-kost-mint p-3 text-[10px] leading-relaxed"><WorkspaceIcon name="send" class="mt-0.5 h-4 w-4 shrink-0" /><span>Akun penghuni dibuat otomatis; link untuk membuat kata sandi dikirim ke email.</span></div>
                </div>
                <label v-else class="block text-xs font-bold">Pilih akun penghuni<span class="text-kost-red"> *</span><select v-model.number="form.user_id" required class="brutal-border mt-1.5 min-h-11 w-full bg-white px-3 text-sm focus:ring-2 focus:ring-kost-green"><option value="" disabled>Pilih akun yang belum memiliki kamar aktif</option><option v-for="tenant in tenants" :key="tenant.id" :value="tenant.id">{{ tenant.name }} · {{ tenant.email }}</option></select><span v-if="form.errors.user_id" class="mt-1 block text-[10px] text-kost-red">{{ form.errors.user_id }}</span><span v-if="!tenants.length" class="mt-1 block text-[10px] opacity-60">Belum ada akun penghuni yang dapat dipilih.</span></label>
                <label class="block text-xs font-bold">Kamar tersedia<span class="text-kost-red"> *</span><select v-model="form.room_id" required class="brutal-border mt-1.5 min-h-11 w-full bg-white px-3 text-sm focus:ring-2 focus:ring-kost-green"><option value="" disabled>Pilih kamar</option><option v-for="room in rooms" :key="room.id" :value="room.id">{{ room.room_number }} · {{ room.type }} · Rp {{ new Intl.NumberFormat('id-ID').format(room.monthly_price) }} / bulan</option></select><span v-if="form.errors.room_id" class="mt-1 block text-[10px] text-kost-red">{{ form.errors.room_id }}</span><span v-if="!rooms.length" class="mt-1 block text-[10px] opacity-60">Tidak ada kamar tersedia saat ini.</span></label>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block text-xs font-bold">Tanggal mulai<span class="text-kost-red"> *</span><input v-model="form.start_date" type="date" required :max="localDateInput()" class="brutal-border mt-1.5 min-h-11 w-full bg-white px-3 text-sm focus:ring-2 focus:ring-kost-green" /><span v-if="form.errors.start_date" class="mt-1 block text-[10px] text-kost-red">{{ form.errors.start_date }}</span></label>
                    <label class="block text-xs font-bold">Tanggal akhir (opsional)<input v-model="form.end_date" type="date" :min="form.start_date" class="brutal-border mt-1.5 min-h-11 w-full bg-white px-3 text-sm focus:ring-2 focus:ring-kost-green" /><span v-if="form.errors.end_date" class="mt-1 block text-[10px] text-kost-red">{{ form.errors.end_date }}</span></label>
                </div>
                <div v-if="form.errors.error" class="border-2 border-kost-red bg-kost-red/10 p-3 text-xs text-kost-red" role="alert">{{ form.errors.error }}</div>
                <div class="flex flex-col-reverse gap-3 border-t-2 border-kost-ink/20 pt-4 sm:flex-row sm:justify-end"><Link :href="route('owner.tenancies.index')" class="brutal-button inline-flex min-h-11 items-center justify-center bg-white px-5 text-xs font-bold">Batal</Link><button type="submit" class="brutal-button inline-flex min-h-11 items-center justify-center gap-2 bg-kost-green px-5 font-display text-xs font-black uppercase text-white disabled:cursor-wait disabled:opacity-70" :disabled="form.processing || !rooms.length || (tenantMode === 'existing' && !tenants.length)"><WorkspaceIcon :name="form.processing ? 'clock' : 'check'" class="h-4 w-4" :class="form.processing ? 'animate-spin' : ''" />{{ form.processing ? 'MENYIMPAN…' : 'KONFIRMASI CHECK-IN' }}</button></div>
            </form>
            <aside class="brutal-border-heavy brutal-shadow h-fit bg-kost-amber p-5"><div class="font-data text-[9px] tracking-[.16em] opacity-60">SYSTEM CHECK</div><h3 class="font-display mt-2 text-lg font-black">Status unit tersinkron otomatis.</h3><p class="mt-2 text-xs leading-relaxed">Saat check-in disimpan, kamar langsung ditandai terisi dan akun penghuni mendapatkan notifikasi.</p><div class="mt-4 flex items-center gap-2 border-t border-kost-ink/25 pt-3"><span class="h-3 w-3 rounded-full border-2 border-kost-ink bg-kost-green" /><span class="font-data text-[9px] font-bold">TRANSAKSI TERLINDUNGI</span></div></aside>
        </div>
    </OwnerWorkspaceLayout>
</template>
