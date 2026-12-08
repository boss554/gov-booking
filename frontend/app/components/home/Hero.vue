<script setup lang="ts">
import type { Venue } from '~/types/api'

const props = defineProps<{ venues: Venue[] }>()
const site = useSiteSettings()

const stats = computed(() => {
  const library = props.venues.find(v => v.slug === 'library')
  const show = props.venues.find(v => v.slug === 'lightshow')
  return [
    { value: library?.rooms.length ?? 0, label: 'Library chambers' },
    { value: props.venues.filter(v => v.slug === 'submarine').length, label: 'Real submarine' },
    { value: show?.duration_minutes ?? 0, label: 'Minute light show' },
  ]
})

const openDays = computed(() => {
  const closed = site.settings?.closing_weekday
  if (!closed) return 'Open every day'
  const days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday']
  const first = days[closed % 7]
  const last = days[(closed + 5) % 7]
  return `Open ${first} – ${last}`
})
</script>

<template>
  <section class="relative overflow-hidden bg-secondary-950 pt-16 text-white">
    <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(60%_60%_at_80%_20%,rgb(47_72_110/0.55),transparent),radial-gradient(40%_50%_at_10%_90%,rgb(201_149_63/0.12),transparent)]" />
    <div class="container-wide relative grid items-center gap-12 pt-12 pb-6 md:grid-cols-[1.35fr_1fr] md:pt-16">
      <div>
        <p v-if="site.settings" class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-[11px] font-medium text-white/80 ring-1 ring-white/15">
          <Icon name="lucide:clock" class="size-3.5" />
          {{ openDays }} · {{ site.settings.opens_at }} to {{ site.settings.closes_at }}
        </p>
        <h1 class="mt-5 font-display text-[clamp(2.25rem,5.5vw,3.25rem)] leading-[1.05] font-bold">
          Four centuries<br>of the harbour,<br><span class="text-primary-light">under one roof.</span>
        </h1>
        <p class="mt-5 max-w-md text-[15px] leading-relaxed text-white/70">
          Walk six chambers of the Heritage Library, step inside a decommissioned submarine, and watch the harbour story told in light.
          Book once — a single barcode carries you through every gate.
        </p>
        <div class="mt-7 flex flex-wrap items-center gap-3">
          <UiButton to="/book" size="lg" icon-right="lucide:arrow-right">Book your tickets</UiButton>
          <UiButton to="/what-to-see" size="lg" variant="outline-light">See what's inside</UiButton>
        </div>
        <dl class="mt-10 flex gap-10">
          <div v-for="stat in stats" :key="stat.label">
            <dt class="font-display text-2xl font-bold text-primary-light">{{ stat.value }}</dt>
            <dd class="mt-0.5 text-[11px] text-white/50">{{ stat.label }}</dd>
          </div>
        </dl>
      </div>
      <div class="flex justify-center md:justify-end">
        <HomeHeroTicket />
      </div>
    </div>
    <SiteWaveDivider />
  </section>
</template>
