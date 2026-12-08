import { defineStore } from 'pinia'
import type { Booking, BookingConfig, Category, DataResponse, Nationality, Quote, VenueSlug } from '~/types/api'

export interface WizardVisitor {
  name: string
  category: Category
  nationality: Nationality
}

export interface WizardContact {
  name: string
  email: string
  country_id: number | null
  state_id: number | null
  city_name: string
}

const STORAGE_KEY = 'mhm-booking-wizard'

const blank = () => ({
  step: 1,
  visitDate: null as string | null,
  venues: [] as VenueSlug[],
  visitors: [{ name: '', category: 'adult', nationality: 'indian' }] as WizardVisitor[],
  contact: { name: '', email: '', country_id: null, state_id: null, city_name: '' } as WizardContact,
})

/** The 4-step booking wizard. Kept in sessionStorage so a refresh does not lose it. */
export const useBookingWizard = defineStore('booking', () => {
  const state = reactive(blank())
  const config = ref<BookingConfig | null>(null)
  const quote = ref<Quote | null>(null)
  const quoting = ref(false)
  let quoteController: AbortController | null = null

  if (import.meta.client) {
    try {
      const saved = sessionStorage.getItem(STORAGE_KEY)
      if (saved) Object.assign(state, JSON.parse(saved))
    }
    catch { /* ignore corrupt storage */ }

    watch(state, value => sessionStorage.setItem(STORAGE_KEY, JSON.stringify(value)), { deep: true })
  }

  async function loadConfig() {
    config.value = (await useApi()<DataResponse<BookingConfig>>('/booking-config')).data
    // Drop choices the museum no longer allows.
    state.venues = state.venues.filter(slug => config.value!.venues.some(v => v.slug === slug && v.is_bookable))
    if (state.visitDate && (state.visitDate < config.value.min_date || state.visitDate > config.value.max_date)) {
      state.visitDate = null
    }
    return config.value
  }

  async function refreshQuote() {
    quoteController?.abort()
    quoteController = new AbortController()
    quoting.value = true
    try {
      quote.value = (await useApi()<DataResponse<Quote>>('/bookings/quote', {
        method: 'POST',
        signal: quoteController.signal,
        body: {
          venues: state.venues,
          visitors: state.visitors.map(v => ({ category: v.category, nationality: v.nationality })),
        },
      })).data
    }
    catch (error) {
      if ((error as Error).name !== 'AbortError') quote.value = null
    }
    finally {
      quoting.value = false
    }
  }

  const refreshQuoteSoon = useDebounceFn(refreshQuote, 250)

  watch(
    () => [state.venues.join(','), state.visitors.map(v => v.category + v.nationality).join(',')],
    () => { if (import.meta.client) refreshQuoteSoon() },
  )

  function addVisitor() {
    const nationality = state.visitors[0]?.nationality ?? 'indian'
    state.visitors.push({ name: '', category: 'adult', nationality })
  }

  function removeVisitor(index: number) {
    if (state.visitors.length > 1) state.visitors.splice(index, 1)
  }

  function toggleVenue(slug: VenueSlug) {
    state.venues = state.venues.includes(slug) ? state.venues.filter(s => s !== slug) : [...state.venues, slug]
  }

  /** The booker's country sets the default rate for visitors not yet customised (J-5 decision). */
  function applyCountryRate(isIndia: boolean, previousIsIndia: boolean | null) {
    const from: Nationality | null = previousIsIndia === null ? null : previousIsIndia ? 'indian' : 'foreign'
    const to: Nationality = isIndia ? 'indian' : 'foreign'
    state.visitors.forEach((v) => {
      if (from === null || v.nationality === from) v.nationality = to
    })
  }

  async function submit() {
    const { data } = await useApi()<DataResponse<Booking>>('/bookings', {
      method: 'POST',
      body: {
        visit_date: state.visitDate,
        venues: state.venues,
        visitors: state.visitors,
        contact: state.contact,
      },
    })
    return data
  }

  function reset() {
    Object.assign(state, blank())
    quote.value = null
    if (import.meta.client) sessionStorage.removeItem(STORAGE_KEY)
  }

  return { state, config, quote, quoting, loadConfig, refreshQuote, addVisitor, removeVisitor, toggleVenue, applyCountryRate, submit, reset }
})
