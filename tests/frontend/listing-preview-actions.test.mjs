import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';

test('featured listings expose filter results and recovery from an empty category', async () => {
    const featured = await readFile(new URL('../../resources/js/Components/Marketplace/HomeFeatured.vue', import.meta.url), 'utf8');
    assert.match(featured, /aria-live="polite" aria-atomic="true">\{\{ visible\.length \}\}/);
    assert.match(featured, /v-if="active !== 'all' && items\.length"[^>]*@click="active = 'all'"/);
    assert.match(featured, /<ListingCard v-for="item in visible"/);
    assert.match(featured, /@open="selected = \$event"/);
});

test('listing cards and previews use separate comparison and existing-map actions', async () => {
    const [card, preview, explore, image, map] = await Promise.all([
        readFile(new URL('../../resources/js/Components/Marketplace/ListingCard.vue', import.meta.url), 'utf8'),
        readFile(new URL('../../resources/js/Components/Marketplace/ListingPreviewModal.vue', import.meta.url), 'utf8'),
        readFile(new URL('../../resources/js/Pages/Marketplace/Explore.vue', import.meta.url), 'utf8'),
        readFile(new URL('../../resources/js/Components/Marketplace/ListingImage.vue', import.meta.url), 'utf8'),
        readFile(new URL('../../resources/js/Components/Marketplace/DiscoveryMap.vue', import.meta.url), 'utf8'),
    ]);
    assert.match(card, /<component :is="href \? Link : 'button'"[^>]+:aria-haspopup="href \? undefined : 'dialog'"/);
    assert.match(card, /listing\.photos\?\.\[0\]/);
    assert.match(card, /<ListingBadges v-if="explore \|\| mediaBadges" class="market-card-media-badges"/);
    assert.match(card, /v-if="explore && listing\.ratingCount" class="market-card-rating"/);
    assert.match(card, /v-if="explore && !listing\.ratingCount" class="market-card-unrated">No reviews yet/);
    assert.doesNotMatch(card, /<ListingViewButton|map-card-actions|<a /);
    assert.match(image, /!props\.src \|\| photoFailed\.value/);
    assert.match(image, /listing photo unavailable/);
    assert.match(card, /<\/component>\s*<slot name="actions" \/>\s*<label v-if="comparable"/);
    assert.match(card, /<input type="checkbox" :checked="compared"/);
    assert.match(card, /:aria-disabled="compareFull && !compared"/);
    assert.match(card, /if \(props\.compareFull && !props\.compared\) event\.target\.checked = false/);
    assert.match(preview, /:disabled="!hasLocation"[^>]+@click="showMap\('map'\)"/);
    assert.match(preview, /:disabled="!hasLocation"[^>]+@click="showMap\('directions'\)"/);
    assert.doesNotMatch(preview, /DiscoveryMap|ListingDirections|preview-compare/);
    assert.match(preview, /mapService: props\.item\.service, mapListing: props\.item\.id, mapAction: action/);
    assert.match(preview, /coordinatesIncluded \? location\.lat != null && location\.lng != null : !props\.mapContext/);
    assert.match(explore, /:listings="mapListings"[^>]+:route="directionsRoute"[^>]+:pick-origin="pickingOrigin"/);
    assert.match(explore, /@pick-origin="directions\?\.choosePoint\(\$event\)"/);
    assert.match(explore, /<ListingDirections[^>]+previewable[^>]+@close="closeMapPanel"/);
    assert.doesNotMatch(explore, /panelAction|map-panel-actions/);
    assert.match(explore, /:compared="isCompared\(item\)"/);
    assert.match(explore, /\[\.\.\.props\.results\.data,panelItem\.value\]/);
    assert.match(map, /props\.pickOrigin \? emit\('pick-origin',\[item\.location\.lat,item\.location\.lng\]\) : emit\('select',item\.id\)/);
});

