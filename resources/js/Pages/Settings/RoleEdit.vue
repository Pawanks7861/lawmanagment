<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import FormPage from '@/Components/FormPage.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
const props = defineProps({ role: Object, permissionGroups: { type: Object, default: () => ({}) } });
const form = useForm({
  slug: props.role.slug || '',
  permissions: [...(props.role.permissions || [])],
});
const toggle = (name) => {
  if (form.permissions.includes(name)) form.permissions = form.permissions.filter((p) => p !== name);
  else form.permissions = [...form.permissions, name];
};
const submit = () => form.put(route('settings.roles.update', props.role.id));
const remove = () => {
  if (!props.role.is_deletable) return;
  if (!confirm('Delete this custom role?')) return;
  router.delete(route('settings.roles.destroy', props.role.id));
};
</script>
<template>
  <AppLayout>
    <Head :title="`Edit ${role.label}`" />
    <FormPage :title="role.label" :subtitle="role.is_system ? 'System role (permissions read-only)' : 'Custom chamber role'">
      <form class="space-y-5" @submit.prevent="submit">
        <div v-if="!role.is_system" class="space-y-1">
          <label class="text-sm font-medium">Slug</label>
          <input v-model="form.slug" required class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
        </div>
        <div v-else class="rounded-lg bg-page-bg px-3 py-2 text-sm text-muted">Key: {{ role.name }}</div>
        <div v-for="(perms, module) in permissionGroups" :key="module" class="space-y-2">
          <h3 class="text-sm font-semibold capitalize text-heading">{{ module }}</h3>
          <div class="flex flex-wrap gap-2">
            <label v-for="perm in perms" :key="perm.name" class="flex items-center gap-2 rounded-lg border border-border px-3 py-2 text-xs" :class="role.is_system ? 'opacity-70' : ''">
              <input type="checkbox" :checked="form.permissions.includes(perm.name)" :disabled="role.is_system" @change="toggle(perm.name)" />
              {{ perm.label }}
            </label>
          </div>
        </div>
        <div class="flex flex-wrap gap-3">
          <button v-if="!role.is_system" type="submit" class="rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white" :disabled="form.processing">Save</button>
          <button v-if="role.is_deletable" type="button" class="rounded-lg border border-red-300 px-4 py-2 text-sm text-red-700" @click="remove">Delete role</button>
          <Link :href="route('settings.roles')" class="rounded-lg border border-border px-4 py-2 text-sm">Back</Link>
        </div>
      </form>
    </FormPage>
  </AppLayout>
</template>
