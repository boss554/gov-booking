<script setup lang="ts" generic="T extends string">
defineProps<{ tabs: { value: T, label: string, icon?: string, count?: number }[] }>()
const model = defineModel<T>({ required: true })
</script>

<template>
  <div class="flex gap-1 overflow-x-auto border-b border-line" role="tablist">
    <button
      v-for="tab in tabs"
      :key="tab.value"
      type="button"
      role="tab"
      :aria-selected="model === tab.value"
      class="-mb-px inline-flex items-center gap-2 border-b-2 px-3 py-2.5 text-sm font-medium whitespace-nowrap transition"
      :class="model === tab.value ? 'border-primary text-primary-hover' : 'border-transparent text-muted hover:text-ink'"
      @click="model = tab.value"
    >
      <Icon v-if="tab.icon" :name="tab.icon" class="size-4" />
      {{ tab.label }}
      <span v-if="tab.count !== undefined" class="rounded-md bg-black/5 px-1.5 py-0.5 text-[11px] text-muted">{{ tab.count }}</span>
    </button>
  </div>
</template>
