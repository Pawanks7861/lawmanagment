<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';

const page = usePage();
const user = computed(() => page.props.auth?.user);
const logout = useForm({});
const mobileOpen = ref(false);

const nav = [
    { href: '/portal/dashboard', label: 'Dashboard' },
    { href: '/portal/matters', label: 'My Matters' },
    { href: '/portal/hearings', label: 'Hearings' },
    { href: '/portal/documents', label: 'Documents' },
    { href: '/portal/messages', label: 'Messages' },
    { href: '/portal/invoices', label: 'Invoices' },
    { href: '/portal/profile', label: 'Profile' },
];

const bottomNav = [
    { href: '/portal/dashboard', label: 'Home' },
    { href: '/portal/matters', label: 'Matters' },
    { href: '/portal/hearings', label: 'Hearings' },
    { href: '/portal/documents', label: 'Docs' },
    { href: '/portal/profile', label: 'Profile' },
];

function logoutSubmit() {
    logout.post(route('logout'));
}

function pathOf(url) {
    return (url || '').split('?')[0];
}

function active(href, url) {
    const path = pathOf(url);
    return path === href || path.startsWith(`${href}/`);
}

function openMobile() {
    mobileOpen.value = true;
}

function closeMobile() {
    mobileOpen.value = false;
}

watch(
    () => page.url,
    () => {
        mobileOpen.value = false;
    },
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
                @click="openMobile"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M4 6h16M4 12h16M4 18h16" stroke-linecap="round" />
                </svg>
            </button>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold text-heading">Advocate Suite</p>
                <p class="truncate text-[11px] text-muted">Client portal</p>
            </div>
        </header>

        <button
            v-show="mobileOpen"
            type="button"
            class="shell-backdrop shell-mobile-only"
            aria-label="Close menu"
            @click="closeMobile"
        />

        <aside class="shell-sidebar bg-sidebar text-white" :class="{ 'is-open': mobileOpen }">
            <div class="flex h-14 shrink-0 items-center gap-2 border-b border-white/10 px-4">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-antique-gold/20 ring-1 ring-antique-gold/40">
                    <span class="text-sm text-premium-gold">⚖</span>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-[13px] font-bold text-white">Advocate Suite</p>
                    <p class="truncate text-[10px] text-white/55">Client portal</p>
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
                <Link
                    v-for="item in nav"
                    :key="item.href"
                    :href="item.href"
                    class="flex items-center rounded-lg px-3 py-2.5 font-medium transition-colors"
                    :class="
                        active(item.href, $page.url)
                            ? 'bg-white/10 text-white'
                            : 'text-white/70 hover:bg-white/5 hover:text-white'
                    "
                    @click="closeMobile"
                >
                    {{ item.label }}
                </Link>
            </nav>
            <div class="shrink-0 border-t border-white/10 p-4 text-xs">
                <p class="truncate text-sm text-white">{{ user?.name }}</p>
                <button type="button" class="mt-2 text-premium-gold hover:underline" @click="logoutSubmit">
                    Logout
                </button>
            </div>
        </aside>

        <div class="shell-main">
            <main class="mx-auto max-w-7xl px-3 py-4 pb-24 sm:px-6 sm:py-6 lg:pb-6">
                <slot />
            </main>
        </div>

        <nav
            aria-label="Portal quick navigation"
            class="shell-mobile-only fixed inset-x-0 bottom-0 z-30 border-t border-border bg-card/95 backdrop-blur"
            style="padding-bottom: env(safe-area-inset-bottom)"
        >
            <ul class="mx-auto flex max-w-lg items-stretch justify-between px-1">
                <li v-for="item in bottomNav" :key="item.href" class="flex-1">
                    <Link
                        :href="item.href"
                        class="flex flex-col items-center gap-0.5 px-1 py-2.5 text-[10px] font-medium"
                        :class="
                            active(item.href, $page.url)
                                ? 'text-antique-gold'
                                : 'text-muted hover:text-heading'
                        "
                    >
                        {{ item.label }}
                    </Link>
                </li>
            </ul>
        </nav>
    </div>
</template>
