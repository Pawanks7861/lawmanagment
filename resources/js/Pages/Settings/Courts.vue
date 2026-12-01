<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    courts: { type: Array, default: () => [] },
});

const columns = [
    { key: 'name', label: 'Court' },
    { key: 'court_type', label: 'Type' },
    { key: 'city', label: 'City' },
    { key: 'state', label: 'State' },
    { key: 'is_active', label: 'Active', format: (row) => (row.is_active ? 'Yes' : 'No') },
];
</script>

<template>
    <AppLayout>
        <Head title="Courts" />
        <DataListPage
            title="Courts"
            subtitle="Chamber court directory"
            empty="No courts configured yet."
            :rows="courts"
            :columns="columns"
            :create-href="route('settings.courts.create')"
            create-label="Add court"
            edit-route="settings.courts.edit"
            destroy-route="settings.courts.destroy"
        />
    </AppLayout>
</template>
