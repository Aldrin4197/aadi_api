<script setup>
defineProps({ icon: { type: String, default: 'info' } });
</script>

<template>
    <span class="notification-icon" aria-hidden="true">
        <svg v-if="icon === 'spaces'" viewBox="0 0 24 24"><path d="m3 11 9-7 9 7M5.5 10v10h13V10M9.5 20v-6h5v6" /></svg>
        <svg v-else-if="icon === 'haul'" viewBox="0 0 24 24"><path d="M3 6h11v10H3zM14 9h4l3 4v3h-7zM6 19a2 2 0 1 0 0-4 2 2 0 0 0 0 4ZM18 19a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z" /></svg>
        <svg v-else-if="icon === 'raketeer'" viewBox="0 0 24 24"><path d="m4 4 16 16M14.5 6.5 17 4l3 3-2.5 2.5-2-.5L5 19.5a1.4 1.4 0 0 1-2-2L13.5 7zM4 4l3 1 2 3-1 1-3-2z" /></svg>
        <svg v-else viewBox="0 0 24 24"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 8 3 8H3s3-1 3-8M10 20a2 2 0 0 0 4 0" /></svg>
    </span>
</template>

<style scoped>
.notification-icon { display:grid; place-items:center; flex:none; width:42px; height:42px; border-radius:11px; background:#15514d; color:#fffaf0; }
.notification-icon svg { width:var(--aadi-icon-size); height:var(--aadi-icon-size); fill:none; stroke:currentColor; stroke-width:1.8; stroke-linecap:round; stroke-linejoin:round; }
</style>
