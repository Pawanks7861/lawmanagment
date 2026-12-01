<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import ModuleShell from '@/Components/ModuleShell.vue';
import { Head, Link } from '@inertiajs/vue3';
</script>
<template>
  <PortalLayout>
    <Head title="Portal dashboard" />
    <ModuleShell
      title="Client portal"
      subtitle="Your matters, hearings, and documents"
      :links="[
        { href: '/portal/matters', label: 'Matters' },
        { href: '/portal/hearings', label: 'Hearings' },
        { href: '/portal/documents', label: 'Documents' },
        { href: '/portal/invoices', label: 'Invoices' },
      ]"
    >
      <p class="text-sm text-muted">Welcome. Use the sidebar to open shared chamber records.</p>
      <Link href="/portal/messages" class="mt-3 inline-block text-sm text-antique-gold hover:underline">Messages</Link>
    </ModuleShell>
  </PortalLayout>
</template>
