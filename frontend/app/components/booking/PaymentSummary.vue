<script setup lang="ts">
import type { QuoteLine } from '~/types/api'

defineProps<{
  lines: QuoteLine[]
  gardenTotal: number
  venuesTotal: number
  total: number
  paid?: { reference: string } | null
}>()
</script>

<template>
  <div class="card p-5">
    <p class="label-caps">Payment summary</p>
    <ul class="mt-3 space-y-1.5 text-[13px]">
      <li v-for="line in lines" :key="`${line.venue}${line.category}${line.nationality}`" class="flex justify-between gap-3">
        <span class="text-muted">{{ line.venue_name }} · {{ line.category }}<template v-if="line.nationality === 'foreign'"> (non-Indian)</template> × {{ line.qty }}</span>
        <span class="font-medium">{{ formatInr(line.total_inr) }}</span>
      </li>
    </ul>
    <div class="mt-3 space-y-1.5 border-t border-line pt-3 text-[13px]">
      <p class="flex justify-between"><span class="text-muted">Garden &amp; campus pass</span><span>{{ formatInr(gardenTotal) }}</span></p>
      <p class="flex justify-between"><span class="text-muted">Venue admissions</span><span>{{ formatInr(venuesTotal) }}</span></p>
    </div>
    <div class="mt-4 flex items-center justify-between rounded-xl bg-linear-to-r from-primary-soft to-surface-alt px-4 py-3">
      <div>
        <p v-if="paid" class="flex items-center gap-2"><UiStatusBadge status="paid" /><span class="font-mono text-[11px] text-muted">{{ paid.reference }}</span></p>
        <template v-else>
          <p class="label-caps !text-primary">Amount payable</p>
          <p class="text-[11px] text-muted">All taxes included</p>
        </template>
      </div>
      <p class="font-display text-3xl font-bold">{{ formatInr(total) }}</p>
    </div>
  </div>
</template>
