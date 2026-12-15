<script setup>
import { Link } from '@inertiajs/vue3';
import ListingGallery from './ListingGallery.vue';

defineProps({ items: { type: Object, required: true } });
const labels = { spaces: 'Property', haul: 'Vehicle', raketeer: 'Raket or service' };
</script>

<template>
    <section aria-labelledby="archive-title">
        <h1 id="archive-title">Archived portfolio items</h1>
        <p class="archive-intro">Only you can see these older items. They are not listings and cannot be edited here. Create a listing to add it to your public portfolio.</p>
        <p v-if="!items.data.length && items.current_page > items.last_page" class="archive-empty">No items on this page. <Link :href="items.first_page_url">Return to the first page</Link>.</p>
        <p v-else-if="!items.data.length" class="archive-empty">You have no archived portfolio items.</p>
        <div v-else class="archive-grid">
            <article v-for="item in items.data" :key="item.id" class="archive-item">
                <ListingGallery :photos="item.photos" :title="item.title" :service="item.service" :featured="false" />
                <div class="archive-item-content">
                    <p class="archive-meta">{{ labels[item.service] }} · {{ item.availability === 'available' ? 'Previously marked available' : 'Previously marked unavailable' }}</p>
                    <h2>{{ item.title }}</h2>
                    <p v-if="item.description" class="archive-description">{{ item.description }}</p>
                </div>
            </article>
        </div>
        <nav v-if="items.last_page > 1" class="archive-pagination" aria-label="Archived portfolio pages">
            <Link v-if="items.prev_page_url" :href="items.prev_page_url">Previous</Link>
            <span>Page {{ items.current_page }} of {{ items.last_page }}</span>
            <Link v-if="items.next_page_url" :href="items.next_page_url">Next</Link>
        </nav>
    </section>
</template>

<style scoped>
.archive-intro,.archive-empty { max-width:65ch; color:var(--muted); line-height:1.6; }
.archive-empty a,.archive-pagination a { color:var(--teal); font-weight:700; text-decoration:underline; }
.archive-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:20px; margin-top:24px; }
.archive-item { min-width:0; overflow:hidden; border:1px solid var(--line); border-radius:14px; background:#fff; }
.archive-item :deep(.listing-gallery) { padding:12px 12px 0; }
.archive-item :deep(.gallery-thumbnails) { margin-bottom:0; }
.archive-item-content { padding:16px; }
.archive-item h2 { margin:4px 0 8px; font-size:var(--aadi-type-body); overflow-wrap:anywhere; }
.archive-meta { margin:0; color:var(--teal); font-size:var(--aadi-type-caption); font-weight:700; }
.archive-description { color:var(--muted); line-height:1.6; white-space:pre-line; overflow-wrap:anywhere; }
.archive-pagination { display:flex; justify-content:center; align-items:center; gap:18px; margin-top:24px; font-size:var(--aadi-type-body); }
@media(max-width:600px) { .archive-grid { grid-template-columns:minmax(0,1fr); } }
</style>
