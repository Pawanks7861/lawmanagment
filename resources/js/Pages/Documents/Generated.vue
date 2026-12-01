<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    documents: { type: Array, default: () => [] },
    disclaimer: { type: String, default: '' },
});

const columns = [
    { key: 'title', label: 'Title' },
    { key: 'template', label: 'Template', format: (r) => r.template?.name || '—' },
    { key: 'matter', label: 'Matter', format: (r) => r.matter?.title || '—' },
    { key: 'status', label: 'Status', format: (r) => (r.status?.value ?? r.status) || '—' },
    {
        key: 'created_at',
        label: 'Created',
        format: (r) => (r.created_at ? String(r.created_at).slice(0, 10) : '—'),
    },
];
</script>

<template>
    <AppLayout>
        <Head title="Generated drafts" />
        <DataListPage
            title="Generated drafts"
            subtitle="AI and template-generated documents"
            empty="No generated documents yet. Open a template and generate a draft."
            :rows="documents"
            :columns="columns"
            show-route="documents.generated.show"
        />
        <div class="mx-auto mt-3 flex max-w-5xl flex-wrap items-center justify-between gap-3">
            <p v-if="disclaimer" class="text-xs text-muted">{{ disclaimer }}</p>
            <Link :href="route('documents.templates')" class="text-sm font-medium text-antique-gold underline">
                Browse templates
            </Link>
        </div>
    </AppLayout>
</template>
