<script setup lang="ts">
import type { Paginated, ScanEvent } from '~/types/api'

definePageMeta({ layout: 'admin', middleware: 'staff', roles: ['admin', 'superadmin'] })
useSeoMeta({ title: 'Scan log', robots: 'noindex' })

type ScanPage = Paginated<ScanEvent> & { summary: { on_page: number, allowed: number, denied: number } }

const api = useApi()
const { filters, page, query } = useListFilters({ venue: '', result: '' })
const { data, status } = await useAsyncData('admin-scans', () => api<ScanPage>('/admin/scans', { query: query.value }), { watch: [query], server: false })

const catalog = useVenueCatalog()
const venueOptions = computed(() => [{ value: '', label: 'All venues' }, ...catalog.options])
const resultOptions = [
  { value: '', label: 'All results' },
  { value: 'allowed', label: 'Allowed only' },
  { value: 'denied', label: 'Denied only' },
]
</script>

<template>
  <div class="space-y-4">
    <div class="grid gap-4 sm:grid-cols-3">
      <AdminKpiCard label="Scans on this page" :value="data?.summary.on_page ?? 0" icon="lucide:scan-line" tone="blue" />
      <AdminKpiCard label="Allowed" :value="data?.summary.allowed ?? 0" icon="lucide:check" tone="green" />
      <AdminKpiCard label="Denied" :value="data?.summary.denied ?? 0" icon="lucide:x" tone="red" />
    </div>

    <div class="card grid gap-3 p-4 sm:grid-cols-[12rem_12rem]">
      <UiFormField label="Venue"><UiSelect v-model="filters.venue" :options="venueOptions" /></UiFormField>
      <UiFormField label="Result"><UiSelect v-model="filters.result" :options="resultOptions" /></UiFormField>
    </div>

    <div class="card overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full min-w-[56rem] text-left text-[13px]">
          <thead class="border-b border-line bg-cream/60">
            <tr class="label-caps [&>th]:px-4 [&>th]:py-3"><th>Result</th><th>Visitor / barcode</th><th>Where</th><th>Direction</th><th>Outcome</th><th>Scanned by</th><th class="text-right">When</th></tr>
          </thead>
          <tbody class="divide-y divide-line" :class="{ 'opacity-60': status === 'pending' }">
            <tr v-for="s in data?.data" :key="s.id" class="[&>td]:px-4 [&>td]:py-3">
              <td><UiIconTile :icon="s.result === 'allowed' ? (s.direction === 'exit' ? 'lucide:log-out' : 'lucide:log-in') : 'lucide:x'" :tone="s.result === 'allowed' ? 'green' : 'red'" size="sm" /></td>
              <td><p class="font-medium">{{ s.holder_name ?? 'Unknown' }}</p><p class="font-mono text-[10px] text-muted">{{ s.code_display }}</p></td>
              <td><span class="inline-flex items-center gap-1.5"><UiVenueChip :slug="s.venue.slug" icon-only />{{ venueStyle(s.venue.slug).short }}<template v-if="s.room"> · Room {{ s.room }}</template></span></td>
              <td><UiPill :tone="s.direction === 'entry' ? 'green' : 'neutral'" size="xs" class="capitalize">{{ s.direction }}</UiPill></td>
              <td class="max-w-72"><p class="truncate">{{ s.message }}</p><p v-if="s.reason_label" class="text-[11px] font-semibold text-danger">{{ s.reason_label }}</p></td>
              <td><p>{{ s.scanned_by.name }}</p><p class="text-[10px] text-muted">{{ s.scanned_by.gate_code }}</p></td>
              <td class="text-right whitespace-nowrap text-muted">{{ formatDateTime(s.created_at) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
      <UiLoadingState v-if="!data && status === 'pending'" />
      <UiEmptyState v-else-if="data && !data.data.length" icon="lucide:scan-line" title="No scans recorded" />
      <AdminPagination v-if="data" :meta="data.meta" @page="page = $event" />
    </div>
  </div>
</template>
