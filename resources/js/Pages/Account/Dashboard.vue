<script setup>
import { computed, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import AccountLayout from '@/Layouts/AccountLayout.vue';
import AccountPageHeader from '@/Components/Account/AccountPageHeader.vue';
import ListingImage from '@/Components/Marketplace/ListingImage.vue';
import { formatPrice } from '@/Components/Marketplace/comparison.mjs';
import { accountIcons } from '@/Components/Account/accountLinks.mjs';

const props = defineProps({
    inventory: { type: Array, default: () => [] },
    recentListings: { type: Array, default: () => [] },
    recordCounts: { type: Object, required: true },
    pendingRequests: { type: Number, default: 0 },
    upcomingRecords: { type: Array, default: () => [] },
    analyticsEnabled: { type: Boolean, default: false },
});

const page = usePage();
const activeService = ref('all');
const labels = { spaces: 'Properties', haul: 'Vehicles', raketeer: 'Services & rakets' };
const kinds = { viewing: 'Viewing', tenancy: 'Tenancy', rental: 'Vehicle rental', job: 'Service job' };
const money = cents => new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(cents / 100);
const roleIcons = { spaces: accountIcons.spaces, haul: accountIcons.haul, raketeer: accountIcons.raketeer };
const statusLabels = { none: 'Not applied', pending: 'Under review', approved: 'Approved', rejected: 'Needs attention' };
const totals = computed(() => props.inventory.reduce((sum, row) => ({
    total: sum.total + row.total,
    published: sum.published + row.published,
    drafts: sum.drafts + row.drafts,
}), { total: 0, published: 0, drafts: 0 }));
const publishedShare = computed(() => totals.value.total ? Math.round(totals.value.published / totals.value.total * 100) : 0);
const serviceTabs = computed(() => [
    { key: 'all', label: 'All listings', count: totals.value.total },
    ...props.inventory.map(row => ({
        key: row.service,
        label: labels[row.service] || row.service,
        count: row.total,
    })),
]);
const visibleRecentListings = computed(() => activeService.value === 'all'
    ? props.recentListings
    : props.recentListings.filter(item => item.service === activeService.value));

function roleUrl(row) {
    return row.roleStatus === 'approved'
        ? `/my-listings/${row.service}/new`
        : `/provider-applications/${row.service}`;
}

function roleAction(row) {
    return ({
        approved: 'Add listing',
        pending: 'View status',
        rejected: 'Update application',
        none: 'Apply',
    })[row.roleStatus] || 'View application';
}
</script>

<template>
    <AccountLayout themeable>
        <Head title="My dashboard" />
        <main class="account-page account-dashboard">
            <AccountPageHeader
                :title="`Welcome, ${page.props.auth.user.name.split(' ')[0]}.`"
                description="Your listings, provider roles, and account in one place."
            >
                <Link href="/my-listings" class="button primary">Manage listings <span aria-hidden="true">→</span></Link>
            </AccountPageHeader>

            <section class="overview" aria-label="Current overview">
                <article class="lead">
                    <p class="lead-label">Published listings · current</p>
                    <div class="lead-main">
                        <strong>{{ totals.published }}</strong>
                        <span class="lead-share" :aria-label="`${totals.published} of ${totals.total} listings are published`">
                            <i :style="{ width: publishedShare + '%' }" />
                        </span>
                    </div>
                    <p class="lead-caption">{{ totals.total ? `${publishedShare}% of your listings are visible to customers` : 'No listings yet' }}</p>
                    <dl class="lead-sub">
                        <div><dt>All listings</dt><dd>{{ totals.total }}</dd></div>
                        <div><dt>Drafts</dt><dd>{{ totals.drafts }}</dd></div>
                        <div><dt>Payments recorded</dt><dd>{{ money(recordCounts.recordedCents) }}</dd><dd class="hint">All time, entered by you</dd></div>
                    </dl>
                </article>
                <div class="kpis">
                    <Link class="kpi" href="/requests?tab=received"><span>Pending requests</span><strong>{{ pendingRequests }}</strong></Link>
                    <Link class="kpi" href="/provider/records?status=viewings"><span>Scheduled viewings</span><strong>{{ recordCounts.viewings }}</strong></Link>
                    <Link class="kpi" href="/provider/records?status=current"><span>Current rentals &amp; jobs</span><strong>{{ recordCounts.current }}</strong></Link>
                </div>
            </section>

            <div class="dashboard-main">
            <section class="dashboard-section dashboard-work" aria-labelledby="work-title">
                <header class="dashboard-section-heading"><h2 id="work-title">Next scheduled starts</h2><Link href="/provider/records" class="text-button">Open rentals &amp; jobs →</Link></header>
                <ul v-if="upcomingRecords.length" class="dashboard-upcoming">
                    <li v-for="record in upcomingRecords" :key="record.id">
                        <Link :href="`/provider/records?service=${record.service}&listing=${record.listingId}`">
                            <span><strong>{{ record.listingTitle }}</strong><small>{{ kinds[record.kind] }} · {{ labels[record.service] }}</small></span>
                            <time :datetime="record.start">{{ record.start }}</time>
                        </Link>
                    </li>
                </ul>
                <p v-else class="dashboard-note">No scheduled starts from today onward.</p>
                <p class="dashboard-note">{{ recordCounts.upcoming }} upcoming {{ recordCounts.upcoming === 1 ? 'record' : 'records' }} start after today and include viewings. Payments are entered by you, not processed or verified by Aadi.</p>
            </section>

            <section class="dashboard-section" aria-labelledby="recent-listings-title">
                <header class="dashboard-section-heading">
                    <h2 id="recent-listings-title">Recent listings</h2>
                    <Link href="/my-listings" class="text-button">View all listings →</Link>
                </header>

                <nav class="workspace-tabs dashboard-tabs" aria-label="Filter recent listings by category">
                    <button
                        v-for="tab in serviceTabs"
                        :key="tab.key"
                        type="button"
                        :aria-pressed="activeService === tab.key"
                        @click="activeService = tab.key"
                    >
                        {{ tab.label }} <span>{{ tab.count }}</span>
                    </button>
                </nav>

                <div v-if="visibleRecentListings.length" class="dashboard-recent-list">
                    <Link
                        v-for="item in visibleRecentListings"
                        :key="item.service + item.id"
                        :href="`/offers/${item.service}/${item.id}`"
                        class="dashboard-recent-row"
                    >
                        <div class="account-recent-photo">
                            <ListingImage :src="item.photos?.[0]" :alt="item.title" :service="item.service" />
                        </div>
                        <div class="dashboard-recent-copy">
                            <strong>{{ item.title }}</strong>
                            <span>{{ labels[item.service] }}</span>
                            <span v-if="item.analytics">{{ item.analytics.views7Days }} detail views in 7 days · {{ item.analytics.currentSaves }} current saves</span>
                        </div>
                        <div class="dashboard-recent-detail">
                            <span class="dashboard-status" :class="{ 'is-published': item.status === 'active' }">
                                {{ item.status === 'active' ? 'Published' : item.status }}
                            </span>
                            <span class="dashboard-recent-price">
                                {{ formatPrice(item.price) }} <small>/ {{ item.priceUnit }}</small>
                            </span>
                        </div>
                    </Link>
                </div>
                <div v-else class="dashboard-empty">
                    <h3>{{ totals.total ? 'No recent listings in this category.' : 'Your next listing starts here.' }}</h3>
                    <p v-if="totals.total">There are no recent listings in this category. Browse all your listings to see the rest.</p>
                    <p v-else>Apply for a provider role to offer a property, vehicle, or local service. Already approved? Add your first listing from My listings.</p>
                    <Link v-if="totals.total" href="/my-listings" class="text-button">View all listings →</Link>
                    <Link v-else href="/become-provider" class="button">Manage provider roles</Link>
                </div>
                <p v-if="!analyticsEnabled" class="dashboard-note">Listing views and saves are an Aadi Plus perk.</p>
            </section>
            </div>

            <div class="dashboard-lower">
                <section class="dashboard-section" aria-labelledby="provider-roles-title">
                    <header class="dashboard-section-heading">
                        <h2 id="provider-roles-title">Provider roles</h2>
                        <Link href="/become-provider" class="text-button">Manage roles →</Link>
                    </header>
                    <div v-for="row in inventory" :key="row.service" class="dashboard-role-row">
                        <div class="dashboard-role-identity">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path :d="roleIcons[row.service]" /></svg>
                            <div>
                                <strong>{{ labels[row.service] }}</strong>
                                <span class="dashboard-status" :class="`is-${row.roleStatus}`">
                                    {{ statusLabels[row.roleStatus] || row.roleStatus }}
                                </span>
                            </div>
                        </div>
                        <Link :href="roleUrl(row)" class="button" :class="{ primary: row.roleStatus === 'approved' }">
                            {{ roleAction(row) }} <span aria-hidden="true">→</span>
                        </Link>
                    </div>
                    <p class="dashboard-note">Each provider role is reviewed separately.</p>
                </section>

                <section class="dashboard-settings" aria-labelledby="account-settings-title">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path :d="accountIcons.settings" /></svg>
                    <div>
                        <h2 id="account-settings-title">Account settings</h2>
                        <p>Manage your name, email, password, and account preferences.</p>
                        <Link href="/settings" class="button">Open settings <span aria-hidden="true">→</span></Link>
                    </div>
                </section>
            </div>
        </main>
    </AccountLayout>
</template>

<style scoped>
.account-dashboard {
    max-width: 1440px;
}

.dashboard-main {
    display: grid;
    grid-template-columns: minmax(0, .8fr) minmax(0, 1.2fr);
    gap: var(--ds-space-4);
    align-items: start;
}

.dashboard-main > .dashboard-section,
.dashboard-lower > .dashboard-section,
.dashboard-settings {
    min-width: 0;
    padding: var(--ds-space-4);
    border: 0;
    border-radius: var(--ds-radius-lg);
    background: var(--ds-bg-surface);
}

.overview {
    display: grid;
    grid-template-columns: minmax(0, 2fr) minmax(0, 1fr);
    gap: var(--ds-space-4);
    margin-bottom: var(--ds-space-5);
}

.lead,
.kpi {
    border: 0;
    border-radius: var(--ds-radius-lg);
    background: var(--ds-bg-subtle);
    color: var(--ds-text);
}

.lead {
    display: grid;
    align-content: start;
    gap: var(--ds-space-3);
    padding: var(--ds-space-4);
}

.lead-label,
.kpi > span {
    margin: 0;
    color: var(--ds-text-muted);
    font-size: var(--aadi-text-small);
    font-weight: 500;
}

.lead-main {
    display: flex;
    align-items: center;
    gap: var(--ds-space-5);
}

.lead-main > strong {
    color: var(--ds-text-strong);
    font-size: var(--aadi-type-title);
    font-variant-numeric: tabular-nums;
    font-weight: 600;
    line-height: 1;
}

.lead-share {
    flex: 1;
    height: 6px;
    overflow: hidden;
    border-radius: 3px;
    background: var(--ds-bg-subtle);
}

.lead-share i {
    display: block;
    height: 100%;
    border-radius: 3px;
    background: var(--ds-accent);
}

.lead-caption {
    margin: 0;
    color: var(--ds-text-muted);
    font-size: var(--aadi-text-small);
}

.lead-sub {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: var(--ds-space-4);
    margin: var(--ds-space-2) 0 0;
    padding-top: var(--ds-space-4);
    border-top: 1px solid var(--ds-divider);
}

.lead-sub dt {
    color: var(--ds-text-muted);
    font-size: var(--aadi-text-small);
}

.lead-sub dd {
    margin: 4px 0 0;
    color: var(--ds-text-strong);
    font-size: var(--aadi-type-heading);
    font-variant-numeric: tabular-nums;
    font-weight: 600;
    overflow-wrap: anywhere;
}

.lead-sub dd.hint {
    margin-top: 2px;
    color: var(--ds-text-muted);
    font-size: var(--aadi-type-caption);
    font-weight: 400;
}

.kpis {
    display: grid;
    gap: var(--ds-space-3);
}

.kpi {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: var(--ds-space-3);
    min-height: 72px;
    padding: var(--ds-space-3) var(--ds-space-4);
    text-decoration: none;
    transition: background-color .16s var(--ds-ease), transform .16s var(--ds-ease);
}

.kpi > strong {
    color: var(--ds-text-strong);
    font-size: var(--aadi-type-heading);
    font-variant-numeric: tabular-nums;
    font-weight: 600;
}

.kpi:active { transform: scale(.98); }

@media (hover: hover) and (pointer: fine) {
    .kpi:hover { background: var(--ds-bg-hover); }
}

.dashboard-role-identity > svg,
.dashboard-settings > svg {
    width: 20px;
    height: 20px;
    flex: none;
    fill: none;
    stroke: var(--ds-accent);
    stroke-width: 1.6;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.dashboard-section-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 8px;
}

.dashboard-work {
    margin-bottom: 0;
}

.dashboard-upcoming small { color: var(--muted); font-size: var(--aadi-text-small); }
.dashboard-upcoming { list-style: none; margin: 0; padding: 0; }
.dashboard-upcoming li + li { border-top: 1px solid var(--ds-divider); }
.dashboard-upcoming a { display: flex; justify-content: space-between; gap: 16px; padding: 12px 0; color: var(--ink); text-decoration: none; }
.dashboard-upcoming a > span { display: grid; gap: 4px; min-width: 0; overflow-wrap: anywhere; }
.dashboard-upcoming time { flex: none; color: var(--muted); font-size: var(--aadi-text-small); }

.dashboard-section h2,
.dashboard-settings h2 {
    margin: 0;
    font-size: var(--aadi-text-heading);
    font-weight: 600;
    line-height: 1.3;
}

.dashboard-section-heading .text-button {
    display: inline-flex;
    align-items: center;
    min-height: 44px;
    font-weight: 500;
    text-decoration: none;
}

.dashboard-tabs {
    margin-bottom: 4px;
}

.dashboard-recent-row {
    display: grid;
    grid-template-columns: 64px minmax(0, 1fr) auto;
    align-items: center;
    gap: var(--ds-space-3);
    padding: var(--ds-space-3) 0;
    color: var(--ink);
    text-decoration: none;
    position: relative;
}

.dashboard-recent-row::after {
    position: absolute;
    right: 0;
    bottom: 0;
    left: calc(64px + var(--ds-space-3));
    border-bottom: 1px solid var(--ds-divider);
    content: "";
}
.dashboard-recent-row:last-child::after { display: none; }

.dashboard-recent-row .account-recent-photo {
    width: 64px;
    height: 60px;
    margin: 0;
    border-radius: 8px;
}

.dashboard-recent-copy {
    display: grid;
    min-width: 0;
    gap: 5px;
}

.dashboard-recent-copy strong {
    overflow-wrap: anywhere;
    font-size: var(--aadi-text-body);
}

.dashboard-recent-copy > span {
    color: var(--muted);
    font-size: var(--aadi-text-small);
}

.dashboard-recent-detail {
    display: grid;
    justify-items: end;
    gap: 6px;
    text-align: right;
}

.dashboard-status {
    display: inline-flex;
    align-items: center;
    width: fit-content;
    min-height: 24px;
    padding: 3px 8px;
    border-radius: 5px;
    background: var(--ds-bg-subtle);
    color: var(--ds-text-muted);
    font-size: var(--aadi-type-caption);
    font-weight: 500;
    line-height: 1.4;
}

.dashboard-status.is-published,
.dashboard-status.is-approved {
    background: var(--ds-good-bg);
    color: var(--ds-good);
}

.dashboard-status.is-pending {
    background: var(--ds-warn-bg);
    color: var(--ds-warn-text);
}

.dashboard-status.is-rejected {
    background: var(--ds-warn-soft);
    color: var(--ds-danger);
}

.dashboard-recent-price {
    font-size: var(--aadi-text-body);
    font-variant-numeric: tabular-nums;
    font-weight: 500;
    white-space: nowrap;
}

.dashboard-recent-price small {
    color: var(--muted);
    font-size: var(--aadi-text-small);
    font-weight: 400;
}

.dashboard-empty {
    padding: 24px 0;
    border-top: 1px solid var(--line);
}

.dashboard-empty h3 {
    margin: 0;
    font-size: var(--aadi-text-subheading);
    font-weight: 600;
}

.dashboard-empty p,
.dashboard-note,
.dashboard-settings p {
    color: var(--muted);
    font-size: var(--aadi-text-body);
    line-height: 1.6;
}

.dashboard-empty p {
    max-width: 58ch;
    margin: 7px 0 14px;
}

.dashboard-lower {
    display: grid;
    grid-template-columns: minmax(0, 1.35fr) minmax(260px, .65fr);
    gap: var(--ds-space-4);
    margin-top: var(--ds-space-4);
}

.dashboard-role-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 13px 0;
}
.dashboard-role-row + .dashboard-role-row { border-top: 1px solid var(--ds-divider); }

