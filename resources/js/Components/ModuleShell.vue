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
            <h1 class="font-serif text-xl font-semibold text-heading sm:text-2xl">{{ title }}</h1>
            <p v-if="subtitle" class="mt-1 text-sm text-muted">{{ subtitle }}</p>
        </div>
        <div v-if="links.length" class="module-tabs-scroll -mx-1 flex gap-2 overflow-x-auto px-1 pb-1">
            <Link
                v-for="link in links"
                :key="link.href"
                :href="link.href"
                class="shrink-0 rounded-lg border border-border bg-card px-3 py-2 text-sm font-medium text-heading hover:bg-page-bg"
            >
                {{ link.label }}
            </Link>
        </div>
        <div class="rounded-xl border border-border bg-card p-4 shadow-sm sm:p-5">
            <slot />
        </div>
    </div>
</template>
