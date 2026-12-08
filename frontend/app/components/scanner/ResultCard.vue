<script setup lang="ts">
import type { ScanDecision } from '~/types/api'

const props = defineProps<{ decision: ScanDecision }>()
const allowed = computed(() => props.decision.result === 'allowed')
const kicker = computed(() => {
  if (!allowed.value) return props.decision.direction === 'exit' ? 'EXIT DENIED' : 'ENTRY DENIED'
  return props.decision.direction === 'exit' ? 'EXIT RECORDED' : 'ENTRY ALLOWED'
})
const venue = computed(() => props.decision.ticket?.this_venue)
const venueStateLabel: Record<string, string> = { pending: 'Pending', inside: 'Inside', completed: 'Completed' }
</script>

<template>
  <div
    :key="decision.scanned_at"
    class="animate-scan-pop rounded-2xl border p-5 shadow-[0_0_40px_-10px]"
    :class="allowed
      ? 'border-success/60 bg-linear-to-br from-success-dark to-success-darker shadow-success/40'
      : 'border-danger/60 bg-linear-to-br from-danger-dark to-danger-darker shadow-danger/40'"
    role="status" aria-live="assertive"
  >
    <div class="flex items-start gap-4">
      <UiIconTile :icon="allowed ? 'lucide:check' : 'lucide:x'" :tone="allowed ? 'green' : 'red'" size="lg" />
      <div class="min-w-0 flex-1">
        <p class="text-[10px] font-semibold tracking-[0.2em] text-white/60">{{ kicker }}</p>
        <p class="font-display text-2xl leading-tight font-bold">{{ decision.title }}</p>
        <p class="mt-1 text-[13px] text-white/80">{{ decision.message }}</p>
        <p v-if="decision.hint && !allowed" class="text-[11px] text-white/50">{{ decision.hint }}</p>
      </div>
      <div class="hidden text-right sm:block">
        <p class="font-mono text-[11px] tracking-wider text-white/70">{{ decision.code_display }}</p>
        <p class="text-[10px] text-white/40">{{ formatTime(decision.scanned_at, true) }}</p>
      </div>
    </div>

    <template v-if="decision.ticket">
      <div class="mt-4 grid gap-3 border-t border-white/10 pt-4 sm:grid-cols-2">
        <div class="rounded-xl bg-black/20 p-3">
          <p class="text-[10px] font-semibold tracking-[0.15em] text-white/50">TICKET</p>
          <p class="mt-1 text-sm font-semibold">{{ categoryLabel(decision.ticket.category) }} · {{ nationalityLabel(decision.ticket.nationality, true) }}</p>
          <p class="font-mono text-[10px] text-white/50">{{ decision.ticket.short_ref }}</p>
        </div>
        <div class="rounded-xl bg-black/20 p-3">
          <template v-if="venue?.rooms">
            <p class="text-[10px] font-semibold tracking-[0.15em] text-white/50">LIBRARY PROGRESS</p>
            <p class="mt-1 mb-2 text-sm font-semibold">{{ venue.rooms_completed }} of {{ venue.rooms_total }} rooms visited</p>
            <div class="grid grid-cols-6 gap-1">
              <span
                v-for="room in venue.rooms" :key="room.number"
                class="flex h-5 items-center justify-center rounded text-[10px] font-semibold"
                :class="room.state === 'done' ? 'bg-success text-white' : room.state === 'inside' ? 'bg-primary text-white' : 'bg-white/10 text-white/60'"
              >{{ room.number }}</span>
            </div>
          </template>
          <template v-else>
            <p class="text-[10px] font-semibold tracking-[0.15em] text-white/50">THIS VENUE</p>
            <p class="mt-1 text-sm font-semibold">{{ venue ? venueStateLabel[venue.state] : 'Not booked' }}</p>
          </template>
        </div>
      </div>
      <div class="mt-3">
        <p class="text-[10px] font-semibold tracking-[0.15em] text-white/50">ALL ACCESS ON THIS TICKET</p>
        <div class="mt-1.5 flex flex-wrap gap-1.5">
          <span
            v-for="a in decision.ticket.access" :key="a.venue"
            class="inline-flex items-center gap-1 rounded-md px-2 py-1 text-[11px] font-medium"
            :class="a.venue === decision.venue ? 'bg-primary text-secondary-950' : 'bg-white/10 text-white/75'"
          >
            <Icon :name="venueStyle(a.venue).icon" class="size-3" />
            {{ a.rooms_total ? `${a.name} ${a.rooms_completed}/${a.rooms_total}` : a.name }}
          </span>
        </div>
      </div>
    </template>
  </div>
</template>
