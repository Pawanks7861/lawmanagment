<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';
defineProps({ hearings: { type: Array, default: () => [] } });
const columns = [
  { key: 'scheduled_at', label: 'When' },
  { key: 'status', label: 'Status' }
];
</script>
<template>
  <PortalLayout>
    <Head title="Hearings" />
    <DataListPage title="Hearings" empty="No portal hearings yet." :rows="hearings" :columns="columns" />
  </PortalLayout>
</template>
