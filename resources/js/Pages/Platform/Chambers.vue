<script setup>
import PlatformLayout from '@/Layouts/PlatformLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    chambers: { type: Array, default: () => [] },
});

const columns = [
    { key: 'name', label: 'Chamber' },
    { key: 'slug', label: 'Slug' },
    { key: 'city', label: 'City' },
    { key: 'members_count', label: 'Members' },
    {
        key: 'is_active',
        label: 'Active',
        format: (row) => (row.is_active ? 'Yes' : 'No'),
    },
];
</script>

<template>
    <PlatformLayout>
        <Head title="Chambers" />
        <DataListPage
            title="Chambers"
            subtitle="Registered chambers on the platform"
            empty="No chambers registered."
            :rows="chambers"
            :columns="columns"
        />
    </PlatformLayout>
</template>
