<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import FormPage from '@/Components/FormPage.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
const props = defineProps({ member: Object, assignableRoles: { type: Array, default: () => [] } });
const form = useForm({
  name: props.member.name || '',
  designation: props.member.designation || '',
  status: props.member.status || 'active',
  roles: [...(props.member.roles || [])],
});
const toggleRole = (name) => {
  if (form.roles.includes(name)) form.roles = form.roles.filter((r) => r !== name);
  else form.roles = [...form.roles, name];
};
const submit = () => form.put(route('team.update', props.member.id));
</script>
<template>
  <AppLayout>
    <Head title="Edit team member" />
    <FormPage :title="`Edit ${member.name || 'member'}`" :subtitle="member.email || ''">
      <form class="space-y-4" @submit.prevent="submit">
        <div class="space-y-1"><label class="text-sm font-medium">Name</label><input v-model="form.name" required class="w-full rounded-lg border border-border px-3 py-2 text-sm" /></div>
        <div class="space-y-1"><label class="text-sm font-medium">Designation</label><input v-model="form.designation" class="w-full rounded-lg border border-border px-3 py-2 text-sm" /></div>
        <div class="space-y-1">
          <label class="text-sm font-medium">Status</label>
          <select v-model="form.status" class="w-full rounded-lg border border-border px-3 py-2 text-sm" :disabled="member.is_owner">
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
            <option value="pending">Pending</option>
          </select>
        </div>
        <div>
          <p class="mb-2 text-sm font-medium">Roles</p>
          <div class="flex flex-wrap gap-2">
            <label v-for="role in assignableRoles" :key="role.name" class="flex items-center gap-2 rounded-lg border border-border px-3 py-2 text-sm">
              <input type="checkbox" :checked="form.roles.includes(role.name)" @change="toggleRole(role.name)" />
              {{ role.label }}
            </label>
          </div>
        </div>
        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:gap-3">
          <button type="submit" class="rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white" :disabled="form.processing">Save</button>
          <Link :href="route('team.index')" class="rounded-lg border border-border px-4 py-2 text-sm">Cancel</Link>
        </div>
      </form>
    </FormPage>
  </AppLayout>
</template>
