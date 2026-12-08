<script setup lang="ts">
const props = defineProps<{ status: string }>()

const map: Record<string, { label: string, tone: 'green' | 'red' | 'blue' | 'amber' | 'neutral' | 'gold' }> = {
  confirmed: { label: 'Confirmed', tone: 'green' },
  completed: { label: 'Completed', tone: 'blue' },
  expired: { label: 'Expired', tone: 'amber' },
  cancelled: { label: 'Cancelled', tone: 'red' },
  active: { label: 'Active', tone: 'green' },
  partly_used: { label: 'Partly used', tone: 'blue' },
  fully_used: { label: 'Fully used', tone: 'neutral' },
  paid: { label: 'Paid', tone: 'green' },
  refunded: { label: 'Refunded', tone: 'amber' },
}
const entry = computed(() => map[props.status] ?? { label: props.status, tone: 'neutral' as const })
</script>

<template>
  <UiPill :tone="entry.tone">{{ entry.label }}</UiPill>
</template>
