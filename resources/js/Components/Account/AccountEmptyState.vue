<script setup>
import { Link } from '@inertiajs/vue3';
import StatePanel from '@/Components/State/StatePanel.vue';

defineProps({
    icon: { type: String, required: true },
    title: { type: String, required: true },
    description: { type: String, required: true },
    actionHref: String,
    actionLabel: String,
});
</script>

<template>
    <StatePanel kind="empty" :icon="icon" :title="title" :description="description">
        <Link v-if="actionHref && actionLabel" :href="actionHref" class="button primary">{{ actionLabel }} <span aria-hidden="true">→</span></Link>
    </StatePanel>
</template>