<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    payments: { type: Array, default: () => [] },
});

const columns = [
    { key: 'payment_number', label: 'Receipt' },
    { key: 'client', label: 'Client', format: (row) => row.client?.name ?? '—' },
    { key: 'amount', label: 'Amount' },
    {
        key: 'payment_date',
        label: 'Date',
        format: (row) => (row.payment_date ? String(row.payment_date).slice(0, 10) : '—'),
    },
    { key: 'payment_method', label: 'Method' },
];
</script>

<template>
    <AppLayout>
        <Head title="Payments" />
        <DataListPage
            title="Payments"
            subtitle="Fee receipts and allocations"
            empty="No payments recorded yet."
            :rows="payments"
            :columns="columns"
        />
    </AppLayout>
</template>
