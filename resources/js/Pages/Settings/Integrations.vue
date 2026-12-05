<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({
    catalog: { type: Array, default: () => [] },
    integrations: { type: Array, default: () => [] },
    canManage: { type: Boolean, default: false },
});

const busy = ref(null);

function configure(provider) {
    if (busy.value) return;
    busy.value = `configure:${provider}`;
    router.post(
        route('settings.integrations.store'),
        { provider },
        {
            preserveScroll: true,
            onFinish: () => {
                busy.value = null;
            },
        },
    );
}

function testConnection(id) {
    if (busy.value) return;
    busy.value = `test:${id}`;
    router.post(route('settings.integrations.test', id), {}, {
        preserveScroll: true,
        onFinish: () => {
            busy.value = null;
        },
    });
}

function enable(id) {
    if (busy.value) return;
    busy.value = `enable:${id}`;
    router.post(route('settings.integrations.enable', id), {}, {
        preserveScroll: true,
        onFinish: () => {
            busy.value = null;
        },
    });
}

function disable(id) {
    if (busy.value) return;
    busy.value = `disable:${id}`;
    router.post(route('settings.integrations.disable', id), {}, {
        preserveScroll: true,
        onFinish: () => {
            busy.value = null;
        },
    });
}

function statusClass(status) {
    const map = {
        connected: 'bg-emerald-100 text-emerald-800',
        not_configured: 'bg-amber-100 text-amber-800',
        error: 'bg-red-100 text-red-800',
        disabled: 'bg-slate-100 text-slate-700',
    };
    return map[status] || 'bg-slate-100 text-slate-700';
}
</script>

<template>
    <AppLayout>
        <Head title="Court Integrations" />
        <div class="space-y-6">
            <div>
                <h1 class="font-serif text-xl font-semibold text-heading sm:text-2xl">Court Integrations</h1>
                <p class="mt-1 text-sm text-muted">
                    Configure authorized court-data providers. Manual and file import remain available without live APIs.
                    Mock data is test-only.
                </p>
            </div>

            <section class="overflow-hidden rounded-xl border border-border bg-card shadow-sm">
                <div class="border-b border-border px-4 py-3">
                    <h2 class="font-serif text-lg text-heading">Available providers</h2>
                </div>
                <div class="space-y-3 p-4">
                    <div
                        v-for="provider in catalog"
                        :key="provider.key"
                        class="flex flex-wrap items-start justify-between gap-3 rounded-lg border border-border bg-page-bg/40 p-3"
                    >
                        <div class="max-w-xl space-y-1 text-sm">
                            <p class="font-medium text-heading">{{ provider.label }}</p>
                            <p class="text-xs text-muted">{{ provider.notes }}</p>
                            <p class="text-xs text-muted">
                                Type: {{ provider.type }}
                                <span v-if="provider.is_live_court"> · live-capable</span>
                                <span v-else> · not a live court feed</span>
                                <span v-if="provider.is_test_data"> · test data</span>
                                <span v-if="provider.pending_configuration"> · pending configuration</span>
                            </p>
                        </div>
                        <button
                            v-if="canManage"
                            type="button"
                            class="rounded-lg border border-border bg-white px-3 py-1.5 text-sm font-medium text-heading hover:bg-page-bg disabled:opacity-50"
                            :disabled="busy === `configure:${provider.key}`"
                            @click="configure(provider.key)"
                        >
                            Configure
                        </button>
                    </div>
                    <p v-if="!catalog.length" class="text-sm text-muted">No providers in catalog.</p>
                </div>
            </section>

            <section class="overflow-hidden rounded-xl border border-border bg-card shadow-sm">
                <div class="border-b border-border px-4 py-3">
                    <h2 class="font-serif text-lg text-heading">Configured connections</h2>
                </div>
                <div class="p-4">
                    <ul v-if="integrations.length" class="divide-y divide-border text-sm">
                        <li
                            v-for="row in integrations"
                            :key="row.id"
                            class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0"
                        >
                            <div>
                                <p class="font-medium text-heading">{{ row.name }}</p>
                                <p class="text-xs text-muted">
                                    {{ row.provider }} · {{ row.provider_type }}
                                    <span v-if="row.is_test_data"> · test data</span>
                                    <span v-if="row.is_live_court"> · live-capable</span>
                                </p>
                                <p v-if="row.last_error" class="mt-1 text-xs text-red-700">{{ row.last_error }}</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium capitalize"
                                    :class="statusClass(row.status)"
                                >
                                    {{ String(row.status || '').replaceAll('_', ' ') }}
                                </span>
                                <template v-if="canManage">
                                    <button
                                        type="button"
                                        class="rounded-lg bg-antique-gold px-3 py-1.5 text-sm font-medium text-white hover:bg-hover-gold disabled:opacity-50"
                                        :disabled="busy === `test:${row.id}`"
                                        @click="testConnection(row.id)"
                                    >
                                        Test Connection
                                    </button>
                                    <button
                                        v-if="row.status === 'disabled'"
                                        type="button"
                                        class="rounded-lg border border-border bg-white px-3 py-1.5 text-sm font-medium text-heading hover:bg-page-bg disabled:opacity-50"
                                        :disabled="busy === `enable:${row.id}`"
                                        @click="enable(row.id)"
                                    >
                                        Enable
                                    </button>
                                    <button
                                        v-else
                                        type="button"
                                        class="rounded-lg border border-border bg-white px-3 py-1.5 text-sm font-medium text-heading hover:bg-page-bg disabled:opacity-50"
                                        :disabled="busy === `disable:${row.id}`"
                                        @click="disable(row.id)"
                                    >
                                        Disable
                                    </button>
                                </template>
                            </div>
                        </li>
                    </ul>
                    <div v-else class="rounded-lg border border-dashed border-border bg-page-bg/30 px-4 py-8 text-center">
                        <p class="font-medium text-heading">No providers configured</p>
                        <p class="mt-1 text-sm text-muted">
                            Add Manual, File import, or Mock for local workflows. Authorized external providers need
                            credentials and an allowlisted host.
                        </p>
                    </div>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
