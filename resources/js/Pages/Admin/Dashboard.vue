<script setup>
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import InsightList from '@/Components/Admin/InsightList.vue';
import { useAdminTheme, readTokens } from '@/composables/useAdminTheme';
import { Chart as ChartJS, CategoryScale, LinearScale, PointElement, LineElement, Tooltip } from 'chart.js';
import { Line } from 'vue-chartjs';

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, Tooltip);

const props = defineProps({ overview: { type: Object, required: true } });

const days = computed(() => props.overview.range.days);
const dayLabel = date => new Date(`${date}T00:00:00`).toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
const rangeText = computed(() => `${dayLabel(props.overview.range.from)} – ${dayLabel(props.overview.range.to)}`);

const loading = ref(false);
const failed = ref(false);
let lastRange = null;
function setRange(value, force = false) {
    if ((value === days.value && !force) || loading.value) return;
    failed.value = false;
    lastRange = value;
    router.get('/admin/dashboard', { range: value }, {
        preserveScroll: true, preserveState: true, only: ['overview'],
        onStart: () => { loading.value = true; },
        onError: () => { failed.value = true; },
        onFinish: () => { loading.value = false; },
    });
}
const retry = () => setRange(lastRange ?? days.value, true);

const kpi = key => props.overview.kpis.find(k => k.key === key);
const queue = computed(() => ['approvals', 'tickets', 'reports'].map(kpi).filter(Boolean));
const queueTotal = computed(() => queue.value.reduce((n, k) => n + (k.value || 0), 0));
const verified = computed(() => kpi('verified'));
const lead = computed(() => kpi('users'));
const secondary = computed(() => ['listings', 'views', 'engagement'].map(kpi).filter(Boolean));
const format = value => (value === null || value === undefined ? '—' : Number(value).toLocaleString());

const signed = n => `${n > 0 ? '+' : n < 0 ? '−' : ''}${Math.abs(n).toLocaleString()}`;
function change(item) {
    if (item.key === 'listings') {
        return item.newInRange > 0 ? `${signed(item.newInRange)} new in ${days.value} days` : `No new in ${days.value} days`;
    }
    if (item.previousInRange === undefined || item.previousInRange === null) return null;
    const diff = item.newInRange - item.previousInRange;
    if (item.previousInRange >= 10 && item.delta !== null) return `${item.delta > 0 ? '+' : item.delta < 0 ? '−' : ''}${Math.abs(item.delta)}% vs previous ${days.value} days`;
    return `${signed(diff)} vs ${item.previousInRange.toLocaleString()} previous ${days.value} days`;
}

const spark = computed(() => {
    const series = lead.value?.series || [];
    if (series.length < 2 || !series.some(n => n > 0)) return null;
    const max = Math.max(...series);
    return series.map((n, i) => `${((i / (series.length - 1)) * 100).toFixed(1)},${(30 - (n / max) * 26).toFixed(1)}`).join(' ');
});

const metrics = [
    { key: 'users', label: 'New users' },
    { key: 'listings', label: 'New listings' },
    { key: 'views', label: 'Listing views' },
    { key: 'engagement', label: 'Engagement' },
    { key: 'reports', label: 'Reports' },
];
const metric = ref(metrics.find(m => (props.overview.trend.series[m.key] || []).some(n => n > 0))?.key ?? 'users');
const active = computed(() => metrics.find(m => m.key === metric.value));
const series = computed(() => props.overview.trend.series[metric.value] || []);
const total = computed(() => series.value.reduce((a, b) => a + b, 0));
const peakIndex = computed(() => series.value.indexOf(Math.max(...series.value, 0)));
const caption = computed(() => {
    if (!total.value) return `No ${active.value.label.toLowerCase()} recorded in this period.`;
    const average = (total.value / days.value).toFixed(1);
    return `${total.value.toLocaleString()} total · ${average} per day · peak on ${dayLabel(props.overview.trend.dates[peakIndex.value])} (${series.value[peakIndex.value]})`;
});