test('listing preview keeps the full-listing action and opens reports in a dialog', async () => {
    const [preview, owner, report, badge, verifiedBadge] = await Promise.all([
        readFile(new URL('../../resources/js/Components/Marketplace/ListingPreviewModal.vue', import.meta.url), 'utf8'),
        readFile(new URL('../../resources/js/Components/Marketplace/ListingOwner.vue', import.meta.url), 'utf8'),
        readFile(new URL('../../resources/js/Components/Account/ReportAccount.vue', import.meta.url), 'utf8'),
        readFile(new URL('../../resources/js/Components/Account/ProviderBadge.vue', import.meta.url), 'utf8'),
        readFile(new URL('../../resources/js/Components/Badges/AadiVerifiedBadge.vue', import.meta.url), 'utf8'),
    ]);
    assert.match(preview, /<ListingOwner :listing="item" preview\s*\/>/);
    assert.match(preview, /View Full Listing/);
    assert.doesNotMatch(preview, /Keep exploring|Save listing|Review/);
    assert.match(owner, /listing-action\s*\/>/);
    assert.match(owner, /v-if="listing\.ownerId && !preview"/);
    assert.doesNotMatch(owner, /View profile/);
    assert.match(owner, /\.listing-owner\s*\{[\s\S]*?margin:\s*0/);
    assert.match(owner, /\.listing-owner\s*\{[\s\S]*?padding:\s*16px 0/);
    assert.doesNotMatch(owner, /border-radius:12px|background:#f8fbfa/);
    assert.match(report, /\.listing-action \.report-toggle\s*\{[^}]*width:40px; height:40px/);
    assert.match(report, /listingAction \? 'Report'/);
    assert.match(report, /:aria-label="listingAction \|\| profileAction \? `Report \$\{name\}`/);
    assert.match(report, /<dialog ref="dialog" class="report-dialog"/);
    assert.match(report, /showModal\(\)/);
    assert.match(report, /@submit\.prevent="submit"/);
    assert.doesNotMatch(report, /report-expanded/);
    assert.match(owner, /<div class="owner-header">/);
    assert.match(owner, /<ProviderBadge role="user" :approved="listing\.ownerEmailVerified" compact \/>/);
    assert.match(owner, /<ProviderBadge :role="listing\.service" :approved="listing\.providerApproved" compact \/>/);
    assert.match(badge, /import AadiVerifiedBadge/);
    assert.match(badge, /spaces: 'landlord'/);
    assert.match(badge, /haul: 'vehicle-owner'/);
    assert.match(badge, /variant="icon"/);
    assert.match(badge, /icon-style="filled"/);
    assert.match(badge, /user: 'user'/);
    assert.doesNotMatch(badge, /compactLabel|badge-label/);
    assert.match(verifiedBadge, /user: \{ label: 'User'.*color: '#0e7490'/);
    assert.match(verifiedBadge, /'user', 'landlord', 'vehicle-owner', 'raketeer'/);
    assert.match(verifiedBadge, /Verified user\. Email verified; this is not an identity-document check\./);
    assert.match(verifiedBadge, /aadi-badge__check-disc/);
    assert.match(report, /@click="openDialog"/);
    assert.match(report, /form\.post\(`\/users\/\$\{props\.userId\}\/reports`/);
});

test('public profile like and report actions are icon-only and accessible', async () => {
    const [likes, report] = await Promise.all([
        readFile(new URL('../../resources/js/Components/Account/ProfileLikes.vue', import.meta.url), 'utf8'),
        readFile(new URL('../../resources/js/Components/Account/ReportAccount.vue', import.meta.url), 'utf8'),
    ]);
    assert.match(likes, /:aria-label="likes\.liked \? 'Unlike profile' : 'Like profile'"/);
    assert.match(likes, /<svg viewBox="0 0 24 24" aria-hidden="true" :fill="likes\.liked \? 'currentColor' : 'none'">/);
    assert.match(report, /aria-label="listingAction \|\| profileAction \? `Report \$\{name\}` : undefined"/);
    assert.match(report, /<svg v-if="profileAction \|\| listingAction" viewBox="0 0 24 24" aria-hidden="true" fill="none">/);
});
