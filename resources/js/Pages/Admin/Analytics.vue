<script setup>
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import InsightList from '@/Components/Admin/InsightList.vue';
import { useAdminTheme, readTokens } from '@/composables/useAdminTheme';
import { Chart as ChartJS, CategoryScale, LinearScale, PointElement, LineElement, Tooltip, Filler } from 'chart.js';
import { Line } from 'vue-chartjs';

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, Tooltip, Filler);

const props = defineProps({ analytics: { type: Object, required: true } });

const days = computed(() => props.analytics.range.days);
const dayLabel = date => new Date(`${date}T00:00:00`).toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
const rangeText = computed(() => `${dayLabel(props.analytics.range.from)} – ${dayLabel(props.analytics.range.to)}`);
function setRange(value) {
    if (value === days.value) return;
    router.get('/admin/analytics', { range: value }, { preserveScroll: true, preserveState: true, only: ['analytics'] });
}

const kpi = key => props.analytics.kpis.find(k => k.key === key);
const lead = computed(() => kpi('views'));
const secondary = computed(() => ['saves', 'viewings', 'reviews'].map(kpi).filter(Boolean));
const context = computed(() => ['users', 'listings', 'reports'].map(kpi).filter(Boolean));
const rates = computed(() => props.analytics.funnel.filter(s => ['saves', 'viewings'].includes(s.key)));
const format = value => (value === null || value === undefined ? '—' : Number(value).toLocaleString());
const signed = n => `${n > 0 ? '+' : n < 0 ? '−' : ''}${Math.abs(n).toLocaleString()}`;
function change(item) {
    if (item.previousInRange >= 10 && item.delta !== null) return `${item.delta > 0 ? '+' : item.delta < 0 ? '−' : ''}${Math.abs(item.delta)}% vs previous ${days.value} days`;
    return `${signed(item.newInRange - item.previousInRange)} vs ${item.previousInRange.toLocaleString()} previous ${days.value} days`;
}
const leadSpark = computed(() => {
    const s = lead.value?.series || [];
    if (s.length < 2 || !s.some(n => n > 0)) return null;
    const max = Math.max(...s);
    const pts = s.map((n, i) => `${((i / (s.length - 1)) * 100).toFixed(1)},${(28 - (n / max) * 24).toFixed(1)}`);
    return {
        line: pts.join(' '),
        area: `0,32 ${pts.join(' ')} 100,32`,
        lastTop: ((28 - (s[s.length - 1] / max) * 24) / 32) * 100,
    };
});

const metrics = [
    { key: 'views', label: 'Views', color: 'var(--ds-info)', token: '--ds-info' },
    { key: 'saves', label: 'Saves', color: 'var(--ds-warn)', token: '--ds-warn' },
    { key: 'reviews', label: 'Reviews', color: 'var(--ds-accent)', token: '--ds-accent' },
    { key: 'viewings', label: 'Viewings', color: 'var(--ds-info)', token: '--ds-info' },
    { key: 'users', label: 'New users', color: 'var(--ds-good)', token: '--ds-good' },
    { key: 'listings', label: 'New listings', color: 'var(--ds-warn)', token: '--ds-warn' },
    { key: 'reports', label: 'Reports submitted', color: 'var(--ds-warn)', token: '--ds-warn' },
];
const metric = ref(metrics.find(m => (props.analytics.trend.series[m.key] || []).some(n => n > 0))?.key ?? 'views');
const active = computed(() => metrics.find(m => m.key === metric.value));
const series = computed(() => props.analytics.trend.series[metric.value] || []);
const total = computed(() => series.value.reduce((a, b) => a + b, 0));
const peakIndex = computed(() => series.value.indexOf(Math.max(...series.value, 0)));
const caption = computed(() => {
    if (!total.value) return `No ${active.value.label.toLowerCase()} recorded in this period.`;
    return `${total.value.toLocaleString()} total · ${(total.value / days.value).toFixed(1)} per day · peak on ${dayLabel(props.analytics.trend.dates[peakIndex.value])} (${series.value[peakIndex.value]})`;
});
const { theme } = useAdminTheme();
const colors = ref({});
function syncColors() {
    colors.value = readTokens(['--ds-info', '--ds-info-bg', '--ds-warn', '--ds-warn-bg', '--ds-accent', '--ds-good', '--ds-good-bg', '--ds-chart-grid', '--ds-text-muted', '--ds-text-strong', '--ds-bg-surface']);
}
onMounted(syncColors);
watch(theme, () => nextTick(syncColors));

