<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    active: { type: String, required: true },
});
</script>

<template>
    <nav class="inbox-navigation workspace-tabs" aria-label="Inbox sections">
        <Link href="/messages" class="inbox-navigation-link" :aria-current="active === 'messages' ? 'page' : undefined">Messages</Link>
        <Link href="/requests" class="inbox-navigation-link" :aria-current="active === 'requests' ? 'page' : undefined">Requests</Link>
    </nav>
</template>
