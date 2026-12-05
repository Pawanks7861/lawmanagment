<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import FormPage from '@/Components/FormPage.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
const props = defineProps({ document: Object, categories: Array, matters: { type: Array, default: () => [] } });
const form = useForm({ title: props.document.title || '', description: props.document.description || '', category: props.document.category || props.categories[0], matter_id: props.document.matter_id || '' });
const submit = () => form.put(route('documents.update', props.document.id));
</script>
<template>
  <AppLayout>
    <Head title="Edit document" />
    <FormPage title="Edit document">
      <form class="space-y-4" @submit.prevent="submit">
        <div class="space-y-1"><label class="text-sm font-medium">Title</label><input v-model="form.title" required class="w-full rounded-lg border border-border px-3 py-2 text-sm" /></div>
        <div class="space-y-1"><label class="text-sm font-medium">Category</label><select v-model="form.category" class="w-full rounded-lg border border-border px-3 py-2 text-sm"><option v-for="c in categories" :key="c" :value="c">{{ c }}</option></select></div>
        <div class="space-y-1"><label class="text-sm font-medium">Matter</label><select v-model="form.matter_id" class="w-full rounded-lg border border-border px-3 py-2 text-sm"><option value="">None</option><option v-for="m in matters" :key="m.id" :value="m.id">{{ m.title }}</option></select></div>
        <div class="space-y-1"><label class="text-sm font-medium">Description</label><textarea v-model="form.description" rows="3" class="w-full rounded-lg border border-border px-3 py-2 text-sm" /></div>
        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:gap-3">
          <button type="submit" class="rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white" :disabled="form.processing">Save</button>
          <Link :href="route('documents.show', document.id)" class="rounded-lg border border-border px-4 py-2 text-sm">Cancel</Link>
        </div>
      </form>
    </FormPage>
  </AppLayout>
</template>
