<script setup>
import { reactive, ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import UserAvatar from '@/Components/Account/UserAvatar.vue';
import FeedPhotoGallery from './FeedPhotoGallery.vue';
import FeedPostMenu from './FeedPostMenu.vue';

defineProps({ posts: Object, isOwner: Boolean, signedIn: Boolean });
const services = { spaces: 'Properties', haul: 'Vehicles', raketeer: 'Rakets & services' };
const busy = reactive({});
const errors = reactive({});
const replying = ref(null);
const replyForm = useForm({ body: '' });
const selected = ref(null);
const reportDialog = ref(null);
const deleteDialog = ref(null);
const reportForm = useForm({ reason: '' });
const deleteForm = useForm({});
const deleteError = ref('');

function like(post) {
    if (busy[post.id]) return;
    busy[post.id] = true;
    errors[post.id] = '';
    const options = { preserveScroll: true, onError: () => { errors[post.id] = 'Could not update your like. Please try again.'; }, onFinish: () => { busy[post.id] = false; } };
    if (post.liked) router.delete(`/wanted/${post.id}/like`, options);
    else router.put(`/wanted/${post.id}/like`, {}, options);
}
function setStatus(post, status) {
    if (busy[post.id]) return;
    busy[post.id] = true;
    errors[post.id] = '';
    router.patch(`/wanted/${post.id}`, { status }, {
        preserveScroll: true,
        onError: () => { errors[post.id] = 'Could not update this post. Please try again.'; },
        onFinish: () => { busy[post.id] = false; },
    });
}
function toggleReply(post) {
    replying.value = replying.value === post.id ? null : post.id;
    replyForm.reset();
    replyForm.clearErrors();
}
function reply(post) {
    replyForm.post(`/wanted/${post.id}/messages`, { preserveScroll: true });
}
function openReport(post) {
    selected.value = post;
    reportForm.reset();
    reportForm.clearErrors();
    reportDialog.value.showModal();
}
function report() {
    if (!selected.value || reportForm.processing) return;
    reportForm.post(`/wanted/${selected.value.id}/reports`, {
        preserveScroll: true,
        onSuccess: () => reportDialog.value.close(),
        onError: () => { if (!reportForm.errors.reason) reportForm.setError('reason', 'Could not report this post. Please try again.'); },
    });
}
function openDelete(post) {
    selected.value = post;
    deleteError.value = '';
    deleteForm.clearErrors();
    deleteDialog.value.showModal();
}
function remove() {
    if (!selected.value || deleteForm.processing) return;
    deleteForm.delete(`/wanted/${selected.value.id}`, {
        preserveScroll: true,
        onSuccess: () => deleteDialog.value.close(),
        onError: () => { deleteError.value = 'Could not delete this post. Please try again.'; },
    });
}
const date = value => new Date(value).toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' });
</script>

<template>
    <section class="profile-feed" aria-labelledby="profile-feed-title">
        <div class="feed-heading"><h2 id="profile-feed-title">Posts</h2><Link v-if="posts" href="/wanted">Open Feed</Link></div>
        <p v-if="!posts" class="feed-empty">{{ signedIn ? 'Complete your profile to see posts.' : 'Log in to see posts.' }} <Link v-if="!signedIn" href="/login">Log in</Link><Link v-else href="/profile">Complete profile</Link></p>
        <p v-else-if="!posts.data.length && posts.current_page > posts.last_page" class="feed-empty">No posts on this page. <Link :href="posts.first_page_url" preserve-scroll>Return to the first page</Link>.</p>
        <p v-else-if="!posts.data.length" class="feed-empty">{{ isOwner ? 'You have not posted anything yet.' : 'No posts yet.' }}</p>
        <div v-else class="feed-list">
            <article v-for="post in posts.data" :key="post.id" class="feed-post">
                <header class="feed-author">
                    <UserAvatar :user="post.author" />
                    <div><Link :href="`/providers/${post.author.id}`">{{ post.author.name }}</Link><time :datetime="post.createdAt">{{ date(post.createdAt) }}</time></div>
                    <FeedPostMenu :post="post" :busy="busy[post.id]" @status="setStatus(post, $event)" @delete="openDelete(post)" />
                </header>
                <div class="feed-meta"><span>{{ services[post.service] }}</span><span>{{ post.city }}</span><span v-if="post.status !== 'open'">{{ post.status === 'removed' ? 'Removed by admin' : 'Closed' }}</span></div>
                <h3>{{ post.title }}</h3>
                <p v-if="post.details" class="feed-details">{{ post.details }}</p>
                <FeedPhotoGallery v-if="post.photos.length" :photos="post.photos" :title="post.title" :service="post.service" class="feed-photos" />
                <dl v-if="post.neededOn || post.budget !== null">
                    <div v-if="post.neededOn"><dt>Needed on</dt><dd>{{ date(`${post.neededOn}T00:00:00`) }}</dd></div>
                    <div v-if="post.budget !== null"><dt>Budget</dt><dd>₱{{ Number(post.budget).toLocaleString() }}</dd></div>
                </dl>
                <div class="feed-actions">
                    <button v-if="post.status === 'open'" type="button" class="icon-action" :aria-label="`${post.liked ? 'Unlike' : 'Like'} post, ${post.likesCount} ${post.likesCount === 1 ? 'like' : 'likes'}`" :aria-pressed="post.liked" :title="post.liked ? 'Unlike post' : 'Like post'" :disabled="busy[post.id]" @click="like(post)">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 10v10H4a2 2 0 0 1-2-2v-6a2 2 0 0 1 2-2h3Zm0 10h10.2a2 2 0 0 0 2-1.6l1.2-6A2 2 0 0 0 18.4 10H15l.5-3.1a3 3 0 0 0-1.1-2.8L13 3 7 10Z"/></svg><span>{{ post.likesCount }}</span>
                    </button>
                    <span v-else class="feed-like-count">{{ post.likesCount }} {{ post.likesCount === 1 ? 'like' : 'likes' }}</span>
                    <template v-if="!post.mine && post.status === 'open'">
                        <button type="button" class="icon-action" aria-label="Reply privately" title="Reply privately" :aria-expanded="replying === post.id" @click="toggleReply(post)"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5 9 9 0 0 1-3.7-.8L4 20.5l1.3-4.1A8.5 8.5 0 1 1 21 11.5Z"/></svg></button>
                        <button type="button" class="icon-action danger" aria-label="Report post" title="Report post" aria-haspopup="dialog" @click="openReport(post)"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3.5v17m1-16h11l-2.5 4L18 12H7"/></svg></button>
                    </template>
                </div>
                <p v-if="errors[post.id]" class="feed-error" role="alert">{{ errors[post.id] }}</p>
                <form v-if="replying === post.id" class="feed-reply" @submit.prevent="reply(post)">
                    <label :for="`reply-${post.id}`">Reply privately</label>
                    <textarea :id="`reply-${post.id}`" v-model="replyForm.body" rows="3" maxlength="2000" placeholder="Say how you can help, your rate, and when you are free." required />
                    <p v-if="replyForm.errors.body" class="feed-error" role="alert">{{ replyForm.errors.body }}</p>
                    <button type="submit" class="feed-submit" :disabled="replyForm.processing">{{ replyForm.processing ? 'Sending…' : 'Send message' }}</button>
                </form>
            </article>
        </div>
        <nav v-if="posts && posts.last_page > 1" class="feed-pagination" aria-label="Profile post pages">
            <Link v-if="posts.prev_page_url" :href="posts.prev_page_url" preserve-scroll>Previous</Link>
            <span>Page {{ posts.current_page }} of {{ posts.last_page }}</span>
            <Link v-if="posts.next_page_url" :href="posts.next_page_url" preserve-scroll>Next</Link>
        </nav>
        <Teleport to="body">
            <dialog ref="deleteDialog" class="feed-dialog" aria-label="Delete post" @keydown.esc.stop.prevent="!deleteForm.processing && deleteDialog.close()" @cancel="deleteForm.processing && $event.preventDefault()">
                <div><h2>Delete this post?</h2><p>“{{ selected?.title }}” and its photos and likes will be permanently deleted. This cannot be undone.</p><p v-if="deleteError" class="feed-error" role="alert">{{ deleteError }}</p><div class="dialog-actions"><button type="button" :disabled="deleteForm.processing" autofocus @click="deleteDialog.close()">Cancel</button><button type="button" class="delete-submit" :disabled="deleteForm.processing" @click="remove">{{ deleteForm.processing ? 'Deleting…' : 'Delete post' }}</button></div></div>
            </dialog>
            <dialog ref="reportDialog" class="feed-dialog" aria-label="Report post" @keydown.esc.stop.prevent="!reportForm.processing && reportDialog.close()" @cancel="reportForm.processing && $event.preventDefault()">
                <form @submit.prevent="report"><h2>Report post</h2><p>Tell us what is wrong with “{{ selected?.title }}”. Reports are reviewed by administrators.</p><label for="profile-report-reason">What happened?</label><textarea id="profile-report-reason" v-model="reportForm.reason" rows="5" minlength="10" maxlength="500" required autofocus @input="reportForm.clearErrors('reason')" /><p>Please do not include sensitive information unless necessary.</p><p v-if="reportForm.errors.reason" class="feed-error" role="alert">{{ reportForm.errors.reason }}</p><div class="dialog-actions"><button type="button" :disabled="reportForm.processing" @click="reportDialog.close()">Cancel</button><button type="submit" class="feed-submit" :disabled="reportForm.processing">{{ reportForm.processing ? 'Submitting…' : 'Submit report' }}</button></div></form>
            </dialog>
        </Teleport>
    </section>
</template>

<style scoped>
.profile-feed { padding:40px 0 8px; }
.feed-heading { display:flex; align-items:center; justify-content:space-between; gap:16px; }
.feed-heading h2 { margin:0; }
.feed-heading a, .feed-empty a, .feed-pagination a { color:var(--teal); font-weight:700; font-size:var(--aadi-type-body); }
.feed-empty { margin:16px 0 0; padding:28px; border:1px dashed var(--ds-border, var(--line)); border-radius:16px; color:var(--muted); line-height:1.6; text-align:center; }
.feed-list { display:grid; gap:16px; margin-top:18px; }
.feed-post { min-width:0; padding:20px; border:1px solid var(--ds-border, var(--line)); border-radius:var(--ds-radius-xl, 16px); background:var(--ds-bg-surface, #fff); }
.feed-author { display:flex; align-items:center; gap:10px; margin-bottom:14px; }
.feed-author a { color:var(--ink); font-size:var(--aadi-type-body); font-weight:700; }
.feed-author time { display:block; color:var(--muted); font-size:var(--aadi-type-caption); }
.feed-meta { display:flex; flex-wrap:wrap; align-items:center; gap:8px 12px; color:var(--muted); font-size:var(--aadi-type-caption); }
.feed-meta span:first-child { padding:3px 10px; border-radius:999px; background:color-mix(in srgb, var(--teal) 14%, transparent); color:var(--teal); font-weight:700; }
.feed-post h3 { margin:10px 0 8px; font-size:var(--aadi-type-heading); line-height:1.35; overflow-wrap:anywhere; }
.feed-details { color:var(--ds-text-muted, #405c57); line-height:1.65; white-space:pre-line; overflow-wrap:anywhere; }
.feed-photos { margin:14px 0; overflow:hidden; border-radius:12px; }
.feed-post dl { display:flex; flex-wrap:wrap; gap:8px 28px; margin:14px 0; font-size:var(--aadi-type-body); }
.feed-post dt { color:var(--muted); font-size:var(--aadi-type-caption); }.feed-post dd { margin:2px 0 0; font-weight:700; }
.feed-actions { display:flex; align-items:center; gap:10px; margin-top:6px; padding-top:6px; border-top:1px solid var(--ds-border-subtle, var(--line)); }
.icon-action { display:inline-flex; align-items:center; justify-content:center; gap:5px; min-width:44px; min-height:44px; border:0; background:transparent; color:var(--teal); font-size:var(--aadi-type-body); font-weight:700; cursor:pointer; }
.icon-action svg { width:20px; height:20px; fill:none; stroke:currentColor; stroke-width:1.8; stroke-linecap:round; stroke-linejoin:round; }
.icon-action[aria-pressed=true] svg { fill:currentColor; }.icon-action.danger { color:#825139; }.icon-action:disabled { opacity:.6; }
.feed-like-count { color:var(--muted); font-size:var(--aadi-type-body); }
.feed-error { color:#b42318 !important; font-size:var(--aadi-type-body); }
.feed-reply { display:grid; gap:8px; margin-top:12px; }.feed-reply label,.feed-dialog label { font-weight:700; font-size:var(--aadi-type-body); }
.feed-reply textarea,.feed-dialog textarea { width:100%; padding:10px; border:1px solid #b8cfca; border-radius:8px; font:inherit; }
.feed-submit,.dialog-actions button { min-height:44px; padding:10px 16px; border:1px solid #cbdedb; border-radius:9px; background:#fff; color:#193e3b; font:inherit; font-weight:600; cursor:pointer; }
.feed-submit { justify-self:start; border-color:#137671; background:#137671; color:#fff; }
.feed-pagination { display:flex; justify-content:center; align-items:center; gap:16px; margin-top:20px; color:var(--muted); font-size:var(--aadi-type-body); }
.feed-dialog { width:min(440px, calc(100% - 32px)); max-height:calc(100dvh - 32px); padding:24px; border:1px solid #dce7e4; border-radius:14px; background:#fff; color:#193e3b; overflow:auto; }
.feed-dialog::backdrop { background:#102a2870; }.feed-dialog :is(form,div) { display:grid; gap:14px; }.feed-dialog h2,.feed-dialog p { margin:0; line-height:1.5; }.feed-dialog h2 { font-size:var(--aadi-type-heading); }
.feed-dialog .dialog-actions { display:flex; justify-content:flex-end; gap:8px; }.dialog-actions .delete-submit { border-color:#b42318; background:#b42318; color:#fff; }
.profile-feed :is(button,a,textarea):focus-visible,.feed-dialog :is(button,textarea):focus-visible { outline:2px solid #137671; outline-offset:2px; }
@media(max-width:480px) { .feed-post { padding:16px; }.feed-dialog { padding:20px; } }
</style>
