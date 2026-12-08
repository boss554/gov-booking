<script setup lang="ts">
import type { Entitlement, Ticket } from '~/types/api'

const props = defineProps<{ ticket: Ticket, showBooking?: boolean }>()

function stateLabel(e: Entitlement): { label: string, tone: 'green' | 'neutral' | 'blue' | 'gold' } {
  if (e.entry_rule === 'always_open') return { label: 'Always open', tone: 'green' }
  if (e.state === 'completed') return { label: 'Completed', tone: 'neutral' }
  if (e.state === 'inside') return { label: 'Inside now', tone: 'blue' }
  if (e.entry_rule === 'rooms' && (e.rooms_completed ?? 0) > 0) return { label: 'In progress', tone: 'blue' }
  return { label: 'Not used yet', tone: 'green' }
}

const headerStatus = computed(() => props.ticket.status)
</script>

<template>
  <article class="overflow-hidden rounded-card bg-white shadow-card ring-1 ring-line">
    <header class="relative bg-secondary-950 px-4 pt-3.5 pb-5 text-white">
      <div class="flex items-start justify-between gap-2">
        <div class="min-w-0">
          <p class="text-[10px] font-semibold tracking-[0.2em] text-primary-light">ADMISSION TICKET</p>
          <p class="mt-1 truncate font-display text-lg font-bold">{{ ticket.holder_name }}</p>
          <p class="text-[11px] text-white/55">{{ categoryLabel(ticket.category) }} · {{ nationalityLabel(ticket.nationality, true) }}</p>
        </div>
        <div class="text-right">
          <UiStatusBadge :status="headerStatus" />
          <p class="mt-1.5 text-[11px] text-white/55">{{ formatShortDate(ticket.visit_date) }}</p>
        </div>
      </div>
      <!-- perforation notches -->
      <span class="absolute -bottom-2 -left-2 size-4 rounded-full bg-bg" />
      <span class="absolute -right-2 -bottom-2 size-4 rounded-full bg-bg" />
    </header>

    <div class="px-5 pt-4 pb-3 text-center">
      <ClientOnly>
        <UiBarcode :value="ticket.code" :height="54" />
        <template #fallback><div class="h-[54px]" /></template>
      </ClientOnly>
      <p class="mt-2 font-mono text-[13px] font-semibold tracking-[0.3em]">{{ ticket.code_display }}</p>
      <p class="mt-0.5 text-[10px] text-muted">
        Ticket {{ ticket.short_ref }}<template v-if="showBooking && ticket.booking_reference"> · Booking {{ ticket.booking_reference }}</template>
      </p>
    </div>

    <ul class="space-y-2 border-t border-dashed border-line p-3">
      <li v-for="e in ticket.entitlements" :key="e.venue.slug" class="rounded-xl border border-line p-2.5">
        <div class="flex items-center gap-2.5">
          <span class="flex size-7 items-center justify-center rounded-lg" :class="venueStyle(e.venue.slug).soft">
            <Icon :name="venueStyle(e.venue.slug).icon" class="size-3.5" />
          </span>
          <span class="flex-1 text-[13px] font-medium">{{ e.venue.slug === 'garden' ? 'Garden & campus' : e.venue.name }}</span>
          <UiPill :tone="stateLabel(e).tone" size="xs">{{ stateLabel(e).label }}</UiPill>
        </div>
        <TicketChamberCells v-if="e.rooms" :rooms="e.rooms" :completed="e.rooms_completed ?? 0" :total="e.rooms_total ?? 6" class="mt-2.5" />
        <p v-else-if="e.entry_rule === 'single' && e.entered_at" class="mt-1.5 flex gap-3 pl-9.5 text-[10px] text-muted">
          <span class="flex items-center gap-1"><Icon name="lucide:log-in" class="size-3" /> In {{ formatTime(e.entered_at, true) }}</span>
          <span v-if="e.exited_at" class="flex items-center gap-1"><Icon name="lucide:log-out" class="size-3" /> Out {{ formatTime(e.exited_at, true) }}</span>
        </p>
      </li>
    </ul>
  </article>
</template>
