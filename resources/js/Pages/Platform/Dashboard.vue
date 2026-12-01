<script setup>
import PlatformLayout from '@/Layouts/PlatformLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    stats: { type: Object, required: true },
});
</script>

<template>
    <PlatformLayout>
        <Head title="Platform" />
        <div class="space-y-6">
            <div>
                <h1 class="font-serif text-3xl text-heading">Platform dashboard</h1>
                <p class="mt-1 text-sm text-muted">
                    Operational overview only. Confidential chamber documents are not accessible here by
                    default.
                </p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
                    <p class="text-sm text-muted">Registered chambers</p>
                    <p class="mt-2 text-3xl font-semibold text-heading">{{ stats.chambers_count }}</p>
                </div>
                <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
                    <p class="text-sm text-muted">Users</p>
                    <p class="mt-2 text-3xl font-semibold text-heading">{{ stats.users_count }}</p>
                </div>
            </div>
            <Link href="/platform/chambers" class="text-sm text-antique-gold hover:underline">
                View chambers
            </Link>
        </div>
    </PlatformLayout>
</template>
