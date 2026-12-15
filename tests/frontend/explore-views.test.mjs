import { readFile } from 'node:fs/promises';
import { test } from 'node:test';
import assert from 'node:assert/strict';

test('Explore exposes all listing views without a fixed-height list cap', async () => {
    const carousel = await readFile(new URL('../../resources/js/Components/Marketplace/ListingCarousel.vue', import.meta.url), 'utf8');
    const explore = await readFile(new URL('../../resources/js/Pages/Marketplace/Explore.vue', import.meta.url), 'utf8');
    const styles = await readFile(new URL('../../resources/css/map-explorer.css', import.meta.url), 'utf8');

    for (const label of ['Carousel', 'List', 'Swipe']) assert.match(carousel, new RegExp(`label:'${label}'`));
    assert.match(carousel, /scroll-snap-type:x mandatory/);
    assert.doesNotMatch(carousel, /:deep\(\.market-card-open\).*grid-template-columns/);
    assert.match(carousel, /mode\.value === 'list'/);
    assert.doesNotMatch(carousel, /max-height:\s*(?:245|280)px/);
    assert.match(explore, /listingMode!=='carousel'/);
    assert.match(explore, /results\.meta\.lastPage>1/);
    assert.match(styles, /results-expanded \.map-results\{inset:0/);
    assert.match(styles, /has-comparison \.carousel-rail\{padding-bottom:/);
});

test('Swipe is available only on mobile without overwriting the saved preference', async () => {
    const carousel = await readFile(new URL('../../resources/js/Components/Marketplace/ListingCarousel.vue', import.meta.url), 'utf8');

    assert.match(carousel, /matchMedia\('\(max-width: 700px\)'\)/);
    assert.match(carousel, /preferredMode\.value === 'single' && !isMobile\.value \? 'carousel' : preferredMode\.value/);
    assert.match(carousel, /item\.key !== 'single' \|\| isMobile\.value/);
    assert.match(carousel, /addEventListener\('change', updateMobile\)/);
    assert.match(carousel, /removeEventListener\('change', updateMobile\)/);
    assert.match(carousel, /\.view-single :deep\(\.market-card-title\) \{ font-size:var\(--aadi-type-subheading\)/);
    assert.match(carousel, /\.view-single :deep\(\.market-card-price\) \{ font-size:var\(--aadi-type-body\)/);
});

test('selected map markers identify and reveal their matching listing in every view', async () => {
    const [carousel, card, explore] = await Promise.all([
        readFile(new URL('../../resources/js/Components/Marketplace/ListingCarousel.vue', import.meta.url), 'utf8'),
        readFile(new URL('../../resources/js/Components/Marketplace/ListingCard.vue', import.meta.url), 'utf8'),
        readFile(new URL('../../resources/js/Pages/Marketplace/Explore.vue', import.meta.url), 'utf8'),
    ]);
    assert.match(card, /v-if="selected" class="market-card-selected"/);
    assert.match(card, /'Selected on map' : 'Selected listing'/);
    assert.match(explore, /:selected="selected===item\.id"/);
    assert.match(explore, /function openPreview\(item\)\{selected\.value=item\.id;previewItem\.value=item;\}/);
    assert.match(card, /\.market-listing-card\.selected \{ outline:3px solid/);
    assert.match(carousel, /watch\(\(\) => props\.visible, async visible => \{ await refresh\(\); if \(visible\) revealSelected\(\); \}\)/);
    assert.match(carousel, /cardBounds\.top - railBounds\.top/);
});
