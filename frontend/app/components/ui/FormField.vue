<script setup lang="ts">
defineProps<{
  label?: string
  required?: boolean
  error?: string | null
  hint?: string
  for?: string
}>()
</script>

<template>
  <div class="min-w-0">
    <label v-if="label" :for="$props.for" class="mb-1.5 block text-[13px] font-medium text-ink">
      {{ label }}<span v-if="required" class="text-danger"> *</span>
    </label>
    <slot />
    <p v-if="error" class="mt-1.5 text-xs text-danger" role="alert">{{ error }}</p>
    <p v-else-if="hint" class="mt-1.5 text-xs text-muted">{{ hint }}</p>
  </div>
</template>
