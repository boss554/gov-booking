<script setup lang="ts">
import type { StyleValue } from 'vue'

defineOptions({ inheritAttrs: false })

const props = defineProps<{
  icon?: string
  prefix?: string
  error?: boolean
  mono?: boolean
  dark?: boolean
}>()

const model = defineModel<string | number | null>()
const attrs = useAttrs()
const rootStyle = computed(() => attrs.style as StyleValue)
const inputAttrs = computed(() => {
  const { class: _class, style: _style, ...rest } = attrs
  return rest
})
const input = ref<HTMLInputElement>()
defineExpose({ focus: () => input.value?.focus(), el: input })

const shell = computed(() => [
  'flex h-11 items-center gap-2 rounded-control border px-3 transition focus-within:ring-2',
  props.dark
    ? 'border-white/10 bg-secondary-900 text-white focus-within:border-primary-light/70 focus-within:ring-primary/25'
    : props.error
      ? 'border-danger/60 bg-white focus-within:ring-danger/15'
      : 'border-line bg-white focus-within:border-primary focus-within:ring-primary/20',
])
</script>

<template>
  <div :class="[shell, attrs.class]" :style="rootStyle">
    <Icon v-if="icon" :name="icon" class="size-4 shrink-0 text-muted" />
    <span v-if="prefix" class="text-sm text-muted">{{ prefix }}</span>
    <input
      ref="input"
      v-model="model"
      v-bind="inputAttrs"
      :aria-invalid="error || undefined"
      class="h-full min-w-0 flex-1 bg-transparent text-sm outline-none placeholder:text-muted/70"
      :class="{ 'font-mono tracking-wide': mono }"
    >
    <slot name="suffix" />
  </div>
</template>
