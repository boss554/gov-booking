import { defineStore } from 'pinia'
import type { DataResponse, OtpSent, OtpVerified, Visitor } from '~/types/api'
import { VISITOR_COOKIE } from '~/composables/useApi'

export const useVisitorAuth = defineStore('visitorAuth', () => {
  const config = useRuntimeConfig()
  const token = useCookie<string | null>(VISITOR_COOKIE, {
    maxAge: 60 * 60 * 24 * 30,
    sameSite: 'lax',
    secure: config.public.siteUrl.startsWith('https'),
  })
  const visitor = ref<Visitor | null>(null)

  const signedIn = computed(() => !!token.value)
  const displayName = computed(() => visitor.value?.first_name ?? null)

  async function fetchMe() {
    if (!token.value) return null
    visitor.value = (await useApi()<DataResponse<Visitor>>('/me')).data
    return visitor.value
  }

  function requestCode(countryCode: string, mobile: string) {
    return useApi()<DataResponse<OtpSent>>('/auth/otp', { method: 'POST', body: { country_code: countryCode, mobile } })
  }

  async function verifyCode(mobile: string, code: string) {
    const { data } = await useApi()<DataResponse<OtpVerified>>('/auth/otp/verify', { method: 'POST', body: { mobile, code } })
    token.value = data.token
    visitor.value = data.visitor
    return data
  }

  async function logout() {
    try {
      await useApi()('/auth/logout', { method: 'POST' })
    }
    catch { /* token may already be invalid */ }
    token.value = null
    visitor.value = null
    useBookingWizard().reset()
  }

  return { token, visitor, signedIn, displayName, fetchMe, requestCode, verifyCode, logout }
})
