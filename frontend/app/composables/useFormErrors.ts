import { toApiError } from './useApi'

/** Maps a Laravel 422 response ({ errors: { "visitors.0.name": [...] } }) onto form fields. */
export function useFormErrors() {
  const errors = ref<Record<string, string>>({})

  function fromError(error: unknown): string | null {
    const body = toApiError(error)
    errors.value = Object.fromEntries(Object.entries(body.errors ?? {}).map(([k, v]) => [k, v[0] ?? '']))
    return body.errors ? null : body.message
  }

  function set(field: string, message: string) {
    errors.value = { ...errors.value, [field]: message }
  }

  function clear(field?: string) {
    if (!field) errors.value = {}
    else if (errors.value[field]) {
      const { [field]: _removed, ...rest } = errors.value
      errors.value = rest
    }
  }

  const has = computed(() => Object.keys(errors.value).length > 0)

  return { errors, fromError, set, clear, has }
}
