/** Pages that need a signed-in visitor (booking, wallet). */
export default defineNuxtRouteMiddleware((to) => {
  const auth = useVisitorAuth()
  if (!auth.signedIn) {
    return navigateTo({ path: '/sign-in', query: { redirect: to.fullPath } })
  }
})
