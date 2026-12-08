<script setup lang="ts">
useSeoMeta({
  title: 'Book tickets',
  description: 'Six library chambers, a decommissioned submarine and a light show about four centuries of harbour history. Book once — one barcode for every gate.',
})

const { data: venues, error } = await useAsyncData('venues', () => useVenueCatalog().load())

const garden = computed(() => venues.value?.find(v => v.is_included))
const bookable = computed(() => venues.value?.filter(v => !v.is_included) ?? [])
</script>

<template>
  <div>
    <HomeHero :venues="venues ?? []" />

    <section class="container-wide pt-10 pb-4">
      <div class="flex items-end justify-between gap-4">
        <div>
          <p class="eyebrow">Three places, one ticket</p>
          <h2 class="mt-2 font-display text-3xl font-bold">What you can visit</h2>
        </div>
        <UiButton to="/what-to-see" variant="secondary" size="sm" icon-right="lucide:arrow-right">Full details</UiButton>
      </div>

      <UiCallout v-if="error" tone="error" class="mt-8">We couldn't load the venues. Please refresh the page.</UiCallout>
      <div v-else class="mt-8 grid gap-5 md:grid-cols-3">
        <HomeVenueTeaser v-for="venue in bookable" :key="venue.slug" :venue="venue" />
      </div>

      <div v-if="garden" class="card mt-5 flex items-center gap-4 p-4 sm:p-5">
        <UiIconTile icon="lucide:map-pin" />
        <div class="min-w-0 flex-1">
          <p class="font-display font-bold">Garden &amp; campus pass — always included</p>
          <p class="text-[13px] text-muted">Every booking carries admission to the outer garden, the anchor plaza and the open-air exhibits — even if you choose none of the three venues.</p>
        </div>
        <p class="text-right text-[10px] font-semibold tracking-wider text-muted">
          FROM<br><span class="font-display text-xl text-ink">{{ formatInr(garden.from_price_inr.indian) }}</span>
        </p>
      </div>
    </section>

    <HomeHowItWorks />
    <HomeBarcodeRules />

    <section class="container-wide py-20">
      <div class="rounded-3xl bg-linear-to-b from-white to-[#f7efe1] px-6 py-12 text-center shadow-card ring-1 ring-line">
        <h2 class="font-display text-3xl font-bold">Ready when you are</h2>
        <p class="mx-auto mt-3 max-w-md text-[14px] text-muted">
          Choose your date, tell us who is coming, and your tickets arrive by e-mail and text within seconds.
        </p>
        <div class="mt-6 flex flex-wrap justify-center gap-3">
          <UiButton to="/book" size="lg" icon-right="lucide:arrow-right">Book tickets</UiButton>
          <UiButton to="/tickets-prices" size="lg" variant="ghost">See the price list</UiButton>
        </div>
      </div>
    </section>
  </div>
</template>
