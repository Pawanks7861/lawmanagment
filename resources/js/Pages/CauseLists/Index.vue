<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';
defineProps({ causeLists: { type: Array, default: () => [] } });
const columns = [
  { key: 'list_date', label: 'Date', format: (r) => (r.list_date ? String(r.list_date).slice(0, 10) : '—') },
  { key: 'court', label: 'Court', format: (r) => r.court?.name || '—' },
  { key: 'source', label: 'Source' },
  { key: 'verified', label: 'Verified', format: (r) => (r.verified ? 'Yes' : 'No') },
];
</script>
<template>
  <AppLayout>
    <Head title="Cause lists" />
    <DataListPage title="Cause lists" subtitle="Daily court cause lists" empty="No cause lists yet." :rows="causeLists" :columns="columns" create-href="/cause-lists/new" create-label="New cause list" destroy-route="cause-lists.destroy" />
  </AppLayout>
</template>
