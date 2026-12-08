<script setup lang="ts">
import type { DataResponse, Gate } from '~/types/api'

definePageMeta({ layout: 'admin', middleware: 'staff', roles: ['superadmin'] })
useSeoMeta({ title: 'Gates', robots: 'noindex' })

const api = useApi()
const toast = useToast()
const { ask } = useConfirm()
const { errors, fromError, clear } = useFormErrors()
const { data: gates, refresh } = await useAsyncData('admin-gates', () => api<DataResponse<Gate[]>>('/admin/gates'), { transform: r => r.data, server: false })

const open = ref(false)
const editing = ref<Gate | null>(null)
const saving = ref(false)
const form = reactive({ code: '', name: '' })

function edit(gate?: Gate) {
  clear()
  editing.value = gate ?? null
  Object.assign(form, gate ? { code: gate.code, name: gate.name } : { code: 'GATE-', name: '' })
  open.value = true
}

async function save() {
  saving.value = true
  clear()
  try {
    if (editing.value) await api(`/admin/gates/${editing.value.id}`, { method: 'PATCH', body: form })
    else await api('/admin/gates', { method: 'POST', body: form })
    toast.success(editing.value ? 'Gate updated' : 'Gate added')
    open.value = false
    await refresh()
  }
  catch (e) {
    const message = fromError(e)
    if (message) toast.error('Could not save', message)
  }
  finally {
    saving.value = false
  }
}

async function remove(gate: Gate) {
  if (!await ask({ title: 'Delete this gate?', message: `${gate.code} will be removed. Staff assigned to it keep working without a gate; past scans are kept.`, confirmLabel: 'Delete gate', danger: true })) return
  await api(`/admin/gates/${gate.id}`, { method: 'DELETE' })
  toast.success('Gate deleted')
  await refresh()
}
</script>

<template>
  <div>
    <div class="flex flex-wrap items-end justify-between gap-3">
      <div>
        <h2 class="font-display text-2xl font-bold">Gates</h2>
        <p class="text-[13px] text-muted">Physical scanning points. Assign a gate to a staff account in Staff; it appears in the scanner header and on every scan.</p>
      </div>
      <UiButton icon="lucide:plus" @click="edit()">Add gate</UiButton>
    </div>

    <UiLoadingState v-if="!gates" />
    <div v-else class="card mt-5 overflow-hidden">
      <table class="w-full text-left text-[13px]">
        <thead class="border-b border-line bg-cream/60"><tr class="label-caps [&>th]:px-4 [&>th]:py-3"><th>Code</th><th>Name</th><th class="text-center">Staff</th><th class="text-center">Scans</th><th /></tr></thead>
        <tbody class="divide-y divide-line">
          <tr v-for="gate in gates" :key="gate.id" class="[&>td]:px-4 [&>td]:py-3">
            <td class="font-mono font-semibold">{{ gate.code }}</td>
            <td>{{ gate.name }}</td>
            <td class="text-center">{{ gate.users_count }}</td>
            <td class="text-center">{{ gate.scan_events_count }}</td>
            <td class="text-right whitespace-nowrap">
              <button type="button" class="rounded-md p-1.5 text-muted hover:bg-black/5 hover:text-ink" aria-label="Edit" @click="edit(gate)"><Icon name="lucide:pencil" class="size-4" /></button>
              <button type="button" class="rounded-md p-1.5 text-muted hover:bg-danger-soft hover:text-danger" aria-label="Delete" @click="remove(gate)"><Icon name="lucide:trash-2" class="size-4" /></button>
            </td>
          </tr>
        </tbody>
      </table>
      <UiEmptyState v-if="!gates.length" icon="lucide:door-open" title="No gates yet" />
    </div>

    <UiModal v-model:open="open" :title="editing ? 'Edit gate' : 'Add gate'" width="sm">
      <form id="gate-form" class="space-y-4" @submit.prevent="save">
        <UiFormField label="Code" required hint="Capital letters, numbers and dashes" :error="errors.code"><UiInput v-model="form.code" mono placeholder="GATE-NORTH" /></UiFormField>
        <UiFormField label="Name" required :error="errors.name"><UiInput v-model="form.name" placeholder="North gate" /></UiFormField>
      </form>
      <template #footer>
        <UiButton variant="secondary" @click="open = false">Cancel</UiButton>
        <UiButton type="submit" form="gate-form" icon="lucide:check" :loading="saving">Save</UiButton>
      </template>
    </UiModal>
  </div>
</template>
