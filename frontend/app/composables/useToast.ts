export interface Toast {
  id: number
  title: string
  body?: string
  tone: 'success' | 'error' | 'info'
}

let nextId = 1

/** Bottom-right toasts ("Booking confirmed", "Tariff updated", ...). */
export function useToast() {
  const toasts = useState<Toast[]>('toasts', () => [])

  function dismiss(id: number) {
    toasts.value = toasts.value.filter(t => t.id !== id)
  }

  function push(title: string, options: { body?: string, tone?: Toast['tone'], timeout?: number } = {}) {
    const toast: Toast = { id: nextId++, title, body: options.body, tone: options.tone ?? 'success' }
    toasts.value = [...toasts.value.slice(-3), toast]
    if (import.meta.client) setTimeout(() => dismiss(toast.id), options.timeout ?? 4500)
  }

  return {
    toasts,
    dismiss,
    success: (title: string, body?: string) => push(title, { body, tone: 'success' }),
    error: (title: string, body?: string) => push(title, { body, tone: 'error', timeout: 6000 }),
    info: (title: string, body?: string) => push(title, { body, tone: 'info' }),
  }
}
