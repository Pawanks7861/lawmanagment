<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    members: { type: Array, default: () => [] },
});

const columns = [
    { key: 'name', label: 'Name', format: (row) => row.user?.name ?? '—' },
    { key: 'email', label: 'Email', format: (row) => row.user?.email ?? '—' },
    { key: 'designation', label: 'Designation', format: (row) => row.designation ?? row.user?.designation ?? '—' },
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
        />
    </AppLayout>
</template>
