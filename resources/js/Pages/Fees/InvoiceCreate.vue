<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import FormPage from '@/Components/FormPage.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
const props = defineProps({ matters: Array, clients: Array });
const form = useForm({
  client_id: props.clients?.[0]?.id || '',
  matter_id: '',
  invoice_date: new Date().toISOString().slice(0, 10),
  due_date: '',
  notes: '',
  items: [{ description: 'Professional fees', quantity: 1, unit_price: 0 }],
});
const addItem = () => form.items.push({ description: '', quantity: 1, unit_price: 0 });
const removeItem = (i) => { if (form.items.length > 1) form.items.splice(i, 1); };
const submit = () => form.post(route('fees.invoices.store'));
</script>
<template>
  <AppLayout>
    <Head title="New invoice" />
    <FormPage title="New invoice" subtitle="Draft chamber fee invoice">
      <form class="space-y-4" @submit.prevent="submit">
        <div class="grid gap-4 sm:grid-cols-2">
          <div class="space-y-1"><label class="text-sm font-medium">Client</label><select v-model="form.client_id" class="w-full rounded-lg border border-border px-3 py-2 text-sm"><option value="">None</option><option v-for="c in clients" :key="c.id" :value="c.id">{{ c.name }}</option></select></div>
          <div class="space-y-1"><label class="text-sm font-medium">Matter</label><select v-model="form.matter_id" class="w-full rounded-lg border border-border px-3 py-2 text-sm"><option value="">None</option><option v-for="m in matters" :key="m.id" :value="m.id">{{ m.title }}</option></select></div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
          <div class="space-y-1"><label class="text-sm font-medium">Invoice date</label><input v-model="form.invoice_date" type="date" class="w-full rounded-lg border border-border px-3 py-2 text-sm" /></div>
          <div class="space-y-1"><label class="text-sm font-medium">Due date</label><input v-model="form.due_date" type="date" class="w-full rounded-lg border border-border px-3 py-2 text-sm" /></div>
        </div>
        <div>
          <div class="mb-2 flex items-center justify-between"><h3 class="text-sm font-semibold">Line items</h3><button type="button" class="text-xs text-antique-gold" @click="addItem">Add line</button></div>
          <div v-for="(item, i) in form.items" :key="i" class="mb-2 grid gap-2 sm:grid-cols-12">
            <input v-model="item.description" placeholder="Description" required class="sm:col-span-6 rounded-lg border border-border px-3 py-2 text-sm" />
            <input v-model="item.quantity" type="number" min="0" step="0.01" class="sm:col-span-2 rounded-lg border border-border px-3 py-2 text-sm" />
            <input v-model="item.unit_price" type="number" min="0" step="0.01" required class="sm:col-span-3 rounded-lg border border-border px-3 py-2 text-sm" />
            <button type="button" class="sm:col-span-1 text-xs text-red-600" @click="removeItem(i)">×</button>
          </div>
          <p v-if="form.errors.items" class="text-xs text-red-600">{{ form.errors.items }}</p>
        </div>
        <div class="space-y-1"><label class="text-sm font-medium">Notes</label><textarea v-model="form.notes" rows="2" class="w-full rounded-lg border border-border px-3 py-2 text-sm" /></div>
        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:gap-3">
          <button type="submit" class="rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white" :disabled="form.processing">Create invoice</button>
          <Link href="/fees/invoices" class="rounded-lg border border-border px-4 py-2 text-sm">Cancel</Link>
        </div>
      </form>
    </FormPage>
  </AppLayout>
</template>
