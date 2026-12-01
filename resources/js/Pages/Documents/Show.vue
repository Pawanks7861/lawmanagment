<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import ModuleShell from '@/Components/ModuleShell.vue';
import { Head, Link } from '@inertiajs/vue3';
defineProps({ document: { type: Object, required: true } });
</script>
<template>
  <AppLayout>
    <Head :title="document.title || 'Document'" />
    <ModuleShell :title="document.title || 'Document'" subtitle="Document library record">
      <dl class="grid gap-3 text-sm sm:grid-cols-2">
        <div><dt class="text-muted">File</dt><dd>{{ document.original_filename || '—' }}</dd></div>
        <div><dt class="text-muted">Type</dt><dd>{{ document.document_type || '—' }}</dd></div>
        <div><dt class="text-muted">Category</dt><dd>{{ document.category || '—' }}</dd></div>
        <div><dt class="text-muted">Scan</dt><dd>{{ document.scan_status || '—' }}</dd></div>
      </dl>
      <Link href="/documents" class="mt-4 inline-block text-sm text-antique-gold hover:underline">Back to documents</Link>
    </ModuleShell>
  </AppLayout>
</template>
