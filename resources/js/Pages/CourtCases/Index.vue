<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    cases: { type: Array, default: () => [] },
});

const columns = [
    { key: 'case_number', label: 'Case no.' },
    { key: 'title', label: 'Title' },
    { key: 'matter', label: 'Matter', format: (row) => row.matter?.title ?? '—' },
    { key: 'court', label: 'Court', format: (row) => row.court?.name ?? '—' },
    { key: 'status', label: 'Status' },
];
</script>

<template>
    <AppLayout>
        <Head title="Court cases" />
        <DataListPage
            title="Court cases"
            subtitle="Cases linked to chamber matters"
            empty="No court cases yet."
            :rows="cases"
            :columns="columns"
        />
    </AppLayout>
</template>
