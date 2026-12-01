<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';
defineProps({ templates: { type: Array, default: () => [] } });
const columns = [
  { key: 'name', label: 'Name' },
  { key: 'template_type', label: 'Type' },
  { key: 'is_active', label: 'Active', format: (r) => (r.is_active ? 'Yes' : 'No') },
];
</script>
<template>
  <AppLayout>
    <Head title="Document templates" />
    <DataListPage title="Document templates" subtitle="Reusable drafting templates" empty="No templates yet." :rows="templates" :columns="columns" />
  </AppLayout>
</template>
