<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';
defineProps({ agreements: { type: Array, default: () => [] } });
const columns = [
  { key: 'title', label: 'Title' },
  { key: 'matter', label: 'Matter', format: (r) => r.matter?.title || '—' },
  { key: 'agreement_type', label: 'Type' },
  { key: 'amount', label: 'Amount' },
  { key: 'status', label: 'Status' },
];
</script>
<template>
  <AppLayout>
    <Head title="Fee agreements" />
    <DataListPage title="Fee agreements" subtitle="Client fee arrangements" empty="No fee agreements yet." :rows="agreements" :columns="columns" />
  </AppLayout>
</template>
