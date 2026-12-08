<script setup lang="ts">
import type { Booking, BookingSummary, DataResponse, Paginated } from '~/types/api'

definePageMeta({ layout: 'admin', middleware: 'staff', roles: ['admin', 'superadmin'] })
useSeoMeta({ title: 'Bookings', robots: 'noindex' })

const api = useApi()
const route = useRoute()
const router = useRouter()
const { filters, page, query } = useListFilters({ search: '', status: '', venue: '' })

const { data, status } = await useAsyncData('admin-bookings', () => api<Paginated<BookingSummary>>('/admin/bookings', { query: query.value }), { watch: [query], server: false })

const statusOptions = [
  { value: '', label: 'All statuses' },
  { value: 'confirmed', label: 'Confirmed' },
  { value: 'completed', label: 'Completed' },
  { value: 'expired', label: 'Expired' },
  { value: 'cancelled', label: 'Cancelled' },
]
const catalog = useVenueCatalog()
const venueOptions = computed(() => [{ value: '', label: 'All venues' }, ...catalog.options])

// Detail modal (?ref=MHM-XXXX-XXXX)
const selectedRef = computed(() => (typeof route.query.ref === 'string' ? route.query.ref : null))
const detail = ref<Booking | null>(null)
const loadingDetail = ref(false)
const modalOpen = computed({
  get: () => !!selectedRef.value,
  set: (open) => { if (!open) router.replace({ query: { ...route.query, ref: undefined } }) },
})
watch(selectedRef, async (ref) => {
  detail.value = null
  if (!ref) return
  loadingDetail.value = true
  try {
    detail.value = (await api<DataResponse<Booking>>(`/admin/bookings/${ref}`)).data
  }
  finally {
    loadingDetail.value = false
  }
}, { immediate: true })

const open = (reference: string) => router.replace({ query: { ...route.query, ref: reference } })
</script>

<template>
  <div class="space-y-4">
    <div class="card grid gap-3 p-4 sm:grid-cols-[1fr_11rem_11rem]">
      <UiFormField label="Search">
        <UiInput v-model="filters.search" icon="lucide:search" placeholder="Reference, name, e-mail, mobile or barcode…">
          <template v-if="filters.search" #suffix>
            <button type="button" aria-label="Clear" @click="filters.search = ''"><Icon name="lucide:x" class="size-4 text-muted" /></button>
          </template>
        </UiInput>
      </UiFormField>
      <UiFormField label="Status"><UiSelect v-model="filters.status" :options="statusOptions" /></UiFormField>
      <UiFormField label="Venue"><UiSelect v-model="filters.venue" :options="venueOptions" /></UiFormField>
    </div>

    <div class="card overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full min-w-[46rem] text-left text-[13px]">
          <thead class="border-b border-line bg-cream/60">
            <tr class="label-caps [&>th]:px-4 [&>th]:py-3">
              <th>Reference</th><th>Visitor</th><th>Visit date</th><th>Places</th><th class="text-center">Guests</th><th class="text-right">Amount</th><th>Status</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-line" :class="{ 'opacity-60': status === 'pending' }">
            <tr v-for="b in data?.data" :key="b.reference" class="cursor-pointer transition hover:bg-cream/50 [&>td]:px-4 [&>td]:py-3" @click="open(b.reference)">
              <td><p class="font-mono text-[12px] font-semibold">{{ b.reference }}</p><p class="text-[11px] text-muted">{{ formatDateTime(b.created_at) }}</p></td>
              <td><p class="font-medium">{{ b.visitor?.name }}</p><p class="text-[11px] text-muted">{{ b.visitor?.email }}</p></td>
              <td>{{ formatShortDate(b.visit_date) }}</td>
              <td><div class="flex gap-1"><UiVenueChip v-for="v in b.venues" :key="v.slug" :slug="v.slug" icon-only /></div></td>
              <td class="text-center">{{ b.guests }}</td>
              <td class="text-right font-semibold">{{ formatInr(b.total_inr) }}</td>
              <td><UiStatusBadge :status="b.status" /></td>
            </tr>
          </tbody>
        </table>
      </div>
      <UiLoadingState v-if="!data && status === 'pending'" />
      <UiEmptyState v-else-if="data && !data.data.length" icon="lucide:search-x" title="No bookings match" body="Try a different search or filter." />
      <AdminPagination v-if="data" :meta="data.meta" @page="page = $event" />
    </div>

    <UiModal v-model:open="modalOpen" :title="`Booking ${selectedRef}`" :subtitle="detail?.contact.name" width="xl">
      <UiLoadingState v-if="loadingDetail || !detail" />
      <div v-else class="space-y-4">
        <div class="grid gap-2 sm:grid-cols-4">
          <div
v-for="stat in [
            { label: 'Visit date', value: formatLongDate(detail.visit_date) },
            { label: 'Booked on', value: formatDateTime(detail.created_at) },
            { label: 'Total paid', value: formatInr(detail.total_inr) },
            { label: 'Payment ref', value: detail.payment?.reference ?? '—' },
          ]" :key="stat.label" class="rounded-xl bg-cream/70 p-3 ring-1 ring-line">
            <p class="label-caps">{{ stat.label }}</p>
            <p class="mt-1 truncate text-[13px] font-semibold">{{ stat.value }}</p>
          </div>
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
          <div class="rounded-xl p-4 ring-1 ring-line">
            <p class="label-caps">Contact</p>
            <ul class="mt-2 space-y-1 text-[13px]">
              <li class="flex items-center gap-2"><Icon name="lucide:user" class="size-3.5 text-muted" />{{ detail.contact.name }}</li>
              <li class="flex items-center gap-2"><Icon name="lucide:mail" class="size-3.5 text-muted" />{{ detail.contact.email }}</li>
              <li class="flex items-center gap-2"><Icon name="lucide:phone" class="size-3.5 text-muted" />{{ detail.contact.mobile }}</li>
              <li class="flex items-center gap-2"><Icon name="lucide:map-pin" class="size-3.5 text-muted" />{{ [detail.contact.city_name, detail.contact.state, detail.contact.country].filter(Boolean).join(', ') }}</li>
            </ul>
          </div>
          <div class="rounded-xl p-4 ring-1 ring-line">
            <p class="label-caps">Delivery</p>
            <ul class="mt-2 space-y-1.5 text-[13px]">
              <li v-for="d in detail.deliveries" :key="d.channel" class="flex items-center justify-between">
                <span>{{ d.channel === 'email' ? 'E-mail' : 'SMS' }}</span>
                <UiPill :tone="d.status === 'sent' ? 'green' : d.status === 'failed' ? 'red' : 'amber'" icon="lucide:check">{{ d.sent_at ? formatDateTime(d.sent_at) : d.status }}</UiPill>
              </li>
            </ul>
            <p class="label-caps mt-3">Places</p>
            <div class="mt-1.5 flex flex-wrap gap-1"><UiVenueChip v-for="v in detail.venues" :key="v.slug" :slug="v.slug" /></div>
          </div>
        </div>
        <p class="label-caps">Tickets · {{ detail.tickets.length }}</p>
        <div class="grid gap-3 sm:grid-cols-2">
          <TicketCard v-for="t in detail.tickets" :key="t.code" :ticket="t" show-booking />
        </div>
      </div>
    </UiModal>
  </div>
</template>
