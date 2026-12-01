<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    tasks: { type: Array, default: () => [] },
});

const columns = [
    { key: 'title', label: 'Task' },
    { key: 'assignee', label: 'Team member', format: (row) => row.assignee || 'Unassigned' },
    { key: 'matter', label: 'Matter', format: (row) => row.matter || '—' },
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
            empty="No tasks yet."
            :rows="tasks"
            :columns="columns"
            :create-href="route('tasks.create')"
            create-label="Add task"
            show-route="tasks.show"
            edit-route="tasks.edit"
            destroy-route="tasks.destroy"
        />
    </AppLayout>
</template>
