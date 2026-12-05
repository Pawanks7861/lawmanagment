<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import FormPage from '@/Components/FormPage.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    court: { type: Object, required: true },
});

const form = useForm({
    name: props.court.name || '',
    court_type: props.court.court_type || '',
    city: props.court.city || '',
    state: props.court.state || '',
    is_active: Boolean(props.court.is_active),
});

const submit = () => form.put(route('settings.courts.update', props.court.id));
</script>

<template>
    <AppLayout>
        <Head title="Edit court" />
        <FormPage title="Edit court" subtitle="Update chamber court details">
            <form class="space-y-4" @submit.prevent="submit">
                <div class="space-y-1">
                    <label class="text-sm font-medium">Name</label>
                    <input v-model="form.name" required class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    <p v-if="form.errors.name" class="text-xs text-red-600">{{ form.errors.name }}</p>
                </div>
                <div class="space-y-1">
                    <label class="text-sm font-medium">Type</label>
                    <input
                        v-model="form.court_type"
                        class="w-full rounded-lg border border-border px-3 py-2 text-sm"
                        placeholder="e.g. District Court, High Court"
                    />
                    <p v-if="form.errors.court_type" class="text-xs text-red-600">{{ form.errors.court_type }}</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1">
                        <label class="text-sm font-medium">City</label>
                        <input v-model="form.city" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                        <p v-if="form.errors.city" class="text-xs text-red-600">{{ form.errors.city }}</p>
                    </div>
                    <div class="space-y-1">
                        <label class="text-sm font-medium">State</label>
                        <input v-model="form.state" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                        <p v-if="form.errors.state" class="text-xs text-red-600">{{ form.errors.state }}</p>
                    </div>
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input v-model="form.is_active" type="checkbox" class="rounded border-border" />
                    Active
                </label>
                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:gap-3">
                    <button
                        type="submit"
                        class="rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white disabled:opacity-60"
                        :disabled="form.processing"
                    >
                        Save
                    </button>
                    <Link :href="route('settings.courts')" class="rounded-lg border border-border px-4 py-2 text-sm">Cancel</Link>
                </div>
            </form>
        </FormPage>
    </AppLayout>
</template>
