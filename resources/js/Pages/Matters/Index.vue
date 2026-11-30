<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    matters: { type: Array, default: () => [] },
});

const columns = [
    { key: 'matter_number', label: 'Number' },
    { key: 'title', label: 'Title' },
    { key: 'client', label: 'Client', format: (row) => row.client?.name ?? '—' },
    { key: 'status', label: 'Status' },
];
</script>

<template>
    <AppLayout>
        <Head title="Matters" />
        <DataListPage
            title="Matters"
            subtitle="Active and archived matters"
            empty="No matters yet. Add a client first, then create a matter."
            :rows="matters"
            :columns="columns"
            :create-href="route('matters.create')"
            create-label="Add matter"
            show-route="matters.show"
            destroy-route="matters.destroy"
        />
    </AppLayout>
</template>
