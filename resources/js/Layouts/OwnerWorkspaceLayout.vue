<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { useConnectionStatus } from '@laravel/echo-vue';
import WorkspaceIcon from '@/Components/WorkspaceIcon.vue';

const props = defineProps({
    activeSection: {
        type: String,
        default: 'dashboard',
    },
    title: {
        type: String,
        required: true,
    },
    eyebrow: {
        type: String,
        default: 'KOST CONTROL DESK',
    },
    description: {
        type: String,
        default: '',
    },
    propertyName: {
        type: String,
        default: '',
    },
});

const page = usePage();
const isSidebarOpen = ref(false);
const workspacePropertyName = computed(() => props.propertyName || page.props.propertyName || 'Pengelolaan kost');
const notice = computed(() => page.props.flash?.success ?? page.props.flash?.error ?? null);
const noticeIsError = computed(() => !page.props.flash?.success && Boolean(page.props.flash?.error));
const isNoticeOpen = ref(Boolean(notice.value));
let noticeTimer;
const user = computed(() => page.props.auth?.user ?? {});
const initials = computed(() => (user.value.name ?? 'OW').split(/\s+/).slice(0, 2).map((part) => part[0]).join('').toUpperCase());
const connectionStatus = useConnectionStatus();
const connectionLabel = computed(() => ({
    connected: 'LIVE',
    connecting: 'CONNECTING',
    reconnecting: 'RECONNECTING',
    disconnected: 'OFFLINE',
    failed: 'OFFLINE',
})[connectionStatus.value] ?? 'OFFLINE');

const navigation = [
    { key: 'dashboard', label: 'Ringkasan', icon: 'grid', href: () => route('dashboard') },
    { key: 'rooms', label: 'Kamar', icon: 'building', href: () => route('owner.rooms.index') },
    { key: 'tenants', label: 'Penghuni', icon: 'users', href: () => route('owner.tenancies.index') },
    { key: 'invoices', label: 'Tagihan', icon: 'receipt', href: () => route('owner.invoices.index') },
    { key: 'tickets', label: 'Komplain', icon: 'wrench', href: () => route('owner.maintenance-tickets.index') },
];

watch(() => page.url, () => {
    isSidebarOpen.value = false;
});

watch(notice, (message) => {
    if (!message) {
        return;
    }

    isNoticeOpen.value = true;
    window.clearTimeout(noticeTimer);
    noticeTimer = window.setTimeout(() => {
        isNoticeOpen.value = false;
    }, 5000);
});

onBeforeUnmount(() => window.clearTimeout(noticeTimer));
</script>

