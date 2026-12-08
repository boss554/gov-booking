<script setup lang="ts">
defineProps<{ title: string, subtitle?: string, icon: string }>()
</script>

<template>
  <section class="card p-4">
    <header class="mb-4 flex items-start gap-3">
      <UiIconTile :icon="icon" size="sm" />
      <div class="flex-1">
        <h3 class="font-display text-[15px] font-bold">{{ title }}</h3>
        <p v-if="subtitle" class="text-[11px] text-muted">{{ subtitle }}</p>
      </div>
      <slot name="action" />
    </header>
    <slot />
  </section>
</template>
