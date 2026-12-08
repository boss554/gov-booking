<script setup lang="ts">
const props = withDefaults(defineProps<{
  tone?: 'neutral' | 'gold' | 'green' | 'red' | 'blue' | 'amber' | 'violet' | 'teal' | 'dark'
  icon?: string
  size?: 'xs' | 'sm'
}>(), { tone: 'neutral', size: 'sm' })

const tones = {
  neutral: 'bg-slate-100 text-slate-700 ring-slate-200',
  gold: 'bg-[#f7ecd6] text-[#8a5f1d] ring-[#ecd6a8]',
  green: 'bg-success-soft text-[#17774a] ring-[#bfe5cf]',
  red: 'bg-danger-soft text-danger ring-[#f1c3cd]',
  blue: 'bg-info-soft text-info ring-[#c7d9f3]',
  amber: 'bg-warning-soft text-warning ring-[#f0d9a6]',
  violet: 'bg-violet-50 text-violet-700 ring-violet-200',
  teal: 'bg-teal-50 text-teal-700 ring-teal-200',
  dark: 'bg-white/10 text-white ring-white/15',
}
const classes = computed(() => [tones[props.tone], props.size === 'xs' ? 'px-1.5 py-0.5 text-[10px]' : 'px-2 py-0.5 text-[11px]'])
</script>

<template>
  <span class="inline-flex items-center gap-1 rounded-full font-semibold whitespace-nowrap ring-1 ring-inset" :class="classes">
    <Icon v-if="icon" :name="icon" class="size-3" />
    <slot />
  </span>
</template>
