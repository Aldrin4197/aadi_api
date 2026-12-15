<script setup>
import { ref, useId } from 'vue';

defineProps({ active: Boolean, summary: String, flat: Boolean });
defineEmits(['reset']);
const expanded = ref(false);
const filtersId = `admin-filters-${useId()}`;
</script>

<template>
    <form class="admin-filters" :class="{ flat }" role="search" @submit.prevent>
        <div class="filter-fields">
            <slot name="search" />
            <button v-if="$slots.default" type="button" class="btn filter-toggle" :aria-expanded="expanded" :aria-controls="filtersId" @click="expanded = !expanded">
                {{ expanded ? 'Hide filters' : 'Filters' }}<span v-if="active" class="filter-active">Active</span>
            </button>
            <div v-if="$slots.default" :id="filtersId" class="filter-extra" :class="{ expanded }"><slot /></div>
        </div>
        <slot name="feedback" />
        <div class="filter-foot">
            <p v-if="summary" role="status">{{ summary }}</p>
            <button v-if="active" type="button" class="btn btn-sm btn-quiet" @click="$emit('reset')">Reset filters</button>
        </div>
    </form>
</template>

<style scoped>
.admin-filters { margin-bottom:var(--ds-space-4); padding:var(--ds-space-4); background:var(--ds-bg-surface); border:0; border-radius:var(--ds-radius-lg); }
.admin-filters.flat { padding:0; background:none; border:0; border-radius:0; }
.filter-fields { display:flex; flex-wrap:wrap; gap:var(--ds-space-3); align-items:flex-end; }
.filter-fields :deep(label) { display:grid; gap:var(--ds-space-1); font-size:var(--aadi-type-caption); font-weight:600; letter-spacing:.03em; text-transform:uppercase; color:var(--ds-text-muted); min-width:140px; flex:0 1 170px; }
.filter-fields :deep(label.grow) { flex:1 1 240px; }
.filter-fields :deep(label.narrow) { flex:0 1 110px; min-width:100px; }
.filter-fields :deep(:is(input, select)) { width:100%; letter-spacing:0; text-transform:none; }
.filter-extra { display:contents; }
.filter-toggle { display:none; }
.filter-foot { display:flex; align-items:center; justify-content:space-between; gap:var(--ds-space-3); margin-top:var(--ds-space-3); font-size:var(--aadi-type-caption); color:var(--ds-text-muted); }
.filter-foot p { margin:0; }
@container (max-width: 768px) {
    .admin-filters:not(.flat) { padding:var(--ds-space-3); }
    .filter-fields { gap:var(--ds-space-2); }
    .filter-fields :deep(label.grow) { flex:1 1 160px; min-width:0; }
    .filter-toggle { display:inline-flex; align-items:center; gap:6px; }
    .filter-active { font-size:var(--aadi-type-caption); font-weight:700; color:var(--ds-text-muted); }
    .filter-extra { display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 150px), 1fr)); gap:var(--ds-space-3); flex-basis:100%; }
    .filter-extra:not(.expanded) { display:none; }
    .filter-extra :deep(label) { min-width:0; }
    .filter-extra :deep(.more-fields), .filter-extra :deep(.filter-note) { grid-column:1 / -1; }
}
</style>
