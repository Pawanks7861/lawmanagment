<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';
defineProps({ entries: { type: Array, default: () => [] } });
const columns = [
  { key: 'entry_date', label: 'Date', format: (r) => (r.entry_date ? String(r.entry_date).slice(0, 10) : '—') },
  { key: 'matter', label: 'Matter', format: (r) => r.matter?.title || '—' },
  { key: 'description', label: 'Description' },
  { key: 'amount', label: 'Amount' },
];
</script>
<template>
  <AppLayout>
    <Head title="Fee entries" />
    <DataListPage title="Fee entries" subtitle="Recorded fee ledger lines" empty="No fee entries yet." :rows="entries" :columns="columns" />
  </AppLayout>
</template>
