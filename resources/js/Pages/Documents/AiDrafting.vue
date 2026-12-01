<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import ModuleShell from '@/Components/ModuleShell.vue';
import { Head, Link } from '@inertiajs/vue3';
</script>
<template>
  <AppLayout>
    <Head title="AI Drafting" />
    <ModuleShell title="AI Drafting" subtitle="Draft pleadings and notes with chamber AI" :links="[{ href: '/ai', label: 'Open AI assistant' }, { href: '/documents/templates', label: 'Templates' }]">
      <p class="text-sm text-muted">Start from a template or open the AI assistant to draft chamber documents.</p>
      <Link href="/documents" class="mt-3 inline-block text-sm text-antique-gold hover:underline">Document library</Link>
    </ModuleShell>
  </AppLayout>
</template>
