<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';

const props = defineProps({
    template: { type: Object, required: true },
    matters: { type: Array, default: () => [] },
    placeholders: { type: Array, default: () => [] },
    disclaimer: { type: String, default: '' },
    preview: { type: Object, default: null },
    selected_matter_id: { type: [Number, String], default: null },
    selected_court_case_id: { type: [Number, String], default: null },
    court_cases: { type: Array, default: () => [] },
});

const form = useForm({
    matter_id: props.selected_matter_id || props.matters[0]?.id || '',
    court_case_id: props.selected_court_case_id || '',
    title: props.template.name || '',
});

const cases = computed(() => {
    if (props.preview?.court_cases?.length) return props.preview.court_cases;
    return props.court_cases || [];
});

watch(
    () => props.preview,
    (value) => {
        if (value?.selected_court_case_id) {
            form.court_case_id = value.selected_court_case_id;
        }
    },
);

const runPreview = () => form.post(route('documents.templates.preview', props.template.id));
const runGenerate = () => form.post(route('documents.templates.generate', props.template.id));
</script>

<template>
    <AppLayout>
        <Head :title="template.name" />
        <div class="mx-auto max-w-4xl space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h1 class="font-serif text-2xl font-semibold text-heading">{{ template.name }}</h1>
                    <p class="mt-1 text-sm text-muted">
                        {{ template.template_type || 'Template' }} · {{ template.is_active ? 'Active' : 'Inactive' }}
                    </p>
                </div>
                <div class="flex gap-2">
                    <Link
                        :href="route('documents.templates.edit', template.id)"
                        class="rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white"
                    >
                        Edit
                    </Link>
                    <Link :href="route('documents.templates')" class="rounded-lg border border-border px-4 py-2 text-sm">
                        Back
                    </Link>
                </div>
            </div>

            <div class="rounded-xl border border-border bg-card p-5 shadow-sm space-y-4">
                <h2 class="text-sm font-semibold text-heading">Generate draft</h2>
                <p class="text-sm text-muted">Select a matter, preview placeholders, then generate a reviewable draft.</p>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Matter</label>
                        <select v-model="form.matter_id" required class="w-full rounded-lg border border-border px-3 py-2 text-sm">
                            <option disabled value="">Select matter</option>
                            <option v-for="m in matters" :key="m.id" :value="m.id">
                                {{ m.matter_number }} — {{ m.title }}
                            </option>
                        </select>
                        <p v-if="!matters.length" class="text-xs text-muted">Create a matter first.</p>
                    </div>
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Court case (optional)</label>
                        <select v-model="form.court_case_id" class="w-full rounded-lg border border-border px-3 py-2 text-sm">
                            <option value="">Auto / none</option>
                            <option v-for="c in cases" :key="c.id" :value="c.id">
                                {{ c.case_number || c.title }}{{ c.court_name ? ` · ${c.court_name}` : '' }}
                            </option>
                        </select>
                        <p class="text-xs text-muted">Click Preview to load cases for the selected matter.</p>
                    </div>
                </div>

                <div class="space-y-1">
                    <label class="text-sm font-medium">Draft title</label>
                    <input v-model="form.title" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                </div>

                <div class="flex flex-wrap gap-3">
                    <button
                        type="button"
                        class="rounded-lg border border-border px-4 py-2 text-sm font-medium"
                        :disabled="form.processing || !form.matter_id"
                        @click="runPreview"
                    >
                        Preview
                    </button>
                    <button
                        type="button"
                        class="rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white"
                        :disabled="form.processing || !form.matter_id"
                        @click="runGenerate"
                    >
                        Generate draft
                    </button>
                </div>

                <p v-if="form.errors.matter_id" class="text-xs text-red-600">{{ form.errors.matter_id }}</p>
                <p v-if="form.errors.body" class="text-xs text-red-600">{{ form.errors.body }}</p>
            </div>

            <div v-if="preview" class="rounded-xl border border-border bg-card p-5 shadow-sm space-y-3">
                <h2 class="text-sm font-semibold text-heading">Preview</h2>
                <p v-if="preview.missing_placeholders?.length" class="text-xs text-red-600">
                    Missing: {{ preview.missing_placeholders.join(', ') }}
                </p>
                <pre class="whitespace-pre-wrap rounded-lg bg-page-bg p-4 text-sm text-heading">{{ preview.body }}</pre>
            </div>

            <div class="rounded-xl border border-border bg-card p-5 shadow-sm space-y-3">
                <h2 class="text-sm font-semibold text-heading">Template body</h2>
                <pre class="whitespace-pre-wrap rounded-lg bg-page-bg p-4 font-mono text-sm text-heading">{{ template.body }}</pre>
                <p class="text-xs text-muted">
                    Placeholders:
                    <span v-for="(key, idx) in placeholders" :key="key">
                        {{ '{' + '{' + key + '}' + '}' }}<span v-if="idx < placeholders.length - 1">, </span>
                    </span>
                </p>
            </div>

            <p v-if="disclaimer" class="text-xs text-muted">{{ disclaimer }}</p>
        </div>
    </AppLayout>
</template>
