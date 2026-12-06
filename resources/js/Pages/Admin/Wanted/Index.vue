<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import AdminPagination from '@/Components/Admin/AdminPagination.vue';

defineProps({ reports: { type: Object, required: true }, status: { type: String, required: true } });
const tabs = [['pending', 'Pending'], ['removed', 'Removed'], ['dismissed', 'Dismissed'], ['all', 'All']];
const dateText = value => new Date(value).toLocaleString('en-PH', { dateStyle: 'medium', timeStyle: 'short' });
function review(report, action) {
    const prompt = action === 'remove' ? 'Remove this post from the Feed?' : 'Dismiss this report?';
    if (confirm(prompt)) router.patch(`/admin/wanted/${report.id}`, { action }, { preserveScroll: true });
}
</script>

<template>
    <Head title="Feed posts - Admin" />
    <AdminLayout>
        <template #header><div><h1 class="page-title">Feed posts</h1><p class="page-sub">Review reported requests and remove anything that breaks the rules.</p></div></template>
        <nav class="tabs" aria-label="Report status">
            <Link v-for="[key, label] in tabs" :key="key" :href="`/admin/wanted?status=${key}`" :aria-current="status === key ? 'page' : undefined">{{ label }}</Link>
        </nav>
        <div class="list">
            <article v-for="report in reports.data" :key="report.id" class="item">
                <div class="head">
                    <h2>{{ report.post.title }}</h2>
                    <span class="badge" :data-status="report.status">{{ report.status }}</span>
                </div>
                <p class="meta">{{ report.post.city }} · posted by {{ report.post.author }} · post is {{ report.post.status }}</p>
                <p v-if="report.post.details" class="body">{{ report.post.details }}</p>
                <p class="reason"><strong>{{ report.reporter }}</strong> reported it on {{ dateText(report.createdAt) }}: {{ report.reason }}</p>
                <div v-if="report.status === 'pending'" class="actions">
                    <button type="button" class="danger" @click="review(report, 'remove')">Remove post</button>
                    <button type="button" @click="review(report, 'dismiss')">Dismiss</button>
                </div>
            </article>
            <p v-if="!reports.data.length" class="empty">No reports in this view.</p>
        </div>
        <AdminPagination :paginator="reports" label="Report pages" />
    </AdminLayout>
</template>

<style scoped>
.page-title { margin:0; font-size:24px; font-weight:700; }
.page-sub { margin:2px 0 0; color:#637b76; font-size:13px; }
.tabs { display:flex; flex-wrap:wrap; gap:6px; margin-bottom:16px; }
.tabs a { padding:6px 14px; border:1px solid #dce7e4; border-radius:999px; font-size:13px; font-weight:600; }
.tabs a[aria-current=page] { background:#0f5c52; border-color:#0f5c52; color:#fff; }
.list { display:grid; gap:12px; }
.item { padding:20px; border:1px solid #dce7e4; border-radius:12px; background:#fff; }
.head { display:flex; justify-content:space-between; gap:12px; }
.head h2 { margin:0; font-size:16px; font-weight:700; overflow-wrap:anywhere; }
.badge { align-self:flex-start; padding:2px 10px; border-radius:6px; background:#eee; font-size:12px; font-weight:700; text-transform:capitalize; }
.badge[data-status=pending] { background:#fdf0d8; color:#9a5910; }
.badge[data-status=removed] { background:#fbe3e0; color:#b42318; }
.meta { margin:6px 0 0; color:#637b76; font-size:12px; }
.body, .reason { margin:12px 0 0; color:#294a44; font-size:14px; line-height:1.6; white-space:pre-line; overflow-wrap:anywhere; }
.actions { display:flex; gap:10px; margin-top:14px; }
.actions button { min-height:36px; padding:0 16px; border:1px solid #dce7e4; border-radius:8px; background:#fff; font-size:13px; font-weight:700; cursor:pointer; }
.actions .danger { background:#b42318; border-color:#b42318; color:#fff; }
.empty { color:#637b76; font-size:13px; }
</style>