<template>
    <div class="min-h-screen bg-kost-mint text-kost-ink">
        <div
            v-if="isSidebarOpen"
            class="fixed inset-0 z-40 bg-kost-ink/50 lg:hidden"
            @click="isSidebarOpen = false"
        />

        <aside
            class="fixed inset-y-0 left-0 z-50 flex w-[264px] flex-col border-r-[3px] border-kost-ink bg-kost-mint p-4 transition-transform duration-200 lg:translate-x-0"
            :class="isSidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            aria-label="Navigasi utama"
        >
            <div class="flex items-center gap-3 px-2 pb-7 pt-2">
                <div class="brutal-border brutal-shadow flex h-11 w-11 items-center justify-center bg-kost-green text-white">
                    <WorkspaceIcon name="building" class="h-6 w-6" />
                </div>
                <div class="min-w-0">
                    <div class="font-display truncate text-lg font-black uppercase leading-none">KOST / DESK</div>
                    <div class="font-data mt-1 text-[9px] tracking-[.18em] opacity-60">OWNER WORKSPACE</div>
                </div>
                <button
                    type="button"
                    class="ml-auto rounded p-1 hover:bg-white lg:hidden"
                    aria-label="Tutup navigasi"
                    @click="isSidebarOpen = false"
                >
                    <WorkspaceIcon name="close" />
                </button>
            </div>

            <div class="font-data mb-2 px-2 text-[10px] tracking-[.18em] opacity-50">WORKSPACE</div>
            <nav class="space-y-2">
                <Link
                    v-for="item in navigation"
                    :key="item.key"
                    :href="item.href()"
                    class="brutal-border brutal-shadow flex min-h-12 items-center gap-3 bg-kost-paper px-3 py-2 font-display text-sm font-bold transition hover:-translate-x-0.5 hover:-translate-y-0.5 hover:shadow-[5px_5px_0_#121210]"
                    :class="activeSection === item.key ? 'bg-kost-ink text-white' : 'text-kost-ink'"
                    :aria-current="activeSection === item.key ? 'page' : undefined"
                >
                    <WorkspaceIcon :name="item.icon" />
                    <span>{{ item.label }}</span>
                    <span
                        v-if="item.key === 'tickets' && page.props.summary?.openTickets"
                        class="font-data ml-auto border-2 border-kost-ink bg-kost-red px-1.5 py-0.5 text-[10px] text-white"
                    >
                        {{ page.props.summary.openTickets }}
                    </span>
                </Link>
            </nav>

            <Link
                :href="route('owner.tenant-invitations.create')"
                class="brutal-button mt-5 flex min-h-11 items-center justify-center gap-2 bg-kost-green px-3 py-2 font-display text-xs font-black uppercase tracking-[.08em] text-white"
            >
                <WorkspaceIcon name="plus" class="h-4 w-4" />
                Undang penghuni
            </Link>

            <div class="mt-auto space-y-4 pt-6">
                <div class="brutal-border brutal-shadow bg-kost-paper p-3">
                    <div class="font-data text-[9px] tracking-[.15em] opacity-55">PROPERTY / 01</div>
                    <div class="mt-1 truncate font-display text-sm font-bold">{{ workspacePropertyName }}</div>
                    <div v-if="page.props.summary" class="mt-3 flex items-end justify-between">
                        <div>
                            <div class="font-data text-2xl font-bold leading-none">{{ page.props.summary.occupiedRooms ?? 0 }}/{{ page.props.summary.rooms ?? 0 }}</div>
                            <div class="mt-1 text-[10px] opacity-60">kamar terisi</div>
                        </div>
                        <div class="font-data text-xs font-bold">{{ page.props.summary.occupancyRate ?? 0 }}%</div>
                    </div>
                    <div v-if="page.props.summary" class="mt-2 flex h-2 overflow-hidden border border-kost-ink">
                        <div class="bg-kost-green transition-[width] duration-700" :style="{ width: `${page.props.summary.occupancyRate ?? 0}%` }" />
                        <div class="flex-1 bg-kost-mint" />
                    </div>
                </div>

                <div class="flex items-center gap-2 px-1">
                    <div class="brutal-border flex h-9 w-9 shrink-0 items-center justify-center bg-white font-display text-xs font-black">{{ initials }}</div>
                    <div class="min-w-0 flex-1">
                        <div class="truncate text-xs font-bold">{{ user.name }}</div>
                        <div class="font-data truncate text-[9px] opacity-55">OWNER · VERIFIED</div>
                    </div>
                    <Link :href="route('profile.edit')" class="rounded p-1.5 hover:bg-white" aria-label="Pengaturan profil">
                        <WorkspaceIcon name="settings" class="h-4 w-4" />
                    </Link>
                </div>
                <Link :href="route('logout')" method="post" as="button" class="w-full border-t-2 border-kost-ink/20 pt-3 text-left text-xs font-semibold hover:underline">
                    Keluar dari akun
                </Link>
            </div>
        </aside>

        <div class="min-h-screen lg:pl-[264px]">
            <header class="sticky top-0 z-30 border-b-[3px] border-kost-ink bg-kost-mint/95 px-4 py-3 backdrop-blur sm:px-6 lg:px-7">
                <div class="flex min-h-[52px] items-center justify-between gap-4">
                    <div class="flex min-w-0 items-center gap-3">
                        <button
                            type="button"
                            class="brutal-border brutal-shadow flex h-10 w-10 shrink-0 items-center justify-center bg-kost-paper lg:hidden"
                            aria-label="Buka navigasi"
                            @click="isSidebarOpen = true"
                        >
                            <WorkspaceIcon name="menu" />
                        </button>
                        <div class="min-w-0">
                            <div class="font-data text-[9px] tracking-[.18em] opacity-55">{{ eyebrow }}</div>
                            <h1 class="font-display truncate text-xl font-black leading-tight sm:text-2xl">{{ title }}</h1>
                            <p v-if="description" class="hidden text-xs opacity-65 sm:block">{{ description }}</p>
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                        <div class="hidden text-right sm:block">
                            <div class="font-data text-[9px] tracking-[.12em] opacity-50">{{ new Date().toLocaleDateString('id-ID', { weekday: 'short', day: '2-digit', month: 'short', year: 'numeric' }).toUpperCase() }}</div>
                            <div class="text-xs font-semibold">Satu tempat, semua urusan kost.</div>
                        </div>
                        <div class="hidden items-center gap-1.5 border-2 border-kost-ink bg-white px-2 py-1 font-data text-[8px] font-bold tracking-[.08em] sm:flex" :title="`Realtime: ${connectionStatus}`">
                            <span class="h-2 w-2 rounded-full border border-kost-ink" :class="connectionStatus === 'connected' ? 'animate-pulse bg-kost-green' : connectionStatus === 'failed' ? 'bg-kost-red' : 'bg-kost-amber'" />
                            {{ connectionLabel }}
                        </div>
                        <div class="brutal-border brutal-shadow flex h-10 w-10 items-center justify-center bg-kost-paper" aria-label="Notifikasi">
                            <WorkspaceIcon name="bell" />
                        </div>
                        <slot name="actions" />
                    </div>
                </div>
            </header>

            <Transition name="detail-swap">
                <div v-if="notice && isNoticeOpen" class="brutal-shadow fixed right-4 top-[92px] z-[70] flex w-[calc(100%-2rem)] max-w-md items-center gap-3 border-2 border-kost-ink px-4 py-3 text-sm font-bold text-white sm:right-6" :class="noticeIsError ? 'bg-kost-red' : 'bg-kost-green'" :role="noticeIsError ? 'alert' : 'status'" aria-live="polite">
                    <WorkspaceIcon :name="noticeIsError ? 'alert' : 'check'" class="h-5 w-5 shrink-0" />
                    <span class="flex-1">{{ notice }}</span>
                    <button type="button" class="rounded p-1 hover:bg-white/15" aria-label="Tutup notifikasi" @click="isNoticeOpen = false"><WorkspaceIcon name="close" class="h-4 w-4" /></button>
                </div>
            </Transition>

            <main class="min-w-0 p-4 sm:p-6 lg:p-7">
                <slot />
            </main>
        </div>
    </div>
</template>
