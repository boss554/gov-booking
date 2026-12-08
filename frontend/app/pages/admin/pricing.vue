<script setup lang="ts">
import type { Category, DataResponse, Nationality, Tariff } from '~/types/api'

definePageMeta({ layout: 'admin', middleware: 'staff', roles: ['superadmin'] })
useSeoMeta({ title: 'Pricing', robots: 'noindex' })

const api = useApi()
const toast = useToast()
const nationality = ref<Nationality>('indian')
const saving = ref(false)
const categories: Category[] = ['adult', 'child', 'senior']

const { data: tariff, refresh } = await useAsyncData('admin-tariff', () => api<DataResponse<Tariff>>('/admin/tariff'), { transform: r => r.data, server: false })

type Key = `${string}|${Category}|${Nationality}`
const draft = ref<Record<Key, number>>({})
const original = computed(() => {
  const out: Record<string, number> = {}
  tariff.value?.venues.forEach(v => (['indian', 'foreign'] as Nationality[]).forEach(n => categories.forEach((c) => {
    out[`${v.slug}|${c}|${n}`] = v.prices[n][c]
  })))
  return out as Record<Key, number>
})
watch(original, o => (draft.value = { ...o }), { immediate: true })

const changes = computed(() => (Object.keys(draft.value) as Key[]).filter(k => Number(draft.value[k]) !== original.value[k]))
const subtitles: Record<string, string> = { garden: 'Charged on every booking' }

function key(slug: string, c: Category): Key {
  return `${slug}|${c}|${nationality.value}`
}

async function save() {
  saving.value = true
  try {
    const prices = changes.value.map((k) => {
      const [venue, category, nat] = k.split('|')
      return { venue, category, nationality: nat, price_inr: Number(draft.value[k]) }
    })
    const res = await api<{ meta: { changed: number } }>('/admin/tariff', { method: 'PUT', body: { prices } })
    toast.success('Tariff updated', `${res.meta.changed} price(s) saved. New bookings use them immediately.`)
    await refresh()
  }
  catch (e) {
    toast.error('Could not save', toApiError(e).message)
  }
  finally {
    saving.value = false
  }
}
</script>

<template>
  <div class="space-y-4">
    <UiCallout tone="info" title="You control every price in the system" icon="lucide:indian-rupee">
      Amounts apply to new bookings the moment they are saved; existing bookings keep the price they were sold at. The garden &amp; campus pass is charged on every booking automatically.
    </UiCallout>

    <div class="flex flex-wrap items-center justify-between gap-3">
      <VenueNationalityToggle v-model="nationality" />
      <div class="flex items-center gap-2">
        <UiPill v-if="changes.length" tone="amber" icon="lucide:pencil">{{ changes.length }} unsaved change{{ changes.length === 1 ? '' : 's' }}</UiPill>
        <UiButton variant="secondary" size="sm" :disabled="!changes.length || saving" @click="draft = { ...original }">Reset</UiButton>
        <UiButton size="sm" icon="lucide:check" :loading="saving" :disabled="!changes.length" @click="save">Save tariff</UiButton>
      </div>
    </div>

    <UiLoadingState v-if="!tariff" />
    <div v-else class="grid gap-4 lg:grid-cols-2">
      <article v-for="venue in tariff.venues" :key="venue.slug" class="overflow-hidden rounded-card bg-white shadow-card ring-1 ring-line">
        <header class="flex items-center gap-3 px-4 py-3.5 text-white" :class="venueStyle(venue.slug).header">
          <UiIconTile :icon="venueStyle(venue.slug).icon" tone="glass" size="sm" />
          <div>
            <h3 class="font-display text-[15px] font-bold">{{ venue.name }}</h3>
            <p class="text-[11px] text-white/70">{{ subtitles[venue.slug] ?? 'Added when the visitor selects it' }}</p>
          </div>
        </header>
        <div class="divide-y divide-line">
          <label v-for="c in categories" :key="c" class="flex items-center justify-between gap-4 px-4 py-3">
            <span>
              <span class="block text-sm font-medium">{{ CATEGORY_LABELS[c]!.label }}</span>
              <span class="block text-[11px] text-muted">{{ CATEGORY_LABELS[c]!.ages }}</span>
            </span>
            <span class="flex items-center gap-2">
              <span v-if="Number(draft[key(venue.slug, c)]) !== original[key(venue.slug, c)]" class="font-mono text-[11px] text-muted line-through">{{ original[key(venue.slug, c)] }}</span>
              <UiInput
                v-model.number="draft[key(venue.slug, c)]" type="number" min="0" max="100000" prefix="₹" mono
                class="w-36 [&_input]:text-right"
                :class="{ '!border-gold-500 ring-2 ring-gold-500/20': Number(draft[key(venue.slug, c)]) !== original[key(venue.slug, c)] }"
              />
            </span>
          </label>
        </div>
      </article>
    </div>

    <p v-if="tariff" class="card flex flex-wrap justify-between gap-2 px-4 py-3 text-[12px] text-muted">
      <span class="flex items-center gap-1.5"><Icon name="lucide:clock" class="size-3.5" />Tariff last changed {{ formatDateTime(tariff.updated_at) }}<template v-if="tariff.updated_by"> by {{ tariff.updated_by.name }}</template></span>
      <span class="flex items-center gap-1.5"><Icon name="lucide:circle-check" class="size-3.5" />{{ tariff.rule_count }} price rules · {{ tariff.venues.length }} priceable areas × 3 categories × 2 rates</span>
    </p>
  </div>
</template>