const trendData = computed(() => ({
    labels: props.analytics.trend.dates.map(dayLabel),
    datasets: [{ label: active.value.label, data: series.value, borderColor: colors.value[active.value.token], backgroundColor: colors.value[active.value.token === '--ds-warn' ? '--ds-warn-bg' : active.value.token === '--ds-good' ? '--ds-good-bg' : '--ds-info-bg'], fill: true, tension: .35, cubicInterpolationMode: 'monotone', pointRadius: days.value <= 30 ? 2 : 0, pointHoverRadius: 5, borderWidth: 2 }],
}));
const trendOptions = computed(() => ({
    responsive: true, maintainAspectRatio: false,
    interaction: { mode: 'index', intersect: false },
    plugins: { legend: { display: false }, tooltip: { padding: 10, displayColors: false, backgroundColor: colors.value['--ds-text-strong'], titleColor: colors.value['--ds-bg-surface'], bodyColor: colors.value['--ds-bg-surface'] } },
    scales: {
        x: { grid: { display: false }, ticks: { maxTicksLimit: 8, color: colors.value['--ds-text-muted'], font: { size: 11 } } },
        y: { beginAtZero: true, ticks: { precision: 0, color: colors.value['--ds-text-muted'], font: { size: 11 } }, grid: { color: colors.value['--ds-chart-grid'] } },
    },
}));

const categoryColor = { spaces: 'var(--ds-info)', haul: 'var(--ds-warn)', raketeer: 'var(--ds-accent)' };
const humanize = value => String(value).replace(/_/g, ' ').replace(/([A-Z])/g, ' $1').replace(/^./, c => c.toUpperCase()).trim();
const typeMax = computed(() => Math.max(1, ...props.analytics.types.map(t => t.count)));
const visibleTypes = computed(() => props.analytics.types.slice(0, 8));
const hiddenTypes = computed(() => Math.max(0, props.analytics.types.length - 8));
const hasFunnelData = computed(() => props.analytics.funnel.some(step => step.count > 0));
</script>

