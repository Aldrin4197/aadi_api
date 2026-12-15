<script setup>
import { onMounted, onBeforeUnmount, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AdminNavigation from '@/Components/Admin/AdminNavigation.vue';
import AdminBottomNavigation from '@/Components/Admin/AdminBottomNavigation.vue';
import NotificationBell from '@/Components/Account/NotificationBell.vue';
import WorkspaceBreadcrumbs from '@/Components/Shell/WorkspaceBreadcrumbs.vue';
import HeaderSearch from '@/Components/Shell/HeaderSearch.vue';
import { useSidebarCollapse } from '@/composables/useSidebarCollapse';
import { useAdminTheme } from '@/composables/useAdminTheme';
import '../../css/shell.css';
const props = defineProps({ themeable: Boolean });
const { compact, animate, toggle } = useSidebarCollapse('aadi-admin-compact');
const { theme, toggle: toggleTheme } = useAdminTheme();
const drawer=ref(null),opened=ref(false),page=usePage();
let previousOverflow,desktop;
function close(){drawer.value?.close();opened.value=false;}
function open(){drawer.value?.showModal();opened.value=true;}
function resize(){if(desktop?.matches)close();}
watch(opened,value=>{if(value){previousOverflow=document.body.style.overflow;document.body.style.overflow='hidden';}else if(previousOverflow!==undefined){document.body.style.overflow=previousOverflow;previousOverflow=undefined;}});
watch(()=>page.url,close);
onMounted(()=>{desktop=matchMedia('(min-width: 1024px)');desktop.addEventListener('change',resize);});
onBeforeUnmount(()=>{desktop?.removeEventListener('change',resize);if(previousOverflow!==undefined)document.body.style.overflow=previousOverflow;});
</script>
<template><div class="admin-shell" :data-theme="props.themeable?theme:'light'" :class="{'admin-compact':compact,'is-animating':animate}"><a class="admin-skip" href="#admin-content">Skip to content</a><aside class="admin-sidebar"><AdminNavigation :compact="compact"/><button type="button" class="admin-collapse" :aria-expanded="!compact" :aria-label="compact?'Expand sidebar':'Collapse sidebar'" @click="toggle"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg><span v-if="!compact">Collapse</span></button></aside><dialog id="admin-drawer" ref="drawer" class="admin-drawer" aria-label="Admin menu" @close="opened=false" @click="event=>{if(event.target===drawer)close();}"><button type="button" class="admin-close" aria-label="Close admin menu" autofocus @click="close"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></button><AdminNavigation/></dialog><div class="admin-body"><header class="admin-header"><button type="button" class="admin-menu" aria-label="Open admin menu" aria-controls="admin-drawer" :aria-expanded="opened" @click="open"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button><div class="admin-header-content"><WorkspaceBreadcrumbs workspace="admin"/><slot name="header"><h1>Administration</h1></slot></div><HeaderSearch/><button v-if="props.themeable" type="button" class="admin-theme" aria-label="Dark theme" :aria-pressed="theme==='dark'" @click="toggleTheme"><svg viewBox="0 0 24 24" aria-hidden="true"><path v-if="theme==='dark'" d="M12 3v2M12 19v2M3 12h2M19 12h2M5.6 5.6l1.4 1.4M17 17l1.4 1.4M5.6 18.4 7 17M17 7l1.4-1.4M12 8a4 4 0 100 8 4 4 0 000-8z"/><path v-else d="M20 14.5A8 8 0 019.5 4 8 8 0 1020 14.5z"/></svg></button><NotificationBell /></header><main id="admin-content" tabindex="-1" class="admin-main"><slot/></main></div><AdminBottomNavigation :menu-open="opened" @more="open"/></div></template>
<style scoped>
.admin-main{container-type:inline-size}
.admin-shell{min-height:100dvh;background:var(--ds-bg-page);color:var(--ds-text);font-family:var(--ds-font-ui)}.admin-sidebar{display:flex}.admin-sidebar :deep(.admin-navigation){min-height:0;flex:1}.admin-body{margin-left:var(--sidebar-width);min-width:0}.is-animating .admin-sidebar{transition:width .2s cubic-bezier(.23,1,.32,1)}.is-animating .admin-body{transition:margin-left .2s cubic-bezier(.23,1,.32,1)}@media(prefers-reduced-motion:reduce){.is-animating .admin-sidebar,.is-animating .admin-body{transition:none}}.admin-header{position:sticky;top:0;z-index:20}.admin-header-content{flex:1;min-width:0}.admin-main{padding:24px;min-width:0;overflow-x:auto}.admin-menu{display:none}.admin-drawer{margin:0;padding:0;height:100dvh;max-height:100dvh}.admin-drawer :deep(.admin-navigation){height:calc(100% - 44px)}.admin-close{display:grid;place-items:center;margin-left:auto;width:44px;height:44px;cursor:pointer}.admin-close svg,.admin-menu svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round}.admin-skip{position:fixed;top:-80px;left:16px;background:var(--ds-bg-surface);color:var(--ds-text);padding:12px;z-index:100}.admin-skip:focus{top:12px}.admin-shell button:focus-visible{outline:2px solid var(--ds-nav-focus);outline-offset:-3px}.admin-theme{display:grid;place-items:center;flex-shrink:0;border-radius:var(--ds-radius-md);color:var(--ds-text);cursor:pointer;transition:background-color .16s var(--ds-ease),transform .16s var(--ds-ease)}.admin-theme:active{transform:scale(.97)}.admin-theme:hover{background:var(--ds-bg-subtle)}.admin-theme svg{width:var(--aadi-icon-size);height:var(--aadi-icon-size);fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}@media(max-width:1023px){.admin-sidebar{display:none}.admin-body{margin-left:0}.admin-menu{display:grid;place-items:center;flex-shrink:0}.admin-main{padding:16px}}
</style>
