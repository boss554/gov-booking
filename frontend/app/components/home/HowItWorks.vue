<template>
  <section class="py-20">
    <div class="container-wide">
      <p class="eyebrow text-center">Booking takes a minute</p>
      <h2 class="mt-2 text-center font-display text-3xl font-bold">How it works</h2>
      <ol class="mt-10 grid gap-4 md:grid-cols-3">
        <li v-for="(step, i) in steps" :key="step.title" class="card p-5 transition hover:-translate-y-0.5">
          <div class="flex items-center gap-3">
            <UiIconTile :icon="step.icon" tone="dark" />
            <span class="font-display text-2xl font-bold text-line">0{{ i + 1 }}</span>
          </div>
          <h3 class="mt-4 font-semibold">{{ step.title }}</h3>
          <p class="mt-1 text-[13px] leading-relaxed text-muted">{{ step.body }}</p>
        </li>
      </ol>
    </div>
  </section>
</template>

<script setup lang="ts">
const steps = [
  { icon: 'lucide:phone', title: 'Verify your mobile', body: 'Enter your number and the one-time code we text you. No password to remember.' },
  { icon: 'lucide:calendar', title: 'Pick a day and places', body: 'Choose any combination — the library, the submarine, the light show, or all three.' },
  { icon: 'lucide:scan-barcode', title: 'Get your barcode', body: 'Tickets arrive by e-mail and SMS. One barcode per visitor, valid at every gate you booked.' },
]
</script>
