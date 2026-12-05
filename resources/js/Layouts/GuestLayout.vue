<script setup>
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="flex min-h-screen flex-col items-center justify-center px-4 py-8 sm:p-6">
        <div class="mb-6 text-center sm:mb-8">
            <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-xl bg-antique-gold/15 ring-1 ring-antique-gold/40 sm:h-14 sm:w-14">
                <span class="text-lg font-semibold text-antique-gold sm:text-xl">⚖</span>
            </div>
            <Link href="/" class="font-serif text-2xl font-semibold text-heading sm:text-3xl">
                Advocate Suite
            </Link>
            <p class="mt-1 text-sm text-muted">Practice • Manage • Grow</p>
        </div>
        <div class="w-full max-w-md rounded-xl border border-border bg-card p-4 shadow-sm sm:p-6">
            <slot />
        </div>
    </div>
</template>
