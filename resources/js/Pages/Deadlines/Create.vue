<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import FormPage from '@/Components/FormPage.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
const props = defineProps({ matters: Array });
const form = useForm({ title: '', description: '', due_date: '', deadline_type: '', matter_id: '', status: 'pending' });
const submit = () => form.post(route('deadlines.store'));
</script>
<template>
  <AppLayout>
    <Head title="New deadline" />
    <FormPage title="New deadline">
      <form class="space-y-4" @submit.prevent="submit">
        <div class="space-y-1"><label class="text-sm font-medium">Title</label><input v-model="form.title" required class="w-full rounded-lg border border-border px-3 py-2 text-sm" /></div>
        <div class="space-y-1"><label class="text-sm font-medium">Due date</label><input v-model="form.due_date" type="date" required class="w-full rounded-lg border border-border px-3 py-2 text-sm" /></div>
        <div class="space-y-1"><label class="text-sm font-medium">Matter</label><select v-model="form.matter_id" class="w-full rounded-lg border border-border px-3 py-2 text-sm"><option value="">None</option><option v-for="m in matters" :key="m.id" :value="m.id">{{ m.title }}</option></select></div>
        <div class="space-y-1"><label class="text-sm font-medium">Type</label><input v-model="form.deadline_type" class="w-full rounded-lg border border-border px-3 py-2 text-sm" /></div>
        <div class="space-y-1"><label class="text-sm font-medium">Description</label><textarea v-model="form.description" rows="2" class="w-full rounded-lg border border-border px-3 py-2 text-sm" /></div>
        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:gap-3">
          <button type="submit" class="rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white" :disabled="form.processing">Save deadline</button>
          <Link href="/deadlines" class="rounded-lg border border-border px-4 py-2 text-sm">Cancel</Link>
        </div>
      </form>
    </FormPage>
  </AppLayout>
</template>
