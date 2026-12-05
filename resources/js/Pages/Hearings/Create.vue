<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import FormPage from '@/Components/FormPage.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    matters: { type: Array, default: () => [] },
});

const form = useForm({
    matter_id: props.matters[0]?.id ?? '',
    scheduled_at: '',
    hearing_type: 'Appearance',
    courtroom: '',
    bench: '',
    purpose: '',
    item_number: '',
    notes: '',
    status: 'scheduled',
});

const submit = () => form.post(route('hearings.store'));
</script>

<template>
    <AppLayout>
        <Head title="Schedule hearing" />
        <FormPage title="Schedule hearing" subtitle="Add a court listing">
            <form class="space-y-4" @submit.prevent="submit">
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
                    <label class="text-sm font-medium">Date & time</label>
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
                    <button
                        type="submit"
                        class="rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white disabled:opacity-60"
                        :disabled="form.processing || !matters.length"
                    >
                        Save hearing
                    </button>
                    <Link :href="route('hearings.index')" class="rounded-lg border border-border px-4 py-2 text-sm">Cancel</Link>
                </div>
            </form>
        </FormPage>
    </AppLayout>
</template>