// Chart.js draws to canvas, so it cannot read CSS variables: copy the active theme's tokens.
const { theme } = useAdminTheme();
const colors = ref({ line: '#137671', grid: '#eef2f1', tick: '#586e6c', tipBg: '#0f2f2c', tipText: '#fff' });
function syncColors() {
    const t = readTokens(['--ds-chart-line', '--ds-chart-grid', '--ds-text-muted', '--ds-text-strong', '--ds-bg-surface']);
    if (!t['--ds-chart-line']) return;
    colors.value = { line: t['--ds-chart-line'], grid: t['--ds-chart-grid'], tick: t['--ds-text-muted'], tipBg: t['--ds-text-strong'], tipText: t['--ds-bg-surface'] };
}
onMounted(syncColors);
watch(theme, () => nextTick(syncColors));

const trendData = computed(() => ({
    labels: props.overview.trend.dates.map(dayLabel),
    datasets: [{ label: active.value.label, data: series.value, borderColor: colors.value.line, backgroundColor: colors.value.line, tension: .3, cubicInterpolationMode: 'monotone', pointRadius: 0, pointHoverRadius: 4, borderWidth: 2 }],
}));
const trendOptions = computed(() => ({
    responsive: true, maintainAspectRatio: false,
    interaction: { mode: 'index', intersect: false },
    plugins: { legend: { display: false }, tooltip: { padding: 10, displayColors: false, backgroundColor: colors.value.tipBg, titleColor: colors.value.tipText, bodyColor: colors.value.tipText } },
    scales: {
        x: { grid: { display: false }, border: { display: false }, ticks: { maxTicksLimit: 4, maxRotation: 0, color: colors.value.tick, font: { size: 11 } } },
        y: { beginAtZero: true, ticks: { precision: 0, maxTicksLimit: 4, color: colors.value.tick, font: { size: 11 } }, grid: { color: colors.value.grid }, border: { display: false } },
    },
}));

const supplyMax = computed(() => Math.max(1, ...props.overview.supply.map(s => s.live)));
const rowTotal = row => Math.max(1, row.approved + row.pending + row.rejected);
const pct = (n, row) => `${(n / rowTotal(row)) * 100}%`;

const typeLabels = { user: 'User', spaces: 'Space', haul: 'Haul', raketeer: 'Raket', application: 'Application' };
const initials = title => title.replace(/[^\p{L}\p{N} ]/gu, '').split(/\s+/).filter(Boolean).slice(0, 2).map(w => w[0]).join('').toUpperCase() || '·';
function ago(iso) {
    const minutes = Math.max(0, Math.round((Date.now() - new Date(iso).getTime()) / 60000));
    if (minutes < 60) return `${minutes || 1}m ago`;
    if (minutes < 1440) return `${Math.round(minutes / 60)}h ago`;
    if (minutes < 43200) return `${Math.round(minutes / 1440)}d ago`;
    return new Date(iso).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
}
</script>

