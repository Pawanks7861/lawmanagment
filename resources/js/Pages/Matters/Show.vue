<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    matter: { type: Object, required: true },
});
</script>

<template>
    <AppLayout>
        <Head :title="matter.title" />
        <div class="mx-auto max-w-2xl space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h1 class="font-serif text-2xl font-semibold text-heading">{{ matter.title }}</h1>
                    <p class="mt-1 text-sm text-muted">{{ matter.matter_number }} · {{ matter.status }}</p>
                </div>
                <div class="flex gap-2">
                    <Link
                        :href="route('matters.edit', matter.id)"
                        class="rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white"
                    >
                        Edit
                    </Link>
                    <Link :href="route('matters.index')" class="rounded-lg border border-border px-4 py-2 text-sm">
                        Back
                    </Link>
                </div>
            </div>
            <div class="rounded-xl border border-border bg-card p-5 shadow-sm space-y-2 text-sm">
                <p>
                    <span class="text-muted">Client:</span>
                    <Link
                        v-if="matter.client?.id"
                        :href="route('clients.show', matter.client.id)"
                        class="text-heading underline"
                    >
                        {{ matter.client.name }}
                    </Link>
                    <span v-else>—</span>
                </p>
                <p><span class="text-muted">Priority:</span> {{ matter.priority || '—' }}</p>
                <p v-if="matter.description"><span class="text-muted">Description:</span> {{ matter.description }}</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <Link
                    :href="route('hearings.create')"
                    class="rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white"
                >
                    Schedule hearing
                </Link>
                <Link :href="route('tasks.create')" class="rounded-lg border border-border px-4 py-2 text-sm">
                    Add task
                </Link>
            </div>
        </div>
    </AppLayout>
</template>
