<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    deadlines: { type: Array, default: () => [] },
});

const columns = [
    { key: 'title', label: 'Deadline' },
    { key: 'matter', label: 'Matter', format: (row) => row.matter?.title ?? '—' },
    {
        key: 'due_date',
        label: 'Due',
        format: (row) => (row.due_date ? String(row.due_date).slice(0, 10) : '—'),
    },
    { key: 'deadline_type', label: 'Type' },
    { key: 'status', label: 'Status' },
];
</script>

<template>
    <AppLayout>
        <Head title="Deadlines" />
        <DataListPage
            title="Legal deadlines"
            subtitle="Limitation and filing deadlines"
            empty="No deadlines yet."
            :rows="deadlines"
            :columns="columns"
        />
    </AppLayout>
</template>
