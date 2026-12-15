<script setup>
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import AccountAccessControls from '@/Components/Admin/AccountAccessControls.vue';
import AccountDeletionControls from '@/Components/Admin/AccountDeletionControls.vue';

const props = defineProps({
    open: Boolean,
    owner: { type: Object, required: true },
    restrictionReasons: { type: Object, required: true },
    deletionReasons: { type: Object, required: true },
    history: { type: Array, required: true },
});
const emit = defineEmits(['close']);
const tab = ref('access');
const panel = ref(null);
let previousOverflow = null;
const tabs = computed(() => [
    { key: 'access', label: 'Account access' },
    { key: 'plus', label: 'Aadi Plus' },
    ...(props.owner.is_admin ? [] : [{ key: 'deletion', label: 'Deletion', danger: !!props.owner.deletion_scheduled_for }]),
]);

watch(() => props.open, async (value) => {
    if (value) {
        await nextTick();
        if (!props.open || !panel.value || panel.value.open) return;
        previousOverflow = document.body.style.overflow;
        panel.value.showModal();
        document.body.style.overflow = 'hidden';
    } else {
        panel.value?.close();
        restoreScroll();
    }
}, { immediate: true });

function restoreScroll() {
    if (previousOverflow !== null) document.body.style.overflow = previousOverflow;
    previousOverflow = null;
}

function closeOnBackdrop(event) {
    const bounds = panel.value.getBoundingClientRect();
    if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) {
        emit('close');
    }
}

onBeforeUnmount(restoreScroll);
</script>

<template>
            <dialog ref="panel" class="drawer" aria-labelledby="settings-title" @keydown.esc.stop.prevent="emit('close')" @cancel.prevent="emit('close')" @click.self="closeOnBackdrop">
                <header>
                    <div><h2 id="settings-title">Manage account</h2><p>{{ owner.name }} · {{ owner.email }}</p></div>
                    <button type="button" class="close" aria-label="Close settings" @click="emit('close')">✕</button>
                </header>
                <div class="drawer-tabs" role="tablist">
                    <button v-for="item in tabs" :id="`tab-${item.key}`" :key="item.key" type="button" role="tab" :aria-selected="tab === item.key" :aria-controls="`pane-${item.key}`" :class="{ danger: item.danger }" @click="tab = item.key">{{ item.label }}</button>
                </div>
                <div :id="`pane-${tab}`" class="pane" role="tabpanel" :aria-labelledby="`tab-${tab}`">
                    <AccountAccessControls v-if="tab === 'access'" :owner="owner" :reasons="restrictionReasons" :history="history" />
                    <slot v-else-if="tab === 'plus'" name="plus" />
                    <AccountDeletionControls v-else :owner="owner" :reasons="deletionReasons" />
                </div>
            </dialog>
</template>

<style scoped>
.drawer { width: min(560px, calc(100% - 32px)); max-height: min(720px, calc(100dvh - 32px)); margin: auto; padding: 0; overflow: hidden; border: 1px solid var(--ds-border); border-radius: var(--ds-radius-xl); background: var(--ds-bg-surface); color: var(--ds-text); box-shadow: var(--ds-shadow); }
.drawer[open] { display: flex; flex-direction: column; }
.drawer::backdrop { background: var(--ds-overlay); -webkit-backdrop-filter: blur(var(--aadi-modal-backdrop-blur)); backdrop-filter: blur(var(--aadi-modal-backdrop-blur)); }
header { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; padding: var(--ds-space-4) var(--ds-space-5); border-bottom: 1px solid var(--ds-border); }
header h2 { color: var(--ds-text-strong); margin: 0; font-size: var(--aadi-type-heading); font-weight: 600; }
header p { margin: 4px 0 0; font-size: var(--aadi-type-caption); color: var(--ds-text-muted); overflow-wrap: anywhere; }
.close { background: transparent; border: 1px solid transparent; flex: none; width: var(--ds-control-h-lg); height: var(--ds-control-h-lg); margin: calc(-1 * var(--ds-space-2)); border-radius: var(--ds-radius-md); color: var(--ds-text-muted); cursor: pointer; }
.close:hover { background: var(--ds-bg-subtle); }
.close:focus-visible { outline: 2px solid var(--ds-focus); outline-offset: 2px; }
.drawer-tabs { flex: none; margin: var(--ds-space-4) var(--ds-space-5) 0; }
.drawer-tabs button.danger { color: var(--ds-danger-text); }
.pane { flex: 1; min-height: 0; overflow-y: auto; overscroll-behavior: contain; padding: var(--ds-space-2) var(--ds-space-5) var(--ds-space-5); }
.pane :deep(section) { margin: 12px 0 0; padding: 0; border: 0; background: transparent; }
</style>
