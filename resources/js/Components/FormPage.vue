<script setup>
defineProps({
    title: { type: String, required: true },
    subtitle: { type: String, default: '' },
});
</script>

<template>
    <div class="mx-auto max-w-2xl space-y-4">
        <div>
            <h1 class="font-serif text-2xl font-semibold text-heading">{{ title }}</h1>
            <p v-if="subtitle" class="mt-1 text-sm text-muted">{{ subtitle }}</p>
        </div>
        <div class="rounded-xl border border-border bg-card p-5 shadow-sm">
            <slot />
        </div>
    </div>
</template>