<template>
    <Head title="Analytics — Admin" />

    <AdminLayout themeable>
        <template #header>
            <div>
                <h1 class="page-title">Analytics</h1>
                <p class="page-sub">How people use Aadi · {{ rangeText }}</p>
            </div>
        </template>

        <div class="dash">
            <div class="dash-toolbar">
                <div class="tabs" role="group" aria-label="Time range">
                    <button v-for="option in analytics.range.options" :key="option" type="button" :aria-pressed="option === days" @click="setRange(option)">{{ option }} days</button>
                </div>
            </div>

            <section class="overview" aria-label="Key metrics">
                <div v-if="lead" class="panel lead-card">
                    <span class="label">{{ lead.label }}</span>
                    <strong class="lead-value">{{ format(lead.value) }}</strong>
                    <span class="delta">{{ change(lead) }}</span>
                    <div class="lead-spark" aria-hidden="true">
                        <template v-if="leadSpark">
                            <svg viewBox="0 0 100 32" preserveAspectRatio="none">
                                <polygon :points="leadSpark.area" />
                                <polyline :points="leadSpark.line" />
                            </svg>
                            <i :style="{ top: leadSpark.lastTop + '%' }"></i>
                        </template>
                        <p v-else>No views in this period</p>
                    </div>
                    <dl class="lead-subs">
                        <div v-for="step in rates" :key="step.key">
                            <dt>{{ step.label }}</dt>
                            <dd class="sub-value">{{ step.per100 === null ? '—' : step.per100 }}<small> per 100 views</small></dd>
                        </div>
                        <div>
                            <dt>Average per day</dt>
                            <dd class="sub-value">{{ (lead.value / days).toFixed(1) }}</dd>
                        </div>
                    </dl>
                </div>
                <dl class="kpi-stack">
                    <div v-for="item in secondary" :key="item.key" class="panel kpi">
                        <dt class="label">{{ item.label }}</dt>
                        <dd class="kpi-row"><span class="kpi-value">{{ format(item.value) }}</span><span class="delta">{{ change(item) }}</span></dd>
                        <dd v-if="item.hint" class="delta">{{ item.hint }}</dd>
                    </div>
                </dl>
            </section>

            <section class="context" aria-label="Growth and trust">
                <component :is="item.href ? Link : 'div'" v-for="item in context" :key="item.key" :href="item.href" class="panel kpi">
                    <span class="label">{{ item.label }}</span>
                    <span class="kpi-row"><span class="kpi-value">{{ format(item.value) }}</span><span class="delta">{{ change(item) }}</span></span>
                    <span v-if="item.hint" class="delta">{{ item.hint }}</span>
                </component>
            </section>

            <div class="grid-main">
                <section class="panel" aria-labelledby="trend-title">
                    <header class="panel-head">
                        <div><h2 id="trend-title">Activity over time</h2><p>{{ caption }}</p></div>
                        <div class="tabs" role="group" aria-label="Metric">
                            <button v-for="m in metrics" :key="m.key" type="button" :aria-pressed="m.key === metric" @click="metric = m.key"><span class="dot" :style="{ background: m.color }" />{{ m.label }}</button>
                        </div>
                    </header>
                    <div class="chart" role="img" :aria-label="`${active.label} per day. ${caption}`"><Line :data="trendData" :options="trendOptions" /></div>
                </section>

                <section class="panel insights" aria-labelledby="insights-title">
                    <header class="panel-head"><div><h2 id="insights-title">What to know</h2><p>Plain-language read of the numbers.</p></div></header>
                    <InsightList :insights="analytics.insights" />
                </section>
            </div>

            <div class="grid-sub">
                <section class="panel" aria-labelledby="reports-title">
                    <header class="panel-head"><div><h2 id="reports-title">Account reports</h2><p>Current status across all time; review decisions in the last {{ days }} days.</p></div><Link href="/admin/reports?status=all" class="panel-link">Reports →</Link></header>
                    <h3 class="report-heading">Current status</h3>
                    <ul class="report-counts"><li v-for="row in analytics.reports.statuses" :key="row.status"><span>{{ humanize(row.status) }}</span><strong>{{ row.count.toLocaleString() }}</strong></li></ul>
                    <h3 class="report-heading">Review decisions · last {{ days }} days</h3>
                    <ul class="report-counts"><li v-for="row in analytics.reports.decisions" :key="row.action"><span>{{ { confirm: 'Confirmed', dismiss: 'Dismissed', reverse: 'Reversed' }[row.action] }}</span><strong>{{ row.count.toLocaleString() }}</strong></li></ul>
                    <p class="report-note">Decisions are events; a report can be confirmed and later reversed.</p>
                </section>
                <section class="panel" aria-labelledby="deletions-title">
                    <header class="panel-head"><div><h2 id="deletions-title">Account deletions</h2><p>Why people leave · last {{ days }} days · {{ analytics.deletions.total.toLocaleString() }} requests.</p></div></header>
                    <ul v-if="analytics.deletions.reasons.length" class="funnel">
                        <li v-for="row in analytics.deletions.reasons" :key="row.reason">
                            <div class="funnel-label"><strong>{{ row.label }}</strong><span>{{ row.count.toLocaleString() }}<small> · {{ row.percent }}%</small></span></div>
                            <div class="bar" role="img" :aria-label="`${row.label}: ${row.count}`"><i :style="{ width: `${row.percent}%` }" /></div>
                        </li>
                    </ul>
                    <p v-else class="empty">No deletion requests in this period.</p>
                    <ul class="report-counts"><li v-for="row in analytics.deletions.statuses" :key="row.status"><span>{{ humanize(row.status) }}</span><strong>{{ row.count.toLocaleString() }}</strong></li></ul>
                    <p class="report-note">Reasons are kept for 6 months after the account is gone, without personal details.</p>
                </section>
                <section class="panel" aria-labelledby="funnel-title">
                    <header class="panel-head"><div><h2 id="funnel-title">Engagement</h2><p>What happens after someone views a property.</p></div></header>
                    <ul v-if="hasFunnelData" class="funnel">
                        <li v-for="step in analytics.funnel" :key="step.key">
                            <div class="funnel-label"><strong>{{ step.label }}</strong><span>{{ step.count.toLocaleString() }}<small v-if="step.per100 !== null"> · {{ step.per100 }} per 100 views</small></span></div>
                            <div class="bar" role="img" :aria-label="`${step.label}: ${step.count}`"><i :style="{ width: `${step.width}%` }" /></div>
                        </li>
                    </ul>
                    <p v-else class="empty">No activity in this period yet.</p>
                </section>

                <section class="panel" aria-labelledby="types-title">
                    <header class="panel-head"><div><h2 id="types-title">Listings by type</h2><p>What is available to browse, all categories.</p></div><Link href="/admin/listings" class="panel-link">Properties →</Link></header>
                    <ul v-if="visibleTypes.length" class="types">
                        <li v-for="row in visibleTypes" :key="row.category + row.type">
                            <span class="type-name"><i :style="{ background: categoryColor[row.category] }" />{{ humanize(row.type) }}<small>{{ row.categoryLabel }}</small></span>
                            <div class="bar"><i :style="{ width: `${(row.count / typeMax) * 100}%`, background: categoryColor[row.category] }" /></div>
                            <strong>{{ row.count }}</strong>
                        </li>
                    </ul>
                    <p v-else class="empty">No listings yet.</p>
                    <p v-if="hiddenTypes" class="more">+ {{ hiddenTypes }} more {{ hiddenTypes === 1 ? 'type' : 'types' }}</p>
                </section>

                <section class="panel" aria-labelledby="top-title">
                    <header class="panel-head"><div><h2 id="top-title">Most viewed properties</h2><p>Top listings in the last {{ days }} days.</p></div></header>
                    <ol v-if="analytics.topListings.length" class="top">
                        <li v-for="(item, i) in analytics.topListings" :key="item.id">
                            <span class="rank">{{ i + 1 }}</span>
                            <div><strong>{{ item.title }}</strong><small>{{ item.city || 'Location not provided' }}</small></div>
                            <div class="nums"><b>{{ item.views.toLocaleString() }}</b><small>views · {{ item.saves }} {{ item.saves === 1 ? 'save' : 'saves' }}</small></div>
                        </li>
                    </ol>
                    <p v-else class="empty">No properties were viewed in this period.</p>
                </section>
            </div>
        </div>
    </AdminLayout>
