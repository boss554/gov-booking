import type { StaffRole } from '~/types/api'

/** Staff pages. Use with definePageMeta({ middleware: 'staff', roles: [...] }). */
export default defineNuxtRouteMiddleware(async (to) => {
  const auth = useStaffAuth()

  if (!auth.signedIn) {
    return navigateTo({ path: '/staff-login', query: { redirect: to.fullPath } })
  }

  if (!auth.user) {
    try {
      await auth.fetchMe()
    }
    catch (error) {
      // Expired or revoked session: sign in again. Anything else (network, server) is shown, not treated as a sign-out.
      if ((error as { statusCode?: number }).statusCode === 401) {
        auth.token = null
        return navigateTo({ path: '/staff-login', query: { redirect: to.fullPath } })
      }
      throw createError({ statusCode: 503, statusMessage: 'The server could not be reached. Please try again.', fatal: true })
    }
  }

  const roles = to.meta.roles as StaffRole[] | undefined
  if (roles && !auth.hasRole(...roles)) {
    return navigateTo(auth.home === to.path ? '/' : auth.home)
  }
})
