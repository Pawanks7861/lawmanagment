<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';
defineProps({ documents: { type: Array, default: () => [] } });
const columns = [
  { key: 'title', label: 'Title' },
  { key: 'status', label: 'Status' },
  { key: 'created_at', label: 'Created', format: (r) => (r.created_at ? String(r.created_at).slice(0, 10) : '—') },
];
</script>
<template>
  <AppLayout>
    <Head title="Generated drafts" />
    <DataListPage title="Generated drafts" subtitle="AI and template-generated documents" empty="No generated documents yet." :rows="documents" :columns="columns" />
  </AppLayout>
</template>
