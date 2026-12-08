/** The sign-in page sends already signed-in visitors on to where they were going. */
export default defineNuxtRouteMiddleware((to) => {
  if (useVisitorAuth().signedIn) {
    const redirect = typeof to.query.redirect === 'string' && to.query.redirect.startsWith('/') ? to.query.redirect : '/book'
    return navigateTo(redirect)
  }
})
