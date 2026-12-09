<script setup>
defineProps({ active: Boolean, summary: String, flat: Boolean });
defineEmits(['reset']);
</script>

<template>
    <form class="admin-filters" :class="{ flat }" role="search" @submit.prevent>
        <div class="filter-fields"><slot /></div>
        <div class="filter-foot">
            <p v-if="summary" role="status">{{ summary }}</p>
            <button v-if="active" type="button" class="btn btn-sm btn-quiet" @click="$emit('reset')">Reset filters</button>
        </div>
    </form>
</template>

<style scoped>
.admin-filters { margin-bottom:var(--ds-space-4); padding:14px var(--ds-space-4); background:var(--ds-bg-surface); border:1px solid var(--ds-border); border-radius:var(--ds-radius-lg); }
.admin-filters.flat { padding:0; background:none; border:0; border-radius:0; }
.filter-fields { display:flex; flex-wrap:wrap; gap:var(--ds-space-3); align-items:flex-end; }
.filter-fields :deep(label) { display:grid; gap:5px; font-size:11px; font-weight:700; letter-spacing:.03em; text-transform:uppercase; color:var(--ds-text-muted); min-width:140px; flex:0 1 170px; }
.filter-fields :deep(label.grow) { flex:1 1 240px; }
.filter-fields :deep(label.narrow) { flex:0 1 110px; min-width:100px; }
.filter-fields :deep(:is(input, select)) { width:100%; letter-spacing:0; text-transform:none; }
.filter-foot { display:flex; align-items:center; justify-content:space-between; gap:var(--ds-space-3); margin-top:10px; font-size:12px; color:var(--ds-text-muted); }
.filter-foot p { margin:0; }
</style>
