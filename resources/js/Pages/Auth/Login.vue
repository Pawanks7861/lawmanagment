<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const frontendUrl = computed(() => page.props.app?.frontend_url ?? '');
const appUrl = computed(() => page.props.app?.url ?? '');
const spaPrimary = computed(
    () => frontendUrl.value && frontendUrl.value !== appUrl.value,
);

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Sign in" />

        <h2 class="font-serif text-xl font-semibold text-heading">Sign in to your chamber</h2>

        <div
            v-if="spaPrimary"
            class="mt-4 rounded-lg border border-antique-gold/40 bg-antique-gold/10 p-4 text-sm text-heading"
        >
            <p class="font-medium">Full Advocate Suite UI</p>
            <p class="mt-1 text-muted">
                Clients, matters, hearings, court diary, AI, fees, team, and settings live in the main app.
            </p>
            <a
                :href="`${frontendUrl}/login`"
                class="mt-3 inline-flex rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white hover:opacity-90"
            >
                Open full app login
            </a>
        </div>

        <form class="mt-6 space-y-4" @submit.prevent="submit">
            <p v-if="spaPrimary" class="text-xs text-muted">
                Or use this lightweight admin shell:
            </p>
            <div class="space-y-2">
                <label for="email" class="block text-sm font-medium text-heading">Email</label>
                <input
                    id="email"
                    v-model="form.email"
                    type="email"
                    autocomplete="email"
                    required
                    autofocus
                    class="w-full rounded-lg border border-border bg-white px-3 py-2 text-sm outline-none ring-antique-gold focus:ring-2"
                    placeholder="you@example.com"
                />
                <p v-if="form.errors.email" class="text-xs text-red-600">{{ form.errors.email }}</p>
            </div>

            <div class="space-y-2">
                <label for="password" class="block text-sm font-medium text-heading">Password</label>
                <input
                    id="password"
                    v-model="form.password"
                    type="password"
                    autocomplete="current-password"
                    required
                    class="w-full rounded-lg border border-border bg-white px-3 py-2 text-sm outline-none ring-antique-gold focus:ring-2"
                />
                <p v-if="form.errors.password" class="text-xs text-red-600">{{ form.errors.password }}</p>
            </div>

            <label class="flex items-center gap-2 text-sm text-muted">
                <input v-model="form.remember" type="checkbox" class="rounded border-border" />
                Remember me
            </label>

            <button
                type="submit"
                class="w-full rounded-lg bg-antique-gold px-4 py-2.5 text-sm font-semibold text-white hover:opacity-90 disabled:opacity-60"
                :disabled="form.processing"
            >
                {{ form.processing ? 'Signing in…' : 'Sign in (lightweight)' }}
            </button>
        </form>
    </GuestLayout>
</template>
