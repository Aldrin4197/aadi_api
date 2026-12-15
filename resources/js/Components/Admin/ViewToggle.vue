<script setup>
defineProps({ modelValue: { type: String, default: 'table' } });
defineEmits(['update:modelValue']);
</script>

<template>
    <div class="view-toggle" role="group" aria-label="Layout">
        <button type="button" :aria-pressed="modelValue === 'table'" title="Table view" @click="$emit('update:modelValue', 'table')">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" /></svg>Table
        </button>
        <button type="button" :aria-pressed="modelValue === 'grid'" title="Grid view" @click="$emit('update:modelValue', 'grid')">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="6.5" height="6.5" rx="1.5" /><rect x="13.5" y="4" width="6.5" height="6.5" rx="1.5" /><rect x="4" y="13.5" width="6.5" height="6.5" rx="1.5" /><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.5" /></svg>Grid
        </button>
    </div>
</template>

<style scoped>
.view-toggle { display:inline-flex; gap:2px; padding:var(--ds-space-1); border:0; border-radius:var(--ds-radius-lg); background:var(--ds-bg-subtle); }
.view-toggle button { display:inline-flex; align-items:center; gap:var(--ds-space-2); min-height:32px; padding:0 var(--ds-space-3); border:0; border-radius:var(--ds-radius-md); background:transparent; color:var(--ds-text-muted); font-size:var(--aadi-type-caption); font-weight:500; cursor:pointer; transition:background-color .16s var(--ds-ease), color .16s var(--ds-ease), transform .16s var(--ds-ease); }
.view-toggle button:active { transform:scale(.97); }
.view-toggle button[aria-pressed="true"] { background:var(--ds-bg-selected); color:var(--ds-text-on-selected); }
.view-toggle button:not([aria-pressed="true"]):hover { background:var(--ds-bg-subtle); color:var(--ds-text); }
.view-toggle button:focus-visible { outline:2px solid var(--ds-focus); outline-offset:2px; }
.view-toggle svg { width:16px; height:16px; fill:none; stroke:currentColor; stroke-width:1.8; stroke-linecap:round; stroke-linejoin:round; }
</style>
