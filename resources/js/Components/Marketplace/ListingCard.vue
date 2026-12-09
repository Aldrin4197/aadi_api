<script setup>
import ListingImage from './ListingImage.vue';
import ListingBadges from './ListingBadges.vue';
import SearchIcon from './SearchIcon.vue';
import { formatPrice } from './comparison.mjs';

defineProps({
    listing: { type: Object, required: true },
    distance: { type: String, default: '' },
    comparable: Boolean,
    compared: Boolean,
    compareFull: Boolean,
});
defineEmits(['open', 'compare']);
</script>

<template>
    <article class="market-listing-card">
      <button type="button" class="market-card-open" aria-haspopup="dialog" :aria-label="`Preview ${listing.title}`" @click="$emit('open', listing)">
        <span class="market-card-media" :class="{ 'has-second-photo': listing.photos?.length > 1 }">
            <ListingImage :src="listing.photos?.[0]" :alt="listing.title" :service="listing.service" :type="listing.type" />
            <ListingImage v-if="listing.photos?.length > 1" :src="listing.photos[1]" alt="" :service="listing.service" :type="listing.type" aria-hidden="true" />
        </span>
        <div class="market-card-copy">
            <span class="market-card-title">{{ listing.title }}</span>
            <ListingBadges :badges="listing.badges" />
            <span class="market-card-location">{{ listing.location?.city || listing.location?.address || 'Location not provided' }}<template v-if="distance"> · {{ distance }}</template></span>
            <span v-if="listing.availableNow === false" class="market-card-status">{{ listing.bookedNow ? 'Booked today' : listing.service === 'spaces' && listing.availabilityPaused ? 'Occupied / unavailable' : 'Currently unavailable' }}</span>
            <span class="market-card-price">{{ formatPrice(listing.price) }} <small>/ {{ listing.priceUnit }}</small></span>
        </div>
      </button>
      <button v-if="comparable" type="button" class="market-card-compare" :aria-label="compareFull && !compared ? `Cannot add ${listing.title}: remove a listing from comparison first` : `${compared ? 'Remove' : 'Add'} ${listing.title} ${compared ? 'from' : 'to'} comparison`" :aria-pressed="compared" :aria-disabled="compareFull && !compared" :title="compareFull && !compared ? 'Remove a listing from comparison first' : compared ? 'Remove from comparison' : 'Add to comparison'" @click="$emit('compare', listing)">
          <SearchIcon name="compare" />
      </button>
    </article>
</template>

<style scoped>
.market-listing-card { position:relative; display:block; width:100%; min-width:0; padding:8px; border:1px solid var(--ds-border, var(--line)); border-radius:var(--ds-radius-xl, 16px); background:var(--ds-bg-surface, white); color:var(--ds-text-strong, var(--ink)); }
.market-listing-card:hover { border-color:var(--ds-accent, var(--teal)); }
.market-card-open { display:flex; flex-direction:column; width:100%; height:100%; padding:0; border:0; background:transparent; color:inherit; font:inherit; text-align:left; cursor:pointer; }
.market-card-open:focus-visible, .market-card-compare:focus-visible { outline:2px solid var(--ds-focus, var(--teal)); outline-offset:3px; }
.market-card-compare { position:absolute; z-index:1; top:12px; right:12px; display:grid; place-items:center; width:44px; height:44px; border:1px solid var(--ds-border, #dce7e4); border-radius:50%; background:var(--ds-bg-surface, #fff); color:var(--ds-text-strong, #0b3a38); cursor:pointer; }
.market-card-compare[aria-pressed="true"] { background:var(--ds-accent, #137671); color:var(--ds-bg-surface, #fff); }
.market-card-compare[aria-disabled="true"] { opacity:.65; cursor:not-allowed; }
.market-card-media { display:grid; grid-template-columns:minmax(0,1fr); gap:4px; width:100%; aspect-ratio:1.55; overflow:hidden; border-radius:var(--ds-radius-md, 8px); }
.market-card-media.has-second-photo { grid-template-columns: 2fr 1fr; }
.market-card-copy { display:flex; flex:1; flex-direction:column; align-items:flex-start; gap:4px; width:100%; min-width:0; padding:12px 4px 4px; }
.market-card-title { font-size:var(--aadi-text-subheading, 1rem); font-weight:700; line-height:1.35; overflow-wrap:anywhere; }
.market-card-location { color:var(--ds-text-muted, var(--muted)); font-size:var(--aadi-text-small, .8125rem); line-height:1.4; overflow-wrap:anywhere; }
.market-card-status { color:var(--ds-warn-text, #6b4a0a); font-size:12px; font-weight:700; }
.market-card-price { margin-top:auto; padding-top:8px; font-size:var(--aadi-text-body, .9375rem); font-weight:700; font-variant-numeric:tabular-nums; }
.market-card-price small { color:var(--ds-text-muted, var(--muted)); font-size:12px; font-weight:500; }
</style>
