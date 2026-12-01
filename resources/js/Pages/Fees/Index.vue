<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import ModuleShell from '@/Components/ModuleShell.vue';
import { Head } from '@inertiajs/vue3';
defineProps({ counts: { type: Object, default: () => ({}) } });
</script>
<template>
  <AppLayout>
    <Head title="Fees" />
    <ModuleShell
      title="Fee ledger"
      subtitle="Agreements, entries, invoices, and expenses"
      :links="[
        { href: '/fees/agreements', label: 'Agreements' },
        { href: '/fees/entries', label: 'Entries' },
        { href: '/fees/invoices', label: 'Invoices' },
        { href: '/fees/payments', label: 'Payments' },
        { href: '/fees/expenses', label: 'Expenses' },
      ]"
    >
      <div class="grid gap-3 sm:grid-cols-4">
        <div class="rounded-lg bg-page-bg p-3"><p class="text-xs text-muted">Entries</p><p class="text-xl font-semibold">{{ counts.entries ?? 0 }}</p></div>
        <div class="rounded-lg bg-page-bg p-3"><p class="text-xs text-muted">Agreements</p><p class="text-xl font-semibold">{{ counts.agreements ?? 0 }}</p></div>
        <div class="rounded-lg bg-page-bg p-3"><p class="text-xs text-muted">Invoices</p><p class="text-xl font-semibold">{{ counts.invoices ?? 0 }}</p></div>
        <div class="rounded-lg bg-page-bg p-3"><p class="text-xs text-muted">Expenses</p><p class="text-xl font-semibold">{{ counts.expenses ?? 0 }}</p></div>
      </div>
    </ModuleShell>
  </AppLayout>
</template>
