<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import UserAvatar from '../Account/UserAvatar.vue';

/** Signed-in user pinned to the foot of the sidebar: name and email when expanded, avatar only when compact. */
const props = defineProps({ compact: Boolean });
const page = usePage();
const user = computed(() => page.props.auth?.user);
const unverified = computed(() => user.value?.emailVerified === false);

const open = ref(false);
const button = ref(null);
const menu = ref(null);
const style = ref({});
function place() {
    const rect = button.value.getBoundingClientRect();
    style.value = props.compact
        ? { left: `${rect.right + 8}px`, bottom: `${window.innerHeight - rect.bottom}px`, minWidth: '224px' }
        : { left: `${rect.left}px`, bottom: `${window.innerHeight - rect.top + 6}px`, width: `${rect.width}px` };
}
function toggle() {
    if (open.value) { open.value = false; return; }
    place();
    open.value = true;
    nextTick(() => menu.value?.querySelector('a, button')?.focus());
}
function close(restore = false) {
    open.value = false;
    if (restore === true) button.value?.focus();
}
function onPointer(event) {
    if (open.value && !menu.value?.contains(event.target) && !button.value?.contains(event.target)) open.value = false;
}
function onKey(event) {
    if (event.key === 'Escape') { event.preventDefault(); close(true); return; }
    if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;
    event.preventDefault();
    const items = [...menu.value.querySelectorAll('a, button')];
    const index = items.indexOf(document.activeElement);
    items[(index + (event.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length]?.focus();
}
watch(() => page.url, () => { open.value = false; });
onMounted(() => { document.addEventListener('pointerdown', onPointer); window.addEventListener('resize', close); });
onBeforeUnmount(() => { document.removeEventListener('pointerdown', onPointer); window.removeEventListener('resize', close); });

const icons = {
    profile: 'M16 7a4 4 0 11-8 0 4 4 0 018 0M4 21v-2a8 8 0 0116 0v2',
    edit: 'M4 20h4L19 9l-4-4L4 16zM13 7l4 4',
    out: 'M9 4H4v16h5M16 8l4 4-4 4M20 12H9',
};
</script>

<template>
    <div v-if="user" class="snav-user">
        <button ref="button" type="button" class="snav-user-button" aria-haspopup="menu" :aria-expanded="open" :title="compact ? `${user.name} (${user.email})` : undefined" :aria-label="`Account menu for ${user.name}${unverified ? ', email not verified' : ''}`" @click="toggle">
            <span class="snav-user-avatar" :class="{ unverified }"><UserAvatar :user="user" /></span>
            <span v-if="!compact" class="snav-user-text"><strong>{{ user.name }}</strong><small>{{ user.email }}</small></span>
            <svg v-if="!compact" class="snav-caret" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 15 6-6 6 6" /></svg>
        </button>
        <div v-if="open" ref="menu" class="snav-menu snav-user-menu" role="menu" aria-label="Account" :style="style" @keydown="onKey">
            <div class="snav-user-id"><strong>{{ user.name }}</strong><small>{{ user.email }}</small><em v-if="unverified">Email not verified</em></div>
            <Link :href="`/providers/${user.id}`" class="snav-menu-item" role="menuitem"><svg viewBox="0 0 24 24" aria-hidden="true"><path :d="icons.profile" /></svg><span>View public profile</span></Link>
            <Link href="/profile" class="snav-menu-item" role="menuitem"><svg viewBox="0 0 24 24" aria-hidden="true"><path :d="icons.edit" /></svg><span>Edit profile</span></Link>
            <Link href="/logout" method="post" as="button" class="snav-menu-item is-danger" role="menuitem"><svg viewBox="0 0 24 24" aria-hidden="true"><path :d="icons.out" /></svg><span>Log out</span></Link>
        </div>
    </div>
</template>
