<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import ModuleShell from '@/Components/ModuleShell.vue';
import { Head, Link } from '@inertiajs/vue3';
defineProps({ conversations: { type: Array, default: () => [] } });
</script>
<template>
  <AppLayout>
    <Head title="AI Assistant" />
    <ModuleShell title="AI Legal Assistant" subtitle="Chamber conversations and drafting help" :links="[{ href: '/ai/research', label: 'Legal research' }, { href: '/documents/ai-drafting', label: 'AI drafting' }]">
      <ul v-if="conversations.length" class="space-y-2 text-sm">
        <li v-for="c in conversations" :key="c.id" class="border-b border-border py-2">{{ c.title || 'Conversation' }}</li>
      </ul>
      <p v-else class="text-sm text-muted">No AI conversations yet. Configure AI under Settings → AI Configuration.</p>
      <Link href="/settings/ai" class="mt-3 inline-block text-sm text-antique-gold hover:underline">AI settings</Link>
    </ModuleShell>
  </AppLayout>
</template>
