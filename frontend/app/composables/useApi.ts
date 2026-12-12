import type { FetchError } from 'ofetch'
import type { ApiErrorBody } from '~/types/api'

export const VISITOR_COOKIE = 'mhm_visitor'
export const STAFF_COOKIE = 'mhm_staff'

const isStaffPath = (path: string) => path.startsWith('/staff') || path.startsWith('/admin')

/**
 * The single place the frontend talks to the Laravel API.
 * Adds the right bearer token (visitor or staff) and handles expired sessions.
 */
export function useApi() {
  const config = useRuntimeConfig()
  const nuxtApp = useNuxtApp()
  const visitorToken = useCookie<string | null>(VISITOR_COOKIE)
  const staffToken = useCookie<string | null>(STAFF_COOKIE)

  const baseURL = import.meta.server && config.apiBaseServer
    ? config.apiBaseServer
    : config.public.apiBase

  return $fetch.create({
    baseURL,
    headers: { Accept: 'application/json' },
    onRequest({ request, options }) {
      const token = isStaffPath(String(request))
        ? (useStaffAuth().token ?? staffToken.value)
        : (useVisitorAuth().token ?? visitorToken.value)
      if (token) options.headers.set('Authorization', `Bearer ${token}`)
    },
    onResponseError({ request, response }) {
      const path = String(request)
      if (response.status !== 401 || !import.meta.client || path.endsWith('/login')) return

      const staff = isStaffPath(path)
      if (staff) {
        useStaffAuth().token = null
        staffToken.value = null
      }
      else {
        useVisitorAuth().token = null
        visitorToken.value = null
      }

      const loginPath = staff ? '/staff-login' : '/sign-in'
      nuxtApp.runWithContext(() => {
        const currentRoute = useRoute()
        if (currentRoute.path === loginPath) return
        return navigateTo({
          path: loginPath,
          query: { redirect: currentRoute.fullPath },
        })
      })
    },
  })
}

/** Turns any fetch failure into the API's error shape. */
export function toApiError(error: unknown): ApiErrorBody {
  const body = (error as FetchError<ApiErrorBody> | undefined)?.data

  if (body && typeof body.message === 'string' && typeof body.code === 'string') {
    return body
  }

  return { message: 'Could not reach the server. Try again.', code: 'NETWORK_ERROR' }
}
