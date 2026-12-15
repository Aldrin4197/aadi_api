<script setup>
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import AdminPagination from '@/Components/Admin/AdminPagination.vue';

defineProps({ feedback: { type: Object, required: true } });
const dateText = value => new Date(value.replace(' ', 'T')).toLocaleString('en-PH', { dateStyle: 'medium', timeStyle: 'short' });
</script>

<template>
    <Head title="App feedback — Admin" />
    <AdminLayout themeable>
        <template #header><div><h1 class="page-title">App feedback</h1><p class="page-sub">Private ratings and feedback from Aadi members.</p></div></template>
        <div class="feedback-list">
            <article v-for="item in feedback.data" :key="item.id" class="feedback-item">
                <div class="feedback-heading">
                    <div><h2>{{ item.name }}</h2><p :aria-label="`${item.rating} out of 5 stars`" class="rating"><span aria-hidden="true">{{ '★'.repeat(item.rating) }}{{ '☆'.repeat(5 - item.rating) }}</span> <span>{{ item.rating }}/5</span></p></div>
                    <time :datetime="item.updated_at">Updated {{ dateText(item.updated_at) }}</time>
                </div>
                <p v-if="item.body" class="feedback-body">{{ item.body }}</p>
                <p v-else class="empty-comment">No written feedback.</p>
            </article>
            <p v-if="!feedback.data.length" class="empty">No app feedback yet.</p>
        </div>
        <AdminPagination :paginator="feedback" label="Feedback pages" />
    </AdminLayout>
</template>

<style scoped>
.feedback-list { display:grid; gap:12px; }
.feedback-item { padding:20px; border:1px solid var(--ds-border); border-radius:var(--ds-radius-lg); background:var(--ds-bg-surface); }
.feedback-heading { display:flex; justify-content:space-between; flex-wrap:wrap; gap:8px 20px; }
.feedback-heading h2 { margin:0; font-size:var(--aadi-type-body); font-weight:700; }
.feedback-heading time { color:var(--ds-text-muted); font-size:var(--aadi-type-caption); }
.rating { margin:6px 0 0; color:var(--ds-warn-text); font-size:var(--aadi-type-body); letter-spacing:1px; }
.rating span + span { color:var(--ds-text-muted); font-size:var(--aadi-type-caption); letter-spacing:0; }
.feedback-body { margin:14px 0 0; color:var(--ds-text); font-size:var(--aadi-type-body); line-height:1.6; white-space:pre-wrap; overflow-wrap:anywhere; }
.empty-comment,.empty { color:var(--ds-text-muted); font-size:var(--aadi-type-body); }
.empty-comment { margin:14px 0 0; }
.empty { padding:36px 20px; text-align:center; border:1px solid var(--ds-border); border-radius:12px; background:var(--ds-bg-surface); }
</style>
