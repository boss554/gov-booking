<script setup lang="ts">
defineProps<{ step: number }>()
const steps = ['Date & places', 'Visitors', 'Your details', 'Review & pay']
</script>

<template>
  <ol class="flex items-center" aria-label="Booking progress">
    <template v-for="(label, i) in steps" :key="label">
      <li class="flex items-center gap-2" :aria-current="step === i + 1 ? 'step' : undefined">
        <span
          class="flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-semibold transition duration-300"
          :class="step > i + 1 ? 'bg-success text-white' : step === i + 1 ? 'bg-linear-to-b from-primary-light to-primary text-white shadow-[0_0_0_4px_rgb(132_95_66/0.18)]' : 'bg-white text-muted ring-1 ring-line'"
        >
          <Icon v-if="step > i + 1" name="lucide:check" class="size-4" />
          <template v-else>{{ i + 1 }}</template>
        </span>
        <span class="hidden text-[13px] font-medium sm:inline" :class="step >= i + 1 ? 'text-ink' : 'text-muted'">{{ label }}</span>
      </li>
      <li v-if="i < steps.length - 1" class="mx-2 h-px flex-1 bg-line" aria-hidden="true">
        <span class="block h-px bg-success transition-all duration-500" :style="{ width: step > i + 1 ? '100%' : '0%' }" />
      </li>
    </template>
  </ol>
</template>
