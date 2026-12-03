<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import TenantLedgerLayout from '@/Layouts/TenantLedgerLayout.vue';
import WorkspaceIcon from '@/Components/WorkspaceIcon.vue';

const form = useForm({ description: '', urgency_level: 'normal', technician_category: 'general', photo: null });

function submit() {
    form.post(route('tenant.maintenance-tickets.store'), { forceFormData: true });
}
</script>

<template>
    <Head title="Lapor kerusakan" />
    <TenantLedgerLayout active-section="tickets" title="Lapor kerusakan" description="Ceritakan kendala di kamar Anda. Foto membantu Ibu Kos memahami masalahnya.">
        <template #actions><Link :href="route('tenant.maintenance-tickets.index')" class="flex min-h-10 items-center gap-2 rounded-[8px] border-2 border-[#0A0A0A] bg-white px-3 font-ledger-display text-[10px] font-bold uppercase"><WorkspaceIcon name="arrowRight" class="h-4 w-4 rotate-180" /> Kembali</Link></template>
        <div class="mx-auto grid max-w-5xl gap-5 lg:grid-cols-[minmax(0,1.15fr)_minmax(260px,.85fr)]">
            <form class="ledger-cell bg-[#F5EFE6] p-5 sm:p-7" @submit.prevent="submit">
                <div class="border-b-2 border-[#0A0A0A] pb-4"><div class="font-ledger-label text-[9px] text-[#0A0A0A]/50">MAINTENANCE REQUEST · NEW</div><h2 class="font-ledger-display mt-1 text-2xl font-bold">Detail komplain</h2></div>
                <div class="mt-5 space-y-4">
                    <label class="block text-xs font-semibold">Deskripsi kerusakan<span class="text-[#C03A3A]"> *</span><textarea v-model="form.description" required minlength="10" maxlength="5000" rows="5" placeholder="Contoh: keran kamar mandi bocor sejak pagi…" class="mt-1.5 w-full resize-y rounded-[8px] border-2 border-[#0A0A0A] bg-white px-3 py-2 text-sm focus:ring-2 focus:ring-[#1F4A4E]" /><span class="mt-1 block text-[10px] text-[#0A0A0A]/50">Minimal 10 karakter. {{ form.description.length }}/5000</span><span v-if="form.errors.description" class="mt-1 block text-[10px] text-[#C03A3A]">{{ form.errors.description }}</span></label>
                    <div class="grid gap-4 sm:grid-cols-2"><label class="block text-xs font-semibold">Jenis masalah<select v-model="form.technician_category" class="mt-1.5 min-h-11 w-full rounded-[8px] border-2 border-[#0A0A0A] bg-white px-3 text-sm focus:ring-2 focus:ring-[#1F4A4E]"><option value="general">Umum</option><option value="plumbing">Pipa / air</option><option value="electrical">Listrik</option><option value="furniture">Furnitur</option><option value="other">Lainnya</option></select></label><label class="block text-xs font-semibold">Urgensi<select v-model="form.urgency_level" required class="mt-1.5 min-h-11 w-full rounded-[8px] border-2 border-[#0A0A0A] bg-white px-3 text-sm focus:ring-2 focus:ring-[#1F4A4E]"><option value="low">Rendah</option><option value="normal">Normal</option><option value="high">Tinggi</option><option value="urgent">Mendesak</option></select></label></div>
                    <label class="block text-xs font-semibold">Foto pendukung (opsional)<input type="file" accept="image/jpeg,image/png,image/webp" class="mt-1.5 block w-full rounded-[8px] border-2 border-dashed border-[#0A0A0A] bg-white p-3 text-xs file:mr-3 file:rounded-[6px] file:border-2 file:border-[#0A0A0A] file:bg-[#E6F0EA] file:px-2 file:py-1 file:text-[10px] file:font-bold" @input="form.photo = $event.target.files[0] ?? null" /><span class="mt-1 block text-[9px] text-[#0A0A0A]/50">JPG, PNG, atau WebP · maksimal 5 MB</span><span v-if="form.errors.photo" class="mt-1 block text-[10px] text-[#C03A3A]">{{ form.errors.photo }}</span></label>
                    <div class="flex flex-col-reverse gap-3 border-t-2 border-[#0A0A0A]/20 pt-4 sm:flex-row sm:justify-end"><Link :href="route('tenant.maintenance-tickets.index')" class="rounded-[8px] border-2 border-[#0A0A0A] bg-white px-5 py-3 text-center text-xs font-bold">Batal</Link><button type="submit" class="rounded-[8px] border-2 border-[#0A0A0A] bg-[#1F4A4E] px-5 py-3 font-ledger-display text-xs font-bold uppercase text-white disabled:cursor-wait disabled:opacity-60" :disabled="form.processing">{{ form.processing ? 'MENGIRIM…' : 'KIRIM KOMPLAIN' }}</button></div>
                </div>
            </form>
            <aside class="ledger-cell h-fit bg-[#DCE6E6] p-5"><div class="font-ledger-label text-[9px] text-[#1F4A4E]">ALUR PENANGANAN</div><h3 class="font-ledger-display mt-2 text-xl font-bold">Apa yang terjadi berikutnya?</h3><ol class="mt-5 space-y-4"><li class="flex gap-3"><span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border-2 border-[#0A0A0A] bg-[#E8C6B8] font-ledger-mono text-[10px] font-bold">1</span><span class="pt-1 text-xs">Laporan langsung masuk ke inbox Ibu Kos.</span></li><li class="flex gap-3"><span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border-2 border-[#0A0A0A] bg-white font-ledger-mono text-[10px] font-bold">2</span><span class="pt-1 text-xs">Status berubah saat laporan mulai ditangani.</span></li><li class="flex gap-3"><span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border-2 border-[#0A0A0A] bg-white font-ledger-mono text-[10px] font-bold">3</span><span class="pt-1 text-xs">Anda menerima update saat status atau catatan diperbarui.</span></li></ol></aside>
        </div>
    </TenantLedgerLayout>
</template>
