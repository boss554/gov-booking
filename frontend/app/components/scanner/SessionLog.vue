<script setup lang="ts">
import type { ScanDecision } from '~/types/api'

const props = defineProps<{ entries: ScanDecision[] }>()
defineEmits<{ clear: [] }>()
const allowed = computed(() => props.entries.filter(e => e.result === 'allowed').length)
</script>

<template>
  <aside class="flex flex-col rounded-2xl border border-white/10 bg-secondary-900">
    <header class="flex items-center justify-between border-b border-white/10 px-4 py-3">
      <div>
        <p class="font-display text-sm font-bold">This session</p>
        <p class="text-[11px] text-white/50">{{ allowed }} allowed · {{ entries.length - allowed }} denied</p>
      </div>
      <button v-if="entries.length" type="button" class="text-[11px] text-white/50 hover:text-white" @click="$emit('clear')">Clear</button>
    </header>
    <TransitionGroup tag="ul" class="max-h-[32rem] flex-1 space-y-2 overflow-y-auto p-3" enter-active-class="transition duration-200" enter-from-class="-translate-y-2 opacity-0">
      <li
        v-for="entry in entries" :key="entry.scanned_at + entry.code_display"
        class="flex gap-2.5 rounded-xl p-2.5 ring-1"
        :class="entry.result === 'allowed' ? 'bg-success/10 ring-success/25' : 'bg-danger/10 ring-danger/25'"
      >
        <span class="flex size-6 shrink-0 items-center justify-center rounded-md" :class="entry.result === 'allowed' ? 'bg-success' : 'bg-danger'">
          <Icon :name="entry.result === 'allowed' ? (entry.direction === 'exit' ? 'lucide:log-out' : 'lucide:log-in') : 'lucide:x'" class="size-3.5" />
        </span>
        <div class="min-w-0">
          <p class="truncate text-[12px] font-semibold">{{ entry.ticket?.holder_name ?? entry.code_display }}</p>
          <p class="line-clamp-2 text-[11px] text-white/60">{{ entry.message }}</p>
          <p class="text-[10px] text-white/35">{{ formatTime(entry.scanned_at, true) }}</p>
        </div>
      </li>
      <li v-if="!entries.length" key="empty" class="py-8 text-center text-[12px] text-white/40">Scans from this shift appear here.</li>
    </TransitionGroup>
    <p class="m-3 mt-0 rounded-lg bg-white/5 py-1.5 text-center text-[10px] text-white/40">
      <Icon name="lucide:shield-check" class="mr-1 inline size-3" />Every scan is logged for audit
    </p>
  </aside>
</template>
