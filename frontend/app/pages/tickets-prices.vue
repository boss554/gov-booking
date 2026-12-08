<script setup lang="ts">
import type { DataResponse, Nationality, Tariff } from '~/types/api'

useSeoMeta({
  title: 'Tickets & prices',
  description: 'Per-visitor prices for the garden pass, Heritage Library, Submarine Walkthrough and Light & Sound Show, for Indian and foreign nationals.',
})

const nationality = ref<Nationality>('indian')
const { data: tariff, error } = await useAsyncData('tariff', () => useApi()<DataResponse<Tariff>>('/tariff'), { transform: r => r.data })
const site = useSiteSettings()

const subtitles: Record<string, string> = { garden: 'Included with every booking' }

const example = computed(() => {
  const find = (slug: string) => tariff.value?.venues.find(v => v.slug === slug)?.prices.indian.adult ?? 0
  return find('garden') + find('library') + find('lightshow')
})
</script>

<template>
  <div class="container-page py-14">
    <header class="text-center">
      <p class="eyebrow">Tariff</p>
      <h1 class="mt-2 font-display text-4xl font-bold">Tickets &amp; prices</h1>
      <p class="mx-auto mt-3 max-w-md text-[14px] text-muted">
        Prices are per visitor. The garden &amp; campus pass is added to every booking automatically; venue charges stack on top of it.
      </p>
      <VenueNationalityToggle v-model="nationality" class="mt-6" />
    </header>

    <UiCallout v-if="error" tone="error" class="mt-10">We couldn't load the price list. Please refresh the page.</UiCallout>

    <div v-if="tariff" class="mt-8 grid gap-4 sm:grid-cols-2">
      <VenueTariffCard
        v-for="venue in tariff.venues" :key="venue.slug"
        :slug="venue.slug" :name="venue.name" :subtitle="subtitles[venue.slug]"
        :prices="venue.prices" :nationality="nationality"
      />
    </div>

    <div class="card mt-6 flex gap-3 p-5 text-[13px]">
      <Icon name="lucide:info" class="mt-0.5 size-4 shrink-0 text-primary-hover" />
      <div class="space-y-1.5 text-muted">
        <p><strong class="text-ink">Worked example.</strong> An adult Indian visitor choosing the library and the light show pays {{ formatInr(example) }} — the garden pass plus both venues.</p>
        <p>Non-Indian visitors are charged the rate shown under "Foreign national". Your nationality is taken from the country in your booking details and can be adjusted per visitor.</p>
      </div>
    </div>

    <div class="mt-6 flex flex-wrap justify-center gap-2">
      <UiPill tone="green" icon="lucide:check">Free entry for children under 3</UiPill>
      <UiPill v-if="site.settings" tone="blue" icon="lucide:clock">Same-day bookings allowed until {{ site.settings.same_day_cutoff }}</UiPill>
      <UiPill tone="amber" icon="lucide:triangle-alert">Unused tickets expire after the visit day</UiPill>
    </div>

    <div class="mt-8 text-center">
      <UiButton to="/book" size="lg" icon-right="lucide:arrow-right">Start booking</UiButton>
    </div>
  </div>
</template>
