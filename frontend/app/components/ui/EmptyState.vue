<script setup lang="ts">
defineProps<{ icon?: string, title: string, body?: string }>()
</script>

<template>
  <div class="flex flex-col items-center justify-center px-4 py-14 text-center">
    <div class="flex size-12 items-center justify-center rounded-2xl bg-white text-muted shadow-card ring-1 ring-line">
      <Icon :name="icon ?? 'lucide:ticket'" class="size-5" />
    </div>
    <p class="mt-4 font-display font-bold">{{ title }}</p>
    <p v-if="body" class="mt-1 text-sm text-muted">{{ body }}</p>
    <div v-if="$slots.default" class="mt-4"><slot /></div>
  </div>
</template>
