<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';
defineProps({ notifications: { type: Array, default: () => [] } });
const columns = [
  { key: 'title', label: 'Title' },
  { key: 'body', label: 'Message' },
  { key: 'created_at', label: 'When', format: (r) => (r.created_at ? String(r.created_at).slice(0, 16).replace('T', ' ') : '—') },
  { key: 'read_at', label: 'Read', format: (r) => (r.read_at ? 'Yes' : 'No') },
];
</script>
<template>
  <AppLayout>
    <Head title="Notifications" />
    <DataListPage title="Notifications" subtitle="Chamber alerts and updates" empty="No notifications yet." :rows="notifications" :columns="columns" />
  </AppLayout>
</template>
