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
            <div class="space-y-2 rounded-xl border border-border bg-card p-5 text-sm shadow-sm">
                <p><span class="text-muted">Mobile:</span> {{ client.mobile || '—' }}</p>
                <p><span class="text-muted">Email:</span> {{ client.email || '—' }}</p>
                <p>
                    <span class="text-muted">City:</span> {{ client.city || '—'
                    }}{{ client.state ? `, ${client.state}` : '' }}
                </p>
                <p><span class="text-muted">Status:</span> {{ client.onboarding_status || '—' }}</p>
                <p><span class="text-muted">Matters:</span> {{ client.matters_count }}</p>
                <p v-if="client.notes"><span class="text-muted">Notes:</span> {{ client.notes }}</p>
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
