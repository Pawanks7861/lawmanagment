<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import FormPage from '@/Components/FormPage.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({ matters: { type: Array, default: () => [] }, categories: { type: Array, default: () => [] } });
const form = useForm({ title: '', description: '', category: props.categories[0] || 'petitions', matter_id: '', file: null });

const fileInput = ref(null);
const isDragging = ref(false);
const fileName = ref('');
const fileSizeLabel = ref('');

const formatSize = (bytes) => {
    if (!bytes && bytes !== 0) return '';
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
};

const setFile = (file) => {
    form.file = file || null;
    fileName.value = file ? file.name : '';
    fileSizeLabel.value = file ? formatSize(file.size) : '';
};

const onFile = (e) => {
    setFile(e.target.files?.[0] || null);
};

const openPicker = () => fileInput.value?.click();

const onDragOver = (e) => {
    e.preventDefault();
    isDragging.value = true;
};

const onDragLeave = (e) => {
    if (e.currentTarget.contains(e.relatedTarget)) return;
    e.preventDefault();
    isDragging.value = false;
};

const onDrop = (e) => {
    e.preventDefault();
    isDragging.value = false;
    const file = e.dataTransfer?.files?.[0] || null;
    if (!file) return;
    setFile(file);
    if (fileInput.value) {
        const dt = new DataTransfer();
        dt.items.add(file);
        fileInput.value.files = dt.files;
    }
};

const clearFile = () => {
    setFile(null);
    if (fileInput.value) fileInput.value.value = '';
};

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
        <div class="space-y-1">
          <label class="text-sm font-medium">File</label>
          <input
            ref="fileInput"
            type="file"
            required
            class="sr-only"
            accept=".pdf,.doc,.docx,.txt,.jpg,.jpeg,.png,.rtf"
            @change="onFile"
          />
          <div
            class="rounded-xl border border-dashed px-6 py-10 text-center transition-colors"
            :class="isDragging
              ? 'border-antique-gold bg-antique-gold/10'
              : form.file
                ? 'border-antique-gold/50 bg-warm-secondary/40'
                : 'border-border bg-card'"
            @dragover="onDragOver"
            @dragleave="onDragLeave"
            @drop="onDrop"
          >
            <template v-if="form.file">
              <div class="mx-auto flex max-w-sm flex-col items-center gap-3">
                <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-antique-gold/15 text-antique-gold">
                  <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                  </svg>
                </div>
                <div>
                  <p class="text-sm font-semibold text-heading break-all">{{ fileName }}</p>
                  <p class="mt-1 text-sm text-muted">{{ fileSizeLabel }} · Ready to upload</p>
                </div>
                <div class="flex flex-wrap items-center justify-center gap-2">
                  <button
                    type="button"
                    class="rounded-lg border border-border bg-card px-4 py-2 text-sm font-medium text-heading shadow-sm hover:bg-warm-secondary"
                    @click="openPicker"
                  >
                    Browse files
                  </button>
                  <button
                    type="button"
                    class="rounded-lg px-3 py-2 text-sm font-medium text-red-600 hover:bg-red-50"
                    @click="clearFile"
                  >
                    Remove
                  </button>
                </div>
              </div>
            </template>
            <template v-else>
              <p class="text-base font-semibold text-heading">Drop a file here, or browse</p>
              <p class="mt-2 text-sm text-muted">Maximum file size: 25 MB.</p>
              <button
                type="button"
                class="mt-5 rounded-lg border border-border bg-card px-4 py-2 text-sm font-medium text-heading shadow-sm hover:border-antique-gold/40 hover:bg-warm-secondary"
                @click="openPicker"
              >
                Browse files
              </button>
            </template>
          </div>
          <p class="text-xs leading-relaxed text-muted">
            PDF, DOC, DOCX, TXT, JPG, JPEG, PNG and RTF. Images and PDFs can be previewed; other files are download only.
          </p>
          <p v-if="form.errors.file" class="text-xs text-red-600">{{ form.errors.file }}</p>
        </div>
        <div class="space-y-1"><label class="text-sm font-medium">Description</label><textarea v-model="form.description" rows="2" class="w-full rounded-lg border border-border px-3 py-2 text-sm" /></div>
        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:gap-3">
          <button type="submit" class="rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white" :disabled="form.processing">Upload</button>
          <Link href="/documents" class="rounded-lg border border-border px-4 py-2 text-sm">Cancel</Link>
        </div>
      </form>
    </FormPage>
  </AppLayout>
</template>
