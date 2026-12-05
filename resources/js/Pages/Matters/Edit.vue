<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import FormPage from '@/Components/FormPage.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    matter: Object,
    clients: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
    advocates: { type: Array, default: () => [] },
});

const form = useForm({
    title: props.matter.title || '',
    client_id: props.matter.client_id || '',
    category_id: props.matter.category_id || '',
    assigned_advocate_id: props.matter.assigned_advocate_id || '',
    opened_date: props.matter.opened_date || '',
    description: props.matter.description || '',
    priority: props.matter.priority || 'normal',
    stage: props.matter.stage || '',
    status: props.matter.status || 'open',
    fee_arrangement: props.matter.fee_arrangement || '',
    confidentiality: props.matter.confidentiality || 'standard',
});

const submit = () => form.put(route('matters.update', props.matter.id));
</script>

<template>
    <AppLayout>
        <Head title="Edit matter" />
        <FormPage title="Edit matter" :subtitle="matter.matter_number || ''">
            <form class="space-y-4" @submit.prevent="submit">
                <div class="space-y-1">
                    <label class="text-sm font-medium">Title</label>
                    <input v-model="form.title" required class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                </div>
                <div class="space-y-1">
                    <label class="text-sm font-medium">Client</label>
                    <select v-model="form.client_id" required class="w-full rounded-lg border border-border px-3 py-2 text-sm">
                        <option v-for="c in clients" :key="c.id" :value="c.id">{{ c.name }} ({{ c.client_number }})</option>
                    </select>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Category</label>
                        <select v-model="form.category_id" class="w-full rounded-lg border border-border px-3 py-2 text-sm">
                            <option value="">None</option>
                            <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Assigned advocate</label>
                        <select v-model="form.assigned_advocate_id" class="w-full rounded-lg border border-border px-3 py-2 text-sm">
                            <option value="">Unassigned</option>
                            <option v-for="a in advocates" :key="a.id" :value="a.id">
                                {{ a.name }}{{ a.designation ? ` · ${a.designation}` : '' }}
                            </option>
                        </select>
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Opened date</label>
                        <input v-model="form.opened_date" type="date" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    </div>
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Stage</label>
                        <input v-model="form.stage" placeholder="e.g. Pleadings, Evidence" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Status</label>
                        <select v-model="form.status" class="w-full rounded-lg border border-border px-3 py-2 text-sm">
                            <option value="open">Open</option>
                            <option value="on_hold">On hold</option>
                            <option value="closed">Closed</option>
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Priority</label>
                        <select v-model="form.priority" class="w-full rounded-lg border border-border px-3 py-2 text-sm">
                            <option value="low">Low</option>
                            <option value="normal">Normal</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Fee arrangement</label>
                        <input v-model="form.fee_arrangement" placeholder="e.g. Retainer, Fixed fee" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    </div>
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Confidentiality</label>
                        <select v-model="form.confidentiality" class="w-full rounded-lg border border-border px-3 py-2 text-sm">
                            <option value="standard">Standard</option>
                            <option value="restricted">Restricted</option>
                            <option value="highly_confidential">Highly confidential</option>
                        </select>
                    </div>
                </div>
                <div class="space-y-1">
                    <label class="text-sm font-medium">Description</label>
                    <textarea v-model="form.description" rows="3" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                </div>
                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:gap-3">
                    <button type="submit" class="rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white" :disabled="form.processing">
                        Save changes
                    </button>
                    <Link :href="route('matters.show', matter.id)" class="rounded-lg border border-border px-4 py-2 text-sm">Cancel</Link>
                </div>
            </form>
        </FormPage>
    </AppLayout>
</template>
