<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import FormPage from '@/Components/FormPage.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
const props = defineProps({ assignableRoles: { type: Array, default: () => [] } });
const form = useForm({
  name: '',
  email: '',
  designation: '',
  roles: props.assignableRoles.find((r) => r.name === 'advocate') ? ['advocate'] : (props.assignableRoles[0] ? [props.assignableRoles[0].name] : []),
  password: '',
});
const toggleRole = (name) => {
  if (form.roles.includes(name)) form.roles = form.roles.filter((r) => r !== name);
  else form.roles = [...form.roles, name];
};
const submit = () => form.post(route('team.store'));
</script>
<template>
  <AppLayout>
    <Head title="Add team member" />
    <FormPage title="Add team member" subtitle="Invite staff to this chamber">
      <form class="space-y-4" @submit.prevent="submit">
        <div class="space-y-1"><label class="text-sm font-medium">Name</label><input v-model="form.name" required class="w-full rounded-lg border border-border px-3 py-2 text-sm" /><p v-if="form.errors.name" class="text-xs text-red-600">{{ form.errors.name }}</p></div>
        <div class="space-y-1"><label class="text-sm font-medium">Email</label><input v-model="form.email" type="email" required class="w-full rounded-lg border border-border px-3 py-2 text-sm" /><p v-if="form.errors.email" class="text-xs text-red-600">{{ form.errors.email }}</p></div>
        <div class="space-y-1"><label class="text-sm font-medium">Designation</label><input v-model="form.designation" class="w-full rounded-lg border border-border px-3 py-2 text-sm" /></div>
        <div class="space-y-1"><label class="text-sm font-medium">Temporary password (optional)</label><input v-model="form.password" type="text" class="w-full rounded-lg border border-border px-3 py-2 text-sm" /><p class="text-xs text-muted">Leave blank to auto-generate.</p></div>
        <div>
          <p class="mb-2 text-sm font-medium">Roles</p>
          <div class="flex flex-wrap gap-2">
            <label v-for="role in assignableRoles" :key="role.name" class="flex items-center gap-2 rounded-lg border border-border px-3 py-2 text-sm">
              <input type="checkbox" :checked="form.roles.includes(role.name)" @change="toggleRole(role.name)" />
              {{ role.label }}
            </label>
          </div>
          <p v-if="form.errors.roles" class="mt-1 text-xs text-red-600">{{ form.errors.roles }}</p>
        </div>
        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:gap-3">
          <button type="submit" class="rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white" :disabled="form.processing">Add member</button>
          <Link :href="route('team.index')" class="rounded-lg border border-border px-4 py-2 text-sm">Cancel</Link>
        </div>
      </form>
    </FormPage>
  </AppLayout>
</template>
