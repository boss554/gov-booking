<script setup lang="ts">
import type { AdminSettings, DataResponse } from '~/types/api'

definePageMeta({ layout: 'admin', middleware: 'staff', roles: ['superadmin'] })
useSeoMeta({ title: 'Settings', robots: 'noindex' })

const api = useApi()
const toast = useToast()
const site = useSiteSettings()
const { errors, fromError, clear } = useFormErrors()
const saving = ref(false)
const form = ref<AdminSettings | null>(null)

const { data } = await useAsyncData('admin-settings', () => api<DataResponse<AdminSettings>>('/admin/settings'), { transform: r => r.data, server: false })
watch(data, d => (form.value = d ? structuredClone(toRaw(d)) : null), { immediate: true })

const weekdayOptions = [{ value: 0, label: 'No closing day' }, ...WEEKDAYS.map((label, i) => ({ value: i + 1, label }))]
const closingDay = computed({
  get: () => form.value?.hours.closing_weekday ?? 0,
  set: (v: number) => { if (form.value) form.value.hours.closing_weekday = v || null },
})

async function save() {
  if (!form.value) return
  saving.value = true
  clear()
  try {
    const res = await api<DataResponse<AdminSettings>>('/admin/settings', { method: 'PUT', body: form.value })
    data.value = res.data
    site.settings = null
    await site.load()
    toast.success('Settings saved')
  }
  catch (e) {
    const message = fromError(e)
    toast.error('Could not save settings', message ?? 'Check the highlighted fields.')
  }
  finally {
    saving.value = false
  }
}
</script>

<template>
  <UiLoadingState v-if="!form" />
  <form v-else class="space-y-4" @submit.prevent="save">
    <div class="grid gap-4 lg:grid-cols-2">
      <AdminChartCard title="Museum identity" subtitle="Shown on tickets, e-mails and the public site" icon="lucide:building-2">
        <div class="space-y-3">
          <UiFormField label="Museum name" :error="errors['identity.museum_name']"><UiInput v-model="form.identity.museum_name" /></UiFormField>
          <UiFormField label="Support e-mail" :error="errors['identity.support_email']"><UiInput v-model="form.identity.support_email" type="email" icon="lucide:mail" /></UiFormField>
          <UiFormField label="Support phone" :error="errors['identity.support_phone']"><UiInput v-model="form.identity.support_phone" icon="lucide:phone" /></UiFormField>
          <UiFormField label="Address" :error="errors['identity.address']"><UiInput v-model="form.identity.address" icon="lucide:map-pin" /></UiFormField>
          <UiFormField label="Directions" hint="Shown under the address on Plan your visit" :error="errors['identity.directions']">
            <textarea v-model="form.identity.directions" rows="3" maxlength="500" class="w-full rounded-control border border-line bg-white px-3 py-2 text-sm outline-none focus:border-gold-500 focus:ring-2 focus:ring-gold-500/20" />
          </UiFormField>
        </div>
      </AdminChartCard>

      <AdminChartCard title="Opening hours" subtitle="Used by the booking calendar" icon="lucide:clock">
        <div class="grid grid-cols-2 gap-3">
          <UiFormField label="Opens at" :error="errors['hours.opens_at']"><UiInput v-model="form.hours.opens_at" type="time" /></UiFormField>
          <UiFormField label="Closes at" :error="errors['hours.closes_at']"><UiInput v-model="form.hours.closes_at" type="time" /></UiFormField>
          <UiFormField label="Weekly closing day" hint="Blocked out in the visitor's date picker" class="col-span-2">
            <UiSelect v-model="closingDay" :options="weekdayOptions" />
          </UiFormField>
        </div>
      </AdminChartCard>

      <AdminChartCard title="Booking rules" subtitle="Limits enforced when a booking is created" icon="lucide:ticket">
        <div class="grid grid-cols-2 gap-3">
          <UiFormField label="Advance window" hint="Days ahead" :error="errors['rules.advance_days']"><UiInput v-model.number="form.rules.advance_days" type="number" min="1" max="365" /></UiFormField>
          <UiFormField label="Max visitors" hint="Per booking" :error="errors['rules.max_visitors']"><UiInput v-model.number="form.rules.max_visitors" type="number" min="1" max="50" /></UiFormField>
          <UiFormField label="Same-day bookings until" :error="errors['rules.same_day_cutoff']" class="col-span-2"><UiInput v-model="form.rules.same_day_cutoff" type="time" /></UiFormField>
        </div>
        <UiCallout tone="info" class="mt-4">Tickets always expire automatically once their visit day has passed — a background job sweeps them and no setting can extend a ticket beyond its date.</UiCallout>
      </AdminChartCard>

      <AdminChartCard title="Venue availability" subtitle="Turn a venue off to stop new bookings" icon="lucide:building">
        <div class="space-y-3">
          <div v-for="(venue, i) in form.venues" :key="venue.slug" class="rounded-xl p-3 ring-1 ring-line">
            <div class="flex items-center gap-3">
              <span class="flex size-8 items-center justify-center rounded-lg" :class="venueStyle(venue.slug).soft"><Icon :name="venueStyle(venue.slug).icon" class="size-4" /></span>
              <div class="flex-1">
                <p class="text-sm font-medium">{{ venue.name }}</p>
                <p class="text-[11px] text-muted">{{ venue.is_bookable ? 'Bookable' : 'Not bookable' }}</p>
              </div>
              <UiToggle v-model="venue.is_bookable" :label="`${venue.name} bookable`" />
            </div>
            <div class="mt-3 flex items-center justify-between gap-3 border-t border-line pt-3">
              <span class="text-[12px] text-muted">Daily capacity</span>
              <UiInput v-model.number="venue.daily_capacity" type="number" min="1" mono class="w-32 [&_input]:text-right" :error="!!errors[`venues.${i}.daily_capacity`]" placeholder="Unlimited" />
            </div>
          </div>
        </div>
      </AdminChartCard>
    </div>

    <div class="sticky bottom-4 flex justify-end">
      <UiButton type="submit" size="lg" icon="lucide:check" :loading="saving" class="shadow-raised">Save settings</UiButton>
    </div>
  </form>
</template>
