<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import ModuleShell from '@/Components/ModuleShell.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({ task: { type: Object, required: true } });
</script>

<template>
    <AppLayout>
        <Head :title="task.title" />
        <ModuleShell :title="task.title" :subtitle="task.matter?.title || 'Task'">
            <dl class="grid gap-3 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-muted">Status</dt>
                    <dd>{{ task.status || '—' }}</dd>
                </div>
                <div>
                    <dt class="text-muted">Priority</dt>
                    <dd>{{ task.priority || '—' }}</dd>
                </div>
                <div>
                    <dt class="text-muted">Due</dt>
                    <dd>{{ task.due_date || '—' }}</dd>
                </div>
                <div>
                    <dt class="text-muted">Team member</dt>
                    <dd>{{ task.assignee?.name || 'Unassigned' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-muted">Description</dt>
                    <dd class="whitespace-pre-wrap">{{ task.description || '—' }}</dd>
                </div>
            </dl>
            <div class="mt-4 flex gap-3">
                <Link
                    :href="route('tasks.edit', task.id)"
                    class="rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white"
                >
                    Edit
                </Link>
                <Link href="/tasks" class="rounded-lg border border-border px-4 py-2 text-sm">Back</Link>
            </div>
        </ModuleShell>
    </AppLayout>
</template>
