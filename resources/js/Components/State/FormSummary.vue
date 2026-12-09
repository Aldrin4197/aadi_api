<script setup>
import { computed, nextTick, ref, watch } from 'vue';

// Lists every field error and moves focus to the first one so keyboard and screen-reader users land on it.
const props = defineProps({ errors: { type: Object, default: () => ({}) }, labels: { type: Object, default: () => ({}) } });
const root = ref(null);
const entries = computed(() => Object.entries(props.errors).filter(([, message]) => message));

watch(() => entries.value.length, async (now, before) => {
    if (now && !before) {
        await nextTick();
        root.value?.focus();
    }
});

function jump(key) {
    const field = document.querySelector(`[name="${key}"], #${CSS.escape(key)}`);
    field?.focus();
}
</script>

<template>
    <div v-if="entries.length" ref="root" class="form-summary" role="alert" tabindex="-1">
        <strong>{{ entries.length === 1 ? 'One thing needs attention' : `${entries.length} things need attention` }}</strong>
        <ul>
            <li v-for="[key, message] in entries" :key="key"><a href="#" @click.prevent="jump(key)">{{ labels[key] || key }}</a>: {{ message }}</li>
        </ul>
    </div>
</template>
