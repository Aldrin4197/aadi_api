<script setup>
import { nextTick, ref } from 'vue';
import ListingGallery from './ListingGallery.vue';

defineProps({ photos: { type: Array, required: true }, title: { type: String, default: '' }, service: String });

const dialog = ref(null);
const viewing = ref(false);
const selected = ref(0);
const failed = ref({});

async function open(index) {
    selected.value = index;
    viewing.value = true;
    await nextTick();
    dialog.value.showModal();
}
</script>

<template>
    <section v-if="photos.length" class="feed-photos" :aria-label="`Photos for ${title || 'this post'}`">
        <div class="feed-photo-grid" :class="`photo-count-${photos.length}`">
            <button v-for="(photo, index) in photos" :key="photo" type="button" class="feed-photo" :aria-label="`View photo ${index + 1} of ${photos.length}`" aria-haspopup="dialog" @click="open(index)">
                <img v-if="!failed[photo]" :src="photo" alt="" loading="lazy" decoding="async" @error="failed[photo] = true" />
                <span v-else>Photo unavailable</span>
            </button>
        </div>
        <Teleport to="body">
            <dialog ref="dialog" class="feed-photo-dialog" :aria-label="`Photos for ${title || 'this post'}`" @keydown.esc.stop.prevent="dialog.close()" @close="viewing = false">
                <header>
                    <span>{{ title || 'Post photos' }}</span>
                    <button type="button" aria-label="Close photos" autofocus @click="dialog.close()">×</button>
                </header>
                <ListingGallery v-if="viewing" :photos="photos" :title="title || 'Post'" :service="service" :featured="false" :initial-index="selected" />
            </dialog>
        </Teleport>
    </section>
</template>

<style scoped>
.feed-photo-grid { display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:2px; overflow:hidden; background:#fff; aspect-ratio:1.35; }
.feed-photo-grid.photo-count-1 { grid-template-columns:1fr; }
.feed-photo-grid.photo-count-3 { grid-template-rows:2fr 1fr; }
.photo-count-3 .feed-photo:first-child { grid-column:1 / -1; }
.feed-photo { display:block; min-width:0; min-height:0; padding:0; overflow:hidden; border:0; background:#e9f1ee; color:#405c57; cursor:pointer; }
.feed-photo img { display:block; width:100%; height:100%; object-fit:cover; }
.photo-count-1 img { object-fit:cover; }
.feed-photo:focus-visible { outline:3px solid #137671; outline-offset:-3px; }
.feed-photo-dialog { width:min(900px, calc(100% - 32px)); max-height:calc(100dvh - 32px); padding:0; overflow:auto; border:1px solid #dce7e4; border-radius:14px; background:#fff; color:#193e3b; box-shadow:0 24px 64px #193e3b30; }
.feed-photo-dialog::backdrop { background:#102a28b3; }
.feed-photo-dialog header { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:6px 12px 6px 20px; font-size:var(--aadi-type-body); font-weight:700; overflow-wrap:anywhere; }
.feed-photo-dialog header button { flex:none; width:44px; height:44px; border:0; border-radius:8px; background:transparent; color:inherit; font-size:var(--aadi-type-heading); cursor:pointer; }
.feed-photo-dialog :deep(.listing-gallery) { padding:0 16px 16px; }
.feed-photo-dialog :deep(.gallery-stage) { max-height:calc(100dvh - 200px); }
.feed-photo-dialog :deep(.gallery-thumbnails) { margin-bottom:0; }
.feed-photo-dialog button:focus-visible { outline:2px solid #137671; outline-offset:-2px; }
@media (max-width:640px) {
    .feed-photo-grid { aspect-ratio:1; }
    .feed-photo-dialog { width:calc(100% - 24px); max-height:calc(100dvh - 24px); }
    .feed-photo-dialog :deep(.listing-gallery) { padding:0 12px 12px; }
}
</style>
