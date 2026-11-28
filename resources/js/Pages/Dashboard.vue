<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    userName: { type: String, default: '' },
    counts: { type: Object, required: true },
    upcomingHearings: { type: Array, default: () => [] },
});

const cards = computed(() => [
    { label: 'Clients', value: props.counts.clients },
    { label: 'Matters', value: props.counts.matters },
    { label: 'Open matters', value: props.counts.open_matters },
    { label: 'Upcoming hearings', value: props.counts.upcoming_hearings },
    { label: 'Pending tasks', value: props.counts.pending_tasks },
    { label: 'Documents', value: props.counts.documents },
    { label: 'Invoices', value: props.counts.invoices },
]);

const formatWhen = (iso) => {
    if (!iso) return '—';
    try {
        return new Date(iso).toLocaleString('en-IN', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        });
    } catch {
        return iso;
    }
};
</script>

<template>
    <AppLayout>
        <Head title="Dashboard" />

        <div class="space-y-6">
            <div>
                <h1 class="font-serif text-2xl font-semibold text-heading">
                    Welcome{{ userName ? `, ${userName}` : '' }}
                </h1>
                <p class="mt-1 text-sm text-muted">
                    Super Admin chamber overview. Use the sidebar to manage clients, matters,
                    hearings, tasks, documents, and invoices.
                </p>
            </div>

            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div
                    v-for="card in cards"
                    :key="card.label"
                    class="rounded-xl border border-border bg-card p-4 shadow-sm"
                >
                    <p class="text-xs uppercase tracking-wide text-muted">{{ card.label }}</p>
                    <p class="mt-2 font-serif text-2xl font-semibold text-heading">{{ card.value }}</p>
                </div>
            </div>

            <section class="rounded-xl border border-border bg-card p-4 shadow-sm">
                <h2 class="font-serif text-lg font-semibold text-heading">Upcoming hearings</h2>
                <p v-if="!upcomingHearings.length" class="mt-3 text-sm text-muted">
                    No upcoming hearings yet.
                </p>
                <ul v-else class="mt-3 divide-y divide-border">
                    <li
                        v-for="hearing in upcomingHearings"
                        :key="hearing.id"
                        class="flex flex-col gap-1 py-3 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div>
                            <p class="text-sm font-medium text-heading">
                                {{ hearing.matter?.title || 'Matter' }}
                            </p>
                            <p class="text-xs text-muted">
                                {{ hearing.matter?.matter_number || '—' }} ·
                                {{ hearing.hearing_type || 'Hearing' }}
                            </p>
                        </div>
                        <p class="text-sm text-muted">{{ formatWhen(hearing.scheduled_at) }}</p>
                    </li>
                </ul>
            </section>
        </div>
    </AppLayout>
</template>
