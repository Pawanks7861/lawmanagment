<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';
defineProps({ integrations: { type: Array, default: () => [] } });
const columns = [
  { key: 'name', label: 'Name' },
  { key: 'provider', label: 'Provider' },
  { key: 'status', label: 'Status' },
  { key: 'last_synced_at', label: 'Last sync', format: (r) => (r.last_synced_at ? String(r.last_synced_at).slice(0, 16).replace('T', ' ') : '—') },
];
</script>
<template>
  <AppLayout>
    <Head title="Integrations" />
    <DataListPage title="Integrations" subtitle="External court and service connections" empty="No integrations connected." :rows="integrations" :columns="columns" />
  </AppLayout>
</template>
