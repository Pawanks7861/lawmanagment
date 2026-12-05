<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    chamber: { type: Object, default: null },
    user: { type: Object, required: true },
    canManageChamber: { type: Boolean, default: false },
});

const flash = computed(() => usePage().props.flash?.success || '');

const chamberForm = useForm({
    name: props.chamber?.name || '',
    slug: props.chamber?.slug || '',
    email: props.chamber?.email || '',
    phone: props.chamber?.phone || '',
    address: props.chamber?.address || '',
    city: props.chamber?.city || '',
    state: props.chamber?.state || '',
    pin_code: props.chamber?.pin_code || '',
    country: props.chamber?.country || 'India',
    bar_registration: props.chamber?.bar_registration || '',
});

const profileForm = useForm({
    name: props.user.name || '',
    email: props.user.email || '',
    phone: props.user.phone || '',
    designation: props.user.designation || '',
});

const saveChamber = () => chamberForm.put(route('settings.chamber.update'));
const saveProfile = () => profileForm.put(route('settings.profile.update'));
</script>

<template>
    <AppLayout>
        <Head title="Settings" />
        <div class="mx-auto max-w-2xl space-y-6">
            <div>
                <h1 class="font-serif text-xl font-semibold text-heading sm:text-2xl">Settings</h1>
                <p class="mt-1 text-sm text-muted">Chamber and account overview</p>
                <p v-if="flash" class="mt-2 text-sm text-antique-gold">{{ flash }}</p>
            </div>

            <form
                v-if="chamber && canManageChamber"
                class="space-y-4 rounded-xl border border-border bg-card p-4 shadow-sm sm:p-5"
                @submit.prevent="saveChamber"
            >
                <div>
                    <h2 class="text-sm font-semibold text-heading">Chamber details</h2>
                    <p class="mt-1 text-xs text-muted">Update chamber name, contact, and basic address details.</p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1 sm:col-span-2">
                        <label class="text-sm font-medium">Chamber name</label>
                        <input v-model="chamberForm.name" required class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                        <p v-if="chamberForm.errors.name" class="text-xs text-red-600">{{ chamberForm.errors.name }}</p>
                    </div>
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Slug</label>
                        <input v-model="chamberForm.slug" required class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                        <p v-if="chamberForm.errors.slug" class="text-xs text-red-600">{{ chamberForm.errors.slug }}</p>
                    </div>
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Bar registration</label>
                        <input v-model="chamberForm.bar_registration" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    </div>
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Chamber email</label>
                        <input v-model="chamberForm.email" type="email" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                        <p v-if="chamberForm.errors.email" class="text-xs text-red-600">{{ chamberForm.errors.email }}</p>
                    </div>
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Chamber phone</label>
                        <input v-model="chamberForm.phone" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    </div>
                    <div class="space-y-1 sm:col-span-2">
                        <label class="text-sm font-medium">Address</label>
                        <textarea v-model="chamberForm.address" rows="2" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    </div>
                    <div class="space-y-1">
                        <label class="text-sm font-medium">City</label>
                        <input v-model="chamberForm.city" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    </div>
                    <div class="space-y-1">
                        <label class="text-sm font-medium">State</label>
                        <input v-model="chamberForm.state" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    </div>
                    <div class="space-y-1">
                        <label class="text-sm font-medium">PIN code</label>
                        <input v-model="chamberForm.pin_code" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    </div>
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Country</label>
                        <input v-model="chamberForm.country" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    </div>
                </div>

                <button
                    type="submit"
                    class="rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white disabled:opacity-60"
                    :disabled="chamberForm.processing"
                >
                    Save chamber
                </button>
            </form>

            <div
                v-else-if="chamber"
                class="rounded-xl border border-border bg-card p-5 text-sm shadow-sm space-y-2"
            >
                <p><span class="text-muted">Chamber:</span> {{ chamber.name }}</p>
                <p><span class="text-muted">Slug:</span> {{ chamber.slug }}</p>
                <p class="text-xs text-muted">Only chamber owners can edit chamber details.</p>
            </div>

            <form class="space-y-4 rounded-xl border border-border bg-card p-4 shadow-sm sm:p-5" @submit.prevent="saveProfile">
                <div>
                    <h2 class="text-sm font-semibold text-heading">Your profile</h2>
                    <p class="mt-1 text-xs text-muted">Update your name, email, phone, and designation.</p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Name</label>
                        <input v-model="profileForm.name" required class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                        <p v-if="profileForm.errors.name" class="text-xs text-red-600">{{ profileForm.errors.name }}</p>
                    </div>
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Designation</label>
                        <input v-model="profileForm.designation" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    </div>
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Email</label>
                        <input v-model="profileForm.email" type="email" required class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                        <p v-if="profileForm.errors.email" class="text-xs text-red-600">{{ profileForm.errors.email }}</p>
                    </div>
                    <div class="space-y-1">
                        <label class="text-sm font-medium">Phone</label>
                        <input v-model="profileForm.phone" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
                    </div>
                </div>

                <button
                    type="submit"
                    class="rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white disabled:opacity-60"
                    :disabled="profileForm.processing"
                >
                    Save profile
                </button>
            </form>

            <div class="flex flex-wrap gap-3">
                <Link :href="route('settings.courts')" class="rounded-lg border border-border px-4 py-2 text-sm">Courts</Link>
                <Link :href="route('settings.roles')" class="rounded-lg border border-border px-4 py-2 text-sm">Roles</Link>
            </div>
        </div>
    </AppLayout>
</template>
