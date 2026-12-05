<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import FormPage from '@/Components/FormPage.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
const props = defineProps({ courts: Array });
const form = useForm({ court_id: '', list_date: new Date().toISOString().slice(0, 10), source: 'manual', source_type: 'manual', notes: '' });
const submit = () => form.post(route('cause-lists.store'));
</script>
<template>
  <AppLayout>
    <Head title="New cause list" />
    <FormPage title="New cause list">
      <form class="space-y-4" @submit.prevent="submit">
        <div class="space-y-1"><label class="text-sm font-medium">List date</label><input v-model="form.list_date" type="date" required class="w-full rounded-lg border border-border px-3 py-2 text-sm" /></div>
        <div class="space-y-1"><label class="text-sm font-medium">Court</label><select v-model="form.court_id" class="w-full rounded-lg border border-border px-3 py-2 text-sm"><option value="">None</option><option v-for="c in courts" :key="c.id" :value="c.id">{{ c.name }}</option></select></div>
        <div class="space-y-1"><label class="text-sm font-medium">Source</label><input v-model="form.source" class="w-full rounded-lg border border-border px-3 py-2 text-sm" /></div>
        <div class="space-y-1"><label class="text-sm font-medium">Notes</label><textarea v-model="form.notes" rows="2" class="w-full rounded-lg border border-border px-3 py-2 text-sm" /></div>
        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:gap-3">
          <button type="submit" class="rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white" :disabled="form.processing">Save</button>
          <Link href="/cause-lists" class="rounded-lg border border-border px-4 py-2 text-sm">Cancel</Link>
        </div>
      </form>
    </FormPage>
  </AppLayout>
</template>
