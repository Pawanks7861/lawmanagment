<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import ModuleShell from '@/Components/ModuleShell.vue';
import { Head, Link } from '@inertiajs/vue3';
defineProps({ invoice: { type: Object, required: true } });
</script>
<template>
  <AppLayout>
    <Head :title="invoice.invoice_number || 'Invoice'" />
    <ModuleShell :title="invoice.invoice_number || 'Invoice'" :subtitle="invoice.client?.name || 'Invoice detail'">
      <dl class="grid gap-3 text-sm sm:grid-cols-2">
        <div><dt class="text-muted">Status</dt><dd>{{ invoice.status || '—' }}</dd></div>
        <div><dt class="text-muted">Total</dt><dd>{{ invoice.total_amount ?? '—' }}</dd></div>
        <div><dt class="text-muted">Outstanding</dt><dd>{{ invoice.outstanding_amount ?? '—' }}</dd></div>
        <div><dt class="text-muted">Due</dt><dd>{{ invoice.due_date || '—' }}</dd></div>
        <div><dt class="text-muted">Matter</dt><dd>{{ invoice.matter?.title || '—' }}</dd></div>
      </dl>
      <Link href="/fees/invoices" class="mt-4 inline-block text-sm text-antique-gold hover:underline">Back to invoices</Link>
    </ModuleShell>
  </AppLayout>
</template>
