<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';
defineProps({ members: { type: Array, default: () => [] } });
const columns = [
  { key: 'name', label: 'Member' },
  { key: 'designation', label: 'Role' },
  { key: 'email', label: 'Email' },
  { key: 'open_tasks_count', label: 'Open tasks' },
];
</script>
<template>
  <AppLayout>
    <Head title="Team workload" />
    <DataListPage title="Team workload" subtitle="Open tasks by chamber member" empty="No active members." :rows="members" :columns="columns" />
  </AppLayout>
</template>
