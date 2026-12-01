<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
  members: { type: Array, default: () => [] },
  canManage: { type: Boolean, default: false },
});

const columns = [
  { key: 'name', label: 'Name' },
  { key: 'email', label: 'Email' },
  { key: 'designation', label: 'Designation' },
  { key: 'roles', label: 'Roles', format: (row) => (row.roles?.length ? row.roles.join(', ') : '—') },
  { key: 'is_owner', label: 'Owner', format: (row) => (row.is_owner ? 'Yes' : 'No') },
  { key: 'status', label: 'Status' },
];
</script>
<template>
  <AppLayout>
    <Head title="Team" />
    <DataListPage
      title="Team members"
      subtitle="Chamber advocates and staff"
      empty="No team members found."
      :rows="members"
      :columns="columns"
      :create-href="canManage ? route('team.create') : ''"
      create-label="Add member"
      :edit-route="canManage ? 'team.edit' : ''"
      :destroy-route="canManage ? 'team.destroy' : ''"
    />
  </AppLayout>
</template>
