<script setup>
import ListingViewButton from '@/Components/Marketplace/ListingViewButton.vue';
import { nextTick, ref } from 'vue';
import ListingImage from './ListingImage.vue';
import { compareKey, formatPrice } from './comparison.mjs';
defineProps({ items: { type: Array, default: () => [] }, distanceLabel: { type: Function, required: true } });
const emit = defineEmits(['remove']);
const dialog = ref(null);
const tableRegion = ref(null);
const closeButton = ref(null);
const categories = {spaces:'Space rentals', haul:'Utility vehicles', raketeer:'Raket Finder'};
const readable = value => (value || '').replace(/([A-Z])/g, ' $1').replace(/^./, c => c.toUpperCase());
const listingStatus = item => item.bookedNow ? 'Booked today' : item.availableNow === false ? (item.service === 'spaces' && item.availabilityPaused ? 'Occupied / unavailable' : 'Unavailable') : item.status === 'active' ? 'Available' : readable(item.status);
async function remove(item) {
    emit('remove', item);
    await nextTick();
    (tableRegion.value || closeButton.value)?.focus();
}
defineExpose({ open: () => dialog.value?.showModal() });
</script>
<template>
<dialog ref="dialog" class="price-comparison" aria-labelledby="comparison-title" @keydown.esc.stop.prevent="dialog.close()">
  <header class="comparison-top"><h2 id="comparison-title">Compare listings</h2><button ref="closeButton" type="button" class="comparison-close" aria-label="Close comparison" @click="dialog.close()">×</button></header>
  <div class="comparison-content">
    <p>Compare the details that matter to your plan.</p>
    <p class="comparison-note">Rates use different billing units. Monthly rentals, daily rentals, hourly rates, and fixed jobs are not equivalent total costs. Confirm scope and additional charges with the provider.</p>
    <p v-if="items.length" id="comparison-scroll-hint" class="comparison-scroll-hint">Scroll sideways to see all listings.</p>
    <div v-if="items.length" ref="tableRegion" class="comparison-table" tabindex="0" role="region" aria-label="Listing comparison">
      <table class="comparison-desktop" :style="{minWidth:(140 + items.length * 240)+'px'}"><colgroup><col style="width:140px" /><col v-for="item in items" :key="compareKey(item)" /></colgroup><caption class="sr-only">Comparison of selected listings</caption>
        <thead><tr><th scope="col">Your finds</th><th v-for="item in items" :key="compareKey(item)" scope="col">
          <ListingImage :src="item.photos?.[0]" :alt="item.title" :service="item.service" :type="item.type" />
          <strong>{{ item.title }}</strong><button type="button" class="compare-remove" :aria-label="'Remove '+item.title+' from comparison'" @click="remove(item)">Remove</button>
        </th></tr></thead>
        <tbody>
          <tr><th scope="row">Base rate</th><td v-for="item in items" :key="compareKey(item)"><strong class="comparison-rate">{{ formatPrice(item.price) }}</strong><small>per {{ item.priceUnit }}</small></td></tr>
          <tr><th scope="row">Listed status</th><td v-for="item in items" :key="compareKey(item)">{{ listingStatus(item) }}</td></tr>
          <tr><th scope="row">Location</th><td v-for="item in items" :key="compareKey(item)">{{ item.location.city || item.location.address || 'Not provided' }}</td></tr>
          <tr><th scope="row">Distance</th><td v-for="item in items" :key="compareKey(item)">{{ distanceLabel(item) || 'Choose a location to calculate' }}</td></tr>
          <tr><th scope="row">Category</th><td v-for="item in items" :key="compareKey(item)">{{ categories[item.service] }}</td></tr>
          <tr><th scope="row">Type / scope</th><td v-for="item in items" :key="compareKey(item)">{{ readable(item.type) }}<span v-if="item.comparison?.scope"> · {{ item.comparison.scope }}</span></td></tr>
          <tr><th scope="row">Listed features / skills</th><td v-for="item in items" :key="compareKey(item)">{{ item.comparison?.features?.join(', ') || 'Not specified — ask the provider' }}</td></tr>
          <tr><th scope="row">Not included</th><td v-for="item in items" :key="compareKey(item)">Confirm exclusions and extra charges with the provider.</td></tr>
          <tr><th scope="row">Provider</th><td v-for="item in items" :key="compareKey(item)">{{ item.ownerName || 'Not provided' }}</td></tr>
          <tr><th scope="row">Next step</th><td v-for="item in items" :key="compareKey(item)"><ListingViewButton :item="item"/></td></tr>
        </tbody>
      </table>
      <div class="comparison-cards">
        <article v-for="item in items" :key="compareKey(item)" class="comparison-card">
          <ListingImage :src="item.photos?.[0]" :alt="item.title" :service="item.service" :type="item.type" />
          <h3>{{ item.title }}</h3>
          <p class="comparison-card-rate"><strong class="comparison-rate">{{ formatPrice(item.price) }}</strong> <span>per {{ item.priceUnit }}</span></p>
          <dl>
            <div><dt>Listed status</dt><dd>{{ listingStatus(item) }}</dd></div>
            <div><dt>Location</dt><dd>{{ item.location.city || item.location.address || 'Not provided' }}</dd></div>
            <div><dt>Distance</dt><dd>{{ distanceLabel(item) || 'Choose a location to calculate' }}</dd></div>
            <div><dt>Category</dt><dd>{{ categories[item.service] }}</dd></div>
            <div><dt>Type / scope</dt><dd>{{ readable(item.type) }}<span v-if="item.comparison?.scope"> · {{ item.comparison.scope }}</span></dd></div>
            <div><dt>Listed features / skills</dt><dd>{{ item.comparison?.features?.join(', ') || 'Not specified — ask the provider' }}</dd></div>
            <div><dt>Not included</dt><dd>Confirm exclusions and extra charges with the provider.</dd></div>
            <div><dt>Provider</dt><dd>{{ item.ownerName || 'Not provided' }}</dd></div>
          </dl>
          <div class="comparison-card-actions"><ListingViewButton :item="item"/><button type="button" class="compare-remove" :aria-label="'Remove '+item.title+' from comparison'" @click="remove(item)">Remove</button></div>
        </article>
      </div>
    </div>
    <p v-if="items.length < 2" role="status">Choose at least two finds from the map to compare.</p>
    <p class="comparison-footnote">Distances are straight-line estimates from your selected location. Details reflect when each listing was selected.</p>
  </div>
</dialog>
</template>
