<script setup>
import { computed, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import UserAvatar from '@/Components/Account/UserAvatar.vue';
import ListingImage from '@/Components/Marketplace/ListingImage.vue';
import ListingBadges from '@/Components/Marketplace/ListingBadges.vue';
import AdminListingPreview from './AdminListingPreview.vue';
import SortableTh from './SortableTh.vue';
import AdminFilters from './AdminFilters.vue';
import AdminPagination from './AdminPagination.vue';
import { useAdminTable } from '@/composables/useAdminTable';
import { useTableView } from '@/composables/useTableView';
import ViewToggle from './ViewToggle.vue';

const { wrap, view, setView, narrow, isCards } = useTableView();

const props = defineProps({
    listings: Object,
    service: { type: String, required: true },
    filters: { type: Object, default: () => ({}) },
    sort: String,
    dir: String,
    options: { type: Object, default: () => ({ statuses: [], types: [] }) },
    totals: { type: Object, default: () => ({}) },
});

const paths = { spaces: '/admin/listings', haul: '/admin/vehicles', raketeer: '/admin/services' };
const keys = ['q', 'status', 'type', 'minPrice', 'maxPrice', 'provider'];
const { state, visit, search, sortBy, reset } = useAdminTable(paths[props.service], {
    q: props.filters.q || '', status: props.filters.status || '', type: props.filters.type || '',
    minPrice: props.filters.minPrice ?? '', maxPrice: props.filters.maxPrice ?? '', provider: props.filters.provider || '',
    sort: props.sort, dir: props.dir,
});
const active = computed(() => keys.some(key => state[key] !== ''));
const label = value => String(value).replace(/([A-Z])/g, ' $1').replace(/^./, c => c.toUpperCase());
const live = new Set(['active', 'available']);

const selected = ref(null);
watch(() => props.listings, () => (selected.value = null));
function rowClick(event, item) { if (event.target.closest('a,button,input,select,textarea')) return; selected.value = item; }
const money = item => new Intl.NumberFormat('en-PH', { style: 'currency', currency: item.currency || 'PHP' }).format(item.price);
const dateText = value => new Date(value).toLocaleDateString('en-PH', { year: 'numeric', month: 'short', day: 'numeric' });
</script>

<template>
    <div class="listing-summary">
        <p class="table-hint">{{ (totals.live ?? 0).toLocaleString() }} live of {{ (totals.all ?? 0).toLocaleString() }} listings.</p>
        <details><summary>About counts</summary><p>Views are all-time marketplace detail views, excluding API counters. Saves are current.</p></details>
    </div>

    <AdminFilters :active="active" :summary="`${listings.total.toLocaleString()} ${listings.total === 1 ? 'listing' : 'listings'} found`" @reset="reset(keys)">
        <template #search><label class="grow">Search<input v-model="state.q" type="search" placeholder="Title, location, owner name or email" maxlength="150" @input="search" /></label></template>
        <label>Status
            <select v-model="state.status" @change="visit()"><option value="">Any status</option><option v-for="status in options.statuses" :key="status" :value="status">{{ label(status) }}</option></select>
        </label>
        <label>Type
            <select v-model="state.type" @change="visit()"><option value="">Any type</option><option v-for="type in options.types" :key="type" :value="type">{{ label(type) }}</option></select>
        </label>
        <label>Owner role
            <select v-model="state.provider" @change="visit()"><option value="">Any</option><option value="approved">Approved provider</option><option value="unapproved">Not approved</option></select>
        </label>
        <label class="narrow">Min price<input v-model="state.minPrice" type="number" min="0" inputmode="decimal" placeholder="₱0" @input="search" /></label>
        <label class="narrow">Max price<input v-model="state.maxPrice" type="number" min="0" inputmode="decimal" placeholder="Any" @input="search" /></label>
    </AdminFilters>

    <div v-if="!narrow" class="table-view-bar"><ViewToggle :model-value="view" @update:model-value="setView" /></div>
    <div ref="wrap" class="table-wrap responsive-cards listings-cards" :class="{ 'is-cards': isCards }">
        <p class="mobile-sort-label">Sort listings</p>
        <table>
            <thead>
                <tr>
                    <SortableTh column="title" :sort="state.sort" :dir="state.dir" @sort="sortBy($event)">Listing</SortableTh>
                    <SortableTh column="price" :sort="state.sort" :dir="state.dir" @sort="sortBy($event)">Price</SortableTh>
                    <SortableTh column="status" :sort="state.sort" :dir="state.dir" @sort="sortBy($event)">Status</SortableTh>
                    <SortableTh column="type" :sort="state.sort" :dir="state.dir" @sort="sortBy($event)">Type</SortableTh>
                    <SortableTh column="owner" :sort="state.sort" :dir="state.dir" @sort="sortBy($event)">Owner / provider</SortableTh>
                    <th scope="col">Views</th>
                    <th scope="col">Saves</th>
                    <SortableTh column="created" :sort="state.sort" :dir="state.dir" @sort="sortBy($event, 'desc')">Listed</SortableTh>
                    <th scope="col"><span class="sr-only">Preview</span></th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="item in listings.data" :key="item.id" @click="rowClick($event, item)">
                    <td class="card-primary">
                        <div class="table-listing">
                            <button type="button" class="table-photo" :aria-label="`Preview photos for ${item.title}`" aria-haspopup="dialog" @click="selected = item"><ListingImage :src="item.photos?.[0]" :alt="item.title" :service="item.service" :type="item.type" /></button>
                            <span class="listing-mobile-avatar" :title="`Provider: ${item.adminOwner.name}`"><UserAvatar :user="{ name: item.adminOwner.name, avatar_url: item.ownerAvatarUrl }" /><span class="sr-only">Provider: {{ item.adminOwner.name }}</span></span>
                            <div>
                                <button type="button" class="table-title" :title="item.title" aria-haspopup="dialog" @click="selected = item">{{ item.title }}</button>
                                <small>{{ item.location.city || item.location.address || 'Location not provided' }}</small>
                            </div>
                            <button type="button" class="listing-mobile-more" :aria-label="`More details for ${item.title}`" aria-haspopup="dialog" @click="selected = item"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="5" cy="12" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="19" cy="12" r="1.5"/></svg></button>
                        </div>
                    </td>
                    <td class="table-price"><span class="mobile-cell-label">Price</span>{{ money(item) }}<small>/ {{ item.priceUnit }}</small><div class="listing-mobile-badges"><span class="table-status" :class="{ 'is-active': live.has(item.sourceStatus) }">{{ item.sourceStatus }}</span><ListingBadges :badges="item.badges" /></div></td>
                    <td class="mobile-detail"><span class="mobile-cell-label">Status</span><span class="table-status" :class="{ 'is-active': live.has(item.sourceStatus) }">{{ item.sourceStatus }}</span></td>
                    <td class="cap mobile-detail"><span class="mobile-cell-label">Type</span>{{ label(item.type) }}</td>
                    <td class="mobile-detail"><span class="mobile-cell-label">Owner / provider</span>
                        <Link v-if="item.adminOwner.id" :href="`/admin/users/${item.adminOwner.id}/listings?service=${item.service}`">{{ item.adminOwner.name }}</Link><span v-else>{{ item.adminOwner.name }}</span>
                        <small v-if="item.adminOwner.email">{{ item.adminOwner.email }}</small>
                        <small :class="item.providerApproved ? 'ok' : 'warn'">{{ item.providerApproved ? 'Approved provider' : 'Role not approved' }}</small>
                    </td>
                    <td class="table-count mobile-detail"><span class="mobile-cell-label">Views</span><span v-if="item.viewsCount == null" aria-label="View count unavailable" title="View count unavailable">—</span><template v-else>{{ item.viewsCount.toLocaleString() }}</template></td>
                    <td class="table-count mobile-detail"><span class="mobile-cell-label">Saves</span><span v-if="item.savesCount == null" aria-label="Save count unavailable" title="Save count unavailable">—</span><template v-else>{{ item.savesCount.toLocaleString() }}</template></td>
                    <td class="nowrap mobile-detail"><span class="mobile-cell-label">Listed</span>{{ dateText(item.createdAt) }}</td>
                    <td class="card-action mobile-detail"><button type="button" class="btn btn-sm btn-quiet" :aria-label="`Inspect ${item.title}`" aria-haspopup="dialog" @click="selected = item">Inspect ↗</button></td>
                </tr>
                <tr v-if="!listings.data.length" class="listing-empty"><td colspan="9" class="table-empty">No listings match these filters.</td></tr>
            </tbody>
        </table>
    </div>
    <AdminPagination :paginator="listings" label="Listing pages" />
    <AdminListingPreview v-if="selected" :item="selected" :owner="selected.adminOwner" @close="selected = null" />
</template>

<style scoped>
.table-wrap tbody tr { cursor:pointer; }
.listing-summary { margin-bottom:var(--ds-space-4); color:var(--ds-text-muted); font-size:var(--ds-text-base); }
.listing-summary .table-hint { display:inline; margin:0; }
.listing-summary details { display:inline; margin-left:var(--ds-space-2); }
.listing-summary summary { display:inline; color:var(--ds-accent); text-decoration:underline; cursor:pointer; }
.listing-summary details p { margin:var(--ds-space-1) 0 0; }
.table-listing { display:flex; align-items:center; gap:12px; min-width:260px; max-width:420px; }
.table-photo { background:var(--ds-bg-subtle); color:var(--ds-text); border-color:transparent; width:72px; height:58px; flex-shrink:0; border-radius:var(--ds-radius-md); overflow:hidden; }
.table-title { background:transparent; border-color:transparent; font-weight:500; text-align:left; line-height:1.5; color:var(--ds-accent); overflow-wrap:anywhere; }
.table-wrap small.ok { color:var(--ds-good); font-weight:500; }
.table-wrap small.warn { color:var(--ds-warn-text); font-weight:500; }
.cap { text-transform:capitalize; }
.nowrap { white-space:nowrap; color:var(--ds-text-muted); }
.table-price { white-space:nowrap; font-variant-numeric:tabular-nums; }
.table-count { font-variant-numeric:tabular-nums; }
.table-status { color:var(--ds-text); display:inline-block; background:var(--ds-bg-subtle); padding:5px 8px; border-radius:var(--ds-radius-sm); text-transform:capitalize; font-size:var(--aadi-type-caption); }
.table-status.is-active { background:var(--ds-good-bg); color:var(--ds-good); }
.table-empty { text-align:center; padding:44px var(--ds-space-4) !important; color:var(--ds-text-muted); }
.table-wrap :is(a, button):focus-visible { outline:2px solid var(--ds-focus); outline-offset:3px; }
.listing-mobile-avatar, .listing-mobile-more, .listing-mobile-badges { display:none; }
.listings-cards.is-cards tbody { grid-template-columns:repeat(auto-fit, minmax(min(100%, 20rem), 1fr)); }
.listings-cards.is-cards td.mobile-detail { display:none; }
.listings-cards.is-cards td.card-primary { padding:0; border:0; }
.listings-cards.is-cards td.table-price { grid-column:1 / -1; display:flex; flex-wrap:wrap; align-items:baseline; gap:var(--ds-space-1); padding-left:calc(28px + var(--ds-space-3)); color:var(--ds-text-strong); font-weight:600; }
.listings-cards.is-cards .table-price .mobile-cell-label { display:none; }
.listings-cards.is-cards .table-price small { display:inline; margin:0; font-weight:400; }
.is-cards .table-listing { flex-wrap:wrap; max-width:none; min-width:0; gap:var(--ds-space-3); align-items:center; }
.is-cards .table-listing > div { min-width:0; flex:1; }
.is-cards .table-title { display:block; max-width:100%; padding:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.is-cards .table-photo { display:block; flex:1 0 100%; width:100%; height:auto; aspect-ratio:16 / 9; padding:0; }
.is-cards .table-photo :deep(img), .is-cards .table-photo :deep(svg) { display:block; width:100%; height:100%; object-fit:cover; }
.is-cards .listing-mobile-avatar { display:inline-flex; flex:none; }
.is-cards .listing-mobile-avatar :deep(.user-avatar) { width:28px; height:28px; font-size:var(--aadi-type-caption); }
.is-cards .listing-mobile-more { display:grid; place-items:center; flex:none; width:var(--ds-control-h-lg); height:var(--ds-control-h-lg); margin:calc(-1 * var(--ds-space-2)); border:0; border-radius:var(--ds-radius-md); color:var(--ds-text); background:transparent; cursor:pointer; }
.is-cards .listing-mobile-more:hover { background:var(--ds-bg-subtle); }
.is-cards .listing-mobile-more svg { width:20px; height:20px; fill:currentColor; }
.is-cards .listing-mobile-badges { display:flex; flex-basis:100%; align-items:center; flex-wrap:wrap; gap:var(--ds-space-2); margin-top:var(--ds-space-1); }
</style>
