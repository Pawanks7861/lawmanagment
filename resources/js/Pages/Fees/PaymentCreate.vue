<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import FormPage from '@/Components/FormPage.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
const props = defineProps({ clients: Array });
const form = useForm({ client_id: props.clients?.[0]?.id || '', amount: '', payment_date: new Date().toISOString().slice(0, 10), payment_method: 'bank_transfer', reference: '', notes: '' });
const submit = () => form.post(route('fees.payments.store'));
</script>
<template>
  <AppLayout>
    <Head title="Record payment" />
    <FormPage title="Record payment" subtitle="Log a client payment">
      <form class="space-y-4" @submit.prevent="submit">
        <div class="space-y-1"><label class="text-sm font-medium">Client</label><select v-model="form.client_id" class="w-full rounded-lg border border-border px-3 py-2 text-sm"><option value="">None</option><option v-for="c in clients" :key="c.id" :value="c.id">{{ c.name }}</option></select></div>
        <div class="grid gap-4 sm:grid-cols-2">
          <div class="space-y-1"><label class="text-sm font-medium">Amount</label><input v-model="form.amount" type="number" min="0.01" step="0.01" required class="w-full rounded-lg border border-border px-3 py-2 text-sm" /><p v-if="form.errors.amount" class="text-xs text-red-600">{{ form.errors.amount }}</p></div>
          <div class="space-y-1"><label class="text-sm font-medium">Date</label><input v-model="form.payment_date" type="date" class="w-full rounded-lg border border-border px-3 py-2 text-sm" /></div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
          <div class="space-y-1"><label class="text-sm font-medium">Method</label><input v-model="form.payment_method" class="w-full rounded-lg border border-border px-3 py-2 text-sm" /></div>
          <div class="space-y-1"><label class="text-sm font-medium">Reference</label><input v-model="form.reference" class="w-full rounded-lg border border-border px-3 py-2 text-sm" /></div>
        </div>
        <div class="space-y-1"><label class="text-sm font-medium">Notes</label><textarea v-model="form.notes" rows="2" class="w-full rounded-lg border border-border px-3 py-2 text-sm" /></div>
        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:gap-3">
          <button type="submit" class="rounded-lg bg-antique-gold px-4 py-2 text-sm font-semibold text-white" :disabled="form.processing">Save payment</button>
          <Link href="/fees/payments" class="rounded-lg border border-border px-4 py-2 text-sm">Cancel</Link>
        </div>
      </form>
    </FormPage>
  </AppLayout>
</template>
