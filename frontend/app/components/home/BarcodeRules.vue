<template>
  <section class="container-wide">
    <div class="grid gap-8 rounded-3xl bg-secondary-950 p-8 text-white shadow-raised md:grid-cols-2 md:p-10">
      <div>
        <p class="eyebrow !text-primary-light">Good to know</p>
        <h2 class="mt-2 font-display text-3xl font-bold">How the barcode works</h2>
        <p class="mt-4 text-[14px] leading-relaxed text-white/70">
          Our staff scan your barcode on the way in and on the way out. The system remembers where you have been,
          so you never need a separate ticket for each place.
        </p>
        <UiButton to="/plan-your-visit" variant="outline-light" class="mt-6">Plan your visit</UiButton>
      </div>
      <ul class="space-y-3">
        <li v-for="rule in rules" :key="rule.text" class="flex gap-3 rounded-xl bg-white/5 p-4 ring-1 ring-white/10">
          <UiIconTile :icon="rule.icon" tone="glass" size="sm" />
          <p class="text-[13px] leading-relaxed text-white/75">{{ rule.text }}</p>
        </li>
      </ul>
    </div>
  </section>
</template>

<script setup lang="ts">
const rules = [
  { icon: 'lucide:book-open', text: 'The library has six chambers. Each one may be entered once per ticket — after all six, library access closes.' },
  { icon: 'lucide:anchor', text: 'Submarine and light show are a straightforward in-and-out. One entry, one exit.' },
  { icon: 'lucide:ticket-check', text: 'Finishing the library does not affect the other two places — the same barcode still works there.' },
  { icon: 'lucide:clock', text: 'Tickets are valid only on the booked day and expire automatically once that day has passed.' },
]
</script>
