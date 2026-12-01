<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';
defineProps({ payments: { type: Array, default: () => [] } });
const columns = [
  { key: 'payment_number', label: 'Payment #' },
  { key: 'client', label: 'Client', format: (r) => r.client?.name || '—' },
  { key: 'amount', label: 'Amount' },
  { key: 'payment_date', label: 'Date', format: (r) => (r.payment_date ? String(r.payment_date).slice(0, 10) : '—') },
  { key: 'payment_method', label: 'Method' },
];
</script>
<template>
  <AppLayout>
    <Head title="Payments" />
    <DataListPage title="Payments" subtitle="Recorded client payments" empty="No payments yet." :rows="payments" :columns="columns" create-href="/fees/payments/create" create-label="Record payment" />
  </AppLayout>
</template>
