<script setup>
import InputError from '@/Components/InputError.vue';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import WorkspaceIcon from '@/Components/WorkspaceIcon.vue';

const passwordInput = ref(null);
const currentPasswordInput = ref(null);

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const updatePassword = () => {
    form.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => {
            if (form.errors.password) {
                form.reset('password', 'password_confirmation');
                passwordInput.value.focus();
            }
            if (form.errors.current_password) {
                form.reset('current_password');
                currentPasswordInput.value.focus();
            }
        },
    });
};
</script>

<template>
    <section class="brutal-border-heavy brutal-shadow-lg bg-kost-paper p-5 sm:p-6">
        <header class="border-b-[3px] border-kost-ink pb-4">
            <div class="font-data text-[9px] tracking-[.16em] opacity-50">SECURITY · OWNER ACCESS</div>
            <h2 class="font-display mt-1 text-xl font-black">Ubah kata sandi</h2>
            <p class="mt-1 text-xs opacity-60">Gunakan kata sandi panjang dan unik untuk melindungi akses ke data kost.</p>
        </header>

        <form @submit.prevent="updatePassword" class="mt-5 space-y-4">
            <label class="block text-xs font-bold" for="current_password">Kata sandi saat ini
                <input
                    id="current_password"
                    ref="currentPasswordInput"
                    v-model="form.current_password"
                    type="password"
                    required
                    class="brutal-border mt-1.5 min-h-11 w-full bg-white px-3 text-sm focus:ring-2 focus:ring-kost-green"
                    autocomplete="current-password"
                />
                <InputError :message="form.errors.current_password" class="mt-1" />
            </label>

            <label class="block text-xs font-bold" for="password">Kata sandi baru
                <input
                    id="password"
                    ref="passwordInput"
                    v-model="form.password"
                    type="password"
                    required
                    class="brutal-border mt-1.5 min-h-11 w-full bg-white px-3 text-sm focus:ring-2 focus:ring-kost-green"
                    autocomplete="new-password"
                />
                <InputError :message="form.errors.password" class="mt-1" />
            </label>

            <label class="block text-xs font-bold" for="password_confirmation">Konfirmasi kata sandi baru
                <input
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    type="password"
                    required
                    class="brutal-border mt-1.5 min-h-11 w-full bg-white px-3 text-sm focus:ring-2 focus:ring-kost-green"
                    autocomplete="new-password"
                />
                <InputError :message="form.errors.password_confirmation" class="mt-1" />
            </label>

            <div class="flex flex-wrap items-center gap-3 border-t-2 border-kost-ink/20 pt-4">
                <button type="submit" class="brutal-button inline-flex min-h-11 items-center gap-2 bg-kost-ink px-5 font-display text-xs font-black uppercase text-white disabled:cursor-wait disabled:opacity-70" :disabled="form.processing"><WorkspaceIcon :name="form.processing ? 'clock' : 'check'" class="h-4 w-4" :class="form.processing ? 'animate-spin' : ''" />{{ form.processing ? 'MEMPERBARUI…' : 'UBAH KATA SANDI' }}</button>
                <Transition enter-active-class="transition duration-200" enter-from-class="translate-y-1 opacity-0" leave-active-class="transition duration-150" leave-to-class="opacity-0">
                    <p v-if="form.recentlySuccessful" class="flex items-center gap-1.5 text-xs font-bold text-kost-green" role="status"><WorkspaceIcon name="check" class="h-4 w-4" /> Kata sandi diperbarui.</p>
                </Transition>
            </div>
        </form>
    </section>
</template>
