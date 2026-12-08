<script setup lang="ts">
import type { Category, Nationality, PriceTable, VenueSlug } from '~/types/api'

const props = defineProps<{
  slug: VenueSlug
  name: string
  subtitle?: string
  prices: PriceTable
  nationality: Nationality
}>()
const style = computed(() => venueStyle(props.slug))
const categories: Category[] = ['adult', 'child', 'senior']
</script>

<template>
  <article class="overflow-hidden rounded-card bg-white shadow-card ring-1 ring-line">
    <header class="flex items-center gap-3 px-4 py-3.5 text-white" :class="style.header">
      <UiIconTile :icon="style.icon" tone="glass" size="sm" />
      <div>
        <h3 class="font-display text-[15px] font-bold">{{ name }}</h3>
        <p v-if="subtitle" class="text-[11px] text-white/70">{{ subtitle }}</p>
      </div>
    </header>
    <dl class="divide-y divide-line">
      <div v-for="category in categories" :key="category" class="flex items-center justify-between px-4 py-3">
        <dt>
          <p class="text-sm font-medium">{{ CATEGORY_LABELS[category]!.label }}</p>
          <p class="text-[11px] text-muted">{{ CATEGORY_LABELS[category]!.ages }}</p>
        </dt>
        <dd class="font-display text-lg font-bold">{{ formatInr(prices[nationality][category]) }}</dd>
      </div>
    </dl>
  </article>
</template>
