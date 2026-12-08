<script setup lang="ts">
import type { Country, DataResponse, StateOption } from '~/types/api'

defineProps<{ errors: Record<string, string> }>()
const wizard = useBookingWizard()
const auth = useVisitorAuth()
const api = useApi()
const contact = wizard.state.contact

const { data: countries } = await useAsyncData('countries', () => api<DataResponse<Country[]>>('/geo/countries'), { transform: r => r.data })
const states = ref<StateOption[]>([])

const countryOptions = computed(() => (countries.value ?? []).map(c => ({ value: c.id, label: c.name, hint: c.dial_code ?? undefined })))
const stateOptions = computed(() => states.value.map(s => ({ value: s.id, label: s.name })))
const isIndia = (id: number | null) => countries.value?.find(c => c.id === id)?.iso2 === 'IN'

async function loadStates(countryId: number | null) {
  states.value = countryId ? (await api<DataResponse<StateOption[]>>('/geo/states', { query: { country_id: countryId } })).data : []
}

// Pre-fill from the visitor's profile the first time.
const v = auth.visitor
if (v && !contact.name && !contact.email) {
  contact.name = v.name ?? wizard.state.visitors[0]?.name ?? ''
  contact.email = v.email ?? ''
  contact.country_id = v.country?.id ?? null
  contact.state_id = v.state?.id ?? null
  contact.city_name = v.city_name ?? ''
}
if (!contact.name) contact.name = wizard.state.visitors[0]?.name ?? ''
if (!contact.country_id) contact.country_id = countries.value?.find(c => c.iso2 === 'IN')?.id ?? null

await loadStates(contact.country_id)

watch(() => contact.country_id, async (id, previous) => {
  contact.state_id = null
  await loadStates(id)
  wizard.applyCountryRate(isIndia(id), previous ? isIndia(previous) : null)
})
</script>

<template>
  <section>
    <h2 class="font-display text-xl font-bold">Your details</h2>
    <p class="mt-0.5 text-[13px] text-muted">Tickets go to this e-mail and to {{ auth.visitor?.mobile ?? 'your mobile' }}.</p>

    <div class="card mt-4 grid gap-4 p-4 sm:grid-cols-2">
      <UiFormField label="Full name" required :error="errors['contact.name']">
        <UiInput v-model="contact.name" icon="lucide:user" autocomplete="name" :error="!!errors['contact.name']" />
      </UiFormField>
      <UiFormField label="E-mail address" required :error="errors['contact.email']" hint="Your tickets are sent here">
        <UiInput v-model="contact.email" type="email" icon="lucide:mail" autocomplete="email" :error="!!errors['contact.email']" />
      </UiFormField>
      <div class="grid gap-4 sm:col-span-2 sm:grid-cols-3">
        <UiFormField label="Country" required :error="errors['contact.country_id']">
          <UiSelect v-model="contact.country_id" :options="countryOptions" searchable search-placeholder="Search countries" :error="!!errors['contact.country_id']" />
        </UiFormField>
        <UiFormField label="State / region" :required="states.length > 0" :error="errors['contact.state_id']">
          <UiSelect
            v-model="contact.state_id" :options="stateOptions" searchable search-placeholder="Search states"
            :placeholder="states.length ? 'Select state' : 'Not applicable'" :disabled="!states.length" :error="!!errors['contact.state_id']"
          />
        </UiFormField>
        <UiFormField label="City" required :error="errors['contact.city_name']">
          <UiInput v-model="contact.city_name" placeholder="Enter city" autocomplete="address-level2" :error="!!errors['contact.city_name']" />
        </UiFormField>
      </div>
    </div>

    <UiCallout tone="info" class="mt-4">
      Your country sets the default ticket rate. Indian nationals and non-Indian visitors are priced separately — you can override this per visitor on the previous step.
    </UiCallout>
  </section>
</template>
