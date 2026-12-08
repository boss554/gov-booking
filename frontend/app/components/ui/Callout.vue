<script setup lang="ts">
const props = withDefaults(defineProps<{ tone?: 'info' | 'warning' | 'success' | 'error', title?: string, icon?: string }>(), { tone: 'info' })

const tones = {
  info: { box: 'border-[#c7d9f3] bg-info-soft text-[#2c4f86]', icon: 'lucide:info' },
  warning: { box: 'border-[#f0d9a6] bg-warning-soft text-[#7a5410]', icon: 'lucide:triangle-alert' },
  success: { box: 'border-[#bfe5cf] bg-success-soft text-[#17774a]', icon: 'lucide:circle-check' },
  error: { box: 'border-[#f1c3cd] bg-danger-soft text-danger', icon: 'lucide:circle-x' },
}
const tone = computed(() => tones[props.tone])
</script>

<template>
  <div class="flex gap-3 rounded-xl border px-4 py-3 text-sm" :class="tone.box" role="status">
    <Icon :name="icon ?? tone.icon" class="mt-0.5 size-4 shrink-0" />
    <div class="min-w-0 flex-1">
      <p v-if="title" class="font-semibold">{{ title }}</p>
      <div :class="title ? 'mt-0.5 opacity-90' : ''"><slot /></div>
    </div>
    <slot name="action" />
  </div>
</template>