</template>

<style scoped>
.dash { display:flex; flex-direction:column; gap:var(--ds-space-5); color:var(--ds-text); }
.dash-toolbar { display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap; }
.dash-toolbar p { margin:0; font-size:var(--aadi-type-body); color:var(--ds-text-muted); max-width:62ch; }
.dash a:focus-visible { outline:2px solid var(--ds-focus); outline-offset:2px; }
.overview { display:grid; grid-template-columns:minmax(0, 2fr) minmax(260px, 1fr); gap:var(--ds-space-3); }
.context { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:var(--ds-space-3); }
.lead-card { padding:var(--ds-space-5); gap:var(--ds-space-1); }
.label { font-size:var(--aadi-type-caption); font-weight:500; color:var(--ds-text-muted); }
.lead-row { display:flex; align-items:flex-end; justify-content:space-between; gap:var(--ds-space-5); flex-wrap:wrap; }
.lead-value { font-size:var(--aadi-type-title); line-height:1.05; font-weight:600; letter-spacing:-.03em; font-variant-numeric:tabular-nums; color:var(--ds-text-strong); }
.delta { font-size:var(--aadi-type-caption); color:var(--ds-text-muted); font-variant-numeric:tabular-nums; }
.lead-spark { position:relative; flex:1; min-height:96px; margin-top:var(--ds-space-4); }
.lead-spark svg { position:absolute; inset:0; width:100%; height:100%; overflow:visible; }
.lead-spark polygon { fill:var(--ds-accent); opacity:.12; }
.lead-spark polyline { fill:none; stroke:var(--ds-accent); stroke-width:2; vector-effect:non-scaling-stroke; stroke-linejoin:round; stroke-linecap:round; }
.lead-spark i { position:absolute; right:0; width:8px; height:8px; margin:-4px -4px 0 0; border-radius:50%; background:var(--ds-accent); box-shadow:0 0 0 3px var(--ds-bg-surface); }
.lead-spark p { margin:0; height:48px; display:flex; align-items:center; font-size:var(--aadi-type-caption); color:var(--ds-text-muted); }
.lead-subs { margin:var(--ds-space-4) 0 0; padding-top:var(--ds-space-4); border-top:1px solid var(--ds-divider); display:flex; gap:var(--ds-space-5) var(--ds-space-6); flex-wrap:wrap; }
.lead-subs > div { display:flex; flex-direction:column; gap:2px; }
.lead-subs dt { font-size:var(--aadi-type-caption); font-weight:700; color:var(--ds-text-muted); }
.lead-subs dd { margin:0; }
.sub-value { font-size:var(--aadi-type-heading); line-height:1.2; font-weight:600; letter-spacing:-.02em; font-variant-numeric:tabular-nums; color:var(--ds-text-strong); }
.sub-value small { font-size:var(--aadi-type-caption); font-weight:500; color:var(--ds-text-muted); letter-spacing:0; }
.kpi-stack { margin:0; display:grid; grid-template-rows:repeat(3, 1fr); gap:var(--ds-space-3); }
.kpi { gap:2px; justify-content:center; }
.kpi dt, .kpi dd { margin:0; }
.kpi-row { display:flex; align-items:baseline; justify-content:space-between; gap:var(--ds-space-3); flex-wrap:wrap; }
.kpi-value { font-size:var(--aadi-type-heading); line-height:1.15; font-weight:700; letter-spacing:-.02em; font-variant-numeric:tabular-nums; color:var(--ds-text-strong); }
.overview { padding:var(--ds-space-4); border-radius:var(--ds-radius-lg); background:var(--ds-bg-surface); }
@media (max-width:1200px) { .overview { grid-template-columns:1fr; } }
@media (max-width:760px) { .context { grid-template-columns:1fr; } .lead-value { font-size:var(--aadi-type-title); } }
.grid-main { display:grid; grid-template-columns:minmax(0, 2fr) minmax(300px, 1fr); gap:16px; }
.grid-sub { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:16px; }
.panel { background:var(--ds-bg-surface); border:0; border-radius:var(--ds-radius-lg); padding:var(--ds-space-4); min-width:0; display:flex; flex-direction:column; }
.overview .panel { padding:0; border:0; background:transparent; }
.panel-head { display:flex; justify-content:space-between; align-items:flex-start; gap:12px; margin-bottom:16px; flex-wrap:wrap; }
.panel-head h2 { font-size:var(--aadi-type-body); font-weight:700; margin:0 0 4px; color:var(--ds-text-strong); }
.panel-head p { font-size:var(--aadi-type-caption); color:var(--ds-text-muted); margin:0; line-height:1.5; }
.panel-link { font-size:var(--aadi-type-caption); font-weight:700; color:var(--ds-accent); white-space:nowrap; }
.dot { display:inline-block; width:8px; height:8px; border-radius:50%; flex-shrink:0; }
.chart { position:relative; height:290px; }
.empty { font-size:var(--aadi-type-body); color:var(--ds-text-muted); margin:0; }
.more { margin:12px 0 0; font-size:var(--aadi-type-caption); color:var(--ds-text-muted); }
.report-heading { margin:0 0 8px; font-size:var(--aadi-type-caption); font-weight:700; color:var(--ds-text-muted); }
.report-counts { list-style:none; margin:0 0 16px; padding:0; }
.report-counts li { display:flex; justify-content:space-between; gap:12px; padding:6px 0; border-bottom:1px solid var(--ds-divider); font-size:var(--aadi-type-body); }
.report-counts strong { font-variant-numeric:tabular-nums; }
.report-note { margin:0; font-size:var(--aadi-type-caption); color:var(--ds-text-muted); line-height:1.5; }

