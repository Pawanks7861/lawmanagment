<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    tasks: { type: Array, default: () => [] },
});

const columns = [
    { key: 'title', label: 'Task' },
    { key: 'priority', label: 'Priority' },
    { key: 'status', label: 'Status' },
    {
        key: 'due_date',
        label: 'Due',
        format: (row) => (row.due_date ? String(row.due_date).slice(0, 10) : '—'),
    },
];
</script>

<template>
    <AppLayout>
        <Head title="Tasks" />
        <DataListPage
            title="Tasks"
            subtitle="Chamber task board"
            empty="No tasks yet. Add one to track chamber work."
            :rows="tasks"
            :columns="columns"
            :create-href="route('tasks.create')"
            create-label="Add task"
            destroy-route="tasks.destroy"
        />
    </AppLayout>
</template>
