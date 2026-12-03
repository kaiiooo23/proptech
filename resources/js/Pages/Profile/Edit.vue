<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import OwnerWorkspaceLayout from '@/Layouts/OwnerWorkspaceLayout.vue';
import WorkspaceIcon from '@/Components/WorkspaceIcon.vue';
import { Head, usePage } from '@inertiajs/vue3';

const page = usePage();
const isOwner = page.props.auth.user.role === 'owner';
const propertyName = page.props.propertyName;

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});
</script>

<template>
    <Head :title="isOwner ? 'Profil owner' : 'Profil penghuni'" />

    <OwnerWorkspaceLayout
        v-if="isOwner"
        active-section="profile"
        title="Profil owner"
        eyebrow="ACCOUNT DESK · OWNER"
        description="Kelola identitas akun dan keamanan akses kost."
        :property-name="propertyName"
    >
        <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1.2fr)_minmax(280px,.8fr)]">
            <div class="space-y-5">
                <UpdateProfileInformationForm :must-verify-email="mustVerifyEmail" :status="status" />
                <UpdatePasswordForm />
            </div>

            <aside class="space-y-5">
                <section class="brutal-border-heavy brutal-shadow-lg overflow-hidden bg-kost-paper">
                    <div class="border-b-[3px] border-kost-ink bg-kost-ink p-4 text-white">
                        <div class="font-data text-[9px] tracking-[.16em] opacity-60">ACCESS CARD · 01</div>
                        <h2 class="font-display mt-1 text-lg font-black">Akun pengelola</h2>
                    </div>
                    <div class="flex items-center gap-3 p-4">
                        <div class="brutal-border flex h-12 w-12 items-center justify-center bg-kost-green font-display text-lg font-black text-white">{{ page.props.auth.user.name.slice(0, 1).toUpperCase() }}</div>
                        <div class="min-w-0"><div class="truncate font-display font-bold">{{ page.props.auth.user.name }}</div><div class="truncate text-xs opacity-60">{{ page.props.auth.user.email }}</div></div>
                    </div>
                    <div class="space-y-3 border-t-2 border-kost-ink/15 p-4">
                        <div class="flex items-center justify-between gap-3"><span class="font-data text-[9px] tracking-[.1em] opacity-55">ROLE</span><span class="brutal-border bg-kost-green px-2 py-1 font-data text-[9px] font-bold text-white">OWNER</span></div>
                        <div class="flex items-center justify-between gap-3"><span class="font-data text-[9px] tracking-[.1em] opacity-55">PROPERTY</span><span class="truncate text-xs font-bold">{{ propertyName || 'Belum disiapkan' }}</span></div>
                        <div class="flex items-center justify-between gap-3"><span class="font-data text-[9px] tracking-[.1em] opacity-55">EMAIL</span><span class="flex items-center gap-1 text-[10px] font-bold text-kost-green"><WorkspaceIcon name="check" class="h-3.5 w-3.5" /> TERVERIFIKASI</span></div>
                    </div>
                </section>

                <section class="brutal-border-heavy brutal-shadow bg-kost-amber p-4">
                    <div class="flex items-start gap-3"><WorkspaceIcon name="alert" class="h-5 w-5 shrink-0" /><div><div class="font-display font-black">Akun owner utama</div><p class="mt-1 text-xs leading-relaxed">Akun ini terhubung dengan data kost, penghuni, tagihan, dan riwayat pembayaran. Penghapusan mandiri dinonaktifkan agar data operasional tetap aman.</p></div></div>
                </section>
            </aside>
        </div>
    </OwnerWorkspaceLayout>

    <AuthenticatedLayout v-else>
        <template #header><h2 class="text-xl font-semibold leading-tight text-gray-800">Profil</h2></template>
        <div class="py-12"><div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8"><UpdateProfileInformationForm :must-verify-email="mustVerifyEmail" :status="status" /><UpdatePasswordForm /><DeleteUserForm /></div></div>
    </AuthenticatedLayout>
</template>
