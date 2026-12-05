<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import FormPage from '@/Components/FormPage.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
const props = defineProps({ permissionGroups: { type: Object, default: () => ({}) } });
const form = useForm({ slug: '', permissions: [] });
const toggle = (name) => {
  if (form.permissions.includes(name)) form.permissions = form.permissions.filter((p) => p !== name);
  else form.permissions = [...form.permissions, name];
};
const submit = () => form.post(route('settings.roles.store'));
</script>
<template>
  <AppLayout>
    <Head title="Create role" />
    <FormPage title="Create custom role" subtitle="Permissions apply only inside this chamber">
      <form class="space-y-5" @submit.prevent="submit">
        <div class="space-y-1">
          <label class="text-sm font-medium">Slug</label>
          <input v-model="form.slug" required placeholder="billing-readonly" class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
          <p class="text-xs text-muted">Letters, numbers, dashes. Stored as chamber-scoped role.</p>
          <p v-if="form.errors.slug" class="text-xs text-red-600">{{ form.errors.slug }}</p>
        </div>
        <div v-for="(perms, module) in permissionGroups" :key="module" class="space-y-2">
          <h3 class="text-sm font-semibold capitalize text-heading">{{ module }}</h3>
          <div class="flex flex-wrap gap-2">
            <label v-for="perm in perms" :key="perm.name" class="flex items-center gap-2 rounded-lg border border-border px-3 py-2 text-xs">
              <input type="checkbox" :checked="form.permissions.includes(perm.name)" @change="toggle(perm.name)" />
              {{ perm.label }}
            </label>
          </div>
        </div>
        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:gap-3">
          <button type="submit" class="rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white" :disabled="form.processing">Create role</button>
          <Link :href="route('settings.roles')" class="rounded-lg border border-border px-4 py-2 text-sm">Cancel</Link>
        </div>
      </form>
    </FormPage>
  </AppLayout>
</template>