.funnel, .types, .top { list-style:none; margin:0; padding:0; display:flex; flex-direction:column; }
.funnel { gap:18px; }
.funnel-label { display:flex; justify-content:space-between; align-items:baseline; gap:12px; margin-bottom:6px; font-size:var(--aadi-type-body); }
.funnel-label span { font-weight:700; font-variant-numeric:tabular-nums; }
.funnel-label small { font-weight:500; color:var(--ds-text-muted); font-size:var(--aadi-type-caption); }
.bar { height:10px; border-radius:6px; background:var(--ds-bg-subtle); overflow:hidden; }
.bar i { display:block; height:100%; border-radius:6px; background:var(--ds-info); }
.funnel li:nth-child(1) .bar i { background:var(--ds-info); }
.funnel li:nth-child(2) .bar i { background:var(--ds-warn); }
.funnel li:nth-child(3) .bar i { background:var(--ds-info); }
.funnel li:nth-child(4) .bar i { background:var(--ds-accent); }

.types { gap:14px; }
.types li { display:grid; grid-template-columns:minmax(110px, 1.1fr) minmax(0, 1.2fr) 28px; gap:12px; align-items:center; font-size:var(--aadi-type-body); }
.type-name { display:flex; flex-wrap:wrap; align-items:center; gap:2px 8px; font-weight:600; min-width:0; }
.type-name i { width:8px; height:8px; border-radius:50%; flex-shrink:0; }
.type-name small { flex-basis:100%; margin-left:16px; font-size:var(--aadi-type-caption); font-weight:500; color:var(--ds-text-muted); }
.types strong { text-align:right; font-variant-numeric:tabular-nums; }

.top { gap:0; }
.top li { display:grid; grid-template-columns:auto minmax(0, 1fr) auto; gap:12px; align-items:center; padding:11px 0; }
.top li + li { border-top:1px solid var(--ds-divider); }
.rank { display:grid; place-items:center; width:26px; height:26px; border-radius:50%; background:var(--ds-info-bg); color:var(--ds-accent); font-size:var(--aadi-type-caption); font-weight:700; }
.top strong { display:block; font-size:var(--aadi-type-body); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.top small { display:block; font-size:var(--aadi-type-caption); color:var(--ds-text-muted); margin-top:2px; }
.nums { text-align:right; }
.nums b { font-size:var(--aadi-type-body); font-variant-numeric:tabular-nums; }

@media (max-width:1200px) { .grid-main { grid-template-columns:1fr; } .grid-sub { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
@media (max-width:760px) { .grid-sub { grid-template-columns:1fr; } .chart { height:240px; } .dash-toolbar p { display:none; } }
</style>
