<script setup>
import { formatStatus } from '@/formatters';

const props = defineProps({
    status: { type: String, required: true },
});
</script>

<template>
    <span
        class="inline-flex items-center gap-1.5 border-2 border-kost-ink px-2 py-1 font-data text-[9px] font-bold uppercase tracking-[.04em]"
        :class="{
            'bg-kost-green text-white': ['available', 'paid', 'resolved'].includes(status),
            'bg-kost-amber text-kost-ink': ['active', 'in_progress', 'partial', 'ending_soon', 'pending'].includes(status),
            'bg-kost-red text-white': ['urgent', 'overdue'].includes(status),
            'bg-kost-ink text-white': ['occupied'].includes(status),
            'bg-white text-kost-ink': !['available', 'paid', 'resolved', 'active', 'in_progress', 'partial', 'ending_soon', 'pending', 'urgent', 'overdue', 'occupied'].includes(status),
        }"
    >
        <span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true" />
        {{ formatStatus(status) }}
    </span>
</template>
