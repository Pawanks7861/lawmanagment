<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    userName: { type: String, default: '' },
    counts: { type: Object, required: true },
    upcomingHearings: { type: Array, default: () => [] },
});

const page = usePage();
const frontendUrl = computed(() => page.props.app?.frontend_url ?? '');
const appUrl = computed(() => page.props.app?.url ?? '');
const nextConfigured = computed(
    () => frontendUrl.value && frontendUrl.value !== appUrl.value,
);

const cards = computed(() => [
    { label: 'Clients', value: props.counts.clients, href: 'clients.index' },
    { label: 'Matters', value: props.counts.matters, href: 'matters.index' },
    { label: 'Open matters', value: props.counts.open_matters, href: 'matters.index' },
    { label: 'Upcoming hearings', value: props.counts.upcoming_hearings, href: 'hearings.index' },
    { label: 'Pending tasks', value: props.counts.pending_tasks, href: 'tasks.index' },
    { label: 'Documents', value: props.counts.documents, href: 'documents.index' },
    { label: 'Invoices', value: props.counts.invoices, href: 'fees.invoices' },
]);

const actions = [
    { label: 'Add client', route: 'clients.create' },
    { label: 'Add matter', route: 'matters.create' },
    { label: 'Schedule hearing', route: 'hearings.create' },
    { label: 'Add task', route: 'tasks.create' },
];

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
            <div
                class="rounded-xl border border-antique-gold/40 bg-antique-gold/10 px-4 py-3 text-sm text-heading"
            >
                <p class="font-semibold">This is not your developed product UI</p>
                <p class="mt-1 text-muted">
                    You are on the temporary Laravel shell at the API domain. Your real frontend is the Next.js app in
                    <code class="text-xs">frontend/</code>.
                </p>
                <a
                    v-if="nextConfigured"
                    :href="`${frontendUrl}/login`"
                    class="mt-3 inline-flex rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white"
                >
                    Open full product UI
                </a>
                <p v-else class="mt-2 text-xs text-muted">
                    On live set
                    <code>FRONTEND_URL=https://app.priya.buildify360.com</code>
                    and deploy the Node app from
                    <code>frontend/</code>
                    (see docs/CPANEL_OPTION_B.md). Then this page will redirect automatically.
                </p>
            </div>

            <div>
                <h1 class="font-serif text-2xl font-semibold text-heading">
                    Welcome{{ userName ? `, ${userName}` : '' }}
                </h1>
                <p class="mt-1 text-sm text-muted">API / shell fallback only.</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <Link
                    v-for="action in actions"
                    :key="action.route"
                    :href="route(action.route)"
                    class="rounded-lg bg-antique-gold px-3 py-2 text-xs font-semibold text-white hover:opacity-90"
                >
                    {{ action.label }}
                </Link>
            </div>

            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <Link
                    v-for="card in cards"
                    :key="card.label"
                    :href="route(card.href)"
                    class="rounded-xl border border-border bg-card p-4 shadow-sm transition hover:border-antique-gold/40"
                >
                    <p class="text-xs uppercase tracking-wide text-muted">{{ card.label }}</p>
                    <p class="mt-2 font-serif text-2xl font-semibold text-heading">{{ card.value }}</p>
                </Link>
            </div>

            <section class="rounded-xl border border-border bg-card p-4 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="font-serif text-lg font-semibold text-heading">Upcoming hearings</h2>
                    <Link :href="route('hearings.diary')" class="text-xs font-medium text-muted underline">Court diary</Link>
                </div>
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
