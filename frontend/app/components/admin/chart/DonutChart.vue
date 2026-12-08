<script setup lang="ts">
const props = defineProps<{ segments: { label: string, value: number, color: string }[] }>()

const total = computed(() => props.segments.reduce((s, x) => s + x.value, 0))
const R = 40
const C = 2 * Math.PI * R
const arcs = computed(() => {
  let offset = 0
  return props.segments.map((s) => {
    const len = total.value ? (s.value / total.value) * C : 0
    const arc = { ...s, dash: `${Math.max(0, len - 2)} ${C}`, offset: -offset }
    offset += len
    return arc
  })
})
</script>

<template>
  <div class="flex items-center gap-5">
    <svg viewBox="0 0 100 100" class="size-28 shrink-0 -rotate-90" role="img" aria-label="Visitor mix">
      <circle cx="50" cy="50" :r="R" fill="none" stroke="var(--theme-surface-alt)" stroke-width="14" />
      <circle
        v-for="a in arcs" :key="a.label" cx="50" cy="50" :r="R" fill="none"
        :stroke="a.color" stroke-width="14" :stroke-dasharray="a.dash" :stroke-dashoffset="a.offset"
        class="transition-all duration-700"
      />
    </svg>
    <ul class="flex-1 space-y-2 text-[13px]">
      <li v-for="s in segments" :key="s.label" class="flex items-center gap-2">
        <span class="size-2.5 rounded-sm" :style="{ background: s.color }" />
        <span class="flex-1">{{ s.label }}</span>
        <strong>{{ s.value }}</strong>
        <span class="w-8 text-right text-[11px] text-muted">{{ total ? Math.round((s.value / total) * 100) : 0 }}%</span>
      </li>
    </ul>
  </div>
</template>
