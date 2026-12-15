<script setup>
import AccountPageHeader from '@/Components/Account/AccountPageHeader.vue';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import Layout from '@/Layouts/ProviderLayout.vue';
import DiscoveryMap from '@/Components/Marketplace/DiscoveryMap.vue';
import ListingCard from '@/Components/Marketplace/ListingCard.vue';
import ListingForm from '@/Components/Marketplace/ListingForm.vue';
const props = defineProps({ listings: Array, statuses: Object, listingTypes: Object, rentalPeriods: Object, initialEdit: Object });
const services = { spaces: { label: 'Properties', role: 'Landlord', singular: 'property' }, haul: { label: 'Vehicles', role: 'Vehicle owner', singular: 'vehicle' }, raketeer: { label: 'Services & rakets', role: 'Freelance service provider', singular: 'service' } };
const active = ref(props.initialEdit?.listing.service || Object.keys(services).find(key => props.statuses[key] === 'approved') || props.listings[0]?.service || 'spaces');
const query = ref(''), status = ref('all'), sort = ref('newest'), mapVisible = ref(true), mobileView = ref('list'), selected = ref(null);
const deleting = ref(null), busy = ref(false), dialog = ref(null), deleteError = ref('');
const availabilityBusy = ref(null), availabilityError = ref('');
const providerList = ref(null);
const editing = ref(props.initialEdit || null), editDialog = ref(null), editor = ref(null);
let previousOverflow, editOpener;
function openEditor(item, event) { editOpener = event.currentTarget; editing.value = { listing: item, approved: currentStatus.value === 'approved' }; }
function closeEditor() {
  const directEdit = window.location.pathname === `/my-listings/${editing.value.listing.service}/${editing.value.listing.id}/edit`;
  editDialog.value?.close();
  editing.value = null;
  if (directEdit) router.get('/my-listings', {}, { preserveScroll:true });
  else nextTick(() => { if (editOpener?.isConnected) editOpener.focus(); });
}
watch(editing, async item => {
  if (item) {
    previousOverflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    await nextTick();
    editDialog.value?.showModal();
  } else if (previousOverflow !== undefined) {
    document.body.style.overflow = previousOverflow;
    previousOverflow = undefined;
  }
}, { immediate:true });
const serviceListings = computed(() => props.listings.filter(item => item.service === active.value));
const filtered = computed(() => serviceListings.value.filter(item => (status.value === 'all' || item.status === status.value) && `${item.title} ${item.location.address || ''} ${item.location.city || ''}`.toLowerCase().includes(query.value.trim().toLowerCase())).sort((a,b) => sort.value === 'price' ? a.price-b.price : sort.value === 'title' ? a.title.localeCompare(b.title) : new Date(b.createdAt)-new Date(a.createdAt)));
const mappable = computed(() => filtered.value.filter(item => item.location.lat != null && item.location.lng != null));
const center = computed(() => { const item = mappable.value.find(item => item.id === selected.value) || mappable.value[0]; return item ? [item.location.lat,item.location.lng] : [12.0,124.75]; });
const currentStatus = computed(() => props.statuses[active.value] || 'none');
const statusLabel = value => ({active:'Published',draft:'Draft',reserved:active.value==='haul'?'Maintenance':active.value==='raketeer'?'Busy':'Reserved',rented:'Rented',archived:'Archived'}[value] || value);
function changeService(key) { active.value=key; status.value='all'; selected.value=null; query.value=''; }
function select(id) { selected.value=id; nextTick(() => document.getElementById('offer-'+id)?.scrollIntoView({block:'nearest',behavior:'instant'})); }
watch(filtered, items => { if (!items.some(item => item.id===selected.value)) selected.value=null; });
watch(deleting, async item => { await nextTick(); if(item) dialog.value?.showModal(); else dialog.value?.close(); });
function remove() { busy.value=true; deleteError.value=''; router.delete(`/my-listings/${deleting.value.service}/${deleting.value.id}`, {preserveScroll:true,onSuccess:()=>deleting.value=null,onError:()=>deleteError.value='The listing could not be deleted. Please try again.',onFinish:()=>busy.value=false}); }
function setAvailability(item) {
  availabilityBusy.value = `${item.service}:${item.id}`;
  availabilityError.value = '';
  router.patch(`/my-listings/${item.service}/${item.id}/availability`, { paused: !item.availabilityPaused }, {
    preserveScroll: true,
    onError: () => { availabilityError.value = 'Availability could not be updated. Please try again.'; },
    onFinish: () => { availabilityBusy.value = null; },
  });
}
function closeListingMenu(event, restoreFocus = false) {
  const menu = event.currentTarget;
  menu.open = false;
  if (restoreFocus) menu.querySelector('summary')?.focus();
}
function closeListingMenusOutside(event) {
  providerList.value?.querySelectorAll('.listing-more[open]').forEach(menu => {
    if (!menu.contains(event.target)) menu.open = false;
  });
}
onMounted(() => document.addEventListener('pointerdown', closeListingMenusOutside));
onBeforeUnmount(() => { document.removeEventListener('pointerdown', closeListingMenusOutside); if (previousOverflow !== undefined) document.body.style.overflow = previousOverflow; });
</script>

