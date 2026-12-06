<script setup>
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import AdminPagination from '@/Components/Admin/AdminPagination.vue';

defineProps({ feedback: { type: Object, required: true } });
const dateText = value => new Date(value.replace(' ', 'T')).toLocaleString('en-PH', { dateStyle: 'medium', timeStyle: 'short' });
</script>

<template>
    <Head title="App feedback — Admin" />
    <AdminLayout>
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
.page-title { margin:0; font-size:24px; font-weight:700; }
.page-sub { margin:2px 0 0; color:#637b76; font-size:13px; }
.feedback-list { display:grid; gap:12px; }
.feedback-item { padding:20px; border:1px solid #dce7e4; border-radius:12px; background:#fff; }
.feedback-heading { display:flex; justify-content:space-between; flex-wrap:wrap; gap:8px 20px; }
.feedback-heading h2 { margin:0; font-size:15px; font-weight:700; }
.feedback-heading time { color:#637b76; font-size:12px; }
.rating { margin:6px 0 0; color:#9a5910; font-size:16px; letter-spacing:1px; }
.rating span + span { color:#586e6c; font-size:12px; letter-spacing:0; }
.feedback-body { margin:14px 0 0; color:#294a44; font-size:14px; line-height:1.6; white-space:pre-wrap; overflow-wrap:anywhere; }
.empty-comment,.empty { color:#637b76; font-size:13px; }
.empty-comment { margin:14px 0 0; }
.empty { padding:36px 20px; text-align:center; border:1px solid #dce7e4; border-radius:12px; background:#fff; }
</style>
