/**
 * Admin list filters kept in the URL (?search=&status=&page=), so links and the back button work.
 * Changing any filter other than the page resets to page 1. Search is debounced.
 */
export function useListFilters<T extends Record<string, string>>(defaults: T) {
  const route = useRoute()
  const router = useRouter()

  const filters = reactive({ ...defaults }) as T
  for (const key of Object.keys(defaults) as (keyof T)[]) {
    const value = route.query[key as string]
    if (typeof value === 'string') filters[key] = value as T[keyof T]
  }
  const page = ref(Number(route.query.page) || 1)

  const search = computed(() => (filters as Record<string, string>).search ?? '')
  const debouncedSearch = refDebounced(search, 300)

  const query = computed(() => {
    const q: Record<string, string | number> = {}
    for (const [key, value] of Object.entries(filters)) {
      const v = key === 'search' ? debouncedSearch.value : value
      if (v) q[key] = v
    }
    if (page.value > 1) q.page = page.value
    return q
  })

  watch(() => ({ ...filters, search: debouncedSearch.value }), () => { page.value = 1 }, { deep: true })
  watch(query, q => router.replace({ query: q }))

  return { filters, page, query }
}
