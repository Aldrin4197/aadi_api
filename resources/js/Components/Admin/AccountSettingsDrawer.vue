<script setup>
import { computed, nextTick, ref, watch } from 'vue';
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
const tabs = computed(() => [
    { key: 'access', label: 'Account access' },
    { key: 'plus', label: 'Aadi Plus' },
    ...(props.owner.is_admin ? [] : [{ key: 'deletion', label: 'Deletion', danger: !!props.owner.deletion_scheduled_for }]),
]);

watch(() => props.open, async (value) => {
    if (value) { await nextTick(); panel.value?.focus(); }
});
</script>

<template>
    <Transition name="drawer">
        <div v-if="open" class="drawer-backdrop" @click.self="emit('close')" @keydown.esc="emit('close')">
            <aside ref="panel" class="drawer" role="dialog" aria-modal="true" aria-labelledby="settings-title" tabindex="-1">
                <header>
                    <div><h2 id="settings-title">Account settings</h2><p>{{ owner.name }} · {{ owner.email }}</p></div>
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
            </aside>
        </div>
    </Transition>
</template>

<style scoped>
.drawer-backdrop { position: fixed; inset: 0; z-index: 60; display: flex; justify-content: flex-end; background: var(--ds-overlay); }
.drawer { width: min(520px, 100%); height: 100dvh; overflow-y: auto; overscroll-behavior: contain; background: var(--ds-bg-surface); color: var(--ds-text); box-shadow: var(--ds-shadow); outline: none; }
header { display: flex; justify-content: space-between; gap: 12px; padding: 20px 20px 12px; }
header h2 { color: var(--ds-text-strong); margin: 0; font-size: 18px; font-weight: 700; }
header p { margin: 4px 0 0; font-size: 12px; color: var(--ds-text-muted); overflow-wrap: anywhere; }
.close { background: transparent; border: 1px solid transparent; flex: none; width: 40px; height: 40px; border-radius: var(--ds-radius-md); color: var(--ds-text-muted); cursor: pointer; }
.close:hover { background: var(--ds-info-bg); }
.drawer-tabs { display: flex; gap: 4px; padding: 0 20px; border-bottom: 1px solid var(--ds-border); flex-wrap: wrap; }
.drawer-tabs button { background: transparent; border: 0; min-height: var(--ds-control-h); padding: 0 12px; margin-bottom: -1px; border-bottom: 2px solid transparent; font-size: 13px; font-weight: 700; color: var(--ds-text-muted); white-space: nowrap; cursor: pointer; }
.drawer-tabs button[aria-selected=true] { color: var(--ds-accent); border-color: var(--ds-focus); }
.drawer-tabs button.danger { color: var(--ds-danger-text); }
.pane { padding: 4px 20px 32px; }
.pane :deep(section) { margin: 12px 0 0; padding: 0; border: 0; background: transparent; }
.drawer-enter-active, .drawer-leave-active { transition: opacity .2s ease-out; }
.drawer-enter-active .drawer, .drawer-leave-active .drawer { transition: transform .22s cubic-bezier(.22, 1, .36, 1); }
.drawer-enter-from, .drawer-leave-to { opacity: 0; }
.drawer-enter-from .drawer, .drawer-leave-to .drawer { transform: translateX(100%); }
@media (prefers-reduced-motion: reduce) { .drawer-enter-active .drawer, .drawer-leave-active .drawer { transition: none; } }
</style>
