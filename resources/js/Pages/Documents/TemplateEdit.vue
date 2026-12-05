<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import FormPage from '@/Components/FormPage.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    template: { type: Object, required: true },
    placeholders: { type: Array, default: () => [] },
    disclaimer: { type: String, default: '' },
});

const form = useForm({
    name: props.template.name || '',
    template_type: props.template.template_type || '',
    body: props.template.body || '',
    variables: Array.isArray(props.template.variables) ? [...props.template.variables] : [],
    is_active: props.template.is_active !== false,
});

const toggleVariable = (key) => {
    if (form.variables.includes(key)) {
        form.variables = form.variables.filter((item) => item !== key);
    } else {
        form.variables = [...form.variables, key];
    }
};

const insertPlaceholder = (key) => {
    form.body = `${form.body || ''}{{${key}}}`;
};

const submit = () => form.put(route('documents.templates.update', props.template.id));
</script>

<template>
    <AppLayout>
        <Head title="Edit template" />
        <FormPage title="Edit template" :subtitle="template.name">
            <form class="space-y-4" @submit.prevent="submit">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Name</label>
                        <input v-model="form.name" required class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    </div>
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Type</label>
                        <input v-model="form.template_type" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="text-sm font-medium">Template body</label>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="key in placeholders"
                            :key="key"
                            type="button"
                            class="rounded-md border border-border bg-card px-2 py-1 text-xs text-heading hover:border-antique-gold/50"
                            @click="insertPlaceholder(key)"
                        >
                            {{ '{' + '{' + key + '}' + '}' }}
                        </button>
                    </div>
                    <textarea v-model="form.body" required rows="12" class="w-full rounded-lg border border-border px-3 py-2 font-mono text-sm" />
                </div>

                <div class="space-y-2">
                    <label class="text-sm font-medium">Required placeholders</label>
                    <div class="flex flex-wrap gap-3">
                        <label v-for="key in placeholders" :key="key" class="inline-flex items-center gap-2 text-sm">
                            <input type="checkbox" :checked="form.variables.includes(key)" @change="toggleVariable(key)" />
                            {{ key }}
                        </label>
                    </div>
                </div>

                <label class="inline-flex items-center gap-2 text-sm">
                    <input v-model="form.is_active" type="checkbox" />
                    Active
                </label>

                <p v-if="disclaimer" class="text-xs text-muted">{{ disclaimer }}</p>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:gap-3">
                    <button type="submit" class="rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white" :disabled="form.processing">
                        Save changes
                    </button>
                    <Link :href="route('documents.templates.show', template.id)" class="rounded-lg border border-border px-4 py-2 text-sm">Cancel</Link>
                </div>
            </form>
        </FormPage>
    </AppLayout>
</template>
