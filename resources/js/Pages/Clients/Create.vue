<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import FormPage from '@/Components/FormPage.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    advocates: { type: Array, default: () => [] },
});

const form = useForm({
    client_type: 'individual',
    name: '',
    contact_person: '',
    mobile: '',
    alt_mobile: '',
    email: '',
    address: '',
    city: '',
    state: '',
    district: '',
    pin_code: '',
    country: 'India',
    preferred_language: '',
    notes: '',
    onboarding_status: 'active',
    assigned_advocate_id: '',
});

const submit = () => form.post(route('clients.store'));
</script>

<template>
    <AppLayout>
        <Head title="Add client" />
        <FormPage title="Add client" subtitle="Create a new chamber client">
            <form class="space-y-4" @submit.prevent="submit">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Type</label>
                        <select v-model="form.client_type" class="w-full rounded-lg border border-border px-3 py-2 text-sm">
                            <option value="individual">Individual</option>
                            <option value="company">Company</option>
                            <option value="organization">Organization</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Onboarding status</label>
                        <select v-model="form.onboarding_status" class="w-full rounded-lg border border-border px-3 py-2 text-sm">
                            <option value="active">Active</option>
                            <option value="prospect">Prospect</option>
                            <option value="on_hold">On hold</option>
                            <option value="closed">Closed</option>
                        </select>
                    </div>
                </div>
                <div class="space-y-1">
                    <label class="text-sm font-medium">Name</label>
                    <input v-model="form.name" required class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    <p v-if="form.errors.name" class="text-xs text-red-600">{{ form.errors.name }}</p>
                </div>
                <div class="space-y-1">
                    <label class="text-sm font-medium">Contact person</label>
                    <input v-model="form.contact_person" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Mobile</label>
                        <input v-model="form.mobile" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    </div>
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Alt. mobile</label>
                        <input v-model="form.alt_mobile" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Email</label>
                        <input v-model="form.email" type="email" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    </div>
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Preferred language</label>
                        <input v-model="form.preferred_language" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    </div>
                </div>
                <div class="space-y-1">
                    <label class="text-sm font-medium">Address</label>
                    <textarea v-model="form.address" rows="2" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1">
                        <label class="text-sm font-medium">City</label>
                        <input v-model="form.city" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    </div>
                    <div class="space-y-1">
                        <label class="text-sm font-medium">District</label>
                        <input v-model="form.district" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="space-y-1">
                        <label class="text-sm font-medium">State</label>
                        <input v-model="form.state" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    </div>
                    <div class="space-y-1">
                        <label class="text-sm font-medium">PIN code</label>
                        <input v-model="form.pin_code" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    </div>
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Country</label>
                        <input v-model="form.country" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    </div>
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
                <div class="space-y-1">
                    <label class="text-sm font-medium">Notes</label>
                    <textarea v-model="form.notes" rows="3" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                </div>
                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:gap-3">
                    <button
                        type="submit"
                        class="rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white disabled:opacity-60"
                        :disabled="form.processing"
                    >
                        Save client
                    </button>
                    <Link :href="route('clients.index')" class="rounded-lg border border-border px-4 py-2 text-sm">Cancel</Link>
                </div>
            </form>
        </FormPage>
    </AppLayout>
</template>
