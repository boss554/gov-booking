<script setup lang="ts">
withDefaults(defineProps<{ light?: boolean, tile?: 'dark' | 'gold', compact?: boolean, small?: boolean }>(), { tile: 'dark' })
</script>

<template>
  <span class="inline-flex items-center gap-2.5">
    <span
      class="flex shrink-0 items-center justify-center rounded-xl shadow-sm"
      :class="[small ? 'size-8' : 'size-9', tile === 'gold' ? 'bg-linear-to-b from-primary-light to-primary text-white' : 'bg-secondary-950 text-primary-light ring-1 ring-white/10']"
    >
      <!-- Original compass-rose mark -->
      <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
        <circle cx="12" cy="12" r="8.5" />
        <path d="M12 4.5 13.6 10.4 19.5 12 13.6 13.6 12 19.5 10.4 13.6 4.5 12 10.4 10.4Z" fill="currentColor" fill-opacity=".25" />
      </svg>
    </span>
    <span v-if="!compact" class="leading-none whitespace-nowrap">
      <span class="block font-display font-bold" :class="[light ? 'text-white' : 'text-ink', small ? 'text-[13px]' : 'text-[15px]']">Maritime Heritage</span>
      <span class="mt-1 block text-[9px] font-semibold tracking-[0.3em] text-primary">MUSEUM</span>
    </span>
  </span>
</template>
