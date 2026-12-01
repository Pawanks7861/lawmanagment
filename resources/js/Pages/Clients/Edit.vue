<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import FormPage from '@/Components/FormPage.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({ client: { type: Object, required: true } });
const form = useForm({
  client_type: props.client.client_type || 'individual',
  name: props.client.name || '',
  contact_person: props.client.contact_person || '',
  mobile: props.client.mobile || '',
  email: props.client.email || '',
  city: props.client.city || '',
  state: props.client.state || '',
  notes: props.client.notes || '',
});
const submit = () => form.put(route('clients.update', props.client.id));
</script>
<template>
  <AppLayout>
    <Head title="Edit client" />
    <FormPage title="Edit client" :subtitle="client.client_number || ''">
      <form class="space-y-4" @submit.prevent="submit">
        <div class="space-y-1">
          <label class="text-sm font-medium">Type</label>
          <select v-model="form.client_type" class="w-full rounded-lg border border-border px-3 py-2 text-sm">
            <option value="individual">Individual</option>
            <option value="company">Company</option>
            <option value="organization">Organization</option>
            <option value="other">Other</option>
          </select>
        </div>
        <div class="space-y-1">
          <label class="text-sm font-medium">Name</label>
          <input v-model="form.name" required class="w-full rounded-lg border border-border px-3 py-2 text-sm" />
          <p v-if="form.errors.name" class="text-xs text-red-600">{{ form.errors.name }}</p>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
          <div class="space-y-1"><label class="text-sm font-medium">Mobile</label><input v-model="form.mobile" class="w-full rounded-lg border border-border px-3 py-2 text-sm" /></div>
          <div class="space-y-1"><label class="text-sm font-medium">Email</label><input v-model="form.email" type="email" class="w-full rounded-lg border border-border px-3 py-2 text-sm" /></div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
          <div class="space-y-1"><label class="text-sm font-medium">City</label><input v-model="form.city" class="w-full rounded-lg border border-border px-3 py-2 text-sm" /></div>
          <div class="space-y-1"><label class="text-sm font-medium">State</label><input v-model="form.state" class="w-full rounded-lg border border-border px-3 py-2 text-sm" /></div>
        </div>
        <div class="space-y-1"><label class="text-sm font-medium">Notes</label><textarea v-model="form.notes" rows="3" class="w-full rounded-lg border border-border px-3 py-2 text-sm" /></div>
        <div class="flex gap-3">
          <button type="submit" class="rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white disabled:opacity-60" :disabled="form.processing">Save changes</button>
          <Link :href="route('clients.show', client.id)" class="rounded-lg border border-border px-4 py-2 text-sm">Cancel</Link>
        </div>
      </form>
    </FormPage>
  </AppLayout>
</template>
