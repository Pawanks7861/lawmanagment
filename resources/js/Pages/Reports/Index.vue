<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    summary: { type: Object, required: true },
});

const cards = computed(() => [
    { label: 'Clients', value: props.summary.clients },
    { label: 'Matters', value: props.summary.matters },
    { label: 'Open matters', value: props.summary.open_matters },
    { label: 'Hearings (30 days)', value: props.summary.hearings_30d },
    { label: 'Pending tasks', value: props.summary.pending_tasks },
    { label: 'Invoices', value: props.summary.invoices },
]);
</script>

<template>
    <AppLayout>
        <Head title="Reports" />
        <div class="space-y-4">
            <div>
                <h1 class="font-serif text-2xl font-semibold text-heading">Reports & analytics</h1>
                <p class="mt-1 text-sm text-muted">Chamber practice snapshot</p>
            </div>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <div
                    v-for="card in cards"
                    :key="card.label"
                    class="rounded-xl border border-border bg-card p-4 shadow-sm"
                >
                    <p class="text-xs uppercase tracking-wide text-muted">{{ card.label }}</p>
                    <p class="mt-2 font-serif text-3xl font-semibold text-heading">{{ card.value }}</p>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
