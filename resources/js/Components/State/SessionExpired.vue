<script setup>
import { router } from '@inertiajs/vue3';
import axios from 'axios';
import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue';

// Shows when the server reports the session is gone (401/419). Signing in again here keeps the page and any unsaved form.
const dialog = ref(null);
const email = ref('');
const password = ref('');
const error = ref('');
const busy = ref(false);
const stops = [];
let interceptor;

const loginPath = () => (location.pathname.startsWith('/admin') ? '/admin/login' : '/login');

async function show() {
    if (dialog.value?.open) return;
    error.value = '';
    password.value = '';
    dialog.value?.showModal();
    await nextTick();
    dialog.value?.querySelector('input')?.focus();
}
async function signIn() {
    busy.value = true;
    error.value = '';
    try {
        await axios.get(loginPath(), { headers: { Accept: 'text/html' } });
        await axios.post(loginPath(), { email: email.value, password: password.value }, { headers: { Accept: 'application/json' } });
        const meta = document.querySelector('meta[name="csrf-token"]');
        if (meta) {
            const html = (await axios.get(location.href, { headers: { Accept: 'text/html' } })).data;
            const token = /name="csrf-token" content="([^"]+)"/.exec(html)?.[1];
            if (token) meta.setAttribute('content', token);
        }
        dialog.value.close();
        router.reload({ preserveState: true, preserveScroll: true });
    } catch (e) {
        error.value = e.response?.data?.errors?.email?.[0] || e.response?.data?.message || 'We could not sign you in. Check your details and try again.';
    } finally {
        busy.value = false;
    }
}
function leave() { location.href = loginPath(); }

onMounted(() => {
    interceptor = axios.interceptors.response.use(r => r, e => {
        if ([401, 419].includes(e.response?.status) && !e.config?.url?.includes('login')) show();
        return Promise.reject(e);
    });
    stops.push(
        router.on('invalid', event => { if ([401, 419].includes(event.detail.response?.status)) { event.preventDefault(); show(); } }),
        router.on('httpException', event => { if ([401, 419].includes(event.detail.response?.status)) { event.preventDefault(); show(); } }),
    );
});
onBeforeUnmount(() => {
    axios.interceptors.response.eject(interceptor);
    stops.forEach(stop => stop());
});
defineExpose({ show });
</script>

<template>
    <dialog ref="dialog" class="session-dialog" aria-labelledby="session-title" @cancel.prevent>
        <h2 id="session-title">Your session expired</h2>
        <p>Sign in again to continue. This page and anything you typed stay as they are.</p>
        <form @submit.prevent="signIn">
            <label>Email<input v-model="email" type="email" name="email" autocomplete="username" required :aria-invalid="!!error" /></label>
            <label>Password<input v-model="password" type="password" name="password" autocomplete="current-password" required :aria-invalid="!!error" /></label>
            <p v-if="error" role="alert" style="margin:0;color:#d32f2f;font-weight:600">{{ error }}</p>
            <div class="session-actions">
                <button type="button" @click="leave">Go to sign in page</button>
                <button type="submit" class="is-primary" :disabled="busy">{{ busy ? 'Signing in…' : 'Sign in' }}</button>
            </div>
        </form>
    </dialog>
</template>
