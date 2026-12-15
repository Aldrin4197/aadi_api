import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const STORAGE_KEY = 'aadi-table-view';
const CARD_BREAKPOINT = 1100;

/**
 * Table or grid (card) presentation for an admin table. Tables fall back to cards when the content
 * column is narrower than CARD_BREAKPOINT, so the choice is only offered when both layouts fit.
 * The preference is shared by every table and read before the first render to avoid a layout flash.
 */
export function useTableView() {
    let saved = 'table';
    try { saved = localStorage.getItem(STORAGE_KEY) === 'grid' ? 'grid' : 'table'; } catch { /* storage unavailable */ }

    const view = ref(saved);
    const wrap = ref(null);
    const narrow = ref(typeof window !== 'undefined' && window.innerWidth < CARD_BREAKPOINT + 320);
    const isCards = computed(() => narrow.value || view.value === 'grid');
    let observer;

    function setView(next) {
        view.value = next === 'grid' ? 'grid' : 'table';
        try { localStorage.setItem(STORAGE_KEY, view.value); } catch { /* storage unavailable */ }
    }

    onMounted(() => {
        if (!wrap.value || typeof ResizeObserver === 'undefined') return;
        const measure = () => { narrow.value = wrap.value.clientWidth <= CARD_BREAKPOINT; };
        measure();
        observer = new ResizeObserver(measure);
        observer.observe(wrap.value);
    });
    onBeforeUnmount(() => observer?.disconnect());

    return { wrap, view, setView, narrow, isCards };
}
