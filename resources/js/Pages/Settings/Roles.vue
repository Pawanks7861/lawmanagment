<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    roles: { type: Array, default: () => [] },
});

const columns = [
    { key: 'name', label: 'Role' },
    { key: 'permissions_count', label: 'Permissions' },
];
</script>

<template>
    <AppLayout>
        <Head title="Roles" />
        <DataListPage
            title="Roles & permissions"
            subtitle="Spatie roles available to this installation"
            empty="No roles found. Run ProductionSeeder."
            :rows="roles"
            :columns="columns"
        />
    </AppLayout>
</template>
