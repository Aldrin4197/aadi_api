<script setup>
import { computed } from 'vue';

// One panel for every full-section state; the kind picks icon, colour and ARIA role.
const props = defineProps({
    kind: { type: String, default: 'empty' },
    title: { type: String, required: true },
    description: String,
    detail: String,
    inline: Boolean,
    icon: String,
});

const icons = {
    empty: 'M3 7l2-3h14l2 3v12a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V7zM3 7h18M9 12h6',
    'no-results': 'M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14zM21 21l-5-5M8.5 11h5',
    error: 'M12 3l10 18H2L12 3zM12 10v5M12 18h.01',
    denied: 'M6 11V8a6 6 0 0 1 12 0v3M5 11h14v10H5V11zM12 15v2',
    success: 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM8 12.5l2.5 2.5L16 9.5',
    offline: 'M2 8.8a15 15 0 0 1 20 0M5 12.5a10 10 0 0 1 14 0M8.5 16a5 5 0 0 1 7 0M12 20h.01M3 3l18 18',
    'not-found': 'M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14zM21 21l-5-5M9 9l4 4M13 9l-4 4',
};
const classes = computed(() => ['state-panel', `is-${props.kind}`, { 'is-inline': props.inline }]);
const role = computed(() => (props.kind === 'error' ? 'alert' : props.kind === 'success' ? 'status' : undefined));
</script>

<template>
    <section :class="classes" :role="role">
        <span class="state-panel-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path :d="icon || icons[kind] || icons.empty" /></svg></span>
        <h2>{{ title }}</h2>
        <p v-if="description">{{ description }}</p>
        <p v-if="detail" class="state-panel-detail">{{ detail }}</p>
        <div v-if="$slots.default" class="state-panel-actions"><slot /></div>
    </section>
</template>
