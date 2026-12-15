<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import AdminFilters from '@/Components/Admin/AdminFilters.vue';
import AdminPagination from '@/Components/Admin/AdminPagination.vue';
import SortableTh from '@/Components/Admin/SortableTh.vue';
import ReportDialog from '@/Components/Admin/ReportDialog.vue';
import StatusPill from '@/Components/Admin/StatusPill.vue';
import { useAdminTable } from '@/composables/useAdminTable';
import { useTableView } from '@/composables/useTableView';
import ViewToggle from '@/Components/Admin/ViewToggle.vue';

const { wrap, view, setView, narrow, isCards } = useTableView();

const props = defineProps({
    reports: { type: Object, required: true }, status: { type: String, required: true },
    filters: { type: Object, required: true }, counts: { type: Object, required: true }, reviewers: { type: Array, required: true },
    sort: String, dir: String,
});
const tabs = [['pending', 'Pending'], ['confirmed', 'Confirmed'], ['dismissed', 'Dismissed'], ['reversed', 'Reversed'], ['all', 'All']];
const keys = ['q', 'reporter', 'reported', 'from', 'to', 'score_min', 'score_max', 'points_min', 'points_max', 'reviewer'];
const { state, visit, sortBy, reset } = useAdminTable('/admin/reports', {
    status: props.status, ...props.filters, sort: props.sort, dir: props.dir,
}, { defaults: { status: 'pending' } });
const filtering = computed(() => keys.some(key => state[key] !== ''));
const advancedKeys = keys.filter(key => key !== 'q');
const advancedCount = computed(() => advancedKeys.filter(key => state[key] !== '').length);
const moreOpen = ref(advancedCount.value > 0);
const filterError = ref('');
const selected = ref(null);
const statusTone = { pending: 'warning', confirmed: 'success', dismissed: 'info', reversed: 'neutral' };
function validFilters() {
    const invalidNumber = ['score_min', 'score_max', 'points_min', 'points_max'].some(key => state[key] !== '' && (!/^\d+$/.test(String(state[key])) || Number(state[key]) > 255));
    if (invalidNumber) filterError.value = 'Scores and points must be whole numbers from 0 to 255.';
    else if (state.from && state.to && state.from > state.to) filterError.value = 'The end date must be on or after the start date.';
    else if (state.score_min !== '' && state.score_max !== '' && Number(state.score_min) > Number(state.score_max)) filterError.value = 'The minimum trust score must not exceed the maximum.';
    else if (state.points_min !== '' && state.points_max !== '' && Number(state.points_min) > Number(state.points_max)) filterError.value = 'The minimum deduction must not exceed the maximum.';
    else filterError.value = '';
    return !filterError.value;
}
function apply() { if (validFilters()) visit(); }
function setStatus(status) { if (state.status !== status && validFilters()) { state.status = status; visit(); } }
function sort(column, direction) { if (validFilters()) sortBy(column, direction); }
function resetFilters() { filterError.value = ''; reset(keys); }
function showAll() { filterError.value = ''; keys.forEach(key => { state[key] = ''; }); state.status = 'all'; visit(); }
const dateText = value => new Date(value.replace(' ', 'T')).toLocaleDateString('en-PH', { month: 'short', day: 'numeric', year: 'numeric' });
</script>

