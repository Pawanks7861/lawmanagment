<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';
defineProps({ deadlines: { type: Array, default: () => [] } });
const columns = [
  { key: 'title', label: 'Deadline' },
  { key: 'matter', label: 'Matter', format: (r) => r.matter?.title || '—' },
  { key: 'due_date', label: 'Due', format: (r) => (r.due_date ? String(r.due_date).slice(0, 10) : '—') },
  { key: 'status', label: 'Status' },
  { key: 'verification_status', label: 'Verification' },
];
</script>
<template>
  <AppLayout>
    <Head title="Deadlines" />
    <DataListPage title="Deadlines" subtitle="Filing and limitation dates" empty="No deadlines yet." :rows="deadlines" :columns="columns" create-href="/deadlines/create" create-label="Add deadline" edit-route="deadlines.edit" destroy-route="deadlines.destroy" />
  </AppLayout>
</template>
