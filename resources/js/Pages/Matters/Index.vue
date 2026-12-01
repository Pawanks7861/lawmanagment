<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';

defineProps({ matters: { type: Array, default: () => [] } });

const columns = [
    { key: 'title', label: 'Title' },
    { key: 'matter_number', label: 'Number' },
    { key: 'client', label: 'Client', format: (r) => r.client?.name || '—' },
    { key: 'category', label: 'Category', format: (r) => r.category?.name || '—' },
    { key: 'stage', label: 'Stage', format: (r) => r.stage || '—' },
    { key: 'status', label: 'Status' },
    { key: 'priority', label: 'Priority' },
    { key: 'advocate', label: 'Advocate', format: (r) => r.assigned_advocate?.name || r.assignedAdvocate?.name || '—' },
];
</script>

<template>
    <AppLayout>
        <Head title="Matters" />
        <DataListPage
            title="Matters"
            subtitle="Active and archived matters"
            empty="No matters yet."
            :rows="matters"
            :columns="columns"
            :create-href="route('matters.create')"
            create-label="Add matter"
            show-route="matters.show"
            edit-route="matters.edit"
            destroy-route="matters.destroy"
        />
    </AppLayout>
</template>
