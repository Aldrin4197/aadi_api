<script setup>
// Opens the sidebar's navigation palette, which already answers to "/".
function open() {
    document.dispatchEvent(new KeyboardEvent('keydown', { key: '/', bubbles: true, cancelable: true }));
}
</script>

<template>
    <button type="button" class="header-search" aria-label="Search navigation" aria-keyshortcuts="/" @click="open">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></svg>
        <span>Search</span>
        <kbd>/</kbd>
    </button>
</template>

<style scoped>
.header-search { display: inline-flex; align-items: center; gap: var(--ds-space-2); min-width: 220px; height: 36px; padding: 0 var(--ds-space-2) 0 var(--ds-space-3); border: 1px solid var(--ds-border); border-radius: var(--ds-radius-md); background: var(--ds-bg-page); color: var(--ds-text-muted); font: inherit; font-size: var(--aadi-type-caption); cursor: pointer; transition: border-color .16s var(--ds-ease), color .16s var(--ds-ease); }
.header-search:hover { border-color: var(--ds-text-muted); color: var(--ds-text); }
.header-search:focus-visible { outline: 2px solid var(--ds-focus); outline-offset: 2px; }
svg { width: 16px; height: 16px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; }
span { flex: 1; text-align: left; }
kbd { display: grid; place-items: center; min-width: 22px; height: 22px; border: 1px solid var(--ds-border); border-radius: 6px; font: inherit; font-size: var(--aadi-type-caption); color: var(--ds-text-muted); }
@media (max-width: 1023px) { .header-search { display: none; } }
</style>
