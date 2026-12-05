<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import FormPage from '@/Components/FormPage.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    hearing: Object,
    matters: { type: Array, default: () => [] },
});

const form = useForm({
    matter_id: props.hearing.matter_id || '',
    scheduled_at: props.hearing.scheduled_at || '',
    hearing_type: props.hearing.hearing_type || '',
    courtroom: props.hearing.courtroom || '',
    bench: props.hearing.bench || '',
    purpose: props.hearing.purpose || '',
    item_number: props.hearing.item_number || '',
    notes: props.hearing.notes || '',
    status: props.hearing.status || 'scheduled',
});

const submit = () => form.put(route('hearings.update', props.hearing.id));
</script>

<template>
    <AppLayout>
        <Head title="Edit hearing" />
        <FormPage title="Edit hearing">
            <form class="space-y-4" @submit.prevent="submit">
                <div class="space-y-1">
                    <label class="text-sm font-medium">Matter</label>
                    <select v-model="form.matter_id" required class="w-full rounded-lg border border-border px-3 py-2 text-sm">
                        <option v-for="m in matters" :key="m.id" :value="m.id">{{ m.title }} ({{ m.matter_number }})</option>
                    </select>
                </div>
                <div class="space-y-1">
                    <label class="text-sm font-medium">Scheduled at</label>
                    <input v-model="form.scheduled_at" type="datetime-local" required class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Type</label>
                        <input v-model="form.hearing_type" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    </div>
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Status</label>
                        <select v-model="form.status" class="w-full rounded-lg border border-border px-3 py-2 text-sm">
                            <option value="scheduled">Scheduled</option>
                            <option value="completed">Completed</option>
                            <option value="adjourned">Adjourned</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Courtroom</label>
                        <input v-model="form.courtroom" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    </div>
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Bench</label>
                        <input v-model="form.bench" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Purpose</label>
                        <input v-model="form.purpose" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    </div>
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Item number</label>
                        <input v-model="form.item_number" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    </div>
                </div>
                <div class="space-y-1">
                    <label class="text-sm font-medium">Notes</label>
                    <textarea v-model="form.notes" rows="3" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                </div>
                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:gap-3">
                    <button type="submit" class="rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white" :disabled="form.processing">
                        Save changes
                    </button>
                    <Link :href="route('hearings.show', hearing.id)" class="rounded-lg border border-border px-4 py-2 text-sm">Cancel</Link>
                </div>
            </form>
        </FormPage>
    </AppLayout>
</template>
