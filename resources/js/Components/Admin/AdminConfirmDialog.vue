<script setup>
import { nextTick, onBeforeUnmount, ref, watch } from 'vue';

const props = defineProps({
    open: Boolean,
    title: { type: String, required: true },
    message: String,
    confirmLabel: { type: String, required: true },
    cancelLabel: { type: String, default: 'Cancel' },
    danger: Boolean,
    processing: Boolean,
});
const emit = defineEmits(['confirm', 'cancel']);
const dialog = ref(null);
const cancelButton = ref(null);
let opener = null;

watch(() => props.open, async open => {
    if (open && !dialog.value.open) {
        opener = document.activeElement;
        dialog.value.showModal();
        await nextTick();
        cancelButton.value?.focus();
    } else if (!open && dialog.value?.open) {
        dialog.value.close();
    }
});
onBeforeUnmount(() => dialog.value?.open && dialog.value.close());

function onClose() {
    opener?.focus?.();
    if (props.open) emit('cancel');
}
function onCancel(event) {
    if (props.processing) event.preventDefault();
}
</script>

<template>
    <Teleport to=".admin-shell">
        <dialog ref="dialog" class="admin-confirm" :aria-labelledby="'confirm-title'" @close="onClose" @cancel="onCancel" @click="event => { if (event.target === dialog && !processing) dialog.close(); }">
            <div class="body">
                <h2 id="confirm-title">{{ title }}</h2>
                <p v-if="message">{{ message }}</p>
                <slot />
            </div>
            <div class="actions">
                <button ref="cancelButton" type="button" class="btn" :disabled="processing" @click="dialog.close()">{{ cancelLabel }}</button>
                <button type="button" :class="['btn', danger ? 'btn-danger' : 'btn-primary']" :disabled="processing" @click="emit('confirm')">{{ processing ? 'Working…' : confirmLabel }}</button>
            </div>
        </dialog>
    </Teleport>
</template>

<style scoped>
.admin-confirm { width:min(420px, calc(100vw - 32px)); padding:0; border:1px solid var(--ds-border); border-radius:var(--ds-radius-xl); background:var(--ds-bg-surface); color:var(--ds-text); box-shadow:var(--ds-shadow); opacity:0; transform:scale(.97); transition:opacity .2s cubic-bezier(.23,1,.32,1), transform .2s cubic-bezier(.23,1,.32,1), overlay .2s allow-discrete, display .2s allow-discrete; }
.admin-confirm[open] { opacity:1; transform:scale(1); }
@starting-style { .admin-confirm[open] { opacity:0; transform:scale(.97); } }
.admin-confirm::backdrop { background:var(--ds-overlay); }
.body { padding:22px 22px 8px; }
h2 { color:var(--ds-text-strong); margin:0; font-size:var(--aadi-type-body); font-weight:700; overflow-wrap:anywhere; }
p { margin:8px 0 0; font-size:var(--aadi-type-body); line-height:1.55; color:var(--ds-text-muted); overflow-wrap:anywhere; }
.actions { display:flex; justify-content:flex-end; gap:10px; padding:16px 22px 20px; }
@media (prefers-reduced-motion:reduce) { .admin-confirm { transform:none; } }
</style>
