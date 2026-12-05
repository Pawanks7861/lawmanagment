<script setup>
import { Link, router } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    title: { type: String, required: true },
    subtitle: { type: String, default: '' },
    empty: { type: String, default: 'No records yet.' },
    rows: { type: Array, default: () => [] },
    columns: { type: Array, required: true },
    createHref: { type: String, default: '' },
    createLabel: { type: String, default: 'Add' },
    destroyRoute: { type: String, default: '' },
    showRoute: { type: String, default: '' },
    editRoute: { type: String, default: '' },
});

const hasActions = computed(() => Boolean(props.destroyRoute || props.showRoute || props.editRoute));

const cellValue = (col, row) => (col.format ? col.format(row) : (row[col.key] ?? '—'));

const destroyRow = (row) => {
    if (!props.destroyRoute || !row?.id) return;
    if (row.is_deletable === false || row.is_owner === true) {
        alert(row.is_owner ? 'Chamber owner cannot be removed.' : 'This record cannot be deleted.');
        return;
    }
    if (!confirm('Delete this record?')) return;
    router.delete(route(props.destroyRoute, row.id));
};
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-start sm:justify-between">
            <div class="min-w-0">
                <h1 class="font-serif text-xl font-semibold text-heading sm:text-2xl">{{ title }}</h1>
                <p v-if="subtitle" class="mt-1 text-sm text-muted">{{ subtitle }}</p>
            </div>
            <Link
                v-if="createHref"
                :href="createHref"
                class="inline-flex w-full items-center justify-center rounded-lg bg-antique-gold px-4 py-2.5 text-sm font-semibold text-white hover:opacity-90 sm:w-auto"
            >
                {{ createLabel }}
            </Link>
        </div>

        <div class="overflow-hidden rounded-xl border border-border bg-card shadow-sm">
            <div v-if="!rows.length" class="p-6 text-sm text-muted">{{ empty }}</div>

            <!-- Mobile cards -->
            <div v-else class="space-y-3 p-3 md:hidden">
                <article
                    v-for="(row, idx) in rows"
                    :key="row.id ?? idx"
                    class="rounded-lg border border-border bg-page-bg/40 p-3"
                >
                    <dl class="space-y-2">
                        <div
                            v-for="col in columns"
                            :key="col.key"
                            class="flex items-start justify-between gap-3 text-sm"
                        >
                            <dt class="shrink-0 text-xs font-medium uppercase tracking-wide text-muted">
                                {{ col.label }}
                            </dt>
                            <dd class="min-w-0 text-right text-heading">
                                <slot :name="col.key" :row="row">
                                    {{ cellValue(col, row) }}
                                </slot>
                            </dd>
                        </div>
                    </dl>
                    <div v-if="hasActions" class="mt-3 flex flex-wrap gap-3 border-t border-border pt-3">
                        <Link
                            v-if="showRoute && row.id"
                            :href="route(showRoute, row.id)"
                            class="text-xs font-medium text-heading underline"
                        >
                            View
                        </Link>
                        <Link
                            v-if="editRoute && row.id"
                            :href="route(editRoute, row.id)"
                            class="text-xs font-medium text-antique-gold underline"
                        >
                            Edit
                        </Link>
                        <button
                            v-if="destroyRoute"
                            type="button"
                            class="text-xs font-medium text-red-600 hover:underline"
                            @click="destroyRow(row)"
                        >
                            Delete
                        </button>
                    </div>
                </article>
            </div>

            <!-- Desktop table -->
            <div v-if="rows.length" class="hidden overflow-x-auto md:block">
                <table class="min-w-full text-left text-sm">
                    <thead class="border-b border-border bg-page-bg/80 text-xs uppercase tracking-wide text-muted">
                        <tr>
                            <th v-for="col in columns" :key="col.key" class="whitespace-nowrap px-4 py-3 font-medium">
                                {{ col.label }}
                            </th>
                            <th v-if="hasActions" class="px-4 py-3 font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr v-for="(row, idx) in rows" :key="row.id ?? idx" class="hover:bg-page-bg/50">
                            <td v-for="col in columns" :key="col.key" class="px-4 py-3 text-heading">
                                <slot :name="col.key" :row="row">
                                    {{ cellValue(col, row) }}
                                </slot>
                            </td>
                            <td v-if="hasActions" class="space-x-3 whitespace-nowrap px-4 py-3">
                                <Link
                                    v-if="showRoute && row.id"
                                    :href="route(showRoute, row.id)"
                                    class="text-xs font-medium text-heading underline"
                                >
                                    View
                                </Link>
                                <Link
                                    v-if="editRoute && row.id"
                                    :href="route(editRoute, row.id)"
                                    class="text-xs font-medium text-antique-gold underline"
                                >
                                    Edit
                                </Link>
                                <button
                                    v-if="destroyRoute"
                                    type="button"
                                    class="text-xs font-medium text-red-600 hover:underline"
                                    @click="destroyRow(row)"
                                >
                                    Delete
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
