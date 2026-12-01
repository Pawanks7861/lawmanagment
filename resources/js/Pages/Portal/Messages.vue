<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head } from '@inertiajs/vue3';
defineProps({ messages: { type: Array, default: () => [] } });
const columns = [
  { key: 'subject', label: 'Subject' },
  { key: 'created_at', label: 'Date' }
];
</script>
<template>
  <PortalLayout>
    <Head title="Messages" />
    <DataListPage title="Messages" empty="No messages yet." :rows="messages" :columns="columns" />
  </PortalLayout>
</template>
