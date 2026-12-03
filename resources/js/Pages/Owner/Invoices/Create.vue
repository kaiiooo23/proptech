<script setup>
import { computed, watch } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import OwnerWorkspaceLayout from '@/Layouts/OwnerWorkspaceLayout.vue';
import WorkspaceIcon from '@/Components/WorkspaceIcon.vue';
import { formatRupiah, localDateInput, localMonthInput } from '@/formatters';
import { useKostRealtime } from '@/useKostRealtime';

const props = defineProps({ tenancies: { type: Array, default: () => [] } });
useKostRealtime('owners', ['tenancy', 'invoice'], ['tenancies']);
const url = new URL(usePage().url, window.location.origin);
const queryTenancy = Number(url.searchParams.get('tenancy_id')) || '';
const period = localMonthInput();
const form = useForm({ tenancy_id: queryTenancy, period_month: period, room_fee: '', utility_fee: 0, due_date: localDateInput() });
const selectedTenancy = computed(() => props.tenancies.find((tenancy) => Number(tenancy.id) === Number(form.tenancy_id)) ?? null);
const total = computed(() => Number(form.room_fee || 0) + Number(form.utility_fee || 0));

watch(selectedTenancy, (tenancy) => {
    if (tenancy) form.room_fee = tenancy.room.monthly_price;
}, { immediate: true });

function submit() {
    form.post(route('owner.invoices.store'));
}
</script>

<template>
    <Head title="Buat tagihan" />
    <OwnerWorkspaceLayout active-section="invoices" title="Tagihan baru" eyebrow="BILLING LEDGER · CREATE" description="Buat tagihan bulanan untuk satu penyewaan aktif.">
        <template #actions><Link :href="route('owner.invoices.index')" class="brutal-button inline-flex min-h-10 items-center gap-2 bg-white px-3 text-xs font-bold"><WorkspaceIcon name="arrowRight" class="h-4 w-4 rotate-180" /> Kembali</Link></template>
        <div class="mx-auto grid max-w-5xl gap-5 lg:grid-cols-[minmax(0,1.2fr)_minmax(260px,.8fr)]">
            <form class="brutal-border-heavy brutal-shadow-lg space-y-5 bg-kost-paper p-5 sm:p-7" @submit.prevent="submit">
                <div class="border-b-[3px] border-kost-ink pb-4"><div class="font-data text-[9px] tracking-[.16em] opacity-50">INVOICE RECORD · NEW</div><h2 class="font-display mt-1 text-2xl font-black">Rincian tagihan</h2></div>
                <label class="block text-xs font-bold">Penghuni dan kamar<span class="text-kost-red"> *</span><select v-model.number="form.tenancy_id" required class="brutal-border mt-1.5 min-h-11 w-full bg-white px-3 text-sm focus:ring-2 focus:ring-kost-green"><option value="" disabled>Pilih penyewaan aktif</option><option v-for="tenancy in tenancies" :key="tenancy.id" :value="tenancy.id">{{ tenancy.user.name }} · Kamar {{ tenancy.room.room_number }}</option></select><span v-if="form.errors.tenancy_id" class="mt-1 block text-[10px] text-kost-red">{{ form.errors.tenancy_id }}</span></label>
                <div class="grid gap-4 sm:grid-cols-2"><label class="block text-xs font-bold">Periode tagihan<span class="text-kost-red"> *</span><input v-model="form.period_month" type="month" required class="brutal-border mt-1.5 min-h-11 w-full bg-white px-3 font-data text-sm focus:ring-2 focus:ring-kost-green" /><span v-if="form.errors.period_month" class="mt-1 block text-[10px] text-kost-red">{{ form.errors.period_month }}</span></label><label class="block text-xs font-bold">Jatuh tempo<span class="text-kost-red"> *</span><input v-model="form.due_date" type="date" required :min="localDateInput()" class="brutal-border mt-1.5 min-h-11 w-full bg-white px-3 text-sm focus:ring-2 focus:ring-kost-green" /><span v-if="form.errors.due_date" class="mt-1 block text-[10px] text-kost-red">{{ form.errors.due_date }}</span></label></div>
                <div class="grid gap-4 sm:grid-cols-2"><label class="block text-xs font-bold">Biaya kamar (Rp)<span class="text-kost-red"> *</span><input v-model="form.room_fee" type="number" min="0" step="1000" required class="brutal-border mt-1.5 min-h-11 w-full bg-white px-3 font-data text-sm focus:ring-2 focus:ring-kost-green" /><span v-if="form.errors.room_fee" class="mt-1 block text-[10px] text-kost-red">{{ form.errors.room_fee }}</span></label><label class="block text-xs font-bold">Utilitas listrik / air (Rp)<input v-model="form.utility_fee" type="number" min="0" step="1000" class="brutal-border mt-1.5 min-h-11 w-full bg-white px-3 font-data text-sm focus:ring-2 focus:ring-kost-green" /><span v-if="form.errors.utility_fee" class="mt-1 block text-[10px] text-kost-red">{{ form.errors.utility_fee }}</span></label></div>
                <div class="flex flex-col-reverse gap-3 border-t-2 border-kost-ink/20 pt-4 sm:flex-row sm:justify-end"><Link :href="route('owner.invoices.index')" class="brutal-button inline-flex min-h-11 items-center justify-center bg-white px-5 text-xs font-bold">Batal</Link><button type="submit" class="brutal-button inline-flex min-h-11 items-center justify-center gap-2 bg-kost-green px-5 font-display text-xs font-black uppercase text-white" :disabled="form.processing || !tenancies.length"><WorkspaceIcon name="receipt" class="h-4 w-4" />{{ form.processing ? 'MENYIMPAN…' : 'BUAT TAGIHAN' }}</button></div>
            </form>
            <aside class="brutal-border-heavy brutal-shadow h-fit bg-kost-ink p-5 text-white"><div class="font-data text-[9px] tracking-[.16em] opacity-55">INVOICE PREVIEW</div><div v-if="selectedTenancy" class="mt-4 border-b border-white/25 pb-4"><div class="font-display text-lg font-black">{{ selectedTenancy.user.name }}</div><div class="mt-1 text-xs opacity-65">Kamar {{ selectedTenancy.room.room_number }} · {{ selectedTenancy.room.type }}</div></div><div class="mt-4 flex justify-between gap-3 text-xs"><span>Biaya kamar</span><span class="font-data">{{ formatRupiah(form.room_fee) }}</span></div><div class="mt-2 flex justify-between gap-3 text-xs"><span>Utilitas</span><span class="font-data">{{ formatRupiah(form.utility_fee) }}</span></div><div class="mt-4 flex justify-between gap-3 border-t-[3px] border-white pt-3"><span class="font-display font-bold">TOTAL</span><span class="font-data text-lg font-bold">{{ formatRupiah(total) }}</span></div><div class="mt-4 flex items-center gap-2 border-t border-white/25 pt-3 text-[10px] opacity-70"><WorkspaceIcon name="check" class="h-4 w-4 text-kost-green" /> Total dihitung otomatis oleh database.</div></aside>
        </div>
    </OwnerWorkspaceLayout>
</template>
