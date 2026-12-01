<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';
defineProps({ invoices: { type: Array, default: () => [] } });
const columns = [
  { key: 'invoice_number', label: 'Invoice #' },
  { key: 'status', label: 'Status' }
];
</script>
<template>
  <PortalLayout>
    <Head title="Invoices" />
    <DataListPage title="Invoices" empty="No invoices yet." :rows="invoices" :columns="columns" />
  </PortalLayout>
</template>
