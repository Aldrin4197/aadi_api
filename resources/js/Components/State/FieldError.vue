<script setup>
defineProps({ id: String, message: String });
</script>

<template>
    <p v-if="message" :id="id" class="field-error" role="alert">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9" /><path d="M12 7v6M12 17h.01" /></svg>
        <span>{{ message }}</span>
    </p>
</template>
