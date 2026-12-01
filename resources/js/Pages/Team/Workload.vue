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
        <h1 class="font-serif text-2xl font-semibold text-heading">Team workload</h1>
        <p class="mt-1 text-sm text-muted">Productivity overview and task reassignment</p>
      </div>

      <div class="overflow-hidden rounded-xl border border-border bg-card shadow-sm">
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
              <tr v-if="!rows.length"><td colspan="6" class="px-4 py-6 text-muted">No active members.</td></tr>
            </tbody>
          </table>
        </div>
      </div>

      <div class="overflow-hidden rounded-xl border border-border bg-card shadow-sm">
        <div class="border-b border-border px-4 py-3">
          <h2 class="font-serif text-lg text-heading">Open tasks</h2>
        </div>
        <div class="overflow-x-auto">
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
                    <select v-model="selected[task.id]" class="rounded-lg border border-border px-2 py-1 text-sm">
                      <option disabled :value="undefined">Select</option>
                      <option v-for="a in assignees" :key="a.id" :value="a.id">{{ a.name }}</option>
                    </select>
                    <button type="button" class="rounded-lg bg-antique-gold px-3 py-1 text-xs font-semibold text-white" @click="reassign(task.id)">Go</button>
                  </div>
                </td>
              </tr>
              <tr v-if="!openTasks.length"><td :colspan="canReassign ? 5 : 4" class="px-4 py-6 text-muted">No open tasks.</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
