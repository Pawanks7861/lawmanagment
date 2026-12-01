<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';
defineProps({ matters: { type: Array, default: () => [] } });
const columns = [
  { key: 'title', label: 'Title' },
  { key: 'status', label: 'Status' }
];
</script>
<template>
  <PortalLayout>
    <Head title="My matters" />
    <DataListPage title="My matters" empty="No portal matters yet." :rows="matters" :columns="columns" />
  </PortalLayout>
</template>
