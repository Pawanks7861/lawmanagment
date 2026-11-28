<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    causeLists: { type: Array, default: () => [] },
});

const columns = [
    { key: 'id', label: 'ID' },
    {
        key: 'list_date',
        label: 'Date',
        format: (row) => (row.list_date ? String(row.list_date).slice(0, 10) : '—'),
    },
    { key: 'source', label: 'Source', format: (row) => row.source ?? '—' },
    { key: 'source_type', label: 'Type', format: (row) => row.source_type ?? '—' },
    { key: 'verified', label: 'Verified', format: (row) => (row.verified ? 'Yes' : 'No') },
];
</script>

<template>
    <AppLayout>
        <Head title="Cause lists" />
        <DataListPage
            title="Cause lists"
            subtitle="Imported and tracked cause lists"
            empty="No cause lists yet."
            :rows="causeLists"
            :columns="columns"
        />
    </AppLayout>
</template>
