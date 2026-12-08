<script setup lang="ts">
withDefaults(defineProps<{
  icon: string
  tone?: 'cream' | 'gold' | 'dark' | 'glass' | 'green' | 'red' | 'blue'
  size?: 'sm' | 'md' | 'lg'
}>(), { tone: 'cream', size: 'md' })

const tones = {
  cream: 'bg-primary-soft text-ink ring-1 ring-line',
  gold: 'bg-linear-to-b from-primary-light to-primary text-white shadow-[0_6px_16px_-6px_rgb(132_95_66/0.6)]',
  dark: 'bg-secondary-900 text-white',
  glass: 'bg-white/15 text-white ring-1 ring-white/20',
  green: 'bg-success text-white',
  red: 'bg-danger text-white',
  blue: 'bg-info text-white',
}
</script>

<template>
  <span
    class="inline-flex shrink-0 items-center justify-center rounded-xl"
    :class="[tones[tone], { sm: 'size-7', md: 'size-9', lg: 'size-12' }[size]]"
  >
    <Icon :name="icon" :class="{ sm: 'size-3.5', md: 'size-4', lg: 'size-5' }[size]" />
  </span>
</template>
