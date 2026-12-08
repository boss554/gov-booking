<script setup lang="ts">
defineProps<{ label: string, value: string | number, caption?: string, icon: string, tone: 'gold' | 'green' | 'blue' | 'dark' | 'red' }>()
</script>

<template>
  <div class="card flex items-start justify-between gap-3 p-4">
    <div class="min-w-0">
      <p class="label-caps">{{ label }}</p>
      <p class="mt-1.5 font-display text-2xl font-bold">{{ value }}</p>
      <p v-if="caption" class="mt-0.5 text-[11px] text-muted">{{ caption }}</p>
    </div>
    <UiIconTile :icon="icon" :tone="tone === 'gold' ? 'gold' : tone" />
  </div>
</template>
