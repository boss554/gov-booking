<script setup lang="ts">
withDefaults(defineProps<{
  icon: string
  tone?: 'cream' | 'gold' | 'dark' | 'glass' | 'green' | 'red' | 'blue'
  size?: 'sm' | 'md' | 'lg'
}>(), { tone: 'cream', size: 'md' })

const tones = {
  cream: 'bg-[#f4efe5] text-ink ring-1 ring-line',
  gold: 'bg-linear-to-b from-[#d9ab5a] to-gold-600 text-white shadow-[0_6px_16px_-6px_rgb(169_119_43/0.8)]',
  dark: 'bg-navy-900 text-white',
  glass: 'bg-white/15 text-white ring-1 ring-white/20',
  green: 'bg-success text-white',
  red: 'bg-danger text-white',
  blue: 'bg-[#2f64b3] text-white',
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
