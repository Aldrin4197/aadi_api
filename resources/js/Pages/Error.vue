<script setup>
import { Head } from '@inertiajs/vue3';

const props = defineProps({ status: Number, title: String, message: String });
// Which recovery action fits each status; 5xx and 503 can be retried, 403 needs another account or role.
const retry = [429, 500, 503].includes(props.status);
const reload = () => window.location.reload();
const back = () => (window.history.length > 1 ? window.history.back() : (window.location.href = '/'));
</script>

<template>
    <Head :title="title">
        <link rel="stylesheet" href="/css/error-page.css">
    </Head>
    <main class="error-page">
        <div class="error-content">
            <a class="error-brand" href="/login"><img src="/images/logos/Aadi_icon.png" alt="">Aadi</a>
            <p class="error-code">ERROR {{ status }}</p>
            <h1>{{ title }}</h1>
            <p class="error-message">{{ message }}</p>
            <p v-if="status === 403" class="error-message">If you think this is a mistake, apply for the role you need or contact support.</p>
            <p v-if="status === 503" class="error-message">Your drafts are safe. Try again in a few minutes.</p>
            <button v-if="retry" type="button" class="error-link" @click="reload">Try again</button>
            <button v-else-if="status === 403 || status === 404" type="button" class="error-link" @click="back">Go back</button>
            <a class="error-link" href="/login">Go to sign in <span aria-hidden="true">→</span></a>
        </div>
    </main>
</template>
