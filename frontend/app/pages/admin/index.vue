<script setup lang="ts">
import type { AdminOverview, DataResponse } from '~/types/api'

definePageMeta({ layout: 'admin', middleware: 'staff', roles: ['admin', 'superadmin'] })
useSeoMeta({ title: 'Overview', robots: 'noindex' })

const api = useApi()
const toast = useToast()
const sweeping = ref(false)
const { data, status, refresh } = await useAsyncData('admin-overview', () => api<DataResponse<AdminOverview>>('/admin/overview'), { transform: r => r.data, server: false })

const shortDay = (d: string) => parseDay(d).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', timeZone: 'UTC' })

const catalog = useVenueCatalog()
const venueColor = (slug: string) => VENUE_THEMES[catalog.bySlug(slug)?.theme ?? 'slate'].hex
const stateTones: Record<string, string> = { cancelled: 'cancelled', active: 'active', partly_used: 'partly_used', expired: 'expired', fully_used: 'fully_used' }

async function sweep() {
  sweeping.value = true
  try {
    const { data: r } = await api<DataResponse<{ tickets_expired: number }>>('/admin/expiry-sweep', { method: 'POST' })
    toast.success('Expiry sweep complete', `${r.tickets_expired} ticket(s) expired.`)
    await refresh()
  }
  catch (e) {
    toast.error('Sweep failed', toApiError(e).message)
  }
  finally {
    sweeping.value = false
  }
}
</script>

<template>
  <div>
    <div class="flex flex-wrap items-end justify-between gap-3">
      <div>
        <h2 class="font-display text-2xl font-bold">Today at the museum</h2>
        <p class="text-[13px] text-muted">{{ data ? formatLongDate(data.date) : '' }}</p>
      </div>
      <div class="flex gap-2">
        <UiButton variant="secondary" size="sm" icon="lucide:refresh-cw" :loading="status === 'pending'" @click="refresh()">Refresh</UiButton>
        <UiButton variant="secondary" size="sm" icon="lucide:clock-alert" :loading="sweeping" @click="sweep">Run expiry sweep</UiButton>
      </div>
    </div>

    <UiLoadingState v-if="!data" label="Building the overview…" />
    <template v-else>
      <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <AdminKpiCard label="Today's bookings" :value="data.kpis.bookings_today" :caption="`${data.kpis.tickets_today} tickets issued`" icon="lucide:ticket" tone="gold" />
        <AdminKpiCard label="Today's revenue" :value="formatInr(data.kpis.revenue_today_inr)" :caption="`${formatInr(data.kpis.revenue_all_time_inr)} all time`" icon="lucide:indian-rupee" tone="green" />
        <AdminKpiCard label="Scans today" :value="data.kpis.scans_today" caption="Entries and exits" icon="lucide:scan-line" tone="blue" />
        <AdminKpiCard label="Inside right now" :value="data.kpis.inside_now" :caption="`${data.kpis.upcoming_bookings} upcoming bookings`" icon="lucide:users" tone="dark" />
      </div>

      <div class="mt-4 grid gap-4 lg:grid-cols-[2fr_1fr]">
        <AdminChartCard title="Revenue, last 14 days" subtitle="Booked value by the day the booking was made" icon="lucide:chart-column">
          <AdminChartAreaChart :points="data.revenue_14d.map(d => ({ label: shortDay(d.date), value: d.total_inr }))" :format="formatInr" />
        </AdminChartCard>
        <AdminChartCard title="Visitor mix" subtitle="Tickets by category" icon="lucide:users">
          <AdminChartDonutChart
