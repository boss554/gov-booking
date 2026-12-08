<script setup lang="ts">
import type { Venue } from '~/types/api'

const props = defineProps<{ venue: Venue }>()
const style = computed(() => venueStyle(props.venue.slug))
const rule = computed(() => props.venue.entry_rule === 'rooms'
  ? `${props.venue.rooms.length} rooms · one entry each`
  : 'Single entry & exit')
</script>

<template>
  <article class="group flex flex-col overflow-hidden rounded-card bg-white shadow-card ring-1 ring-line transition duration-300 hover:-translate-y-1 hover:shadow-raised">
    <div class="px-4 pt-4 pb-3 text-white" :class="style.header">
      <UiIconTile :icon="style.icon" tone="glass" size="sm" />
      <h3 class="mt-3 font-display text-[17px] font-bold">{{ venue.name }}</h3>
      <p class="text-[11px] text-white/75">{{ venue.subtitle }}</p>
    </div>
    <div class="flex flex-1 flex-col px-4 py-4">
      <p class="text-[13px] leading-relaxed text-muted">{{ venue.description }}</p>
      <div class="mt-3 flex flex-wrap gap-1.5">
        <UiPill icon="lucide:clock">{{ venue.duration_minutes }} min</UiPill>
        <UiPill :tone="venue.entry_rule === 'rooms' ? 'gold' : 'neutral'" icon="lucide:door-open">{{ rule }}</UiPill>
      </div>
      <p class="mt-auto pt-5 text-[11px] text-muted">
        <span class="font-semibold tracking-wider">FROM</span>
        <span class="ml-1 font-display text-lg font-bold text-ink">{{ formatInr(venue.from_price_inr.indian) }}</span> / adult
      </p>
    </div>
  </article>
</template>
