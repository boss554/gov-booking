<script setup lang="ts">
import JsBarcode from 'jsbarcode'
import { THEME_FALLBACKS, getThemeVar } from '~/utils/theme'

/** Code 128 barcode drawn in the browser from the ticket code. */
const props = withDefaults(defineProps<{ value: string, height?: number, dark?: boolean }>(), { height: 64 })
const svg = ref<SVGSVGElement>()

function draw() {
  if (!svg.value) return
  JsBarcode(svg.value, props.value, {
    format: 'CODE128',
    displayValue: false,
    height: props.height,
    width: 2,
    margin: 0,
    background: 'transparent',
    lineColor: props.dark ? '#ffffff' : getThemeVar('--theme-secondary-950', THEME_FALLBACKS.secondary950),
  })
}

onMounted(draw)
watch(() => props.value, draw)
</script>

<template>
  <svg ref="svg" class="h-auto w-full" :aria-label="`Barcode ${value}`" role="img" preserveAspectRatio="none" :style="{ height: `${height}px` }" />
</template>
