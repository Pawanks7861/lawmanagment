<script setup>
import { computed, ref, watch } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';

const page = usePage();
const user = computed(() => page.props.auth?.user);
const chamber = computed(() => page.props.auth?.current_chamber);
const isPlatform = computed(() => Boolean(user.value?.is_platform_admin));
const logout = useForm({});
const expanded = ref({});

const navItems = [
    { href: '/dashboard', label: 'Dashboard' },
    { href: '/clients', label: 'Clients' },
    {
        label: 'Matters / Cases',
        children: [
            { href: '/matters', label: 'Matters' },
            { href: '/matters/court-cases', label: 'Court Cases' },
        ],
    },
    {
        label: 'Hearings & Calendar',
        children: [
            { href: '/hearings', label: 'All Hearings' },
            { href: '/hearings/calendar', label: 'Hearing Calendar' },
            { href: '/my-legal-day', label: 'My Legal Day' },
            { href: '/hearings/diary', label: 'Daily Court Diary' },
            { href: '/cause-lists', label: 'Cause Lists' },
        ],
    },
    {
        label: 'Documents',
        children: [
            { href: '/documents', label: 'Document Library' },
            { href: '/documents/templates', label: 'Templates' },
            { href: '/documents/generated', label: 'Generated Drafts' },
            { href: '/documents/ai-drafting', label: 'AI Drafting' },
        ],
    },
    {
        label: 'Tasks & Deadlines',
        children: [
            { href: '/tasks', label: 'Tasks' },
            { href: '/deadlines', label: 'Deadlines' },
        ],
    },
    {
        label: 'Fees & Accounts',
        children: [
            { href: '/fees', label: 'Fee Ledger' },
            { href: '/fees/invoices', label: 'Invoices' },
            { href: '/fees/payments', label: 'Payments' },
        ],
    },
    {
        label: 'Team / Chamber',
        children: [
            { href: '/team', label: 'Team Members' },
            { href: '/team/workload', label: 'Workload' },
            { href: '/settings/roles', label: 'Roles & Permissions' },
        ],
    },
    { href: '/reports', label: 'Reports & Analytics' },
    {
        label: 'AI Legal Assistant',
        children: [
            { href: '/ai', label: 'Assistant' },
            { href: '/ai/research', label: 'Legal Research' },
        ],
    },
    { href: '/notifications', label: 'Notifications' },
    {
        label: 'Settings',
        children: [
            { href: '/settings', label: 'General' },
            { href: '/settings/integrations', label: 'Integrations' },
            { href: '/settings/courts', label: 'Courts' },
            { href: '/settings/ai', label: 'AI Configuration' },
        ],
    },
];

function isChildActive(pathname, href) {
    if (pathname === href || pathname.startsWith(`${href}?`)) return true;
    if (href === '/matters') {
        return pathname.startsWith('/matters/') && !pathname.startsWith('/matters/court-cases');
    }
    if (href === '/settings') {
        return pathname === '/settings';
    }
    return href !== '/' && pathname.startsWith(`${href}/`);
}

function isGroupActive(pathname, children) {
    return children.some((c) => isChildActive(pathname, c.href) || pathname === c.href);
}

function pathOf(url) {
    return (url || '').split('?')[0];
}

watch(
    () => page.url,
    (url) => {
        const pathname = pathOf(url);
        const next = { ...expanded.value };
        for (const item of navItems) {
            if (item.children && isGroupActive(pathname, item.children)) {
                next[item.label] = true;
            }
        }
        expanded.value = next;
    },
    { immediate: true },
);

function toggle(label) {
    expanded.value = { ...expanded.value, [label]: !expanded.value[label] };
}

function logoutSubmit() {
    logout.post(route('logout'));
}
</script>

<template>
    <div class="min-h-screen bg-page-bg">
        <aside class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-sidebar text-white">
            <div class="flex h-14 items-center gap-2 border-b border-white/10 px-4">
                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-antique-gold/20 ring-1 ring-antique-gold/40">
                    <span class="text-sm text-premium-gold">⚖</span>
                </div>
                <div class="min-w-0">
                    <p class="truncate text-[13px] font-bold text-white">Advocate Suite</p>
                    <p class="truncate text-[10px] text-white/55">
                        {{ chamber?.name || 'Practice · Manage · Grow' }}
                    </p>
                </div>
            </div>
            <nav class="sidebar-scroll flex-1 space-y-0.5 overflow-y-auto p-2 text-sm">
                <template v-for="item in navItems" :key="item.label">
                    <div v-if="item.children">
                        <button
                            type="button"
                            class="relative flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm font-semibold transition-colors"
                            :class="
                                isGroupActive(pathOf($page.url), item.children)
                                    ? 'bg-white/10 text-white'
                                    : 'text-white/80 hover:bg-white/5 hover:text-white'
                            "
                            @click="toggle(item.label)"
                        >
                            <span class="flex-1 truncate text-left">{{ item.label }}</span>
                            <span
                                class="text-[10px] text-white/50 transition-transform"
                                :class="expanded[item.label] ? 'rotate-180' : ''"
                            >
                                ▾
                            </span>
                        </button>
                        <ul v-if="expanded[item.label]" class="mt-0.5 space-y-0.5 pb-1 pl-3">
                            <li v-for="child in item.children" :key="child.href">
                                <Link
                                    :href="child.href"
                                    class="flex items-center rounded-lg px-3 py-1.5 text-sm font-medium transition-colors"
                                    :class="
                                        isChildActive(pathOf($page.url), child.href)
                                            ? 'bg-white/10 text-white'
                                            : 'text-white/65 hover:bg-white/5 hover:text-white'
                                    "
                                >
                                    <span class="truncate">{{ child.label }}</span>
                                </Link>
                            </li>
                        </ul>
                    </div>
                    <Link
                        v-else
                        :href="item.href"
                        class="relative flex items-center rounded-lg px-3 py-2 text-sm font-medium transition-colors"
                        :class="
                            item.href === '/dashboard'
                                ? pathOf($page.url) === '/dashboard'
                                    ? 'bg-white/10 text-white'
                                    : 'text-white/70 hover:bg-white/5 hover:text-white'
                                : isChildActive(pathOf($page.url), item.href)
                                  ? 'bg-white/10 text-white'
                                  : 'text-white/70 hover:bg-white/5 hover:text-white'
                        "
                    >
                        <span class="truncate">{{ item.label }}</span>
                    </Link>
                </template>
                <Link
                    v-if="isPlatform"
                    href="/platform"
                    class="flex items-center rounded-lg px-3 py-2 font-medium transition-colors"
                    :class="
                        pathOf($page.url).startsWith('/platform')
                            ? 'bg-white/10 text-white'
                            : 'text-white/70 hover:bg-white/5 hover:text-white'
                    "
                >
                    Platform admin
                </Link>
            </nav>
            <div class="border-t border-white/10 p-4 text-xs">
                <p class="truncate text-sm text-white">{{ user?.name }}</p>
                <button
                    type="button"
                    class="mt-2 text-premium-gold hover:underline"
                    @click="logoutSubmit"
                >
                    Logout
                </button>
            </div>
        </aside>
        <div class="lg:pl-64">
            <main class="mx-auto max-w-7xl overflow-auto px-3 py-5 sm:px-6 sm:py-6">
                <div
                    v-if="$page.props.flash?.success"
                    class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
                >
                    {{ $page.props.flash.success }}
                </div>
                <div
                    v-if="$page.props.flash?.error"
                    class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
                >
                    {{ $page.props.flash.error }}
                </div>
                <slot />
            </main>
        </div>
    </div>
</template>
