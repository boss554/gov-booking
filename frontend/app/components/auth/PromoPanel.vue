<template>
  <div class="hidden rounded-3xl bg-secondary-950 p-8 text-white shadow-raised md:block">
    <UiIconTile icon="lucide:compass" tone="gold" />
    <p class="mt-6 font-display text-3xl leading-tight font-bold">
      One number.<br><span class="text-primary-light">One barcode.</span><br>Three places.
    </p>
    <p class="mt-4 text-[13px] leading-relaxed text-white/65">
      We identify you by your mobile number — no password to create or forget. Your tickets stay in one place and follow you to every gate.
    </p>
    <ul class="mt-6 space-y-3 text-[13px] text-white/80">
      <li v-for="item in items" :key="item.text" class="flex items-center gap-3">
        <UiIconTile :icon="item.icon" tone="glass" size="sm" />{{ item.text }}
      </li>
    </ul>
  </div>
</template>

<script setup lang="ts">
const items = [
  { icon: 'lucide:shield-check', text: 'Codes expire in five minutes' },
  { icon: 'lucide:wallet', text: 'All your bookings in one wallet' },
  { icon: 'lucide:mail', text: 'Tickets by e-mail and SMS instantly' },
]
</script>
