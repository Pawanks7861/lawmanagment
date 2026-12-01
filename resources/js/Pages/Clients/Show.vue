<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    client: { type: Object, required: true },
});
</script>

<template>
    <AppLayout>
        <Head :title="client.name" />
        <div class="mx-auto max-w-2xl space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h1 class="font-serif text-2xl font-semibold text-heading">{{ client.name }}</h1>
                    <p class="mt-1 text-sm text-muted">{{ client.client_number }} · {{ client.client_type }}</p>
                </div>
                <div class="flex gap-2">
                    <Link
                        :href="route('clients.edit', client.id)"
                        class="rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white"
                    >
                        Edit
                    </Link>
                    <Link :href="route('clients.index')" class="rounded-lg border border-border px-4 py-2 text-sm">
                        Back
                    </Link>
                </div>
            </div>

            <div class="rounded-xl border border-border bg-card p-5 shadow-sm">
                <dl class="grid gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-muted">Contact person</dt>
                        <dd class="mt-1 font-medium text-heading">{{ client.contact_person || '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Assigned advocate</dt>
                        <dd class="mt-1 font-medium text-heading">{{ client.assigned_advocate?.name || '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Mobile</dt>
                        <dd class="mt-1 font-medium text-heading">{{ client.mobile || '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Alt. mobile</dt>
                        <dd class="mt-1 font-medium text-heading">{{ client.alt_mobile || '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Email</dt>
                        <dd class="mt-1 font-medium text-heading">{{ client.email || '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Preferred language</dt>
                        <dd class="mt-1 font-medium text-heading">{{ client.preferred_language || '—' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-muted">Address</dt>
                        <dd class="mt-1 font-medium text-heading whitespace-pre-wrap">{{ client.address || '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">City</dt>
                        <dd class="mt-1 font-medium text-heading">{{ client.city || '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">District</dt>
                        <dd class="mt-1 font-medium text-heading">{{ client.district || '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">State</dt>
                        <dd class="mt-1 font-medium text-heading">{{ client.state || '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">PIN code</dt>
                        <dd class="mt-1 font-medium text-heading">{{ client.pin_code || '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Country</dt>
                        <dd class="mt-1 font-medium text-heading">{{ client.country || '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Status</dt>
                        <dd class="mt-1 font-medium text-heading">{{ client.onboarding_status || '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Matters</dt>
                        <dd class="mt-1 font-medium text-heading">{{ client.matters_count ?? 0 }}</dd>
                    </div>
                    <div v-if="client.notes" class="sm:col-span-2">
                        <dt class="text-muted">Notes</dt>
                        <dd class="mt-1 whitespace-pre-wrap text-heading">{{ client.notes }}</dd>
                    </div>
                </dl>
            </div>

            <Link
                :href="route('matters.create')"
                class="inline-flex rounded-lg border border-border px-4 py-2 text-sm font-medium"
            >
                Add matter
            </Link>
        </div>
    </AppLayout>
</template>
