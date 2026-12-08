import { defineStore } from 'pinia'
import type { DataResponse, PublicSettings } from '~/types/api'

/** Public museum settings (hours, contact) loaded once and shared by header, footer and pages. */
export const useSiteSettings = defineStore('siteSettings', () => {
  const settings = ref<PublicSettings | null>(null)

  async function load() {
    if (!settings.value) {
      settings.value = (await useApi()<DataResponse<PublicSettings>>('/settings')).data
    }
    return settings.value
  }

  const closedDay = computed(() => weekdayName(settings.value?.closing_weekday))

  return { settings, load, closedDay }
})
