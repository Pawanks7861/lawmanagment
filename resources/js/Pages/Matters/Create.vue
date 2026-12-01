<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import FormPage from '@/Components/FormPage.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    clients: { type: Array, default: () => [] },
});

const form = useForm({
    title: '',
    client_id: props.clients[0]?.id ?? '',
    description: '',
    priority: 'normal',
    status: 'open',
});

const submit = () => form.post(route('matters.store'));
</script>

<template>
    <AppLayout>
        <Head title="Add matter" />
        <FormPage title="Add matter" subtitle="Open a new matter for a client">
            <form class="space-y-4" @submit.prevent="submit">
                <div class="space-y-1">
                    <label class="text-sm font-medium">Title</label>
                    <input v-model="form.title" required class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    <p v-if="form.errors.title" class="text-xs text-red-600">{{ form.errors.title }}</p>
                </div>
                <div class="space-y-1">
                    <label class="text-sm font-medium">Client</label>
                    <select v-model="form.client_id" required class="w-full rounded-lg border border-border px-3 py-2 text-sm">
                        <option disabled value="">Select client</option>
                        <option v-for="c in clients" :key="c.id" :value="c.id">
                            {{ c.name }} ({{ c.client_number }})
                        </option>
                    </select>
                    <p v-if="!clients.length" class="text-xs text-muted">Create a client first.</p>
                    <p v-if="form.errors.client_id" class="text-xs text-red-600">{{ form.errors.client_id }}</p>
                </div>
                <div class="space-y-1">
                    <label class="text-sm font-medium">Description</label>
                    <textarea v-model="form.description" rows="3" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                </div>
                <div class="flex gap-3">
                    <button
                        type="submit"
                        class="rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white disabled:opacity-60"
                        :disabled="form.processing || !clients.length"
                    >
                        Save matter
                    </button>
                    <Link :href="route('matters.index')" class="rounded-lg border border-border px-4 py-2 text-sm">Cancel</Link>
                </div>
            </form>
        </FormPage>
    </AppLayout>
</template>
