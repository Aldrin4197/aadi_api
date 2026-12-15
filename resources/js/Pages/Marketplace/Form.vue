<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AccountPageHeader from '@/Components/Account/AccountPageHeader.vue';
import ListingForm from '@/Components/Marketplace/ListingForm.vue';
import Layout from '@/Layouts/ProviderLayout.vue';

defineProps({ service:String, listing:Object, types:Array, rentalPeriods:Object, approved:Boolean });
</script>

<template>
  <Layout>
    <Head title="Create listing"/>
    <main id="provider-main" class="content form-content">
      <Link href="/my-listings" class="text-button">← My listings</Link>
      <AccountPageHeader title="Create listing" description="Add the details, photos, and location people need to choose your listing."/>
      <ListingForm :service="service" :listing="listing" :types="types" :rental-periods="rentalPeriods" :approved="approved"/>
    </main>
  </Layout>
</template>
