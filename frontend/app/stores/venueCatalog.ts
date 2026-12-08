import { defineStore } from 'pinia'
import type { DataResponse, Venue } from '~/types/api'

/** All venues (public data). Drives venue names, icons and colours across the whole app. */
export const useVenueCatalog = defineStore('venueCatalog', () => {
  const venues = ref<Venue[]>([])
  let loading: Promise<Venue[]> | null = null

  async function load(force = false) {
    if (venues.value.length && !force) return venues.value
    loading ??= useApi()<DataResponse<Venue[]>>('/venues').then((r) => {
      venues.value = r.data
      return r.data
    }).finally(() => { loading = null })
    return loading
  }

  const bySlug = (slug: string) => venues.value.find(v => v.slug === slug)
  const bookable = computed(() => venues.value.filter(v => !v.is_included))
  const options = computed(() => bookable.value.map(v => ({ value: v.slug, label: v.name })))

  return { venues, load, bySlug, bookable, options }
})
