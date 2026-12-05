<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    counts: { type: Object, required: true },
    upcomingHearings: { type: Array, default: () => [] },
    recentActivities: { type: Array, default: () => [] },
    caseStatusOverview: { type: Array, default: () => [] },
    calendarMarks: { type: Array, default: () => [] },
    feesSummary: { type: Object, default: () => ({}) },
    greetingName: { type: String, default: 'Chamber' },
    userName: { type: String, default: '' },
});

const stats = computed(() => [
    { key: 'clients', label: 'Total Clients', value: props.counts.clients ?? 0, href: '/clients', icon: '👥' },
    { key: 'matters', label: 'Active Matters', value: props.counts.open_matters ?? 0, href: '/matters', icon: '⚖' },
    { key: 'hearings', label: 'Upcoming Hearings', value: props.counts.upcoming_hearings ?? 0, href: '/hearings', icon: '📅', change: 'This week' },
    { key: 'tasks', label: 'Pending Tasks', value: props.counts.pending_tasks ?? 0, href: '/tasks', icon: '✓' },
    {
        key: 'fees',
        label: 'Fees Collected',
        value: formatInr(props.counts.fees_ytd ?? 0),
        href: '/fees',
        icon: '₹',
        change: 'YTD',
    },
]);

const quickActions = [
    { href: '/clients/create', label: 'Add Client' },
    { href: '/matters/create', label: 'Create Matter' },
    { href: '/matters/court-cases/new', label: 'Add Court Case' },
    { href: '/hearings/create', label: 'Schedule Hearing' },
    { href: '/hearings/diary', label: 'Court Diary' },
    { href: '/tasks/create', label: 'Create Task' },
    { href: '/documents/create', label: 'Upload Document' },
    { href: '/documents/ai-drafting', label: 'Generate Draft' },
    { href: '/fees/invoices/new', label: 'Create Invoice' },
    { href: '/fees/payments/create', label: 'Record Payment' },
];

const caseTotal = computed(() =>
    props.caseStatusOverview.reduce((sum, row) => sum + (row.count || 0), 0),
);

const feeMax = computed(() => {
    const chart = props.feesSummary?.monthly_chart || [];
    return Math.max(1, ...chart.map((p) => Math.max(p.fee_entries || 0, p.invoiced || 0)));
});

const markedDates = computed(() => new Set((props.calendarMarks || []).map((m) => m.date)));