<template>
  <Layout><Head title="My listings · Provider workspace" />
    <main id="provider-main" class="workspace-main">
      <AccountPageHeader title="My listings"><Link v-if="currentStatus==='approved'" :href="`/my-listings/${active}/new`" class="button primary">+ Add {{ services[active].singular }}</Link><Link v-else :href="`/provider-applications/${active}`" class="button primary">{{ currentStatus==='pending'?'View application':'Apply for this role' }}</Link></AccountPageHeader>
      <div class="workspace-services workspace-tabs" aria-label="Listing category"><button v-for="(service,key) in services" :key="key" :aria-pressed="active===key" :class="{active:active===key}" @click="changeService(key)">{{ service.label }}<span>{{ listings.filter(item=>item.service===key).length }}</span></button><Link href="/become-provider" class="roles-link">Manage provider roles ↗</Link></div>
      <div v-if="currentStatus!=='approved'" class="role-notice"><strong>{{ currentStatus==='pending'?'Your application is under review.':currentStatus==='rejected'?'Your application needs an update.':`Become a ${services[active].role.toLowerCase()}.` }}</strong><span>{{ currentStatus==='pending'?'You can keep exploring Aadi while we review this role.':'Apply for this role to create and manage these listings. Your existing provider roles stay active.' }}</span><Link :href="`/provider-applications/${active}`">{{ currentStatus==='pending'?'Check status':'Complete application' }} →</Link></div>
      <p class="muted"><strong>{{ serviceListings.filter(item => item.status === 'active').length }}</strong> published · <strong>{{ serviceListings.filter(item => item.status === 'draft').length }}</strong> drafts · <strong>{{ serviceListings.filter(item => item.status !== 'active' && item.status !== 'draft').length }}</strong> other statuses</p>
      <form class="workspace-filters" @submit.prevent><label class="listing-search">Search your listings<input v-model="query" type="search" placeholder="Title, address, or city" /></label><label>Status<select v-model="status"><option value="all">All statuses</option><option v-for="value in [...new Set(serviceListings.map(item=>item.status))]" :key="value" :value="value">{{ statusLabel(value) }}</option></select></label><label>Sort by<select v-model="sort"><option value="newest">Newest first</option><option value="title">Listing name</option><option value="price">Price: low to high</option></select></label><button type="button" class="button desktop-map-toggle" :aria-pressed="mapVisible" @click="mapVisible=!mapVisible">{{ mapVisible?'Hide map':'Show map' }}</button><button type="button" class="button mobile-map-toggle" @click="mobileView=mobileView==='list'?'map':'list'">{{ mobileView==='list'?'Show map':'Show list' }}</button></form>
      <div class="workspace-results-heading"><p><strong>{{ filtered.length }}</strong> {{ filtered.length===1?'listing':'listings' }}<span v-if="query || status!=='all'"> matching your filters</span></p><span v-if="mappable.length!==filtered.length">{{ filtered.length-mappable.length }} without a map location</span><span v-else class="muted">Only published listings appear in public search</span></div>
      <details class="listing-count-info"><summary>About listing counts</summary><p class="muted">Detail views count each visitor at most once per 30 minutes, excluding your own and admin views. Saves show the current total. Vehicle and service view tracking starts with this feature.</p></details>
      <p v-if="Object.values(statuses).includes('approved')"><Link href="/provider/records" class="text-button">Manage customers, rentals and jobs →</Link></p>
      <p v-if="availabilityError" class="notice error" role="alert">{{ availabilityError }}</p>
      <div class="workspace-results" :class="{'list-only':!mapVisible,'mobile-map':mobileView==='map'}">
        <section ref="providerList" class="provider-list" aria-label="Your listings">
          <ListingCard v-for="item in filtered" :id="'offer-'+item.id" :key="item.id" class="provider-card" :class="{selected:selected===item.id}" :selected="selected===item.id" :listing="item" :href="`/offers/${item.service}/${item.id}`" media-badges @focusin="selected=item.id">
            <template #meta>
              <div class="listing-meta"><span class="availability-tag" :class="item.status">{{ statusLabel(item.status) }}</span><span v-if="item.availabilityPaused" class="availability-tag">{{ item.service === 'spaces' ? 'Occupied / unavailable' : 'Unavailable' }}</span><span>{{ item.type?.replace(/([A-Z])/g,' $1') }}</span></div>
            </template>
            <template #location>{{ item.location.address || item.location.city || 'Location not set' }}</template>
            <template #actions>
              <div class="provider-listing-actions">
                <details class="listing-more" name="provider-listing-options" @keydown.esc.stop.prevent="closeListingMenu($event, true)" @focusout="event => { if (!event.currentTarget.contains(event.relatedTarget)) closeListingMenu(event); }">
                  <summary :aria-label="`More details and actions for ${item.title}`" title="More details and actions">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="5" cy="12" r="1.7"/><circle cx="12" cy="12" r="1.7"/><circle cx="19" cy="12" r="1.7"/></svg>
                  </summary>
                  <div class="listing-more-content">
                    <p v-if="item.analytics" class="listing-analytics">{{ item.analytics.views7Days }} detail views in the last 7 days · {{ item.analytics.currentSaves }} current saves</p>
                    <p v-else class="listing-analytics">Views and saves are an Aadi Plus perk.</p>
                    <button v-if="item.location.lat!=null && item.location.lng!=null" type="button" class="text-button" @click="selected=item.id;mapVisible=true;mobileView='map'">Show on map</button>
                    <button v-if="currentStatus==='approved' && item.status==='active'" type="button" class="button" :disabled="availabilityBusy !== null" @click="setAvailability(item)">{{ item.availabilityPaused ? 'Mark available' : item.service === 'spaces' ? 'Mark occupied / unavailable' : 'Make unavailable' }}</button>
                    <Link v-if="currentStatus==='approved'" :href="`/provider/records?service=${item.service}&listing=${item.id}`" class="text-button">Customers & payments</Link>
                    <Link :href="`/offers/${item.service}/${item.id}`" class="text-button">Preview</Link>
                    <button type="button" class="text-button danger" @click="deleting=item">Delete</button>
                  </div>
                </details>
                <button v-if="currentStatus==='approved'" type="button" class="button primary listing-manage" @click="openEditor(item, $event)">Manage listing</button>
                <Link v-else :href="`/provider-applications/${active}`" class="button primary listing-manage">Complete application</Link>
              </div>
            </template>
          </ListingCard>
          <div v-if="!filtered.length" class="workspace-empty"><p class="workspace-kicker">{{ serviceListings.length?'Try another search':'Your next listing starts here' }}</p><h2>{{ serviceListings.length?'No matching listings.':`No ${services[active].label.toLowerCase()} listed yet.` }}</h2><p>{{ serviceListings.length?'Search a different title or clear your status filter.':currentStatus==='approved'?'Add photos, set your price, and choose the location people will see on the map.':'Complete your provider application first. Once approved, you can add your first listing here.' }}</p><button v-if="serviceListings.length" class="button" @click="query='';status='all'">Clear filters</button><Link v-else-if="currentStatus==='approved'" :href="`/my-listings/${active}/new`" class="button primary">Add {{ services[active].singular }}</Link></div>
        </section>
        <aside v-if="mapVisible || mobileView==='map'" class="provider-map-panel" aria-label="Your listing locations"><div class="provider-map-title"><strong>Your listings on the map</strong><span>{{ mappable.length }} located</span></div><DiscoveryMap :listings="mappable" :center="center" :selected="selected" :searchable="false" fit-listings @select="select"/><p class="provider-map-note">Select a price marker to find its listing. Private drafts are visible here only to you.</p></aside>
      </div>
    </main>
    <dialog ref="dialog" class="confirm-dialog" @cancel.prevent="!busy && (deleting=null)"><h2>Delete this listing?</h2><p>{{ deleting?.title }} will be removed. This cannot be undone here.</p><p v-if="deleteError" role="alert" class="error">{{ deleteError }}</p><div class="actions"><button class="button" :disabled="busy" @click="deleting=null">Keep listing</button><button class="button danger" :disabled="busy" @click="remove">{{ busy?'Deleting…':'Delete listing' }}</button></div></dialog>
    <dialog v-if="editing" ref="editDialog" class="listing-edit-dialog" aria-labelledby="listing-edit-title" @cancel.prevent="editor?.requestClose()" @keydown.esc.stop.prevent="editor?.requestClose()">
      <header class="listing-edit-header">
        <div><h2 id="listing-edit-title">Edit listing</h2><p>{{ editing.listing.title }}</p></div>
        <button type="button" aria-label="Close edit listing" autofocus @click="editor?.requestClose()">×</button>
      </header>
      <div class="listing-edit-body">
        <ListingForm ref="editor" :service="editing.listing.service" :listing="editing.listing" :types="listingTypes[editing.listing.service]" :rental-periods="rentalPeriods" :approved="editing.approved" modal @close="closeEditor" @saved="closeEditor"/>
      </div>
    </dialog>
  </Layout>
