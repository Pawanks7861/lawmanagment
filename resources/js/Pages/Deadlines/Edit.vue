<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import FormPage from '@/Components/FormPage.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    deadline: Object,
    matters: Array,
});

const form = useForm({
    title: props.deadline.title || '',
    description: props.deadline.description || '',
    due_date: props.deadline.due_date || '',
    deadline_type: props.deadline.deadline_type || '',
    matter_id: props.deadline.matter_id || '',
    status: props.deadline.status || 'pending',
    verification_status: props.deadline.verification_status || 'unverified',
});

const submit = () => form.put(route('deadlines.update', props.deadline.id));
</script>

<template>
    <AppLayout>
        <Head title="Edit deadline" />
        <FormPage title="Edit deadline">
            <form class="space-y-4" @submit.prevent="submit">
                <div class="space-y-1">
                    <label class="text-sm font-medium">Title</label>
                    <input v-model="form.title" required class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                </div>
                <div class="space-y-1">
                    <label class="text-sm font-medium">Description</label>
                    <textarea v-model="form.description" rows="3" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Due date</label>
                        <input v-model="form.due_date" type="date" required class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    </div>
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Type</label>
                        <input v-model="form.deadline_type" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    </div>
                </div>
                <div class="space-y-1">
                    <label class="text-sm font-medium">Matter</label>
                    <select v-model="form.matter_id" class="w-full rounded-lg border border-border px-3 py-2 text-sm">
                        <option value="">None</option>
                        <option v-for="m in matters" :key="m.id" :value="m.id">{{ m.title }}</option>
                    </select>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Status</label>
                        <select v-model="form.status" class="w-full rounded-lg border border-border px-3 py-2 text-sm">
                            <option value="pending">Pending</option>
                            <option value="met">Met</option>
                            <option value="missed">Missed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Verification</label>
                        <select v-model="form.verification_status" class="w-full rounded-lg border border-border px-3 py-2 text-sm">
                            <option value="unverified">Unverified</option>
                            <option value="verified">Verified</option>
                            <option value="disputed">Disputed</option>
                        </select>
                    </div>
                </div>
                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:gap-3">
                    <button type="submit" class="rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white" :disabled="form.processing">
                        Save
                    </button>
                    <Link href="/deadlines" class="rounded-lg border border-border px-4 py-2 text-sm">Cancel</Link>
                </div>
            </form>
        </FormPage>
    </AppLayout>
</template>
