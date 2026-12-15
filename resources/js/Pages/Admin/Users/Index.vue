<script setup>
import { computed, nextTick, onBeforeUnmount, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import UserAvatar from '@/Components/Account/UserAvatar.vue';
import RoleStatusBadge from '@/Components/Admin/RoleStatusBadge.vue';
import SortableTh from '@/Components/Admin/SortableTh.vue';
import AdminFilters from '@/Components/Admin/AdminFilters.vue';
import AdminPagination from '@/Components/Admin/AdminPagination.vue';
import { useAdminTable } from '@/composables/useAdminTable';
import { useTableView } from '@/composables/useTableView';
import ViewToggle from '@/Components/Admin/ViewToggle.vue';
import AccountSettingsDrawer from '@/Components/Admin/AccountSettingsDrawer.vue';
import AccountPlusControls from '@/Components/Admin/AccountPlusControls.vue';
import AadiPlusBadge from '@/Components/Badges/AadiPlusBadge.vue';

const { wrap, view, setView, narrow, isCards } = useTableView();

const props = defineProps({
    users: Object,
    filters: { type: Object, default: () => ({}) },
    sort: String,
    dir: String,
    summary: { type: Object, default: () => ({}) },
    restrictionReasons: { type: Object, default: () => ({}) },
    deletionReasons: { type: Object, default: () => ({}) },
});

const keys = ['q', 'role', 'roleStatus', 'listings', 'email', 'account'];
const { state, visit, search, sortBy, reset } = useAdminTable('/admin/users', {
    q: props.filters.q || '', role: props.filters.role || '', roleStatus: props.filters.roleStatus || '',
    listings: props.filters.listings || '', email: props.filters.email || '', account: props.filters.account || '', sort: props.sort, dir: props.dir,
});
const active = computed(() => keys.some(key => state[key] !== ''));
const roles = [['landlord_status', 'spaces'], ['vehicle_owner_status', 'haul'], ['service_provider_status', 'raketeer']];
const countIcons = [
    ['listings_count', 'm3 11 9-8 9 8M5 9v12h14V9M9 21v-8h6v8', 'properties'],
    ['vehicle_listings_count', 'M3 5h12v12H3zM15 9h4l3 4v4h-7M5 17v3h3v-3M17 17v3h3v-3', 'vehicles'],
    ['service_listings_count', 'M3 7h18v14H3zM8 7V3h8v4M3 12l9 4 9-4', 'rakets'],
];
const dateText = value => new Date(value).toLocaleDateString('en-PH', { year: 'numeric', month: 'short', day: 'numeric' });
const listingTotal = user => (user.listings_count || 0) + (user.vehicle_listings_count || 0) + (user.service_listings_count || 0);
const selected = ref(null);
const hasPending = user => roles.some(([field]) => user[field] === 'pending');
const accountState = user => user.deletion_scheduled_for ? { key: 'deleting', label: 'Scheduled for deletion' }
    : user.restricted ? { key: 'off', label: user.restriction_type === 'locked' ? 'Locked' : 'Disabled' }
        : { key: 'active', label: 'Active' };
const roleCount = user => roles.filter(([field]) => user[field] === 'approved').length;
// Read the managed account from the current page so the drawer reflects each save.
const managingId = ref(null);
const managing = computed(() => props.users.data.find(user => user.id === managingId.value) || null);
let manageTrigger = null;
async function manage(user) {
    manageTrigger = selected.value ? detailsTrigger : document.activeElement;
    if (selected.value) {
        closeDetails();
        await nextTick();
        detailsTrigger?.focus();
    }
    managingId.value = user.id;
}
async function closeManage() {
    managingId.value = null;
    await nextTick();
    if (manageTrigger?.isConnected) manageTrigger.focus();
    manageTrigger = null;
}
const detailsDialog = ref(null);
let previousOverflow = null;
let detailsTrigger = null;
async function openDetails(user) {
    if (selected.value) return;
    detailsTrigger = document.activeElement;
    selected.value = user;
    await nextTick();
    if (!detailsDialog.value) return;
    previousOverflow = document.body.style.overflow;
    detailsDialog.value.showModal();
    document.body.style.overflow = 'hidden';
}
function closeDetails() {
    if (previousOverflow !== null) document.body.style.overflow = previousOverflow;
    previousOverflow = null;
    selected.value = null;
}
onBeforeUnmount(() => { if (previousOverflow !== null) document.body.style.overflow = previousOverflow; });
</script>

<template>
    <Head title="Users — Admin" />
    <AdminLayout themeable>
        <template #header><h1 class="page-title">Users</h1></template>

        <div class="users-summary">
            <div><strong>{{ (summary.total ?? 0).toLocaleString() }}</strong><span>Accounts</span></div>
            <div><strong>{{ (summary.providers ?? 0).toLocaleString() }}</strong><span>With an approved role</span></div>
            <Link href="/admin/approvals" class="is-attention" :class="{ quiet: !summary.pending }"><strong>{{ (summary.pending ?? 0).toLocaleString() }}</strong><span>Awaiting approval →</span></Link>
        </div>

        <AdminFilters :active="active" :summary="`${users.total.toLocaleString()} ${users.total === 1 ? 'account' : 'accounts'} found`" @reset="reset(keys)">
            <template #search><label class="grow">Search<input v-model="state.q" type="search" placeholder="Name or email" maxlength="150" @input="search" /></label></template>
            <label>Provider role
                <select v-model="state.role" @change="visit()"><option value="">Any role</option><option value="spaces">Property</option><option value="haul">Vehicle</option><option value="raketeer">Raket</option></select>
            </label>
            <label>Role status
                <select v-model="state.roleStatus" @change="visit()"><option value="">Any status</option><option value="approved">Approved</option><option value="pending">Pending</option><option value="rejected">Rejected</option><option value="none">Not applied</option></select>
            </label>
            <label>Listings
                <select v-model="state.listings" @change="visit()"><option value="">Any</option><option value="with">Has listings</option><option value="without">No listings</option></select>
            </label>
            <label>Email
                <select v-model="state.email" @change="visit()"><option value="">Any</option><option value="verified">Verified</option><option value="unverified">Unverified</option></select>
            </label>
            <label>Account
                <select v-model="state.account" @change="visit()"><option value="">Any</option><option value="active">Active</option><option value="restricted">Locked or disabled</option><option value="deleting">Scheduled for deletion</option><option value="plus">Aadi Plus</option></select>
            </label>
        </AdminFilters>

        <div v-if="!narrow" class="table-view-bar"><ViewToggle :model-value="view" @update:model-value="setView" /></div>
        <div ref="wrap" class="table-wrap responsive-cards user-cards" :class="{ 'is-cards': isCards }">
            <p class="mobile-sort-label">Sort users</p>
            <table>
                <thead>
                    <tr>
                        <SortableTh column="name" :sort="state.sort" :dir="state.dir" @sort="sortBy($event)">User</SortableTh>
                        <SortableTh column="roles" :sort="state.sort" :dir="state.dir" @sort="sortBy($event, 'desc')">Provider roles</SortableTh>
                        <SortableTh column="listings" :sort="state.sort" :dir="state.dir" @sort="sortBy($event, 'desc')">Listings</SortableTh>
                        <SortableTh column="joined" :sort="state.sort" :dir="state.dir" @sort="sortBy($event, 'desc')">Joined</SortableTh>
                        <th scope="col"><span class="sr-only">Action</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="user in users.data" :key="user.id" class="user-row">
                        <td class="card-primary">
                            <button type="button" class="user-card-open" :aria-label="`View details for ${user.name}`" aria-haspopup="dialog" @click="openDetails(user)"></button>
                            <div class="user-identity">
                                <UserAvatar :user="user" />
                                <div>
                                    <strong class="desktop-name">{{ user.name }}<AadiPlusBadge :active="user.aadiPlus" variant="icon" size="sm" /><span v-if="user.is_admin" class="tag admin">Admin</span><span v-if="accountState(user).key !== 'active'" class="account-state" :data-state="accountState(user).key">{{ accountState(user).label }}</span></strong>
                                    <span class="user-mobile-name" :title="user.name">{{ user.name }}</span>
                                    <span class="email"><span class="email-text" :title="user.email">{{ user.email }}</span>
                                        <svg v-if="user.email_verified_at" class="mail-state ok" viewBox="0 0 24 24" role="img" aria-label="Email verified"><title>Email verified</title><path d="M5 12.5l4.2 4.2L19 7" /></svg>
                                        <svg v-else class="mail-state warn" viewBox="0 0 24 24" role="img" aria-label="Email not verified"><title>Email not verified</title><path d="M12 8v5m0 3.5h.01" /></svg>
                                    </span>
                                    <div class="user-mobile-summary">
                                        <span class="user-listing-total">{{ listingTotal(user) }} {{ listingTotal(user) === 1 ? 'listing' : 'listings' }}</span>
                                        <div class="user-mobile-badges">
                                            <span v-if="user.is_admin" class="tag admin">Admin</span>
                                            <template v-for="[field, service] in roles" :key="field">
                                                <RoleStatusBadge v-if="user[field] && user[field] !== 'none'" compact :service="service" :status="user[field]" />
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="user-face">
                                <div class="user-face-top">
                                    <span class="account-state" :data-state="accountState(user).key">{{ accountState(user).label }}</span>
                                    <span v-if="user.is_admin" class="tag admin">Admin</span>
                                    <button type="button" class="user-mobile-more" :aria-label="`More details for ${user.name}`" aria-haspopup="dialog" @click="openDetails(user)"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="5" cy="12" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="19" cy="12" r="1.5"/></svg></button>
                                </div>
                                <div class="user-face-who">
                                    <UserAvatar :user="user" />
                                    <div>
                                        <span class="user-mobile-name" :title="user.name">{{ user.name }}</span>
                                        <span class="email"><span class="email-text" :title="user.email">{{ user.email }}</span>
                                            <svg v-if="user.email_verified_at" class="mail-state ok" viewBox="0 0 24 24" role="img" aria-label="Email verified"><title>Email verified</title><path d="M5 12.5l4.2 4.2L19 7" /></svg>
                                            <svg v-else class="mail-state warn" viewBox="0 0 24 24" role="img" aria-label="Email not verified"><title>Email not verified</title><path d="M12 8v5m0 3.5h.01" /></svg>
                                        </span>
                                    </div>
                                </div>
                                <div class="user-mobile-badges">
                                    <template v-for="[field, service] in roles" :key="field">
                                        <RoleStatusBadge v-if="user[field] && user[field] !== 'none'" compact :service="service" :status="user[field]" />
                                    </template>
                                    <AadiPlusBadge :active="user.aadiPlus" variant="icon" size="sm" />
                                    <span v-if="!roleCount(user) && !hasPending(user)" class="user-no-role">No provider role</span>
                                </div>
                                <dl class="user-face-stats">
                                    <div v-for="[key, path, label] in countIcons" :key="key"><dt><svg viewBox="0 0 24 24" aria-hidden="true"><path :d="path" /></svg>{{ label }}</dt><dd>{{ user[key] || 0 }}</dd></div>
                                </dl>
                                <div class="user-face-foot">
                                    <span>Joined {{ dateText(user.created_at) }}</span>
                                    <button type="button" class="btn user-manage" :aria-label="`Manage ${user.name}`" aria-haspopup="dialog" @click="manage(user)">Manage</button>
                                </div>
                            </div>
                        </td>
                        <td class="mobile-detail"><span class="mobile-cell-label">Provider roles</span><div class="user-roles"><RoleStatusBadge v-for="[field, service] in roles" :key="field" compact :service="service" :status="user[field] || 'none'" /></div></td>
                        <td class="mobile-detail">
                            <span class="mobile-cell-label">Listings</span>
                            <div class="counts" :title="`${user.listings_count || 0} properties, ${user.vehicle_listings_count || 0} vehicles, ${user.service_listings_count || 0} rakets`">
                                <strong>{{ listingTotal(user) }}</strong>
                                <span v-for="[key, path, label] in countIcons" :key="key" class="count" :class="{ zero: !user[key] }">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path :d="path" /></svg>{{ user[key] || 0 }}<span class="sr-only"> {{ label }}</span>
                                </span>
                            </div>
                        </td>
                        <td class="nowrap mobile-detail"><span class="mobile-cell-label">Joined</span>{{ dateText(user.created_at) }}</td>
                        <td class="user-actions card-action mobile-detail">
                            <button type="button" class="icon-action" :aria-label="`Manage account for ${user.name}`" :title="`Manage ${user.name}'s account`" aria-haspopup="dialog" @click="manage(user)">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/></svg>
                            </button>
                            <Link :href="`/admin/users/${user.id}/listings`" class="icon-action" :aria-label="`View listings for ${user.name}`" :title="`View ${user.name}'s listings`">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01" /></svg>
                            </Link>
                        </td>
                    </tr>
                    <tr v-if="!users.data.length" class="user-empty"><td colspan="5" class="empty">No users match these filters.<button v-if="active" type="button" class="btn btn-quiet" @click="reset(keys)">Reset filters</button></td></tr>
                </tbody>
            </table>
        </div>
        <AdminPagination :paginator="users" label="User pages" />
        <Teleport v-if="selected" to=".admin-shell">
            <dialog ref="detailsDialog" class="user-details" aria-labelledby="user-details-title" @keydown.esc.stop.prevent="detailsDialog.close()" @close="closeDetails">
                <header class="user-details-header">
                    <UserAvatar :user="selected" />
                    <div><h2 id="user-details-title">{{ selected.name }}</h2><p>{{ selected.email }}</p></div>
                    <button type="button" class="user-details-close" aria-label="Close user details" autofocus @click="detailsDialog.close()">×</button>
                </header>
                <div class="user-details-body">
                    <p v-if="selected.is_admin"><span class="tag admin">Admin</span></p>
                    <dl>
                        <dt>Account status</dt><dd><span class="account-state" :data-state="accountState(selected).key">{{ accountState(selected).label }}</span></dd>
                        <dt>Aadi Plus</dt><dd class="plus-value"><AadiPlusBadge v-if="selected.aadiPlus" :active="true" variant="icon" size="sm" />{{ selected.aadiPlus ? `Until ${selected.aadi_plus_until?.slice(0, 10)}` : 'Not active' }}</dd>
                        <dt>Email verification</dt><dd>{{ selected.email_verified_at ? 'Verified' : 'Not verified' }}</dd>
                        <dt>Joined</dt><dd>{{ dateText(selected.created_at) }}</dd>
                        <dt>Listings</dt><dd>{{ countIcons.map(([key, , label]) => `${selected[key] || 0} ${label}`).join(' · ') }}</dd>
                    </dl>
                    <h3>Provider roles</h3>
                    <div class="user-details-roles"><RoleStatusBadge v-for="[field, service] in roles" :key="field" :service="service" :status="selected[field] || 'none'" /></div>
                    <Link v-if="hasPending(selected)" :href="`/admin/approvals?status=pending&q=${encodeURIComponent(selected.email)}`" class="user-details-pending">
                        <span>Applying for a provider role</span><span aria-hidden="true">Review application →</span>
                    </Link>
                    <div class="user-details-actions">
                        <button type="button" class="btn btn-primary" aria-haspopup="dialog" @click="manage(selected)">Manage account</button>
                        <Link :href="`/admin/users/${selected.id}/listings`" class="btn">View listings</Link>
                        <Link :href="`/providers/${selected.id}`" class="btn">Public profile ↗</Link>
                    </div>
                </div>
            </dialog>
        </Teleport>
        <AccountSettingsDrawer v-if="managing" open :owner="managing" :restriction-reasons="restrictionReasons" :deletion-reasons="deletionReasons" :history="managing.history || []" @close="closeManage">
            <template #plus><AccountPlusControls :key="managing.id" :owner="managing" /></template>
        </AccountSettingsDrawer>
    </AdminLayout>
</template>

<style scoped>
.users-summary { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:12px; margin-bottom:16px; }
.users-summary > * { color:var(--ds-text); display:flex; flex-direction:column; gap:2px; padding:14px var(--ds-space-4); background:var(--ds-bg-surface); border:1px solid var(--ds-border); border-radius:var(--ds-radius-lg); }
.users-summary strong { font-size:var(--aadi-type-heading); line-height:1.1; letter-spacing:-.02em; }
.users-summary span { font-size:var(--aadi-type-caption); color:var(--ds-text-muted); }
.users-summary .is-attention { border-color:var(--ds-warn-border); background:var(--ds-warn-soft); }
.users-summary .is-attention.quiet { border-color:var(--ds-border); background:var(--ds-bg-surface); }
.users-summary .is-attention span { color:var(--ds-warn-text); font-weight:700; }
.users-summary .is-attention.quiet span { color:var(--ds-text-muted); }
.user-identity { display:flex; align-items:center; gap:12px; min-width:230px; }
.user-identity strong { display:flex; align-items:center; gap:8px; font-weight:700; }
.user-identity .email { display:flex; align-items:center; gap:6px; color:var(--ds-text-muted); font-size:var(--aadi-type-caption); margin-top:2px; overflow-wrap:anywhere; }
.mail-state { width:var(--aadi-icon-size); height:var(--aadi-icon-size); flex-shrink:0; fill:none; stroke-width:3; stroke-linecap:round; stroke-linejoin:round; }
.mail-state.ok { stroke:var(--ds-good); }
.mail-state.warn { stroke:var(--ds-warn); }
.tag { display:inline-block; padding:2px 7px; border-radius:5px; font-size:var(--aadi-type-caption); font-weight:700; background:var(--ds-bg-subtle); color:var(--ds-text-muted); }
.tag.admin { background:var(--ds-info-bg); color:var(--ds-info); }
.user-roles { display:flex; align-items:center; gap:12px; padding-right:6px; }
.counts { display:flex; align-items:center; gap:12px; }
.counts strong { min-width:18px; font-size:var(--aadi-type-body); }
.count { display:inline-flex; align-items:center; gap:4px; font-size:var(--aadi-type-caption); color:var(--ds-text-muted); font-variant-numeric:tabular-nums; }
.count svg { width:var(--aadi-icon-size); height:var(--aadi-icon-size); fill:none; stroke:currentColor; stroke-width:1.8; stroke-linecap:round; stroke-linejoin:round; }
.count.zero { color:var(--ds-text-muted); }
.nowrap { white-space:nowrap; color:var(--ds-text-muted); }
.user-actions { width:1%; text-align:right; }
.icon-action { display:inline-grid; place-items:center; width:var(--ds-control-h); height:var(--ds-control-h); border:1px solid var(--ds-border); border-radius:var(--ds-radius-md); color:var(--ds-accent); background:var(--ds-bg-surface); }
.icon-action:hover { background:var(--ds-info-bg); border-color:var(--ds-accent); }
.icon-action svg { width:var(--aadi-icon-size); height:var(--aadi-icon-size); fill:none; stroke:currentColor; stroke-width:1.9; stroke-linecap:round; stroke-linejoin:round; }
.icon-action:focus-visible { outline:2px solid var(--ds-focus); outline-offset:3px; }
.user-card-open, .user-mobile-name, .user-mobile-more, .user-mobile-summary, .user-face { display:none; }
.account-state { display:inline-flex; align-items:center; gap:6px; padding:3px 9px; border-radius:999px; font-size:var(--aadi-type-caption); font-weight:500; background:var(--ds-good-bg); color:var(--ds-good); }
.account-state::before { content:''; width:6px; height:6px; border-radius:50%; background:currentColor; }
.account-state[data-state=off] { background:var(--ds-danger-bg); color:var(--ds-danger-text); }
.account-state[data-state=deleting] { background:var(--ds-warn-bg); color:var(--ds-warn-text); }
.tag.plus { background:var(--ds-warn-bg); color:var(--ds-warn-text); }
.user-actions { display:flex; gap:8px; justify-content:flex-end; }
.user-details-actions { display:grid; grid-template-columns:1fr 1fr; gap:var(--ds-space-2); margin-top:var(--ds-space-5); }
.user-details-actions .btn { justify-content:center; text-decoration:none; }
.user-details-actions .btn-primary { grid-column:1 / -1; }
.plus-value { display:flex; align-items:center; justify-content:flex-end; gap:var(--ds-space-2); }

.user-details-body dd .account-state { font-weight:500; }
.user-details-body dd { font-weight:500; }
.user-details { width:min(480px, calc(100% - 32px)); max-height:calc(100dvh - 32px); margin:auto; padding:0; overflow:auto; border:1px solid var(--ds-border); border-radius:var(--ds-radius-xl); background:var(--ds-bg-surface); color:var(--ds-text); box-shadow:var(--ds-shadow); }
.user-details::backdrop { background:var(--ds-overlay); }
.user-details-header { display:flex; align-items:flex-start; gap:var(--ds-space-3); padding:var(--ds-space-5); border-bottom:1px solid var(--ds-border); }
.user-details-header > div { flex:1; min-width:0; }
.user-details-header h2 { margin:0; font-size:var(--aadi-type-heading); overflow-wrap:anywhere; }
.user-details-header p { margin:var(--ds-space-1) 0 0; color:var(--ds-text-muted); font-size:var(--aadi-type-caption); overflow-wrap:anywhere; }
.user-details-close { flex:none; width:var(--ds-control-h-lg); height:var(--ds-control-h-lg); margin:calc(-1 * var(--ds-space-2)); border:0; border-radius:var(--ds-radius-md); background:transparent; color:var(--ds-text); font-size:var(--aadi-type-heading); cursor:pointer; }
.user-details-body { padding:var(--ds-space-5); }
.user-details-body > p { margin:0 0 var(--ds-space-4); }
.user-details-body dl { display:grid; grid-template-columns:1fr auto; gap:var(--ds-space-2) var(--ds-space-4); margin:0; }
.user-details-body dt { color:var(--ds-text-muted); }
.user-details-body dd { margin:0; font-weight:700; text-align:right; font-variant-numeric:tabular-nums; }
.user-details-body h3 { margin:var(--ds-space-5) 0 var(--ds-space-3); font-size:var(--aadi-type-body); font-weight:700; }
.user-details-roles { display:flex; flex-wrap:wrap; gap:var(--ds-space-2); }
.user-details-roles :deep(.aadi-badge--unverified) { --ab-ink:var(--ds-text-muted); --ab-glyph:var(--ds-text-muted); --ab-border:var(--ds-border); opacity:1; }
.user-details-pending { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:var(--ds-space-2); min-height:var(--ds-control-h-lg); margin-top:var(--ds-space-4); padding:var(--ds-space-3) var(--ds-space-4); border:1px solid var(--ds-warn-text); border-radius:var(--ds-radius-md); background:var(--ds-bg-subtle); color:var(--ds-warn-text); font-weight:500; text-decoration:none; }
.user-details-pending span:last-child { text-decoration:underline; }
.user-details-link { width:100%; margin-top:var(--ds-space-5); text-decoration:none; }
.user-details :is(button, a):focus-visible { outline:2px solid var(--ds-focus); outline-offset:3px; }
.is-cards .user-row { position:relative; }
.user-cards.is-cards tbody { grid-template-columns:repeat(auto-fit, minmax(min(100%, 20rem), 1fr)); }
.user-cards tbody { grid-template-columns:repeat(auto-fit, minmax(min(100%, 20rem), 1fr)); }
.user-cards.is-cards td.mobile-detail { display:none; }
.user-cards.is-cards td.card-primary { padding:0; border:0; }
.is-cards .user-identity { display:none; }
.user-cards.is-cards tbody tr { padding:var(--ds-space-3); }
.is-cards .user-face { display:flex; flex-direction:column; gap:var(--ds-space-2); padding:0; }
.is-cards .user-face-top { display:flex; align-items:center; gap:var(--ds-space-2); }
.is-cards .user-face-top .user-mobile-more { margin:calc(-1 * var(--ds-space-2)) calc(-1 * var(--ds-space-2)) calc(-1 * var(--ds-space-2)) auto; }
.is-cards .user-face-who { display:flex; align-items:center; gap:var(--ds-space-3); min-width:0; }
.is-cards .user-face-who > div { min-width:0; flex:1; }
.is-cards .user-face .email { display:flex; align-items:center; gap:6px; color:var(--ds-text-muted); font-size:var(--aadi-type-caption); margin-top:2px; }
.is-cards .user-no-role { color:var(--ds-text-muted); font-size:var(--aadi-type-caption); }
.is-cards .user-face-stats { display:grid; grid-template-columns:repeat(3, 1fr); margin:0; border-block:1px solid var(--ds-border); }
.is-cards .user-face-stats > div { padding:var(--ds-space-2) 0; text-align:center; }
.is-cards .user-face-stats > div + div { border-inline-start:1px solid var(--ds-border); }
.is-cards .user-face-stats dt { display:flex; align-items:center; justify-content:center; gap:4px; color:var(--ds-text-muted); font-size:var(--aadi-type-caption); text-transform:capitalize; }
.is-cards .user-face-stats dt svg { width:var(--aadi-icon-size); height:var(--aadi-icon-size); fill:none; stroke:currentColor; stroke-width:1.8; stroke-linecap:round; stroke-linejoin:round; }
.is-cards .user-face-stats dd { margin:2px 0 0; color:var(--ds-text-strong); font-size:var(--aadi-type-heading); font-weight:600; font-variant-numeric:tabular-nums; }
.is-cards .user-face-foot { display:flex; align-items:center; justify-content:space-between; gap:var(--ds-space-3); color:var(--ds-text-muted); font-size:var(--aadi-type-caption); }
.is-cards .user-manage { position:relative; z-index:2; min-height:var(--ds-control-h); }
.is-cards .user-face-top .account-state, .is-cards .user-face-top .tag { position:relative; }
.is-cards .user-identity > div { min-width:0; flex:1; }
.is-cards .desktop-name { display:none !important; }
.is-cards .user-card-open { display:block; position:absolute; z-index:1; inset:0; width:100%; height:100%; padding:0; border:0; border-radius:inherit; background:transparent; cursor:pointer; }
.is-cards .user-mobile-name { display:block; max-width:100%; overflow:hidden; color:var(--ds-text-strong); font-weight:500; text-overflow:ellipsis; white-space:nowrap; }
.is-cards .user-identity .email-text { min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.is-cards .user-mobile-summary { display:block; margin-top:var(--ds-space-2); }
.is-cards .user-listing-total { color:var(--ds-text-muted); font-size:var(--aadi-type-caption); font-weight:500; }
.is-cards .user-mobile-badges { display:flex; align-items:center; flex-wrap:wrap; gap:var(--ds-space-2); margin-top:var(--ds-space-2); }
.is-cards .user-mobile-badges:empty { display:none; }
.is-cards .user-mobile-more { position:relative; z-index:2; display:grid; place-items:center; flex:none; width:var(--ds-control-h-lg); height:var(--ds-control-h-lg); margin:calc(-1 * var(--ds-space-2)); border:0; border-radius:var(--ds-radius-md); color:var(--ds-text); background:transparent; cursor:pointer; }
.is-cards .user-mobile-more:hover { background:var(--ds-bg-subtle); }
.is-cards .user-mobile-more svg { width:20px; height:20px; fill:currentColor; }
.is-cards .user-card-open:focus-visible { outline:2px solid var(--ds-focus); outline-offset:-3px; }
.is-cards .user-mobile-more:focus-visible { outline:2px solid var(--ds-focus); outline-offset:3px; }
@media (max-width:700px) { .users-summary { grid-template-columns:1fr; } }
</style>
