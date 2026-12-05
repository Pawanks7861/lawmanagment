<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import FormPage from '@/Components/FormPage.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    courtCase: Object,
    matters: Array,
    courts: Array,
});

const form = useForm({
    matter_id: props.courtCase.matter_id || '',
    court_id: props.courtCase.court_id || '',
    case_number: props.courtCase.case_number || '',
    cnr_number: props.courtCase.cnr_number || '',
    title: props.courtCase.title || '',
    case_type: props.courtCase.case_type || '',
    status: props.courtCase.status || 'active',
    filing_date: props.courtCase.filing_date || '',
});

const submit = () => form.put(route('matters.court-cases.update', props.courtCase.id));
</script>

<template>
    <AppLayout>
        <Head title="Edit court case" />
        <FormPage title="Edit court case">
            <form class="space-y-4" @submit.prevent="submit">
                <div class="space-y-1">
                    <label class="text-sm font-medium">Case number</label>
                    <input v-model="form.case_number" required class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                </div>
                <div class="space-y-1">
                    <label class="text-sm font-medium">Title</label>
                    <input v-model="form.title" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                </div>
                <div class="space-y-1">
                    <label class="text-sm font-medium">Matter</label>
                    <select v-model="form.matter_id" class="w-full rounded-lg border border-border px-3 py-2 text-sm">
                        <option value="">None</option>
                        <option v-for="m in matters" :key="m.id" :value="m.id">{{ m.title }}</option>
                    </select>
                </div>
                <div class="space-y-1">
                    <label class="text-sm font-medium">Court</label>
                    <select v-model="form.court_id" class="w-full rounded-lg border border-border px-3 py-2 text-sm">
                        <option value="">None</option>
                        <option v-for="c in courts" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1">
                        <label class="text-sm font-medium">CNR</label>
                        <input v-model="form.cnr_number" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    </div>
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Filing date</label>
                        <input v-model="form.filing_date" type="date" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Case type</label>
                        <input v-model="form.case_type" placeholder="e.g. Civil, Criminal" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    </div>
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Status</label>
                        <select v-model="form.status" class="w-full rounded-lg border border-border px-3 py-2 text-sm">
                            <option value="active">Active</option>
                            <option value="disposed">Disposed</option>
                            <option value="transferred">Transferred</option>
                            <option value="stayed">Stayed</option>
                        </select>
                    </div>
                </div>
                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:gap-3">
                    <button type="submit" class="rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white" :disabled="form.processing">
                        Save
                    </button>
                    <Link href="/matters/court-cases" class="rounded-lg border border-border px-4 py-2 text-sm">Cancel</Link>
                </div>
            </form>
        </FormPage>
    </AppLayout>
</template>
