<script setup>
import InputError from '@/Components/InputError.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import WorkspaceIcon from '@/Components/WorkspaceIcon.vue';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const user = usePage().props.auth.user;

const form = useForm({
    name: user.name,
    email: user.email,
    phone: user.phone ?? '',
});
</script>

<template>
    <section class="brutal-border-heavy brutal-shadow-lg bg-kost-paper p-5 sm:p-6">
        <header class="border-b-[3px] border-kost-ink pb-4">
            <div class="font-data text-[9px] tracking-[.16em] opacity-50">OWNER RECORD · ID {{ user.id }}</div>
            <h2 class="font-display mt-1 text-xl font-black">Informasi profil</h2>
            <p class="mt-1 text-xs opacity-60">Perbarui identitas dan kontak akun pengelola kost.</p>
        </header>

        <form @submit.prevent="form.patch(route('profile.update'))" class="mt-5 space-y-4">
            <label class="block text-xs font-bold" for="profile-name">Nama lengkap<input id="profile-name" v-model="form.name" type="text" required maxlength="255" autofocus autocomplete="name" class="brutal-border mt-1.5 min-h-11 w-full bg-white px-3 text-sm focus:ring-2 focus:ring-kost-green" /><InputError class="mt-1" :message="form.errors.name" /></label>
            <label class="block text-xs font-bold" for="profile-email">Email login<input id="profile-email" v-model="form.email" type="email" required maxlength="255" autocomplete="username" class="brutal-border mt-1.5 min-h-11 w-full bg-white px-3 text-sm focus:ring-2 focus:ring-kost-green" /><InputError class="mt-1" :message="form.errors.email" /></label>
            <label class="block text-xs font-bold" for="profile-phone">Nomor telepon<input id="profile-phone" v-model="form.phone" type="tel" maxlength="30" autocomplete="tel" placeholder="08…" class="brutal-border mt-1.5 min-h-11 w-full bg-white px-3 text-sm focus:ring-2 focus:ring-kost-green" /><InputError class="mt-1" :message="form.errors.phone" /></label>

            <div v-if="mustVerifyEmail && user.email_verified_at === null" class="border-2 border-kost-amber bg-kost-amber/20 p-3 text-xs">
                <p>
                    Alamat email belum diverifikasi.
                    <Link
                        :href="route('verification.send')"
                        method="post"
                        as="button"
                        class="ml-1 font-bold underline underline-offset-2 focus-visible:outline"
                    >
                        Kirim ulang tautan verifikasi.
                    </Link>
                </p>

                <div v-show="status === 'verification-link-sent'" class="mt-2 font-bold text-kost-green" role="status">
                    Tautan verifikasi baru sudah dikirim ke email.
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3 border-t-2 border-kost-ink/20 pt-4">
                <button type="submit" class="brutal-button inline-flex min-h-11 items-center gap-2 bg-kost-green px-5 font-display text-xs font-black uppercase text-white disabled:cursor-wait disabled:opacity-70" :disabled="form.processing"><WorkspaceIcon :name="form.processing ? 'clock' : 'check'" class="h-4 w-4" :class="form.processing ? 'animate-spin' : ''" />{{ form.processing ? 'MENYIMPAN…' : 'SIMPAN PROFIL' }}</button>
                <Transition enter-active-class="transition duration-200" enter-from-class="translate-y-1 opacity-0" leave-active-class="transition duration-150" leave-to-class="opacity-0">
                    <p v-if="form.recentlySuccessful" class="flex items-center gap-1.5 text-xs font-bold text-kost-green" role="status"><WorkspaceIcon name="check" class="h-4 w-4" /> Perubahan tersimpan.</p>
                </Transition>
            </div>
        </form>
    </section>
</template>
