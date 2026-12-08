<script setup lang="ts">
import type { Category, Nationality } from '~/types/api'

defineProps<{ errors: Record<string, string> }>()
const wizard = useBookingWizard()

const categoryOptions = (['adult', 'child', 'senior'] as Category[]).map(c => ({ value: c, label: CATEGORY_LABELS[c]!.label, hint: CATEGORY_LABELS[c]!.ages }))
const nationalityOptions: { value: Nationality, label: string }[] = [
  { value: 'indian', label: 'Indian national' },
  { value: 'foreign', label: 'Foreign national' },
]
const max = computed(() => wizard.config?.max_visitors ?? 10)
</script>

<template>
  <section>
    <div class="flex items-end justify-between gap-4">
      <div>
        <h2 class="font-display text-xl font-bold">Who is coming?</h2>
        <p class="mt-0.5 text-[13px] text-muted">Every visitor gets their own barcode, so entries can be tracked individually.</p>
      </div>
      <UiPill tone="blue" icon="lucide:users">{{ wizard.state.visitors.length }} / {{ max }}</UiPill>
    </div>

    <TransitionGroup tag="div" class="mt-4 space-y-3" enter-active-class="transition duration-200" enter-from-class="opacity-0 -translate-y-1" leave-active-class="transition duration-150" leave-to-class="opacity-0">
      <div v-for="(visitor, i) in wizard.state.visitors" :key="i" class="card p-4">
        <div class="mb-3 flex items-center justify-between">
          <p class="flex items-center gap-2 text-sm font-semibold">
            <span class="flex size-5 items-center justify-center rounded-full bg-primary-soft text-[11px]">{{ i + 1 }}</span>
            Visitor {{ i + 1 }}
            <span v-if="wizard.quote?.per_visitor_inr[i] !== undefined" class="font-mono text-[11px] font-normal text-muted">{{ formatInr(wizard.quote.per_visitor_inr[i]) }}</span>
          </p>
          <button
            v-if="wizard.state.visitors.length > 1" type="button"
            class="inline-flex items-center gap-1 text-[11px] text-muted hover:text-danger" @click="wizard.removeVisitor(i)"
          >
            <Icon name="lucide:trash-2" class="size-3.5" /> Remove
          </button>
        </div>
        <div class="grid gap-3 sm:grid-cols-[1.2fr_0.9fr_1.2fr]">
          <UiFormField label="Full name" required :error="errors[`visitors.${i}.name`]">
            <UiInput v-model="visitor.name" placeholder="As printed on ID" autocomplete="off" :error="!!errors[`visitors.${i}.name`]" />
          </UiFormField>
          <UiFormField label="Category">
            <UiSelect v-model="visitor.category" :options="categoryOptions" />
          </UiFormField>
          <UiFormField label="Nationality">
            <UiSelect v-model="visitor.nationality" :options="nationalityOptions" />
          </UiFormField>
        </div>
      </div>
    </TransitionGroup>

    <button
      type="button"
      class="mt-3 flex w-full items-center justify-center gap-2 rounded-card border-2 border-dashed border-line py-3 text-sm font-medium text-muted transition hover:border-primary/50 hover:text-ink disabled:cursor-not-allowed disabled:opacity-50"
      :disabled="wizard.state.visitors.length >= max" @click="wizard.addVisitor()"
    >
      <Icon name="lucide:plus" class="size-4" />
      {{ wizard.state.visitors.length >= max ? `Maximum ${max} visitors per booking` : 'Add another visitor' }}
    </button>
  </section>
</template>
