/** Restore the visitor profile on first load when a session cookie exists. */
export default defineNuxtPlugin(async () => {
  const visitor = useVisitorAuth()
  if (visitor.signedIn && !visitor.visitor) {
    try {
      await visitor.fetchMe()
    }
    catch { /* expired tokens are cleared by useApi on 401 */ }
  }
})
