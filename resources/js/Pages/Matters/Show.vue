<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    matter: { type: Object, required: true },
});

const statusLabel = computed(() => {
    const map = { open: 'Open', on_hold: 'On hold', closed: 'Closed' };
    return map[props.matter.status] || props.matter.status || '—';
});

const confidentialityLabel = computed(() => {
    const map = {
        standard: 'Standard',
        restricted: 'Restricted',
        highly_confidential: 'Highly confidential',
    };
    return map[props.matter.confidentiality] || props.matter.confidentiality || '—';
});

const priorityLabel = computed(() => {
    const value = props.matter.priority || '';
    return value ? value.charAt(0).toUpperCase() + value.slice(1) : '—';
});
</script>

<template>
    <AppLayout>
        <Head :title="matter.title" />
        <div class="mx-auto max-w-2xl space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h1 class="font-serif text-2xl font-semibold text-heading">{{ matter.title }}</h1>
                    <p class="mt-1 text-sm text-muted">{{ matter.matter_number }} · {{ statusLabel }}</p>
                </div>
                <div class="flex gap-2">
                    <Link
                        :href="route('matters.edit', matter.id)"
                        class="rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white"
                    >
                        Edit
                    </Link>
                    <Link :href="route('matters.index')" class="rounded-lg border border-border px-4 py-2 text-sm">
                        Back
                    </Link>
                </div>
            </div>

            <div class="rounded-xl border border-border bg-card p-5 shadow-sm">
                <dl class="grid gap-4 sm:grid-cols-2 text-sm">
                    <div>
                        <dt class="text-muted">Client</dt>
                        <dd class="mt-1 font-medium text-heading">
                            <Link
                                v-if="matter.client?.id"
                                :href="route('clients.show', matter.client.id)"
                                class="underline"
                            >
                                {{ matter.client.name }}
                            </Link>
                            <span v-else>—</span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted">Category</dt>
                        <dd class="mt-1 font-medium text-heading">{{ matter.category?.name || '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Assigned advocate</dt>
                        <dd class="mt-1 font-medium text-heading">{{ matter.assigned_advocate?.name || '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Opened date</dt>
                        <dd class="mt-1 font-medium text-heading">{{ matter.opened_date || '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Priority</dt>
                        <dd class="mt-1 font-medium text-heading">{{ priorityLabel }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Stage</dt>
                        <dd class="mt-1 font-medium text-heading">{{ matter.stage || '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Status</dt>
                        <dd class="mt-1 font-medium text-heading">{{ statusLabel }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Fee arrangement</dt>
                        <dd class="mt-1 font-medium text-heading">{{ matter.fee_arrangement || '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Confidentiality</dt>
                        <dd class="mt-1 font-medium text-heading">{{ confidentialityLabel }}</dd>
                    </div>
                    <div class="sm:col-span-2" v-if="matter.description">
                        <dt class="text-muted">Description</dt>
                        <dd class="mt-1 whitespace-pre-wrap text-heading">{{ matter.description }}</dd>
                    </div>
                </dl>
            </div>

            <div class="flex flex-wrap gap-3">
                <Link
                    :href="route('hearings.create')"
                    class="rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white"
                >
                    Schedule hearing
                </Link>
                <Link :href="route('tasks.create')" class="rounded-lg border border-border px-4 py-2 text-sm">
                    Add task
                </Link>
            </div>
        </div>
    </AppLayout>
</template>
