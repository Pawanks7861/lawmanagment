<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';
defineProps({ month: String, hearings: { type: Array, default: () => [] } });
const columns = [
  { key: 'scheduled_at', label: 'When', format: (r) => (r.scheduled_at ? String(r.scheduled_at).slice(0, 16).replace('T', ' ') : '—') },
  { key: 'matter', label: 'Matter', format: (r) => r.matter?.title || '—' },
  { key: 'hearing_type', label: 'Type' },
  { key: 'status', label: 'Status' },
  { key: 'courtroom', label: 'Courtroom' },
];
</script>
<template>
  <AppLayout>
    <Head title="Hearing calendar" />
    <DataListPage :title="`Hearing calendar · ${month}`" subtitle="Hearings scheduled this month" empty="No hearings in this month." :rows="hearings" :columns="columns" show-route="hearings.show" />
  </AppLayout>
</template>
