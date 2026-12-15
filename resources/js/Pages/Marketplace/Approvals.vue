<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Review from '@/Components/Admin/ProviderApplicationReview.vue';
import RoleStatusBadge from '@/Components/Admin/RoleStatusBadge.vue';
import SortableTh from '@/Components/Admin/SortableTh.vue';
import AdminFilters from '@/Components/Admin/AdminFilters.vue';
import AdminPagination from '@/Components/Admin/AdminPagination.vue';
import { useAdminTable } from '@/composables/useAdminTable';
import { useTableView } from '@/composables/useTableView';
import ViewToggle from '@/Components/Admin/ViewToggle.vue';

const { wrap, view, setView, narrow, isCards } = useTableView();

const props = defineProps({
    applications: { type: Object, required: true },
    counts: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({}) },
    sort: String,
    dir: String,
    requirements: { type: Object, default: () => ({}) },
});

const { state, visit, search, sortBy, reset } = useAdminTable('/admin/approvals', {
    status: props.filters.status || 'pending', service: props.filters.service || '', q: props.filters.q || '', sort: props.sort, dir: props.dir,
}, { defaults: { status: 'pending' } });
const active = ref(null);
const titles = { spaces: 'Aadi Properties', haul: 'Aadi UV', raketeer: 'Aadi Raket' };
const tabs = [['pending', 'Pending'], ['approved', 'Approved'], ['rejected', 'Rejected'], ['all', 'All']];
const filtering = computed(() => state.service !== '' || state.q !== '');
function setStatus(status) {
    if (state.status === status) return;
    state.status = status;
    state.sort = status === 'pending' ? 'submitted' : 'decided';
    state.dir = status === 'pending' ? 'asc' : 'desc';
    visit();
}
function clear() { state.service = ''; state.q = ''; visit(); }
const date = value => (value ? new Date(value).toLocaleDateString('en-PH', { year: 'numeric', month: 'short', day: 'numeric' }) : '—');
const waiting = value => {
    if (!value) return '';
    const days = Math.floor((Date.now() - new Date(value).getTime()) / 86400000);
    return days < 1 ? 'today' : `${days}d ago`;
};
const reviewLabel = item => (item.status === 'pending' ? 'Review' : 'View');
const emptyText = computed(() => (filtering.value || state.status !== 'pending'
    ? 'No applications match these filters.'
    : 'All caught up. New provider applications will appear here for review.'));
</script>

<template>
    <Head title="Role approvals — Admin" />
    <AdminLayout themeable>
        <template #header><div><h1 class="page-title">Role approvals</h1><p class="page-sub">Review provider applications and their private documents.</p></div></template>

        <div class="tabs" role="tablist" aria-label="Application status">
            <button v-for="[key, label] in tabs" :key="key" type="button" role="tab" :aria-selected="state.status === key" :class="{ attention: key === 'pending' && counts.pending }" @click="setStatus(key)">
                {{ label }}<span>{{ counts[key] ?? 0 }}</span>
            </button>
        </div>

        <AdminFilters :active="filtering" :summary="`${applications.total} ${applications.total === 1 ? 'application' : 'applications'} found`" @reset="clear">
            <template #search><label class="grow">Search<input v-model="state.q" type="search" placeholder="Applicant name or email" maxlength="150" @input="search" /></label></template>
            <label>Provider role
                <select v-model="state.service" @change="visit()"><option value="">All roles</option><option v-for="(title, key) in titles" :key="key" :value="key">{{ title }}</option></select>
            </label>
        </AdminFilters>

        <div v-if="!narrow" class="table-view-bar"><ViewToggle :model-value="view" @update:model-value="setView" /></div>
        <div ref="wrap" class="table-wrap responsive-cards" :class="{ 'is-cards': isCards }">
            <p class="mobile-sort-label">Sort applications</p>
            <table>
                <thead>
                    <tr>
                        <SortableTh column="name" :sort="state.sort" :dir="state.dir" @sort="sortBy($event)">Applicant</SortableTh>
                        <SortableTh column="service" :sort="state.sort" :dir="state.dir" @sort="sortBy($event)">Role &amp; status</SortableTh>
                        <SortableTh column="documents" :sort="state.sort" :dir="state.dir" @sort="sortBy($event, 'desc')">Documents</SortableTh>
                        <SortableTh column="submitted" :sort="state.sort" :dir="state.dir" @sort="sortBy($event, 'desc')">Submitted</SortableTh>
                        <SortableTh v-if="state.status !== 'pending'" column="decided" :sort="state.sort" :dir="state.dir" @sort="sortBy($event, 'desc')">Decided</SortableTh>
                        <th scope="col"><span class="sr-only">Review</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="item in applications.data" :key="item.userId + item.service">
                        <td class="card-primary"><strong>{{ item.application?.displayName || item.name }}</strong><small>{{ item.name }} · {{ item.email }}</small></td>
                        <td><span class="mobile-cell-label">Role &amp; status</span><RoleStatusBadge :service="item.service" :status="item.status" /></td>
                        <td><span class="mobile-cell-label">Documents</span><span class="tag" :class="{ warn: !item.application }">{{ item.application ? `${item.application.documents.length} uploaded` : 'Needs application' }}</span></td>
                        <td class="nowrap"><span class="mobile-cell-label">Submitted</span>{{ date(item.submittedAt) }}<small v-if="item.status === 'pending' && item.submittedAt">{{ waiting(item.submittedAt) }}</small></td>
                        <td v-if="state.status !== 'pending'" class="nowrap"><span class="mobile-cell-label">Decided</span>{{ date(item.decidedAt) }}<small v-if="item.reviewer">{{ item.reviewer }}</small></td>
                        <td class="card-action"><button type="button" class="btn btn-quiet" :class="{ 'btn-primary': item.status === 'pending' }" :aria-label="`${reviewLabel(item)} ${titles[item.service]} application from ${item.name}`" aria-haspopup="dialog" @click="active = item">{{ reviewLabel(item) }} application →</button></td>
                    </tr>
                    <tr v-if="!applications.data.length"><td :colspan="state.status === 'pending' ? 5 : 6" class="empty">{{ emptyText }}</td></tr>
                </tbody>
            </table>
        </div>
        <AdminPagination :paginator="applications" label="Application pages" />

        <Review v-if="active" :key="active.userId + active.service" :item="active" :requirements="requirements[active.service]" @close="active = null" />
    </AdminLayout>
</template>

<style scoped>
.tabs button.attention:not([aria-selected=true]) span { background:var(--ds-warn-bg); color:var(--ds-warn-text); }
.table-wrap table { min-width:760px; }
.table-wrap td strong, .table-wrap td small { display:block; overflow-wrap:anywhere; max-width:300px; }
.nowrap { white-space:nowrap; color:var(--ds-text-muted); }
.tag { display:inline-block; background:var(--ds-bg-subtle); color:var(--ds-text-muted); padding:5px 9px; border-radius:var(--ds-radius-sm); font-size:var(--aadi-type-caption); white-space:nowrap; }
.tag.warn { background:var(--ds-warn-bg); color:var(--ds-warn-text); }
</style>
