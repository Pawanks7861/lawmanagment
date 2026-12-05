<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import ModuleShell from '@/Components/ModuleShell.vue';
import { Head, Link } from '@inertiajs/vue3';
defineProps({
  date: String,
  hearings: { type: Array, default: () => [] },
  tasks: { type: Array, default: () => [] },
  counts: { type: Object, default: () => ({}) },
});
</script>
<template>
  <AppLayout>
    <Head title="My Legal Day" />
    <ModuleShell
      :title="`My Legal Day · ${date}`"
      subtitle="Hearings, tasks, and chamber activity for today"
      :links="[
        { href: '/hearings/diary', label: 'Court diary' },
        { href: '/hearings/create', label: 'Schedule hearing' },
        { href: '/tasks/create', label: 'Create task' },
        { href: '/clients/create', label: 'Add client' },
      ]"
    >
      <div class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div class="rounded-lg bg-page-bg p-3"><p class="text-xs text-muted">Hearings today</p><p class="text-xl font-semibold">{{ counts.hearings ?? 0 }}</p></div>
        <div class="rounded-lg bg-page-bg p-3"><p class="text-xs text-muted">Open tasks</p><p class="text-xl font-semibold">{{ counts.tasks ?? 0 }}</p></div>
        <div class="rounded-lg bg-page-bg p-3"><p class="text-xs text-muted">Clients</p><p class="text-xl font-semibold">{{ counts.clients ?? 0 }}</p></div>
        <div class="rounded-lg bg-page-bg p-3"><p class="text-xs text-muted">Open matters</p><p class="text-xl font-semibold">{{ counts.matters ?? 0 }}</p></div>
      </div>
      <h2 class="mb-2 font-serif text-lg">Today's hearings</h2>
      <ul v-if="hearings.length" class="mb-6 space-y-2 text-sm">
        <li v-for="h in hearings" :key="h.id" class="flex flex-col gap-1 border-b border-border py-2 sm:flex-row sm:items-center sm:justify-between">
          <span class="min-w-0 break-words">{{ h.matter?.title || 'Hearing' }} · {{ h.hearing_type || '—' }}</span>
          <Link :href="`/hearings/${h.id}`" class="shrink-0 text-antique-gold hover:underline">View</Link>
        </li>
      </ul>
      <p v-else class="mb-6 text-sm text-muted">No hearings today.</p>
      <h2 class="mb-2 font-serif text-lg">Open tasks</h2>
      <ul v-if="tasks.length" class="space-y-2 text-sm">
        <li v-for="t in tasks" :key="t.id" class="flex flex-col gap-1 border-b border-border py-2 sm:flex-row sm:items-center sm:justify-between">
          <span class="min-w-0 break-words">{{ t.title }} · {{ t.status }}</span>
          <Link :href="`/tasks/${t.id}`" class="shrink-0 text-antique-gold hover:underline">View</Link>
        </li>
      </ul>
      <p v-else class="text-sm text-muted">No open tasks.</p>
    </ModuleShell>
  </AppLayout>
</template>
