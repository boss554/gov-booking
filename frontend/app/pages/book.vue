<script setup lang="ts">
import type { VenueSlug } from '~/types/api'

definePageMeta({ middleware: 'visitor' })
useSeoMeta({ title: 'Book your visit', robots: 'noindex' })

const route = useRoute()
const wizard = useBookingWizard()
const toast = useToast()
const { errors, fromError, set, clear } = useFormErrors()
const submitting = ref(false)
const top = ref<HTMLElement>()

const { data: venues, error: loadError, refresh: reload } = await useAsyncData('book-setup', async () => {
  const [catalog] = await Promise.all([useVenueCatalog().load(), wizard.loadConfig()])
  return catalog
})
const selectable = computed(() => venues.value?.filter(v => !v.is_included) ?? [])

// "Book this venue" from the What to see page.
const preselect = route.query.venue as VenueSlug | undefined
if (preselect && wizard.state.step === 1 && !wizard.state.venues.includes(preselect) && selectable.value.some(v => v.slug === preselect)) {
  wizard.toggleVenue(preselect)
}

onMounted(() => wizard.refreshQuote())

const step = computed({
  get: () => wizard.state.step,
  set: (value: number) => {
    wizard.state.step = value
    top.value?.scrollIntoView({ behavior: 'smooth', block: 'start' })
  },
})

/** Client-side checks mirror the Laravel FormRequest so errors show before the round trip. */
function validate(current: number): boolean {
  clear()
  const s = wizard.state
  if (current === 1 && !s.visitDate) set('visit_date', 'Choose the day you want to visit.')
  if (current === 2) {
    s.visitors.forEach((v, i) => {
      if (v.name.trim().length < 2) set(`visitors.${i}.name`, "Enter the visitor's full name.")
    })
  }
  if (current === 3) {
    const c = s.contact
    if (c.name.trim().length < 2) set('contact.name', 'Enter your full name.')
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(c.email.trim())) set('contact.email', 'Enter a valid e-mail address.')
    if (!c.country_id) set('contact.country_id', 'Choose your country.')
    if (c.city_name.trim().length < 2) set('contact.city_name', 'Enter your city.')
  }
  return Object.keys(errors.value).length === 0
}

function next() {
  if (validate(step.value)) step.value++
}

function stepForField(field: string): number {
  if (field.startsWith('visit_date') || field.startsWith('venues')) return 1
  if (field.startsWith('visitors')) return 2
  return 3
}

async function confirm() {
  submitting.value = true
  try {
    const booking = await wizard.submit()
    wizard.reset()
    useVisitorAuth().fetchMe().catch(() => {})
    toast.success('Booking confirmed', `${booking.tickets.length} ticket(s) issued.`)
    await navigateTo(`/bookings/${booking.reference}/confirmation`)
  }
  catch (error) {
    const message = fromError(error)
    const fields = Object.keys(errors.value)
    if (fields.length) {
      step.value = Math.min(...fields.map(stepForField))
      toast.error('Please check your booking', errors.value[fields[0]!])
    }
    else {
      toast.error('Booking not completed', message ?? undefined)
      await wizard.loadConfig()
    }
  }
  finally {
    submitting.value = false
  }
}
</script>

<template>
  <div ref="top" class="container-wide scroll-mt-20 py-10">
    <h1 class="font-display text-4xl font-bold">Book your visit</h1>
    <p class="mt-1 text-[13px] text-muted">Four short steps. Your tickets arrive by e-mail and SMS.</p>

    <UiCallout v-if="loadError" tone="error" title="We couldn't load booking" class="mt-7">
      {{ toApiError(loadError).message }}
      <template #action><UiButton size="sm" variant="secondary" @click="reload()">Try again</UiButton></template>
    </UiCallout>

    <BookingStepper v-if="!loadError" :step="step" class="mt-7" />

    <div v-if="!loadError" class="mt-8 grid items-start gap-8 lg:grid-cols-[1fr_13.5rem]">
      <div class="min-w-0">
        <Transition name="page" mode="out-in">
          <BookingStepDatePlaces v-if="step === 1" :venues="selectable" :errors="errors" />
          <BookingStepVisitors v-else-if="step === 2" :errors="errors" />
          <BookingStepDetails v-else-if="step === 3" :errors="errors" />
          <BookingStepReview v-else />
        </Transition>

        <div class="mt-8 flex items-center justify-between border-t border-line pt-5">
          <UiButton v-if="step > 1" variant="secondary" icon="lucide:arrow-left" :disabled="submitting" @click="step--">Back</UiButton>
          <span v-else />
          <UiButton v-if="step < 4" size="lg" icon-right="lucide:arrow-right" @click="next">Continue</UiButton>
          <UiButton v-else size="lg" icon-right="lucide:lock" :loading="submitting" :disabled="!wizard.quote" @click="confirm">
            Confirm and pay {{ formatInr(wizard.quote?.total_inr) }}
          </UiButton>
        </div>
      </div>

      <div class="lg:sticky lg:top-20">
        <BookingBasketCard
          :visit-date="wizard.state.visitDate" :venues="wizard.state.venues" :visitors="wizard.state.visitors"
          :quote="wizard.quote" :loading="wizard.quoting"
        />
      </div>
    </div>
  </div>
</template>