<template>
    <Head title="Admin Dashboard" />

    <AdminLayout themeable>
        <template #header>
            <div>
                <h1 class="page-title">Dashboard</h1>
                <p class="page-sub">Marketplace overview · {{ rangeText }}</p>
            </div>
        </template>

        <div class="dash" :aria-busy="loading" :class="{ loading }">
            <div class="dash-toolbar">
                <h2>Needs attention</h2>
                <div class="tabs" role="group" aria-label="Time range">
                    <button v-for="option in overview.range.options" :key="option" type="button" :aria-pressed="option === days" @click="setRange(option)">{{ option }} days</button>
                </div>
            </div>

            <p v-if="failed" class="banner" role="alert">Couldn't update the dashboard. The numbers below may be from the previous range. <button type="button" @click="retry">Try again</button></p>

            <section class="queue" aria-label="Items waiting for an admin">
                <Link v-for="item in queue" :key="item.key" :href="item.href" class="queue-item" :class="{ waiting: item.value > 0 }">
                    <strong class="queue-count">{{ format(item.value) }}</strong>
                    <span class="queue-text"><span class="queue-label">{{ item.label }}</span><span class="queue-hint">{{ item.hint }}</span></span>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6" /></svg>
                </Link>
                <p v-if="queueTotal === 0" class="queue-clear">All queues are clear.</p>
            </section>

            <section class="overview" aria-labelledby="growth-title">
                <h2 id="growth-title" class="sr-only">Marketplace growth</h2>
                <div v-if="lead" class="panel lead-card">
                    <span class="label">{{ lead.label }}</span>
                    <div class="lead-row">
                        <strong class="lead-value">{{ format(lead.value) }}</strong>
                        <div class="lead-spark" aria-hidden="true">
                            <svg v-if="spark" viewBox="0 0 100 32" preserveAspectRatio="none"><polyline :points="spark" /></svg>
                            <p v-else>No sign-ups in this period</p>
                        </div>
                    </div>
                    <span class="delta">Registered accounts</span>
                    <dl class="lead-subs">
                        <div>
                            <dt>New in {{ days }} days</dt>
                            <dd class="sub-value">{{ signed(lead.newInRange) }}</dd>
                        </div>
                        <div v-if="verified">
                            <dt>Email verified</dt>
                            <dd class="sub-value">{{ format(verified.value) }}%</dd>
                            <dd class="delta">{{ verified.hint }}</dd>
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

            <section class="panel" aria-labelledby="trend-title">
                <header class="panel-head">
                    <div><h2 id="trend-title">Activity over time</h2><p>{{ caption }}</p></div>
                    <div class="tabs" role="group" aria-label="Metric">
                        <button v-for="m in metrics" :key="m.key" type="button" :aria-pressed="m.key === metric" @click="metric = m.key">{{ m.label }}</button>
                    </div>
                </header>
                <div v-if="total" class="chart" role="img" :aria-label="`${active.label} per day. ${caption}`"><Line :data="trendData" :options="trendOptions" /></div>
                <p v-else class="empty chart-empty">{{ caption }}</p>
            </section>

            <div class="grid-sub">
                <section class="panel" aria-labelledby="insights-title">
                    <header class="panel-head"><div><h2 id="insights-title">What to know</h2><p>Plain-language read of the numbers.</p></div></header>
                    <InsightList :insights="overview.insights" />
                </section>

                <section class="panel" aria-labelledby="supply-title">
                    <header class="panel-head"><div><h2 id="supply-title">Live supply</h2><p>Listings visible to customers.</p></div></header>
                    <ul class="rows">
                        <li v-for="row in overview.supply" :key="row.key">
                            <div class="row-top"><span>{{ row.label }}</span><strong>{{ row.live }}</strong></div>
                            <div class="bar" aria-hidden="true"><span class="seg approved" :style="{ width: `${(row.live / supplyMax) * 100}%` }" /></div>
                            <small>{{ row.other ? `${row.other} not live` : 'All live' }}</small>
                        </li>
                    </ul>
                </section>

                <section class="panel" aria-labelledby="pipeline-title">
                    <header class="panel-head"><div><h2 id="pipeline-title">Provider pipeline</h2><p>Who can publish, by role.</p></div><Link href="/admin/approvals" class="panel-link">Approvals</Link></header>
                    <ul class="rows">
                        <li v-for="row in overview.pipeline" :key="row.key">
                            <div class="row-top"><span>{{ row.label }}</span><small>{{ row.approved }} approved · {{ row.pending }} pending · {{ row.rejected }} rejected</small></div>
                            <div class="bar" role="img" :aria-label="`${row.label}: ${row.approved} approved, ${row.pending} pending, ${row.rejected} rejected`">
                                <span class="seg approved" :style="{ width: pct(row.approved, row) }" /><span class="seg pending" :style="{ width: pct(row.pending, row) }" /><span class="seg rejected" :style="{ width: pct(row.rejected, row) }" />
                            </div>
                        </li>
                    </ul>
                    <p class="key"><span class="swatch approved" />Approved <span class="swatch pending" />Pending <span class="swatch rejected" />Rejected</p>
                </section>
            </div>

            <section class="panel" aria-labelledby="activity-title">
                <header class="panel-head"><div><h2 id="activity-title">Recent activity</h2><p>Latest sign-ups, listings and applications.</p></div></header>
                <ul v-if="overview.activity.length" class="activity">
                    <li v-for="(item, i) in overview.activity" :key="i">
                        <span class="avatar" aria-hidden="true">{{ initials(item.title) }}</span>
                        <Link :href="item.href"><strong>{{ item.title }}</strong><span>{{ item.meta }}</span></Link>
                        <span class="chip">{{ typeLabels[item.type] || 'Update' }}</span>
                        <time :datetime="item.at">{{ ago(item.at) }}</time>
                    </li>
                </ul>
                <p v-else class="empty">No activity yet.</p>
            </section>
        </div>
    </AdminLayout>
</template>

