<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import FormPage from '@/Components/FormPage.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
const props = defineProps({ matters: { type: Array, default: () => [] }, categories: { type: Array, default: () => [] } });
const form = useForm({ title: '', description: '', category: props.categories[0] || 'petitions', matter_id: '', file: null });
const onFile = (e) => { form.file = e.target.files[0] || null; };
const submit = () => form.post(route('documents.store'), { forceFormData: true });
</script>
<template>
  <AppLayout>
    <Head title="Upload document" />
    <FormPage title="Upload document" subtitle="Add a file to the chamber library">
      <form class="space-y-4" @submit.prevent="submit">
        <div class="space-y-1"><label class="text-sm font-medium">Title</label><input v-model="form.title" required class="w-full rounded-lg border border-border px-3 py-2 text-sm" /></div>
        <div class="space-y-1">
          <label class="text-sm font-medium">Category</label>
          <select v-model="form.category" required class="w-full rounded-lg border border-border px-3 py-2 text-sm">
            <option v-for="c in categories" :key="c" :value="c">{{ c }}</option>
          </select>
        </div>
        <div class="space-y-1">
          <label class="text-sm font-medium">Matter (optional)</label>
          <select v-model="form.matter_id" class="w-full rounded-lg border border-border px-3 py-2 text-sm">
            <option value="">None</option>
            <option v-for="m in matters" :key="m.id" :value="m.id">{{ m.title }}</option>
          </select>
        </div>
        <div class="space-y-1"><label class="text-sm font-medium">File</label><input type="file" required class="w-full text-sm" @change="onFile" /><p v-if="form.errors.file" class="text-xs text-red-600">{{ form.errors.file }}</p></div>
        <div class="space-y-1"><label class="text-sm font-medium">Description</label><textarea v-model="form.description" rows="2" class="w-full rounded-lg border border-border px-3 py-2 text-sm" /></div>
        <div class="flex gap-3">
          <button type="submit" class="rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white" :disabled="form.processing">Upload</button>
          <Link href="/documents" class="rounded-lg border border-border px-4 py-2 text-sm">Cancel</Link>
        </div>
      </form>
    </FormPage>
  </AppLayout>
</template>
