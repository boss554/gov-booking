<script setup lang="ts">
const props = defineProps<{ slug: string, label?: string, iconOnly?: boolean }>()
const style = computed(() => venueStyle(props.slug))
</script>

<template>
  <span
    class="inline-flex items-center gap-1 rounded-full font-semibold ring-1 ring-inset"
    :class="[style.chip, iconOnly ? 'size-6 justify-center' : 'px-2 py-0.5 text-[11px]']"
    :title="label ?? style.short"
  >
    <Icon :name="style.icon" class="size-3" />
    <span v-if="!iconOnly">{{ label ?? style.short }}</span>
  </span>
</template>
