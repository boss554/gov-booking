<script setup lang="ts">
const route = useRoute()
const site = useSiteSettings()
const catalog = useVenueCatalog()
await useAsyncData('site-bootstrap', () => Promise.all([site.load(), catalog.load()]))
</script>

<template>
  <div class="flex min-h-dvh flex-col">
    <SiteHeader :over-hero="route.path === '/'" :class="{ '-mb-16': route.path === '/' }" />
    <main class="flex-1">
      <slot />
    </main>
    <SiteFooter />
  </div>
</template>
