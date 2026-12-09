<script setup>
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import AdminListingsTable from '@/Components/Admin/AdminListingsTable.vue';
defineProps({ listings: Object, filters: Object, sort: String, dir: String, options: Object, totals: Object, service: String });
</script>
<template>
    <Head title="Rakets & services — Admin" />
    <AdminLayout themeable>
        <template #header><div><h1 class="page-title">Rakets & services</h1><p class="page-sub">Inspect every raket and service listing, including drafts and inactive ones.</p></div></template>
        <AdminListingsTable :listings="listings" :service="service" :filters="filters" :sort="sort" :dir="dir" :options="options" :totals="totals" />
    </AdminLayout>
</template>
