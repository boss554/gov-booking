<script setup lang="ts">
defineProps<{ rooms: { number: number, state: 'done' | 'inside' | 'open' }[], completed: number, total: number, dark?: boolean }>()
</script>

<template>
  <div>
    <div class="mb-1.5 flex justify-between text-[10px] font-semibold tracking-wider" :class="dark ? 'text-white/50' : 'text-muted'">
      <span>CHAMBERS</span><span>{{ completed }} of {{ total }} visited</span>
    </div>
    <div class="grid grid-cols-6 gap-1">
      <span
        v-for="room in rooms" :key="room.number"
        class="flex h-7 items-center justify-center rounded-md text-[11px] font-semibold ring-1 transition"
        :class="room.state === 'done'
          ? 'bg-success-soft text-success ring-success/30'
          : room.state === 'inside'
            ? 'bg-primary text-white ring-primary'
            : dark ? 'bg-white/5 text-white/50 ring-white/10' : 'bg-white text-muted ring-line'"
      >
        <Icon v-if="room.state === 'done'" name="lucide:check" class="size-3.5" />
        <template v-else>{{ room.number }}</template>
      </span>
    </div>
    <div class="mt-2 h-1 overflow-hidden rounded-full" :class="dark ? 'bg-white/10' : 'bg-line'">
      <div class="h-full rounded-full bg-linear-to-r from-primary to-primary-hover transition-all duration-500" :style="{ width: `${(completed / total) * 100}%` }" />
    </div>
  </div>
</template>
