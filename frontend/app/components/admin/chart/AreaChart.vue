<script setup lang="ts">
import { THEME_FALLBACKS, getThemeVar } from '~/utils/theme'

/** Hand-drawn SVG line/area chart with a hover tooltip. */
const props = withDefaults(defineProps<{
  points: { label: string, value: number }[]
  color?: string
  format?: (v: number) => string
  height?: number
}>(), { color: THEME_FALLBACKS.primary, height: 150, format: (v: number) => String(v) })

const resolvedColor = computed(() => props.color || getThemeVar('--theme-primary', THEME_FALLBACKS.primary))

const W = 600
const pad = { top: 10, bottom: 4 }
const hover = ref<number | null>(null)
const svg = ref<SVGSVGElement>()

const max = computed(() => Math.max(1, ...props.points.map(p => p.value)))
const coords = computed(() => props.points.map((p, i) => ({
  x: props.points.length > 1 ? (i / (props.points.length - 1)) * W : W / 2,
  y: pad.top + (1 - p.value / max.value) * (props.height - pad.top - pad.bottom),
})))

/** Smooth path through the points (monotone-ish cubic curve). */
const line = computed(() => coords.value.reduce((d, c, i, all) => {
  if (i === 0) return `M${c.x},${c.y}`
  const prev = all[i - 1]!
  const mx = (prev.x + c.x) / 2
  return `${d} C${mx},${prev.y} ${mx},${c.y} ${c.x},${c.y}`
}, ''))
const area = computed(() => `${line.value} L${W},${props.height} L0,${props.height} Z`)
const gradientId = `grad-${useId()}`

function onMove(event: MouseEvent) {
  const rect = svg.value!.getBoundingClientRect()
  const x = ((event.clientX - rect.left) / rect.width) * W
  let best = 0
  coords.value.forEach((c, i) => { if (Math.abs(c.x - x) < Math.abs(coords.value[best]!.x - x)) best = i })
  hover.value = best
}
</script>

<template>
  <div class="relative">
    <svg ref="svg" :viewBox="`0 0 ${W} ${height}`" class="w-full overflow-visible" :style="{ height: `${height}px` }" preserveAspectRatio="none" @mousemove="onMove" @mouseleave="hover = null">
      <defs>
        <linearGradient :id="gradientId" x1="0" x2="0" y1="0" y2="1">
          <stop offset="0%" :stop-color="resolvedColor" stop-opacity="0.28" />
          <stop offset="100%" :stop-color="resolvedColor" stop-opacity="0" />
        </linearGradient>
      </defs>
      <line v-for="i in 3" :key="i" x1="0" :x2="W" :y1="(height / 4) * i" :y2="(height / 4) * i" stroke="var(--theme-line)" stroke-dasharray="4 6" vector-effect="non-scaling-stroke" />
      <path :d="area" :fill="`url(#${gradientId})`" />
      <path :d="line" fill="none" :stroke="resolvedColor" stroke-width="2.5" vector-effect="non-scaling-stroke" stroke-linecap="round" />
      <line v-if="hover !== null" :x1="coords[hover]!.x" :x2="coords[hover]!.x" y1="0" :y2="height" stroke="var(--theme-ink)" stroke-opacity="0.25" stroke-dasharray="3 4" vector-effect="non-scaling-stroke" />
    </svg>
    <div
      v-if="hover !== null"
      class="pointer-events-none absolute -translate-x-1/2 -translate-y-full rounded-md bg-secondary-950 px-2 py-1 text-[10px] whitespace-nowrap text-white"
      :style="{ left: `${(coords[hover]!.x / W) * 100}%`, top: `${coords[hover]!.y - 6}px` }"
    >
      <strong>{{ format(points[hover]!.value) }}</strong> <span class="text-white/60">{{ points[hover]!.label }}</span>
    </div>
    <div class="mt-2 flex justify-between text-[10px] text-muted">
      <span>{{ points[0]?.label }}</span><span>{{ points.at(-1)?.label }}</span>
    </div>
  </div>
</template>
