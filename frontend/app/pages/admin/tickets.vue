<script setup lang="ts">
import type { Paginated, TicketSummary } from '~/types/api'

definePageMeta({ layout: 'admin', middleware: 'staff', roles: ['admin', 'superadmin'] })
useSeoMeta({ title: 'Tickets', robots: 'noindex' })

const api = useApi()
const { filters, page, query } = useListFilters({ search: '', date: '', status: '', venue: '' })
const { data, status } = await useAsyncData('admin-tickets', () => api<Paginated<TicketSummary>>('/admin/tickets', { query: query.value }), { watch: [query], server: false })

const statusOptions = [
  { value: '', label: 'All statuses' },
  { value: 'active', label: 'Active' },
  { value: 'partly_used', label: 'Partly used' },
  { value: 'fully_used', label: 'Fully used' },
  { value: 'expired', label: 'Expired' },
  { value: 'cancelled', label: 'Cancelled' },
]
const catalog = useVenueCatalog()
const venueOptions = computed(() => [{ value: '', label: 'All venues' }, ...catalog.options])
</script>

<template>
  <div class="space-y-4">
    <div class="card grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1fr]">
      <UiFormField label="Search">
        <UiInput v-model="filters.search" icon="lucide:search" placeholder="Barcode, ticket ref or name…" />
      </UiFormField>
      <UiFormField label="Visit date"><UiInput v-model="filters.date" type="date" icon="lucide:calendar" /></UiFormField>
      <UiFormField label="Status"><UiSelect v-model="filters.status" :options="statusOptions" /></UiFormField>
      <UiFormField label="Venue"><UiSelect v-model="filters.venue" :options="venueOptions" /></UiFormField>
    </div>

    <div class="card overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full min-w-[46rem] text-left text-[13px]">
          <thead class="border-b border-line bg-cream/60">
            <tr class="label-caps [&>th]:px-4 [&>th]:py-3"><th>Barcode</th><th>Visitor</th><th>Visit date</th><th>Access</th><th>Library rooms</th><th>Status</th></tr>
          </thead>
          <tbody class="divide-y divide-line" :class="{ 'opacity-60': status === 'pending' }">
            <tr v-for="t in data?.data" :key="t.code" class="[&>td]:px-4 [&>td]:py-3">
              <td><p class="font-mono text-[12px] font-semibold">{{ t.code_display }}</p><p class="font-mono text-[10px] text-muted">{{ t.short_ref }}</p></td>
              <td><p class="font-medium">{{ t.holder_name }}</p><p class="text-[11px] text-muted">{{ categoryLabel(t.category) }} · {{ nationalityLabel(t.nationality, true) }}</p></td>
              <td>{{ formatShortDate(t.visit_date) }}</td>
              <td>
                <div v-if="t.venues.length" class="flex gap-1"><UiVenueChip v-for="v in t.venues" :key="v" :slug="v" icon-only /></div>
                <span v-else class="text-[11px] text-muted">Garden only</span>
              </td>
              <td>
                <div v-if="t.library" class="w-24">
                  <p class="text-[11px] font-semibold">{{ t.library.visited }}/{{ t.library.total }}</p>
                  <div class="mt-1 h-1 rounded-full bg-line"><div class="h-full rounded-full bg-gold-500" :style="{ width: `${(t.library.visited / t.library.total) * 100}%` }" /></div>
                </div>
                <span v-else class="text-muted">—</span>
              </td>
              <td><UiStatusBadge :status="t.status" /></td>
            </tr>
          </tbody>
        </table>
      </div>
      <UiLoadingState v-if="!data && status === 'pending'" />
      <UiEmptyState v-else-if="data && !data.data.length" icon="lucide:search-x" title="No tickets match" />
      <AdminPagination v-if="data" :meta="data.meta" @page="page = $event" />
    </div>
  </div>
</template>