const calendarDays = computed(() => {
    const start = new Date();
    start.setDate(1);
    const days = [];
    const year = start.getFullYear();
    const month = start.getMonth();
    const firstDow = new Date(year, month, 1).getDay();
    const dim = new Date(year, month + 1, 0).getDate();
    for (let i = 0; i < firstDow; i++) days.push(null);
    for (let d = 1; d <= dim; d++) {
        const iso = `${year}-${String(month + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
        days.push({ day: d, iso, marked: markedDates.value.has(iso) });
    }
    return days;
});

function formatInr(value) {
    const n = Number(value || 0);
    return new Intl.NumberFormat('en-IN', {
        style: 'currency',
        currency: 'INR',
        maximumFractionDigits: 0,
    }).format(n);
}

function formatWhen(iso) {
    if (!iso) return '—';
    try {
        return new Date(iso).toLocaleString('en-IN', {
            day: '2-digit',
            month: 'short',
            hour: '2-digit',
            minute: '2-digit',
        });
    } catch {
        return String(iso).slice(0, 16).replace('T', ' ');
    }
}
</script>

<template>
    <AppLayout>
        <Head title="Dashboard" />
        <div class="space-y-5">
            <div>
                <h1 class="font-serif text-2xl font-semibold text-heading sm:text-3xl">
                    Good day, {{ greetingName }}
                </h1>
                <p class="mt-1 text-sm text-muted">
                    Hearings, tasks, and chamber activity at a glance.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4 lg:grid-cols-5">
                <Link
                    v-for="stat in stats"
                    :key="stat.key"
                    :href="stat.href"
                    class="rounded-xl border border-border bg-card p-4 shadow-sm transition hover:border-antique-gold/40 sm:p-5"
                >
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-sm text-muted">{{ stat.label }}</p>
                        <span
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-page-bg text-sm"
                        >
                            {{ stat.icon }}
                        </span>
                    </div>
                    <p class="mt-3 text-xl font-semibold tabular-nums text-heading sm:text-2xl">
                        {{ typeof stat.value === 'number' ? stat.value.toLocaleString('en-IN') : stat.value }}
                    </p>
                    <p v-if="stat.change" class="mt-2 text-xs text-muted">{{ stat.change }}</p>
                </Link>
            </div>

            <div class="grid gap-4 xl:grid-cols-12">
                <div class="rounded-xl border border-border bg-card p-4 shadow-sm xl:col-span-3">
                    <h2 class="font-serif text-base text-heading">My calendar</h2>
                    <p class="mt-1 text-xs text-muted">Hearing days this month</p>
                    <div class="mt-3 grid grid-cols-7 gap-1 text-center text-[10px] text-muted">
                        <span v-for="d in ['S', 'M', 'T', 'W', 'T', 'F', 'S']" :key="d">{{ d }}</span>
                    </div>
                    <div class="mt-1 grid grid-cols-7 gap-1">
                        <template v-for="(cell, idx) in calendarDays" :key="idx">
                            <span v-if="!cell" />
                            <span
                                v-else
                                class="flex h-7 items-center justify-center rounded text-xs"
                                :class="
                                    cell.marked
                                        ? 'bg-antique-gold/20 font-semibold text-heading'
                                        : 'text-muted'
                                "
                            >
                                {{ cell.day }}
                            </span>
                        </template>
                    </div>
                    <p class="mt-3 text-xs text-muted">
                        {{ counts.today_hearings ?? 0 }} hearing(s) today
                    </p>
                </div>

                <div class="rounded-xl border border-border bg-card p-4 shadow-sm xl:col-span-3">
                    <div class="flex items-center justify-between">
                        <h2 class="font-serif text-base text-heading">Upcoming hearings</h2>
                        <Link href="/hearings" class="text-xs text-antique-gold hover:underline">View all</Link>
                    </div>
                    <ul v-if="upcomingHearings.length" class="mt-3 divide-y divide-border">
                        <li v-for="h in upcomingHearings.slice(0, 6)" :key="h.id" class="py-2.5">
                            <Link :href="`/hearings/${h.id}`" class="block hover:opacity-80">
                                <p class="text-sm font-medium text-heading">
                                    {{ h.matter?.title || 'Hearing' }}
                                </p>
                                <p class="text-xs text-muted">
                                    {{ formatWhen(h.scheduled_at) }}
                                    <span v-if="h.hearing_type"> · {{ h.hearing_type }}</span>
                                </p>
                            </Link>
                        </li>
                    </ul>
                    <p v-else class="mt-4 text-sm text-muted">No upcoming hearings yet.</p>
                </div>

                <div class="rounded-xl border border-border bg-card p-4 shadow-sm xl:col-span-3">
                    <h2 class="font-serif text-base text-heading">Quick actions</h2>
                    <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-2">
                        <Link
                            v-for="action in quickActions"
                            :key="action.href + action.label"
                            :href="action.href"
                            class="rounded-lg border border-border bg-page-bg/60 px-2 py-3 text-center text-[11px] font-medium leading-snug text-heading transition hover:border-antique-gold/40 hover:bg-page-bg sm:text-xs"
                        >
                            {{ action.label }}
                        </Link>
                    </div>
                </div>

                <div class="rounded-xl border border-border bg-card p-4 shadow-sm xl:col-span-3">
                    <h2 class="font-serif text-base text-heading">Recent activity</h2>
                    <ul v-if="recentActivities.length" class="mt-3 space-y-2">
                        <li
                            v-for="item in recentActivities.slice(0, 8)"
                            :key="`${item.source}-${item.id}`"
                            class="border-b border-border pb-2 text-sm last:border-0"
                        >
                            <p class="font-medium text-heading">{{ item.title || 'Activity' }}</p>
                            <p class="text-xs text-muted">
                                <span v-if="item.matter_title">{{ item.matter_title }} · </span>
                                {{ formatWhen(item.occurred_at) }}
                            </p>
                        </li>
                    </ul>
                    <p v-else class="mt-4 text-sm text-muted">No recent chamber activity.</p>
                </div>
            </div>

            <div class="grid gap-4 lg:grid-cols-3">
                <div class="rounded-xl border border-border bg-card p-4 shadow-sm">
                    <h2 class="font-serif text-base text-heading">Case status</h2>
                    <ul v-if="caseStatusOverview.length" class="mt-4 space-y-3">
                        <li v-for="row in caseStatusOverview" :key="row.status">
                            <div class="mb-1 flex justify-between text-xs">
                                <span class="capitalize text-muted">{{ row.status || 'unknown' }}</span>
                                <span class="font-medium text-heading">{{ row.count }}</span>
                            </div>
                            <div class="h-2 overflow-hidden rounded bg-page-bg">
                                <div
                                    class="h-full rounded bg-antique-gold"
                                    :style="{
                                        width: `${caseTotal ? Math.round((row.count / caseTotal) * 100) : 0}%`,
                                    }"
                                />
                            </div>
                        </li>
                    </ul>
                    <p v-else class="mt-4 text-sm text-muted">No matters yet.</p>
                </div>

                <div class="rounded-xl border border-border bg-card p-4 shadow-sm">
                    <h2 class="font-serif text-base text-heading">Fees summary</h2>
                    <p class="mt-1 text-xs text-muted">{{ feesSummary.month }} · {{ feesSummary.currency || 'INR' }}</p>
                    <div class="mt-3 grid grid-cols-2 gap-3 text-sm">
                        <div class="rounded-lg bg-page-bg p-3">
                            <p class="text-xs text-muted">Entries</p>
                            <p class="font-semibold text-heading">
                                {{ formatInr(feesSummary.fee_entries_total || 0) }}
                            </p>
                        </div>
                        <div class="rounded-lg bg-page-bg p-3">
                            <p class="text-xs text-muted">Invoiced</p>
                            <p class="font-semibold text-heading">
                                {{ formatInr(feesSummary.invoiced_total || 0) }}
                            </p>
                        </div>
                    </div>
                    <div class="mt-4 flex h-24 items-end gap-1">
                        <div
                            v-for="point in feesSummary.monthly_chart || []"
                            :key="point.month"
                            class="flex flex-1 flex-col items-center gap-1"
                        >
                            <div class="flex w-full items-end justify-center gap-0.5" style="height: 4.5rem">
                                <div
                                    class="w-1.5 rounded-t bg-antique-gold/70"
                                    :style="{
                                        height: `${Math.max(4, ((point.fee_entries || 0) / feeMax) * 100)}%`,
                                    }"
                                />
                                <div
                                    class="w-1.5 rounded-t bg-heading/30"
                                    :style="{
                                        height: `${Math.max(4, ((point.invoiced || 0) / feeMax) * 100)}%`,
                                    }"
                                />
                            </div>
                            <span class="text-[9px] text-muted">{{ point.month }}</span>
                        </div>
                    </div>
                </div>

                <div class="rounded-xl border border-border bg-card p-4 shadow-sm">
                    <h2 class="font-serif text-base text-heading">Practice overview</h2>
                    <dl class="mt-4 space-y-3 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-muted">Total matters</dt>
                            <dd class="font-medium text-heading">{{ counts.matters ?? 0 }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-muted">Clients</dt>
                            <dd class="font-medium text-heading">{{ counts.clients ?? 0 }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-muted">Documents</dt>
                            <dd class="font-medium text-heading">{{ counts.documents ?? 0 }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-muted">Invoices</dt>
                            <dd class="font-medium text-heading">{{ counts.invoices ?? 0 }}</dd>
                        </div>
                    </dl>
                    <Link
                        href="/my-legal-day"
                        class="mt-4 inline-block text-sm text-antique-gold hover:underline"
                    >
                        Open My Legal Day
                    </Link>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
