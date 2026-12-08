<script setup lang="ts">
import type { BookingSummary, DataResponse, Ticket, WalletResponse } from '~/types/api'

definePageMeta({ middleware: 'visitor' })
useSeoMeta({ title: 'My tickets', robots: 'noindex' })

type Tab = 'upcoming' | 'live' | 'history'
const route = useRoute()
const router = useRouter()
const auth = useVisitorAuth()
const toast = useToast()
const { ask } = useConfirm()
const api = useApi()

const tab = ref<Tab>((['upcoming', 'live', 'history'] as const).find(t => t === route.query.tab) ?? 'upcoming')
watch(tab, t => router.replace({ query: { ...route.query, tab: t } }))

const { data: upcoming, refresh: refreshUpcoming, status, error: loadError } = await useAsyncData('wallet-upcoming', () => api<WalletResponse>('/bookings', { query: { scope: 'upcoming' } }), { server: false })
const { data: history, refresh: refreshHistory } = await useAsyncData('wallet-history', () => api<WalletResponse>('/bookings', { query: { scope: 'history' } }), { server: false, lazy: true })
const { data: live, refresh: refreshLive } = await useAsyncData('wallet-live', () => api<DataResponse<Ticket[]>>('/tickets', { query: { live: 1 } }), { server: false, lazy: true, transform: r => r.data })

const counts = computed(() => upcoming.value?.meta.counts ?? { upcoming: 0, live_tickets: 0, history: 0 })
const total = computed(() => counts.value.upcoming + counts.value.history)
const tabs = computed(() => [
  { value: 'upcoming' as const, label: 'Upcoming', icon: 'lucide:calendar', count: counts.value.upcoming },
  { value: 'live' as const, label: 'Live tickets', icon: 'lucide:ticket', count: counts.value.live_tickets },
  { value: 'history' as const, label: 'History', icon: 'lucide:history', count: counts.value.history },
])

async function cancel(booking: BookingSummary) {
  const ok = await ask({
    title: 'Cancel this booking?',
    message: `Booking ${booking.reference} for ${formatLongDate(booking.visit_date)} will be cancelled and all its tickets voided. This cannot be undone.`,
    confirmLabel: 'Yes, cancel it',
    cancelLabel: 'Keep booking',
    danger: true,
  })
  if (!ok) return
  try {
    await api(`/bookings/${booking.reference}/cancel`, { method: 'POST' })
    toast.success('Booking cancelled', 'Its tickets can no longer be scanned.')
    await Promise.all([refreshUpcoming(), refreshHistory(), refreshLive()])
  }
  catch (error) {
    toast.error('Could not cancel', toApiError(error).message)
  }
}

const heading = computed(() => (auth.displayName ? `${auth.displayName}'s tickets` : 'My tickets'))
</script>

<template>
  <div class="container-page py-10">
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 class="font-display text-4xl font-bold">{{ heading }}</h1>
        <p class="mt-1 text-[13px] text-muted">{{ auth.visitor?.mobile }} · {{ total }} booking{{ total === 1 ? '' : 's' }}</p>
      </div>
      <UiButton to="/book" icon="lucide:plus">New booking</UiButton>
    </div>

    <UiTabs v-model="tab" :tabs="tabs" class="mt-6" />

    <div class="mt-5">
      <UiLoadingState v-if="status === 'pending'" label="Loading your bookings…" />
      <UiCallout v-else-if="loadError" tone="error" title="We couldn't load your bookings">
        {{ toApiError(loadError).message }}
        <template #action><UiButton size="sm" variant="secondary" @click="refreshUpcoming()">Try again</UiButton></template>
      </UiCallout>
      <template v-else-if="tab === 'upcoming'">
        <div v-if="upcoming?.data.length" class="space-y-3">
          <TicketBookingCard v-for="b in upcoming.data" :key="b.reference" :booking="b" @cancel="cancel(b)" />
        </div>
        <UiEmptyState v-else icon="lucide:calendar" title="No upcoming visits" body="Book a date and your tickets will appear here.">
          <UiButton to="/book" icon-right="lucide:arrow-right">Book tickets</UiButton>
        </UiEmptyState>
      </template>
      <template v-else-if="tab === 'live'">
        <div v-if="live?.length" class="grid gap-4 sm:grid-cols-2">
          <NuxtLink v-for="t in live" :key="t.code" :to="`/my-tickets/${t.code}`" class="block transition hover:-translate-y-0.5">
            <TicketCard :ticket="t" />
          </NuxtLink>
        </div>
        <UiEmptyState v-else icon="lucide:ticket" title="No live tickets" body="Tickets that are valid today or later show here." />
      </template>
      <template v-else>
        <div v-if="history?.data.length" class="space-y-3">
          <TicketBookingCard v-for="b in history.data" :key="b.reference" :booking="b" />
        </div>
        <UiEmptyState v-else title="Nothing in your history yet" body="Past and cancelled bookings collect here." />
      </template>
    </div>
  </div>
</template>