.dashboard-role-identity {
    display: flex;
    min-width: 0;
    align-items: center;
    gap: 12px;
}

.dashboard-role-identity > div {
    display: grid;
    justify-items: start;
    gap: 5px;
}

.dashboard-role-identity strong {
    font-size: var(--aadi-text-body);
}

.dashboard-note {
    margin: 12px 0 0;
    font-size: var(--aadi-text-small);
}

.dashboard-settings {
    display: flex;
    align-items: flex-start;
    gap: 14px;
}

.dashboard-settings p {
    margin: 8px 0 14px;
}

.account-dashboard :is(a, button):focus-visible {
    outline: 2px solid var(--ds-focus);
    outline-offset: 3px;
}

@media (max-width: 900px) {
    .overview {
        grid-template-columns: minmax(0, 1fr);
    }

    .dashboard-main,
    .dashboard-lower {
        grid-template-columns: minmax(0, 1fr);
        gap: 24px;
    }

}

@media (max-width: 600px) {
    .overview {
        margin-bottom: var(--ds-space-5);
    }

    .lead {
        padding: var(--ds-space-4);
    }

    .lead-main > strong {
        font-size: var(--aadi-type-title);
    }

    .lead-sub {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .dashboard-section-heading {
        align-items: flex-start;
    }

    .dashboard-section-heading .text-button {
        font-size: var(--aadi-type-caption);
        text-align: right;
    }

    .dashboard-recent-row {
        grid-template-columns: 54px minmax(0, 1fr);
        gap: var(--ds-space-3);
    }
    .dashboard-recent-row::after { left: calc(54px + var(--ds-space-3)); }

    .dashboard-recent-row .account-recent-photo {
        width: 54px;
        height: 54px;
    }

    .dashboard-recent-detail {
        grid-column: 2;
        grid-template-columns: auto 1fr;
        align-items: center;
        justify-items: start;
        gap: 8px;
        text-align: left;
    }

    .dashboard-recent-price {
        font-size: var(--aadi-text-small);
    }

    .dashboard-role-row {
        align-items: flex-start;
        flex-direction: column;
    }
}
</style>
