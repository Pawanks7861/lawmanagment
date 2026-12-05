<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DataListPage from '@/Components/DataListPage.vue';
import { Head, router } from '@inertiajs/vue3';

const props = defineProps({
    date: { type: String, required: true },
    hearings: { type: Array, default: () => [] },
});

const columns = [
    {
        key: 'scheduled_at',
        label: 'Time',
        format: (row) =>
            row.scheduled_at ? new Date(row.scheduled_at).toLocaleTimeString('en-IN') : '—',
    },
    { key: 'matter', label: 'Matter', format: (row) => row.matter?.title ?? '—' },
    { key: 'hearing_type', label: 'Type' },
    { key: 'courtroom', label: 'Courtroom' },
    { key: 'status', label: 'Status' },
];

const onDateChange = (event) => {
    router.get(route('hearings.diary'), { date: event.target.value }, { preserveState: true });
};
</script>

<template>
    <AppLayout>
        <Head title="Court diary" />
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="w-full space-y-1 sm:w-auto">
                <label class="text-sm font-medium text-heading">Diary date</label>
                <input
                    type="date"
                    class="w-full rounded-lg border border-border px-3 py-2.5 text-sm sm:w-auto"
                    :value="date"
                    @change="onDateChange"
                />
            </div>
        </div>
        <DataListPage
            title="Daily court diary"
            :subtitle="`Listings for ${date}`"
            empty="No hearings on this date."
            :rows="hearings"
            :columns="columns"
            :create-href="route('hearings.create')"
            create-label="Schedule hearing"
        />
    </AppLayout>
</template>
