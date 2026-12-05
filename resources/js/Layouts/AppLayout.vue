<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';

const page = usePage();
const user = computed(() => page.props.auth?.user);
const chamber = computed(() => page.props.auth?.current_chamber);
const logout = useForm({});
const expanded = ref({});
const mobileOpen = ref(false);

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

const bottomNav = [
    { href: '/my-legal-day', label: 'Today' },
    { href: '/matters', label: 'Cases' },
    { href: '/hearings/diary', label: 'Hearings' },
    { href: '/tasks', label: 'Tasks' },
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

function isBottomActive(href, url) {
    const path = pathOf(url);
    return path === href || path.startsWith(`${href}/`);
}

watch(
    () => page.url,
    (url) => {
        mobileOpen.value = false;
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

watch(mobileOpen, (open) => {
    if (typeof document === 'undefined') return;
    document.body.classList.toggle('overflow-hidden', open);
});

function onKeydown(e) {
    if (e.key === 'Escape') mobileOpen.value = false;
}

function onResize() {
    if (window.innerWidth >= 1024) mobileOpen.value = false;
}

onMounted(() => {
    window.addEventListener('keydown', onKeydown);
    window.addEventListener('resize', onResize);
});
onUnmounted(() => {
    window.removeEventListener('keydown', onKeydown);
    window.removeEventListener('resize', onResize);
    document.body.classList.remove('overflow-hidden');
});

function toggle(label) {
    expanded.value = { ...expanded.value, [label]: !expanded.value[label] };
}

function logoutSubmit() {
    logout.post(route('logout'));
}

function openMobile() {
    mobileOpen.value = true;
}

function closeMobile() {
    mobileOpen.value = false;
}
</script>

<template>
    <div class="min-h-screen bg-page-bg">
        <header
            class="shell-mobile-only sticky top-0 z-30 flex h-14 items-center gap-3 border-b border-border bg-card/95 px-3 backdrop-blur"
        >
            <button
                type="button"
                class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-border text-heading hover:bg-page-bg"
                aria-label="Open menu"
                :aria-expanded="mobileOpen"
                @click="openMobile"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M4 6h16M4 12h16M4 18h16" stroke-linecap="round" />
                </svg>
            </button>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold text-heading">
                    {{ chamber?.name || 'Advocate Suite' }}
                </p>
                <p class="truncate text-[11px] text-muted">Chamber workspace</p>
            </div>
            <Link
                href="/notifications"
                class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-border text-heading hover:bg-page-bg"
                aria-label="Notifications"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path
                        d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 1 0-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0a3 3 0 1 1-6 0"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    />
                </svg>
            </Link>
        </header>

        <button
            v-show="mobileOpen"
            type="button"
            class="shell-backdrop shell-mobile-only"
            aria-label="Close menu"
            @click="closeMobile"
        />

        <aside
            class="shell-sidebar bg-sidebar text-white"
            :class="{ 'is-open': mobileOpen }"
        >
            <div class="flex h-14 shrink-0 items-center gap-2 border-b border-white/10 px-4">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-antique-gold/20 ring-1 ring-antique-gold/40">
                    <span class="text-sm text-premium-gold">⚖</span>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-[13px] font-bold text-white">Advocate Suite</p>
                    <p class="truncate text-[10px] text-white/55">
                        {{ chamber?.name || 'Practice · Manage · Grow' }}
                    </p>
                </div>
                <button
                    type="button"
                    class="shell-mobile-only inline-flex h-9 w-9 items-center justify-center rounded-md text-white/80 hover:bg-white/10 hover:text-white"
                    aria-label="Close menu"
                    @click="closeMobile"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M6 6l12 12M18 6L6 18" stroke-linecap="round" />
                    </svg>
                </button>
            </div>

            <nav class="sidebar-scroll min-h-0 flex-1 space-y-0.5 overflow-y-auto p-2 text-sm">
                <template v-for="item in navItems" :key="item.label">
                    <div v-if="item.children">
                        <button
                            type="button"
                            class="relative flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-semibold transition-colors"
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
                                    class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition-colors"
                                    :class="
                                        isChildActive(pathOf($page.url), child.href)
                                            ? 'bg-white/10 text-white'
                                            : 'text-white/65 hover:bg-white/5 hover:text-white'
                                    "
                                    @click="closeMobile"
                                >
                                    <span class="truncate">{{ child.label }}</span>
                                </Link>
                            </li>
                        </ul>
                    </div>
                    <Link
                        v-else
                        :href="item.href"
                        class="relative flex items-center rounded-lg px-3 py-2.5 text-sm font-medium transition-colors"
                        :class="
                            item.href === '/dashboard'
                                ? pathOf($page.url) === '/dashboard'
                                    ? 'bg-white/10 text-white'
                                    : 'text-white/70 hover:bg-white/5 hover:text-white'
                                : isChildActive(pathOf($page.url), item.href)
                                  ? 'bg-white/10 text-white'
                                  : 'text-white/70 hover:bg-white/5 hover:text-white'
                        "
                        @click="closeMobile"
                    >
                        <span class="truncate">{{ item.label }}</span>
                    </Link>
                </template>
            </nav>

            <div class="shrink-0 border-t border-white/10 p-4 text-xs">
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

        <div class="shell-main">
            <main class="mx-auto max-w-7xl px-3 py-4 pb-24 sm:px-6 sm:py-6 lg:pb-6">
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

        <nav
            aria-label="Mobile quick navigation"
            class="shell-mobile-only fixed inset-x-0 bottom-0 z-30 border-t border-border bg-card/95 backdrop-blur"
            style="padding-bottom: env(safe-area-inset-bottom)"
        >
            <ul class="mx-auto flex max-w-lg items-stretch justify-between px-1">
                <li v-for="item in bottomNav" :key="item.href" class="flex-1">
                    <Link
                        :href="item.href"
                        class="flex flex-col items-center gap-0.5 px-1 py-2.5 text-[10px] font-medium"
                        :class="
                            isBottomActive(item.href, $page.url)
                                ? 'text-antique-gold'
                                : 'text-muted hover:text-heading'
                        "
                    >
                        <span class="text-sm leading-none">
                            {{
                                item.href === '/my-legal-day'
                                    ? '☀'
                                    : item.href === '/matters'
                                      ? '⚖'
                                      : item.href === '/hearings/diary'
                                        ? '📅'
                                        : '✓'
                            }}
                        </span>
                        {{ item.label }}
                    </Link>
                </li>
                <li class="flex-1">
                    <button
                        type="button"
                        class="flex w-full flex-col items-center gap-0.5 px-1 py-2.5 text-[10px] font-medium text-muted hover:text-heading"
                        @click="openMobile"
                    >
                        <span class="text-sm leading-none">☰</span>
                        More
                    </button>
                </li>
            </ul>
        </nav>
    </div>
</template>
