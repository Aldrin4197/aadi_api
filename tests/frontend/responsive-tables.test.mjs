import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';

test('admin tables retain labelled details and sorting in mobile cards', async () => {
    const files = [
        ['Pages/Marketplace/Approvals.vue', 'Role &amp; status', 'Documents'],
        ['Pages/Admin/Tickets/Index.vue', 'Status', 'Requester'],
        ['Pages/Admin/Reports/Index.vue', 'Status', 'Reported account'],
        ['Pages/Admin/Users/Index.vue', 'Provider roles', 'Listings'],
        ['Pages/Admin/AadiPlus/Index.vue', 'Status', 'Valid until'],
    ];
    for (const [file, ...labels] of files) {
        const source = await readFile(new URL(`../../resources/js/${file}`, import.meta.url), 'utf8');
        assert.match(source, /table-wrap responsive-cards/);
        for (const label of labels) assert.ok(source.includes(`class="mobile-cell-label">${label}</span>`), `${file}: missing ${label}`);
        if (!file.includes('AadiPlus')) assert.match(source, /mobile-sort-label/);
    }
    const css = await readFile(new URL('../../resources/css/admin-ui.css', import.meta.url), 'utf8');
    assert.match(css, /@container \(max-width: 1100px\)[\s\S]*?responsive-cards tbody tr \{ display: grid/);
    assert.match(css, /responsive-cards \.sortable-th button \{ min-height: var\(--ds-control-h-lg\)/);
    assert.doesNotMatch(css, /max-height: 75vh/);
});

test('mobile listing cards disclose additional fields through inspection', async () => {
    const [table, preview] = await Promise.all([
        readFile(new URL('../../resources/js/Components/Admin/AdminListingsTable.vue', import.meta.url), 'utf8'),
        readFile(new URL('../../resources/js/Components/Admin/AdminListingPreview.vue', import.meta.url), 'utf8'),
    ]);
    assert.match(table, /avatar_url: item\.ownerAvatarUrl/);
    assert.match(table, /More details for \$\{item\.title\}[\s\S]*?@click="selected = item"/);
    assert.match(table, /td\.mobile-detail \{ display:none/);
    assert.match(table, /text-overflow:ellipsis; white-space:nowrap/);
    assert.match(table, /<ListingBadges :badges="item\.badges"/);
    assert.match(table, /grid-template-columns:repeat\(auto-fit, minmax\(min\(100%, 20rem\)/);
    assert.match(preview, /<dt>Views<\/dt>[\s\S]*?<dt>Saves<\/dt>/);
    assert.match(preview, /\/admin\/users\/\$\{owner\.id\}\/listings/);
});

test('listing count explanations remain available without crowding the summary', async () => {
    const table = await readFile(new URL('../../resources/js/Components/Admin/AdminListingsTable.vue', import.meta.url), 'utf8');
    assert.match(table, /<details><summary>About counts<\/summary>[\s\S]*?all-time marketplace detail views[\s\S]*?excluding API counters[\s\S]*?Saves are current/);
});

test('section tabs wrap instead of scrolling in admin and account workspaces', async () => {
    const [css, tickets, inbox] = await Promise.all([
        readFile(new URL('../../resources/css/admin-ui.css', import.meta.url), 'utf8'),
        readFile(new URL('../../resources/js/Pages/Admin/Tickets/Index.vue', import.meta.url), 'utf8'),
        readFile(new URL('../../resources/js/Components/Account/InboxNavigation.vue', import.meta.url), 'utf8'),
    ]);
    assert.match(css, /\.admin-shell \.tabs, \.marketplace \.workspace-tabs[\s\S]*?flex-wrap: wrap;[\s\S]*?overflow: visible/);
    assert.match(tickets, /class="tabs" role="tablist" aria-label="Support desk sections"/);
    assert.match(tickets, /class="tabs" role="tablist" aria-label="Ticket status"/);
    assert.match(inbox, /class="inbox-navigation workspace-tabs"/);
});

test('admin page titles omit subtitles and dashboard details stay readable', async () => {
    const [shell, dashboard] = await Promise.all([
        readFile(new URL('../../resources/css/shell.css', import.meta.url), 'utf8'),
        readFile(new URL('../../resources/js/Pages/Admin/Dashboard.vue', import.meta.url), 'utf8'),
    ]);
    assert.match(shell, /\.admin-shell \.admin-header :is\(\.page-sub, \.dash-subtitle\) \{ display: none; \}/);
    assert.match(dashboard, /<Link v-for="item in queue"[\s\S]*?:href="item\.href" class="panel queue-item"[\s\S]*?item\.hint[\s\S]*?format\(item\.value\)/);
    assert.match(dashboard, /class="primary-metrics"[\s\S]*?class="panel lead-card"[\s\S]*?lead\.value[\s\S]*?class="panel kpi"[\s\S]*?listings\.value[\s\S]*?class="secondary-metrics"/);
    assert.doesNotMatch(dashboard, />\s*(Primary|Secondary) metrics\s*</);
    assert.match(dashboard, /const secondary = computed\(\(\) => \['views', 'engagement'\]/);
    assert.match(dashboard, /<dl v-for="item in secondary"[\s\S]*?class="panel kpi"[\s\S]*?format\(item\.value\)[\s\S]*?change\(item\)[\s\S]*?item\.hint/);
    assert.match(dashboard, /\.queue-hint \{[^}]*overflow-wrap:anywhere/);
    assert.match(dashboard, /@media \(max-width:760px\)[\s\S]*?\.queue-list \{ grid-template-columns:1fr/);
});

test('listing inspection hides secondary details until requested', async () => {
    const preview = await readFile(new URL('../../resources/js/Components/Admin/AdminListingPreview.vue', import.meta.url), 'utf8');
    assert.match(preview, /<details class="inspection-details">[\s\S]*?<summary>[\s\S]*?Show more details/);
    assert.match(preview, /<details class="inspection-details">[\s\S]*?Description[\s\S]*?Features &amp; specifications[\s\S]*?Record details[\s\S]*?<\/details>/);
    assert.match(preview, /<\/details>[\s\S]*?<aside>[\s\S]*?inspection-price[\s\S]*?Owner/);
});

test('mobile user cards keep key identity and open account details', async () => {
    const users = await readFile(new URL('../../resources/js/Pages/Admin/Users/Index.vue', import.meta.url), 'utf8');
    assert.match(users, /More details for \$\{user\.name\}[\s\S]*?@click="openDetails\(user\)"/);
    assert.match(users, /class="user-card-open" :aria-label="`View details for \$\{user\.name\}`" aria-haspopup="dialog" @click="openDetails\(user\)"/);
    assert.match(users, /\.user-card-open \{ display:block; position:absolute; z-index:1; inset:0/);
    assert.match(users, /user-mobile-name[\s\S]*?text-overflow:ellipsis; white-space:nowrap/);
    assert.match(users, /user\[field\] && user\[field\] !== 'none'/);
    assert.match(users, /user-cards tbody \{ grid-template-columns:repeat\(auto-fit, minmax\(min\(100%, 20rem\)/);
    assert.match(users, /<Teleport v-if="selected"[\s\S]*?<dialog[\s\S]*?Email verification[\s\S]*?Joined[\s\S]*?Provider roles[\s\S]*?View listings/);
    assert.match(users, /@keydown\.esc\.stop\.prevent="detailsDialog\.close\(\)"/);
});

test('admin search stays visible while secondary filters collapse on narrow layouts', async () => {
    const component = await readFile(new URL('../../resources/js/Components/Admin/AdminFilters.vue', import.meta.url), 'utf8');
    assert.match(component, /<slot name="search" \/>/);
    assert.match(component, /:aria-expanded="expanded" :aria-controls="filtersId"/);
    assert.match(component, /@container \(max-width: 768px\)[\s\S]*?\.filter-extra:not\(\.expanded\) \{ display:none/);
    assert.match(component, /<slot name="feedback" \/>[\s\S]*?Reset filters/);
    const files = [
        'Components/Admin/AdminListingsTable.vue', 'Pages/Admin/Users/Index.vue',
        'Pages/Admin/Tickets/Index.vue', 'Pages/Admin/Reports/Index.vue',
        'Pages/Admin/AadiPlus/Index.vue', 'Pages/Admin/Wanted/Index.vue',
        'Pages/Marketplace/Approvals.vue',
    ];
    for (const file of files) {
        const source = await readFile(new URL(`../../resources/js/${file}`, import.meta.url), 'utf8');
        assert.match(source, /<template #search>[\s\S]*?type="search"/, file);
    }
    const reports = await readFile(new URL('../../resources/js/Pages/Admin/Reports/Index.vue', import.meta.url), 'utf8');
    assert.match(reports, /<template #feedback><p v-if="filterError"/);
});

test('provider records and listing cards keep theme-safe surfaces and disclose secondary actions', async () => {
    const [records, manage, layout] = await Promise.all([
        readFile(new URL('../../resources/js/Pages/Provider/Records.vue', import.meta.url), 'utf8'),
        readFile(new URL('../../resources/js/Pages/Marketplace/Manage.vue', import.meta.url), 'utf8'),
        readFile(new URL('../../resources/js/Layouts/AccountLayout.vue', import.meta.url), 'utf8'),
    ]);
    assert.match(records, /\.crm-stats div,\.crm-stats a,\.crm-panel \{[^}]*background:var\(--ds-bg-surface\)/);
    assert.match(records, /\.crm-stats span,\.crm-note,\.crm-panel p \{ color:var\(--ds-text-muted\)/);
    assert.match(layout, /page\.url\.startsWith\('\/provider\/records'\) \? 'Rentals and jobs'/);
    assert.match(manage, /<details class="listing-count-info">[\s\S]*?Detail views count/);
    assert.match(manage, /<details class="listing-more"[\s\S]*?More details and actions for \$\{item\.title\}[\s\S]*?Show on map[\s\S]*?setAvailability\(item\)[\s\S]*?Customers & payments[\s\S]*?Preview[\s\S]*?deleting=item/);
    assert.match(manage, /<ListingCard v-for="item in filtered"[\s\S]*?:listing="item"[\s\S]*?<template #actions>/);
    assert.match(manage, /market-card-media\) \{ position:absolute; top:8px; bottom:8px; left:8px; width:180px; aspect-ratio:auto/);
    assert.match(manage, /\.listing-more \{ position:absolute; top:8px; right:8px/);
    assert.match(manage, /@media \(max-width:700px\)[\s\S]*?market-card-media\) \{ position:relative; top:auto; bottom:auto; left:auto; width:100%; aspect-ratio:1\.55/);
    assert.match(manage, /@media \(max-width:700px\)[\s\S]*?market-card-media-badges\) \{ left:8px; right:auto/);
});

test('tenancy button controls its form and calendar keeps timezone at time entry', async () => {
    const [records, calendar] = await Promise.all([
        readFile(new URL('../../resources/js/Pages/Provider/Records.vue', import.meta.url), 'utf8'),
        readFile(new URL('../../resources/js/Pages/Account/Calendar.vue', import.meta.url), 'utf8'),
    ]);
    assert.match(records, /<button type="button" class="button" :aria-expanded="tenancyOpen" aria-controls="tenancy-form"/);
    assert.match(records, /v-show="tenancyOpen" id="tenancy-form"[\s\S]*?@submit\.prevent="create"/);
    assert.doesNotMatch(calendar, /Keep track of accepted requests|Accepted requests appear automatically|Choose another date or add a personal event/);
    assert.match(calendar, /Time \(optional, \{\{ timezone \}\}\)/);
});
