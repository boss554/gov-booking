<script setup lang="ts" generic="T extends string">
defineProps<{
  options: { value: T, label: string, icon?: string }[]
  dark?: boolean
  size?: 'sm' | 'md'
}>()
const model = defineModel<T>({ required: true })
</script>

<template>
  <div class="inline-flex rounded-xl p-1" :class="dark ? 'bg-white text-secondary-950' : 'border border-line bg-[#f3efe6]'" role="radiogroup">
    <button
      v-for="option in options"
      :key="option.value"
      type="button"
      role="radio"
      :aria-checked="model === option.value"
      class="inline-flex items-center gap-1.5 rounded-lg font-medium transition"
      :class="[
        size === 'sm' ? 'px-2.5 py-1 text-xs' : 'px-3.5 py-1.5 text-sm',
        model === option.value ? (dark ? 'bg-[#eef0f5] text-secondary-950 shadow-sm' : 'bg-white text-ink shadow-sm') : 'text-muted hover:text-ink',
      ]"
      @click="model = option.value"
    >
      <Icon v-if="option.icon" :name="option.icon" class="size-3.5" />
      {{ option.label }}
    </button>
  </div>
</template>
