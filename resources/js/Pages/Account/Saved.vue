<script setup>
import ListingCard from '@/Components/Marketplace/ListingCard.vue';
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AccountLayout from '@/Layouts/AccountLayout.vue';
import AccountPageHeader from '@/Components/Account/AccountPageHeader.vue';
import AccountEmptyState from '@/Components/Account/AccountEmptyState.vue';
import ListingPreviewModal from '@/Components/Marketplace/ListingPreviewModal.vue';
import { accountIcons } from '@/Components/Account/accountLinks.mjs';
defineProps({ results: Object });
const selected = ref(null);
const form = useForm({});
function remove(item) {
    form.delete(`/offers/${item.service}/${item.id}/save`, { preserveScroll: true, onSuccess: () => { selected.value = null; } });
}
</script>
<template>
    <AccountLayout>
        <Head title="Saved listings" />
        <main class="account-page saved-page">
            <AccountPageHeader title="Saved listings" description="Your favorite places, vehicles and local services, ready when you are." />
            <AccountEmptyState
                v-if="!results.data.length"
                :icon="accountIcons.saved"
                title="Your next find belongs here"
                description="Save listings while you explore, then come back to compare your options."
                action-href="/explore"
                action-label="Explore nearby"
            />
            <div v-if="results.data.length" class="saved-toolbar">
                <p class="saved-count">{{ results.total }} saved listings</p>
            </div>
            <ul v-if="results.data.length" class="saved-list" aria-label="Saved listings">
                <li v-for="item in results.data" :key="`${item.service}-${item.id}`">
                    <template v-if="!item.unavailable">
                        <ListingCard :listing="item" @open="selected = $event" />
                    </template>
                    <div v-else class="saved-card"><div class="saved-unavailable"><h2>Listing unavailable</h2><p>This listing is no longer publicly available.</p></div><button type="button" class="saved-remove" :disabled="form.processing" @click="remove(item)">Remove from saved</button></div>
                </li>
            </ul>
            <nav v-if="results.last_page > 1" class="account-pagination" aria-label="Saved listing pages"><Link v-if="results.prev_page_url" :href="results.prev_page_url">Previous</Link><span>Page {{ results.current_page }} of {{ results.last_page }}</span><Link v-if="results.next_page_url" :href="results.next_page_url">Next</Link></nav>
        </main>
        <ListingPreviewModal v-if="selected" :item="selected" @close="selected = null">
            <template #actions>
                <button type="button" class="saved-remove" :disabled="form.processing" @click="remove(selected)">{{ form.processing ? 'Removing…' : 'Remove from saved' }}</button>
                <p v-if="form.errors.save" role="alert">{{ form.errors.save }}</p>
            </template>
        </ListingPreviewModal>
    </AccountLayout>
</template>
<style scoped>
.saved-toolbar{margin:0 0 12px}
.saved-count{margin:0;color:var(--muted);font-size:var(--aadi-text-small);font-variant-numeric:tabular-nums}
.saved-list{list-style:none;display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,300px),1fr));gap:12px;margin:0;padding:0}
.saved-card{display:grid;grid-template-columns:minmax(0,1fr);align-content:start;gap:10px;border:1px solid var(--line);border-radius:10px;padding:12px;background:var(--ds-bg-surface,#fff);min-width:0}
.saved-unavailable h2{font-size:var(--aadi-text-body);line-height:1.35;font-weight:700;margin:0 0 4px;overflow-wrap:anywhere}
.saved-remove{align-self:flex-start;background:none;border:0;color:var(--muted);font:inherit;font-size:var(--aadi-text-small);text-decoration:underline;text-underline-offset:3px;min-height:44px;padding:0 8px;cursor:pointer}
.saved-remove:disabled{opacity:.5;cursor:wait}
.saved-unavailable{align-self:center;padding:4px}
.saved-page :is(button,a):focus-visible{outline:2px solid var(--teal);outline-offset:3px}
@media(max-width:700px){
    .saved-list{grid-template-columns:minmax(0,1fr)}
    .saved-remove{min-height:38px}
}
</style>
