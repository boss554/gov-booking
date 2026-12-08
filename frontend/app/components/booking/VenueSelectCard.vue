<script setup lang="ts">
import type { Venue } from '~/types/api'

const props = defineProps<{ venue: Venue, selected: boolean, disabled?: boolean, note?: string }>()
defineEmits<{ toggle: [] }>()
const style = computed(() => venueStyle(props.venue.slug))
</script>

<template>
  <button
    type="button"
    class="group flex flex-col overflow-hidden rounded-card bg-white text-left shadow-card transition duration-200 disabled:cursor-not-allowed disabled:opacity-50"
    :class="selected ? 'ring-2 ring-primary -translate-y-0.5 shadow-raised' : 'ring-1 ring-line hover:-translate-y-0.5 hover:ring-primary/40'"
    :aria-pressed="selected" :disabled="disabled"
    @click="$emit('toggle')"
  >
    <div class="relative px-4 pt-4 pb-3 text-white" :class="style.header">
      <UiIconTile :icon="style.icon" tone="glass" size="sm" />
      <span
        class="absolute top-3 right-3 flex size-5 items-center justify-center rounded-full ring-2 transition"
        :class="selected ? 'bg-white text-primary-hover ring-white' : 'ring-white/60'"
      >
        <Icon v-if="selected" name="lucide:check" class="size-3.5" />
      </span>
      <p class="mt-3 font-display text-[15px] font-bold">{{ venue.name }}</p>
      <p class="text-[11px] text-white/75">{{ venue.subtitle }}</p>
    </div>
    <div class="flex flex-1 flex-col gap-2 px-4 py-3">
      <div class="flex flex-wrap gap-1.5">
        <UiPill size="xs" icon="lucide:clock">{{ venue.duration_minutes }} min</UiPill>
        <UiPill size="xs" :tone="venue.entry_rule === 'rooms' ? 'gold' : 'neutral'">
          {{ venue.entry_rule === 'rooms' ? `${venue.rooms.length} rooms · one entry each` : 'Single entry & exit' }}
        </UiPill>
      </div>
      <p v-if="note" class="text-[11px] font-medium text-danger">{{ note }}</p>
      <p class="mt-auto border-t border-line pt-2 text-[11px] text-muted">
        FROM <span class="font-display text-base font-bold text-ink">{{ formatInr(venue.from_price_inr.indian) }}</span> / adult
      </p>
    </div>
  </button>
</template>