</template>

<style scoped>
.listing-edit-dialog { width:min(900px, calc(100% - 32px)); max-width:none; max-height:calc(100dvh - 32px); margin:auto; padding:0; border:1px solid var(--ds-border); border-radius:var(--ds-radius-xl); background:var(--ds-bg-page); color:var(--ds-text); box-shadow:0 24px 80px #0005; overscroll-behavior:contain; }
.listing-edit-dialog::backdrop { background:#0009; }
.listing-edit-header { position:sticky; top:0; z-index:2; display:flex; align-items:center; justify-content:space-between; gap:16px; padding:12px 24px; border-bottom:1px solid var(--ds-border); background:var(--ds-bg-surface); }
.listing-edit-header h2 { margin:0; color:var(--ds-text-strong); }
.listing-edit-header p { margin:2px 0 0; color:var(--ds-text-muted); font-size:var(--aadi-type-caption); overflow-wrap:anywhere; }
.listing-edit-header button { display:grid; place-items:center; flex:none; width:44px; height:44px; border-radius:var(--ds-radius-md); color:var(--ds-text); font-size:var(--aadi-type-heading); cursor:pointer; }
.listing-edit-header button:hover { background:var(--ds-bg-subtle); }
.listing-edit-body { padding:0 24px 24px; }
.listing-count-info { color:var(--ds-text-muted); font-size:var(--aadi-type-caption); }
.provider-card { display:flex; flex-direction:column; min-height:176px; scroll-margin:20px; }
.provider-card:has(.listing-more[open]) { z-index:2; }
.provider-card :deep(.market-card-open) { padding-left:calc(180px + var(--ds-space-4)); }
.provider-card :deep(.market-card-copy) { padding:0; }
.provider-card :deep(.market-card-selected) { max-width:calc(100% - 44px); overflow-wrap:anywhere; }
.provider-card :deep(.market-card-media) { position:absolute; top:8px; bottom:8px; left:8px; width:180px; aspect-ratio:auto; }
.provider-card .listing-meta { display:flex; flex-wrap:wrap; gap:var(--ds-space-2); align-items:center; width:100%; min-height:44px; padding-right:44px; color:var(--ds-text-muted); font-size:var(--aadi-type-caption); }
.provider-listing-actions { padding:var(--ds-space-2) var(--ds-space-1) var(--ds-space-1); margin-top:auto; margin-left:calc(180px + var(--ds-space-4)); }
.listing-count-info summary { min-height:44px; padding:12px 0; cursor:pointer; font-weight:700; color:var(--ds-accent); }
.listing-count-info p { margin:0 0 var(--ds-space-3); font-size:var(--aadi-type-caption); }
.listing-more { position:absolute; top:8px; right:8px; }
.listing-more summary { display:grid; place-items:center; width:44px; height:44px; border-radius:var(--ds-radius-md); color:var(--ds-text-muted); cursor:pointer; list-style:none; }
.listing-more summary::-webkit-details-marker { display:none; }
.listing-more summary svg { width:20px; height:20px; fill:currentColor; }
.listing-more[open] summary,.listing-more summary:hover { color:var(--ds-accent); }
.listing-manage { margin-left:auto; }
.listing-more-content { position:absolute; top:100%; right:0; z-index:2; display:flex; flex-direction:column; align-items:stretch; width:min(280px, calc(100vw - 32px)); padding:var(--ds-space-2); border:1px solid var(--ds-border); border-radius:var(--ds-radius-md); background:var(--ds-bg-surface); box-shadow:0 12px 30px #0003; }
.listing-analytics { margin:0; padding:var(--ds-space-2); color:var(--ds-text-muted); font-size:var(--aadi-type-caption); }
.listing-more-content :is(.text-button,.button) { display:flex; align-items:center; justify-content:flex-start; width:100%; max-width:100%; min-height:44px; height:auto; padding:var(--ds-space-2); white-space:normal; text-align:left; overflow-wrap:anywhere; }
.listing-more-content .danger { margin-left:0; }
.listing-more summary:focus-visible,.listing-count-info summary:focus-visible { outline:2px solid var(--ds-focus); outline-offset:2px; }
@media (max-width:700px) {
  .listing-edit-dialog { width:calc(100% - 16px); max-height:calc(100dvh - 16px); }
  .listing-edit-header { padding:10px 16px; }
  .listing-edit-body { padding:0 16px 16px; }
  .provider-card { min-height:0; }
  .provider-card :deep(.market-card-open) { padding-left:0; }
  .provider-card :deep(.market-card-media) { position:relative; top:auto; bottom:auto; left:auto; width:100%; aspect-ratio:1.55; }
  .provider-card :deep(.market-card-media-badges) { left:8px; right:auto; }
  .provider-card :deep(.market-card-copy) { padding:12px 4px 4px; }
  .provider-card :deep(.market-card-selected) { max-width:100%; }
  .provider-card .listing-meta { min-height:0; padding-right:0; }
  .provider-listing-actions { margin-left:0; }
  .listing-more summary,.listing-more[open] summary,.listing-more summary:hover { color:#fff; }
  .listing-more summary svg { stroke:#111; stroke-width:1.2; paint-order:stroke fill; }
  .provider-card .provider-listing-actions .listing-manage { min-height:44px; }
}
</style>
