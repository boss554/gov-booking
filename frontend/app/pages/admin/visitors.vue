<script setup lang="ts">
import type { AdminVisitor, Paginated } from '~/types/api'

definePageMeta({ layout: 'admin', middleware: 'staff', roles: ['admin', 'superadmin'] })
useSeoMeta({ title: 'Visitors', robots: 'noindex' })

const api = useApi()
const { filters, page, query } = useListFilters({ search: '' })
const { data, status } = await useAsyncData('admin-visitors', () => api<Paginated<AdminVisitor>>('/admin/visitors', { query: query.value }), { watch: [query], server: false })
</script>

<template>
  <div class="space-y-4">
    <div class="card p-4">
      <UiFormField label="Search visitors">
        <UiInput v-model="filters.search" icon="lucide:search" placeholder="Name, e-mail, mobile, city or country…" />
      </UiFormField>
    </div>
    <div class="card overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full min-w-[48rem] text-left text-[13px]">
          <thead class="border-b border-line bg-cream/60">
            <tr class="label-caps [&>th]:px-4 [&>th]:py-3"><th>Visitor</th><th>Mobile</th><th>From</th><th>Rate</th><th class="text-center">Bookings</th><th class="text-right">Lifetime value</th><th class="text-right">Joined</th></tr>
          </thead>
          <tbody class="divide-y divide-line" :class="{ 'opacity-60': status === 'pending' }">
            <tr v-for="v in data?.data" :key="v.id" class="[&>td]:px-4 [&>td]:py-3">
              <td>
                <div class="flex items-center gap-2.5">
                  <UiAvatar :initials="v.initials" />
                  <div><p class="font-medium">{{ v.name }}</p><p class="text-[11px] text-muted">{{ v.email }}</p></div>
                </div>
              </td>
              <td class="font-mono text-[12px]">{{ v.mobile }}</td>
              <td>{{ v.from ?? '—' }}</td>
              <td><UiPill :tone="v.rate === 'indian' ? 'neutral' : 'blue'" size="xs">{{ nationalityLabel(v.rate, true) }}</UiPill></td>
              <td class="text-center">{{ v.bookings_count }}</td>
              <td class="text-right font-semibold">{{ formatInr(v.lifetime_value_inr) }}</td>
              <td class="text-right text-muted">{{ formatShortDate(v.joined_at.slice(0, 10)) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
      <UiLoadingState v-if="!data && status === 'pending'" />
      <UiEmptyState v-else-if="data && !data.data.length" icon="lucide:users" title="No visitors found" />
      <AdminPagination v-if="data" :meta="data.meta" @page="page = $event" />
    </div>
  </div>
</template>
