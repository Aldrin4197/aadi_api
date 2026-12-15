<script setup>
import { computed } from 'vue';

const props = defineProps({
    label: { type: String, required: true },
    tone: { type: String, default: 'neutral' },
});
const icons = {
    success: 'M5 12.5l4.2 4.2L19 7',
    warning: 'M12 7v5l3 2M12 21a9 9 0 100-18 9 9 0 000 18z',
    info: 'M12 8h.01M11 12h1v5h1M12 21a9 9 0 100-18 9 9 0 000 18z',
    danger: 'M6 6l12 12M18 6L6 18',
    neutral: 'M6 12h12',
};
const path = computed(() => icons[props.tone] ?? icons.neutral);
</script>

<template>
    <span class="status-pill" :data-tone="tone">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path :d="path" /></svg>{{ label }}
    </span>
</template>

<style scoped>
.status-pill { display:inline-flex; align-items:center; gap:5px; padding:4px 9px 4px 7px; border-radius:999px; font-size:var(--aadi-type-caption); font-weight:700; white-space:nowrap; background:var(--ds-bg-subtle); color:var(--ds-text-muted); }
.status-pill svg { width:var(--aadi-icon-size); height:var(--aadi-icon-size); fill:none; stroke:currentColor; stroke-width:2.4; stroke-linecap:round; stroke-linejoin:round; }
[data-tone=success] { background:var(--ds-good-bg); color:var(--ds-good); }
[data-tone=warning] { background:var(--ds-warn-bg); color:var(--ds-warn-text); }
[data-tone=info] { background:var(--ds-info-bg); color:var(--ds-info); }
[data-tone=danger] { background:var(--ds-danger-bg); color:var(--ds-danger-text); }
</style>
