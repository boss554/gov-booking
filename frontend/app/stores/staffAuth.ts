import { defineStore } from 'pinia'
import type { DataResponse, StaffLogin, StaffProfile, StaffRole } from '~/types/api'
import { STAFF_COOKIE } from '~/composables/useApi'

export const useStaffAuth = defineStore('staffAuth', () => {
  const config = useRuntimeConfig()
  const token = useCookie<string | null>(STAFF_COOKIE, {
    maxAge: 60 * 60 * 12,
    sameSite: 'lax',
    secure: config.public.siteUrl.startsWith('https'),
  })
  const user = ref<StaffProfile | null>(null)

  const signedIn = computed(() => !!token.value)
  const home = computed(() => (user.value?.role === 'scanner' ? '/scanner' : '/admin'))

  function hasRole(...roles: StaffRole[]) {
    return !!user.value && roles.includes(user.value.role)
  }

  async function fetchMe() {
    if (!token.value) return null
    user.value = (await useApi()<DataResponse<StaffProfile>>('/staff/me')).data
    return user.value
  }

  async function login(email: string, password: string) {
    const { data } = await useApi()<DataResponse<StaffLogin>>('/staff/login', { method: 'POST', body: { email, password } })
    token.value = data.token
    await fetchMe()
    return data.home
  }

  async function logout() {
    try {
      await useApi()('/staff/logout', { method: 'POST' })
    }
    catch { /* already signed out */ }
    token.value = null
    user.value = null
  }

  return { token, user, signedIn, home, hasRole, fetchMe, login, logout }
})
