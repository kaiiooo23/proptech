<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { useConnectionStatus } from '@laravel/echo-vue';
import WorkspaceIcon from '@/Components/WorkspaceIcon.vue';

defineProps({
    activeSection: { type: String, default: 'dashboard' },
    title: { type: String, required: true },
    description: { type: String, default: '' },
    propertyName: { type: String, default: '' },
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? {});
const property = computed(() => page.props.summary?.tenancy?.room?.property
    ?? page.props.invoice?.tenancy?.room?.property
    ?? page.props.invoices?.data?.[0]?.tenancy?.room?.property
    ?? page.props.ticket?.tenancy?.room?.property
    ?? page.props.tickets?.data?.[0]?.tenancy?.room?.property
    ?? page.props.agreements?.data?.[0]?.tenancy?.room?.property
    ?? page.props.agreement?.tenancy?.room?.property
    ?? null);
const propertyLabel = computed(() => property.value?.name ?? page.props.propertyName ?? 'Kost');
const connectionStatus = useConnectionStatus();
const connectionLabel = computed(() => connectionStatus.value === 'connected' ? 'TERSAMBUNG' : connectionStatus.value === 'failed' ? 'TERPUTUS' : 'MENYAMBUNG');

const navigation = [
    { key: 'dashboard', label: 'Ringkasan', href: () => route('dashboard'), icon: 'grid' },
    { key: 'invoices', label: 'Tagihan', href: () => route('tenant.invoices.index'), icon: 'receipt' },
    { key: 'tickets', label: 'Komplain', href: () => route('tenant.maintenance-tickets.index'), icon: 'wrench' },
    { key: 'leases', label: 'Perjanjian', href: () => route('tenant.lease-agreements.index'), icon: 'file' },
];

const notice = computed(() => page.props.flash?.success ?? page.props.flash?.error ?? null);
</script>

<template>
    <div class="font-ledger-body min-h-screen bg-[#F5EFE6] text-[#0A0A0A]">
        <header class="border-b-2 border-[#0A0A0A] bg-[#F5EFE6]">
            <div class="flex flex-col justify-between gap-4 px-4 py-4 sm:px-7 lg:flex-row lg:items-stretch lg:px-8">
                <div class="flex items-center gap-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-[8px] border-2 border-[#0A0A0A] bg-[#1F4A4E] text-[#F5EFE6]"><WorkspaceIcon name="building" class="h-5 w-5" /></div>
                    <div class="font-ledger-display text-lg font-bold tracking-tight">{{ propertyLabel }}<span class="text-[#1F4A4E]">.</span></div>
                    <div class="ml-2 hidden font-ledger-label text-[9px] text-[#0A0A0A]/55 sm:block">PORTAL PENGHUNI</div>
                </div>
                <nav class="flex min-w-0 items-stretch overflow-x-auto border-2 border-[#0A0A0A] bg-white sm:w-fit" aria-label="Navigasi penghuni">
                    <Link v-for="item in navigation" :key="item.key" :href="item.href()" class="flex shrink-0 items-center gap-2 border-r-2 border-[#0A0A0A] px-3 py-2 font-ledger-display text-xs font-semibold transition hover:bg-[#E8C6B8] sm:px-4" :class="activeSection === item.key ? 'bg-[#E8C6B8]' : 'text-[#0A0A0A]/65'" :aria-current="activeSection === item.key ? 'page' : undefined">
                        <WorkspaceIcon :name="item.icon" class="h-4 w-4" />{{ item.label }}
                    </Link>
                    <div class="flex shrink-0 items-center gap-2 px-3 py-2 sm:px-4">
                        <div class="flex h-8 w-8 items-center justify-center rounded-[8px] border-2 border-[#0A0A0A] bg-[#1F4A4E] font-ledger-display text-[10px] font-bold text-[#F5EFE6]">{{ user.name?.slice(0, 1).toUpperCase() }}</div>
                    </div>
                </nav>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-2 border-t-2 border-[#0A0A0A] bg-[#1F4A4E] px-4 py-2.5 text-[#F5EFE6] sm:px-7 lg:px-8">
                <div class="flex items-center gap-4 font-ledger-label text-[8px] sm:text-[9px]">
                    <span class="flex items-center gap-2 text-[#E8C6B8]"><span class="h-1.5 w-1.5 rounded-full bg-current" />{{ connectionLabel }}</span>
                    <span class="hidden opacity-55 sm:inline">AKUN PENGHUNI · {{ user.email }}</span>
                </div>
                <div class="flex items-center gap-4 font-ledger-label text-[8px] sm:text-[9px]">
                    <span class="opacity-55">KOST</span><span class="text-[#E8C6B8]">{{ propertyLabel }}</span>
                    <Link :href="route('profile.edit')" class="underline underline-offset-2 hover:text-[#E8C6B8]">Profil</Link>
                    <Link :href="route('logout')" method="post" as="button" class="underline underline-offset-2 hover:text-[#E8C6B8]">Keluar</Link>
                </div>
            </div>
        </header>

        <div v-if="notice" class="mx-4 mt-4 border-2 border-[#0A0A0A] bg-[#2A7A4A] px-4 py-3 text-sm font-semibold text-white sm:mx-7 lg:mx-8" role="status" aria-live="polite">{{ notice }}</div>

        <div class="flex flex-wrap items-end justify-between gap-4 px-4 pb-4 pt-7 sm:px-7 lg:px-8">
            <div>
                <div class="font-ledger-label mb-1 text-[9px] text-[#0A0A0A]/50">{{ user.name ? `SELAMAT DATANG, ${user.name.toUpperCase()}` : 'PORTAL PENGHUNI' }}</div>
                <h1 class="font-ledger-display text-3xl font-bold tracking-tight sm:text-4xl">{{ title }}</h1>
                <p v-if="description" class="mt-1 text-xs text-[#0A0A0A]/60">{{ description }}</p>
            </div>
            <slot name="actions" />
        </div>

        <main class="px-4 pb-8 sm:px-7 lg:px-8"><slot /></main>
    </div>
</template>