:segments="[
            { label: 'Adult', value: data.visitor_mix.adult, color: '#c9953f' },
            { label: 'Child', value: data.visitor_mix.child, color: '#1f8a78' },
            { label: 'Senior', value: data.visitor_mix.senior, color: '#6a3fc4' },
          ]" />
          <div class="mt-4 grid grid-cols-2 border-t border-line pt-3">
            <div><p class="label-caps">Indian</p><p class="font-display text-lg font-bold">{{ data.visitor_mix.indian }}</p></div>
            <div><p class="label-caps">Non-Indian</p><p class="font-display text-lg font-bold">{{ data.visitor_mix.foreign }}</p></div>
          </div>
        </AdminChartCard>
      </div>

      <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <AdminChartCard title="Venue demand" subtitle="Bookings including each venue" icon="lucide:building-2">
          <AdminChartBarChart :bars="data.venue_demand.map(v => ({ label: venueStyle(v.venue).short, value: v.bookings, color: venueColor(v.venue) }))" />
        </AdminChartCard>
        <AdminChartCard title="Gate activity" subtitle="Allowed vs denied scans" icon="lucide:scan-line">
          <AdminChartAreaChart :points="data.gate_activity_14d.map(d => ({ label: shortDay(d.date), value: d.allowed }))" color="#1e9e5a" :height="110" />
          <p class="mt-3 flex gap-4 border-t border-line pt-3 text-[12px]">
            <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-success" />{{ data.gate_activity_14d.reduce((s, d) => s + d.allowed, 0) }} allowed</span>
            <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-danger" />{{ data.gate_activity_14d.reduce((s, d) => s + d.denied, 0) }} denied</span>
          </p>
        </AdminChartCard>
        <AdminChartCard title="Ticket states" subtitle="Across all bookings" icon="lucide:ticket">
          <ul class="space-y-2.5">
            <li v-for="(count, state) in data.ticket_states" :key="state" class="flex items-center justify-between">
              <UiStatusBadge :status="stateTones[state] ?? state" />
              <span class="font-display text-lg font-bold">{{ count }}</span>
            </li>
          </ul>
        </AdminChartCard>
      </div>

      <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <AdminChartCard title="Latest bookings" icon="lucide:book-marked">
          <template #action><NuxtLink to="/admin/bookings" class="text-[12px] font-semibold text-primary-hover hover:underline">View all</NuxtLink></template>
          <ul class="divide-y divide-line">
            <li v-for="b in data.latest_bookings" :key="b.reference" class="flex items-center gap-3 py-2.5">
              <div class="min-w-0 flex-1">
                <p class="flex items-center gap-2"><span class="font-mono text-[12px] font-semibold">{{ b.reference }}</span><UiStatusBadge :status="b.status" /></p>
                <p class="truncate text-[12px] text-muted">{{ b.visitor?.name }} · {{ b.guests }} visitor(s) · {{ formatShortDate(b.visit_date) }}</p>
              </div>
              <div class="text-right">
                <p class="font-semibold">{{ formatInr(b.total_inr) }}</p>
                <p class="text-[10px] text-muted">{{ timeAgo(b.created_at) }}</p>
              </div>
            </li>
            <li v-if="!data.latest_bookings.length" class="py-6 text-center text-[13px] text-muted">No bookings yet.</li>
          </ul>
        </AdminChartCard>
        <AdminChartCard title="Latest scans" icon="lucide:scan-line">
          <template #action><NuxtLink to="/admin/scans" class="text-[12px] font-semibold text-primary-hover hover:underline">Full log</NuxtLink></template>
          <ul class="divide-y divide-line">
            <li v-for="s in data.latest_scans" :key="s.id" class="flex items-center gap-3 py-2.5">
              <UiIconTile :icon="s.result === 'allowed' ? (s.direction === 'exit' ? 'lucide:log-out' : 'lucide:log-in') : 'lucide:x'" :tone="s.result === 'allowed' ? 'green' : 'red'" size="sm" />
              <div class="min-w-0 flex-1">
                <p class="truncate text-[13px] font-semibold">{{ s.holder_name ?? s.code_display }}<template v-if="s.room"> · room {{ s.room }}</template></p>
                <p class="truncate text-[11px] text-muted">{{ s.message }}</p>
              </div>
              <div class="text-right text-[10px] text-muted">
                <Icon :name="venueStyle(s.venue.slug).icon" class="size-3.5" />
                <p>{{ formatTime(s.created_at) }}</p>
              </div>
            </li>
            <li v-if="!data.latest_scans.length" class="py-6 text-center text-[13px] text-muted">No scans yet.</li>
          </ul>
        </AdminChartCard>
      </div>
    </template>
  </div>
</template>
