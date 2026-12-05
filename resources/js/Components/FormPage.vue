<script setup>
defineProps({
    title: { type: String, required: true },
    subtitle: { type: String, default: '' },
});
</script>

<template>
    <div class="mx-auto w-full max-w-2xl space-y-4">
        <div>
            <h1 class="font-serif text-xl font-semibold text-heading sm:text-2xl">{{ title }}</h1>
            <p v-if="subtitle" class="mt-1 text-sm text-muted">{{ subtitle }}</p>
        </div>
        <div class="rounded-xl border border-border bg-card p-4 shadow-sm sm:p-5">
            <slot />
        </div>
    </div>
</template>
