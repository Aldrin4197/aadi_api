<script setup>
import ProviderBadge from '@/Components/Account/ProviderBadge.vue';
import AadiPlusBadge from '@/Components/Badges/AadiPlusBadge.vue';
import { ref,onMounted,onBeforeUnmount } from 'vue';
import { Link } from '@inertiajs/vue3';
import ListingGallery from '@/Components/Marketplace/ListingGallery.vue';
import ListingBadges from '@/Components/Marketplace/ListingBadges.vue';
defineProps({item:Object,owner:Object});const emit=defineEmits(['close']);const dialog=ref(null);let previousOverflow;
onMounted(()=>{previousOverflow=document.body.style.overflow;document.body.style.overflow='hidden';dialog.value.showModal();});
onBeforeUnmount(()=>{dialog.value?.close();document.body.style.overflow=previousOverflow;});
function backdrop(event){if(event.target!==dialog.value)return;const b=dialog.value.getBoundingClientRect();if(event.clientX<b.left||event.clientX>b.right||event.clientY<b.top||event.clientY>b.bottom)dialog.value.close();}
const date=value=>value?new Date(value).toLocaleString('en-PH'):'Not available';
</script>
<template>
    <Teleport to=".admin-shell">
        <dialog ref="dialog" class="admin-listing-dialog" aria-labelledby="admin-listing-title" @close="emit('close')" @click="backdrop">
            <header>
                <div><p>ADMIN LISTING INSPECTION</p><h2 id="admin-listing-title">{{ item.title }}</h2><ListingBadges :badges="item.badges" /></div>
                <button type="button" aria-label="Close listing inspection" autofocus @click="dialog.close()">×</button>
            </header>
            <div class="inspection-grid">
                <section class="inspection-main">
                    <ListingGallery :photos="item.photos" :title="item.title" :service="item.service" :type="item.type" />
                    <h3>Location</h3>
                    <p>{{ item.location.address || item.location.city || 'Not provided' }}</p>
                    <details class="inspection-details">
                        <summary><span class="details-closed">Show more details</span><span class="details-open">Hide details</span></summary>
                        <h3>Description</h3>
                        <p class="inspection-description">{{ item.description || 'No description provided.' }}</p>
                        <p v-if="item.location.lat != null && item.location.lng != null" class="inspection-muted">Coordinates: {{ item.location.lat }}, {{ item.location.lng }}</p>
                        <h3>Features &amp; specifications</h3>
                        <ul><li v-for="feature in item.comparison?.features" :key="feature">{{ feature }}</li><li v-if="item.comparison?.scope">{{ item.comparison.scope }}</li></ul>
                        <dl><template v-for="(value,key) in item.details" :key="key"><dt>{{ key }}</dt><dd>{{ value }}</dd></template></dl>
                        <h3>Record details</h3>
                        <dl>
                            <dt>Listing ID</dt><dd class="inspection-id">{{ item.id }}</dd>
                            <dt>Category</dt><dd>{{ {spaces:'Property',haul:'Vehicle',raketeer:'Raket / service'}[item.service] }}</dd>
                            <dt>Type</dt><dd>{{ item.type }}</dd>
                            <dt>Views</dt><dd>{{ item.viewsCount == null ? 'Unavailable' : item.viewsCount.toLocaleString() }}</dd>
                            <dt>Saves</dt><dd>{{ item.savesCount == null ? 'Unavailable' : item.savesCount.toLocaleString() }}</dd>
                            <dt>Created</dt><dd>{{ date(item.createdAt) }}</dd>
                            <dt>Last updated</dt><dd>{{ date(item.updatedAt) }}</dd>
                        </dl>
                    </details>
                </section>
                <aside>
                    <span class="inspection-status">{{ item.sourceStatus }}</span>
                    <p class="inspection-price">{{ new Intl.NumberFormat('en-PH',{style:'currency',currency:item.currency}).format(item.price) }}<small>/ {{ item.priceUnit }}</small></p>
                    <h3>Owner</h3><strong>{{ owner.name }}</strong><p class="inspection-muted">{{ owner.email }}</p>
                    <ProviderBadge role="user" :approved="item.ownerEmailVerified" /><ProviderBadge :role="item.service" :approved="item.providerApproved" /><AadiPlusBadge :active="item.ownerAadiPlus" variant="icon" size="sm" />
                    <p v-if="!item.providerApproved">Provider role not approved</p>
                    <p class="inspection-note">Role approval does not verify this individual listing.</p>
                    <Link v-if="owner.id" :href="`/admin/users/${owner.id}/listings?service=${item.service}`" class="inspection-profile">View owner's listings →</Link>
                    <Link :href="`/my-listings/${item.service}/${item.id}/edit`" class="inspection-edit">Edit listing →</Link>
                    <Link v-if="owner.id" :href="`/providers/${owner.id}`" class="inspection-profile">View public profile ↗</Link>
                </aside>
            </div>
            <footer><span>Administrative view · includes unpublished listings</span><button type="button" @click="dialog.close()">Done</button></footer>
        </dialog>
    </Teleport>
