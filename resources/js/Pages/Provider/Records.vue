<script setup>
import { reactive, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import Layout from '@/Layouts/ProviderLayout.vue';
import AccountPageHeader from '@/Components/Account/AccountPageHeader.vue';
import ProviderRecordCard from '@/Components/Account/ProviderRecordCard.vue';

const props = defineProps({ records: Object, counts: Object, filters: Object, properties: Array, archives: Object, rentalPeriods: Object });
const tenancyOpen = ref(false);
const filter = reactive({ service: props.filters.service || '', status: props.filters.status || '', listing: props.filters.listing || '' });
const tenancy = useForm({ listing: '', email: '', start: '', end: '', amount: '', rentPeriod: '' });
const money = cents => new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(cents / 100);
function search() { router.get('/provider/records', Object.fromEntries(Object.entries(filter).filter(([, value]) => value)), { preserveState: true, replace: true }); }
function create() { tenancy.post('/provider/records/tenancies', { preserveScroll: true, onSuccess: () => tenancy.reset() }); }
function selectProperty() {
    const property = props.properties.find(item => item.id === tenancy.listing);
    tenancy.amount = property?.price ?? '';
    tenancy.rentPeriod = property?.price_unit ?? '';
}
</script>

<template>
    <Layout><Head title="Rentals and jobs" />
        <main class="account-page">
            <AccountPageHeader title="Rentals and jobs" />
            <div class="crm-stats"><Link href="/provider/records?status=current"><strong>{{ counts.current }}</strong><span>Current rentals and jobs</span></Link><Link href="/provider/records?status=upcoming"><strong>{{ counts.upcoming }}</strong><span>Upcoming records</span></Link><Link href="/provider/records?status=viewings"><strong>{{ counts.viewings }}</strong><span>Scheduled viewings</span></Link><div><strong>{{ money(counts.recordedCents) }}</strong><span>Payments recorded · all time</span></div></div>
            <p class="crm-note">Upcoming records start after today and include viewings. Only you can see these records. Payments are entered by you and are not processed or verified by Aadi. <Link href="/requests?tab=received">Manage incoming requests →</Link></p>
            <div v-if="properties.length" class="tenancy">
                <button type="button" class="button" :aria-expanded="tenancyOpen" aria-controls="tenancy-form" @click="tenancyOpen = !tenancyOpen">Record a property tenancy</button>
                <div v-show="tenancyOpen" id="tenancy-form" class="crm-panel tenancy-panel">
                    <p>Link a registered Aadi user by email. This records an arrangement; it does not create a lease or collect payment.</p>
                    <form class="crm-form" @submit.prevent="create">
                        <label>Property<select v-model="tenancy.listing" required @change="selectProperty"><option value="">Select property</option><option v-for="property in properties" :key="property.id" :value="property.id">{{ property.title }}</option></select></label>
                        <label>Customer email<input v-model="tenancy.email" type="email" required></label>
                        <label>Start date<input v-model="tenancy.start" type="date" required></label>
                        <label>End date (optional)<input v-model="tenancy.end" type="date" :min="tenancy.start"></label>
                        <label>Rent per period (PHP)<input v-model="tenancy.amount" type="number" min="0" max="99999999.99" step="0.01"></label>
                        <label>Rent period<select v-model="tenancy.rentPeriod" required><option value="">Select period</option><option v-for="(label, value) in rentalPeriods" :key="value" :value="value">{{ label }}</option></select></label>
                        <button class="button primary" :disabled="tenancy.processing">Save tenancy</button>
                        <p v-for="error in Object.values(tenancy.errors)" :key="error" class="error" role="alert">{{ error }}</p>
                    </form>
                    <p>The listed rent and period are filled in when you select a property. You can change them to match the agreement.</p>
                </div>
            </div>
            <form class="crm-form filters" @submit.prevent="search">
                <label>Category<select v-model="filter.service"><option value="">All categories</option><option value="spaces">Properties</option><option value="haul">Vehicles</option><option value="raketeer">Services</option></select></label>
                <label>Status<select v-model="filter.status"><option value="">All statuses</option><option value="current">Current rentals and jobs</option><option value="upcoming">Upcoming records</option><option value="viewings">Scheduled viewings</option><option value="scheduled">Scheduled</option><option value="active">Active</option><option value="completed">Completed</option><option value="cancelled">Cancelled</option></select></label>
                <button class="button">Apply filters</button><button v-if="filter.listing" type="button" class="button" @click="filter.listing = ''; search()">Clear listing filter</button>
            </form>
            <section class="crm-records" aria-label="Provider records">
                <ProviderRecordCard v-for="item in records.data" :key="item.id" :item="item" :properties="properties" :rental-periods="rentalPeriods" />
                <p v-if="!records.data.length" class="crm-panel">No records match. Accepted requests will appear here.</p>
            </section>
            <nav v-if="records.prev_page_url || records.next_page_url" class="account-pagination" aria-label="Record pages"><Link v-if="records.prev_page_url" :href="records.prev_page_url">Previous</Link><span>Page {{ records.current_page }} of {{ records.last_page }}</span><Link v-if="records.next_page_url" :href="records.next_page_url">Next</Link></nav>
            <section v-if="archives.data.length || archives.prev_page_url" class="crm-archives" aria-labelledby="archive-title">
                <h2 id="archive-title">Retained history</h2>
                <p class="crm-note">These read-only records relate to deleted accounts. They are excluded from current totals and removed after the retention period.</p>
                <details v-for="archive in archives.data" :key="archive.id" class="crm-panel archive">
                    <summary>{{ archive.listingTitle }} · {{ archive.customerName }}</summary>
                    <p>{{ { viewing: 'Viewing', tenancy: 'Tenancy', rental: 'Vehicle rental', job: 'Service job' }[archive.kind] }} · {{ archive.status }} · {{ archive.start }}<template v-if="archive.end"> – {{ archive.end }}</template></p>
                    <p>Retained until {{ archive.retainUntil }}.</p>
                    <p v-if="archive.agreedCents !== null">Agreed amount{{ archive.kind === 'tenancy' ? ' per period' : '' }}: {{ money(archive.agreedCents) }}<template v-if="archive.kind === 'tenancy'"> · {{ rentalPeriods[archive.rentPeriod] || 'Period unspecified' }}</template></p>
                    <h3 v-if="archive.payments.length">Payment history</h3>
                    <ul v-if="archive.payments.length">
                        <li v-for="(payment, index) in archive.payments" :key="index">{{ payment.paidOn }} · {{ money(payment.amountCents) }}<template v-if="payment.period"> · {{ payment.period }}</template><template v-if="payment.note"> · {{ payment.note }}</template><strong v-if="payment.voided"> · Voided</strong></li>
                    </ul>
                </details>
                <nav v-if="archives.prev_page_url || archives.next_page_url" class="account-pagination" aria-label="Retained history pages"><Link v-if="archives.prev_page_url" :href="archives.prev_page_url">Previous</Link><span>Page {{ archives.current_page }} of {{ archives.last_page }}</span><Link v-if="archives.next_page_url" :href="archives.next_page_url">Next</Link></nav>
            </section>
        </main>
    </Layout>
</template>

<style scoped>
.crm-stats { display:grid; grid-template-columns:repeat(auto-fit,minmax(150px,1fr)); gap:12px; }
.crm-stats div,.crm-stats a,.crm-panel { padding:var(--ds-space-4); background:var(--ds-bg-surface); color:var(--ds-text); border:0; border-radius:var(--ds-radius-lg); }
.crm-stats a { text-decoration:none; }.crm-stats a:focus-visible { outline:2px solid var(--ds-focus); outline-offset:3px; }
.crm-stats strong,.crm-stats span { display:block; }.crm-stats strong { color:var(--ds-text-strong); font-size:var(--aadi-type-heading); font-variant-numeric:tabular-nums; }.crm-stats span,.crm-note,.crm-panel p { color:var(--ds-text-muted); font-size:var(--aadi-type-body); }
.crm-note { margin:16px 0; }.crm-note a { color:var(--ds-accent); text-decoration:underline; }.crm-panel summary { min-height:44px; padding:12px 0; font-weight:700; cursor:pointer; }
.tenancy-panel { margin-top:var(--ds-space-3); }
.crm-form { display:flex; align-items:end; flex-wrap:wrap; gap:12px; margin:16px 0; }.crm-form label { display:grid; gap:4px; font-size:var(--aadi-type-caption); font-weight:600; }
.crm-form input,.crm-form select { min-height:40px; padding:8px; border:1px solid var(--ds-control-border); border-radius:var(--ds-radius-md); background:var(--ds-input-bg); color:var(--ds-text); font-size:var(--aadi-type-body); }
.crm-form .error { width:100%; color:var(--ds-danger-text); }.crm-records { display:grid; gap:8px; }
.crm-archives { margin-top:32px; }.crm-archives h2 { font-size:var(--aadi-type-body); }.archive { margin-top:8px; overflow-wrap:anywhere; }.archive h3 { font-size:var(--aadi-type-body); }.archive li { font-size:var(--aadi-type-body); }
@media(max-width:640px) { .crm-stats { grid-template-columns:repeat(2,minmax(0,1fr)); } .crm-stats strong { overflow-wrap:anywhere; } }
</style>
