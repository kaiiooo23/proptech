<script setup>
import { computed } from 'vue';

const props = defineProps({
    name: {
        type: String,
        required: true,
    },
});

const iconPaths = {
    alert: ['M12 9v4', 'M12 17h.01', 'M10.3 3.9 1.8 18.1A2 2 0 0 0 3.5 21h17a2 2 0 0 0 1.7-2.9L13.7 3.9a2 2 0 0 0-3.4 0Z'],
    arrowDown: ['M12 5v14', 'm19 12-7 7-7-7'],
    arrowRight: ['M5 12h14', 'm12 5 7 7-7 7'],
    bell: ['M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9', 'M10 21h4'],
    building: ['M3 21h18', 'M5 21V7l8-4v18', 'M19 21V11l-6-4', 'M9 9v.01', 'M9 12v.01', 'M9 15v.01', 'M9 18v.01'],
    calendar: ['M8 2v4', 'M16 2v4', 'M3 10h18', 'M5 4h14a2 2 0 0 1 2 2v14H3V6a2 2 0 0 1 2-2Z', 'm8 14 2 2 5-5'],
    check: ['m5 12 4 4L19 6'],
    chevron: ['m9 18 6-6-6-6'],
    clock: ['M12 8v4l3 2', 'M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
    close: ['m18 6-12 12', 'm6 6 12 12'],
    download: ['M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4', 'm7 10 5 5 5-5', 'M12 15V3'],
    edit: ['M12 20h9', 'M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z'],
    file: ['M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z', 'M14 2v6h6', 'M8 13h8', 'M8 17h8'],
    grid: ['M3 3h8v8H3z', 'M13 3h8v5h-8z', 'M13 10h8v11h-8z', 'M3 13h8v8H3z'],
    inbox: ['M4 4h16v16H4z', 'M4 13h4l2 3h4l2-3h4'],
    menu: ['M4 6h16', 'M4 12h16', 'M4 18h16'],
    plus: ['M12 5v14', 'M5 12h14'],
    receipt: ['M4 2v20l4-2 4 2 4-2 4 2V2l-4 2-4-2-4 2Z', 'M8 8h8', 'M8 12h8', 'M8 16h5'],
    search: ['m21 21-4.35-4.35', 'M19 11a8 8 0 1 1-16 0 8 8 0 0 1 16 0Z'],
    send: ['m22 2-7 20-4-9-9-4Z', 'M22 2 11 13'],
    settings: ['M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z', 'M19.4 15a1.7 1.7 0 0 0 .34 1.88l.06.06-1.8 3.12-.08-.02a1.7 1.7 0 0 0-1.74.5l-.06.06h-3.6l-.04-.08a1.7 1.7 0 0 0-1.54-1.02h-.1l-3.12-1.8.02-.08a1.7 1.7 0 0 0-.5-1.74l-.06-.06v-3.6l.08-.04a1.7 1.7 0 0 0 1.02-1.54v-.1l1.8-3.12.08.02a1.7 1.7 0 0 0 1.74-.5l.06-.06h3.6l.04.08a1.7 1.7 0 0 0 1.54 1.02h.1l3.12 1.8-.02.08a1.7 1.7 0 0 0 .5 1.74l.06.06v3.6Z'],
    ticket: ['M4 4h16v16H4z', 'M8 8h8', 'M8 12h5', 'M8 16h6'],
    users: ['M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2', 'M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z', 'M20 21v-2a4 4 0 0 0-3-3.87', 'M16 3.13a4 4 0 0 1 0 7.75'],
    wallet: ['M20 8V5a2 2 0 0 0-2-2H5a3 3 0 0 0 0 6h15v11H5a3 3 0 0 1-3-3V6', 'M20 13h-5a2 2 0 0 0 0 4h5', 'M16 15h.01'],
    wrench: ['M14.7 6.3a5 5 0 0 0-6.4 6.4L3 18a2 2 0 0 0 3 3l5.3-5.3a5 5 0 0 0 6.4-6.4L15 12l-3-3Z'],
};

const paths = computed(() => iconPaths[props.name] ?? iconPaths.grid);
</script>

<template>
    <svg
        aria-hidden="true"
        focusable="false"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.8"
        stroke-linecap="round"
        stroke-linejoin="round"
        class="h-5 w-5 shrink-0"
    >
        <path v-for="(path, index) in paths" :key="index" :d="path" />
    </svg>
</template>
