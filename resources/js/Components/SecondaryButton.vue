<script setup lang="ts">
import BaseButton from './BaseButton.vue';

withDefaults(
    defineProps<{
        type?: 'button' | 'submit' | 'reset';
    }>(),
    {
        type: 'button',
    },
);
</script>

<template>
    <BaseButton variant="secondary" :type="type">
        <slot />
    </BaseButton>
</template>
