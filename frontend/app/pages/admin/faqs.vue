<script setup lang="ts">
import type { DataResponse, Faq } from '~/types/api'

definePageMeta({ layout: 'admin', middleware: 'staff', roles: ['superadmin'] })
useSeoMeta({ title: 'FAQs', robots: 'noindex' })

const api = useApi()
const toast = useToast()
const { ask } = useConfirm()
const { errors, fromError, clear } = useFormErrors()
const { data: faqs, refresh } = await useAsyncData('admin-faqs', () => api<DataResponse<Faq[]>>('/admin/faqs'), { transform: r => r.data, server: false })

const open = ref(false)
const editing = ref<Faq | null>(null)
const saving = ref(false)
const form = reactive({ question: '', answer: '', sort_order: 0, is_published: true })

function edit(faq?: Faq) {
  clear()
  editing.value = faq ?? null
  Object.assign(form, faq
    ? { question: faq.question, answer: faq.answer, sort_order: faq.sort_order ?? 0, is_published: faq.is_published ?? true }
    : { question: '', answer: '', sort_order: (faqs.value?.length ?? 0), is_published: true })
  open.value = true
}

async function save() {
  saving.value = true
  clear()
  try {
    if (editing.value) await api(`/admin/faqs/${editing.value.id}`, { method: 'PATCH', body: form })
    else await api('/admin/faqs', { method: 'POST', body: form })
    toast.success(editing.value ? 'Question updated' : 'Question added')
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

async function togglePublished(faq: Faq, published: boolean) {
  await api(`/admin/faqs/${faq.id}`, { method: 'PATCH', body: { question: faq.question, answer: faq.answer, is_published: published } })
  toast.success(published ? 'Question published' : 'Question hidden')
  await refresh()
}

async function remove(faq: Faq) {
  if (!await ask({ title: 'Delete this question?', message: `"${faq.question}" will be removed from Plan your visit.`, confirmLabel: 'Delete', danger: true })) return
  await api(`/admin/faqs/${faq.id}`, { method: 'DELETE' })
  toast.success('Question deleted')
  await refresh()
}
</script>

<template>
  <div>
    <div class="flex flex-wrap items-end justify-between gap-3">
      <div>
        <h2 class="font-display text-2xl font-bold">Questions we get asked</h2>
        <p class="text-[13px] text-muted">Shown on the Plan your visit page, in this order. Hidden questions stay here as drafts.</p>
      </div>
      <UiButton icon="lucide:plus" @click="edit()">Add question</UiButton>
    </div>

    <UiLoadingState v-if="!faqs" />
    <div v-else class="card mt-5 divide-y divide-line">
      <div v-for="faq in faqs" :key="faq.id" class="flex items-start gap-4 p-4" :class="{ 'opacity-60': !faq.is_published }">
        <span class="mt-0.5 w-6 shrink-0 text-center font-mono text-[11px] text-muted">{{ faq.sort_order }}</span>
        <div class="min-w-0 flex-1">
          <p class="font-medium">{{ faq.question }}</p>
          <p class="mt-0.5 line-clamp-2 text-[13px] text-muted">{{ faq.answer }}</p>
        </div>
        <UiToggle :model-value="!!faq.is_published" :label="`Publish ${faq.question}`" @update:model-value="togglePublished(faq, $event)" />
        <button type="button" class="rounded-md p-1.5 text-muted hover:bg-black/5 hover:text-ink" aria-label="Edit" @click="edit(faq)"><Icon name="lucide:pencil" class="size-4" /></button>
        <button type="button" class="rounded-md p-1.5 text-muted hover:bg-danger-soft hover:text-danger" aria-label="Delete" @click="remove(faq)"><Icon name="lucide:trash-2" class="size-4" /></button>
      </div>
      <UiEmptyState v-if="!faqs.length" icon="lucide:circle-help" title="No questions yet" />
    </div>

    <UiModal v-model:open="open" :title="editing ? 'Edit question' : 'Add question'" width="lg">
      <form id="faq-form" class="space-y-4" @submit.prevent="save">
        <UiFormField label="Question" required :error="errors.question"><UiInput v-model="form.question" /></UiFormField>
        <UiFormField label="Answer" required :error="errors.answer">
          <textarea v-model="form.answer" rows="5" maxlength="2000" class="w-full rounded-control border border-line bg-white px-3 py-2 text-sm outline-none focus:border-gold-500 focus:ring-2 focus:ring-gold-500/20" />
        </UiFormField>
        <div class="grid grid-cols-2 gap-3">
          <UiFormField label="Position" hint="Lower numbers show first" :error="errors.sort_order"><UiInput v-model.number="form.sort_order" type="number" min="0" /></UiFormField>
          <UiFormField label="Published"><div class="flex h-11 items-center gap-2 text-sm"><UiToggle v-model="form.is_published" label="Published" />{{ form.is_published ? 'Visible' : 'Hidden' }}</div></UiFormField>
        </div>
      </form>
      <template #footer>
        <UiButton variant="secondary" @click="open = false">Cancel</UiButton>
        <UiButton type="submit" form="faq-form" icon="lucide:check" :loading="saving">Save</UiButton>
      </template>
    </UiModal>
  </div>
</template>
