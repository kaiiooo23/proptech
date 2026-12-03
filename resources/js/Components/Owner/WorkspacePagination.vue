<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    links: { type: Array, default: () => [] },
});

function labelFor(label) {
    return label.replace(/<[^>]+>/g, '').replace('&laquo; Previous', '← Sebelumnya').replace('Next &raquo;', 'Berikutnya →').replace('&laquo;', '←').replace('&raquo;', '→');
}
</script>

<template>
    <nav v-if="links.length > 3" class="flex flex-wrap items-center gap-1" aria-label="Navigasi halaman">
        <template v-for="(link, index) in links" :key="`${link.label}-${index}`">
            <Link
                v-if="link.url"
                :href="link.url"
                preserve-scroll
                class="brutal-border inline-flex min-h-9 min-w-9 items-center justify-center bg-white px-2 font-data text-[10px] font-bold transition hover:-translate-y-0.5 hover:shadow-[2px_2px_0_#121210]"
                :class="link.active ? 'bg-kost-ink text-white' : ''"
                :aria-current="link.active ? 'page' : undefined"
            >{{ labelFor(link.label) }}</Link>
            <span v-else class="inline-flex min-h-9 items-center px-2 font-data text-[10px] opacity-40">{{ labelFor(link.label) }}</span>
        </template>
    </nav>
</template>
