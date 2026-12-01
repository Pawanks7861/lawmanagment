<script setup>
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="flex min-h-screen flex-col items-center justify-center p-6">
        <div class="mb-8 text-center">
            <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-xl bg-antique-gold/15 ring-1 ring-antique-gold/40">
                <span class="text-xl font-semibold text-antique-gold">⚖</span>
            </div>
            <Link href="/" class="font-serif text-3xl font-semibold text-heading">
                Advocate Suite
            </Link>
            <p class="mt-1 text-sm text-muted">Practice • Manage • Grow</p>
        </div>
        <div class="w-full max-w-md rounded-xl border border-border bg-card p-6 shadow-sm">
            <slot />
        </div>
    </div>
</template>
