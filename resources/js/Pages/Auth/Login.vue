<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Masuk" />

        <div class="mb-8">
            <p class="font-ledger-label text-[11px] text-[#2e8c42]">SELAMAT DATANG KEMBALI</p>
            <h2 class="font-display mt-3 text-3xl font-bold tracking-tight text-[#17251b]">Masuk ke akun Anda</h2>
            <p class="mt-2 text-sm leading-6 text-[#718075]">Gunakan email dan kata sandi yang terdaftar.</p>
        </div>

        <div v-if="status" class="mb-6 border border-[#2e8c42]/25 bg-[#dcebdd] px-4 py-3 text-sm font-medium text-[#246b34]" role="status">
            {{ status }}
        </div>

        <form class="space-y-5" @submit.prevent="submit">
            <div>
                <InputLabel for="email" value="Alamat email" class="text-sm font-semibold text-[#344439]" />

                <TextInput
                    id="email"
                    type="email"
                    class="mt-2 block h-12 w-full rounded-none border-[#cbd4ca] bg-white px-4 text-sm text-[#17251b] shadow-none placeholder:text-[#9aa69b] focus:border-[#2e8c42] focus:ring-[#2e8c42]"
                    v-model="form.email"
                    required
                    autofocus
                    autocomplete="username"
                />

                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div>
                <div class="flex items-center justify-between gap-3">
                    <InputLabel for="password" value="Kata sandi" class="text-sm font-semibold text-[#344439]" />
                    <Link
                        v-if="canResetPassword"
                        :href="route('password.request')"
                        class="text-xs font-semibold text-[#2e8c42] underline-offset-4 transition hover:text-[#216b32] hover:underline"
                    >
                        Lupa kata sandi?
                    </Link>
                </div>

                <TextInput
                    id="password"
                    type="password"
                    class="mt-2 block h-12 w-full rounded-none border-[#cbd4ca] bg-white px-4 text-sm text-[#17251b] shadow-none placeholder:text-[#9aa69b] focus:border-[#2e8c42] focus:ring-[#2e8c42]"
                    v-model="form.password"
                    required
                    autocomplete="current-password"
                />

                <InputError class="mt-2" :message="form.errors.password" />
            </div>

            <div class="flex items-center justify-between">
                <label class="flex cursor-pointer items-center gap-2.5">
                    <Checkbox name="remember" class="rounded-sm border-[#b8c5b9] text-[#2e8c42] shadow-none focus:ring-[#2e8c42]" v-model:checked="form.remember" />
                    <span class="text-sm text-[#526255]">Ingat saya</span>
                </label>
            </div>

            <div class="pt-2">
                <PrimaryButton
                    class="brutal-button flex h-12 w-full justify-center rounded-none border-2 border-[#17251b] bg-[#2e8c42] px-5 text-sm font-bold normal-case tracking-normal text-white shadow-[3px_3px_0_#17251b] hover:bg-[#267538] focus:bg-[#267538] focus:ring-[#2e8c42] active:translate-x-[3px] active:translate-y-[3px] active:shadow-none"
                    :class="{ 'cursor-not-allowed opacity-60': form.processing }"
                    :disabled="form.processing"
                >
                    {{ form.processing ? 'Sedang masuk…' : 'Masuk' }}
                </PrimaryButton>
            </div>
        </form>

        <p class="mt-8 border-t border-[#e2e7df] pt-5 text-center text-xs leading-5 text-[#718075]">Akun Anda terlindungi. Jangan bagikan kata sandi kepada siapa pun.</p>
    </GuestLayout>
</template>
