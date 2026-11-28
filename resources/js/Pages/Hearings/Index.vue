<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    hearings: { type: Array, default: () => [] },
});

const columns = [
    {
        key: 'scheduled_at',
        label: 'When',
        format: (row) =>
            row.scheduled_at
                ? new Date(row.scheduled_at).toLocaleString('en-IN')
                : '—',
    },
    {
        key: 'matter',
        label: 'Matter',
        format: (row) => row.matter?.title ?? '—',
    },
    { key: 'hearing_type', label: 'Type' },
    { key: 'status', label: 'Status' },
];
</script>

<template>
    <AppLayout>
        <Head title="Hearings" />
        <DataListPage
            title="Hearings"
            subtitle="Court diary listings"
            empty="No hearings scheduled. Create a matter first, then schedule."
            :rows="hearings"
            :columns="columns"
            :create-href="route('hearings.create')"
            create-label="Schedule hearing"
            destroy-route="hearings.destroy"
        />
    </AppLayout>
</template>
