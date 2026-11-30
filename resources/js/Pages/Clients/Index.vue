<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    clients: { type: Array, default: () => [] },
});

const columns = [
    { key: 'name', label: 'Name' },
    { key: 'client_number', label: 'Number' },
    { key: 'mobile', label: 'Mobile' },
    { key: 'email', label: 'Email' },
    { key: 'city', label: 'City' },
    { key: 'onboarding_status', label: 'Status' },
];
</script>

<template>
    <AppLayout>
        <Head title="Clients" />
        <DataListPage
            title="Clients"
            subtitle="Chamber client registry"
            empty="No clients yet. Use Add client to create one."
            :rows="clients"
            :columns="columns"
            :create-href="route('clients.create')"
            create-label="Add client"
            show-route="clients.show"
            destroy-route="clients.destroy"
        />
    </AppLayout>
</template>
