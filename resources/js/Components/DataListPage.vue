<script setup>
defineProps({
    title: { type: String, required: true },
    subtitle: { type: String, default: '' },
    empty: { type: String, default: 'No records yet.' },
    rows: { type: Array, default: () => [] },
    columns: { type: Array, required: true },
});
</script>

<template>
    <div class="space-y-4">
        <div>
            <h1 class="font-serif text-2xl font-semibold text-heading">{{ title }}</h1>
            <p v-if="subtitle" class="mt-1 text-sm text-muted">{{ subtitle }}</p>
        </div>

        <div class="overflow-hidden rounded-xl border border-border bg-card shadow-sm">
            <div v-if="!rows.length" class="p-6 text-sm text-muted">{{ empty }}</div>
            <div v-else class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="border-b border-border bg-page-bg/80 text-xs uppercase tracking-wide text-muted">
                        <tr>
                            <th v-for="col in columns" :key="col.key" class="px-4 py-3 font-medium">
                                {{ col.label }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr v-for="(row, idx) in rows" :key="row.id ?? idx" class="hover:bg-page-bg/50">
                            <td v-for="col in columns" :key="col.key" class="px-4 py-3 text-heading">
                                <slot :name="col.key" :row="row">
                                    {{ col.format ? col.format(row) : row[col.key] ?? '—' }}
                                </slot>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
