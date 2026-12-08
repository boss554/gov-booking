<script setup lang="ts">
import type { Venue } from '~/types/api'

defineProps<{ venues: Venue[], errors: Record<string, string> }>()
const wizard = useBookingWizard()
const site = useSiteSettings()

function soldOut(slug: string) {
  const date = wizard.state.visitDate
  return !!date && !!wizard.config?.venues.find(v => v.slug === slug)?.sold_out_dates.includes(date)
}
function bookable(slug: string) {
  return wizard.config?.venues.find(v => v.slug === slug)?.is_bookable ?? true
}
</script>

<template>
  <div v-if="wizard.config" class="space-y-8">
    <section>
      <h2 class="font-display text-xl font-bold">When are you coming?</h2>
      <p class="mt-0.5 text-[13px] text-muted">
        Tickets are valid on the chosen day only.<template v-if="site.closedDay"> The museum is closed on {{ site.closedDay }}s.</template>
      </p>
      <UiFormField label="Visit date" required :error="errors.visit_date" class="mt-4">
        <UiDatePicker
          v-model="wizard.state.visitDate"
          :min-date="wizard.config.min_date" :max-date="wizard.config.max_date"
          :closing-weekday="wizard.config.closing_weekday" :error="!!errors.visit_date"
        />
      </UiFormField>
    </section>

    <section>
      <div class="flex items-end justify-between gap-4">
        <div>
          <h2 class="font-display text-xl font-bold">Where do you want to go?</h2>
          <p class="mt-0.5 text-[13px] text-muted">Pick any combination — or none at all for the garden alone.</p>
        </div>
        <UiPill tone="gold" icon="lucide:check">{{ wizard.state.venues.length }} of {{ venues.length }} selected</UiPill>
      </div>
      <div class="mt-4 grid gap-4 sm:grid-cols-3">
        <BookingVenueSelectCard
          v-for="venue in venues" :key="venue.slug" :venue="venue"
          :selected="wizard.state.venues.includes(venue.slug)"
          :disabled="!bookable(venue.slug) || (soldOut(venue.slug) && !wizard.state.venues.includes(venue.slug))"
          :note="!bookable(venue.slug) ? 'Not taking bookings right now' : soldOut(venue.slug) ? 'Sold out on this day' : undefined"
          @toggle="wizard.toggleVenue(venue.slug)"
        />
      </div>
      <div class="card mt-4 flex items-start gap-3 p-4 text-[13px] text-muted">
        <Icon name="lucide:map-pin" class="mt-0.5 size-4 shrink-0" />
        <p><strong class="text-ink">The garden &amp; campus pass is always included</strong> — it covers the outer garden, anchor plaza and open-air exhibits, and is charged on every booking.</p>
      </div>
    </section>
  </div>
</template>
