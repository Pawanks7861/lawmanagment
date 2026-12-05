<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import FormPage from '@/Components/FormPage.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    matters: { type: Array, default: () => [] },
    members: { type: Array, default: () => [] },
});

const form = useForm({
    title: '',
    matter_id: '',
    assigned_to: '',
    description: '',
    priority: 'medium',
    status: 'pending',
    due_date: '',
});

const submit = () => form.post(route('tasks.store'));
</script>

<template>
    <AppLayout>
        <Head title="Add task" />
        <FormPage title="Add task" subtitle="Assign chamber work">
            <form class="space-y-4" @submit.prevent="submit">
                <div class="space-y-1">
                    <label class="text-sm font-medium">Title</label>
                    <input
                        v-model="form.title"
                        required
                        class="w-full rounded-lg border border-border px-3 py-2 text-sm"
                    />
                    <p v-if="form.errors.title" class="text-xs text-red-600">{{ form.errors.title }}</p>
                </div>

                <div class="space-y-1">
                    <label class="text-sm font-medium">Matter (optional)</label>
                    <select v-model="form.matter_id" class="w-full rounded-lg border border-border px-3 py-2 text-sm">
                        <option value="">None</option>
                        <option v-for="m in matters" :key="m.id" :value="m.id">
                            {{ m.matter_number }} — {{ m.title }}
                        </option>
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
                    <p v-if="!members.length" class="text-xs text-muted">
                        Add active team members under Team / Chamber first.
                    </p>
                    <p v-if="form.errors.assigned_to" class="text-xs text-red-600">
                        {{ form.errors.assigned_to }}
                    </p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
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
                        class="rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white disabled:opacity-60"
                        :disabled="form.processing"
                    >
                        Save task
                    </button>
                    <Link
                        :href="route('tasks.index')"
                        class="rounded-lg border border-border px-4 py-2 text-sm"
                    >
                        Cancel
                    </Link>
                </div>
            </form>
        </FormPage>
    </AppLayout>
</template>
