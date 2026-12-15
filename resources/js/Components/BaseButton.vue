<script setup lang="ts">
withDefaults(defineProps<{ variant?: 'primary' | 'secondary' | 'danger' }>(), {
    variant: 'primary',
});

const variants = {
    primary: 'border-transparent bg-gray-800 text-white hover:bg-gray-700 focus:bg-gray-700 focus:ring-indigo-500 active:bg-gray-900',
    secondary: 'border-gray-300 bg-white text-gray-700 shadow-xs hover:bg-gray-50 focus:ring-indigo-500 disabled:opacity-25',
    danger: 'border-transparent bg-red-600 text-white hover:bg-red-500 focus:ring-red-500 active:bg-red-700',
};
</script>

<template>
    <button
        class="inline-flex items-center rounded-md border px-4 py-2 text-xs font-semibold uppercase tracking-widest transition duration-150 ease-in-out focus:outline-hidden focus:ring-2 focus:ring-offset-2"
        :class="variants[variant]"
    >
        <slot />
    </button>
</template>
