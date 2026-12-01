<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';

defineProps({ clients: { type: Array, default: () => [] } });

const columns = [
    { key: 'name', label: 'Name' },
    { key: 'client_number', label: 'Number' },
    { key: 'client_type', label: 'Type' },
    { key: 'mobile', label: 'Mobile' },
    { key: 'email', label: 'Email' },
    { key: 'city', label: 'City' },
    { key: 'advocate', label: 'Advocate', format: (r) => r.assigned_advocate?.name || r.assignedAdvocate?.name || '—' },
    { key: 'onboarding_status', label: 'Status' },
];
</script>

<template>
    <AppLayout>
        <Head title="Clients" />
        <DataListPage
            title="Clients"
            subtitle="Chamber client registry"
            empty="No clients yet."
            :rows="clients"
            :columns="columns"
            :create-href="route('clients.create')"
            create-label="Add client"
            show-route="clients.show"
            edit-route="clients.edit"
            destroy-route="clients.destroy"
        />
    </AppLayout>
</template>
