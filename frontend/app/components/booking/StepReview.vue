<script setup lang="ts">
const wizard = useBookingWizard()
const auth = useVisitorAuth()
const site = useSiteSettings()
const s = wizard.state

const location = ref('')
const { data: countries } = await useAsyncData('countries', () => useApi()<{ data: { id: number, name: string }[] }>('/geo/countries'), { transform: r => r.data })
const { data: states } = await useAsyncData(`states-${s.contact.country_id}`, () => useApi()<{ data: { id: number, name: string }[] }>('/geo/states', { query: { country_id: s.contact.country_id } }), { transform: r => r.data })
watchEffect(() => {
  const country = countries.value?.find(c => c.id === s.contact.country_id)?.name
  const state = states.value?.find(x => x.id === s.contact.state_id)?.name
  location.value = [s.contact.city_name, state, country].filter(Boolean).join(', ')
})
</script>

<template>
  <section class="space-y-4">
    <div>
      <h2 class="font-display text-xl font-bold">Review and pay</h2>
      <p class="mt-0.5 text-[13px] text-muted">Check everything below — tickets are issued the moment you confirm.</p>
    </div>

    <div class="card overflow-hidden">
      <div class="flex items-center gap-3 border-b border-line bg-cream/50 p-4">
        <UiIconTile icon="lucide:calendar" tone="gold" />
        <div class="flex-1">
          <p class="label-caps">Visit date</p>
          <p class="font-display font-bold">{{ s.visitDate ? formatLongDate(s.visitDate) : '—' }}</p>
        </div>
        <UiPill tone="green" icon="lucide:check">{{ s.visitors.length }} ticket{{ s.visitors.length === 1 ? '' : 's' }}</UiPill>
      </div>
      <div class="grid gap-5 p-4 sm:grid-cols-2">
        <div>
          <p class="label-caps">Places you will visit</p>
          <div class="mt-2 flex flex-wrap gap-1.5">
            <UiVenueChip slug="garden" label="Garden & campus" />
            <UiVenueChip v-for="slug in s.venues" :key="slug" :slug="slug" :label="useVenueCatalog().bySlug(slug)?.rooms.length ? `${venueStyle(slug).short} · ${useVenueCatalog().bySlug(slug)!.rooms.length} rooms` : undefined" />
          </div>
        </div>
        <div>
          <p class="label-caps">Confirmation goes to</p>
          <ul class="mt-2 space-y-1 text-[13px]">
            <li class="flex items-center gap-2"><Icon name="lucide:user" class="size-3.5 text-muted" />{{ s.contact.name }}</li>
            <li class="flex items-center gap-2"><Icon name="lucide:mail" class="size-3.5 text-muted" />{{ s.contact.email }}</li>
            <li class="flex items-center gap-2"><Icon name="lucide:phone" class="size-3.5 text-muted" />{{ auth.visitor?.mobile }}</li>
            <li class="flex items-center gap-2"><Icon name="lucide:map-pin" class="size-3.5 text-muted" />{{ location }}</li>
          </ul>
        </div>
      </div>
      <div class="border-t border-line p-4">
        <p class="label-caps">Visitors</p>
        <ul class="mt-2 divide-y divide-line">
          <li v-for="(v, i) in s.visitors" :key="i" class="flex items-center gap-3 py-2 text-[13px]">
            <span class="flex size-5 items-center justify-center rounded-full bg-[#f4efe5] text-[11px]">{{ i + 1 }}</span>
            <span class="flex-1 font-medium">{{ v.name }}</span>
            <UiPill size="xs">{{ categoryLabel(v.category) }}</UiPill>
            <UiPill size="xs">{{ nationalityLabel(v.nationality, true) }}</UiPill>
            <span class="w-14 text-right font-mono text-[11px]">{{ formatInr(wizard.quote?.per_visitor_inr[i]) }}</span>
          </li>
        </ul>
      </div>
    </div>

    <BookingPaymentSummary
      v-if="wizard.quote" :lines="wizard.quote.lines"
      :garden-total="wizard.quote.garden_total_inr" :venues-total="wizard.quote.venues_total_inr" :total="wizard.quote.total_inr"
    />

    <UiCallout tone="warning" title="Before you confirm">
      Tickets are valid only on {{ s.visitDate ? formatLongDate(s.visitDate) : 'the chosen day' }} and expire automatically after that day. Each library chamber admits a barcode once.
    </UiCallout>

    <ul class="flex flex-wrap gap-x-5 gap-y-2 text-[11px] text-muted">
      <li class="flex items-center gap-1.5"><Icon name="lucide:lock" class="size-3.5" /> Secure checkout</li>
      <li class="flex items-center gap-1.5"><Icon name="lucide:mail" class="size-3.5" /> Instant e-mail</li>
      <li class="flex items-center gap-1.5"><Icon name="lucide:message-square" class="size-3.5" /> SMS confirmation</li>
      <li class="flex items-center gap-1.5"><Icon name="lucide:scan-barcode" class="size-3.5" /> Barcode per visitor</li>
    </ul>
    <p v-if="site.settings" class="sr-only">{{ site.settings.museum_name }}</p>
  </section>
</template>