</template>
<style scoped>
.admin-listing-dialog{margin:auto;width:min(1060px,calc(100% - 32px));max-height:calc(100dvh - 32px);border:0;border-radius:16px;padding:0;overflow:auto;background:var(--ds-bg-surface);color:var(--ds-text);box-shadow:var(--ds-shadow);font-family:Quicksand,sans-serif;overscroll-behavior:contain}.admin-listing-dialog::backdrop{background:var(--ds-overlay)}.admin-listing-dialog header{display:flex;align-items:flex-start;gap:20px;justify-content:space-between;padding:22px 28px;border-bottom:1px solid var(--ds-border)}.admin-listing-dialog header p{font-size:var(--aadi-type-caption);letter-spacing:.1em;font-weight:700;color:var(--ds-text-muted);margin:0 0 8px}.admin-listing-dialog h2{font-size:var(--aadi-type-heading);font-weight:700;line-height:1.3;overflow-wrap:anywhere}.admin-listing-dialog header button{width:44px;height:44px;flex-shrink:0;font-size:var(--aadi-type-title);background:transparent;color:var(--ds-text);border-color:transparent}.inspection-grid{display:grid;grid-template-columns:minmax(0,1fr) 300px}.inspection-main{padding:28px;min-width:0}.inspection-grid aside{padding:28px;background:var(--ds-bg-subtle);border-left:1px solid var(--ds-border);min-width:0}.admin-listing-dialog h3{font-size:var(--aadi-type-body);font-weight:700;margin:24px 0 10px}.admin-listing-dialog p,.admin-listing-dialog li{font-size:var(--aadi-type-body);line-height:1.7;overflow-wrap:anywhere}.inspection-description{white-space:pre-wrap}.inspection-status{display:inline-block;background:var(--ds-info-bg);color:var(--ds-info);border-radius:6px;padding:5px 10px;font-size:var(--aadi-type-caption);font-weight:700;text-transform:capitalize}.inspection-grid .inspection-price{font-size:var(--aadi-type-heading);font-weight:700;margin:16px 0}.inspection-price small{display:block;font-size:var(--aadi-type-caption);font-weight:500}.admin-listing-dialog dl{font-size:var(--aadi-type-caption)}.admin-listing-dialog dt{color:var(--ds-text-muted);margin-top:12px}.admin-listing-dialog dd{margin:3px 0;overflow-wrap:anywhere;font-weight:600}.inspection-id{font-family:monospace}.inspection-muted,.inspection-note{color:var(--ds-text-muted)}.inspection-note{font-size:var(--aadi-type-caption)!important}.inspection-edit{display:block;border-radius:8px;background:var(--ds-bg-selected);color:var(--ds-text-on-selected);padding:12px;text-align:center;font-size:var(--aadi-type-body);font-weight:700;margin-top:24px}.inspection-profile{color:var(--ds-accent);display:block;text-align:center;padding:12px;font-size:var(--aadi-type-caption)}.admin-listing-dialog footer{display:flex;justify-content:space-between;align-items:center;gap:12px;border-top:1px solid var(--ds-border);padding:16px 28px;font-size:var(--aadi-type-caption);color:var(--ds-text-muted)}.admin-listing-dialog footer button{padding:10px 20px;border:1px solid var(--ds-border);border-radius:8px;background:var(--ds-bg-surface);color:var(--ds-text);font-weight:700}.admin-listing-dialog :is(button,a):focus-visible{outline:2px solid var(--ds-focus);outline-offset:3px}@media(max-width:700px){.inspection-grid{grid-template-columns:1fr}.inspection-grid aside{border-left:0;border-top:1px solid var(--ds-border)}.admin-listing-dialog header,.inspection-main,.inspection-grid aside{padding:20px}.admin-listing-dialog h2{font-size:var(--aadi-type-heading)}.admin-listing-dialog footer{padding:16px 20px}}
.inspection-details { margin-top:var(--ds-space-4); border-top:1px solid var(--ds-border); }
.inspection-details summary { display:flex; align-items:center; min-height:var(--ds-control-h-lg); padding:var(--ds-space-2) 0; color:var(--ds-accent); font-size:var(--aadi-type-body); font-weight:700; cursor:pointer; }
.inspection-details summary::after { content:""; width:8px; height:8px; margin-left:auto; border-right:2px solid currentColor; border-bottom:2px solid currentColor; transform:rotate(45deg); }
.inspection-details[open] summary::after { transform:rotate(225deg); }
.inspection-details summary:focus-visible { outline:2px solid var(--ds-focus); outline-offset:3px; }
.inspection-details .details-open, .inspection-details[open] .details-closed { display:none; }
.inspection-details[open] .details-open { display:inline; }
</style>
