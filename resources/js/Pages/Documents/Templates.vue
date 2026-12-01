<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    templates: { type: Array, default: () => [] },
    disclaimer: { type: String, default: '' },
});

const columns = [
    { key: 'name', label: 'Name' },
    { key: 'template_type', label: 'Type', format: (r) => r.template_type || '—' },
    { key: 'is_active', label: 'Active', format: (r) => (r.is_active ? 'Yes' : 'No') },
    {
        key: 'updated_at',
        label: 'Updated',
        format: (r) => (r.updated_at ? String(r.updated_at).slice(0, 10) : '—'),
    },
];
</script>

<template>
    <AppLayout>
        <Head title="Document templates" />
        <DataListPage
            title="Document templates"
            subtitle="Reusable drafting templates"
            empty="No templates yet. Create one to generate matter drafts."
            :rows="templates"
            :columns="columns"
            :create-href="route('documents.templates.create')"
            create-label="New template"
            show-route="documents.templates.show"
            edit-route="documents.templates.edit"
            destroy-route="documents.templates.destroy"
        />
        <p v-if="disclaimer" class="mx-auto mt-3 max-w-5xl text-xs text-muted">{{ disclaimer }}</p>
    </AppLayout>
</template>