<template>
    <Head title="Account reports — Admin" />
    <AdminLayout themeable>
        <template #header><div><h1 class="page-title">Account reports</h1><p class="page-sub">Review reports submitted by members of the Aadi community.</p></div></template>
        <div class="tabs" role="group" aria-label="Report status">
            <button v-for="[key, label] in tabs" :key="key" type="button" :aria-pressed="state.status === key" @click="setStatus(key)">{{ label }}<span>{{ counts[key] ?? 0 }}</span></button>
        </div>
        <AdminFilters :active="filtering" :summary="`${reports.total} ${reports.total === 1 ? 'report' : 'reports'} found`" @reset="resetFilters">
            <template #search>
                <label class="grow">Search<input v-model="state.q" type="search" placeholder="Reporter, reported account or report" maxlength="150" @keyup.enter="apply" /></label>
                <button type="button" class="btn btn-primary" @click="apply">Apply filters</button>
            </template>
            <button type="button" class="btn btn-quiet" :aria-expanded="moreOpen" aria-controls="report-more-filters" @click="moreOpen = !moreOpen">{{ moreOpen ? 'Fewer filters' : 'More filters' }}<span v-if="advancedCount && !moreOpen" class="count">{{ advancedCount }}</span></button>
            <div v-show="moreOpen" id="report-more-filters" class="more-fields">
                <label>Reporter<input v-model="state.reporter" type="search" placeholder="Name or email" maxlength="150" @keyup.enter="apply" /></label>
                <label>Reported account<input v-model="state.reported" type="search" placeholder="Name or email" maxlength="150" @keyup.enter="apply" /></label>
                <label>Submitted from<input v-model="state.from" type="date" /></label>
                <label>Submitted through<input v-model="state.to" type="date" /></label>
                <label class="narrow">Trust score min<input v-model="state.score_min" type="number" min="0" max="255" step="1" /></label>
                <label class="narrow">Trust score max<input v-model="state.score_max" type="number" min="0" max="255" step="1" /></label>
                <label class="narrow">Deducted points min<input v-model="state.points_min" type="number" min="0" max="255" step="1" /></label>
                <label class="narrow">Deducted points max<input v-model="state.points_max" type="number" min="0" max="255" step="1" /></label>
                <label>Last reviewed by<select v-model="state.reviewer"><option value="">Anyone</option><option v-for="reviewer in reviewers" :key="reviewer.id" :value="reviewer.id">{{ reviewer.name }}</option></select></label>
                <p class="filter-note">Trust score is current. Deduction filters include confirmed and reversed reports.</p>
            </div>
            <template #feedback><p v-if="filterError" class="filter-error" role="alert">{{ filterError }}</p></template>
        </AdminFilters>
        <div v-if="!narrow" class="table-view-bar"><ViewToggle :model-value="view" @update:model-value="setView" /></div>
        <div ref="wrap" class="table-wrap responsive-cards" :class="{ 'is-cards': isCards }">
            <p class="mobile-sort-label">Sort reports</p>
            <table>
                <thead><tr>
                    <th>Report</th>
                    <SortableTh column="status" :sort="state.sort" :dir="state.dir" @sort="sort($event)">Status</SortableTh>
                    <th>Reported account</th><th>Reporter</th>
                    <SortableTh column="submitted" :sort="state.sort" :dir="state.dir" @sort="sort($event, 'desc')">Submitted</SortableTh>
                </tr></thead>
                <tbody>
                    <tr v-for="report in reports.data" :key="report.id" @click="selected = report">
                        <td class="card-primary"><button type="button" class="open" aria-haspopup="dialog" @click.stop="selected = report"><span class="ref">Account report</span>Review report</button><small class="preview">{{ report.reason }}</small></td>
                        <td><span class="mobile-cell-label">Status</span><StatusPill :label="report.status.charAt(0).toUpperCase() + report.status.slice(1)" :tone="statusTone[report.status]" /><small v-if="report.status !== 'pending'">{{ report.points }} points applied</small></td>
                        <td><span class="mobile-cell-label">Reported account</span><strong>{{ report.reported }}</strong><small>Trust score: {{ report.trustScore }}</small></td>
                        <td><span class="mobile-cell-label">Reporter</span><strong>{{ report.reporter }}</strong></td>
                        <td class="nowrap"><span class="mobile-cell-label">Submitted</span>{{ dateText(report.createdAt) }}</td>
                    </tr>
                    <tr v-if="!reports.data.length"><td colspan="5" class="empty">{{ counts.all ? 'No reports match these filters.' : 'No reports yet. Reports submitted by members will appear here.' }}<button v-if="counts.all && (filtering || state.status !== 'all')" type="button" class="btn btn-quiet" @click="showAll">Show all reports</button></td></tr>
                </tbody>
            </table>
        </div>
        <AdminPagination :paginator="reports" :sizes="[10, 15, 20, 25, 50]" label="Report pages" />
        <ReportDialog v-if="selected" :key="selected.id" :report="selected" @close="selected = null" />
    </AdminLayout>
</template>

<style scoped>
.preview { display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; white-space:pre-wrap; }
.table-wrap table { min-width:900px; }
.table-wrap tbody tr { cursor:pointer; }
.table-wrap td strong { display:block; }
.nowrap { white-space:nowrap; color:var(--ds-text-muted); font-variant-numeric:tabular-nums; }
.open { display:block; text-align:left; font-weight:700; color:var(--ds-accent); line-height:1.4; cursor:pointer; background:transparent; border-color:transparent; }
.open .ref { display:block; font-size:var(--aadi-type-caption); letter-spacing:.06em; color:var(--ds-text-muted); text-transform:uppercase; margin-bottom:2px; }
.open:focus-visible { outline:2px solid var(--ds-focus); outline-offset:2px; border-radius:4px; }
</style>
