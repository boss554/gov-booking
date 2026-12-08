<script setup lang="ts">
import type { TicketDetail } from '~/types/api'

defineProps<{ history: TicketDetail['history'] }>()
</script>

<template>
  <ol class="relative space-y-4 before:absolute before:top-2 before:bottom-2 before:left-3.5 before:w-px before:bg-line">
    <li v-for="(event, i) in history" :key="i" class="relative flex gap-3">
      <span
        class="z-10 flex size-7 shrink-0 items-center justify-center rounded-full bg-white ring-1"
        :class="event.direction === 'entry' ? 'text-success ring-success/40' : 'text-muted ring-line'"
      >
        <Icon :name="event.direction === 'entry' ? 'lucide:log-in' : 'lucide:log-out'" class="size-3.5" />
      </span>
      <div>
        <p class="text-[13px] font-medium">{{ event.label }}</p>
        <p class="text-[11px] text-muted">{{ formatDateTime(event.at) }}</p>
      </div>
    </li>
  </ol>
</template>
