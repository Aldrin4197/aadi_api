<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import ListingImage from './ListingImage.vue';
import ListingBadges from './ListingBadges.vue';
import { statusBadges } from '@/Components/Badges/statusBadges.js';
import { formatPrice } from './comparison.mjs';

const props = defineProps({
    listing: { type: Object, required: true },
    distance: { type: String, default: '' },
    comparable: Boolean,
    compared: Boolean,
    compareFull: Boolean,
    selected: Boolean,
    explore: Boolean,
    mediaBadges: Boolean,
    href: { type: String, default: '' },
});
const emit = defineEmits(['open', 'compare']);
const badgeLabels = computed(() => {
    const badges = props.listing.badges || {};
    return [...Object.entries(statusBadges).filter(([key]) => badges[key]).map(([, badge]) => badge.label),
        ...(badges.recommended ? ['Aadi Recommended'] : [])].join(', ');
});
function toggleComparison(event) {
    if (props.compareFull && !props.compared) event.target.checked = false;
    emit('compare', props.listing);
}
</script>

<template>
    <article class="market-listing-card" :class="{ 'has-comparison': comparable, 'is-compared': compared }">
      <component :is="href ? Link : 'button'" :href="href || undefined" :type="href ? undefined : 'button'" class="market-card-open" :aria-haspopup="href ? undefined : 'dialog'" :aria-label="href ? undefined : `${selected ? (listing.location?.lat != null && listing.location?.lng != null ? 'Selected on map. ' : 'Selected listing. ') : ''}Preview ${listing.title}${explore ? (listing.ratingCount ? `. Rated ${Number(listing.ratingAverage).toFixed(1)} out of 5 from ${listing.ratingCount} ${listing.ratingCount === 1 ? 'review' : 'reviews'}` : '. No reviews yet') : ''}${explore && badgeLabels ? `. ${badgeLabels}` : ''}`" @click="!href && $emit('open', listing)">
        <div class="market-card-media" :class="{ 'has-second-photo': listing.photos?.length > 1 }">
            <ListingImage :src="listing.photos?.[0]" :alt="listing.title" :service="listing.service" :type="listing.type" />
            <ListingImage v-if="listing.photos?.length > 1" :src="listing.photos[1]" alt="" :service="listing.service" :type="listing.type" aria-hidden="true" />
            <ListingBadges v-if="explore || mediaBadges" class="market-card-media-badges" :badges="listing.badges" />
        </div>
        <div class="market-card-copy">
            <span v-if="selected" class="market-card-selected">{{ listing.location?.lat != null && listing.location?.lng != null ? 'Selected on map' : 'Selected listing' }}</span>
            <slot name="meta" />
            <span class="market-card-heading">
                <span class="market-card-title">{{ listing.title }}</span>
                <span v-if="explore && listing.ratingCount" class="market-card-rating">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 2 3.1 6.3 7 .9-5.1 5 1.2 7-6.2-3.3-6.2 3.3 1.2-7-5.1-5 7-.9Z" /></svg>
                    {{ Number(listing.ratingAverage).toFixed(1) }} <span>({{ listing.ratingCount }})</span>
                </span>
            </span>
            <span v-if="explore && !listing.ratingCount" class="market-card-unrated">No reviews yet</span>
            <ListingBadges v-if="!explore && !mediaBadges" :badges="listing.badges" />
            <span class="market-card-location"><slot name="location">{{ listing.location?.city || listing.location?.address || 'Location not provided' }}<template v-if="distance"> · {{ distance }}</template></slot></span>
            <span v-if="listing.availableNow === false" class="market-card-status">{{ listing.bookedNow ? 'Booked today' : listing.service === 'spaces' && listing.availabilityPaused ? 'Occupied / unavailable' : 'Currently unavailable' }}</span>
            <span class="market-card-price">{{ formatPrice(listing.price) }} <small>/ {{ listing.priceUnit }}</small></span>
        </div>
      </component>
      <slot name="actions" />
      <label v-if="comparable" class="market-card-compare" :title="compareFull && !compared ? 'Remove a listing from comparison first' : compared ? 'Remove from comparison' : 'Add to comparison'">
          <input type="checkbox" :checked="compared" :aria-disabled="compareFull && !compared" :aria-label="compareFull && !compared ? `Cannot add ${listing.title}: remove a listing from comparison first` : `Add ${listing.title} to comparison`" @change="toggleComparison" />
      </label>
    </article>
