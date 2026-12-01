<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    chamber: { type: Object, default: null },
    user: { type: Object, required: true },
});
</script>

<template>
    <AppLayout>
        <Head title="Settings" />
        <div class="mx-auto max-w-2xl space-y-4">
            <div>
                <h1 class="font-serif text-2xl font-semibold text-heading">Settings</h1>
                <p class="mt-1 text-sm text-muted">Chamber and account overview</p>
            </div>
            <div class="rounded-xl border border-border bg-card p-5 shadow-sm space-y-3 text-sm">
                <p><span class="text-muted">Chamber:</span> {{ chamber?.name ?? '—' }}</p>
                <p><span class="text-muted">Slug:</span> {{ chamber?.slug ?? '—' }}</p>
                <p><span class="text-muted">Signed in as:</span> {{ user.name }} ({{ user.email }})</p>
                <p><span class="text-muted">Designation:</span> {{ user.designation ?? '—' }}</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <Link :href="route('settings.courts')" class="rounded-lg border border-border px-4 py-2 text-sm">Courts</Link>
                <Link :href="route('settings.roles')" class="rounded-lg border border-border px-4 py-2 text-sm">Roles</Link>
            </div>
        </div>
    </AppLayout>
</template>
