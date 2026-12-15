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
    const name = key.replace(/\.\d+$/, '');
    const field = document.querySelector(`[name="${CSS.escape(name)}"], #${CSS.escape(name)}`);
    const target = field?.matches('input,select,textarea,button,a') ? field : field?.querySelector('input,select,textarea,button,a');
    target?.focus();
}
</script>

<template>
    <div v-if="entries.length" ref="root" class="form-summary" role="alert" tabindex="-1">
        <strong>{{ entries.length === 1 ? 'One thing needs attention' : `${entries.length} things need attention` }}</strong>
        <ul>
            <li v-for="[key, message] in entries" :key="key"><a href="#" @click.prevent="jump(key)">{{ labels[key] || labels[key.replace(/\.\d+$/, '')] || key }}</a>: {{ message }}</li>
        </ul>
    </div>
</template>
