<script setup>
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';

defineProps({ pages: { type: Array, required: true } });
const saving = ref('');
const error = ref('');

function toggle(page) {
    saving.value = page.key;
    error.value = '';
    router.patch(`/admin/pages/${page.key}`, { enabled: !page.enabled }, {
        preserveScroll: true,
        onError: () => { error.value = 'Could not update the page. Please try again.'; },
        onFinish: () => { saving.value = ''; },
    });
}
</script>

<template>
    <Head title="Page management — Admin" />
    <AdminLayout themeable>
        <template #header><h1 class="page-title">Page management</h1></template>
        <section class="page-panel" aria-labelledby="pages-heading">
            <header>
                <h2 id="pages-heading">Public pages</h2>
                <p>Disabled pages show a temporary-unavailability message. Account, admin and legal pages remain available. API access is not affected.</p>
            </header>
            <p v-if="error" class="page-error" role="alert">{{ error }}</p>
            <div v-for="page in pages" :key="page.key" class="page-row">
                <div>
                    <h3>{{ page.name }} <span class="page-status" :class="{ active: page.enabled }">{{ page.enabled ? 'Active' : 'Disabled' }}</span></h3>
                    <p>{{ page.description }}</p>
                    <code>{{ page.path }}</code>
                </div>
                <button type="button" class="page-toggle" role="switch" :aria-checked="page.enabled" :aria-label="`${page.name} enabled`" :disabled="!!saving" @click="toggle(page)">
                    <span />
                </button>
            </div>
        </section>
    </AdminLayout>
</template>

<style scoped>
.page-panel { background: var(--ds-bg-surface); border: 1px solid var(--ds-border); border-radius: var(--ds-radius-lg); padding: 20px; }
.page-panel header { margin-bottom: 16px; }
.page-panel h2 { margin: 0; font-size: var(--aadi-type-body); }
.page-panel header p, .page-row p { margin: 4px 0 0; color: var(--ds-text-muted); font-size: var(--aadi-type-body); line-height: 1.5; }
.page-row { display: flex; justify-content: space-between; align-items: center; gap: 20px; padding: 18px 0; border-top: 1px solid var(--ds-border-subtle); }
.page-row h3 { margin: 0; font-size: var(--aadi-type-body); }
.page-row code { display: block; margin-top: 6px; color: var(--ds-text-muted); font-size: var(--aadi-type-caption); overflow-wrap: anywhere; }
.page-status { margin-left: 8px; color: var(--ds-warn-text); font-size: var(--aadi-type-caption); font-weight: 600; }
.page-status.active { color: var(--ds-good); }
.page-toggle { flex: 0 0 auto; width: 44px; height: 26px; padding: 3px; border: 0; border-radius: 999px; background: var(--ds-border); cursor: pointer; }
.page-toggle[aria-checked='true'] { background: var(--ds-accent); }
.page-toggle span { display: block; width: 20px; height: 20px; border-radius: 50%; background: var(--ds-text-on-selected); }
.page-toggle[aria-checked='true'] span { transform: translateX(18px); }
.page-toggle:disabled { opacity: .5; cursor: wait; }
.page-toggle:focus-visible { outline: 3px solid var(--ds-focus); outline-offset: 3px; }
.page-error { color: var(--ds-danger-text); font-size: var(--aadi-type-body); }
</style>
