<script setup lang="ts">
const site = useSiteSettings()
const year = new Date().getFullYear()
</script>

<template>
  <footer class="no-print bg-secondary-950 text-white/70">
    <div class="container-wide grid gap-10 py-12 sm:grid-cols-[1.6fr_1fr_1fr]">
      <div>
        <SiteLogo light tile="gold" />
        <p class="mt-4 max-w-xs text-[13px] leading-relaxed">
          Six library chambers, a decommissioned submarine and a light show that tells four centuries of harbour history.
          One barcode gets you through every gate you booked.
        </p>
        <div class="mt-5 flex gap-2">
          <span v-for="icon in ['lucide:compass', 'lucide:anchor', 'lucide:waves']" :key="icon" class="flex size-8 items-center justify-center rounded-full bg-white/5 ring-1 ring-white/10">
            <Icon :name="icon" class="size-3.5" />
          </span>
        </div>
      </div>
      <div>
        <p class="eyebrow !text-primary">Visit</p>
        <ul class="mt-4 space-y-2.5 text-[13px]">
          <li><NuxtLink to="/" class="hover:text-white">Home</NuxtLink></li>
          <li><NuxtLink to="/what-to-see" class="hover:text-white">What to see</NuxtLink></li>
          <li><NuxtLink to="/tickets-prices" class="hover:text-white">Tickets &amp; prices</NuxtLink></li>
          <li><NuxtLink to="/plan-your-visit" class="hover:text-white">Plan your visit</NuxtLink></li>
          <li><NuxtLink to="/staff-login" class="hover:text-white">Staff sign in</NuxtLink></li>
        </ul>
      </div>
      <div>
        <p class="eyebrow !text-primary">Contact</p>
        <ul v-if="site.settings" class="mt-4 space-y-3 text-[13px]">
          <li class="flex gap-2.5"><Icon name="lucide:map-pin" class="mt-0.5 size-4 shrink-0" />{{ site.settings.address }}</li>
          <li class="flex gap-2.5"><Icon name="lucide:phone" class="mt-0.5 size-4 shrink-0" />{{ site.settings.support_phone }}</li>
          <li class="flex gap-2.5">
            <Icon name="lucide:clock" class="mt-0.5 size-4 shrink-0" />
            {{ formatHours(site.settings.opens_at, site.settings.closes_at) }}<template v-if="site.closedDay">, closed {{ site.closedDay }}s</template>
          </li>
        </ul>
      </div>
    </div>
    <div class="border-t border-white/10">
      <p class="container-wide py-4 text-[11px] text-white/40">© {{ year }} {{ site.settings?.museum_name ?? 'Maritime Heritage Museum' }}. All rights reserved.</p>
    </div>
  </footer>
</template>
