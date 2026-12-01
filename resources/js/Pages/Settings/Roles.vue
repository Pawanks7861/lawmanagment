<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
  roles: { type: Array, default: () => [] },
  permissionGroups: { type: Object, default: () => ({}) },
  canManage: { type: Boolean, default: false },
});

const columns = [
  { key: 'label', label: 'Role' },
  { key: 'name', label: 'Key' },
  { key: 'is_system', label: 'Type', format: (r) => (r.is_system ? 'System' : 'Custom') },
  { key: 'permissions', label: 'Permissions', format: (r) => (r.permissions?.length ?? 0) },
];
</script>
<template>
  <AppLayout>
    <Head title="Roles" />
    <DataListPage
      title="Roles & permissions"
      subtitle="Chamber system and custom roles"
      empty="No roles available."
      :rows="roles"
      :columns="columns"
      :create-href="canManage ? route('settings.roles.create') : ''"
      create-label="Create custom role"
      :edit-route="canManage ? 'settings.roles.edit' : ''"
      :destroy-route="canManage ? 'settings.roles.destroy' : ''"
    />
    <p class="mt-3 text-xs text-muted">System roles cannot be deleted. Custom roles can be edited and removed.</p>
  </AppLayout>
</template>
