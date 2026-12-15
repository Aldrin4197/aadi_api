<script setup lang="ts">
import { ref } from 'vue';
import TextInput from './TextInput.vue';

defineOptions({ inheritAttrs: false });
const model = defineModel<string>({ required: true });
const visible = ref(false);
</script>

<template>
    <div class="password-input">
        <TextInput v-bind="$attrs" v-model="model" :type="visible ? 'text' : 'password'" />
        <button type="button" :aria-label="visible ? 'Hide password' : 'Show password'" @click="visible = !visible">{{ visible ? 'Hide' : 'Show' }}</button>
    </div>
</template>

<style scoped>
.password-input { position:relative; }
.password-input :deep(input) { padding-right:68px; }
.password-input button { position:absolute; top:0; right:0; min-width:60px; min-height:44px; padding:0 10px; color:var(--ds-accent, #137671); font-size:var(--aadi-type-caption, 14px); font-weight:700; cursor:pointer; }
.password-input button:focus-visible { outline:2px solid var(--ds-focus, #137671); outline-offset:-3px; border-radius:6px; }
</style>
