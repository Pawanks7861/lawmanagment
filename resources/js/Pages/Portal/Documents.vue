<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';
defineProps({ documents: { type: Array, default: () => [] } });
const columns = [
  { key: 'title', label: 'Title' },
  { key: 'created_at', label: 'Date' }
];
</script>
<template>
  <PortalLayout>
    <Head title="Documents" />
    <DataListPage title="Documents" empty="No shared documents yet." :rows="documents" :columns="columns" />
  </PortalLayout>
</template>
