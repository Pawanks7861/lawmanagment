<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import ModuleShell from '@/Components/ModuleShell.vue';
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
const user = computed(() => usePage().props.auth?.user);
</script>
<template>
  <PortalLayout>
    <Head title="Profile" />
    <ModuleShell title="Profile" subtitle="Your portal account">
      <dl class="grid gap-3 text-sm sm:grid-cols-2">
        <div><dt class="text-muted">Name</dt><dd>{{ user?.name || '—' }}</dd></div>
        <div><dt class="text-muted">Email</dt><dd>{{ user?.email || '—' }}</dd></div>
      </dl>
    </ModuleShell>
  </PortalLayout>
</template>
