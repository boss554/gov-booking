<script setup lang="ts">
import type { BookingSummary } from '~/types/api'

const props = defineProps<{ booking: BookingSummary }>()
defineEmits<{ cancel: [] }>()
const badge = computed(() => dateBadge(props.booking.visit_date))
</script>

<template>
  <article class="card overflow-hidden transition hover:shadow-raised">
    <div class="flex flex-wrap items-center gap-4 p-4">
      <div class="flex size-12 shrink-0 flex-col items-center justify-center rounded-xl bg-linear-to-b from-primary-light to-primary text-white shadow-sm">
        <span class="text-[9px] font-semibold tracking-wider">{{ badge.month }}</span>
        <span class="font-display text-lg leading-none font-bold">{{ badge.day }}</span>
      </div>
      <div class="min-w-0 flex-1">
        <p class="flex flex-wrap items-center gap-2">
          <span class="font-mono text-[13px] font-semibold">{{ booking.reference }}</span>
          <UiStatusBadge :status="booking.status" />
        </p>
        <p class="text-[13px] text-muted">{{ formatLongDate(booking.visit_date) }}</p>
        <div class="mt-1.5 flex flex-wrap gap-1">
          <UiVenueChip v-for="v in booking.venues" :key="v.slug" :slug="v.slug" />
          <UiPill size="xs" icon="lucide:users">{{ booking.guests }} visitor{{ booking.guests === 1 ? '' : 's' }}</UiPill>
        </div>
      </div>
      <div class="flex items-center gap-3 sm:flex-col sm:items-end">
        <p class="font-display text-xl font-bold">{{ formatInr(booking.total_inr) }}</p>
        <div class="flex gap-1.5">
          <UiButton v-if="booking.can_cancel" variant="ghost" size="sm" @click="$emit('cancel')">Cancel</UiButton>
          <UiButton variant="secondary" size="sm" icon-right="lucide:chevron-right" :to="`/bookings/${booking.reference}/confirmation`">View</UiButton>
        </div>
      </div>
    </div>
    <footer class="flex flex-wrap gap-2 border-t border-line bg-bg/40 px-4 py-2.5">
      <span v-for="h in booking.holders" :key="h.code_suffix" class="inline-flex items-center gap-1.5 rounded-lg bg-white px-2 py-1 text-[11px] ring-1 ring-line">
        <Icon name="lucide:ticket" class="size-3 text-muted" /><span class="font-medium">{{ h.name }}</span><span class="font-mono text-muted">{{ h.code_suffix }}</span>
      </span>
    </footer>
  </article>
</template>
