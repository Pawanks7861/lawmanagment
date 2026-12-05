<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    rows: { type: Array, default: () => [] },
    openTasks: { type: Array, default: () => [] },
    assignees: { type: Array, default: () => [] },
    canReassign: { type: Boolean, default: false },
});

const selected = ref({});

const reassign = (taskId) => {
    const assignedTo = selected.value[taskId];
    if (!assignedTo) return;
    router.post(route('team.tasks.reassign', taskId), { assigned_to: assignedTo }, { preserveScroll: true });
};
</script>

<template>
    <AppLayout>
        <Head title="Team workload" />
        <div class="space-y-6">
            <div>
                <h1 class="font-serif text-xl font-semibold text-heading sm:text-2xl">Team workload</h1>
                <p class="mt-1 text-sm text-muted">Productivity overview and task reassignment</p>
            </div>

            <!-- Mobile member cards -->
            <div class="space-y-3 md:hidden">
                <article
                    v-for="row in rows"
                    :key="row.advocate_id"
                    class="rounded-xl border border-border bg-card p-4 shadow-sm"
                >
                    <p class="font-medium text-heading">{{ row.name }}</p>
                    <dl class="mt-3 grid grid-cols-2 gap-2 text-sm">
                        <div><dt class="text-xs text-muted">Matters</dt><dd>{{ row.assigned_matters }}</dd></div>
                        <div><dt class="text-xs text-muted">Hearings</dt><dd>{{ row.upcoming_hearings }}</dd></div>
                        <div><dt class="text-xs text-muted">Open tasks</dt><dd>{{ row.open_tasks }}</dd></div>
                        <div><dt class="text-xs text-muted">Overdue</dt><dd>{{ row.overdue_tasks }}</dd></div>
                        <div class="col-span-2"><dt class="text-xs text-muted">Prep pending</dt><dd>{{ row.prep_pending }}</dd></div>
                    </dl>
                </article>
                <p v-if="!rows.length" class="rounded-xl border border-border bg-card p-4 text-sm text-muted">
                    No active members.
                </p>
            </div>

            <div class="hidden overflow-hidden rounded-xl border border-border bg-card shadow-sm md:block">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead class="border-b border-border bg-page-bg/80 text-xs uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-4 py-3">Member</th>
                                <th class="px-4 py-3">Matters</th>
                                <th class="px-4 py-3">Hearings</th>
                                <th class="px-4 py-3">Open tasks</th>
                                <th class="px-4 py-3">Overdue</th>
                                <th class="px-4 py-3">Prep pending</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr v-for="row in rows" :key="row.advocate_id" class="hover:bg-page-bg/50">
                                <td class="px-4 py-3 font-medium text-heading">{{ row.name }}</td>
                                <td class="px-4 py-3">{{ row.assigned_matters }}</td>
                                <td class="px-4 py-3">{{ row.upcoming_hearings }}</td>
                                <td class="px-4 py-3">{{ row.open_tasks }}</td>
                                <td class="px-4 py-3">{{ row.overdue_tasks }}</td>
                                <td class="px-4 py-3">{{ row.prep_pending }}</td>
                            </tr>
                            <tr v-if="!rows.length">
                                <td colspan="6" class="px-4 py-6 text-muted">No active members.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="overflow-hidden rounded-xl border border-border bg-card shadow-sm">
                <div class="border-b border-border px-4 py-3">
                    <h2 class="font-serif text-lg text-heading">Open tasks</h2>
                </div>

                <div class="space-y-3 p-3 md:hidden">
                    <article
                        v-for="task in openTasks"
                        :key="task.id"
                        class="rounded-lg border border-border bg-page-bg/40 p-3"
                    >
                        <p class="font-medium text-heading">{{ task.title }}</p>
                        <p class="mt-1 text-xs text-muted">
                            {{ task.matter || '—' }} · {{ task.assignee || 'Unassigned' }} · Due
                            {{ task.due_date || '—' }}
                        </p>
                        <div v-if="canReassign" class="mt-3 flex flex-col gap-2 sm:flex-row">
                            <select
                                v-model="selected[task.id]"
                                class="w-full rounded-lg border border-border px-2 py-2 text-sm"
                            >
                                <option disabled :value="undefined">Select</option>
                                <option v-for="a in assignees" :key="a.id" :value="a.id">{{ a.name }}</option>
                            </select>
                            <button
                                type="button"
                                class="rounded-lg bg-antique-gold px-3 py-2 text-xs font-semibold text-white"
                                @click="reassign(task.id)"
                            >
                                Reassign
                            </button>
                        </div>
                    </article>
                    <p v-if="!openTasks.length" class="p-2 text-sm text-muted">No open tasks.</p>
                </div>

                <div class="hidden overflow-x-auto md:block">
                    <table class="min-w-full text-left text-sm">
                        <thead class="border-b border-border bg-page-bg/80 text-xs uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-4 py-3">Task</th>
                                <th class="px-4 py-3">Matter</th>
                                <th class="px-4 py-3">Assignee</th>
                                <th class="px-4 py-3">Due</th>
                                <th v-if="canReassign" class="px-4 py-3">Reassign</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr v-for="task in openTasks" :key="task.id">
                                <td class="px-4 py-3">{{ task.title }}</td>
                                <td class="px-4 py-3">{{ task.matter || '—' }}</td>
                                <td class="px-4 py-3">{{ task.assignee || 'Unassigned' }}</td>
                                <td class="px-4 py-3">{{ task.due_date || '—' }}</td>
                                <td v-if="canReassign" class="px-4 py-3">
                                    <div class="flex gap-2">
                                        <select
                                            v-model="selected[task.id]"
                                            class="rounded-lg border border-border px-2 py-1 text-sm"
                                        >
                                            <option disabled :value="undefined">Select</option>
                                            <option v-for="a in assignees" :key="a.id" :value="a.id">
                                                {{ a.name }}
                                            </option>
                                        </select>
                                        <button
                                            type="button"
                                            class="rounded-lg bg-antique-gold px-3 py-1 text-xs font-semibold text-white"
                                            @click="reassign(task.id)"
                                        >
                                            Go
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!openTasks.length">
                                <td :colspan="canReassign ? 5 : 4" class="px-4 py-6 text-muted">No open tasks.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
