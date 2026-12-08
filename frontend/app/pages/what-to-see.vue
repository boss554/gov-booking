<script setup lang="ts">
useSeoMeta({
  title: 'What to see',
  description: 'The Heritage Library, the Submarine Walkthrough and the Light & Sound Show — book any one, any two, or all three.',
})

const { data: venues, error } = await useAsyncData('venues', () => useVenueCatalog().load())
const bookable = computed(() => venues.value?.filter(v => !v.is_included) ?? [])
const roman = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII']
</script>

<template>
  <div class="container-wide py-14">
    <header class="text-center">
      <p class="eyebrow">The collection</p>
      <h1 class="mt-2 font-display text-4xl font-bold">Three places to visit</h1>
      <p class="mx-auto mt-3 max-w-md text-[14px] text-muted">Book any one of them, any two, or all three. The garden and campus pass comes with every ticket.</p>
    </header>

    <UiCallout v-if="error" tone="error" class="mt-10">We couldn't load the venues. Please refresh the page.</UiCallout>

    <div class="mt-12 space-y-14">
      <section v-for="venue in bookable" :key="venue.slug" class="grid items-start gap-8 md:grid-cols-2">
        <div class="md:pt-8">
          <div class="flex items-center gap-3">
            <UiIconTile :icon="venueStyle(venue.slug).icon" size="lg" class="!rounded-xl text-white" :class="venueStyle(venue.slug).header" />
            <div>
              <h2 class="font-display text-2xl font-bold">{{ venue.name }}</h2>
              <p class="text-[13px] font-medium text-primary-hover">{{ venue.subtitle }}</p>
            </div>
          </div>
          <p class="mt-4 text-[14px] leading-relaxed text-muted">{{ venue.description }}</p>
          <div class="mt-4 flex flex-wrap gap-2">
            <UiPill tone="blue" icon="lucide:clock">About {{ venue.duration_minutes }} minutes</UiPill>
            <UiPill tone="gold" icon="lucide:door-open">
              {{ venue.entry_rule === 'rooms' ? `${venue.rooms.length} chambers · each entered once` : 'One entry, one exit' }}
            </UiPill>
            <UiPill tone="amber" icon="lucide:indian-rupee">
              {{ formatInr(venue.from_price_inr.indian) }} Indian · {{ formatInr(venue.from_price_inr.foreign) }} non-Indian
            </UiPill>
          </div>
          <UiButton :to="{ path: '/book', query: { venue: venue.slug } }" class="mt-6" icon-right="lucide:arrow-right">Book this venue</UiButton>
        </div>

        <div class="card p-5">
          <p class="label-caps">Inside</p>
          <ul class="mt-3 space-y-2.5 text-[13px]">
            <template v-if="venue.entry_rule === 'rooms'">
              <li v-for="room in venue.rooms" :key="room.number" class="flex gap-2.5">
                <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-primary" />
                Chamber {{ roman[room.number - 1] }} — {{ room.name }}
              </li>
            </template>
            <template v-else>
              <li v-for="item in venue.highlights" :key="item" class="flex gap-2.5">
                <span class="mt-1.5 size-1.5 shrink-0 rounded-full" :class="venueStyle(venue.slug).solid" />
                {{ item }}
              </li>
            </template>
          </ul>
          <UiCallout v-if="venue.entry_rule === 'rooms'" tone="warning" title="One entry per chamber" class="mt-4">
            Your barcode opens each of the six chambers once. Once you have been through all six, library access closes for that ticket — the submarine and light show are unaffected.
          </UiCallout>
        </div>
      </section>
    </div>
  </div>
</template>
