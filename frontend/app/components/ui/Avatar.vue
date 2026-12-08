<script setup lang="ts">
withDefaults(defineProps<{ initials: string, tone?: 'dark' | 'gold', size?: 'sm' | 'md' | 'lg' }>(), { tone: 'dark', size: 'md' })
</script>

<template>
  <span
    class="inline-flex shrink-0 items-center justify-center rounded-full font-semibold"
    :class="[
      tone === 'gold' ? 'bg-linear-to-b from-primary-light to-primary text-white' : 'bg-secondary-800 text-white',
      { sm: 'size-6 text-[10px]', md: 'size-8 text-xs', lg: 'size-10 text-sm' }[size],
    ]"
  >{{ initials }}</span>
</template>
