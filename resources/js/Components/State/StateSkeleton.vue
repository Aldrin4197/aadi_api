<script setup>
defineProps({
    variant: { type: String, default: 'list' },
    count: { type: Number, default: 3 },
    label: { type: String, default: 'Loading' },
});
</script>

<template>
    <div :class="['state-skeleton', `is-${variant}`]" role="status" aria-busy="true" :aria-label="label">
        <template v-if="variant === 'card'">
            <div v-for="n in count" :key="n" class="sk-item"><span class="sk-block" /><span class="sk-line" /><span class="sk-line is-short" /></div>
        </template>
        <template v-else-if="variant === 'detail'">
            <span class="sk-block" style="height:240px" /><span class="sk-line" style="height:20px;width:60%" /><span class="sk-line" /><span class="sk-line" /><span class="sk-line is-short" />
        </template>
        <template v-else>
            <div v-for="n in count" :key="n" class="sk-row"><span class="sk-block" /><span class="sk-line" /><span class="sk-line is-short" /></div>
        </template>
    </div>
</template>
