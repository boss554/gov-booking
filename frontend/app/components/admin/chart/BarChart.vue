<script setup lang="ts">
const props = defineProps<{ bars: { label: string, value: number, color: string }[] }>()
const max = computed(() => Math.max(1, ...props.bars.map(b => b.value)))
</script>

<template>
  <div class="flex h-36 items-end gap-3">
    <div v-for="b in bars" :key="b.label" class="flex flex-1 flex-col items-center gap-1.5">
      <span class="text-[11px] font-semibold">{{ b.value }}</span>
      <div class="w-full rounded-t-lg transition-all duration-700" :style="{ height: `${Math.max(4, (b.value / max) * 100)}px`, background: b.color }" />
      <span class="text-[11px] text-muted">{{ b.label }}</span>
    </div>
  </div>
</template>
