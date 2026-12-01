<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    invoices: { type: Array, default: () => [] },
});

const columns = [
    { key: 'invoice_number', label: 'Invoice #' },
    {
        key: 'invoice_date',
        label: 'Date',
        format: (row) => (row.invoice_date ? String(row.invoice_date).slice(0, 10) : '—'),
    },
    { key: 'status', label: 'Status' },
    {
        key: 'total_amount',
        label: 'Total',
        format: (row) => row.total_amount ?? '—',
    },
];
</script>

<template>
    <AppLayout>
        <Head title="Invoices" />
        <DataListPage
            title="Invoices"
            subtitle="Fee billing register"
            empty="No invoices yet."
            :rows="invoices"
            :columns="columns"
            create-href="/fees/invoices/new"
            create-label="New invoice"
            show-route="fees.invoices.show"
        />
    </AppLayout>
</template>