<style scoped>
.dash { display:flex; flex-direction:column; gap:var(--ds-space-3); color:var(--ds-text); transition:opacity 160ms var(--ds-ease); }
.dash.loading { opacity:.6; }
.sr-only { position:absolute; width:1px; height:1px; overflow:hidden; clip:rect(0 0 0 0); white-space:nowrap; }
.dash-toolbar { display:flex; align-items:center; justify-content:space-between; gap:var(--ds-space-4); flex-wrap:wrap; }
.dash-toolbar h2 { margin:0; font-size:16px; font-weight:700; color:var(--ds-text-strong); }

.dash a:focus-visible, .banner button:focus-visible { outline:2px solid var(--ds-focus); outline-offset:2px; }
.banner { margin:0; padding:var(--ds-space-3) var(--ds-space-4); border:1px solid var(--ds-warn-border); border-radius:var(--ds-radius-lg); background:var(--ds-warn-soft); color:var(--ds-warn-text); font-size:13px; }
.banner button { margin-left:var(--ds-space-2); min-height:36px; font-weight:700; text-decoration:underline; cursor:pointer; color:inherit; }

.queue { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:var(--ds-space-3); }
.queue-item { display:flex; align-items:center; gap:14px; min-height:64px; padding:var(--ds-space-3) var(--ds-space-4); background:var(--ds-bg-surface); border:1px solid var(--ds-border); border-radius:var(--ds-radius-lg); transition:border-color 160ms var(--ds-ease); }
@media (hover:hover) and (pointer:fine) { .queue-item:hover { border-color:var(--ds-accent); } }
.queue-count { font-size:24px; line-height:1; font-weight:700; font-variant-numeric:tabular-nums; color:var(--ds-text-muted); min-width:28px; }
.queue-item.waiting .queue-count { color:var(--ds-warn-text); }
.queue-text { display:flex; flex-direction:column; min-width:0; flex:1; }
.queue-label { font-size:13px; font-weight:700; }
.queue-hint { font-size:12px; color:var(--ds-text-muted); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.queue-item svg { width:16px; height:16px; fill:none; stroke:var(--ds-text-muted); stroke-width:2; stroke-linecap:round; stroke-linejoin:round; flex-shrink:0; }
.queue-clear { grid-column:1 / -1; margin:-4px 0 0; font-size:12px; color:var(--ds-text-muted); }

.panel { background:var(--ds-bg-surface); border:1px solid var(--ds-border); border-radius:var(--ds-radius-lg); padding:var(--ds-space-4); min-width:0; display:flex; flex-direction:column; }
.overview { display:grid; grid-template-columns:minmax(0, 2fr) minmax(260px, 1fr); gap:var(--ds-space-3); }
.lead-card { padding:var(--ds-space-5); gap:var(--ds-space-1); }
.label { font-size:12px; font-weight:700; color:var(--ds-text-muted); }
.lead-row { display:flex; align-items:flex-end; justify-content:space-between; gap:var(--ds-space-5); flex-wrap:wrap; }
.lead-value { font-size:52px; line-height:1.05; font-weight:700; letter-spacing:-.03em; font-variant-numeric:tabular-nums; color:var(--ds-text-strong); }
.delta { font-size:12px; color:var(--ds-text-muted); font-variant-numeric:tabular-nums; }
.lead-spark { width:min(100%, 260px); }
.lead-spark svg { display:block; width:100%; height:48px; }
.lead-spark polyline { fill:none; stroke:var(--ds-accent); stroke-width:2; vector-effect:non-scaling-stroke; stroke-linejoin:round; stroke-linecap:round; }
.lead-spark p { margin:0; height:48px; display:flex; align-items:center; font-size:12px; color:var(--ds-text-muted); border-bottom:1px dashed var(--ds-border); }
.lead-subs { margin:var(--ds-space-4) 0 0; padding-top:var(--ds-space-4); border-top:1px solid var(--ds-border-subtle); display:flex; gap:var(--ds-space-5) 48px; flex-wrap:wrap; }
.lead-subs > div { display:flex; flex-direction:column; gap:2px; }
.lead-subs dt { font-size:12px; font-weight:700; color:var(--ds-text-muted); }
.lead-subs dd { margin:0; }
.sub-value { font-size:24px; line-height:1.2; font-weight:700; letter-spacing:-.02em; font-variant-numeric:tabular-nums; color:var(--ds-text-strong); }

.kpi-stack { margin:0; display:grid; grid-template-rows:repeat(3, 1fr); gap:var(--ds-space-3); }
.kpi { gap:2px; justify-content:center; }
.kpi dt, .kpi dd { margin:0; }
.kpi-row { display:flex; align-items:baseline; justify-content:space-between; gap:var(--ds-space-3); flex-wrap:wrap; }
.kpi-value { font-size:26px; line-height:1.15; font-weight:700; letter-spacing:-.02em; font-variant-numeric:tabular-nums; color:var(--ds-text-strong); }

.grid-sub { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:var(--ds-space-3); }
.panel-head { display:flex; justify-content:space-between; align-items:flex-start; gap:var(--ds-space-3); margin-bottom:var(--ds-space-4); flex-wrap:wrap; }
.panel-head h2 { font-size:16px; font-weight:700; margin:0 0 4px; color:var(--ds-text-strong); }
.panel-head p { font-size:12px; color:var(--ds-text-muted); margin:0; line-height:1.5; }
.panel-link { font-size:12px; font-weight:700; color:var(--ds-accent); text-decoration:underline; white-space:nowrap; }
.chart { position:relative; height:260px; }
.chart-empty { display:grid; place-items:center; height:260px; margin:0; border:1px dashed var(--ds-border); border-radius:var(--ds-radius-md); }
.rows { list-style:none; margin:0; padding:0; display:flex; flex-direction:column; gap:18px; }
.row-top { display:flex; justify-content:space-between; align-items:baseline; gap:var(--ds-space-3); margin-bottom:6px; font-size:13px; }
.row-top small, .rows small { font-size:12px; color:var(--ds-text-muted); }
.rows li > small { display:block; margin-top:4px; }
.bar { display:flex; height:8px; border-radius:var(--ds-radius-sm); background:var(--ds-border-subtle); overflow:hidden; }
.seg.approved, .swatch.approved { background:var(--ds-accent); }
.seg.pending, .swatch.pending { background:var(--ds-pending); }
.seg.rejected, .swatch.rejected { background:var(--ds-danger); }
.key { display:flex; align-items:center; gap:6px; flex-wrap:wrap; margin:auto 0 0; padding-top:var(--ds-space-4); font-size:12px; color:var(--ds-text-muted); }
.swatch { display:inline-block; width:8px; height:8px; border-radius:2px; margin-left:var(--ds-space-2); }
.key .swatch:first-child { margin-left:0; }

.activity { list-style:none; margin:0; padding:0; display:flex; flex-direction:column; }
.activity li { display:grid; grid-template-columns:auto minmax(0, 1fr) auto 72px; gap:var(--ds-space-3); align-items:center; padding:10px 0; border-top:1px solid var(--ds-border-subtle); }
.activity li:first-child { border-top:0; padding-top:0; }
.avatar { display:grid; place-items:center; width:28px; height:28px; border-radius:50%; background:var(--ds-bg-subtle); border:1px solid var(--ds-border); font-size:10px; font-weight:700; letter-spacing:.02em; color:var(--ds-text-muted); }
.activity a { display:flex; flex-direction:column; min-width:0; }
.activity a strong { font-size:13px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.activity a span { font-size:12px; color:var(--ds-text-muted); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.activity a:hover strong { text-decoration:underline; }
.chip { padding:2px var(--ds-space-2); border:1px solid var(--ds-border); border-radius:var(--ds-radius-sm); background:var(--ds-bg-subtle); font-size:11px; font-weight:700; color:var(--ds-text-muted); white-space:nowrap; }
.activity time { font-size:12px; color:var(--ds-text-muted); white-space:nowrap; font-variant-numeric:tabular-nums; text-align:right; }
.empty { font-size:13px; color:var(--ds-text-muted); }
@media (max-width:1200px) { .grid-sub { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
@media (max-width:900px) { .queue, .overview { grid-template-columns:1fr; } .kpi-stack { grid-template-rows:none; } }
@media (max-width:760px) { .grid-sub { grid-template-columns:1fr; } .tabs { overflow-x:auto; max-width:100%; } .chart, .chart-empty { height:220px; } .lead-value { font-size:40px; } .activity li { grid-template-columns:auto minmax(0, 1fr) auto; } .activity time { display:none; } }
@media (prefers-reduced-motion:reduce) { .dash, .range button, .tabs button, .queue-item { transition:none; } .range button:active, .tabs button:active { transform:none; } }
</style>
