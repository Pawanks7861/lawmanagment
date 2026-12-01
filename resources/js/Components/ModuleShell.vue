<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    title: { type: String, required: true },
    subtitle: { type: String, default: '' },
    links: { type: Array, default: () => [] },
});
</script>

<template>
    <div class="space-y-4">
        <div>
            <h1 class="font-serif text-2xl font-semibold text-heading">{{ title }}</h1>
            <p v-if="subtitle" class="mt-1 text-sm text-muted">{{ subtitle }}</p>
        </div>
        <div v-if="links.length" class="flex flex-wrap gap-2">
            <Link
                v-for="link in links"
                :key="link.href"
                :href="link.href"
                class="rounded-lg border border-border bg-card px-3 py-2 text-sm font-medium text-heading hover:bg-page-bg"
            >
                {{ link.label }}
            </Link>
        </div>
        <div class="rounded-xl border border-border bg-card p-5 shadow-sm">
            <slot />
        </div>
    </div>
</template>
