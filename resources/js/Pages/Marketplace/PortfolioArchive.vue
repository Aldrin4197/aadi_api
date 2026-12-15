<script setup>
import { Head, Link } from '@inertiajs/vue3';
import Layout from '@/Layouts/MarketplaceLayout.vue';
import ProfilePortfolio from '@/Components/Marketplace/ProfilePortfolio.vue';

defineProps({ items: { type: Object, required: true } });
</script>

<template>
    <Layout>
        <Head title="Archived portfolio items" />
        <main class="content archive-page">
            <Link href="/profile" class="archive-back">← Back to profile</Link>
            <ProfilePortfolio :items="items" />
        </main>
    </Layout>
</template>

<style scoped>
.archive-page { max-width:960px; padding:32px clamp(20px,4vw,48px) 72px; }
.archive-back { color:var(--teal); font-size:var(--aadi-type-body); font-weight:600; }
</style>
