<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { useForm } from '@inertiajs/vue3';

defineOptions({ layout: GuestLayout });

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit() {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <div>
        <h1 class="mb-1 text-center font-serif text-xl font-semibold text-heading">
            Sign in to your chamber
        </h1>
        <form class="mt-6 space-y-4" @submit.prevent="submit">
            <div class="space-y-2">
                <label for="email" class="block text-sm font-medium text-heading">Email</label>
                <input
                    id="email"
                    v-model="form.email"
                    type="email"
                    autocomplete="email"
                    class="w-full rounded-md border border-border bg-white px-3 py-2 text-sm text-heading shadow-sm focus:border-antique-gold focus:outline-none focus:ring-1 focus:ring-antique-gold"
                    required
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
                    class="w-full rounded-md border border-border bg-white px-3 py-2 text-sm text-heading shadow-sm focus:border-antique-gold focus:outline-none focus:ring-1 focus:ring-antique-gold"
                    required
                />
                <p v-if="form.errors.password" class="text-xs text-red-600">{{ form.errors.password }}</p>
            </div>
            <button
                type="submit"
                class="w-full rounded-md bg-antique-gold px-4 py-2.5 text-sm font-medium text-white hover:bg-hover-gold disabled:opacity-60"
                :disabled="form.processing"
            >
                {{ form.processing ? 'Signing in…' : 'Sign in' }}
            </button>
        </form>
    </div>
</template>
