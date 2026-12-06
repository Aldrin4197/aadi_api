<script setup>
import ListingViewButton from '@/Components/Marketplace/ListingViewButton.vue';
import ListingPreviewLink from '@/Components/Marketplace/ListingPreviewLink.vue';
import { computed, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import ListingImage from './ListingImage.vue';
import ListingBadges from './ListingBadges.vue';
import { formatPrice } from './comparison.mjs';
const props = defineProps({ items: { type: Array, default: () => [] } });
const active = ref('all');
const categories = { all: 'All finds', spaces: 'Spaces', haul: 'Vehicles', raketeer: 'Rakets' };
const visible = computed(() => props.items.filter(item => active.value === 'all' || item.service === active.value));
</script>

<template>
    <section id="featured-listings" class="landing-section landing-featured" aria-labelledby="featured-title">
        <div class="landing-section-heading">
            <div><h2 id="featured-title">Featured finds on Aadi.</h2><p>Discover recently published listings from across Aadi.</p></div>
            <Link href="/explore" class="landing-text-link">Explore all listings <span aria-hidden="true">↗</span></Link>
        </div>
        <div class="featured-toolbar">
            <div class="featured-filters" role="group" aria-label="Featured listing categories">
                <button v-for="(label, key) in categories" :key="key" type="button" :aria-pressed="active === key" @click="active = key">{{ label }}</button>
            </div>
            <p aria-live="polite" aria-atomic="true">{{ visible.length }} featured {{ visible.length === 1 ? 'listing' : 'listings' }}</p>
        </div>
        <div v-if="visible.length" class="featured-grid">
            <article v-for="item in visible" :key="item.service + ':' + item.id" class="featured-listing">
                <ListingPreviewLink :item="item" class="featured-photo" :aria-label="`View ${item.title}`"><ListingImage :src="item.photos?.[0]" :alt="item.title" :service="item.service" :type="item.type" /></ListingPreviewLink>
                <div class="featured-listing-copy">
                    <span class="featured-category">{{ categories[item.service] }}</span>
                    <h3><ListingPreviewLink :item="item">{{ item.title }}</ListingPreviewLink></h3>
                    <ListingBadges :badges="item.badges" />
                    <p>{{ item.location?.city || item.location?.address || 'Ask the provider for the location' }}</p>
                    <div class="featured-listing-bottom"><strong>{{ formatPrice(item.price) }} <small>/ {{ item.priceUnit }}</small></strong><ListingViewButton :item="item"/></div>
                </div>
            </article>
        </div>
        <div v-else class="featured-empty">
            <h3>No featured {{ active === 'all' ? 'listings' : categories[active].toLowerCase() }} yet.</h3>
            <p>{{ active === 'all' || !items.length ? 'Explore the map or share what you offer with your community.' : 'Try another category to see more featured finds.' }}</p>
            <button v-if="active !== 'all' && items.length" type="button" class="landing-text-link" @click="active = 'all'">Show all featured listings <span aria-hidden="true">↗</span></button>
            <Link v-else href="/become-provider" class="landing-text-link">List what you offer <span aria-hidden="true">↗</span></Link>
        </div>
        <p class="featured-note">Rates keep their original billing units. Preview freely; log in for full details.</p>
    </section>
</template>
