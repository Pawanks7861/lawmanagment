<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import ModuleShell from '@/Components/ModuleShell.vue';
import { Head, Link } from '@inertiajs/vue3';
defineProps({ settings: { type: Object, default: () => ({}) } });
</script>
<template>
  <AppLayout>
    <Head title="AI Configuration" />
    <ModuleShell title="AI Configuration" subtitle="Provider, model, and usage limits">
      <dl class="grid gap-3 text-sm sm:grid-cols-2">
        <div><dt class="text-muted">Enabled</dt><dd>{{ settings.enabled ? 'Yes' : 'No' }}</dd></div>
        <div><dt class="text-muted">Provider</dt><dd>{{ settings.provider || '—' }}</dd></div>
        <div><dt class="text-muted">Model</dt><dd>{{ settings.model || '—' }}</dd></div>
        <div><dt class="text-muted">Monthly request limit</dt><dd>{{ settings.monthly_request_limit ?? '—' }}</dd></div>
      </dl>
      <Link href="/settings" class="mt-4 inline-block text-sm text-antique-gold hover:underline">Back to settings</Link>
    </ModuleShell>
  </AppLayout>
</template>
