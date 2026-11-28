<script setup>
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const user = computed(() => page.props.auth?.user);
const chamber = computed(() => page.props.current_chamber);

const logoutForm = useForm({});

const logout = () => {
    logoutForm.post(route('logout'));
};
</script>

<template>
    <div class="min-h-screen bg-page-bg">
        <header class="sticky top-0 z-20 border-b border-border bg-card/95 backdrop-blur">
            <div class="mx-auto flex h-14 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6">
                <div class="flex items-center gap-3">
                    <Link :href="route('dashboard')" class="font-serif text-lg font-semibold text-heading">
                        Advocate Suite
                    </Link>
                    <span
                        v-if="chamber?.name"
                        class="hidden rounded-md bg-page-bg px-2 py-1 text-xs text-muted sm:inline"
                    >
                        {{ chamber.name }}
                    </span>
                </div>
                <div class="flex items-center gap-3 text-sm">
                    <span class="text-muted">{{ user?.name }}</span>
                    <button
                        type="button"
                        class="rounded-md border border-border px-3 py-1.5 text-heading hover:bg-page-bg"
                        :disabled="logoutForm.processing"
                        @click="logout"
                    >
                        Sign out
                    </button>
                </div>
            </div>
        </header>

        <main class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6">
            <slot />
        </main>
    </div>
</template>
