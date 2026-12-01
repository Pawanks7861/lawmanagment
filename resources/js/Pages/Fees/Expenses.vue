<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';
defineProps({ expenses: { type: Array, default: () => [] } });
const columns = [
  { key: 'expense_date', label: 'Date', format: (r) => (r.expense_date ? String(r.expense_date).slice(0, 10) : '—') },
  { key: 'matter', label: 'Matter', format: (r) => r.matter?.title || '—' },
  { key: 'description', label: 'Description' },
  { key: 'category', label: 'Category' },
  { key: 'amount', label: 'Amount' },
];
</script>
<template>
  <AppLayout>
    <Head title="Matter expenses" />
    <DataListPage title="Matter expenses" subtitle="Billable and non-billable costs" empty="No expenses yet." :rows="expenses" :columns="columns" />
  </AppLayout>
</template>
