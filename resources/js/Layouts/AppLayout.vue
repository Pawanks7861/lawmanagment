<script setup>
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const user = computed(() => page.props.auth?.user);
const chamber = computed(() => page.props.current_chamber);
const roles = computed(() => page.props.auth?.roles ?? []);
const frontendUrl = computed(() => page.props.app?.frontend_url ?? '');
const appUrl = computed(() => page.props.app?.url ?? '');
const spaPrimary = computed(
    () => frontendUrl.value && frontendUrl.value !== appUrl.value,
);

const logoutForm = useForm({});

const logout = () => {
    logoutForm.post(route('logout'));
};

const nav = [
    { label: 'Dashboard', route: 'dashboard' },
    { label: 'Clients', route: 'clients.index' },
    { label: 'Matters', route: 'matters.index' },
    { label: 'Hearings', route: 'hearings.index' },
    { label: 'Tasks', route: 'tasks.index' },
    { label: 'Documents', route: 'documents.index' },
    { label: 'Invoices', route: 'fees.invoices' },
];

const isActive = (name) => route().current(name);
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
                    <span
                        v-if="user?.is_platform_admin"
                        class="hidden rounded-md bg-antique-gold/15 px-2 py-1 text-xs font-medium text-antique-gold sm:inline"
                    >
                        Super Admin
                    </span>
                </div>
                <div class="flex items-center gap-3 text-sm">
                    <a
                        v-if="spaPrimary"
                        :href="`${frontendUrl}/login`"
                        class="rounded-md bg-antique-gold px-3 py-1.5 text-xs font-semibold text-white hover:opacity-90"
                    >
                        Open full app
                    </a>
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

        <div class="mx-auto flex w-full max-w-7xl gap-6 px-4 py-6 sm:px-6">
            <aside class="hidden w-52 shrink-0 lg:block">
                <nav class="space-y-1 rounded-xl border border-border bg-card p-2 shadow-sm">
                    <Link
                        v-for="item in nav"
                        :key="item.route"
                        :href="route(item.route)"
                        class="block rounded-lg px-3 py-2 text-sm font-medium transition"
                        :class="
                            isActive(item.route)
                                ? 'bg-antique-gold/15 text-heading'
                                : 'text-muted hover:bg-page-bg hover:text-heading'
                        "
                    >
                        {{ item.label }}
                    </Link>
                </nav>
                <p v-if="roles.length" class="mt-3 px-2 text-[11px] text-muted">
                    Roles: {{ roles.join(', ') }}
                </p>
            </aside>

            <main class="min-w-0 flex-1">
                <div class="mb-4 flex flex-wrap gap-2 lg:hidden">
                    <Link
                        v-for="item in nav"
                        :key="`m-${item.route}`"
                        :href="route(item.route)"
                        class="rounded-full border border-border px-3 py-1 text-xs"
                        :class="isActive(item.route) ? 'bg-antique-gold/15 text-heading' : 'text-muted'"
                    >
                        {{ item.label }}
                    </Link>
                </div>
                <div
                    v-if="page.props.flash?.success"
                    class="mb-4 rounded-lg border border-antique-gold/30 bg-antique-gold/10 px-4 py-2 text-sm text-heading"
                >
                    {{ page.props.flash.success }}
                </div>
                <slot />
            </main>
        </div>
    </div>
</template>
