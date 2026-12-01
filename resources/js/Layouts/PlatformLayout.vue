<script setup>
import { computed } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';

const page = usePage();
const user = computed(() => page.props.auth?.user);
const logout = useForm({});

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
                    <p class="truncate text-[10px] text-white/55">Platform Admin</p>
                </div>
            </div>
            <nav class="flex-1 space-y-0.5 p-2 text-sm">
                <Link
                    href="/platform"
                    class="flex items-center rounded-lg px-3 py-2 font-medium transition-colors"
                    :class="
                        $page.url === '/platform' || $page.url === '/platform/'
                            ? 'bg-white/10 text-white'
                            : 'text-white/70 hover:bg-white/5 hover:text-white'
                    "
                >
                    Dashboard
                </Link>
                <Link
                    href="/platform/chambers"
                    class="flex items-center rounded-lg px-3 py-2 font-medium transition-colors"
                    :class="
                        $page.url.startsWith('/platform/chambers')
                            ? 'bg-white/10 text-white'
                            : 'text-white/70 hover:bg-white/5 hover:text-white'
                    "
                >
                    Chambers
                </Link>
                <Link
                    href="/dashboard"
                    class="flex items-center rounded-lg px-3 py-2 font-medium text-white/70 transition-colors hover:bg-white/5 hover:text-white"
                >
                    Open chamber
                </Link>
            </nav>
            <div class="border-t border-white/10 p-4 text-xs">
                <p class="truncate text-sm text-white">{{ user?.name }}</p>
                <button type="button" class="mt-2 text-premium-gold hover:underline" @click="logoutSubmit">
                    Logout
                </button>
            </div>
        </aside>
        <div class="lg:pl-64">
            <main class="mx-auto max-w-7xl overflow-auto px-3 py-5 sm:px-6 sm:py-6">
                <slot />
            </main>
        </div>
    </div>
</template>
