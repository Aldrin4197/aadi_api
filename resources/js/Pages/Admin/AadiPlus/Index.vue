<script setup>
import { computed, reactive, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import UserAvatar from '@/Components/Account/UserAvatar.vue';
import AadiPlusBadge from '@/Components/Badges/AadiPlusBadge.vue';
import AdminPagination from '@/Components/Admin/AdminPagination.vue';
import AdminConfirmDialog from '@/Components/Admin/AdminConfirmDialog.vue';
import AdminFilters from '@/Components/Admin/AdminFilters.vue';
import ViewToggle from '@/Components/Admin/ViewToggle.vue';
import { useTableView } from '@/composables/useTableView';

const { wrap, view, setView, narrow, isCards } = useTableView();

const props = defineProps({
    members: Object,
    filters: { type: Object, default: () => ({}) },
    summary: { type: Object, default: () => ({}) },
    perks: { type: Array, default: () => [] },
    plusEnabled: Boolean,
});

const audiences = [['provider', 'For providers'], ['seeker', 'For seekers']];
const groups = computed(() => audiences.map(([key, label]) => [label, props.perks.filter(perk => perk.audience === key)]));

const blank = value => (value === '' || value === undefined ? null : value);
// Local, editable copy of each perk so typing a limit does not save until the admin confirms.
const drafts = reactive(Object.fromEntries(props.perks.map(perk => [perk.key, { enabled: perk.enabled, freeLimit: perk.freeLimit, plusLimit: perk.plusLimit }])));
const saving = reactive({});
const perkErrors = reactive({});
const dirty = perk => {
    const draft = drafts[perk.key];
    return draft.enabled !== perk.enabled || (perk.type === 'limit' && (blank(draft.freeLimit) !== blank(perk.freeLimit) || blank(draft.plusLimit) !== blank(perk.plusLimit)));
};
function savePerk(perk, previousEnabled = null) {
    const draft = drafts[perk.key];
    let succeeded = false;
    saving[perk.key] = true;
    perkErrors[perk.key] = '';
    router.patch(`/admin/aadiplus/perks/${perk.key}`, { enabled: draft.enabled, freeLimit: blank(draft.freeLimit), plusLimit: blank(draft.plusLimit) }, {
        preserveScroll: true,
        onSuccess: () => { succeeded = true; },
        onError: errors => { perkErrors[perk.key] = Object.values(errors).join(' ') || 'Could not save this perk. Please try again.'; },
        onFinish: () => {
            if (!succeeded) {
                if (previousEnabled !== null) draft.enabled = previousEnabled;
                if (!perkErrors[perk.key]) perkErrors[perk.key] = 'Could not save this perk. Please try again.';
            }
            saving[perk.key] = false;
        },
    });
}
function toggle(perk) {
    const previousEnabled = drafts[perk.key].enabled;
    drafts[perk.key].enabled = !drafts[perk.key].enabled;
    savePerk(perk, previousEnabled);
}

const query = reactive({ q: props.filters.q || '', status: props.filters.status || '' });
let timer;
function visit() {
    router.get('/admin/aadiplus', Object.fromEntries(Object.entries(query).filter(([, value]) => value)), { preserveState: true, preserveScroll: true, replace: true });
}
function search() { clearTimeout(timer); timer = setTimeout(visit, 300); }
const filtering = computed(() => Boolean(query.q || query.status));
function resetFilters() { query.q = ''; query.status = ''; visit(); }

const grant = useForm({ email: '', until: '' });
const extendUntil = reactive({});
const today = new Date().toISOString().slice(0, 10);
function submitGrant() { grant.post('/admin/aadiplus/members', { preserveScroll: true, onSuccess: () => grant.reset() }); }
function setUntil(member, until) {
    router.patch(`/admin/users/${member.id}/aadi-plus`, { aadi_plus_until: until }, { preserveScroll: true, onSuccess: () => { extendUntil[member.id] = ''; } });
}
const revoking = ref(null);
function revoke(member) { revoking.value = member; }
function confirmRevoke() { const member = revoking.value; revoking.value = null; setUntil(member, null); }
// The server sends the calendar date it stored, so the browser timezone cannot shift it by a day.
const dateText = value => new Date(`${value}T12:00:00`).toLocaleDateString('en-PH', { year: 'numeric', month: 'short', day: 'numeric' });
const expiringSoon = member => member.active && new Date(member.until) < new Date(Date.now() + 30 * 864e5);
const limitText = value => (value === null || value === '' ? 'Unlimited' : Number(value).toLocaleString());
</script>

<template>
    <Head title="Aadi Plus — Admin" />
    <AdminLayout themeable>
        <template #header><div><h1 class="page-title">Aadi Plus</h1><p class="page-sub">Membership perks, limits, and manually granted members.</p></div></template>

        <div class="plus">
        <p v-if="!plusEnabled" class="banner" role="status">Aadi Plus is not launched. Perks, limits, and public badges are inactive; settings and membership dates are retained for future use.</p>
        <div class="plus-summary">
            <div><span>Active members</span><strong>{{ summary.active.toLocaleString() }}</strong></div>
            <div :class="{ 'is-attention': summary.expiring }"><span>Expiring in 30 days</span><strong>{{ summary.expiring.toLocaleString() }}</strong></div>
            <div><span>Expired</span><strong>{{ summary.expired.toLocaleString() }}</strong></div>
        </div>

        <section class="panel" aria-labelledby="perks-heading">
            <header>
                <h2 id="perks-heading">Perks</h2>
                <p>Turn a perk off and members get the free-tier behaviour for it. {{ plusEnabled ? 'Changes apply immediately.' : 'Changes are saved for launch.' }}</p>
            </header>
            <div v-for="[label, items] in groups" :key="label" class="perk-group">
                <h3>{{ label }}</h3>
                <article v-for="perk in items" :key="perk.key" class="perk" :class="{ off: !drafts[perk.key].enabled }">
                    <div class="perk-copy">
                        <h4>{{ perk.label }}</h4>
                        <p>{{ perk.description }}</p>
                    </div>
                    <div v-if="perk.type === 'limit'" class="perk-limits">
                        <label>Free<input v-model="drafts[perk.key].freeLimit" type="number" min="0" :max="perk.max" placeholder="Unlimited" :disabled="saving[perk.key]" :aria-label="`${perk.label}: free limit`" /></label>
                        <label>Members<input v-model="drafts[perk.key].plusLimit" type="number" min="0" :max="perk.max" placeholder="Unlimited" :disabled="!drafts[perk.key].enabled || saving[perk.key]" :aria-label="`${perk.label}: member limit`" /></label>
                        <span class="unit">{{ perk.unit }}</span>
                        <button type="button" class="btn btn-primary" :disabled="!dirty(perk) || saving[perk.key]" @click="savePerk(perk)">{{ saving[perk.key] ? 'Saving…' : 'Save' }}</button>
                    </div>
                    <button type="button" class="switch" role="switch" :aria-checked="drafts[perk.key].enabled" :aria-label="`${perk.label} enabled`" :disabled="saving[perk.key]" @click="toggle(perk)"><span /></button>
                    <p v-if="perk.type === 'limit'" class="perk-now">Now: {{ limitText(perk.freeLimit) }} free → {{ perk.enabled ? limitText(perk.plusLimit) : 'same as free' }} for members</p>
                    <p v-if="perkErrors[perk.key]" class="perk-error" role="alert">{{ perkErrors[perk.key] }}</p>
                </article>
            </div>
        </section>

        <section class="panel" aria-labelledby="members-heading">
            <header>
                <h2 id="members-heading">Members</h2>
                <p>Plus is granted manually with an expiry date. Payments are not connected yet.</p>
            </header>
            <form class="grant" @submit.prevent="submitGrant">
                <label>Account email<input v-model="grant.email" type="email" required placeholder="name@example.com" /></label>
                <label>Valid until<input v-model="grant.until" type="date" required :min="today" /></label>
                <button type="submit" class="btn btn-primary" :disabled="grant.processing">Grant Aadi Plus</button>
                <p v-if="grant.errors.email || grant.errors.until" class="error" role="alert">{{ grant.errors.email || grant.errors.until }}</p>
            </form>
            <AdminFilters flat :active="filtering" :summary="`${members.total.toLocaleString()} ${members.total === 1 ? 'member' : 'members'} found`" @reset="resetFilters">
                <template #search><label class="grow">Search<input v-model="query.q" type="search" placeholder="Name or email" maxlength="100" @input="search" /></label></template>
                <label>Status<select v-model="query.status" @change="visit"><option value="">Any status</option><option value="active">Active</option><option value="expiring">Expiring in 30 days</option><option value="expired">Expired</option></select></label>
            </AdminFilters>
            <div v-if="!narrow" class="table-view-bar"><ViewToggle :model-value="view" @update:model-value="setView" /></div>
        <div ref="wrap" class="table-wrap responsive-cards no-sort" :class="{ 'is-cards': isCards }">
                <table>
                    <thead><tr><th scope="col">Member</th><th scope="col">Status</th><th scope="col">Valid until</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody>
                        <tr v-for="member in members.data" :key="member.id">
                            <td class="card-primary"><div class="who"><UserAvatar :user="member" /><div><a :href="`/admin/users/${member.id}/listings`">{{ member.name }}</a><small>{{ member.email }}</small></div></div></td>
                            <td><span class="mobile-cell-label">Status</span><span class="status" :class="{ ok: member.active && !expiringSoon(member), soon: expiringSoon(member) }"><AadiPlusBadge :active="plusEnabled && member.active" variant="icon" size="sm" />{{ !member.active ? 'Expired' : expiringSoon(member) ? 'Expiring' : 'Active' }}</span></td>
                            <td><span class="mobile-cell-label">Valid until</span>{{ dateText(member.untilDate) }}</td>
                            <td class="card-action">
                                <div class="actions">
                                    <input v-model="extendUntil[member.id]" type="date" :min="today" :aria-label="`New expiry for ${member.name}`" />
                                    <button type="button" class="btn btn-sm" :disabled="!extendUntil[member.id]" @click="setUntil(member, extendUntil[member.id])">Set date</button>
                                    <button type="button" class="btn btn-sm btn-danger" @click="revoke(member)">Remove</button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!members.data.length"><td colspan="4" class="empty">No members match. Grant Aadi Plus above to add one.</td></tr>
                    </tbody>
                </table>
            </div>
            <AdminPagination :paginator="members" label="Member pages" />
        </section>
        </div>
        <AdminConfirmDialog :open="!!revoking" :title="`Remove Aadi Plus from ${revoking?.name ?? ''}?`" message="They return to the free tier immediately. You can grant Aadi Plus again later." confirm-label="Remove Aadi Plus" cancel-label="Keep membership" danger @confirm="confirmRevoke" @cancel="revoking = null" />
    </AdminLayout>
</template>

<style scoped>
.plus { display:flex; flex-direction:column; gap:var(--ds-space-4); }
.banner { margin:0; padding:var(--ds-space-3) var(--ds-space-4); border:1px solid var(--ds-warn-border); border-radius:var(--ds-radius-lg); background:var(--ds-warn-soft); color:var(--ds-warn-text); font-size:var(--aadi-type-body); }
.plus-summary { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:var(--ds-space-3); }
.plus-summary > div { color:var(--ds-text); display:flex; flex-direction:column; gap:var(--ds-space-1); padding:var(--ds-space-4); background:var(--ds-bg-surface); border:1px solid var(--ds-border); border-radius:var(--ds-radius-lg); }
.plus-summary strong { font-size:var(--aadi-type-heading); line-height:1.15; font-weight:700; letter-spacing:-.02em; font-variant-numeric:tabular-nums; color:var(--ds-text-strong); }
.plus-summary span { font-size:var(--aadi-type-caption); font-weight:700; color:var(--ds-text-muted); }
.plus-summary .is-attention { border-color:var(--ds-warn-border); background:var(--ds-warn-soft); }
.panel { color:var(--ds-text); background:var(--ds-bg-surface); border:1px solid var(--ds-border); border-radius:var(--ds-radius-xl); padding:var(--ds-space-5); }
.panel > header { margin-bottom:var(--ds-space-4); }
.panel h2 { font-size:var(--aadi-type-body); font-weight:700; margin:0 0 4px; color:var(--ds-text-strong); }
.panel header p { margin:0; font-size:var(--aadi-type-caption); line-height:1.5; color:var(--ds-text-muted); }
.perk-group h3 { margin:var(--ds-space-4) 0 var(--ds-space-2); font-size:var(--aadi-type-caption); font-weight:700; text-transform:uppercase; letter-spacing:.04em; color:var(--ds-text-muted); }
.perk { display:grid; grid-template-columns:minmax(0, 1fr) 456px 44px; gap:6px 24px; align-items:center; padding:16px 0; border-top:1px solid var(--ds-border-subtle); }
.perk-copy h4 { margin:0; font-size:var(--aadi-type-body); font-weight:700; color:var(--ds-text-strong); }
.perk-copy p { margin:2px 0 0; font-size:var(--aadi-type-caption); color:var(--ds-text-muted); max-width:56ch; }
.perk-now { grid-column:1; margin:0; font-size:var(--aadi-type-caption); color:var(--ds-text-muted); }
.perk-error { grid-column:1 / -1; margin:0; color:var(--ds-danger-text); font-size:var(--aadi-type-caption); }
.perk.off .perk-copy h4 { color:var(--ds-text-muted); }
.perk-limits { display:grid; grid-template-columns:104px 104px minmax(0, 1fr) 64px; align-items:end; gap:10px; }
.perk-limits label { display:flex; flex-direction:column; gap:var(--ds-space-1); font-size:var(--aadi-type-caption); font-weight:700; color:var(--ds-text-muted); }
.perk-limits input { width:100%; }
.perk-limits .btn { height:36px; }
.perk-limits .btn:disabled { visibility:hidden; }
.perk-limits input:disabled { background:var(--ds-bg-subtle); color:var(--ds-text-muted); }
.unit { align-self:center; padding-top:20px; font-size:var(--aadi-type-caption); line-height:1.3; color:var(--ds-text-muted); }
.switch { grid-column:3; grid-row:1; justify-self:end; width:44px; height:26px; padding:3px; border-radius:999px; border:0; color:var(--ds-text); background:var(--ds-border); cursor:pointer; transition:background-color .15s var(--ds-ease); }
.switch[aria-checked='true'] { background:var(--ds-accent); }
.switch span { display:block; width:20px; height:20px; border-radius:50%; background:var(--ds-text-muted); transition:transform .15s; }
.switch[aria-checked='true'] span { background:var(--ds-bg-page); transform:translateX(18px); }
.grant { display:flex; flex-wrap:wrap; align-items:flex-end; gap:var(--ds-space-3); padding:var(--ds-space-4); margin-bottom:var(--ds-space-4); background:var(--ds-bg-subtle); border-radius:var(--ds-radius-lg); }
.grant label { display:flex; flex-direction:column; gap:var(--ds-space-1); font-size:var(--aadi-type-caption); color:var(--ds-text-muted); font-weight:600; }
.grant input { min-width:240px; }
.grant .btn { height:36px; }
.grant .error { flex-basis:100%; margin:0; font-size:var(--aadi-type-caption); color:var(--ds-danger-text); }
.who { display:flex; align-items:center; gap:10px; }
.who a { display:block; font-weight:700; color:var(--ds-text); text-decoration:none; }
.who small { color:var(--ds-text-muted); }
.status { display:inline-flex; align-items:center; gap:6px; font-weight:700; color:var(--ds-text-muted); }
.status.ok { color:var(--ds-good); }
.status.soon { color:var(--ds-warn-text); }
.actions { display:flex; gap:8px; justify-content:flex-end; }
.sr-only { position:absolute; width:1px; height:1px; overflow:hidden; clip:rect(0 0 0 0); }
@media (max-width:820px) {
    .plus-summary { grid-template-columns:1fr; }
    .perk { grid-template-columns:minmax(0, 1fr) 44px; }
    .perk-limits { grid-template-columns:minmax(0, 1fr) minmax(0, 1fr) auto; }
    .perk-limits .unit { grid-column:1 / 3; padding-top:0; }
    .perk-limits .btn { grid-column:3; grid-row:1; }
    .perk-limits { grid-column:1 / -1; }
}
</style>
