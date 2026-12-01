<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import ModuleShell from '@/Components/ModuleShell.vue';
import { Head, Link } from '@inertiajs/vue3';
</script>
<template>
  <AppLayout>
    <Head title="Legal research" />
    <ModuleShell title="Legal research" subtitle="AI-assisted research for chamber matters" :links="[{ href: '/ai', label: 'Assistant' }]">
      <p class="text-sm text-muted">Research sessions run through the chamber AI API once configured.</p>
      <Link href="/settings/ai" class="mt-3 inline-block text-sm text-antique-gold hover:underline">Configure AI</Link>
    </ModuleShell>
  </AppLayout>
</template>
