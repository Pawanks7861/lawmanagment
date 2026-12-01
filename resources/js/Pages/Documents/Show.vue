<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import ModuleShell from '@/Components/ModuleShell.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({ document: { type: Object, required: true } });

const formatSize = (bytes) => {
    if (!bytes && bytes !== 0) return '—';
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
};
</script>

<template>
    <AppLayout>
        <Head :title="document.title || 'Document'" />
        <ModuleShell :title="document.title || 'Document'" subtitle="Document library record">
            <dl class="grid gap-3 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-muted">File</dt>
                    <dd>{{ document.original_filename || '—' }}</dd>
                </div>
                <div>
                    <dt class="text-muted">Size</dt>
                    <dd>{{ formatSize(document.file_size) }}</dd>
                </div>
                <div>
                    <dt class="text-muted">Type</dt>
                    <dd>{{ document.document_type || '—' }}</dd>
                </div>
                <div>
                    <dt class="text-muted">Category</dt>
                    <dd>{{ document.category || '—' }}</dd>
                </div>
                <div>
                    <dt class="text-muted">Matter</dt>
                    <dd>
                        <Link
                            v-if="document.matter?.id"
                            :href="route('matters.show', document.matter.id)"
                            class="underline"
                        >
                            {{ document.matter.matter_number }} — {{ document.matter.title }}
                        </Link>
                        <span v-else>—</span>
                    </dd>
                </div>
                <div>
                    <dt class="text-muted">Scan</dt>
                    <dd>{{ document.scan_status || '—' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-muted">Description</dt>
                    <dd class="whitespace-pre-wrap">{{ document.description || '—' }}</dd>
                </div>
            </dl>
            <div class="mt-4 flex gap-3">
                <Link
                    :href="route('documents.edit', document.id)"
                    class="rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white"
                >
                    Edit
                </Link>
                <Link href="/documents" class="rounded-lg border border-border px-4 py-2 text-sm">Back to documents</Link>
            </div>
        </ModuleShell>
    </AppLayout>
</template>
