<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import FormPage from '@/Components/FormPage.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    task: { type: Object, required: true },
    matters: { type: Array, default: () => [] },
    members: { type: Array, default: () => [] },
});

const form = useForm({
    title: props.task.title || '',
    matter_id: props.task.matter_id || '',
    assigned_to: props.task.assigned_to || '',
    description: props.task.description || '',
    priority: props.task.priority || 'medium',
    status: props.task.status || 'pending',
    due_date: props.task.due_date || '',
});

const submit = () => form.put(route('tasks.update', props.task.id));
</script>

<template>
    <AppLayout>
        <Head title="Edit task" />
        <FormPage title="Edit task">
            <form class="space-y-4" @submit.prevent="submit">
                <div class="space-y-1">
                    <label class="text-sm font-medium">Title</label>
                    <input
                        v-model="form.title"
                        required
                        class="w-full rounded-lg border border-border px-3 py-2 text-sm"
                    />
                </div>

                <div class="space-y-1">
                    <label class="text-sm font-medium">Matter</label>
                    <select v-model="form.matter_id" class="w-full rounded-lg border border-border px-3 py-2 text-sm">
                        <option value="">None</option>
                        <option v-for="m in matters" :key="m.id" :value="m.id">{{ m.title }}</option>
                    </select>
                </div>

                <div class="space-y-1">
                    <label class="text-sm font-medium">Team member</label>
                    <select
                        v-model="form.assigned_to"
                        class="w-full rounded-lg border border-border px-3 py-2 text-sm"
                    >
                        <option value="">Unassigned</option>
                        <option v-for="member in members" :key="member.id" :value="member.id">
                            {{ member.name
                            }}{{ member.designation ? ` · ${member.designation}` : '' }}
                        </option>
                    </select>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Status</label>
                        <select
                            v-model="form.status"
                            class="w-full rounded-lg border border-border px-3 py-2 text-sm"
                        >
                            <option value="pending">Pending</option>
                            <option value="in_progress">In progress</option>
                            <option value="blocked">Blocked</option>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Priority</label>
                        <select
                            v-model="form.priority"
                            class="w-full rounded-lg border border-border px-3 py-2 text-sm"
                        >
                            <option value="low">Low</option>
                            <option value="medium">Medium</option>
                            <option value="high">High</option>
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Due date</label>
                        <input
                            v-model="form.due_date"
                            type="date"
                            class="w-full rounded-lg border border-border px-3 py-2 text-sm"
                        />
                    </div>
                </div>

                <div class="space-y-1">
                    <label class="text-sm font-medium">Description</label>
                    <textarea
                        v-model="form.description"
                        rows="3"
                        class="w-full rounded-lg border border-border px-3 py-2 text-sm"
                    />
                </div>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:gap-3">
                    <button
                        type="submit"
                        class="rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white"
                        :disabled="form.processing"
                    >
                        Save changes
                    </button>
                    <Link
                        :href="route('tasks.show', task.id)"
                        class="rounded-lg border border-border px-4 py-2 text-sm"
                    >
                        Cancel
                    </Link>
                </div>
            </form>
        </FormPage>
    </AppLayout>
</template>
