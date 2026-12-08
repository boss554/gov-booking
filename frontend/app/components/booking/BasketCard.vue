<script setup lang="ts">
import type { Quote, VenueSlug } from '~/types/api'
import type { WizardVisitor } from '~/stores/booking'

defineProps<{
  visitDate: string | null
  venues: VenueSlug[]
  visitors: WizardVisitor[]
  quote: Quote | null
  loading?: boolean
}>()
</script>

<template>
  <aside class="overflow-hidden rounded-card bg-white shadow-card ring-1 ring-line">
    <header class="bg-secondary-950 px-4 py-3.5 text-white">
      <p class="flex items-center gap-2 font-display font-bold"><Icon name="lucide:ticket" class="size-4 text-primary-light" /> Your basket</p>
      <p class="mt-0.5 text-[11px] text-white/60">{{ visitDate ? formatLongDate(visitDate) : 'No date chosen yet' }}</p>
    </header>
    <div class="space-y-4 p-4">
      <div>
        <p class="label-caps">Places</p>
        <div class="mt-2 flex flex-wrap gap-1.5">
          <UiVenueChip slug="garden" label="Garden pass" />
          <UiVenueChip v-for="slug in venues" :key="slug" :slug="slug" />
          <span v-if="!venues.length" class="text-[11px] text-muted">No venues added</span>
        </div>
      </div>
      <div>
        <p class="label-caps">Visitors · {{ visitors.length }}</p>
        <ul class="mt-2 space-y-1 text-[13px]">
          <li v-for="(v, i) in visitors" :key="i" class="flex justify-between gap-2">
            <span class="truncate">{{ v.name || `Visitor ${i + 1}` }}</span>
            <span class="shrink-0 text-[11px] text-muted">
              {{ categoryLabel(v.category) }}<template v-if="v.nationality === 'foreign'"> · Non-Indian</template>
            </span>
          </li>
        </ul>
      </div>
      <div class="border-t border-line pt-3" :class="{ 'opacity-60 transition': loading }">
        <ul v-if="quote" class="space-y-2.5 text-[13px]">
          <li v-for="line in quote.lines" :key="`${line.venue}${line.category}${line.nationality}`" class="flex justify-between gap-3">
            <div class="min-w-0">
              <p>{{ line.venue_name }} · {{ line.category }}<template v-if="line.nationality === 'foreign'"> (non-Indian)</template></p>
              <p class="text-[11px] text-muted">{{ formatInr(line.unit_price_inr) }} × {{ line.qty }}</p>
            </div>
            <span class="shrink-0 font-semibold">{{ formatInr(line.total_inr) }}</span>
          </li>
        </ul>
        <p v-else class="text-[12px] text-muted">Pricing…</p>
      </div>
      <div class="flex items-end justify-between border-t border-line pt-3">
        <div>
          <p class="label-caps">Total</p>
          <p class="text-[11px] text-muted">Taxes included</p>
        </div>
        <p class="font-display text-2xl font-bold">{{ formatInr(quote?.total_inr) }}</p>
      </div>
    </div>
  </aside>
</template>
