<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import ModuleShell from '@/Components/ModuleShell.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({ hearing: { type: Object, required: true } });
</script>

<template>
    <AppLayout>
        <Head title="Hearing" />
        <ModuleShell title="Hearing detail" :subtitle="hearing.matter?.title || 'Hearing'">
            <dl class="grid gap-3 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-muted">Matter</dt>
                    <dd>
                        <Link
                            v-if="hearing.matter?.id"
                            :href="route('matters.show', hearing.matter.id)"
                            class="font-medium text-heading underline"
                        >
                            {{ hearing.matter.matter_number }} — {{ hearing.matter.title }}
                        </Link>
                        <span v-else>—</span>
                    </dd>
                </div>
                <div>
                    <dt class="text-muted">Scheduled</dt>
                    <dd>
                        {{
                            hearing.scheduled_at
                                ? String(hearing.scheduled_at).slice(0, 16).replace('T', ' ')
                                : '—'
                        }}
                    </dd>
                </div>
                <div>
                    <dt class="text-muted">Type</dt>
                    <dd>{{ hearing.hearing_type || '—' }}</dd>
                </div>
                <div>
                    <dt class="text-muted">Status</dt>
                    <dd>{{ hearing.status || '—' }}</dd>
                </div>
                <div>
                    <dt class="text-muted">Courtroom</dt>
                    <dd>{{ hearing.courtroom || '—' }}</dd>
                </div>
                <div>
                    <dt class="text-muted">Bench</dt>
                    <dd>{{ hearing.bench || '—' }}</dd>
                </div>
                <div>
                    <dt class="text-muted">Purpose</dt>
                    <dd>{{ hearing.purpose || '—' }}</dd>
                </div>
                <div>
                    <dt class="text-muted">Item number</dt>
                    <dd>{{ hearing.item_number || '—' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-muted">Notes</dt>
                    <dd class="whitespace-pre-wrap">{{ hearing.notes || '—' }}</dd>
                </div>
            </dl>
            <div class="mt-4 flex gap-3">
                <Link
                    :href="route('hearings.edit', hearing.id)"
                    class="rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white"
                >
                    Edit
                </Link>
                <Link href="/hearings" class="rounded-lg border border-border px-4 py-2 text-sm">Back</Link>
            </div>
        </ModuleShell>
    </AppLayout>
</template>
