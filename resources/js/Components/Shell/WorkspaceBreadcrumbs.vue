<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { workspaceBreadcrumbs } from './breadcrumbs.mjs';

const props = defineProps({ workspace: { type: String, required: true } });
const page = usePage();
const parents = computed(() => workspaceBreadcrumbs(page.url, props.workspace, page.props.auth?.isProvider).slice(0, -1));
</script>

<template>
    <nav v-if="parents.length" aria-label="Breadcrumb" class="breadcrumbs">
        <ol>
            <li v-for="item in parents" :key="item.href">
                <Link :href="item.href">{{ item.label }}</Link>
                <span class="separator" aria-hidden="true">/</span>
            </li>
        </ol>
    </nav>
</template>

<style scoped>
.breadcrumbs { flex: none; min-width: 0; color: var(--ds-text-muted); font-size: var(--aadi-type-body); }
ol { display: flex; align-items: center; gap: var(--ds-space-2); list-style: none; margin: 0; padding: 0; white-space: nowrap; }
li { display: flex; align-items: center; gap: var(--ds-space-2); }
a { color: var(--ds-text-muted); text-decoration: none; border-radius: var(--ds-radius-sm, 6px); }
a:hover { color: var(--ds-text); }
a:focus-visible { outline: 2px solid var(--ds-focus); outline-offset: 3px; }
.separator { color: var(--ds-text-muted); }
@media (max-width: 700px) {
    li:not(:last-child) { display: none; }
}
</style>
