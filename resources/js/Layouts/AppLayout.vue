<script setup>
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const page = usePage();
const user = computed(() => page.props.auth?.user);
const chamber = computed(() => page.props.current_chamber);
const roles = computed(() => page.props.auth?.roles ?? []);
const openGroups = ref({});

const logoutForm = useForm({});

const logout = () => {
    logoutForm.post(route('logout'));
};

const nav = [
    { label: 'Dashboard', route: 'dashboard' },
    { label: 'Clients', route: 'clients.index' },
    {
        label: 'Matters / Cases',
        children: [
            { label: 'Matters', route: 'matters.index' },
            { label: 'Court Cases', route: 'court-cases.index' },
        ],
    },
    {
        label: 'Hearings & Calendar',
        children: [
            { label: 'All Hearings', route: 'hearings.index' },
            { label: 'Daily Court Diary', route: 'hearings.diary' },
            { label: 'Cause Lists', route: 'cause-lists.index' },
        ],
    },
    {
        label: 'Tasks & Deadlines',
        children: [
            { label: 'Tasks', route: 'tasks.index' },
            { label: 'Deadlines', route: 'deadlines.index' },
        ],
    },
    { label: 'Documents', route: 'documents.index' },
    {
        label: 'Fees & Accounts',
        children: [
            { label: 'Invoices', route: 'fees.invoices' },
            { label: 'Payments', route: 'fees.payments' },
        ],
    },
    { label: 'Team', route: 'team.index' },
    { label: 'Reports', route: 'reports.index' },
    {
        label: 'Settings',
        children: [
            { label: 'General', route: 'settings.index' },
            { label: 'Courts', route: 'settings.courts' },
            { label: 'Roles', route: 'settings.roles' },
        ],
    },
];

const isActive = (name) => {
    try {
        return route().current(name) || route().current(`${name}.*`);
    } catch {
        return false;
    }
};

const groupActive = (item) =>
    item.children?.some((child) => isActive(child.route)) ?? false;

const toggleGroup = (label) => {
    openGroups.value[label] = !(openGroups.value[label] ?? false);
};

const isGroupOpen = (item) =>
    openGroups.value[item.label] === true || groupActive(item);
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
            <aside class="hidden w-56 shrink-0 lg:block">
                <nav class="space-y-1 rounded-xl border border-border bg-card p-2 shadow-sm">
                    <template v-for="item in nav" :key="item.label">
                        <Link
                            v-if="item.route"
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
                        <div v-else>
                            <button
                                type="button"
                                class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm font-medium text-muted hover:bg-page-bg hover:text-heading"
                                @click="toggleGroup(item.label)"
                            >
                                <span>{{ item.label }}</span>
                                <span class="text-xs">{{ isGroupOpen(item) ? '−' : '+' }}</span>
                            </button>
                            <div v-if="isGroupOpen(item)" class="mb-1 ml-2 space-y-0.5 border-l border-border pl-2">
                                <Link
                                    v-for="child in item.children"
                                    :key="child.route"
                                    :href="route(child.route)"
                                    class="block rounded-lg px-3 py-1.5 text-sm transition"
                                    :class="
                                        isActive(child.route)
                                            ? 'bg-antique-gold/15 font-medium text-heading'
                                            : 'text-muted hover:bg-page-bg hover:text-heading'
                                    "
                                >
                                    {{ child.label }}
                                </Link>
                            </div>
                        </div>
                    </template>
                </nav>
                <p v-if="roles.length" class="mt-3 px-2 text-[11px] text-muted">
                    Roles: {{ roles.join(', ') }}
                </p>
            </aside>

            <main class="min-w-0 flex-1">
                <div class="mb-4 flex flex-wrap gap-2 lg:hidden">
                    <template v-for="item in nav" :key="`m-${item.label}`">
                        <Link
                            v-if="item.route"
                            :href="route(item.route)"
                            class="rounded-full border border-border px-3 py-1 text-xs"
                            :class="isActive(item.route) ? 'bg-antique-gold/15 text-heading' : 'text-muted'"
                        >
                            {{ item.label }}
                        </Link>
                        <template v-else>
                            <Link
                                v-for="child in item.children"
                                :key="`m-${child.route}`"
                                :href="route(child.route)"
                                class="rounded-full border border-border px-3 py-1 text-xs"
                                :class="isActive(child.route) ? 'bg-antique-gold/15 text-heading' : 'text-muted'"
                            >
                                {{ child.label }}
                            </Link>
                        </template>
                    </template>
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
