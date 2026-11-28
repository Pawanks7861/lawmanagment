<script setup>
</script>

<template>
    <div class="flex min-h-screen flex-col items-center justify-center p-6">
        <div class="mb-8 text-center">
            <div
                class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-xl bg-antique-gold/15 ring-1 ring-antique-gold/40"
            >
                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    class="h-7 w-7 text-antique-gold"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    stroke-width="1.75"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M12 3v18m0-18L7 8m5-5l5 5M5 12h14M7 16h10"
                    />
                </svg>
            </div>
            <h1 class="font-serif text-3xl font-semibold text-heading">Advocate Suite</h1>
            <p class="mt-1 text-sm text-muted">Practice • Manage • Grow</p>
        </div>

        <div class="w-full max-w-md rounded-xl border border-border bg-card p-6 shadow-md">
            <slot />
        </div>
    </div>
</template>
