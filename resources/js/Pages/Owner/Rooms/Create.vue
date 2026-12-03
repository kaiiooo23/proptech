<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import OwnerWorkspaceLayout from '@/Layouts/OwnerWorkspaceLayout.vue';
import WorkspaceIcon from '@/Components/WorkspaceIcon.vue';

const form = useForm({ room_number: '', type: '', monthly_price: '' });

function submit() {
    form.post(route('owner.rooms.store'));
}
</script>

<template>
    <Head title="Tambah kamar" />
    <OwnerWorkspaceLayout active-section="rooms" title="Kamar baru" eyebrow="INVENTARIS · TAMBAH UNIT" description="Daftarkan kamar agar bisa langsung dipakai untuk penyewaan.">
        <template #actions><Link :href="route('owner.rooms.index')" class="brutal-button inline-flex min-h-10 items-center gap-2 bg-white px-3 text-xs font-bold"><WorkspaceIcon name="arrowRight" class="h-4 w-4 rotate-180" /> Kembali</Link></template>
        <div class="mx-auto grid max-w-5xl gap-5 lg:grid-cols-[minmax(0,1.2fr)_minmax(260px,.8fr)]">
            <form class="brutal-border-heavy brutal-shadow-lg space-y-5 bg-kost-paper p-5 sm:p-7" @submit.prevent="submit">
                <div class="border-b-[3px] border-kost-ink pb-4"><div class="font-data text-[9px] tracking-[.16em] opacity-50">ROOM REGISTER · NEW</div><h2 class="font-display mt-1 text-2xl font-black">Informasi kamar</h2></div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block text-xs font-bold">Nomor kamar<span class="text-kost-red"> *</span><input v-model="form.room_number" required maxlength="50" autocomplete="off" placeholder="Contoh: A-01" class="brutal-border mt-1.5 min-h-11 w-full bg-white px-3 text-sm focus:ring-2 focus:ring-kost-green" /><span v-if="form.errors.room_number" class="mt-1 block text-[10px] text-kost-red">{{ form.errors.room_number }}</span></label>
                    <label class="block text-xs font-bold">Tipe kamar<span class="text-kost-red"> *</span><select v-model="form.type" required class="brutal-border mt-1.5 min-h-11 w-full bg-white px-3 text-sm focus:ring-2 focus:ring-kost-green"><option value="" disabled>Pilih tipe kamar</option><option value="Standard">Standard</option><option value="Deluxe">Deluxe</option></select><span v-if="form.errors.type" class="mt-1 block text-[10px] text-kost-red">{{ form.errors.type }}</span></label>
                </div>
                <label class="block max-w-sm text-xs font-bold">Harga sewa per bulan (Rp)<span class="text-kost-red"> *</span><input v-model="form.monthly_price" type="number" min="0" step="1000" required inputmode="numeric" placeholder="1500000" class="brutal-border mt-1.5 min-h-11 w-full bg-white px-3 font-data text-sm focus:ring-2 focus:ring-kost-green" /><span v-if="form.errors.monthly_price" class="mt-1 block text-[10px] text-kost-red">{{ form.errors.monthly_price }}</span></label>
                <div class="flex flex-col-reverse gap-3 border-t-2 border-kost-ink/20 pt-4 sm:flex-row sm:justify-end">
                    <Link :href="route('owner.rooms.index')" class="brutal-button inline-flex min-h-11 items-center justify-center bg-white px-5 text-xs font-bold">Batal</Link>
                    <button type="submit" class="brutal-button inline-flex min-h-11 items-center justify-center gap-2 bg-kost-green px-5 font-display text-xs font-black uppercase text-white disabled:cursor-wait disabled:opacity-70" :disabled="form.processing"><WorkspaceIcon :name="form.processing ? 'clock' : 'check'" class="h-4 w-4" :class="form.processing ? 'animate-spin' : ''" />{{ form.processing ? 'MENYIMPAN…' : 'SIMPAN KAMAR' }}</button>
                </div>
            </form>
            <aside class="brutal-border-heavy brutal-shadow h-fit bg-kost-mint p-5">
                <div class="font-data text-[9px] tracking-[.16em] opacity-55">CATATAN SISTEM</div>
                <h3 class="font-display mt-2 text-lg font-black">Status awal: tersedia</h3>
                <p class="mt-2 text-xs leading-relaxed opacity-70">Nomor kamar harus unik. Status kamar akan berpindah otomatis saat penyewaan aktif dibuat atau diakhiri.</p>
                <div class="mt-4 flex items-center gap-2 border-t border-kost-ink/20 pt-3"><span class="h-3 w-3 border border-kost-ink bg-kost-green" /><span class="font-data text-[9px] font-bold">SIAP DIHUNI</span></div>
            </aside>
        </div>
    </OwnerWorkspaceLayout>
</template>
