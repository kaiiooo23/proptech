<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    email: {
        type: String,
        required: true,
    },
    token: {
        type: String,
        required: true,
    },
});

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('password.store'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Atur kata sandi baru" />

        <div class="mb-8">
            <p class="font-ledger-label text-[11px] text-[#2e8c42]">PEMULIHAN AKUN</p>
            <h2 class="font-display mt-3 text-3xl font-bold tracking-tight text-[#17251b]">Atur kata sandi baru</h2>
            <p class="mt-2 text-sm leading-6 text-[#718075]">Pilih kata sandi baru untuk melindungi akun Anda.</p>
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
                <InputLabel for="password" value="Kata sandi baru" class="text-sm font-semibold text-[#344439]" />

                <TextInput
                    id="password"
                    type="password"
                    class="mt-2 block h-12 w-full rounded-none border-[#cbd4ca] bg-white px-4 text-sm text-[#17251b] shadow-none placeholder:text-[#9aa69b] focus:border-[#2e8c42] focus:ring-[#2e8c42]"
                    v-model="form.password"
                    required
                    autocomplete="new-password"
                />

                <InputError class="mt-2" :message="form.errors.password" />
            </div>

            <div>
                <InputLabel
                    for="password_confirmation"
                    value="Konfirmasi kata sandi baru"
                    class="text-sm font-semibold text-[#344439]"
                />

                <TextInput
                    id="password_confirmation"
                    type="password"
                    class="mt-2 block h-12 w-full rounded-none border-[#cbd4ca] bg-white px-4 text-sm text-[#17251b] shadow-none placeholder:text-[#9aa69b] focus:border-[#2e8c42] focus:ring-[#2e8c42]"
                    v-model="form.password_confirmation"
                    required
                    autocomplete="new-password"
                />

                <InputError
                    class="mt-2"
                    :message="form.errors.password_confirmation"
                />
            </div>

            <div class="pt-2">
                <PrimaryButton
                    class="brutal-button flex h-12 w-full justify-center rounded-none border-2 border-[#17251b] bg-[#2e8c42] px-5 text-sm font-bold normal-case tracking-normal text-white shadow-[3px_3px_0_#17251b] hover:bg-[#267538] focus:bg-[#267538] focus:ring-[#2e8c42] active:translate-x-[3px] active:translate-y-[3px] active:shadow-none"
                    :class="{ 'cursor-not-allowed opacity-60': form.processing }"
                    :disabled="form.processing"
                >
                    {{ form.processing ? 'Menyimpan…' : 'Simpan kata sandi baru' }}
                </PrimaryButton>
            </div>
        </form>

        <div class="mt-7 border-t border-[#e2e7df] pt-5 text-center">
            <Link :href="route('login')" class="text-sm font-semibold text-[#2e8c42] underline-offset-4 transition hover:text-[#216b32] hover:underline">
                Kembali ke halaman masuk
            </Link>
        </div>
    </GuestLayout>
</template>
