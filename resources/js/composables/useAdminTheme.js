import { ref } from 'vue';

const STORAGE_KEY = 'aadi-admin-theme';

function initial() {
    try {
        const saved = localStorage.getItem(STORAGE_KEY);
        if (saved === 'light' || saved === 'dark') return saved;
    } catch { /* storage unavailable */ }
    return typeof matchMedia === 'function' && matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
}

// Module-level so every component (layout toggle, chart colours) sees the same value, and so the
// saved theme is known before the first render of a remounted layout.
const theme = ref(initial());

export function useAdminTheme() {
    function toggle() {
        theme.value = theme.value === 'dark' ? 'light' : 'dark';
        try { localStorage.setItem(STORAGE_KEY, theme.value); } catch { /* storage unavailable */ }
    }

    return { theme, toggle };
}

export function readTokens(names) {
    const shell = document.querySelector('[data-theme]');
    if (!shell) return {};
    const style = getComputedStyle(shell);
    return Object.fromEntries(names.map(name => [name, style.getPropertyValue(name).trim()]));
}
