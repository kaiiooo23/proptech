<script setup>
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="min-h-screen bg-[#f5f6f1] text-[#17251b] lg:grid lg:grid-cols-[minmax(0,1.05fr)_minmax(420px,0.95fr)]">
        <aside class="relative hidden min-h-screen overflow-hidden bg-[#dcebdd] p-10 lg:flex lg:flex-col lg:justify-between xl:p-14">
            <div class="absolute inset-0 opacity-40" aria-hidden="true">
                <div class="h-full w-full bg-[linear-gradient(rgba(23,37,27,.08)_1px,transparent_1px),linear-gradient(90deg,rgba(23,37,27,.08)_1px,transparent_1px)] bg-[size:56px_56px]"></div>
            </div>

            <Link href="/" class="relative z-10 inline-flex w-fit items-center gap-3 rounded-sm text-[#17251b]">
                <span class="flex h-11 w-11 items-center justify-center border-2 border-[#17251b] bg-[#f5f6f1] text-lg font-black tracking-tight">K</span>
                <span class="font-display text-lg font-bold tracking-tight">Kost<span class="text-[#2e8c42]">.</span></span>
            </Link>

            <div class="relative z-10 mx-auto w-full max-w-xl py-12">
                <div class="relative aspect-[1.18/1] overflow-hidden border-2 border-[#17251b] bg-[#f5f6f1] p-5 shadow-[8px_8px_0_#17251b] xl:p-7">
                    <div class="flex items-center justify-between border-b border-[#17251b]/20 pb-4">
                        <span class="font-ledger-label text-[10px] text-[#526255]">RUANG KERJA PROPERTI</span>
                        <span class="h-2.5 w-2.5 rounded-full bg-[#2e8c42]"></span>
                    </div>

                    <div class="absolute inset-x-8 bottom-8 top-20 flex items-end justify-center gap-3 xl:inset-x-12 xl:bottom-12 xl:top-24" aria-hidden="true">
                        <div class="h-[44%] w-[24%] border-2 border-[#17251b] bg-[#cfe8d6] p-2">
                            <div class="grid h-full grid-cols-2 gap-2">
                                <span v-for="window in 6" :key="window" class="bg-[#2e8c42]/75"></span>
                            </div>
                        </div>
                        <div class="relative h-[78%] w-[31%] border-2 border-[#17251b] bg-[#e8a030] p-2">
                            <div class="absolute -top-4 left-1/2 h-4 w-[112%] -translate-x-1/2 border-2 border-b-0 border-[#17251b] bg-[#e8a030]"></div>
                            <div class="grid h-full grid-cols-2 gap-2">
                                <span v-for="window in 10" :key="window" class="bg-[#f5f6f1]"></span>
                            </div>
                            <div class="absolute inset-x-0 bottom-0 mx-auto h-[22%] w-[28%] border-2 border-b-0 border-[#17251b] bg-[#2e8c42]"></div>
                        </div>
                        <div class="h-[58%] w-[24%] border-2 border-[#17251b] bg-[#cfe8d6] p-2">
                            <div class="grid h-full grid-cols-2 gap-2">
                                <span v-for="window in 8" :key="window" class="bg-[#2e8c42]/75"></span>
                            </div>
                        </div>
                    </div>

                    <div class="absolute inset-x-0 bottom-0 h-5 border-t-2 border-[#17251b] bg-[#2e8c42]"></div>
                </div>

                <div class="mt-10 max-w-lg">
                    <p class="font-ledger-label text-xs text-[#2e8c42]">LEBIH TERTATA, LEBIH TENANG</p>
                    <h1 class="font-display mt-4 text-4xl font-bold leading-[1.05] tracking-tight text-[#17251b] xl:text-5xl">Semua urusan properti, di satu tempat.</h1>
                    <p class="mt-5 max-w-md text-base leading-7 text-[#526255]">Masuk untuk melanjutkan pengelolaan properti dan aktivitas harian Anda.</p>
                </div>
            </div>

            <p class="relative z-10 text-xs text-[#526255]">© {{ new Date().getFullYear() }} Kost. Ruang kerja properti Anda.</p>
        </aside>

        <main class="flex min-h-screen flex-col px-6 py-7 sm:px-10 lg:px-12 xl:px-20">
            <div class="flex items-center justify-between lg:justify-end">
                <Link href="/" class="inline-flex items-center gap-2 text-[#17251b] lg:hidden">
                    <span class="flex h-9 w-9 items-center justify-center border-2 border-[#17251b] bg-[#dcebdd] text-base font-black">K</span>
                    <span class="font-display text-base font-bold">Kost<span class="text-[#2e8c42]">.</span></span>
                </Link>
                <span class="font-ledger-label text-[10px] text-[#718075]">AKSES AMAN</span>
            </div>

            <div class="flex flex-1 items-center justify-center py-12 lg:py-16">
                <section class="w-full max-w-md">
                    <slot />
                </section>
            </div>

            <p class="text-center text-xs text-[#718075] lg:text-right">Dengan masuk, Anda melanjutkan ke ruang kerja Kost.</p>
        </main>
    </div>
</template>
