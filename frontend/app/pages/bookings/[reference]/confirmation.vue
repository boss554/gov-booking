<script setup lang="ts">
import type { Booking, DataResponse } from '~/types/api'

definePageMeta({ middleware: 'visitor' })
useSeoMeta({ title: 'Booking confirmed', robots: 'noindex' })

const route = useRoute()
const { data: booking, status, error } = await useAsyncData(
  `booking-${route.params.reference}`,
  () => useApi()<DataResponse<Booking>>(`/bookings/${route.params.reference}`),
  { transform: r => r.data, server: false },
)

function print() {
  window.print()
}
</script>

<template>
  <div class="container-page py-10">
    <UiLoadingState v-if="status === 'pending'" label="Fetching your tickets…" />
    <UiEmptyState v-else-if="error || !booking" icon="lucide:search-x" title="We couldn't find that booking" body="It may belong to a different mobile number.">
      <UiButton to="/my-tickets" variant="secondary">Go to my tickets</UiButton>
    </UiEmptyState>

    <template v-else>
      <section
        class="flex flex-wrap items-center gap-4 rounded-3xl p-6 text-white shadow-raised"
        :class="booking.status === 'cancelled' ? 'bg-linear-to-br from-[#8f2336] to-[#6d1627]' : 'bg-linear-to-br from-[#26a562] to-[#16784a]'"
      >
        <UiIconTile :icon="booking.status === 'cancelled' ? 'lucide:x' : 'lucide:check'" tone="glass" size="lg" />
        <div class="min-w-0 flex-1">
          <h1 class="font-display text-2xl font-bold">{{ booking.status === 'cancelled' ? 'Booking cancelled' : "You're all set" }}</h1>
          <p class="mt-1 text-[13px] text-white/85">
            {{ booking.tickets.length }} ticket{{ booking.tickets.length === 1 ? '' : 's' }} for {{ formatLongDate(booking.visit_date) }}.
            <template v-if="booking.status !== 'cancelled'">We sent everything to {{ booking.contact.email }} and {{ booking.contact.mobile }}.</template>
          </p>
        </div>
        <div class="rounded-xl bg-white/15 px-4 py-2 text-center ring-1 ring-white/20">
          <p class="text-[10px] tracking-[0.2em] text-white/70">REFERENCE</p>
          <p class="font-mono text-sm font-semibold tracking-wider">{{ booking.reference }}</p>
        </div>
      </section>

      <div class="no-print mt-4 flex flex-wrap gap-2">
        <UiButton variant="secondary" icon="lucide:printer" @click="print">Print tickets</UiButton>
        <UiButton variant="secondary" icon="lucide:wallet" to="/my-tickets">All my bookings</UiButton>
        <UiButton variant="ghost" icon="lucide:plus" to="/book">Book another visit</UiButton>
      </div>

      <h2 class="mt-8 font-display text-xl font-bold">Your tickets</h2>
      <p class="text-[13px] text-muted">One barcode per visitor. Staff scan it on the way in and on the way out.</p>
      <div class="mt-4 grid gap-4 sm:grid-cols-2">
        <TicketCard v-for="ticket in booking.tickets" :key="ticket.code" :ticket="ticket" show-booking />
      </div>

      <BookingPaymentSummary
        class="mt-6" :lines="booking.lines" :garden-total="booking.garden_total_inr" :venues-total="booking.venues_total_inr"
        :total="booking.total_inr" :paid="booking.payment?.status === 'paid' ? booking.payment : null"
      />
    </template>
  </div>
</template>