</template>

<style scoped>
.market-listing-card { position:relative; display:block; width:100%; min-width:0; padding:8px; border:1px solid var(--ds-border, var(--line)); border-radius:var(--ds-radius-xl, 16px); background:var(--ds-bg-surface, white); color:var(--ds-text-strong, var(--ink)); }
.market-listing-card:hover { border-color:var(--ds-accent, var(--teal)); }
.market-card-open { display:flex; flex-direction:column; width:100%; padding:0; border:0; background:transparent; color:inherit; font:inherit; text-align:left; text-decoration:none; cursor:pointer; }
.market-card-open:focus-visible, .market-card-compare input:focus-visible { outline:2px solid var(--ds-focus, var(--teal)); outline-offset:3px; }
.market-listing-card.is-compared { box-shadow:inset 0 0 0 2px var(--ds-accent, #137671); }
.market-listing-card.selected { outline:3px solid var(--ds-accent, #137671); outline-offset:-3px; }
.market-card-compare { position:absolute; z-index:1; bottom:4px; right:4px; display:grid; place-items:center; width:44px; height:44px; cursor:pointer; }
.market-card-compare input[type="checkbox"] { appearance:auto; width:18px; height:18px; min-height:0; margin:0; padding:0; accent-color:var(--ds-accent, #137671); cursor:inherit; }
.market-card-compare:has(input[aria-disabled="true"]) { opacity:.65; cursor:not-allowed; }
.has-comparison .market-card-price { padding-right:44px; }
.market-card-media { position:relative; display:grid; grid-template-columns:minmax(0,1fr); grid-template-rows:minmax(0,1fr); gap:4px; width:100%; aspect-ratio:1.55; overflow:hidden; border-radius:var(--ds-radius-md, 8px); }
.market-card-media.has-second-photo { grid-template-columns: 2fr 1fr; }
.market-card-media-badges { position:absolute; top:8px; right:8px; justify-content:flex-end; max-width:calc(100% - 16px); min-height:0; gap:0; padding:2px; border-radius:var(--ds-radius-md, 8px); background:var(--ds-bg-surface, #fff); }
.market-card-copy { display:flex; flex:1; flex-direction:column; align-items:flex-start; gap:4px; width:100%; min-width:0; padding:12px 4px 4px; }
.market-card-heading { display:flex; align-items:baseline; justify-content:space-between; gap:8px; width:100%; min-width:0; }
.market-card-title { font-size:var(--aadi-text-subheading, var(--aadi-type-body)); font-weight:700; line-height:1.35; overflow-wrap:anywhere; }
.market-card-rating { display:inline-flex; flex:none; align-items:center; gap:4px; color:var(--ds-text-strong, var(--ink)); font-size:var(--aadi-text-small, var(--aadi-type-caption)); font-weight:700; white-space:nowrap; font-variant-numeric:tabular-nums; }
.market-card-rating svg { width:var(--aadi-icon-size); height:var(--aadi-icon-size); fill:#df9b3d; stroke:#a96516; stroke-width:1.3; }
.market-card-rating span, .market-card-unrated { color:var(--ds-text-muted, var(--muted)); font-size:var(--aadi-text-small, var(--aadi-type-caption)); font-weight:500; }
.market-card-selected { color:var(--ds-accent, #137671); font-size:var(--aadi-type-caption); font-weight:700; line-height:1.4; }
.market-card-location { color:var(--ds-text-muted, var(--muted)); font-size:var(--aadi-text-small, var(--aadi-type-caption)); line-height:1.4; overflow-wrap:anywhere; }
.market-card-status { color:var(--ds-warn-text, #6b4a0a); font-size:var(--aadi-type-caption); font-weight:700; }
.market-card-price { margin-top:auto; padding-top:8px; font-size:var(--aadi-text-body, var(--aadi-type-body)); font-weight:700; font-variant-numeric:tabular-nums; }
.market-card-price small { color:var(--ds-text-muted, var(--muted)); font-size:var(--aadi-type-caption); font-weight:500; }
</style>
