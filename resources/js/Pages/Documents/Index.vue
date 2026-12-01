<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';

defineProps({ documents: { type: Array, default: () => [] } });

const columns = [
    { key: 'title', label: 'Title' },
    { key: 'category', label: 'Category', format: (row) => row.category || row.document_type || '—' },
    { key: 'matter', label: 'Matter', format: (row) => row.matter?.title || '—' },
    { key: 'original_filename', label: 'File', format: (row) => row.original_filename || '—' },
    { key: 'scan_status', label: 'Scan', format: (row) => row.scan_status ?? '—' },
];
</script>

<template>
    <AppLayout>
        <Head title="Documents" />
        <DataListPage
            title="Documents"
            subtitle="Matter and chamber files"
            empty="No documents uploaded."
            :rows="documents"
            :columns="columns"
            create-href="/documents/create"
            create-label="Upload document"
            show-route="documents.show"
            edit-route="documents.edit"
            destroy-route="documents.destroy"
        />
    </AppLayout>
</template>
