<script setup lang="ts">
import { nextTick, onBeforeUnmount, onMounted, ref, computed, useId, watch } from 'vue';

const props = defineProps<{ resetKey: string; visible?: boolean; selectedId?: string | null }>();
const emit = defineEmits<{ 'mode-change': [mode: string] }>();
const id = useId();
const preferredMode = ref('carousel');
const isMobile = ref(false);
const mode = computed(() => preferredMode.value === 'single' && !isMobile.value ? 'carousel' : preferredMode.value);
const position = ref(1), total = ref(0);
const modes = [{key:'carousel', label:'Carousel', icon:'M3 5h5v14H3zM11 5h10v14H11z'}, {key:'list', label:'List', icon:'M8 6h13M8 12h13M8 18h13M3 6h1M3 12h1M3 18h1'}, {key:'single', label:'Swipe', icon:'M7 4h10v16H7zM3 9l-2 3 2 3M21 9l2 3-2 3'}];
const availableModes = computed(() => modes.filter(item => item.key !== 'single' || isMobile.value));
const description = computed(() => mode.value === 'list' ? 'Matching listings' : 'Listing cards. Use left and right arrow keys to browse.');
function revealSelected() {
    const element = rail.value;
    const card = Array.from(element?.children || []).find(child => child.id === 'map-card-' + props.selectedId) as HTMLElement | undefined;
    if (!element || !card) return;
    if (mode.value === 'list') element.scrollTo({top:card.offsetTop - element.offsetTop, behavior:'auto'});
    else element.scrollTo({left:card.offsetLeft - element.offsetLeft - parseFloat(getComputedStyle(element).paddingLeft), behavior:'auto'});
}

const rail = ref<HTMLElement>();
const previous = ref<HTMLButtonElement>();
const next = ref<HTMLButtonElement>();
const canPrevious = ref(false), canNext = ref(false);
let observer: ResizeObserver | undefined;
let mobileQuery: MediaQueryList | undefined;
function updateMobile() {
    if (!mobileQuery?.matches && document.activeElement?.getAttribute('data-view') === 'single') rail.value?.focus({ preventScroll: true });
    isMobile.value = mobileQuery?.matches ?? false;
}

