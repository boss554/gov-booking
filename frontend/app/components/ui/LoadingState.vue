<script setup lang="ts">
defineProps<{ label?: string, dark?: boolean }>()
</script>

<template>
  <div class="flex flex-col items-center justify-center gap-3 py-16" :class="dark ? 'text-white/60' : 'text-muted'" role="status">
    <Icon name="lucide:loader-circle" class="size-6 animate-spin text-gold-500" />
    <p class="text-sm">{{ label ?? 'Loading…' }}</p>
  </div>
</template>
