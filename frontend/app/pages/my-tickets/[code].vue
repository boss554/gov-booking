<script setup lang="ts">
import type { DataResponse, TicketDetail } from '~/types/api'

definePageMeta({ middleware: 'visitor' })
useSeoMeta({ title: 'Ticket', robots: 'noindex' })

const route = useRoute()
const { data: ticket, status, error } = await useAsyncData(
  `ticket-${route.params.code}`,
  () => useApi()<DataResponse<TicketDetail>>(`/tickets/${route.params.code}`),
  { transform: r => r.data, server: false },
)

const print = () => window.print()
</script>

<template>
  <div class="container-page py-10">
    <div class="no-print flex items-center justify-between">
      <NuxtLink to="/my-tickets" class="inline-flex items-center gap-1.5 text-[13px] font-medium text-muted hover:text-ink">
        <Icon name="lucide:arrow-left" class="size-4" /> Back to my bookings
      </NuxtLink>
      <UiButton variant="secondary" size="sm" icon="lucide:printer" @click="print">Print</UiButton>
    </div>

    <UiLoadingState v-if="status === 'pending'" label="Loading ticket…" />
    <UiEmptyState v-else-if="error || !ticket" icon="lucide:search-x" title="Ticket not found" />

    <template v-else>
      <UiCallout v-if="ticket.status === 'fully_used'" tone="info" title="Fully used" class="mt-5">
        Every place on this ticket has been visited. Nothing further can be scanned with this barcode.
      </UiCallout>
      <UiCallout v-else-if="ticket.status === 'cancelled'" tone="error" title="Cancelled" class="mt-5">This ticket was cancelled and can no longer be scanned.</UiCallout>
      <UiCallout v-else-if="ticket.status === 'expired'" tone="warning" title="Expired" class="mt-5">This ticket was valid only on {{ formatLongDate(ticket.visit_date) }}.</UiCallout>

      <div class="mt-5 grid items-start gap-5 md:grid-cols-2">
        <TicketCard :ticket="ticket" />
        <div class="card p-5">
          <h2 class="font-display text-lg font-bold">Entry history</h2>
          <p class="text-[13px] text-muted">Every scan recorded against this barcode.</p>
          <div class="mt-4">
            <TicketEntryTimeline v-if="ticket.history.length" :history="ticket.history" />
            <div v-else class="rounded-xl border border-dashed border-line bg-cream/40 p-6 text-center">
              <Icon name="lucide:scan-line" class="size-5 text-muted" />
              <p class="mt-2 text-[13px] font-semibold">Not scanned yet</p>
              <p class="text-[11px] text-muted">Show this barcode at the gate to begin your visit.</p>
            </div>
          </div>
          <div class="mt-5 border-t border-line pt-4">
            <p class="label-caps">What is still available</p>
            <ul class="mt-2 space-y-1.5 text-[13px]">
              <li v-for="a in ticket.availability" :key="a.venue" class="flex items-center gap-2">
                <Icon :name="venueStyle(a.venue).icon" class="size-3.5 text-muted" />
                <span class="flex-1">{{ a.name }}</span>
                <span class="font-semibold" :class="a.done ? 'text-muted' : 'text-success'">{{ a.label }}</span>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </template>
  </div>
</template>
