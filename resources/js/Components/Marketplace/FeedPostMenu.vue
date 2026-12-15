<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import { showToast } from '@/Components/toast.mjs';

const props = defineProps({ post: { type: Object, required: true }, busy: Boolean });
const emit = defineEmits(['status', 'delete']);
const menu = ref(null);

function close(restoreFocus = false) {
    if (!menu.value) return;
    menu.value.open = false;
    if (restoreFocus) menu.value.querySelector('summary')?.focus();
}
function closeOutside(event) {
    if (menu.value?.open && !menu.value.contains(event.target)) close();
}
function action(name, value) {
    close(true);
    emit(name, value);
}
async function copyLink() {
    close(true);
    try {
        await navigator.clipboard.writeText(new URL(`/wanted?post=${encodeURIComponent(props.post.id)}`, window.location.origin).href);
        showToast('Post link copied.');
    } catch {
        showToast('Could not copy the post link. Check your browser clipboard permissions and try again.', 'error');
    }
}
onMounted(() => document.addEventListener('pointerdown', closeOutside));
onBeforeUnmount(() => document.removeEventListener('pointerdown', closeOutside));
</script>

<template>
    <details ref="menu" class="post-menu" name="feed-post-options" @keydown.esc.stop.prevent="close(true)" @focusout="event => { if (!event.currentTarget.contains(event.relatedTarget)) close(); }">
        <summary :aria-label="`More options for ${post.title}`" title="More post options">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="5" cy="12" r="1.7"/><circle cx="12" cy="12" r="1.7"/><circle cx="19" cy="12" r="1.7"/></svg>
        </summary>
        <div class="post-menu-options">
            <button type="button" @click="copyLink">Copy link</button>
            <Link :href="`/wanted?similar=${encodeURIComponent(post.id)}`" @click="close()">Find similar</Link>
            <template v-if="post.mine">
                <button v-if="post.status !== 'removed'" type="button" :disabled="busy" @click="action('status', post.status === 'open' ? 'closed' : 'open')">{{ post.status === 'open' ? 'Close post' : 'Reopen post' }}</button>
                <button type="button" class="post-menu-danger" aria-haspopup="dialog" @click="action('delete')">Delete post</button>
            </template>
        </div>
    </details>
</template>

<style scoped>
.post-menu { position:relative; flex:none; margin-left:auto; align-self:flex-start; }
.post-menu summary { display:grid; place-items:center; width:44px; height:44px; border-radius:50%; color:#405c57; cursor:pointer; list-style:none; }
.post-menu summary::-webkit-details-marker { display:none; }
.post-menu summary svg { width:20px; height:20px; fill:currentColor; }
.post-menu[open] summary { background:#eff5f1; }
.post-menu-options { position:absolute; z-index:20; top:calc(100% + 4px); right:0; width:210px; padding:6px; border:1px solid #dce7e4; border-radius:10px; background:#fff; box-shadow:0 12px 30px #193e3b20; }
.post-menu-options :is(button,a) { display:flex; align-items:center; width:100%; min-height:44px; padding:10px 12px; border:0; border-radius:6px; background:transparent; color:#193e3b; font:inherit; font-size:var(--aadi-type-body); font-weight:600; text-align:left; text-decoration:none; cursor:pointer; }
.post-menu-options .post-menu-danger { color:#a12828; }
.post-menu-options button:disabled { opacity:.6; cursor:wait; }
.post-menu :is(summary,button,a):focus-visible { outline:2px solid #137671; outline-offset:2px; }
@media (hover:hover) and (pointer:fine) { .post-menu summary:hover, .post-menu-options :is(button,a):hover { background:#eff5f1; } }
</style>
