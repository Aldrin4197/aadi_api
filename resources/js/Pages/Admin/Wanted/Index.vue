<script setup>
import { computed, reactive, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import AdminPagination from '@/Components/Admin/AdminPagination.vue';
import AdminConfirmDialog from '@/Components/Admin/AdminConfirmDialog.vue';
import AdminFilters from '@/Components/Admin/AdminFilters.vue';
import StatusPill from '@/Components/Admin/StatusPill.vue';

const props = defineProps({ reports: { type: Object, required: true }, status: { type: String, required: true }, filters: { type: Object, default: () => ({}) }, counts: { type: Object, default: () => ({}) } });
const query = reactive({ q: props.filters.q || '' });
let timer;
function visit() {
    router.get('/admin/wanted', { status: props.status, ...(query.q ? { q: query.q } : {}) }, { preserveState: true, preserveScroll: true, replace: true });
}
function search() { clearTimeout(timer); timer = setTimeout(visit, 300); }
function resetFilters() { query.q = ''; visit(); }
const tabHref = key => `/admin/wanted?status=${key}${query.q ? `&q=${encodeURIComponent(query.q)}` : ''}`;
const tabs = [['pending', 'Pending'], ['removed', 'Removed'], ['dismissed', 'Dismissed'], ['all', 'All']];
const dateText = value => new Date(value).toLocaleString('en-PH', { dateStyle: 'medium', timeStyle: 'short' });
const pending = ref(null);
const processing = ref(false);
const statusTone = { pending: 'warning', removed: 'danger', dismissed: 'neutral' };
const confirmCopy = computed(() => pending.value?.action === 'remove'
    ? { title: `Remove “${pending.value.report.post.title}”?`, message: 'The post leaves the Feed for everyone.', confirmLabel: 'Remove post', cancelLabel: 'Keep post', danger: true }
    : { title: 'Dismiss this report?', message: 'The post stays in the Feed and this report is closed.', confirmLabel: 'Dismiss report', cancelLabel: 'Keep open', danger: false });
function review(report, action) { pending.value = { report, action }; }
function submit() {
    processing.value = true;
    router.patch(`/admin/wanted/${pending.value.report.id}`, { action: pending.value.action }, {
        preserveScroll: true,
        onFinish: () => { processing.value = false; pending.value = null; },
    });
}
</script>

<template>
    <Head title="Feed posts - Admin" />
    <AdminLayout themeable>
        <template #header><div><h1 class="page-title">Feed posts</h1><p class="page-sub">Review reported requests and remove anything that breaks the rules.</p></div></template>
        <nav class="tabs" aria-label="Report status">
            <Link v-for="[key, label] in tabs" :key="key" :href="tabHref(key)" :aria-current="status === key ? 'page' : undefined">{{ label }}<span>{{ counts[key] ?? 0 }}</span></Link>
        </nav>
        <AdminFilters :active="!!query.q" :summary="`${reports.total.toLocaleString()} ${reports.total === 1 ? 'report' : 'reports'} found`" @reset="resetFilters">
            <template #search><label class="grow">Search<input v-model="query.q" type="search" placeholder="Post, city, author, reporter or reason" maxlength="100" @input="search" /></label></template>
        </AdminFilters>
        <div class="list">
            <article v-for="report in reports.data" :key="report.id" class="item">
                <div class="head">
                    <h2>{{ report.post.title }}</h2>
                    <StatusPill :label="report.status.charAt(0).toUpperCase() + report.status.slice(1)" :tone="statusTone[report.status]" />
                </div>
                <p class="meta">{{ report.post.city }} · posted by {{ report.post.author }} · post is {{ report.post.status }}</p>
                <p v-if="report.post.details" class="body">{{ report.post.details }}</p>
                <p class="reason"><strong>{{ report.reporter }}</strong> reported it on {{ dateText(report.createdAt) }}: {{ report.reason }}</p>
                <div v-if="report.status === 'pending'" class="actions">
                    <button type="button" class="btn" @click="review(report, 'dismiss')">Dismiss report</button>
                    <button type="button" class="btn btn-danger" aria-haspopup="dialog" @click="review(report, 'remove')">Remove post…</button>
                </div>
            </article>
            <p v-if="!reports.data.length" class="empty">{{ status === 'pending' ? 'No reports waiting for review.' : 'No reports in this view.' }} <Link v-if="status !== 'all'" href="/admin/wanted?status=all">Show all reports</Link></p>
        </div>
        <AdminPagination :paginator="reports" label="Report pages" />
        <AdminConfirmDialog :open="!!pending" v-bind="confirmCopy" :processing="processing" @confirm="submit" @cancel="pending = null" />
    </AdminLayout>
</template>

<style scoped>
.list { display:grid; gap:12px; }
.item { padding:20px; border:1px solid var(--ds-border); border-radius:var(--ds-radius-lg); background:var(--ds-bg-surface); }
.head { display:flex; justify-content:space-between; gap:12px; }
.head h2 { margin:0; font-size:var(--aadi-type-body); font-weight:700; overflow-wrap:anywhere; }
.meta { margin:6px 0 0; color:var(--ds-text-muted); font-size:var(--aadi-type-caption); }
.body, .reason { margin:12px 0 0; color:var(--ds-text); font-size:var(--aadi-type-body); line-height:1.6; white-space:pre-line; overflow-wrap:anywhere; }
.actions { display:flex; justify-content:space-between; gap:24px; margin-top:14px; }
.empty { color:var(--ds-text-muted); font-size:var(--aadi-type-body); }
</style>
