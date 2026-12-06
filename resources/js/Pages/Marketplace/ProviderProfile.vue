<script setup>
import ReportAccount from '@/Components/Account/ReportAccount.vue';
import ProfileLikes from '@/Components/Account/ProfileLikes.vue';
import ListingViewButton from '@/Components/Marketplace/ListingViewButton.vue';
import ProviderBadge from '@/Components/Account/ProviderBadge.vue';
import AadiPlusBadge from '@/Components/Badges/AadiPlusBadge.vue';
import ListingBadges from '@/Components/Marketplace/ListingBadges.vue';
import { Head, Link } from '@inertiajs/vue3';
import Layout from '@/Layouts/MarketplaceLayout.vue';
import UserAvatar from '@/Components/Account/UserAvatar.vue';
import ListingImage from '@/Components/Marketplace/ListingImage.vue';
import ProfileFeed from '@/Components/Marketplace/ProfileFeed.vue';
import AvatarEditor from '@/Components/Account/AvatarEditor.vue';
import UpdateProfileInformationForm from '@/Pages/Profile/Partials/UpdateProfileInformationForm.vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';

const props = defineProps({ provider: Object, counts: Object, service: String, results: Object, profileLikes: Object, profile: Object, profileIncomplete: Boolean, mustVerifyEmail: Boolean, status: String, trustScore: Number, posts: Object, legacyPortfolioCount: Number });
const page = usePage();
const isOwner = computed(() => page.props.auth?.user?.id === props.provider.id);
const profilePath = computed(() => page.url.split(/[?#]/)[0] === '/profile' ? '/profile' : `/providers/${props.provider.id}`);
const menu = ref(null);
const editDialog = ref(null);
const photoDialog = ref(null);

function openDialog(dialog) {
    if (menu.value) menu.value.open = false;
    dialog?.showModal();
}
function closeDialog(dialog) {
    dialog?.close();
    menu.value?.querySelector('summary')?.focus();
}
function closeMenuOutside(event) {
    if (menu.value && !menu.value.contains(event.target)) menu.value.open = false;
}
onMounted(() => {
    document.addEventListener('pointerdown', closeMenuOutside);
    if (isOwner.value && props.profileIncomplete) editDialog.value?.showModal();
});
onBeforeUnmount(() => document.removeEventListener('pointerdown', closeMenuOutside));

const labels = { spaces: 'Properties', haul: 'Vehicles', raketeer: 'Rakets' };
const money = item => new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: item.currency || 'PHP',
}).format(item.price);
</script>

<template>
    <Layout>
        <Head :title="`${provider.name} - Profile`" />
        <main class="content provider-profile">
            <Link href="/explore" class="profile-back">← Explore listings</Link>
            <div v-if="isOwner && profileIncomplete" class="profile-notice" role="status">
                <span>Complete your birthdate, sex assigned at birth, city and full address to use account features. Your city may be public; the other details are private.</span>
                <button type="button" @click="openDialog(editDialog)">Complete profile</button>
            </div>

            <section class="provider-overview" aria-labelledby="provider-name">
                <header class="provider-header">
                    <UserAvatar :user="provider" />
                    <div class="provider-identity">
                        <h1 id="provider-name">{{ provider.name }}</h1>
                        <p class="provider-meta">
                            {{ provider.city || 'Aadi community' }}
                            <span v-if="provider.memberSince"> · Member since {{ provider.memberSince }}</span>
                        </p>
                        <div class="provider-roles" aria-label="Provider badges">
                            <ProviderBadge role="user" :approved="provider.emailVerified" />
                            <ProviderBadge v-for="role in provider.approvedRoles" :key="role" :role="role" approved />
                            <AadiPlusBadge :active="provider.aadiPlus" variant="icon" size="sm" />
                        </div>
                    </div>
                </header>

                <div class="profile-actions">
                    <span class="trust-score"><span>Trust score</span><strong>{{ trustScore }}</strong></span>
                    <ProfileLikes :user-id="provider.id" :likes="profileLikes">
                        <ReportAccount :user-id="provider.id" :name="provider.name" show-guest profile-action />
                    </ProfileLikes>
                    <details v-if="isOwner" ref="menu" class="profile-more" @keydown.esc.stop.prevent="menu.open = false; menu.querySelector('summary').focus()" @focusout="event => { if (!event.currentTarget.contains(event.relatedTarget)) menu.open = false; }">
                        <summary aria-label="More profile options" title="More profile options"><svg class="more-dots" viewBox="0 0 24 24" aria-hidden="true"><circle cx="5" cy="12" r="1.7"/><circle cx="12" cy="12" r="1.7"/><circle cx="19" cy="12" r="1.7"/></svg></summary>
                        <div class="profile-more-menu">
                            <button type="button" @click="openDialog(editDialog)">Edit personal information</button>
                            <button type="button" @click="openDialog(photoDialog)">Change profile photo</button>
                            <Link v-if="legacyPortfolioCount" href="/portfolio/archive" @click="menu.open = false">Archived portfolio items</Link>
                            <Link href="/settings" @click="menu.open = false">Settings</Link>
                        </div>
                    </details>
                </div>
            </section>
            <Teleport v-if="isOwner" to="body">
                <dialog ref="editDialog" class="profile-dialog" aria-label="Edit personal information" @keydown.esc.stop.prevent="closeDialog(editDialog)">
                    <div class="profile-dialog-content">
                        <header><h2>Edit personal information</h2><button type="button" aria-label="Close personal information" @click="closeDialog(editDialog)">×</button></header>
                        <p v-if="profileIncomplete" class="dialog-notice">Complete your profile to access account features. Your birthdate, sex and address are private.</p>
                        <p v-if="status === 'delivery-failed'" role="alert" class="dialog-error">The verification email could not be sent. Please try again shortly.</p>
                        <UpdateProfileInformationForm :profile="profile" :must-verify-email="mustVerifyEmail" :status="status" hide-heading @saved="closeDialog(editDialog)" />
                    </div>
                </dialog>
                <dialog ref="photoDialog" class="profile-dialog" aria-label="Change profile photo" @keydown.esc.stop.prevent="closeDialog(photoDialog)">
                    <div class="profile-dialog-content">
                        <header><h2>Change profile photo</h2><button type="button" aria-label="Close profile photo editor" @click="closeDialog(photoDialog)">×</button></header>
                        <AvatarEditor />
                    </div>
                </dialog>
            </Teleport>

            <section class="provider-about" aria-labelledby="provider-about-title">
                <h2 id="provider-about-title">About</h2>
                <p>{{ provider.bio || 'This user has not added a bio yet.' }}</p>
                <small v-if="provider.approvedRoles.length">
                    Badges indicate admin approval of the provider role, not verification of individual listings.
                </small>
            </section>

            <ProfileFeed :posts="posts" :is-owner="isOwner" :signed-in="!!page.props.auth?.user" />

            <section v-if="provider.approvedRoles.length" class="provider-listings" aria-labelledby="provider-listings-title">
                <div class="portfolio-heading">
                    <h2 id="provider-listings-title">Portfolio</h2>
                    <Link v-if="isOwner" :href="provider.approvedRoles.includes(service) ? `/my-listings/${service}/new` : '/my-listings'" class="portfolio-add">Add listing</Link>
                </div>
                <p class="portfolio-intro">Published listings appear here automatically.</p>
                <nav class="provider-tabs" aria-label="Listing categories">
                    <Link
                        v-for="(label, key) in labels"
                        :key="key"
                        :href="`${profilePath}?service=${key}`"
                        :aria-current="service === key ? 'page' : undefined"
                        preserve-scroll
                    >
                        {{ label }} <span>({{ counts[key] }})</span>
                    </Link>
                </nav>

                <p v-if="!results.data.length" class="provider-empty">
                    No listings in this category.
                </p>
                <div v-else class="provider-grid">
                    <article v-for="item in results.data" :key="item.id" class="provider-listing">
                        <div class="provider-photo">
                            <ListingImage :src="item.photos?.[0]" :alt="item.title" :service="item.service" :type="item.type" />
                        </div>
                        <div class="provider-listing-content">
                            <h3>{{ item.title }}</h3>
                            <ListingBadges :badges="item.badges" />
                            <p v-if="item.availableNow === false" class="provider-listing-status">{{ item.bookedNow ? 'Booked today' : 'Currently unavailable' }}</p>
                            <p class="provider-listing-price">
                                <strong>{{ money(item) }}</strong>
                                <span>/ {{ item.priceUnit }}</span>
                            </p>
                            <ListingViewButton :item="item">View listing</ListingViewButton>
                        </div>
                    </article>
                </div>

                <nav v-if="results.last_page > 1" class="provider-pagination" aria-label="Listing pages">
                    <Link v-if="results.prev_page_url" :href="results.prev_page_url">Previous</Link>
                    <span>Page {{ results.current_page }} of {{ results.last_page }}</span>
                    <Link v-if="results.next_page_url" :href="results.next_page_url">Next</Link>
                </nav>
            </section>
        </main>
    </Layout>
</template>

<style scoped>
.provider-profile {
    max-width: 960px;
    padding: 32px clamp(20px, 4vw, 48px) 72px;
}

.profile-back {
    color: var(--teal);
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
}

.profile-notice { display:flex; flex-wrap:wrap; align-items:center; gap:12px; margin-top:20px; padding:14px 16px; border:1px solid #d5e5dc; border-radius:12px; background:#f0f8f3; color:#244b42; font-size:14px; line-height:1.5; }
.profile-notice span { flex:1 1 260px; }
.profile-notice button { min-height:44px; padding:8px 14px; border:1px solid #137671; border-radius:8px; background:#fff; color:#12675f; font-weight:700; cursor:pointer; }
.provider-overview {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    align-items: center;
    gap: 24px;
    padding: 28px 0 20px;
    border-bottom: 1px solid var(--line);
}

.provider-header {
    display: grid;
    grid-template-columns: 112px minmax(0, 1fr);
    align-items: center;
    gap: 20px;
    min-width: 0;
}

.provider-header :deep(.user-avatar) {
    width: 112px;
    height: 112px;
    font-size: 32px;
}

.provider-identity {
    min-width: 0;
}

.provider-identity .eyebrow {
    margin: 0 0 5px;
}

.provider-header h1 {
    margin: 0;
    font-size: var(--aadi-text-page-title);
    font-weight: 700;
    line-height: 1.2;
    overflow-wrap: anywhere;
}

.provider-meta {
    margin: 7px 0 0;
    color: var(--muted);
    font-size: var(--aadi-text-body);
    line-height: 1.5;
    overflow-wrap: anywhere;
}

.provider-roles {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 7px;
    margin-top: 11px;
}

.provider-overview :deep(.profile-likes) {
    margin: 0;
}

.provider-overview :deep(.like-actions) {
    gap: 8px;
}
.profile-actions { display:flex; flex-wrap:wrap; align-items:flex-start; gap:12px; }
.profile-more { position:relative; }
.trust-score { display:flex; align-items:center; gap:7px; min-height:44px; color:var(--muted); font-size:13px; white-space:nowrap; }
.trust-score strong { color:var(--ink); font-variant-numeric:tabular-nums; }
.profile-more summary { display:flex; align-items:center; justify-content:center; width:44px; height:44px; border:1px solid var(--line); border-radius:50%; background:#fff; color:var(--ink); cursor:pointer; list-style:none; }
.more-dots { width:20px; height:20px; fill:currentColor; }
.profile-more summary::-webkit-details-marker { display:none; }
.profile-more-menu { position:absolute; z-index:20; right:0; top:calc(100% + 6px); width:240px; padding:6px; border:1px solid var(--line); border-radius:10px; background:#fff; box-shadow:0 12px 30px #193e3b20; }
.profile-more-menu :is(button,a) { display:block; width:100%; min-height:44px; padding:10px 12px; border:0; border-radius:6px; background:transparent; color:var(--ink); font:inherit; font-size:13px; font-weight:600; text-align:left; text-decoration:none; cursor:pointer; }
.profile-more-menu :is(button,a):hover { background:#eff5f1; }
.profile-dialog { width:min(600px, calc(100% - 32px)); max-height:calc(100dvh - 32px); padding:0; border:1px solid #dce7e4; border-radius:14px; background:#fff; color:#193e3b; box-shadow:0 24px 64px #193e3b30; overflow:auto; }
.profile-dialog::backdrop { background:#102a2870; }
.profile-dialog-content { padding:24px; }
.profile-dialog-content > header { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:16px; }
.profile-dialog-content > header h2 { margin:0; font-size:20px; font-weight:700; }
.profile-dialog-content > header button { width:44px; height:44px; flex:none; border:0; border-radius:8px; background:transparent; color:inherit; font-size:26px; cursor:pointer; }
.profile-dialog :deep(textarea) { width:100%; padding:10px 12px; border:1px solid #cbded9; border-radius:9px; font:inherit; }
.profile-dialog :deep(.city-search-panel) { max-width:100%; }
.profile-dialog :is(button,input,select,textarea,a):focus-visible { outline:2px solid #137671; outline-offset:2px; }
.dialog-notice { margin:0 0 16px; color:#244b42; line-height:1.5; }
.dialog-error { color:#a12828; }

.provider-about {
    padding: 22px 0 26px;
    border-bottom: 1px solid var(--line);
}

.provider-profile h2 {
    margin: 0;
    font-size: var(--aadi-text-heading);
    font-weight: 700;
    line-height: 1.3;
}

.provider-about p {
    max-width: 75ch;
    margin: 9px 0 0;
    color: var(--ink);
    line-height: 1.65;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}

.provider-about small {
    display: block;
    max-width: 75ch;
    margin-top: 12px;
    color: var(--muted);
    font-size: var(--aadi-text-small);
    line-height: 1.5;
}

.provider-listings {
    padding-top: 24px;
}
.portfolio-heading { display:flex; align-items:center; justify-content:space-between; gap:16px; }
.portfolio-add { display:inline-flex; align-items:center; justify-content:center; min-height:44px; padding:8px 14px; border:1px solid var(--line); border-radius:8px; color:var(--teal); font-size:13px; font-weight:700; }
.portfolio-intro { margin:8px 0 0; color:var(--muted); font-size:13px; }

.provider-tabs {
    display: flex;
    gap: 18px;
    margin: 12px 0 20px;
    overflow-x: auto;
    border-bottom: 1px solid var(--line);
    scrollbar-width: thin;
}

.provider-tabs a {
    display: inline-flex;
    flex: none;
    align-items: center;
    gap: 5px;
    min-height: 44px;
    padding: 10px 2px 9px;
    border: 0;
    border-bottom: 2px solid transparent;
    color: var(--muted);
    font-size: var(--aadi-text-body);
    font-weight: 600;
    text-decoration: none;
    white-space: nowrap;
}

.provider-tabs a span {
    color: inherit;
    font-size: var(--aadi-text-small);
    font-weight: 500;
}

.provider-tabs a[aria-current="page"] {
    border-bottom-color: var(--teal);
    color: var(--teal);
}

.provider-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 290px), 1fr));
    align-items: stretch;
    gap: 20px;
    margin: 20px 0 0;
}

.provider-listing {
    display: grid;
    grid-template-rows: auto 1fr;
    min-width: 0;
    overflow: hidden;
    border: 1px solid var(--line);
    border-radius: 12px;
    background: #fff;
}

.provider-photo {
    aspect-ratio: 1.58;
    min-width: 0;
    overflow: hidden;
    background: #e8eee6;
}

.provider-listing-content {
    display: flex;
    min-width: 0;
    flex-direction: column;
    align-items: flex-start;
    padding: 15px 16px 16px;
}

.provider-listing-content h3 {
    margin: 0;
    font-size: var(--aadi-text-body);
    font-weight: 700;
    line-height: 1.45;
    overflow-wrap: anywhere;
}

.provider-listing-content :deep(.listing-badges) {
    margin-top: 7px;
}

.provider-listing-status {
    margin: 8px 0 0;
    color: #875522;
    font-size: var(--aadi-text-small);
    line-height: 1.5;
}

.provider-listing-price {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    gap: 5px;
    margin: 12px 0 0;
    color: var(--muted);
    font-size: var(--aadi-text-small);
}

.provider-listing-price strong {
    color: var(--ink);
    font-size: var(--aadi-text-body);
    font-variant-numeric: tabular-nums;
    font-weight: 700;
}

.provider-listing-content :deep(.listing-view-button) {
    margin-top: 14px;
    border-radius: 8px !important;
}

.provider-empty {
    margin: 0;
    padding: 22px 0;
    color: var(--muted);
    border-top: 1px solid var(--line);
    line-height: 1.6;
}

.provider-pagination {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 18px;
    margin-top: 24px;
    color: var(--muted);
    font-size: var(--aadi-text-small);
}

.provider-pagination a {
    color: var(--teal);
    font-weight: 600;
    text-decoration: none;
}

.provider-profile :is(a, button, summary):focus-visible {
    outline: 2px solid var(--teal);
    outline-offset: 3px;
}

@media (max-width: 760px) {
    .provider-overview {
        grid-template-columns: minmax(0, 1fr);
        justify-items: start;
        gap: 17px;
        padding-top: 24px;
    }

    .provider-header {
        grid-template-columns: 88px minmax(0, 1fr);
        gap: 16px;
    }

    .provider-header :deep(.user-avatar) {
        width: 88px;
        height: 88px;
        font-size: 26px;
    }
}

@media (max-width: 520px) {
    .profile-dialog { width:calc(100% - 24px); max-height:calc(100dvh - 24px); }
    .profile-dialog-content { padding:20px; }
    .provider-profile {
        padding-top: 24px;
        padding-bottom: 48px;
    }

    .provider-grid {
        grid-template-columns: minmax(0, 1fr);
        gap: 16px;
    }

    .provider-tabs {
        gap: 16px;
    }
}
</style>
