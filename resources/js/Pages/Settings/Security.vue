<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import ModuleShell from '@/Components/ModuleShell.vue';
import { Head, Link } from '@inertiajs/vue3';
</script>
<template>
  <AppLayout>
    <Head title="Security" />
    <ModuleShell title="Security" subtitle="Session, 2FA, and access controls">
      <p class="text-sm text-muted">Security and two-factor settings are managed through the authenticated account APIs.</p>
      <Link href="/settings" class="mt-3 inline-block text-sm text-antique-gold hover:underline">Back to settings</Link>
    </ModuleShell>
  </AppLayout>
</template>