function measure() {
    const element = rail.value;
    if (!element) return;
    total.value = element.children.length;
    const card = element.firstElementChild as HTMLElement | null;
    const step = card ? card.getBoundingClientRect().width + parseFloat(getComputedStyle(element).gap || '0') : 1;
    position.value = Math.min(total.value, Math.max(1, Math.round(element.scrollLeft / step) + 1));
    Array.from(element.children).forEach((child, index) => { (child as HTMLElement).inert = mode.value === 'single' && index !== position.value - 1; });
    canPrevious.value = element.scrollLeft > 2;
    canNext.value = element.scrollWidth - element.clientWidth - element.scrollLeft > 2;
    if ((!canPrevious.value && document.activeElement === previous.value) ||
        (!canNext.value && document.activeElement === next.value)) element.focus({ preventScroll: true });
}
function move(direction: number) {
    const element = rail.value;
    if (!element) return;
    const card = element.firstElementChild as HTMLElement | null;
    const step = card ? card.getBoundingClientRect().width + parseFloat(getComputedStyle(element).gap || '0') : element.clientWidth;
    const count = mode.value === 'single' ? 1 : Math.max(1, Math.floor(element.clientWidth / step));
    element.scrollBy({ left: direction * step * count, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
}
function keydown(event: KeyboardEvent) {
    // Preserve arrow-key behavior within card links, checkboxes and other controls.
    if (event.target !== rail.value || mode.value === 'list') return;
    if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
        event.preventDefault(); move(event.key === 'ArrowLeft' ? -1 : 1);
    }
}
async function refresh(reset = false) {
    await nextTick();
    if (reset) rail.value?.scrollTo({ left: 0, top: 0, behavior: 'instant' });
    observer?.disconnect();
    if (rail.value) {
        observer?.observe(rail.value);
        Array.from(rail.value.children).forEach(child => observer?.observe(child));
    }
    measure();
}
onMounted(() => {
    mobileQuery = window.matchMedia('(max-width: 700px)');
    updateMobile();
    mobileQuery.addEventListener('change', updateMobile);
    try { const saved = localStorage.getItem('aadi-listing-view'); if (modes.some(item => item.key === saved)) preferredMode.value = saved!; } catch {}
    emit('mode-change', mode.value);
    observer = new ResizeObserver(measure); refresh();
});
watch(preferredMode, () => { try { localStorage.setItem('aadi-listing-view', preferredMode.value); } catch {} });
watch(mode, async () => { emit('mode-change', mode.value); await refresh(true); revealSelected(); });
watch(() => props.selectedId, async () => { await nextTick(); revealSelected(); });
watch(() => props.resetKey, () => refresh(true));
watch(() => props.visible, () => refresh());
onBeforeUnmount(() => {
    observer?.disconnect();
    mobileQuery?.removeEventListener('change', updateMobile);
});
</script>

<template>
    <div class="listing-carousel" :class="'view-' + mode" role="region" aria-label="Matching listing cards">
        <div class="view-toolbar"><div class="view-modes" role="group" aria-label="Listing view"><button v-for="view in availableModes" :key="view.key" type="button" :data-view="view.key" :aria-pressed="mode === view.key" :aria-controls="id" @click="preferredMode = view.key"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path :d="view.icon"/></svg>{{ view.label }}</button></div><span v-if="mode === 'single'" class="view-position" aria-live="polite">{{ position }} / {{ total }}</span></div>
        <div :id="id" ref="rail" class="map-card-rail carousel-rail" tabindex="0"
            :aria-label="description" @scroll.passive="measure" @keydown="keydown">
            <slot />
        </div>
        <button v-show="mode !== 'list' && canPrevious" ref="previous" type="button" class="carousel-arrow carousel-previous"
            aria-label="Show previous listings" :aria-controls="id" @click="move(-1)">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m14 6-6 6 6 6" /></svg>
        </button>
        <button v-show="mode !== 'list' && canNext" ref="next" type="button" class="carousel-arrow carousel-next"
            aria-label="Show more listings" :aria-controls="id" @click="move(1)">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m10 6 6 6-6 6" /></svg>
        </button>
    </div>
</template>

<style scoped>
.listing-carousel { position: relative; }
.view-toolbar { display:flex; align-items:center; gap:12px; margin:0 24px 8px; }
.view-modes { display:flex; padding:3px; border:1px solid #dde2e9; border-radius:12px; background:#fff; }
.view-modes button { display:flex; align-items:center; gap:6px; min-height:44px; padding:8px 12px; border-radius:9px; font-size:12px; font-weight:700; color:#0b3a38; }
.view-modes svg { width:18px; height:18px; }
.view-modes button[aria-pressed=true] { background:#fff3bf; }
.view-position { background:white; border-radius:12px; padding:10px; font-size:12px; font-variant-numeric:tabular-nums; }
.view-single, .view-list { display:flex; flex:1; min-height:0; flex-direction:column; }
.view-single .carousel-rail { flex:1; min-height:0; gap:0; padding:0; overflow-x:auto; overflow-y:hidden; scroll-snap-type:x mandatory; }
.view-single :deep(.map-listing) { box-sizing:border-box; flex:0 0 100%; max-width:none; display:block; overflow-y:auto; overscroll-behavior-y:contain; scrollbar-width:none; -ms-overflow-style:none; border:0; border-radius:0; box-shadow:none; scroll-snap-align:start; scroll-snap-stop:always; }
.view-single :deep(.map-listing::-webkit-scrollbar) { display:none; }
.view-single :deep(.market-card-media) { width:100%; height:clamp(200px, 42dvh, 480px); aspect-ratio:auto; }
.view-single :deep(.market-card-copy) { max-width:720px; margin:auto; padding:20px; }
.view-single :deep(.market-card-title) { font-size:clamp(22px, 4vw, 32px); }
.view-single :deep(.market-card-price) { font-size:24px; }
.view-list .carousel-rail { display:grid; align-content:start; grid-auto-rows:max-content; flex:1; min-height:0; gap:12px; overflow-x:hidden; overflow-y:auto; overscroll-behavior:contain; scroll-snap-type:none; }
.view-list :deep(.map-listing) { width:100%; max-width:none; display:block; }
.view-list :deep(.market-card-open) { display:grid; grid-template-columns:110px minmax(0,1fr); gap:12px; }
.view-list :deep(.market-card-copy) { padding:0; }
.view-list :deep(.market-card-media) { height:100%; min-height:100px; aspect-ratio:auto; }
@media (min-width:701px) {
    .view-carousel :deep(.map-listing) { display:block; }
    .view-carousel :deep(.market-card-open) { display:grid; grid-template-columns:112px minmax(0,1fr); gap:10px; }
    .view-carousel :deep(.market-card-media) { height:100%; min-height:112px; aspect-ratio:auto; }
    .view-carousel :deep(.market-card-copy) { padding:2px 0; }
}
@media(max-width:700px) {
    .view-carousel :deep(.map-listing) { display:block; }
    .view-carousel :deep(.market-card-open) { display:grid; grid-template-columns:100px minmax(0,1fr); gap:8px; }
    .view-carousel :deep(.market-card-media) { height:100%; min-height:100px; aspect-ratio:auto; }
    .view-carousel :deep(.market-card-copy) { padding:0; }
}
@media(max-width:700px) { .view-toolbar { margin-inline:12px; } }

.carousel-rail { scrollbar-width: none; -ms-overflow-style: none; overscroll-behavior-x: contain; }
:deep(.market-card-compare) { top:auto; bottom:8px; right:8px; }
:deep(.market-card-copy) { padding-right:48px; }
.carousel-rail::-webkit-scrollbar { display: none; }
.carousel-arrow { position: absolute; top: 50%; transform: translateY(-50%); z-index: 2; display: grid; place-items: center; width: 44px; height: 44px; border: 1px solid #ffffffdf; border-radius: 50%; background: #ffffffd9; color: var(--aadi-dark, #0b3a38); box-shadow: 0 4px 18px #0b3a3833; backdrop-filter: blur(14px) saturate(140%); -webkit-backdrop-filter: blur(14px) saturate(140%); transition: background .15s ease, box-shadow .15s ease; }
@media (hover:hover) and (pointer:fine) { .carousel-arrow:hover { background: #e3f6f4f2; box-shadow: 0 5px 20px #0b3a3840; } }
.carousel-arrow svg { width: 22px; height: 22px; }
.carousel-previous { left: 8px; }
.carousel-next { right: 8px; }
@media (prefers-reduced-motion: reduce) { .carousel-arrow { transition: none; } }
</style>
